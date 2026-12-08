<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Collectible;
use App\Models\ContentReport;
use App\Models\Season;
use App\Models\SeasonRanking;
use App\Models\Tier;
use App\Models\UserAchievement;
use App\Models\UserCollectible;
use App\Models\UserQuest;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GamificationController extends Controller
{
    public function __construct(private ProgressionService $progression) {}

    public function tiers(): JsonResponse
    {
        return response()->json([
            'tiers' => Tier::orderBy('sort_order')->get(),
        ]);
    }

    public function quests(Request $request): JsonResponse
    {
        return response()->json([
            'quests' => $this->progression->ensureDailyQuestsForUser($request->user()),
        ]);
    }

    public function claimQuest(Request $request, UserQuest $userQuest): JsonResponse
    {
        $user = $request->user();
        if ($userQuest->user_id !== $user->id) {
            abort(403);
        }

        $outcome = DB::transaction(function () use ($user, $userQuest) {
            $lockedQuest = UserQuest::with('quest')
                ->whereKey($userQuest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedQuest->completed || $lockedQuest->claimed_at !== null) {
                return null;
            }

            $lockedQuest->update(['claimed_at' => now()]);
            $quest = $lockedQuest->quest;

            return $this->progression->awardXp(
                $user,
                $quest->xp_reward,
                'quest_claim',
                "Claimed quest: {$quest->title}",
                $quest->gems_reward,
                ['quest_id' => $quest->id, 'user_quest_id' => $lockedQuest->id],
                "quest_claim:user:{$user->id}:uq:{$lockedQuest->id}"
            );
        });

        if ($outcome === null) {
            return response()->json(['message' => 'Quest is not ready to claim.'], 422);
        }

        return response()->json([
            'message' => 'Quest rewards claimed!',
            'progression' => $outcome,
        ]);
    }

    public function leaderboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $season = Season::where('is_active', true)->latest('id')->first();
        $tierSlug = $request->query('tier');

        $rankings = $season
            ? SeasonRanking::with('user.tier')
                ->where('season_id', $season->id)
                ->orderByDesc('season_xp')
                ->get()
                ->filter(fn ($r) => ! $tierSlug || ($r->user?->tier?->slug === $tierSlug))
                ->values()
                ->map(fn ($r, $idx) => [
                    'rank' => $idx + 1,
                    'user_id' => $r->user_id,
                    'name' => $r->user?->name ?? 'Learner',
                    'tier' => $r->user?->tier?->name ?? 'Novice',
                    'tier_color' => $r->user?->tier?->badge_color ?? '#58CC02',
                    'daily_streak' => $r->user?->daily_streak ?? 1,
                    'season_xp' => $r->season_xp,
                    'wins' => $r->wins,
                    'losses' => $r->losses,
                    'is_me' => $r->user_id === $user->id,
                ])
            : collect();

        return response()->json([
            'season' => $season,
            'rankings' => $rankings,
        ]);
    }

    public function collectibles(Request $request): JsonResponse
    {
        $user = $request->user();
        $ownedMap = UserCollectible::where('user_id', $user->id)
            ->get()
            ->keyBy('collectible_id');

        $items = Collectible::all()->map(function (Collectible $c) use ($ownedMap) {
            $owned = $ownedMap->get($c->id);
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
                'unlocked' => $owned !== null,
                'is_favorite' => (bool) ($owned?->is_favorite ?? false),
            ];
        });

        $unlockedAchievements = UserAchievement::where('user_id', $user->id)
            ->pluck('unlocked_at', 'achievement_id');

        $achievements = Achievement::all()->map(fn (Achievement $a) => [
            'id' => $a->id,
            'code' => $a->code,
            'title' => $a->title,
            'description' => $a->description,
            'icon' => $a->icon,
            'accent_hex' => $a->accent_hex,
            'xp_reward' => $a->xp_reward,
            'unlocked' => $unlockedAchievements->has($a->id),
        ]);

        return response()->json([
            'collectibles' => $items,
            'achievements' => $achievements,
        ]);
    }

    public function toggleFavoriteCollectible(Request $request, Collectible $collectible): JsonResponse
    {
        $owned = UserCollectible::where('user_id', $request->user()->id)
            ->where('collectible_id', $collectible->id)
            ->first();

        if (! $owned) {
            return response()->json(['message' => 'Unlock this collectible before favoriting it.'], 422);
        }

        $owned->update(['is_favorite' => ! $owned->is_favorite]);

        return response()->json(['is_favorite' => $owned->is_favorite]);
    }

    public function reportQuestion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'reason' => ['required', 'string', 'min:3', 'max:120'],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $report = ContentReport::create([
            'user_id' => $request->user()->id,
            'question_id' => $data['question_id'],
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Thanks for helping keep English Arena accurate!',
            'report' => $report,
        ], 201);
    }
}
