<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        Gate::define('view-admin', fn (User $user) => $user->memberships()->exists() || in_array($user->role, ['ADMIN', 'EDITOR', 'VIEWER'], true));
        Gate::define('view-project', fn (User $user, Project $project) => $user->hasProjectRole($project, ['ADMIN', 'EDITOR', 'VIEWER']));
        Gate::define('edit-project', fn (User $user, Project $project) => $user->hasProjectRole($project, ['ADMIN', 'EDITOR']));
        Gate::define('manage-project', fn (User $user, Project $project) => $user->hasProjectRole($project, ['ADMIN']));

        RateLimiter::for('evaluate', function (Request $request) {
            $keyIdentity = $request->header('X-API-Key') ?: $request->ip();

            return Limit::perMinute(60)->by($keyIdentity);
        });
    }
}
