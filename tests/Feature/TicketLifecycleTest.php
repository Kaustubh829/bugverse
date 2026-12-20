<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Services\TicketLifecycleService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class TicketLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_full_ticket_lifecycle_pick_validate_resolve_reopen_and_close(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $dev1 = User::where('email', 'dev1@bugverse.test')->firstOrFail();
        $dev2 = User::where('email', 'dev2@bugverse.test')->firstOrFail();
        $bvx = Project::where('code', 'BVX')->firstOrFail();
        $module = $bvx->modules()->firstOrFail();

        /** @var TicketLifecycleService $lifecycle */
        $lifecycle = app(TicketLifecycleService::class);

        // 1. Create ticket (with XSS payload in description to verify sanitization)
        $ticket = $lifecycle->createTicket($qa, [
            'project_id' => $bvx->id,
            'module_id' => $module->id,
            'severity' => 'high',
            'priority' => 'p1',
            'title' => 'Checkout button freezes on double click',
            'description' => '<p>Broken</p><script>alert("xss")</script>',
        ]);

        $this->assertStringStartsWith('BVX-', $ticket->ticket_no);
        $this->assertEquals(Ticket::STATUS_OPEN, $ticket->status);
        $this->assertStringNotContainsString('<script>', $ticket->description);

        // 2. Pick ticket & prevent second developer from picking concurrently
        $ticket = $lifecycle->pickTicket($ticket, $dev1);
        $this->assertEquals(Ticket::STATUS_PICKED, $ticket->status);
        $this->assertEquals($dev1->id, $ticket->current_assignee_id);

        $this->expectException(\InvalidArgumentException::class);
        $lifecycle->pickTicket($ticket, $dev2);
    }

    public function test_reassignment_invalid_qa_head_decision_and_reopen_flow(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $qaHead = User::where('email', 'qahead@bugverse.test')->firstOrFail();
        $dev1 = User::where('email', 'dev1@bugverse.test')->firstOrFail();
        $dev2 = User::where('email', 'dev2@bugverse.test')->firstOrFail();
        $bvx = Project::where('code', 'BVX')->firstOrFail();

        $lifecycle = app(TicketLifecycleService::class);
        $ticket = $lifecycle->createTicket($qa, [
            'project_id' => $bvx->id,
            'module_id' => $bvx->modules()->first()->id,
            'severity' => 'medium',
            'priority' => 'p2',
            'title' => 'Validation & Reopen Flow Test',
            'description' => '<p>Test</p>',
        ]);

        $ticket = $lifecycle->pickTicket($ticket, $dev1);
        $ticket = $lifecycle->reassignTicket($ticket, $dev1, $dev2, 'Backend specialist needed');
        $this->assertEquals($dev2->id, $ticket->current_assignee_id);

        // Mark invalid -> QA Head sends back -> Developer marks valid -> Resolve -> Fail reverify -> Pass reverify
        $ticket = $lifecycle->markInvalid($ticket, $dev2, 'Could not reproduce initially');
        $this->assertEquals(Ticket::STATUS_INVALID, $ticket->status);

        $ticket = $lifecycle->qaHeadInvalidDecision($ticket, $qaHead, 'sent_back', 'Reproduced on Staging');
        $this->assertEquals(Ticket::STATUS_IN_PROGRESS, $ticket->status);

        $ticket = $lifecycle->resolveTicket($ticket, $dev2, 'Fixed race condition', 'build-99');
        $this->assertEquals(Ticket::STATUS_REVERIFICATION, $ticket->status);

        $ticket = $lifecycle->reverifyTicket($ticket, $qa, false, 'Still fails on Safari');
        $this->assertEquals(Ticket::STATUS_REOPENED, $ticket->status);
        $this->assertEquals(1, $ticket->reopen_count);
        $this->assertEquals($dev2->id, $ticket->current_assignee_id);

        $ticket = $lifecycle->resolveTicket($ticket, $dev2, 'Fixed Safari edge case', 'build-100');
        $ticket = $lifecycle->reverifyTicket($ticket, $qa, true, 'Verified fixed');
        $this->assertEquals(Ticket::STATUS_CLOSED, $ticket->status);
    }

    public function test_status_history_is_immutable(): void
    {
        $history = TicketStatusHistory::firstOrFail();
        $this->expectException(LogicException::class);
        $history->update(['comment' => 'Tampered']);
    }

    public function test_attachment_download_requires_project_access(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ticket-attachments/test.txt', 'secret log');

        $ticket = Ticket::firstOrFail();
        $att = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $ticket->raised_by,
            'file_path' => 'ticket-attachments/test.txt',
            'original_name' => 'test.txt',
            'size' => 10,
            'mime' => 'text/plain',
        ]);

        $outsider = User::create([
            'name' => 'Outsider',
            'email' => 'outsider@bugverse.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($outsider)->get(route('attachments.ticket.download', $att))->assertStatus(403);

        $member = User::where('email', 'admin@bugverse.test')->firstOrFail();
        $this->actingAs($member)->get(route('attachments.ticket.download', $att))->assertOk();
    }
}
