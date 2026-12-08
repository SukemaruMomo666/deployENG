<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LearningSession;
use App\Models\LearningSessionAnswer;
use App\Models\Question;
use App\Services\AnswerEvaluationService;
use App\Services\GameRuleService;
use App\Services\ProgressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LearningController extends Controller
{
    public const MODES = [
        ['id' => 'multiple_choice', 'name' => 'Multiple Choice', 'description' => 'Pick the sharpest answer from four playful choices.', 'accent' => '#58CC02'],
        ['id' => 'grammar_correction', 'name' => 'Grammar Correction', 'description' => 'Spot and fix real grammar slip-ups cleanly.', 'accent' => '#38BDF8'],
        ['id' => 'vocabulary', 'name' => 'Vocabulary Builder', 'description' => 'Master vivid synonyms and natural collocations.', 'accent' => '#FFC800'],
        ['id' => 'sentence_arrangement', 'name' => 'Sentence Arrangement', 'description' => 'Drag and drop word tiles into fluent English order.', 'accent' => '#FF9600'],
        ['id' => 'listening', 'name' => 'Listening Studio', 'description' => 'Hear spoken English clips and catch every key detail.', 'accent' => '#38BDF8'],
        ['id' => 'speaking', 'name' => 'Speaking Coach', 'description' => 'Speak English phrases aloud with instant feedback.', 'accent' => '#FF7B7B'],
        ['id' => 'timed', 'name' => 'Timed Blitz', 'description' => 'Beat the friendly clock for rapid fluency stars.', 'accent' => '#FFC800'],
    ];

    public function __construct(
        private AnswerEvaluationService $evaluator,
        private ProgressionService $progression,
        private GameRuleService $rules,
    ) {}

    public function modes(): JsonResponse
    {
        return response()->json([
            'modes' => self::MODES,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function startSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:multiple_choice,grammar_correction,vocabulary,sentence_arrangement,listening,speaking,timed'],
            'category_slug' => ['nullable', 'string'],
            'difficulty' => ['nullable', 'in:easy,medium,hard,all'],
            'count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $user = $request->user();
        $category = isset($data['category_slug']) && $data['category_slug'] !== 'all'
            ? Category::where('slug', $data['category_slug'])->first()
            : null;

        $count = $data['count'] ?? 4;
        $difficulty = $data['difficulty'] ?? 'all';

        $query = Question::with('category')
            ->where('mode', $data['mode'])
            ->where('is_approved', true)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($difficulty !== 'all', fn ($q) => $q->where('difficulty', $difficulty));

        $questions = $query->inRandomOrder()->limit($count)->get();

        // Fallback if specific filter had fewer items
        if ($questions->isEmpty()) {
            $questions = Question::with('category')
                ->where('mode', $data['mode'])
                ->where('is_approved', true)
                ->inRandomOrder()
                ->limit($count)
                ->get();
        }

        if ($questions->isEmpty()) {
            return response()->json(['message' => 'No approved questions available for this mode yet.'], 404);
        }

        $session = LearningSession::create([
            'user_id' => $user->id,
            'category_id' => $category?->id,
            'mode' => $data['mode'],
            'difficulty' => $difficulty,
            'question_ids_json' => $questions->pluck('id')->all(),
            'total_questions' => $questions->count(),
            'status' => 'active',
            'started_at' => now(),
        ]);

        return response()->json([
            'session' => [
                'id' => $session->id,
                'mode' => $session->mode,
                'total_questions' => $session->total_questions,
                'status' => $session->status,
            ],
            'questions' => $questions->map->toPublicPayload()->values()->all(),
        ], 201);
    }

    public function submitAnswer(Request $request, LearningSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403, 'Forbidden');
        }
        if ($session->status !== 'active') {
            return response()->json(['message' => 'Session is already completed.'], 422);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['required'],
            'response_time_ms' => ['nullable', 'integer', 'min:0', 'max:120000'],
        ]);

        if (! in_array((int) $data['question_id'], $session->question_ids_json ?? [], true)) {
            return response()->json(['message' => 'Question does not belong to this session.'], 422);
        }

        $existing = LearningSessionAnswer::where('learning_session_id', $session->id)
            ->where('question_id', $data['question_id'])
            ->first();
        if ($existing) {
            return response()->json(['message' => 'Question already answered in this session.'], 422);
        }

        $question = Question::findOrFail($data['question_id']);
        $timeMs = (int) ($data['response_time_ms'] ?? 0);
        $eval = $this->evaluator->evaluate($question, $data['answer'], $timeMs);

        LearningSessionAnswer::create([
            'learning_session_id' => $session->id,
            'question_id' => $question->id,
            'submitted_answer_json' => ['value' => $data['answer']],
            'is_correct' => $eval['is_correct'],
            'points_awarded' => $eval['points_awarded'],
            'response_time_ms' => $timeMs,
        ]);

        if ($eval['is_correct']) {
            $session->increment('correct_count');
            $session->increment('score', $eval['points_awarded']);
            $this->progression->incrementQuestProgress($request->user(), 'correct_answer', 1);
        }

        return response()->json([
            'is_correct' => $eval['is_correct'],
            'points_awarded' => $eval['points_awarded'],
            'correct_answer' => $eval['correct_answer_display'],
            'explanation' => $eval['explanation'],
            'mascot_mood' => $eval['is_correct'] ? 'celebrating' : 'encouraging',
        ]);
    }

    public function completeSession(Request $request, LearningSession $session): JsonResponse
    {
        if ($session->user_id !== $request->user()->id) {
            abort(403, 'Forbidden');
        }

        $user = $request->user();
        $result = DB::transaction(function () use ($session, $user) {
            $lockedSession = LearningSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->status === 'completed') {
                return [
                    'session' => $lockedSession,
                    'progression' => null,
                ];
            }

            $xpPerCorrect = $this->rules->getInt('xp_per_correct', 20);
            $xpEarned = max(15, ($lockedSession->correct_count * $xpPerCorrect) + 10);

            $lockedSession->update([
                'xp_earned' => $xpEarned,
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $prog = $this->progression->awardXp(
                $user,
                $xpEarned,
                'learn_session',
                'Completed '.str_replace('_', ' ', ucfirst($lockedSession->mode)).' session',
                $lockedSession->correct_count >= 2 ? 12 : 5,
                ['session_id' => $lockedSession->id, 'correct' => $lockedSession->correct_count],
                "learn_session:user:{$user->id}:{$lockedSession->id}"
            );

            $this->progression->incrementQuestProgress($user, 'learn_session', 1);
            $this->progression->unlockAchievement($user, 'first_lesson', $prog['unlocked']);
            $this->progression->unlockCollectible($user, 'meadow_cup', $prog['unlocked']);

            return [
                'session' => $lockedSession->fresh(),
                'progression' => $prog,
            ];
        });

        return response()->json($result);
    }
}
