<?php

namespace App\Console\Commands;

use App\Services\WorkflowEngineService;
use Illuminate\Console\Command;

class ProcessSlaEscalations extends Command
{
    protected $signature = 'bugverse:process-sla-escalations';
    protected $description = 'Send SLA reminders and escalate overdue approval requests';

    public function handle(WorkflowEngineService $workflowEngine): int
    {
        $result = $workflowEngine->processSlaEscalations();
        $this->info("Processed SLA escalations: {$result['reminded']} reminded, {$result['escalated']} escalated.");

        return self::SUCCESS;
    }
}
