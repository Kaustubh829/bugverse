<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\ProjectMember;
use App\Models\ProjectModule;
use App\Models\Release;
use App\Models\ReleaseSignoff;
use App\Models\ReleaseTestCase;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\WorkflowVersion;
use App\Services\AnalyticsService;
use App\Services\TicketLifecycleService;
use App\Services\WorkflowEngineService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiRoleEndToEndJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_complete_19_step_multi_role_end_to_end_journey(): void
    {
        Storage::fake('local');

        $admin = User::where('email', 'admin@bugverse.test')->firstOrFail();
        $qaHead = User::where('email', 'qahead@bugverse.test')->firstOrFail();
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $dev = User::where('email', 'dev1@bugverse.test')->firstOrFail();

        $roles = Role::where('project_id', 0)->get()->keyBy('name');

        // 1. Admin creates project & assigns members
        $project = Project::create([
            'name' => 'E2E Journey Product',
            'code' => 'E2E',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $module = ProjectModule::create(['project_id' => $project->id, 'name' => 'Checkout']);
        ProjectEnvironment::create(['project_id' => $project->id, 'name' => 'Staging']);
        ProjectMember::create(['project_id' => $project->id, 'user_id' => $qaHead->id, 'role_id' => $roles['QA Head']->id]);
        ProjectMember::create(['project_id' => $project->id, 'user_id' => $qa->id, 'role_id' => $roles['QA Tester']->id]);
        ProjectMember::create(['project_id' => $project->id, 'user_id' => $dev->id, 'role_id' => $roles['Developer']->id]);

        // 2. Admin configures approval workflow for ticket_raised
        $wf = Workflow::create([
            'project_id' => $project->id,
            'name' => 'E2E QA Head Gate',
            'trigger_event' => 'ticket_raised',
            'fallback_status' => Ticket::STATUS_DRAFT,
            'is_active' => true,
            'current_version' => 1,
            'created_by' => $admin->id,
        ]);
        $wfv = WorkflowVersion::create(['workflow_id' => $wf->id, 'version' => 1, 'definition' => [], 'created_by' => $admin->id, 'created_at' => now()]);
        WorkflowStep::create([
            'workflow_version_id' => $wfv->id,
            'step_order' => 1,
            'step_name' => 'QA Head Triage',
            'approver_type' => 'role',
            'approver_id' => $roles['QA Head']->id,
            'approval_mode' => 'sequential',
            'sla_hours' => 4,
        ]);

        // 3. Developer publishes a release
        $release = Release::create([
            'project_id' => $project->id,
            'developer_id' => $dev->id,
            'version' => 'v1.0.0-e2e',
            'title' => 'E2E Release',
            'change_log' => '<p>Initial release</p>',
            'test_guide' => '<p>Test checkout flow</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        // 4 & 5. QA tester executes test case (fails) & raises ticket with annotated screenshot
        $tc = ReleaseTestCase::create([
            'release_id' => $release->id,
            'title' => 'Verify checkout submission',
            'steps' => 'Click Pay Now',
            'expected_result' => 'Order confirmed',
            'priority' => 'p1',
            'status' => 'untested',
            'created_by' => $qa->id,
        ]);

        $this->actingAs($qa);
        Livewire::test(\App\Livewire\Releases\ReleaseDetail::class, ['release' => $release])
            ->call('updateTestCaseStatus', $tc->id, 'failed')
            ->call('createBugFromTestCase', $tc->id);

        $ticket = $tc->fresh()->linkedTicket;
        $this->assertNotNull($ticket);
        $this->assertEquals(Ticket::STATUS_PENDING_APPROVAL, $ticket->status);

        // Attach & annotate screenshot
        Storage::disk('local')->put('ticket-attachments/e2e.png', 'orig-png');
        $origAtt = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $qa->id,
            'file_path' => 'ticket-attachments/e2e.png',
            'original_name' => 'e2e.png',
            'size' => 8,
            'mime' => 'image/png',
        ]);
        Livewire::test(\App\Livewire\Tickets\TicketDetail::class, ['ticket' => $ticket])
            ->call('saveAnnotatedAttachment', $origAtt->id, 'data:image/png;base64,'.base64_encode('redacted'));
        $this->assertDatabaseHas('ticket_attachments', ['parent_attachment_id' => $origAtt->id, 'is_annotated' => true]);

        // 7. QA Head approves ticket
        $approvalReq = ApprovalRequest::where('ticket_id', $ticket->id)->firstOrFail();
        app(WorkflowEngineService::class)->act($approvalReq, $qaHead, 'approved', 'Looks valid');
        $this->assertEquals(Ticket::STATUS_OPEN, $ticket->fresh()->status);

        // 8 & 9. Developer picks & validates issue
        $lifecycle = app(TicketLifecycleService::class);
        $ticket = $lifecycle->pickTicket($ticket->fresh(), $dev);
        $this->assertEquals(Ticket::STATUS_PICKED, $ticket->status);
        $ticket = $lifecycle->markValid($ticket, $dev, 'Confirmed bug');
        $this->assertEquals(Ticket::STATUS_IN_PROGRESS, $ticket->status);

        // 10. QA and Developer discuss in project group
        $group = ChatGroup::create(['project_id' => $project->id, 'name' => 'E2E War Room', 'created_by' => $qaHead->id]);
        ChatGroupMember::create(['group_id' => $group->id, 'user_id' => $qa->id, 'role' => 'member', 'joined_at' => now()]);
        ChatGroupMember::create(['group_id' => $group->id, 'user_id' => $dev->id, 'role' => 'member', 'joined_at' => now()]);
        ChatMessage::create(['group_id' => $group->id, 'sender_id' => $dev->id, 'body' => "Working on #{$ticket->ticket_no}", 'ticket_id' => $ticket->id]);

        // 11, 12, 13. Developer resolves -> QA fails reverify -> Reopened
        $ticket = $lifecycle->resolveTicket($ticket, $dev, 'Fix attempt 1', 'b1');
        $this->assertEquals(Ticket::STATUS_REVERIFICATION, $ticket->status);
        $ticket = $lifecycle->reverifyTicket($ticket, $qa, false, 'Still reproduces');
        $this->assertEquals(Ticket::STATUS_REOPENED, $ticket->status);
        $this->assertEquals(1, $ticket->reopen_count);

        // 14, 15, 16. Developer resolves again -> QA passes -> Closed
        $ticket = $lifecycle->resolveTicket($ticket, $dev, 'Fix attempt 2', 'b2');
        $ticket = $lifecycle->reverifyTicket($ticket, $qa, true, 'Verified fixed');
        $this->assertEquals(Ticket::STATUS_CLOSED, $ticket->status);

        // 17. Release testing passes & sign-off completes
        $this->actingAs($qa);
        Livewire::test(\App\Livewire\Releases\ReleaseDetail::class, ['release' => $release])
            ->call('updateTestCaseStatus', $tc->id, 'passed');
        ReleaseSignoff::create(['release_id' => $release->id, 'signer_id' => $qaHead->id, 'decision' => 'approved', 'signed_at' => now()]);

        $readiness = $release->fresh()->readinessSummary();
        $this->assertTrue($readiness['is_ready']);
        $this->assertEquals(100.0, $readiness['pass_rate']);

        // 18 & 19. Analytics & immutable history/audit logs reflect the journey
        $metrics = app(AnalyticsService::class)->getTurnaroundMetrics($admin, ['project_id' => $project->id]);
        $this->assertEquals(1, $metrics['closed']);
        $this->assertEquals(100.0, $metrics['reopen_rate']);
        $this->assertGreaterThanOrEqual(6, TicketStatusHistory::where('ticket_id', $ticket->id)->count());
        $this->assertGreaterThan(0, AuditLog::count());
    }
}
