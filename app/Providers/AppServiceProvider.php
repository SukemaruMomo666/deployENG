<?php

namespace App\Providers;

use App\Models\BossSession;
use App\Models\GameMatch;
use App\Models\LearningSession;
use App\Models\User;
use App\Models\UserQuest;
use App\Policies\BossSessionPolicy;
use App\Policies\GameMatchPolicy;
use App\Policies\LearningSessionPolicy;
use App\Policies\UserPolicy;
use App\Policies\UserQuestPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(LearningSession::class, LearningSessionPolicy::class);
        Gate::policy(GameMatch::class, GameMatchPolicy::class);
        Gate::policy(UserQuest::class, UserQuestPolicy::class);
        Gate::policy(BossSession::class, BossSessionPolicy::class);

        Gate::define('access-admin', function (User $user): bool {
            return $user->role === 'admin' && ! $user->is_banned;
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(240)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('mutations', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });
    }
}
