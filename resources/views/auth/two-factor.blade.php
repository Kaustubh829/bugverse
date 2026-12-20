<x-layouts.guest title="Two-Factor Verification">
    <h1 class="text-base font-semibold text-bv-text mb-1">Two-Factor Authentication</h1>
    <p class="text-xs text-bv-muted mb-5">Enter the 6-digit verification code from your authenticator app.</p>

    <form method="POST" action="{{ route('login.2fa.post') }}" class="space-y-4">
        @csrf
        <div>
            <label for="code" class="bv-label">6-digit code</label>
            <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" required autofocus class="bv-input font-mono text-center tracking-widest text-base" placeholder="000000">
            @error('code') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="bv-btn-primary w-full py-2">Verify &amp; Sign in</button>
    </form>
</x-layouts.guest>
