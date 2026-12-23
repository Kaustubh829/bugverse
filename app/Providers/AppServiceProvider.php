<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if (str_contains($ability, '.')) {
                $projectId = null;
                if (isset($arguments[0])) {
                    if ($arguments[0] instanceof Project) {
                        $projectId = $arguments[0]->id;
                    } elseif (is_numeric($arguments[0])) {
                        $projectId = (int) $arguments[0];
                    } elseif (is_object($arguments[0]) && isset($arguments[0]->project_id)) {
                        $projectId = (int) $arguments[0]->project_id;
                    }
                }

                return $user->hasScopedPermission($ability, $projectId);
            }

            return null;
        });

        Blade::if('scopedcan', function (string $permission, mixed $project = null) {
            $user = auth()->user();
            if (! $user) {
                return false;
            }
            $projectId = $project instanceof Project ? $project->id : (is_numeric($project) ? (int) $project : null);

            return $user->hasScopedPermission($permission, $projectId);
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by($request->input('email').'|'.$request->ip());
        });
    }
}
