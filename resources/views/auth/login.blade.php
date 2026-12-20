<x-layouts.guest title="Sign in">
    <h1 class="text-base font-semibold text-bv-text mb-1">Sign in to your workspace</h1>
    <p class="text-xs text-bv-muted mb-5">Enter your credentials to access Bugverse.</p>

    @if(session('status'))
        <div class="mb-4 px-3 py-2 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="bv-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="bv-input" placeholder="you@company.com">
            @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="bv-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-[11px] text-bv-accent hover:underline">Forgot password?</a>
            </div>
            <input id="password" name="password" type="password" required class="bv-input" placeholder="••••••••">
            @error('password') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-xs text-bv-muted cursor-pointer">
            <input type="checkbox" name="remember" class="rounded border-bv-border text-bv-accent focus:ring-bv-accent">
            <span>Keep me signed in</span>
        </label>

        <button type="submit" class="bv-btn-primary w-full py-2 text-xs">Sign in</button>
    </form>

    @if(app()->environment('local'))
        <div x-data="{ open: false }" class="mt-5 pt-4 border-t border-bv-border">
            <button type="button" @click="open = !open" class="text-[11px] font-medium text-bv-subtle hover:text-bv-text flex items-center justify-between w-full">
                <span>Local Demo Accounts (password: <code class="font-mono">password</code>)</span>
                <span x-text="open ? 'Hide' : 'Show'"></span>
            </button>
            <div x-show="open" x-cloak class="mt-2.5 grid grid-cols-1 gap-1.5 text-[11px]">
                @foreach([
                    ['Super Admin', 'admin@bugverse.test'],
                    ['QA Head', 'qahead@bugverse.test'],
                    ['QA Tester', 'qa1@bugverse.test'],
                    ['Developer', 'dev1@bugverse.test'],
                    ['Project Manager', 'pm@bugverse.test'],
                ] as [$role, $demoEmail])
                    <button type="button"
                            onclick="document.getElementById('email').value='{{ $demoEmail }}'; document.getElementById('password').value='password';"
                            class="flex items-center justify-between px-2.5 py-1.5 rounded bg-bv-elevated hover:bg-bv-border/60 text-left transition-colors">
                        <span class="font-medium text-bv-text">{{ $role }}</span>
                        <span class="font-mono text-bv-subtle">{{ $demoEmail }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.guest>
