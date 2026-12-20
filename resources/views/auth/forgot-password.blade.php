<x-layouts.guest title="Forgot Password">
    <h1 class="text-base font-semibold text-bv-text mb-1">Reset your password</h1>
    <p class="text-xs text-bv-muted mb-5">Enter your account email and we'll generate a reset link.</p>

    @if(session('status'))
        <div class="mb-4 px-3 py-2 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="bv-label">Email address</label>
            <input id="email" name="email" type="email" required autofocus class="bv-input">
            @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="bv-btn-primary w-full py-2">Send Reset Link</button>
    </form>

    <div class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-xs text-bv-accent hover:underline">Back to sign in</a>
    </div>
</x-layouts.guest>
