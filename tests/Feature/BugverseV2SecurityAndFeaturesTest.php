<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\Release;
use App\Models\ReleaseTestCase;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\AutomationEngineService;
use App\Services\TicketLifecycleService;
use App\Services\WorkflowEngineService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class BugverseV2SecurityAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
        AutomationEngineService::resetGuard();
    }

    public function test_deactivated_user_is_logged_out_mid_session_and_audit_log_is_immutable(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $this->actingAs($qa)->get('/')->assertOk();

        $qa->update(['is_active' => false]);
        $this->actingAs($qa)->get('/')->assertRedirect('/login');

        $log = AuditLog::firstOrFail();
        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_duplicate_approval_submission_is_rejected(): void
    {
        $qaHead = User::where('email', 'qahead@bugverse.test')->firstOrFail();
        $pending = ApprovalRequest::where('status', 'pending')->firstOrFail();
        $engine = app(WorkflowEngineService::class);

        $engine->act($pending, $qaHead, 'approved', 'First decision');

        $this->expectException(\InvalidArgumentException::class);
        $engine->act($pending->fresh(), $qaHead, 'approved', 'Duplicate submission');
    }

    public function test_automation_studio_executes_rules_and_prevents_infinite_loops(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $bvx = Project::where('code', 'BVX')->firstOrFail();

        $rule = AutomationRule::create([
            'project_id' => $bvx->id,
            'name' => 'Auto-tag Critical & Set P0',
            'trigger_event' => 'ticket_created',
            'conditions' => ['severities' => ['critical']],
            'actions' => [
                ['type' => 'add_tag', 'target' => 'Hotfix'],
                ['type' => 'change_priority', 'target' => 'p0'],
            ],
            'is_active' => true,
            'created_by' => $qa->id,
        ]);

        $ticket = app(TicketLifecycleService::class)->createTicket($qa, [
            'project_id' => $bvx->id,
            'module_id' => $bvx->modules()->first()->id,
            'severity' => 'critical',
            'priority' => 'p2',
            'title' => 'Automated rule trigger test',
            'description' => '<p>Critical issue</p>',
        ]);

        $this->assertTrue($ticket->fresh()->tags()->where('name', 'Hotfix')->exists());
        $this->assertEquals('p0', $ticket->fresh()->priority);

        // Second dispatch in same request cycle is skipped by loop guard
        app(AutomationEngineService::class)->dispatch('ticket_created', $ticket);
        $this->assertDatabaseHas('automation_logs', [
            'rule_id' => $rule->id,
            'ticket_id' => $ticket->id,
            'status' => 'skipped',
        ]);
    }

    public function test_release_testing_workspace_readiness_and_bug_creation_from_failed_test(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $release = Release::where('status', 'published')->firstOrFail();

        $tc = ReleaseTestCase::create([
            'release_id' => $release->id,
            'title' => 'Verify WebSocket reconnect after 10s drop',
            'steps' => '1. Disconnect network 2. Wait 10s 3. Reconnect',
            'expected_result' => 'Messages sync automatically',
            'priority' => 'p1',
            'status' => 'untested',
            'created_by' => $qa->id,
        ]);

        $this->actingAs($qa);
        Livewire::test(\App\Livewire\Releases\ReleaseDetail::class, ['release' => $release])
            ->call('updateTestCaseStatus', $tc->id, 'failed')
            ->call('createBugFromTestCase', $tc->id);

        $tc->refresh();
        $this->assertEquals('failed', $tc->status);
        $this->assertNotNull($tc->linked_ticket_id);
        $this->assertEquals($release->id, $tc->linkedTicket->release_id);
    }

    public function test_screenshot_annotation_preserves_original_and_saves_annotated_copy(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ticket-attachments/orig.png', 'fake-png');

        $admin = User::where('email', 'admin@bugverse.test')->firstOrFail();
        $ticket = Ticket::firstOrFail();
        $orig = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $admin->id,
            'file_path' => 'ticket-attachments/orig.png',
            'original_name' => 'orig.png',
            'size' => 8,
            'mime' => 'image/png',
        ]);

        $pngDataUrl = 'data:image/png;base64,'.base64_encode('annotated-png-bytes');

        $this->actingAs($admin);
        Livewire::test(\App\Livewire\Tickets\TicketDetail::class, ['ticket' => $ticket])
            ->call('saveAnnotatedAttachment', $orig->id, $pngDataUrl);

        $this->assertDatabaseHas('ticket_attachments', [
            'ticket_id' => $ticket->id,
            'parent_attachment_id' => $orig->id,
            'is_annotated' => true,
        ]);
        $this->assertDatabaseHas('ticket_attachments', [
            'id' => $orig->id,
            'is_annotated' => false,
        ]);
    }

    public function test_chat_pin_star_and_edit_history(): void
    {
        $qa1 = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $group = ChatGroup::firstOrFail();
        $msg = ChatMessage::where('group_id', $group->id)->where('sender_id', $qa1->id)->firstOrFail();

        $this->actingAs($qa1);
        Livewire::test(\App\Livewire\Discussions\DiscussionWorkspace::class)
            ->call('selectGroup', $group->id)
            ->call('togglePin', $msg->id)
            ->call('toggleStar', $msg->id)
            ->call('startEdit', $msg->id)
            ->set('editingBody', 'Edited message body')
            ->call('saveEdit');

        $msg->refresh();
        $this->assertTrue($msg->is_pinned);
        $this->assertNotNull($msg->edited_at);
        $this->assertNotEmpty($msg->edit_history);
    }

    public function test_intelligent_command_palette_structured_search_and_personalization(): void
    {
        $qa1 = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $this->actingAs($qa1);

        Livewire::test(\App\Livewire\GlobalCommandPalette::class)
            ->set('query', 'status:open project:BVX')
            ->assertSee('BVX-101');

        Livewire::test(\App\Livewire\UserSettings::class)
            ->set('theme', 'dark')
            ->set('density', 'compact')
            ->call('savePersonalization');

        $this->assertEquals('dark', $qa1->fresh()->pref('theme'));
        $this->assertEquals('compact', $qa1->fresh()->pref('density'));
    }
}
