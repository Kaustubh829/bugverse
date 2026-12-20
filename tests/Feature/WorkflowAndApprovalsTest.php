<?php

namespace Tests\Feature;

use App\Models\ApprovalDelegation;
use App\Models\ApprovalRequest;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketLifecycleService;
use App\Services\WorkflowEngineService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowAndApprovalsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_critical_ticket_enters_pending_approval_and_can_be_approved_or_rejected(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $qaHead = User::where('email', 'qahead@bugverse.test')->firstOrFail();
        $bvx = Project::where('code', 'BVX')->firstOrFail();

        $lifecycle = app(TicketLifecycleService::class);
        $engine = app(WorkflowEngineService::class);

        $ticket = $lifecycle->createTicket($qa, [
            'project_id' => $bvx->id,
            'module_id' => $bvx->modules()->first()->id,
            'severity' => 'critical',
            'priority' => 'p0',
            'title' => 'Critical payment double charge',
            'description' => '<p>Critical bug</p>',
        ]);

        $this->assertEquals(Ticket::STATUS_PENDING_APPROVAL, $ticket->status);
        $approvalReq = ApprovalRequest::where('ticket_id', $ticket->id)->firstOrFail();

        // Reject without comment must throw
        try {
            $engine->act($approvalReq, $qaHead, 'rejected', '');
            $this->fail('Expected mandatory comment exception on reject.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('mandatory', $e->getMessage());
        }

        // Approve moves ticket to Open
        $engine->act($approvalReq, $qaHead, 'approved', 'Confirmed critical');
        $this->assertEquals(Ticket::STATUS_OPEN, $ticket->fresh()->status);
    }

    public function test_approval_delegation_and_sla_escalation_command(): void
    {
        $qaHead = User::where('email', 'qahead@bugverse.test')->firstOrFail();
        $pm = User::where('email', 'pm@bugverse.test')->firstOrFail();

        ApprovalDelegation::create([
            'delegator_id' => $qaHead->id,
            'delegate_id' => $pm->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $pending = ApprovalRequest::where('status', 'pending')->firstOrFail();
        $pending->update(['due_at' => now()->subHour()]);

        $eligible = app(WorkflowEngineService::class)->resolveEligibleApprovers($pending->currentStep, $pending->ticket);
        $this->assertTrue($eligible->contains('id', $pm->id));

        $this->artisan('bugverse:process-sla-escalations')->assertExitCode(0);
        $this->assertNotNull($pending->fresh()->escalated_at);
    }
}
