@props(['title' => 'Workspace', 'breadcrumbs' => []])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Bugverse</title>
    <script>
        if (localStorage.getItem('bugverse-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-bv-bg text-bv-text antialiased overflow-hidden {{ auth()->user()?->pref('density') === 'compact' ? 'density-compact' : '' }}"
      x-data="{
          sidebarCollapsed: localStorage.getItem('bv-sidebar-collapsed') === 'true',
          mobileNav: false,
          showShortcuts: false,
          theme: localStorage.getItem('bugverse-theme') || '{{ auth()->user()?->pref('theme', 'light') }}',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('bv-sidebar-collapsed', this.sidebarCollapsed);
          },
          toggleTheme() {
              window.bugverseTheme.toggle();
              this.theme = window.bugverseTheme.get();
          }
      }"
      @keydown.window="if ($event.key === '?' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); showShortcuts = !showShortcuts; }">

    @php
        $user = auth()->user();
        $activeProjectId = session('active_project_id');
        $accessibleProjects = $user
            ? ($user->hasScopedPermission('project.manage_all')
                ? \App\Models\Project::orderBy('name')->get(['id', 'name', 'code'])
                : $user->projects()->orderBy('name')->get(['projects.id', 'projects.name', 'projects.code']))
            : collect();
        $activeProject = $activeProjectId ? $accessibleProjects->firstWhere('id', $activeProjectId) : null;

        $canAdmin = $user && (
            $user->hasScopedPermission('user.manage')
            || $user->hasScopedPermission('role.manage')
            || $user->hasScopedPermission('workflow.manage')
            || $user->hasScopedPermission('admin.settings')
            || $user->hasScopedPermission('audit.view')
        );
    @endphp

    <div class="flex h-full">
        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="mobileNav" x-cloak @click="mobileNav = false"
             class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside :class="[
                    sidebarCollapsed ? 'lg:w-16' : 'lg:w-56',
                    mobileNav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
                ]"
               class="fixed inset-y-0 left-0 z-40 w-56 lg:static flex flex-col bg-bv-surface border-r border-bv-border transition-all duration-150 shrink-0">

            {{-- Brand Header --}}
            <div class="h-12 px-3 flex items-center justify-between border-b border-bv-border shrink-0">
                <a href="{{ route('overview') }}" class="flex items-center gap-2.5 min-w-0">
                    <x-logo size="sm" />
                    <span x-show="!sidebarCollapsed" class="font-semibold text-sm tracking-tight text-bv-text truncate">Bugverse</span>
                </a>
                <button @click="toggleSidebar()" class="hidden lg:inline-flex p-1 rounded text-bv-subtle hover:text-bv-text hover:bg-bv-elevated" title="Toggle sidebar">
                    <i data-lucide="panel-left" class="w-4 h-4"></i>
                </button>
                <button @click="mobileNav = false" class="lg:hidden p-1 rounded text-bv-subtle hover:text-bv-text hover:bg-bv-elevated" title="Close menu">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-2 py-2.5 space-y-0.5 text-xs">
                @php
                    $navLink = function(string $route, string $icon, string $label, bool $active = false) {
                        $cls = $active
                            ? 'bg-bv-accent-soft text-bv-accent font-medium'
                            : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated';
                        return [$route, $icon, $label, $cls];
                    };
                @endphp

                <a href="{{ route('overview') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('overview') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Overview</span>
                </a>

                <a href="{{ route('workspace') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('workspace') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="briefcase" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">My Workspace</span>
                </a>

                @scopedcan('project.view')
                <a href="{{ route('projects.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('projects.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="folder-kanban" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Projects</span>
                </a>
                @endscopedcan

                <div class="pt-2 pb-1 px-2.5" x-show="!sidebarCollapsed">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Issues</span>
                </div>

                @scopedcan('ticket.view')
                <a href="{{ route('tickets.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('tickets.index') || request()->routeIs('tickets.show') || request()->routeIs('tickets.create') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="ticket" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">All Tickets</span>
                </a>

                <a href="{{ route('tickets.mine') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('tickets.mine') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="user-check" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">My Tickets</span>
                </a>

                <a href="{{ route('tickets.kanban') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('tickets.kanban') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="kanban" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Kanban Board</span>
                </a>
                @endscopedcan

                @scopedcan('approval.view')
                <a href="{{ route('approvals.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('approvals.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="check-square" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Approvals</span>
                </a>
                @endscopedcan

                <div class="pt-2 pb-1 px-2.5" x-show="!sidebarCollapsed">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Collaborate & Ship</span>
                </div>

                @scopedcan('group.view')
                <a href="{{ route('discussions.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('discussions.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="message-square" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Discussions</span>
                </a>
                @endscopedcan

                @scopedcan('release.view')
                <a href="{{ route('releases.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('releases.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="package-check" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Releases</span>
                </a>
                @endscopedcan

                @scopedcan('dashboard.view')
                <a href="{{ route('analytics.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('analytics.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Analytics</span>
                </a>
                @endscopedcan

                <a href="{{ route('notifications.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('notifications.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="bell" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Notifications</span>
                </a>

                @if($canAdmin)
                    <div class="pt-2 pb-1 px-2.5" x-show="!sidebarCollapsed">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-bv-subtle">Administration</span>
                    </div>
                    <a href="{{ route('admin.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('admin.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                        <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Administration</span>
                    </a>
                @endif

                <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md transition-colors {{ request()->routeIs('settings.*') ? 'bg-bv-accent-soft text-bv-accent font-medium' : 'text-bv-muted hover:text-bv-text hover:bg-bv-elevated' }}">
                    <i data-lucide="settings" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Settings</span>
                </a>
            </nav>

            {{-- User Footer --}}
            <div class="p-2.5 border-t border-bv-border shrink-0">
                <div class="flex items-center gap-2.5">
                    <x-avatar :user="$user" size="sm" />
                    <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-bv-text truncate">{{ $user?->name }}</p>
                        <p class="text-[10px] text-bv-subtle truncate">{{ $user?->roles->pluck('name')->join(', ') ?: 'Member' }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Main Column --}}
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            {{-- Top Bar --}}
            <header class="h-12 px-4 bg-bv-surface border-b border-bv-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button @click="mobileNav = !mobileNav" class="lg:hidden p-1.5 rounded-md text-bv-muted hover:bg-bv-elevated">
                        <i data-lucide="menu" class="w-4 h-4"></i>
                    </button>

                    {{-- Breadcrumbs --}}
                    <nav class="hidden sm:flex items-center gap-1.5 text-xs text-bv-subtle truncate">
                        <a href="{{ route('overview') }}" class="hover:text-bv-text">Bugverse</a>
                        @foreach($breadcrumbs as $crumb)
                            <span>/</span>
                            @if(!empty($crumb['url']))
                                <a href="{{ $crumb['url'] }}" class="hover:text-bv-text truncate">{{ $crumb['label'] }}</a>
                            @else
                                <span class="text-bv-text font-medium truncate">{{ $crumb['label'] }}</span>
                            @endif
                        @endforeach
                        @if(empty($breadcrumbs))
                            <span>/</span>
                            <span class="text-bv-text font-medium truncate">{{ $title }}</span>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Project Switcher --}}
                    <form method="POST" action="{{ route('context.project') }}" class="hidden md:block">
                        @csrf
                        <select name="project_id" onchange="this.form.submit()"
                                class="bv-select text-xs rounded-md border border-bv-border bg-bv-elevated text-bv-text py-1 pl-2.5 pr-7 focus:border-bv-accent focus:ring-1 focus:ring-bv-accent">
                            <option value="" class="bg-bv-surface text-bv-text">All Projects</option>
                            @foreach($accessibleProjects as $proj)
                                <option value="{{ $proj->id }}" class="bg-bv-surface text-bv-text" @selected($activeProjectId == $proj->id)>
                                    {{ $proj->code }} — {{ $proj->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    {{-- Global Search / Ctrl+K --}}
                    <button type="button" @click="$dispatch('open-command-palette')"
                            class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md border border-bv-border bg-bv-elevated text-xs text-bv-subtle hover:text-bv-text transition-colors">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Search</span>
                        <kbd class="hidden sm:inline px-1 py-0.5 text-[10px] font-mono bg-bv-surface border border-bv-border rounded">Ctrl+K</kbd>
                    </button>

                    {{-- Quick Create Ticket --}}
                    @scopedcan('ticket.create', $activeProjectId)
                    <a href="{{ route('tickets.create', $activeProjectId ? ['project_id' => $activeProjectId] : []) }}"
                       class="bv-btn-primary">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">New Ticket</span>
                    </a>
                    @endscopedcan

                    {{-- Notification Bell --}}
                    <livewire:notification-bell />

                    {{-- Theme Switcher --}}
                    <button @click="toggleTheme()" type="button"
                            class="p-1.5 rounded-md text-bv-muted hover:text-bv-text hover:bg-bv-elevated transition-colors"
                            title="Toggle light/dark theme">
                        <span x-show="theme === 'light'"><i data-lucide="moon" class="w-4 h-4"></i></span>
                        <span x-show="theme === 'dark'" x-cloak><i data-lucide="sun" class="w-4 h-4"></i></span>
                    </button>

                    {{-- Profile Menu --}}
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" type="button" class="flex items-center gap-1.5 p-1 rounded-md hover:bg-bv-elevated">
                            <x-avatar :user="$user" size="sm" />
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-bv-subtle hidden sm:block"></i>
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false"
                             class="absolute right-0 mt-1.5 w-52 bg-bv-surface border border-bv-border rounded-lg shadow-bv-md z-40 py-1 text-xs">
                            <div class="px-3 py-2 border-b border-bv-border">
                                <p class="font-medium text-bv-text truncate">{{ $user?->name }}</p>
                                <p class="text-[11px] text-bv-subtle truncate">{{ $user?->email }}</p>
                            </div>
                            <a href="{{ route('settings.index') }}" class="flex items-center gap-2 px-3 py-2 text-bv-text hover:bg-bv-elevated">
                                <i data-lucide="settings" class="w-3.5 h-3.5 text-bv-subtle"></i> Account & 2FA Settings
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-bv-elevated text-left">
                                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i> Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)"
                         class="mb-4 px-3.5 py-2.5 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-800/60 dark:text-emerald-200 text-xs flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                        <button @click="show = false" class="ml-3 opacity-70 hover:opacity-100">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show"
                         class="mb-4 px-3.5 py-2.5 rounded-md border border-rose-200 bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800/60 dark:text-rose-200 text-xs flex items-center justify-between">
                        <span>{{ session('error') }}</span>
                        <button @click="show = false" class="ml-3 opacity-70 hover:opacity-100">&times;</button>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <livewire:global-command-palette />

    {{-- Keyboard Shortcut Reference Modal (?) --}}
    <div x-show="showShortcuts" x-cloak @keydown.escape.window="showShortcuts = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
        <div @click.outside="showShortcuts = false" class="w-full max-w-md bv-card p-5 space-y-3">
            <div class="flex items-center justify-between border-b border-bv-border pb-2">
                <h3 class="text-sm font-semibold text-bv-text">Keyboard Shortcuts</h3>
                <button @click="showShortcuts = false" class="text-bv-subtle hover:text-bv-text">&times;</button>
            </div>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between"><span>Open Command Palette</span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">Ctrl / Cmd + K</kbd></div>
                <div class="flex justify-between"><span>Navigate Palette Results</span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">&uarr; / &darr; / Enter</kbd></div>
                <div class="flex justify-between"><span>Toggle Shortcut Help</span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">?</kbd></div>
                <div class="flex justify-between"><span>Close Modal / Palette</span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">Esc</kbd></div>
            </div>
        </div>
    </div>

    {{-- Livewire Toast Listener --}}
    <div x-data="{ toasts: [] }"
         @toast.window="let id = Date.now(); toasts.push({ id, type: $event.detail.type || 'success', message: $event.detail.message }); setTimeout(() => toasts = toasts.filter(t => t.id !== id), 4000)"
         class="fixed bottom-4 right-4 z-50 space-y-2 max-w-sm">
        <template x-for="t in toasts" :key="t.id">
            <div :class="t.type === 'error' ? 'border-rose-300 bg-rose-50 text-rose-900 dark:bg-rose-950 dark:border-rose-800 dark:text-rose-100' : 'border-bv-border bg-bv-surface text-bv-text'"
                 class="px-3.5 py-2.5 rounded-lg border shadow-bv-md text-xs flex items-center gap-2">
                <span x-text="t.message"></span>
            </div>
        </template>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
