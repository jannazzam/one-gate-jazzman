<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Policies\ProjectUserPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.url')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectUser::class, ProjectUserPolicy::class);

        RateLimiter::for('sso-login', static function (Request $request): Limit {
            $limit = max(1, (int) config('sso.rate_limits.login_per_minute', 10));
            $identifier = strtolower(trim((string) $request->input('login', '')));

            return Limit::perMinute($limit)->by($request->ip().'|'.$identifier);
        });

        RateLimiter::for('sso-exchange', static function (Request $request): Limit {
            $limit = max(1, (int) config('sso.rate_limits.exchange_per_minute', 60));
            $clientKey = trim((string) $request->input('client_key', ''));

            return Limit::perMinute($limit)->by($request->ip().'|'.$clientKey);
        });
    }
}
