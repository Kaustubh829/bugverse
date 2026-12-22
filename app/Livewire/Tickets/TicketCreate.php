<?php

namespace App\Livewire\Tickets;

use App\Models\Project;
use App\Models\ProjectCustomField;
use App\Models\ProjectEnvironment;
use App\Models\ProjectModule;
use App\Models\ProjectPriority;
use App\Models\ProjectSeverity;
use App\Models\Release;
use App\Models\SystemSetting;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketTemplate;
use App\Services\TicketLifecycleService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Raise Ticket'])]
class TicketCreate extends Component
{
    use WithFileUploads;

    public string $project_id = '';
    public string $module_id = '';
    public string $environment_id = '';
    public string $release_id = '';
    public string $build_version = '';
    public string $severity = 'medium';
    public string $priority = 'p2';
    public string $title = '';
    public string $description = '';
    public string $steps_to_reproduce = '';
    public string $expected_result = '';
    public string $actual_result = '';
    public array $attachments = [];

    // v2: Templates, Parent, Custom Fields, Draft Autosave
    public string $createMode = 'detailed'; // quick | detailed
    public string $template_id = '';
    public string $parent_id = '';
    public array $customFieldValues = [];
    public ?int $draftTicketId = null;
    public ?string $autosavedAt = null;

    public function mount(): void
    {
        $user = auth()->user();
        $releaseId = request()->query('release_id');
        if ($releaseId && ($rel = Release::find($releaseId))) {
            if (! $user->canAccessProject($rel->project_id)) {
                abort(403);
            }
            $this->release_id = (string) $rel->id;
            $this->project_id = (string) $rel->project_id;
            $this->build_version = (string) ($rel->build_number ?: $rel->version);
        } else {
            $this->project_id = (string) (request()->query('project_id') ?? session('active_project_id') ?? '');
        }

        if ($this->project_id === '') {
            $firstProject = $user->hasScopedPermission('project.manage_all')
                ? Project::orderBy('name')->first()
                : $user->projects()->orderBy('name')->first();
            $this->project_id = (string) ($firstProject?->id ?? '');
        }

        if ($this->project_id !== '' && ! $user->hasScopedPermission('ticket.create', (int) $this->project_id)) {
            abort(403);
        }
        if (! $user->hasScopedPermission('ticket.create')) {
            abort(403);
        }

        $this->syncProjectDefaults();
    }

    public function updatedProjectId(): void
    {
        $this->module_id = '';
        $this->environment_id = '';
        $this->release_id = '';
        $this->syncProjectDefaults();
    }

    private function syncProjectDefaults(): void
    {
        if ($this->project_id !== '') {
            $firstMod = ProjectModule::where('project_id', (int) $this->project_id)->where('is_active', true)->first();
            $this->module_id = (string) ($firstMod?->id ?? '');
        }
    }

    public function applyTemplate(string $templateId): void
    {
        if ($templateId === '') {
            return;
        }
        $tpl = TicketTemplate::find((int) $templateId);
        if (! $tpl) {
            return;
        }
        $this->severity = $tpl->default_severity;
        $this->priority = $tpl->default_priority;
        if ($tpl->title_prefix && ! str_starts_with($this->title, $tpl->title_prefix)) {
            $this->title = $tpl->title_prefix.' '.$this->title;
        }
        $this->description = $tpl->description_template;
        if ($tpl->steps_template) {
            $this->steps_to_reproduce = $tpl->steps_template;
        }
        if ($tpl->expected_template) {
            $this->expected_result = $tpl->expected_template;
        }
        $this->dispatch('toast', message: "Applied template: {$tpl->name}");
    }

    public function autosaveDraft(TicketLifecycleService $lifecycle): void
    {
        $user = auth()->user();
        if (! $this->project_id || ! $this->module_id || trim($this->title) === '' || trim($this->description) === '') {
            return;
        }
        $projectId = (int) $this->project_id;
        if (! $user->canAccessProject($projectId) || ! $user->hasScopedPermission('ticket.create', $projectId)) {
            return;
        }

        if ($this->draftTicketId && ($draft = Ticket::where('id', $this->draftTicketId)->where('status', Ticket::STATUS_DRAFT)->first())) {
            $draft->update([
                'title' => trim($this->title),
                'description' => \App\Services\HtmlSanitizer::clean($this->description),
                'steps_to_reproduce' => \App\Services\HtmlSanitizer::clean($this->steps_to_reproduce),
                'expected_result' => \App\Services\HtmlSanitizer::clean($this->expected_result),
                'actual_result' => \App\Services\HtmlSanitizer::clean($this->actual_result),
                'severity' => $this->severity,
                'priority' => $this->priority,
                'custom_fields' => $this->customFieldValues,
            ]);
        } else {
            $draft = $lifecycle->createTicket($user, [
                'project_id' => $projectId,
                'module_id' => (int) $this->module_id,
                'environment_id' => $this->environment_id ? (int) $this->environment_id : null,
                'release_id' => $this->release_id ? (int) $this->release_id : null,
                'build_version' => $this->build_version ?: null,
                'severity' => $this->severity,
                'priority' => $this->priority,
                'title' => $this->title,
                'description' => $this->description,
                'steps_to_reproduce' => $this->steps_to_reproduce,
                'expected_result' => $this->expected_result,
                'actual_result' => $this->actual_result,
            ], true);
            $this->draftTicketId = $draft->id;
        }

        $this->autosavedAt = now()->format('H:i:s');
    }

    public function submit(bool $asDraft, TicketLifecycleService $lifecycle)
    {
        $user = auth()->user();
        $projectId = (int) $this->project_id;

        if (! $user->canAccessProject($projectId) || ! $user->hasScopedPermission('ticket.create', $projectId)) {
            abort(403);
        }

        $maxFiles = (int) SystemSetting::getValue('attachments.max_files_per_ticket', 5);
        $maxMb = (int) SystemSetting::getValue('attachments.max_size_mb', 20);
        $allowedExt = implode(',', (array) SystemSetting::getValue('attachments.allowed_extensions', ['png', 'jpg', 'jpeg', 'pdf', 'log', 'txt', 'mp4']));

        $this->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'module_id' => ['required', 'exists:project_modules,id'],
            'environment_id' => ['nullable', 'exists:project_environments,id'],
            'release_id' => ['nullable', 'exists:releases,id'],
            'build_version' => ['nullable', 'string', 'max:64'],
            'severity' => ['required', 'string', 'max:40'],
            'priority' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'attachments' => ['nullable', 'array', "max:{$maxFiles}"],
            'attachments.*' => ['file', 'max:'.($maxMb * 1024), "mimes:{$allowedExt}"],
        ]);

        $ticket = $lifecycle->createTicket($user, [
            'project_id' => $projectId,
            'module_id' => (int) $this->module_id,
            'environment_id' => $this->environment_id ? (int) $this->environment_id : null,
            'release_id' => $this->release_id ? (int) $this->release_id : null,
            'build_version' => $this->build_version ?: null,
            'severity' => $this->severity,
            'priority' => $this->priority,
            'title' => $this->title,
            'description' => $this->description,
            'steps_to_reproduce' => $this->steps_to_reproduce,
            'expected_result' => $this->expected_result,
            'actual_result' => $this->actual_result,
        ], $asDraft);

        $ticket->update([
            'parent_id' => $this->parent_id ? (int) $this->parent_id : null,
            'template_id' => $this->template_id ? (int) $this->template_id : null,
            'custom_fields' => ! empty($this->customFieldValues) ? $this->customFieldValues : null,
        ]);

        if ($this->draftTicketId) {
            Ticket::where('id', $this->draftTicketId)->where('status', Ticket::STATUS_DRAFT)->delete();
        }

        foreach ($this->attachments as $file) {
            $path = $file->store('ticket-attachments', 'local');
            TicketAttachment::create([
                'ticket_id' => $ticket->id,
                'uploaded_by' => $user->id,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'context' => 'ticket',
            ]);
        }

        session()->flash('success', "Ticket {$ticket->ticket_no} created.");

        return $this->redirectRoute('tickets.show', $ticket);
    }

    public function render()
    {
        $user = auth()->user();
        $projects = $user->hasScopedPermission('project.manage_all')
            ? Project::orderBy('name')->get(['id', 'code', 'name'])
            : $user->projects()->orderBy('name')->get(['projects.id', 'projects.code', 'projects.name']);

        $modules = $this->project_id ? ProjectModule::where('project_id', (int) $this->project_id)->where('is_active', true)->get() : collect();
        $environments = $this->project_id ? ProjectEnvironment::where('project_id', (int) $this->project_id)->where('is_active', true)->get() : collect();
        $releases = $this->project_id ? Release::where('project_id', (int) $this->project_id)->where('status', 'published')->latest('published_at')->get() : collect();

        $duplicates = collect();
        if ($this->project_id && strlen(trim($this->title)) >= 4) {
            $duplicates = Ticket::where('project_id', (int) $this->project_id)
                ->where('title', 'like', '%'.trim($this->title).'%')
                ->limit(4)
                ->get(['id', 'ticket_no', 'title', 'status']);
        }

        return view('livewire.tickets.ticket-create', [
            'projects' => $projects,
            'modules' => $modules,
            'environments' => $environments,
            'releases' => $releases,
            'templates' => $this->project_id ? TicketTemplate::where('project_id', (int) $this->project_id)->orWhereNull('project_id')->get() : collect(),
            'customFields' => $this->project_id ? ProjectCustomField::where('project_id', (int) $this->project_id)->where('is_active', true)->get() : collect(),
            'parentTickets' => $this->project_id ? Ticket::where('project_id', (int) $this->project_id)->whereNull('parent_id')->latest()->limit(30)->get(['id', 'ticket_no', 'title']) : collect(),
            'severities' => ProjectSeverity::whereNull('project_id')->orderBy('sort_order')->get(),
            'priorities' => ProjectPriority::whereNull('project_id')->orderBy('sort_order')->get(),
            'duplicates' => $duplicates,
            'maxFiles' => (int) SystemSetting::getValue('attachments.max_files_per_ticket', 5),
            'maxMb' => (int) SystemSetting::getValue('attachments.max_size_mb', 20),
        ]);
    }
}
