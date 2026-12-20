<?php

namespace App\Livewire;

use App\Models\ChatGroup;
use App\Models\Project;
use App\Models\RecentSearch;
use App\Models\Release;
use App\Models\ReleaseTestCase;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Component;

class GlobalCommandPalette extends Component
{
    public string $query = '';

    public function recordSearch(string $term): void
    {
        $term = trim($term);
        if (strlen($term) < 2 || ! auth()->check()) {
            return;
        }
        RecentSearch::create([
            'user_id' => auth()->id(),
            'query' => substr($term, 0, 160),
            'created_at' => now(),
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        $tickets = collect();
        $projects = collect();
        $releases = collect();
        $groups = collect();
        $testCases = collect();
        $users = collect();

        $raw = trim($this->query);

        if ($user && strlen($raw) >= 2) {
            $accessibleProjectIds = $user->hasScopedPermission('project.manage_all')
                ? null
                : $user->projectMemberships()->pluck('project_id');

            // Parse structured tokens: status:open severity:critical assignee:me project:BVX
            $tokens = preg_split('/\s+/', $raw) ?: [];
            $freeTerms = [];
            $ticketQuery = Ticket::query()->with('project:id,name,code');

            if ($accessibleProjectIds !== null) {
                $ticketQuery->whereIn('project_id', $accessibleProjectIds);
            }

            foreach ($tokens as $tok) {
                if (str_starts_with($tok, 'status:')) {
                    $ticketQuery->where('status', substr($tok, 7));
                } elseif (str_starts_with($tok, 'severity:')) {
                    $ticketQuery->where('severity', substr($tok, 9));
                } elseif (str_starts_with($tok, 'assignee:')) {
                    $val = substr($tok, 9);
                    if ($val === 'me') {
                        $ticketQuery->where('current_assignee_id', $user->id);
                    }
                } elseif (str_starts_with($tok, 'project:')) {
                    $code = strtoupper(substr($tok, 8));
                    $ticketQuery->whereHas('project', fn ($p) => $p->where('code', $code));
                } else {
                    $freeTerms[] = $tok;
                }
            }

            if (! empty($freeTerms)) {
                $free = implode(' ', $freeTerms);
                $ticketNo = ltrim($free, '#');
                $ticketQuery->where(fn ($sub) => $sub->where('ticket_no', 'like', "%{$ticketNo}%")->orWhere('title', 'like', "%{$free}%"));
            }

            $tickets = $ticketQuery->limit(6)->get();

            $q = ltrim($raw, '#');
            $projects = Project::query()
                ->when($accessibleProjectIds !== null, fn ($p) => $p->whereIn('id', $accessibleProjectIds))
                ->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"))
                ->limit(4)->get();

            $releases = Release::query()
                ->when($accessibleProjectIds !== null, fn ($r) => $r->whereIn('project_id', $accessibleProjectIds))
                ->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('version', 'like', "%{$q}%"))
                ->with('project:id,code')
                ->limit(3)->get();

            if ($user->hasScopedPermission('group.view')) {
                $groups = ChatGroup::query()
                    ->where('name', 'like', "%{$q}%")
                    ->whereHas('members', fn ($m) => $m->where('user_id', $user->id)->whereNull('removed_at'))
                    ->limit(3)->get();
            }

            $testCases = ReleaseTestCase::query()
                ->where('title', 'like', "%{$q}%")
                ->whereHas('release', fn ($r) => $accessibleProjectIds !== null ? $r->whereIn('project_id', $accessibleProjectIds) : $r)
                ->with('release:id,version')
                ->limit(3)->get();

            $users = User::where('is_active', true)->where('name', 'like', "%{$q}%")->limit(3)->get(['id', 'name', 'job_title']);
        }

        $recentSearches = $user
            ? RecentSearch::where('user_id', $user->id)->latest('created_at')->limit(5)->pluck('query')->unique()
            : collect();

        return view('livewire.global-command-palette', [
            'tickets' => $tickets,
            'projects' => $projects,
            'releases' => $releases,
            'groups' => $groups,
            'testCases' => $testCases,
            'users' => $users,
            'recentSearches' => $recentSearches,
        ]);
    }
}
