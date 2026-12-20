<?php

namespace App\Livewire;

use App\Services\AuditLogger;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use PragmaRX\Google2FA\Google2FA;

#[Layout('components.layouts.app', ['title' => 'Settings'])]
class UserSettings extends Component
{
    public string $name = '';
    public string $job_title = '';
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    public ?string $pending2faSecret = null;
    public ?string $pending2faQrSvg = null;
    public string $twoFactorCode = '';

    public array $prefs = [];

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->job_title = (string) $user->job_title;
        $this->prefs = $user->notification_preferences ?? $this->defaultPrefs();
    }

    private function defaultPrefs(): array
    {
        $events = [
            'ticket_raised', 'ticket_assigned', 'ticket_invalid', 'ticket_valid',
            'ticket_resolved', 'ticket_reopened', 'approval_pending', 'release_published', 'group_mention',
        ];
        $prefs = ['in_app' => [], 'email' => []];
        foreach ($events as $e) {
            $prefs['in_app'][$e] = true;
            $prefs['email'][$e] = true;
        }

        return $prefs;
    }

    public function saveProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ]);

        auth()->user()->update([
            'name' => $this->name,
            'job_title' => $this->job_title,
        ]);

        $this->dispatch('toast', message: 'Profile updated.');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        auth()->user()->update(['password' => Hash::make($this->new_password)]);
        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        AuditLogger::log('user.password_changed', get_class(auth()->user()), auth()->id());
        $this->dispatch('toast', message: 'Password changed.');
    }

    public function start2faSetup(): void
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();
        $this->pending2faSecret = $secret;

        $otpAuthUrl = $google2fa->getQRCodeUrl('Bugverse', auth()->user()->email, $secret);
        $renderer = new ImageRenderer(new RendererStyle(160), new SvgImageBackEnd());
        $writer = new Writer($renderer);
        $this->pending2faQrSvg = $writer->writeString($otpAuthUrl);
    }

    public function confirm2faSetup(): void
    {
        $this->validate(['twoFactorCode' => ['required', 'string', 'size:6']]);
        $google2fa = new Google2FA();
        if (! $this->pending2faSecret || ! $google2fa->verifyKey($this->pending2faSecret, $this->twoFactorCode)) {
            $this->addError('twoFactorCode', 'Invalid verification code.');

            return;
        }

        auth()->user()->update([
            'two_factor_secret' => encrypt($this->pending2faSecret),
            'two_factor_enabled' => true,
        ]);

        $this->reset(['pending2faSecret', 'pending2faQrSvg', 'twoFactorCode']);
        AuditLogger::log('user.2fa_enabled', get_class(auth()->user()), auth()->id());
        $this->dispatch('toast', message: 'Two-factor authentication enabled.');
    }

    public function disable2fa(): void
    {
        auth()->user()->update([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
        ]);
        AuditLogger::log('user.2fa_disabled', get_class(auth()->user()), auth()->id());
        $this->dispatch('toast', message: 'Two-factor authentication disabled.');
    }

    public function revokeSession(string $sessionId): void
    {
        DB::table('sessions')
            ->where('id', $sessionId)
            ->where('user_id', auth()->id())
            ->delete();
        $this->dispatch('toast', message: 'Session revoked.');
    }

    public function savePreferences(): void
    {
        auth()->user()->update(['notification_preferences' => $this->prefs]);
        $this->dispatch('toast', message: 'Notification preferences saved.');
    }

    public function render()
    {
        $sessions = DB::table('sessions')
            ->where('user_id', auth()->id())
            ->orderByDesc('last_activity')
            ->get();

        return view('livewire.user-settings', [
            'sessions' => $sessions,
            'currentSessionId' => session()->getId(),
        ]);
    }
}
