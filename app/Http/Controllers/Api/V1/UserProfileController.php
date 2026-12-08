<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\UpdateAvatarRequest;
use App\Http\Requests\V1\UpdateProfileRequest;
use App\Http\Resources\V1\LearningAttemptResource;
use App\Http\Resources\V1\NotificationResource;
use App\Http\Resources\V1\TierResource;
use App\Http\Resources\V1\UserProfileResource;
use App\Http\Resources\V1\UserResource;
use App\Http\Resources\V1\UserStatisticResource;
use App\Models\LearningAttempt;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class UserProfileController extends Controller
{
    public function __construct(private XpLedgerService $xpLedger) {}

    public function showProfile(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('viewProfile', $target);
        $this->xpLedger->ensureUserDomainRecords($target);
        $target->load(['tier', 'profile', 'statistic', 'preference']);

        return response()->json([
            'user' => new UserResource($target),
            'profile' => new UserProfileResource($target->profile),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('updateProfile', $target);
        $this->xpLedger->ensureUserDomainRecords($target);

        $data = $request->validated();

        if (isset($data['name']) || isset($data['preferred_difficulty'])) {
            $userUpdates = array_filter([
                'name' => $data['name'] ?? null,
                'preferred_difficulty' => $data['preferred_difficulty'] ?? null,
            ], fn ($v) => $v !== null);

            if ($userUpdates) {
                $target->update($userUpdates);
            }
        }

        $profileFields = array_intersect_key($data, array_flip([
            'username',
            'display_name',
            'bio',
            'country_code',
            'english_level',
            'cefr_level',
            'learning_goals_json',
            'native_language',
            'daily_goal_minutes',
        ]));
        if ($profileFields) {
            $target->profile()->update($profileFields);
        }

        if (isset($data['ui_language']) && ! isset($data['locale'])) {
            $data['locale'] = $data['ui_language'];
        } elseif (isset($data['locale']) && ! isset($data['ui_language'])) {
            $data['ui_language'] = $data['locale'];
        }

        $prefFields = array_intersect_key($data, array_flip([
            'preferred_difficulty',
            'sound_enabled',
            'daily_reminders',
            'match_alerts',
            'reduced_motion',
            'locale',
            'ui_language',
            'english_variety',
            'show_translations_default',
            'immersion_mode',
        ]));
        if ($prefFields) {
            $target->preference()->update($prefFields);
        }

        return response()->json([
            'user' => new UserResource($target->fresh(['tier', 'profile', 'statistic', 'preference'])),
        ]);
    }

    public function updateAvatar(UpdateAvatarRequest $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('updateAvatar', $target);
        $this->xpLedger->ensureUserDomainRecords($target);

        $avatarUrl = null;
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store("avatars/{$target->id}", 'public');
            $avatarUrl = Storage::disk('public')->url($path);
        } elseif ($preset = $request->validated('avatar_preset')) {
            $avatarUrl = "/avatars/{$preset}.svg";
        }

        if ($avatarUrl) {
            $target->update(['avatar_url' => $avatarUrl]);
            $target->profile()->update(['avatar_url' => $avatarUrl, 'avatar_disk' => 'public']);
        }

        return response()->json([
            'avatar_url' => $avatarUrl,
            'user' => new UserResource($target->fresh(['tier', 'profile'])),
        ]);
    }

    public function statistics(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('viewStatistics', $target);
        $this->xpLedger->ensureUserDomainRecords($target);

        return response()->json([
            'statistics' => new UserStatisticResource($target->statistic),
        ]);
    }

    public function tier(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('viewProfile', $target);
        $this->xpLedger->ensureUserDomainRecords($target);

        $target->load('tier');
        $currentTier = $target->tier ?? $this->xpLedger->resolveTierForXp((int) $target->xp);
        $nextTier = $currentTier
            ? Tier::where('sort_order', '>', $currentTier->sort_order)->orderBy('sort_order')->first()
            : null;

        return response()->json([
            'xp' => (int) $target->xp,
            'level' => (int) $target->level,
            'current_tier' => $currentTier ? new TierResource($currentTier) : null,
            'next_tier' => $nextTier ? new TierResource($nextTier) : null,
            'xp_to_next_tier' => $nextTier ? max(0, $nextTier->min_xp - $target->xp) : 0,
            'tier_history' => $target->userTiers()->with('tier')->latest('achieved_at')->get(),
        ]);
    }

    public function history(Request $request, ?User $user = null): JsonResponse
    {
        $target = $user ?? $request->user();
        Gate::authorize('viewHistory', $target);

        $attempts = LearningAttempt::with(['question.learningCategory'])
            ->where('user_id', $target->id)
            ->latest('attempted_at')
            ->limit(25)
            ->get();

        $xpLedger = $target->xpTransactions()->latest()->limit(25)->get();

        return response()->json([
            'attempts' => LearningAttemptResource::collection($attempts),
            'xp_transactions' => $xpLedger,
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = $request->user()->appNotifications()->limit(50)->get();

        return response()->json([
            'unread_count' => $items->whereNull('read_at')->count(),
            'notifications' => NotificationResource::collection($items),
        ]);
    }

    public function markNotificationRead(Request $request, UserNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'notification' => new NotificationResource($notification->fresh()),
        ]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }
}
