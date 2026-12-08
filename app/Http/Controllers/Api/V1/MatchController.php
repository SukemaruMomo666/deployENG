<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CreateInvitationRequest;
use App\Http\Requests\V1\CreateMatchRequest;
use App\Http\Requests\V1\JoinMatchRequest;
use App\Http\Requests\V1\QueueMatchRequest;
use App\Http\Requests\V1\SubmitMatchAnswerRequest;
use App\Http\Resources\V1\GameMatchResource;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Services\Arena\MatchmakingService;
use App\Services\GameMatchV1Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MatchController extends Controller
{
    public function __construct(
        private GameMatchV1Service $matches,
        private MatchmakingService $matchmaking,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $openRooms = GameMatch::with(['players.user.tier'])
            ->where('status', 'waiting')
            ->where('is_ai_opponent', false)
            ->latest('id')
            ->limit(15)
            ->get();

        $myMatches = GameMatch::with(['players.user.tier', 'winner'])
            ->whereHas('players', fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(15)
            ->get();

        $pendingInvites = MatchInvitation::with(['inviter:id,name', 'invitee:id,name'])
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->where(fn ($q) => $q->where('inviter_id', $user->id)->orWhere('invitee_id', $user->id))
            ->latest('id')
            ->limit(10)
            ->get();

        $activeMatch = $this->matchmaking->findActiveMatchForUser($user);

        return response()->json([
            'active_match' => $activeMatch ? new GameMatchResource($activeMatch) : null,
            'open_rooms' => GameMatchResource::collection($openRooms),
            'my_matches' => GameMatchResource::collection($myMatches),
            'invitations' => $pendingInvites,
        ]);
    }

    public function queue(QueueMatchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->matchmaking->quickMatch(
            $request->user(),
            $data['mode'] ?? 'multiple_choice',
            $data['language_level'] ?? 'intermediate'
        );

        return response()->json([
            'queued' => $result['queued'],
            'already_in_match' => $result['already_in_match'],
            'queue_entry' => $result['queue_entry'] ?? null,
            'match' => $result['match'] ? new GameMatchResource($result['match']) : null,
        ], $result['match'] && ! $result['already_in_match'] ? 201 : 200);
    }

    public function cancelQueue(Request $request): JsonResponse
    {
        $cancelled = $this->matchmaking->cancelQueue($request->user());

        return response()->json([
            'cancelled' => $cancelled,
            'message' => $cancelled ? 'Removed from matchmaking queue.' : 'No active queue search found.',
        ]);
    }

    public function createInvitation(CreateInvitationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $inv = $this->matchmaking->createInvitation(
            inviter: $request->user(),
            inviteeId: isset($data['invitee_id']) ? (int) $data['invitee_id'] : null,
            mode: $data['mode'] ?? 'multiple_choice',
            note: $data['friendly_bet_note'] ?? null,
            expiresInMinutes: (int) ($data['expires_in_minutes'] ?? 10)
        );

        return response()->json([
            'invitation' => $inv,
        ], 201);
    }

    public function acceptInvitation(Request $request, string $code): JsonResponse
    {
        $match = $this->matchmaking->acceptInvitation($request->user(), $code);

        return response()->json([
            'match' => new GameMatchResource($match),
        ]);
    }

    public function store(CreateMatchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $isAi = ($data['opponent'] ?? 'ai') === 'ai';

        $match = $this->matches->createMatch(
            $request->user(),
            $data['mode'] ?? 'multiple_choice',
            $isAi,
            $data['friendly_bet_note'] ?? null
        );

        return response()->json([
            'match' => new GameMatchResource($match),
        ], 201);
    }

    public function join(JoinMatchRequest $request, ?GameMatch $match = null): JsonResponse
    {
        if (! $match) {
            $code = strtoupper(trim((string) $request->validated('invite_code')));
            $match = GameMatch::where('invite_code', $code)->firstOrFail();
        }

        Gate::authorize('join', $match);
        $joined = $this->matches->joinMatch($match, $request->user());

        return response()->json([
            'match' => new GameMatchResource($joined),
        ]);
    }

    public function start(Request $request, GameMatch $match): JsonResponse
    {
        Gate::authorize('start', $match);
        $started = $this->matches->startMatch($match, $request->user());

        return response()->json([
            'match' => new GameMatchResource($started),
        ]);
    }

    public function show(GameMatch $match): JsonResponse
    {
        Gate::authorize('view', $match);
        $match->load(['players.user.tier', 'players.user.profile', 'questions.question.options', 'winner']);

        return response()->json([
            'match' => new GameMatchResource($match),
        ]);
    }

    public function submitAnswer(SubmitMatchAnswerRequest $request, GameMatch $match): JsonResponse
    {
        Gate::authorize('submitAnswer', $match);
        $data = $request->validated();

        $result = $this->matches->submitAnswer(
            $match,
            $request->user(),
            (int) $data['round_number'],
            $data['answer'] ?? null,
            (bool) ($data['timed_out'] ?? false),
            (int) ($data['response_time_ms'] ?? 0)
        );

        return response()->json([
            'evaluation' => $result['evaluation'],
            'round_finished' => $result['round_finished'],
            'match' => new GameMatchResource($result['match']),
        ]);
    }

    public function heartbeat(Request $request, GameMatch $match): JsonResponse
    {
        Gate::authorize('heartbeat', $match);
        $token = $request->input('connection_token');
        $res = $this->matches->heartbeat(
            $match,
            $request->user(),
            is_string($token) ? substr($token, 0, 64) : null
        );

        return response()->json([
            'replaced_duplicate' => $res['replaced_duplicate'],
            'reconnected' => $res['reconnected'],
            'match' => new GameMatchResource($res['match']),
        ]);
    }

    public function disconnect(Request $request, GameMatch $match): JsonResponse
    {
        Gate::authorize('heartbeat', $match);
        $updated = $this->matches->disconnect($match, $request->user());

        return response()->json([
            'match' => new GameMatchResource($updated),
        ]);
    }

    public function cancel(Request $request, GameMatch $match): JsonResponse
    {
        Gate::authorize('cancel', $match);
        $cancelled = $this->matches->cancelMatch($match, $request->user());

        return response()->json([
            'match' => new GameMatchResource($cancelled),
        ]);
    }

    public function complete(GameMatch $match): JsonResponse
    {
        Gate::authorize('complete', $match);
        $completed = $this->matches->completeMatch($match);

        return response()->json([
            'match' => new GameMatchResource($completed),
        ]);
    }
}
