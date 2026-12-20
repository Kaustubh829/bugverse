<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="text-lg font-semibold text-bv-text tracking-tight">Settings</h1>
        <p class="text-xs text-bv-muted">Manage your profile, security, active sessions, and notification channels.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Profile --}}
        <form wire:submit="saveProfile" class="bv-card p-4 space-y-3">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Profile</h2>
            <div>
                <label class="bv-label">Full Name</label>
                <input wire:model="name" type="text" class="bv-input">
                @error('name') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bv-label">Job Title</label>
                <input wire:model="job_title" type="text" class="bv-input">
            </div>
            <div>
                <label class="bv-label">Email</label>
                <input type="text" value="{{ auth()->user()->email }}" disabled class="bv-input opacity-60">
            </div>
            <button type="submit" class="bv-btn-primary">Save Profile</button>
        </form>

        {{-- Password --}}
        <form wire:submit="updatePassword" class="bv-card p-4 space-y-3">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Change Password</h2>
            <div>
                <label class="bv-label">Current Password</label>
                <input wire:model="current_password" type="password" class="bv-input">
                @error('current_password') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bv-label">New Password</label>
                <input wire:model="new_password" type="password" class="bv-input">
                @error('new_password') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="bv-label">Confirm New Password</label>
                <input wire:model="new_password_confirmation" type="password" class="bv-input">
            </div>
            <button type="submit" class="bv-btn-secondary">Update Password</button>
        </form>
    </div>

    {{-- Personalization --}}
    <form wire:submit="savePersonalization" class="bv-card p-4 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Workspace Personalization</h2>
                <p class="text-xs text-bv-muted mt-0.5">Saved to your account across devices.</p>
            </div>
            <button type="submit" class="bv-btn-primary">Save Personalization</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <div>
                <label class="bv-label">Theme</label>
                <select wire:model="theme" class="bv-input">
                    <option value="light">Light</option>
                    <option value="dark">Dark</option>
                    <option value="system">System</option>
                </select>
            </div>
            <div>
                <label class="bv-label">Display Density</label>
                <select wire:model="density" class="bv-input">
                    <option value="comfortable">Comfortable</option>
                    <option value="compact">Compact</option>
                </select>
            </div>
            <div>
                <label class="bv-label">Default Project</label>
                <select wire:model="defaultProjectId" class="bv-input">
                    <option value="">All Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="bv-label">Default Ticket View</label>
                <select wire:model="defaultTicketView" class="bv-input">
                    <option value="list">List View</option>
                    <option value="kanban">Kanban Board</option>
                </select>
            </div>
        </div>

        <div>
            <label class="bv-label">Pinned Sidebar Quick Links</label>
            <div class="flex flex-wrap gap-3 text-xs">
                @foreach([
                    'overview' => 'Overview',
                    'workspace' => 'My Workspace',
                    'tickets.index' => 'All Tickets',
                    'tickets.kanban' => 'Kanban Board',
                    'approvals.index' => 'Approvals',
                    'discussions.index' => 'Discussions',
                    'releases.index' => 'Releases',
                    'analytics.index' => 'Analytics',
                ] as $rKey => $rLabel)
                    <label class="flex items-center gap-1.5">
                        <input type="checkbox" wire:model="pinnedNav" value="{{ $rKey }}" class="rounded border-bv-border text-bv-accent">
                        <span>{{ $rLabel }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="pt-3 border-t border-bv-border text-[11px] text-bv-subtle flex flex-wrap gap-4">
            <span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">Ctrl+K</kbd> Command Palette</span>
            <span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">?</kbd> Keyboard Shortcuts</span>
            <span><kbd class="px-1.5 py-0.5 font-mono bg-bv-elevated border border-bv-border rounded">Esc</kbd> Close Dialogs</span>
        </div>
    </form>

    {{-- Two-Factor Authentication --}}
    <div class="bv-card p-4 space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Two-Factor Authentication (TOTP)</h2>
                <p class="text-xs text-bv-muted mt-0.5">Protect your account with an authenticator app.</p>
            </div>
            @if(auth()->user()->two_factor_enabled)
                <button wire:click="disable2fa" class="bv-btn-danger">Disable 2FA</button>
            @elseif(!$pending2faSecret)
                <button wire:click="start2faSetup" class="bv-btn-primary">Enable 2FA</button>
            @endif
        </div>

        @if($pending2faSecret)
            <div class="p-3 rounded-md bg-bv-elevated border border-bv-border flex flex-col sm:flex-row items-center gap-4">
                <div class="bg-white p-2 rounded">{!! $pending2faQrSvg !!}</div>
                <div class="space-y-2 flex-1">
                    <p class="text-xs text-bv-text">Scan this QR code with Google Authenticator or 1Password, or enter secret: <code class="font-mono font-semibold">{{ $pending2faSecret }}</code></p>
                    <div class="flex items-center gap-2">
                        <input wire:model="twoFactorCode" type="text" maxlength="6" placeholder="6-digit code" class="bv-input w-36 font-mono">
                        <button wire:click="confirm2faSetup" class="bv-btn-primary">Verify &amp; Activate</button>
                    </div>
                    @error('twoFactorCode') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        @endif
    </div>

    {{-- Notification Preferences --}}
    <div class="bv-card p-4 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Notification Preferences</h2>
            <button wire:click="savePreferences" class="bv-btn-primary">Save Preferences</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr>
                        <th class="bv-table-th">Event</th>
                        <th class="bv-table-th text-center">In-App Bell</th>
                        <th class="bv-table-th text-center">Email</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach([
                        'ticket_raised' => 'Ticket Raised',
                        'ticket_assigned' => 'Ticket Picked / Reassigned',
                        'ticket_invalid' => 'Marked Invalid',
                        'ticket_valid' => 'Marked Valid',
                        'ticket_resolved' => 'Ticket Resolved',
                        'ticket_reopened' => 'Ticket Reopened',
                        'approval_pending' => 'Approval Pending / Escalated',
                        'release_published' => 'New Release Published',
                        'group_mention' => 'Chat @Mention / Message',
                    ] as $key => $label)
                        <tr>
                            <td class="bv-table-td font-medium">{{ $label }}</td>
                            <td class="bv-table-td text-center">
                                <input type="checkbox" wire:model="prefs.in_app.{{ $key }}" class="rounded border-bv-border text-bv-accent">
                            </td>
                            <td class="bv-table-td text-center">
                                <input type="checkbox" wire:model="prefs.email.{{ $key }}" class="rounded border-bv-border text-bv-accent">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Active Sessions --}}
    <div class="bv-card overflow-hidden">
        <div class="px-4 py-3 border-b border-bv-border">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-bv-text">Active Sessions</h2>
        </div>
        <div class="divide-y divide-bv-border/60">
            @foreach($sessions as $s)
                <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <p class="font-medium text-bv-text truncate">
                            {{ $s->ip_address ?? 'Unknown IP' }}
                            @if($s->id === $currentSessionId)
                                <span class="ml-1.5 px-1.5 py-0.5 text-[10px] rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Current</span>
                            @endif
                        </p>
                        <p class="text-[11px] text-bv-subtle truncate">{{ $s->user_agent }}</p>
                    </div>
                    @if($s->id !== $currentSessionId)
                        <button wire:click="revokeSession('{{ $s->id }}')" class="bv-btn-secondary text-rose-600">Revoke</button>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
