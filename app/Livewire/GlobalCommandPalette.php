<?php

namespace App\Livewire;

use App\Models\Project;
use App\Models\Ticket;
use Livewire\Component;

class GlobalCommandPalette extends Component
{
    public string $query = '';

    public function render()
    {
        $user = auth()->user();
        $tickets = collect();
        $projects = collect();

        if ($user && strlen(trim($this->query)) >= 2) {
            $q = trim($this->query);
            $ticketQuery = Ticket::query()
                ->with('project:id,name,code')
                ->where(function ($sub) use ($q) {
                    $sub->where('ticket_no', 'like', "%{$q}%")
                        ->orWhere('title', 'like', "%{$q}%");
                });

            if (! $user->hasScopedPermission('project.manage_all')) {
                $ticketQuery->whereIn('project_id', $user->projectMemberships()->pluck('project_id'));
            }

            $tickets = $ticketQuery->limit(6)->get();

            $projectQuery = Project::query()
                ->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));
            if (! $user->hasScopedPermission('project.manage_all')) {
                $projectQuery->whereIn('id', $user->projectMemberships()->pluck('project_id'));
            }
            $projects = $projectQuery->limit(4)->get();
        }

        return view('livewire.global-command-palette', [
            'tickets' => $tickets,
            'projects' => $projects,
        ]);
    }
}
