<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\TierResource;
use App\Models\Achievement;
use App\Models\Collectible;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserCollectible;
use App\Models\UserFriendship;
use App\Models\XpTransaction;
use App\Services\ProgressionService;
use App\Services\StreakService;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressionController extends Controller
{
    public function __construct(
        private XpLedgerService $xpLedger,
        private StreakService $streaks,
        private ProgressionService $progression,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user()->load(['tier', 'preference']);
        $this->xpLedger->ensureUserDomainRecords($user);

        $tiers = Tier::orderBy('sort_order')->get();
        $currentTier = $user->tier ?? $tiers->first();
        $nextTier = $tiers->first(fn (Tier $t) => (int) $t->min_xp > (int) $user->xp);

        $transactions = XpTransaction::where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (XpTransaction $tx) => [
                'id' => $tx->id,
                'source_type' => $tx->source_type,
                'xp_delta' => (int) $tx->xp_delta,
                'gems_delta' => (int) $tx->gems_delta,
                'balance_after_xp' => (int) $tx->balance_after_xp,
                'description' => $tx->description,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'xp' => (int) $user->xp,
            'level' => (int) $user->level,
            'gems' => (int) $user->gems,
            'current_tier' => $currentTier ? new TierResource($currentTier) : null,
            'next_tier' => $nextTier ? new TierResource($nextTier) : null,
            'tiers' => TierResource::collection($tiers),
            'streak' => $this->streaks->calendar($user, 30),
            'recent_transactions' => $transactions,
            'achievements_unlocked' => UserAchievement::where('user_id', $user->id)->count(),
            'achievements_total' => Achievement::count(),
            'collectibles_unlocked' => UserCollectible::where('user_id', $user->id)->count(),
            'collectibles_total' => Collectible::count(),
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $rows = XpTransaction::where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (XpTransaction $tx) => [
                'id' => $tx->id,
                'idempotency_key' => $tx->idempotency_key,
                'source_type' => $tx->source_type,
                'xp_delta' => (int) $tx->xp_delta,
                'gems_delta' => (int) $tx->gems_delta,
                'balance_after_xp' => (int) $tx->balance_after_xp,
                'description' => $tx->description,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'transactions' => $rows,
        ]);
    }

    public function recoverStreak(Request $request): JsonResponse
    {
        $result = $this->streaks->recoverStreak($request->user());

        return response()->json([
            'recovery' => $result,
            'streak' => $this->streaks->calendar($request->user()->fresh(['preference']), 30),
        ]);
    }

    public function updateTimezone(Request $request): JsonResponse
    {
        $data = $request->validate([
            'timezone' => ['required', 'string', 'timezone:all'],
        ]);

        $user = $request->user();
        $this->xpLedger->ensureUserDomainRecords($user);
        $user->preference()->update(['timezone' => $data['timezone']]);

        return response()->json([
            'timezone' => $data['timezone'],
            'streak' => $this->streaks->calendar($user->fresh('preference'), 30),
        ]);
    }

    public function collectibles(Request $request): JsonResponse
    {
        $user = $request->user();
        $unlocked = [];
        $this->progression->evaluateMilestones($user->fresh('tier'), $unlocked);

        $owned = UserCollectible::where('user_id', $user->id)
            ->get()
            ->keyBy('collectible_id');

        $items = Collectible::orderBy('id')->get()->map(function (Collectible $c) use ($owned) {
            /** @var UserCollectible|null $uc */
            $uc = $owned->get($c->id);

            return [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'category' => $c->category,
                'description' => $c->description,
                'unlock_hint' => $c->unlock_hint,
                'visual_type' => $c->visual_type,
                'accent_hex' => $c->accent_hex,
                'soft_hex' => $c->soft_hex,
                'unlocked' => $uc !== null,
                'is_favorite' => (bool) ($uc?->is_favorite ?? false),
                'unlocked_at' => $uc?->unlocked_at?->toIso8601String(),
            ];
        });

        return response()->json([
            'collectibles' => $items,
        ]);
    }

    public function toggleFavoriteCollectible(Request $request, Collectible $collectible): JsonResponse
    {
        $uc = UserCollectible::where('user_id', $request->user()->id)
            ->where('collectible_id', $collectible->id)
            ->first();

        if (! $uc) {
            abort(422, 'Unlock this collectible before favoriting it.');
        }

        $uc->is_favorite = ! $uc->is_favorite;
        $uc->save();

        return response()->json([
            'collectible_id' => $collectible->id,
            'is_favorite' => (bool) $uc->is_favorite,
        ]);
    }

    public function friends(Request $request): JsonResponse
    {
        $friends = UserFriendship::with(['friend.tier'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'accepted')
            ->get()
            ->map(fn (UserFriendship $f) => [
                'id' => $f->friend_id,
                'name' => $f->friend?->name,
                'email' => $f->friend?->email,
                'xp' => (int) ($f->friend?->xp ?? 0),
                'daily_streak' => (int) ($f->friend?->daily_streak ?? 0),
                'tier' => $f->friend?->tier?->name ?? 'Novice',
            ]);

        return response()->json([
            'friends' => $friends,
        ]);
    }

    public function addFriend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'email'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $user = $request->user();
        $target = ! empty($data['user_id'])
            ? User::findOrFail((int) $data['user_id'])
            : User::where('email', $data['email'] ?? '')->firstOrFail();

        if ($target->id === $user->id) {
            abort(422, 'You cannot add yourself as a friend.');
        }

        UserFriendship::firstOrCreate(['user_id' => $user->id, 'friend_id' => $target->id], ['status' => 'accepted']);
        UserFriendship::firstOrCreate(['user_id' => $target->id, 'friend_id' => $user->id], ['status' => 'accepted']);

        return response()->json([
            'message' => "{$target->name} added to your Friends leaderboard!",
        ], 201);
    }
}
