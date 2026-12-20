<?php

namespace Database\Seeders;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\ChatGroup;
use App\Models\ChatGroupMember;
use App\Models\ChatMessage;
use App\Models\ChatMessageReaction;
use App\Models\ChatMessageRead;
use App\Models\LoginAudit;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\ProjectMember;
use App\Models\ProjectModule;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketComment;
use App\Models\TicketStatusHistory;
use App\Models\TicketValidation;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\WorkflowVersion;
use App\Notifications\BugverseNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $roles = Role::where('project_id', 0)->get()->keyBy('name');

        // 1. Users
        $admin = User::firstOrCreate(['email' => 'admin@bugverse.test'], [
            'name' => 'Elena Vance',
            'password' => Hash::make('password'),
            'job_title' => 'VP of Engineering',
            'avatar_color' => '#5B5BD6',
            'is_active' => true,
        ]);
        $admin->assignRole($roles['Super Admin']);

        $qaHead = User::firstOrCreate(['email' => 'qahead@bugverse.test'], [
            'name' => 'Marcus Chen',
            'password' => Hash::make('password'),
            'job_title' => 'Head of Quality Assurance',
            'avatar_color' => '#0EA5E9',
            'reporting_manager_id' => $admin->id,
            'is_active' => true,
        ]);
        $qaHead->assignRole($roles['QA Head']);

        $qa1 = User::firstOrCreate(['email' => 'qa1@bugverse.test'], [
            'name' => 'Priya Nair',
            'password' => Hash::make('password'),
            'job_title' => 'Senior QA Engineer',
            'avatar_color' => '#10B981',
            'reporting_manager_id' => $qaHead->id,
            'is_active' => true,
        ]);
        $qa1->assignRole($roles['QA Tester']);

        $qa2 = User::firstOrCreate(['email' => 'qa2@bugverse.test'], [
            'name' => 'Liam O\'Connor',
            'password' => Hash::make('password'),
            'job_title' => 'QA Automation Tester',
            'avatar_color' => '#F59E0B',
            'reporting_manager_id' => $qaHead->id,
            'is_active' => true,
        ]);
        $qa2->assignRole($roles['QA Tester']);

        $dev1 = User::firstOrCreate(['email' => 'dev1@bugverse.test'], [
            'name' => 'Aria Takahashi',
            'password' => Hash::make('password'),
            'job_title' => 'Staff Backend Engineer',
            'avatar_color' => '#8B5CF6',
            'reporting_manager_id' => $admin->id,
            'is_active' => true,
        ]);
        $dev1->assignRole($roles['Developer']);

        $dev2 = User::firstOrCreate(['email' => 'dev2@bugverse.test'], [
            'name' => 'Mateo Silva',
            'password' => Hash::make('password'),
            'job_title' => 'Frontend Platform Engineer',
            'avatar_color' => '#EC4899',
            'reporting_manager_id' => $admin->id,
            'is_active' => true,
        ]);
        $dev2->assignRole($roles['Developer']);

        $pm = User::firstOrCreate(['email' => 'pm@bugverse.test'], [
            'name' => 'Hannah Brooks',
            'password' => Hash::make('password'),
            'job_title' => 'Product Manager',
            'avatar_color' => '#6366F1',
            'reporting_manager_id' => $admin->id,
            'is_active' => true,
        ]);
        $pm->assignRole($roles['Project Manager']);

        $allUsers = [$admin, $qaHead, $qa1, $qa2, $dev1, $dev2, $pm];

        // 2. Five realistic projects
        $projectDefs = [
            ['code' => 'BVX', 'name' => 'Bugverse Core Platform', 'desc' => 'Core SaaS web application, RBAC engine, and real-time workspace.', 'modules' => ['Authentication', 'Ticket Engine', 'Workflow Builder', 'WebSockets'], 'envs' => ['Production', 'Staging', 'QA-Sandbox']],
            ['code' => 'PAY', 'name' => 'PayFlow Gateway', 'desc' => 'High-throughput payment orchestration, webhooks, and ledger reconciliation.', 'modules' => ['Checkout API', 'Webhooks', 'Settlements', 'Fraud Guard'], 'envs' => ['Sandbox', 'Staging', 'Production']],
            ['code' => 'AUR', 'name' => 'Aurora Web Portal', 'desc' => 'Customer self-service portal, billing views, and responsive dashboards.', 'modules' => ['Dashboard UI', 'Onboarding', 'Reports', 'Notifications'], 'envs' => ['QA-1', 'Staging', 'Production']],
            ['code' => 'NEX', 'name' => 'Nexus Analytics', 'desc' => 'Streaming metrics pipeline, percentile aggregations, and PDF/XLSX exports.', 'modules' => ['Query Engine', 'Charts UI', 'Export Worker'], 'envs' => ['Staging', 'Production']],
            ['code' => 'SYN', 'name' => 'SyncHub API', 'desc' => 'REST API gateway, Sanctum token lifecycle, and rate limiting layer.', 'modules' => ['API Gateway', 'Rate Limiter', 'Token Auth'], 'envs' => ['Dev', 'Staging', 'Production']],
        ];

        $projects = [];
        foreach ($projectDefs as $idx => $def) {
            $project = Project::firstOrCreate(['code' => $def['code']], [
                'name' => $def['name'],
                'description' => $def['desc'],
                'status' => 'active',
                'start_date' => now()->subMonths(4 - min($idx, 3)),
                'ticket_sequence' => 100,
                'require_reassign_reason' => true,
                'created_by' => $admin->id,
            ]);

            foreach ($def['modules'] as $m) {
                ProjectModule::firstOrCreate(['project_id' => $project->id, 'name' => $m]);
            }
            foreach ($def['envs'] as $e) {
                ProjectEnvironment::firstOrCreate(['project_id' => $project->id, 'name' => $e]);
            }

            // Assign members; demonstrate project-level role override on SYN for dev1 -> Project Manager (read-only)
            $memberMap = [
                [$admin->id, $roles['Super Admin']->id],
                [$qaHead->id, $roles['QA Head']->id],
                [$qa1->id, $roles['QA Tester']->id],
                [$qa2->id, $roles['QA Tester']->id],
                [$dev1->id, $def['code'] === 'SYN' ? $roles['Project Manager']->id : $roles['Developer']->id],
                [$dev2->id, $roles['Developer']->id],
                [$pm->id, $roles['Project Manager']->id],
            ];
            foreach ($memberMap as [$uid, $rid]) {
                ProjectMember::updateOrCreate(
                    ['project_id' => $project->id, 'user_id' => $uid],
                    ['role_id' => $rid]
                );
            }

            $projects[$def['code']] = $project;
        }

        // 3. Approval Workflow (Versioned)
        $workflow = Workflow::firstOrCreate(['name' => 'Critical Bug QA Head Sign-Off'], [
            'project_id' => null,
            'description' => 'Requires QA Head review before critical-severity bugs enter the developer queue.',
            'trigger_event' => 'critical_severity',
            'conditions' => ['severities' => ['critical']],
            'fallback_status' => Ticket::STATUS_DRAFT,
            'is_active' => true,
            'current_version' => 1,
            'created_by' => $admin->id,
        ]);

        $wfVersion = WorkflowVersion::firstOrCreate(['workflow_id' => $workflow->id, 'version' => 1], [
            'definition' => ['trigger' => 'critical_severity', 'steps' => [['step_name' => 'QA Head Triage Approval', 'approver_type' => 'role']]],
            'created_by' => $admin->id,
            'created_at' => now()->subDays(10),
        ]);

        $wfStep = WorkflowStep::firstOrCreate(['workflow_version_id' => $wfVersion->id, 'step_order' => 1], [
            'step_name' => 'QA Head Triage Approval',
            'approver_type' => 'role',
            'approver_id' => $roles['QA Head']->id,
            'approval_mode' => 'sequential',
            'sla_hours' => 4,
            'escalate_to_user_id' => $admin->id,
        ]);

        // 4. Releases
        $bvx = $projects['BVX'];
        $pay = $projects['PAY'];
        $aur = $projects['AUR'];

        $rel1 = Release::firstOrCreate(['project_id' => $bvx->id, 'version' => 'v2.4.0'], [
            'developer_id' => $dev1->id,
            'build_number' => '2026.12.18.1',
            'title' => 'Real-time WebSocket Reconnection & RBAC Matrix v2',
            'release_date' => now()->subDays(3)->toDateString(),
            'change_log' => '<p><strong>Highlights</strong></p><ul><li>Added exponential backoff for Reverb Echo reconnects.</li><li>Optimized project-scoped permission caching by 45%.</li></ul>',
            'test_guide' => '<p><strong>What to test:</strong></p><ol><li>Drop network for 10s in Discussion Groups and verify auto-reconnect.</li><li>Switch project scope for a developer and verify button visibility.</li></ol>',
            'test_data' => 'Use qa1@bugverse.test and dev1@bugverse.test across BVX and SYN projects.',
            'expected_results' => 'Messages sync within 1s after reconnect; unauthorized buttons do not render in DOM.',
            'known_limitations' => 'Safari private mode may require manual refresh on WebSocket sleep.',
            'status' => 'published',
            'published_at' => now()->subDays(3),
            'revision_number' => 1,
        ]);

        $rel2 = Release::firstOrCreate(['project_id' => $pay->id, 'version' => 'v1.9.2'], [
            'developer_id' => $dev2->id,
            'build_number' => '2026.12.19.4',
            'title' => 'Idempotent Webhook Retries & Currency Rounding Fix',
            'release_date' => now()->subDays(1)->toDateString(),
            'change_log' => '<p>Fixed JPY zero-decimal rounding in settlement ledger and added idempotency key header validation.</p>',
            'test_guide' => '<p>Send duplicate webhook payloads with identical <code>X-Idempotency-Key</code> and verify single ledger entry.</p>',
            'status' => 'published',
            'published_at' => now()->subDays(1),
            'revision_number' => 1,
        ]);

        Release::firstOrCreate(['project_id' => $aur->id, 'version' => 'v3.1.0-rc1'], [
            'developer_id' => $dev2->id,
            'build_number' => '2026.12.20.2',
            'title' => 'Dark Mode Contrast & Table Keyboard Navigation',
            'release_date' => now()->toDateString(),
            'change_log' => '<p>Draft release notes for upcoming UI polish sprint.</p>',
            'test_guide' => '<p>Pending final QA checklist.</p>',
            'status' => 'draft',
            'revision_number' => 1,
        ]);

        // 5. Realistic Tickets across all lifecycle stages
        if (Ticket::count() === 0) {
            $seedTickets = [
                [
                    'project' => $bvx, 'title' => 'Session expires prematurely during WebSocket idle reconnect',
                    'severity' => 'high', 'priority' => 'p1', 'status' => Ticket::STATUS_OPEN,
                    'raiser' => $qa1, 'assignee' => null, 'release' => $rel1, 'hours_ago' => 6,
                ],
                [
                    'project' => $bvx, 'title' => 'Critical: Cross-project filter leak when switching workspaces rapidly',
                    'severity' => 'critical', 'priority' => 'p0', 'status' => Ticket::STATUS_PENDING_APPROVAL,
                    'raiser' => $qa1, 'assignee' => null, 'release' => $rel1, 'hours_ago' => 2, 'needs_approval' => true,
                ],
                [
                    'project' => $bvx, 'title' => 'Permission matrix bulk-toggle skips newly created custom roles',
                    'severity' => 'medium', 'priority' => 'p2', 'status' => Ticket::STATUS_PICKED,
                    'raiser' => $qa2, 'assignee' => $dev1, 'release' => $rel1, 'hours_ago' => 14,
                ],
                [
                    'project' => $pay, 'title' => 'JPY settlement total off by 100x on partial refund webhook',
                    'severity' => 'critical', 'priority' => 'p0', 'status' => Ticket::STATUS_IN_PROGRESS,
                    'raiser' => $qa1, 'assignee' => $dev2, 'release' => $rel2, 'hours_ago' => 18,
                ],
                [
                    'project' => $pay, 'title' => 'Idempotency key header treated case-sensitively on Nginx proxy',
                    'severity' => 'high', 'priority' => 'p1', 'status' => Ticket::STATUS_REVERIFICATION,
                    'raiser' => $qa2, 'assignee' => $dev2, 'release' => $rel2, 'hours_ago' => 30,
                ],
                [
                    'project' => $pay, 'title' => 'Webhook signature timestamp tolerance rejects valid 30s skew',
                    'severity' => 'medium', 'priority' => 'p2', 'status' => Ticket::STATUS_REOPENED,
                    'raiser' => $qa1, 'assignee' => $dev1, 'release' => $rel2, 'hours_ago' => 48, 'reopen_count' => 1,
                ],
                [
                    'project' => $aur, 'title' => 'CSV export truncates UTF-8 emojis in ticket titles on Excel Windows',
                    'severity' => 'low', 'priority' => 'p3', 'status' => Ticket::STATUS_CLOSED,
                    'raiser' => $qa2, 'assignee' => $dev2, 'release' => null, 'hours_ago' => 96,
                ],
                [
                    'project' => $aur, 'title' => 'Mobile Kanban column scroll locks vertical page swipe on iOS',
                    'severity' => 'medium', 'priority' => 'p2', 'status' => Ticket::STATUS_INVALID,
                    'raiser' => $qa2, 'assignee' => $dev2, 'release' => null, 'hours_ago' => 22,
                ],
                [
                    'project' => $projects['NEX'], 'title' => 'P90 turnaround calculation includes draft tickets in denominator',
                    'severity' => 'high', 'priority' => 'p1', 'status' => Ticket::STATUS_CLOSED,
                    'raiser' => $qa1, 'assignee' => $dev1, 'release' => null, 'hours_ago' => 120,
                ],
                [
                    'project' => $projects['SYN'], 'title' => 'Draft: Rate limiter burst header missing on 429 JSON response',
                    'severity' => 'low', 'priority' => 'p3', 'status' => Ticket::STATUS_DRAFT,
                    'raiser' => $qa1, 'assignee' => null, 'release' => null, 'hours_ago' => 1,
                ],
            ];

            $createdTickets = [];
            foreach ($seedTickets as $item) {
                $proj = $item['project'];
                $proj->increment('ticket_sequence');
                $ticketNo = $proj->code.'-'.$proj->ticket_sequence;
                $module = $proj->modules()->first();
                $env = $proj->environments()->first();
                $raisedAt = $item['status'] === Ticket::STATUS_DRAFT ? null : now()->subHours($item['hours_ago']);

                $t = Ticket::create([
                    'project_id' => $proj->id,
                    'ticket_no' => $ticketNo,
                    'title' => $item['title'],
                    'description' => '<p>Observed during structured QA regression pass. Reproducible consistently in '.$env->name.'.</p>',
                    'steps_to_reproduce' => "<ol><li>Navigate to {$module->name}.</li><li>Trigger the action with valid test payload.</li><li>Observe incorrect state/output.</li></ol>",
                    'expected_result' => '<p>System completes operation cleanly with accurate state & status code.</p>',
                    'actual_result' => '<p>Unexpected behavior logged; see attached trace/notes.</p>',
                    'module_id' => $module->id,
                    'environment_id' => $env->id,
                    'build_version' => 'build-2026.12.'.rand(10, 20),
                    'severity' => $item['severity'],
                    'priority' => $item['priority'],
                    'status' => $item['status'],
                    'release_id' => $item['release']?->id,
                    'raised_by' => $item['raiser']->id,
                    'current_assignee_id' => $item['assignee']?->id,
                    'reopen_count' => $item['reopen_count'] ?? 0,
                    'raised_at' => $raisedAt,
                    'picked_at' => $item['assignee'] ? $raisedAt?->copy()->addHours(1) : null,
                    'validated_at' => in_array($item['status'], [Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_REVERIFICATION, Ticket::STATUS_CLOSED, Ticket::STATUS_REOPENED, Ticket::STATUS_INVALID], true) ? $raisedAt?->copy()->addHours(2) : null,
                    'resolved_at' => in_array($item['status'], [Ticket::STATUS_REVERIFICATION, Ticket::STATUS_CLOSED], true) ? $raisedAt?->copy()->addHours(6) : null,
                    'closed_at' => $item['status'] === Ticket::STATUS_CLOSED ? $raisedAt?->copy()->addHours(9) : null,
                    'sla_due_at' => $raisedAt?->copy()->addHours(12),
                    'resolution_note' => in_array($item['status'], [Ticket::STATUS_REVERIFICATION, Ticket::STATUS_CLOSED], true) ? '<p>Normalized header handling and added regression unit test.</p>' : null,
                    'invalid_reason' => $item['status'] === Ticket::STATUS_INVALID ? 'Tested on iOS 18 Safari and vertical swipe is handled natively outside container.' : null,
                    'workflow_version_id' => ! empty($item['needs_approval']) ? $wfVersion->id : null,
                    'created_at' => $raisedAt ?? now(),
                ]);

                TicketStatusHistory::create([
                    'ticket_id' => $t->id,
                    'from_status' => null,
                    'to_status' => $item['status'] === Ticket::STATUS_DRAFT ? Ticket::STATUS_DRAFT : Ticket::STATUS_OPEN,
                    'actor_id' => $item['raiser']->id,
                    'comment' => $item['status'] === Ticket::STATUS_DRAFT ? 'Saved as draft' : 'Ticket raised',
                    'created_at' => $raisedAt ?? now(),
                ]);

                if ($item['assignee']) {
                    TicketAssignment::create([
                        'ticket_id' => $t->id,
                        'from_user_id' => null,
                        'to_user_id' => $item['assignee']->id,
                        'assigned_by' => $item['assignee']->id,
                        'reason' => 'Self-assigned (picked)',
                        'assigned_at' => $raisedAt?->copy()->addHours(1) ?? now(),
                    ]);
                }

                if ($item['status'] === Ticket::STATUS_INVALID) {
                    TicketValidation::create([
                        'ticket_id' => $t->id,
                        'developer_id' => $item['assignee']->id,
                        'result' => 'invalid',
                        'reason' => $t->invalid_reason,
                        'decided_at' => $raisedAt?->copy()->addHours(2) ?? now(),
                    ]);
                }

                if (! empty($item['needs_approval'])) {
                    ApprovalRequest::create([
                        'ticket_id' => $t->id,
                        'workflow_version_id' => $wfVersion->id,
                        'current_step_id' => $wfStep->id,
                        'trigger_event' => 'critical_severity',
                        'status' => 'pending',
                        'target_status_on_approve' => Ticket::STATUS_OPEN,
                        'fallback_status' => Ticket::STATUS_DRAFT,
                        'due_at' => now()->addHours(3),
                    ]);
                }

                TicketComment::create([
                    'ticket_id' => $t->id,
                    'user_id' => $item['raiser']->id,
                    'body' => 'Attached reproduction steps from staging run. Happy to pair on reproducing this.',
                ]);

                $createdTickets[$proj->code][] = $t;
            }

            // 6. Discussion Groups (WhatsApp-style)
            $bvxGroup = ChatGroup::create([
                'project_id' => $bvx->id,
                'name' => 'BVX Core Triage',
                'description' => 'Live QA & Dev bug coordination for Bugverse Core.',
                'created_by' => $qaHead->id,
                'allow_removed_history' => false,
            ]);

            foreach ([$qaHead, $qa1, $qa2, $dev1, $dev2] as $u) {
                ChatGroupMember::create([
                    'group_id' => $bvxGroup->id,
                    'user_id' => $u->id,
                    'role' => $u->id === $qaHead->id ? 'admin' : 'member',
                    'joined_at' => now()->subDays(5),
                ]);
            }

            $firstBvxTicket = $createdTickets['BVX'][0] ?? null;
            $m1 = ChatMessage::create([
                'group_id' => $bvxGroup->id,
                'sender_id' => $qa1->id,
                'body' => "Hey team, we just logged #{$firstBvxTicket?->ticket_no} from the v2.4.0 reconnect test pass.",
                'ticket_id' => $firstBvxTicket?->id,
                'created_at' => now()->subMinutes(45),
            ]);

            $m2 = ChatMessage::create([
                'group_id' => $bvxGroup->id,
                'sender_id' => $dev1->id,
                'body' => '@Priya Nair thanks! Looking at the Reverb heartbeat config now.',
                'reply_to_id' => $m1->id,
                'mentions' => [$qa1->id],
                'created_at' => now()->subMinutes(30),
            ]);

            ChatMessageReaction::create(['message_id' => $m2->id, 'user_id' => $qa1->id, 'emoji' => '👍', 'created_at' => now()]);
            ChatMessageRead::create(['message_id' => $m1->id, 'user_id' => $dev1->id, 'read_at' => now()]);

            $payGroup = ChatGroup::create([
                'project_id' => $pay->id,
                'name' => 'PayFlow Release War Room',
                'description' => 'v1.9.2 verification and webhook debugging.',
                'created_by' => $qaHead->id,
                'allow_removed_history' => true,
            ]);
            foreach ([$qaHead, $qa1, $dev2] as $u) {
                ChatGroupMember::create([
                    'group_id' => $payGroup->id,
                    'user_id' => $u->id,
                    'role' => $u->id === $qaHead->id ? 'admin' : 'member',
                    'joined_at' => now()->subDays(2),
                ]);
            }
            $payTicket = $createdTickets['PAY'][0] ?? null;
            ChatMessage::create([
                'group_id' => $payGroup->id,
                'sender_id' => $dev2->id,
                'body' => "Investigating #{$payTicket?->ticket_no} — JPY multiplier check is in CurrencyNormalizer.",
                'ticket_id' => $payTicket?->id,
                'created_at' => now()->subMinutes(15),
            ]);

            // 7. Sample Notifications & Audit Logs
            $qaHead->notify(new BugverseNotification(
                'approval_pending',
                'Approval Required: BVX-102',
                'Critical bug awaits QA Head triage approval.',
                '/approvals'
            ));

            foreach ($allUsers as $u) {
                LoginAudit::create([
                    'user_id' => $u->id,
                    'email' => $u->email,
                    'status' => 'success',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Seeded Demo Session',
                    'created_at' => now()->subHours(rand(1, 24)),
                ]);
            }

            AuditLog::create([
                'actor_id' => $admin->id,
                'action' => 'system.seeded',
                'entity_type' => Project::class,
                'entity_id' => $bvx->id,
                'new_values' => ['projects' => 5, 'roles' => 5],
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
            ]);
        }
    }
}
