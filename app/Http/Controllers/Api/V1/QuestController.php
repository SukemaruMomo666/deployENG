<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\QuestResource;
use App\Models\UserQuest;
use App\Services\ProgressionService;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuestController extends Controller
{
    public function __construct(
        private XpLedgerService $xpLedger,
        private ProgressionService $progression,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $all = collect($this->progression->ensureQuestsForUser($request->user()));
        $daily = $all->filter(fn (UserQuest $uq) => ($uq->quest?->period ?? 'daily') === 'daily')->values();
        $weekly = $all->filter(fn (UserQuest $uq) => ($uq->quest?->period ?? 'daily') === 'weekly')->values();

        return response()->json([
            'quests' => QuestResource::collection($all),
            'daily_quests' => QuestResource::collection($daily),
            'weekly_quests' => QuestResource::collection($weekly),
        ]);
    }

    public function claim(Request $request, UserQuest $userQuest): JsonResponse
    {
        Gate::authorize('claim', $userQuest);

        $idempotencyKey = "quest_claim:{$userQuest->id}";

        $result = DB::transaction(function () use ($request, $userQuest, $idempotencyKey) {
            /** @var UserQuest $locked */
            $locked = UserQuest::with('quest')->where('id', $userQuest->id)->lockForUpdate()->firstOrFail();

            if (! $locked->completed) {
                abort(422, 'Quest target is not completed yet.');
            }

            if ($locked->claimed_at !== null || $locked->claim_idempotency_key === $idempotencyKey) {
                return [
                    'duplicate' => true,
                    'quest' => $locked,
                    'xp_awarded' => 0,
                ];
            }

            $locked->update([
                'claimed_at' => now(),
                'claim_idempotency_key' => $idempotencyKey,
            ]);

            $prog = $this->xpLedger->grant(
                $request->user(),
                $idempotencyKey,
                (int) $locked->quest->xp_reward,
                'quest_claim',
                $locked->id,
                "Claimed quest: {$locked->quest->title}",
                (int) $locked->quest->gems_reward,
                ['quest_id' => $locked->quest_id]
            );

            $unlocked = [];
            if ($prog['user'] ?? null) {
                $this->progression->evaluateMilestones($prog['user'], $unlocked);
            }

            return [
                'duplicate' => false,
                'quest' => $locked->fresh('quest'),
                'xp_awarded' => $prog['xp_awarded'],
                'progression' => array_merge($prog, ['unlocked' => $unlocked]),
            ];
        });

        return response()->json([
            'duplicate' => $result['duplicate'],
            'xp_awarded' => $result['xp_awarded'],
            'quest' => new QuestResource($result['quest']),
            'progression' => $result['progression'] ?? null,
        ]);
    }
}
