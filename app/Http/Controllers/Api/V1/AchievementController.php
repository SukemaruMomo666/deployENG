<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AchievementResource;
use App\Models\Achievement;
use App\Models\UserAchievement;
use App\Services\ProgressionService;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AchievementController extends Controller
{
    public function __construct(
        private XpLedgerService $xpLedger,
        private ProgressionService $progression,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $unlocked = [];
        $this->progression->evaluateMilestones($user->fresh('tier'), $unlocked);

        $rows = UserAchievement::where('user_id', $user->id)
            ->get()
            ->keyBy('achievement_id');

        $achievements = Achievement::orderBy('id')->get()->map(function (Achievement $achievement) use ($rows) {
            /** @var UserAchievement|null $ua */
            $ua = $rows->get($achievement->id);
            $achievement->unlocked = $ua !== null;
            $achievement->unlocked_at = $ua?->unlocked_at?->toIso8601String();
            $achievement->claimed = $ua?->claimed_at !== null;
            $achievement->claimed_at = $ua?->claimed_at?->toIso8601String();

            return $achievement;
        });

        return response()->json([
            'achievements' => AchievementResource::collection($achievements),
        ]);
    }

    public function claim(Request $request, Achievement $achievement): JsonResponse
    {
        $user = $request->user();
        $idempotencyKey = "achievement_claim:{$user->id}:{$achievement->code}";

        $result = DB::transaction(function () use ($user, $achievement, $idempotencyKey) {
            /** @var UserAchievement|null $locked */
            $locked = UserAchievement::where('user_id', $user->id)
                ->where('achievement_id', $achievement->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                abort(422, 'Achievement is not unlocked yet.');
            }

            if ($locked->claimed_at !== null || $locked->claim_idempotency_key === $idempotencyKey) {
                $achievement->unlocked = true;
                $achievement->unlocked_at = $locked->unlocked_at?->toIso8601String();
                $achievement->claimed = true;
                $achievement->claimed_at = $locked->claimed_at?->toIso8601String();

                return [
                    'duplicate' => true,
                    'xp_awarded' => 0,
                    'achievement' => $achievement,
                    'progression' => null,
                ];
            }

            $locked->update([
                'claimed_at' => now(),
                'claim_idempotency_key' => $idempotencyKey,
            ]);

            $prog = $this->xpLedger->grant(
                $user,
                $idempotencyKey,
                (int) $achievement->xp_reward,
                'achievement_claim',
                $achievement->id,
                "Achievement Reward: {$achievement->title}",
                15,
                ['achievement_id' => $achievement->id, 'code' => $achievement->code]
            );

            $achievement->unlocked = true;
            $achievement->unlocked_at = $locked->unlocked_at?->toIso8601String();
            $achievement->claimed = true;
            $achievement->claimed_at = $locked->claimed_at?->toIso8601String();

            return [
                'duplicate' => false,
                'xp_awarded' => $prog['xp_awarded'],
                'achievement' => $achievement,
                'progression' => $prog,
            ];
        });

        return response()->json([
            'duplicate' => $result['duplicate'],
            'xp_awarded' => $result['xp_awarded'],
            'achievement' => new AchievementResource($result['achievement']),
            'progression' => $result['progression'],
        ]);
    }
}
