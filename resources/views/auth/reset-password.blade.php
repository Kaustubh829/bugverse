<x-layouts.guest title="Reset Password">
    <h1 class="text-base font-semibold text-bv-text mb-1">Set a new password</h1>
    <p class="text-xs text-bv-muted mb-5">Choose a strong password of at least 8 characters.</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="bv-label">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="bv-input">
            @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="bv-label">New password</label>
            <input id="password" name="password" type="password" required class="bv-input">
            @error('password') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="bv-label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="bv-input">
        </div>
        <button type="submit" class="bv-btn-primary w-full py-2">Update Password</button>
    </form>
</x-layouts.guest>
