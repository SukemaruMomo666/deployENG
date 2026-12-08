<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StartLearningSessionRequest;
use App\Http\Requests\V1\SubmitLearningAttemptRequest;
use App\Http\Resources\V1\LearningAttemptResource;
use App\Http\Resources\V1\LearningCategoryResource;
use App\Http\Resources\V1\LearningLessonResource;
use App\Http\Resources\V1\LearningSessionResource;
use App\Http\Resources\V1\QuestionResource;
use App\Models\LearningAttempt;
use App\Models\LearningCategory;
use App\Models\LearningLesson;
use App\Models\LearningSession;
use App\Models\LearningSessionAnswer;
use App\Models\Question;
use App\Models\UserStatistic;
use App\Services\AdaptiveDifficultyService;
use App\Services\AnswerEvaluationService;
use App\Services\GameRuleService;
use App\Services\ProgressionService;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LearningController extends Controller
{
    public const MODES = [
        ['id' => 'mixed', 'name' => 'Duolingo Mixed Flow', 'description' => 'Randomized multi-mode session adapting to your chosen difficulty level.', 'accent' => '#58CC02'],
        ['id' => 'multiple_choice', 'name' => 'Multiple Choice', 'description' => 'Pick the sharpest answer from four playful choices.', 'accent' => '#58CC02'],
        ['id' => 'true_false', 'name' => 'True or False', 'description' => 'Decide quickly whether grammar and usage statements hold true.', 'accent' => '#38BDF8'],
        ['id' => 'fill_blank', 'name' => 'Fill in the Blank', 'description' => 'Type the missing word naturally into a real sentence.', 'accent' => '#FFC800'],
        ['id' => 'grammar_correction', 'name' => 'Grammar Correction', 'description' => 'Spot and fix real grammar slip-ups cleanly.', 'accent' => '#38BDF8'],
        ['id' => 'vocabulary_matching', 'name' => 'Vocabulary Matching', 'description' => 'Pair vivid English words and idioms with exact meanings.', 'accent' => '#FF9600'],
        ['id' => 'sentence_arrangement', 'name' => 'Sentence Arrangement', 'description' => 'Drag, tap, or keyboard-reorder tiles into fluent English order.', 'accent' => '#58CC02'],
        ['id' => 'listening', 'name' => 'Listening Studio', 'description' => 'Play original spoken audio clips and catch every key detail.', 'accent' => '#38BDF8'],
        ['id' => 'speaking', 'name' => 'Speaking Coach', 'description' => 'Speak English phrases aloud (or type fallback) with word feedback.', 'accent' => '#FF7B7B'],
    ];

    public const LEVELS = [
        ['id' => 'beginner', 'name' => 'Beginner (A1)'],
        ['id' => 'elementary', 'name' => 'Elementary (A2)'],
        ['id' => 'intermediate', 'name' => 'Intermediate (B1)'],
        ['id' => 'upper_intermediate', 'name' => 'Upper-Intermediate (B2)'],
        ['id' => 'advanced', 'name' => 'Advanced (C1)'],
    ];

    public function __construct(
        private AnswerEvaluationService $evaluator,
        private AdaptiveDifficultyService $adaptive,
        private XpLedgerService $xpLedger,
        private ProgressionService $progression,
        private GameRuleService $rules,
    ) {}

    public function modes(Request $request): JsonResponse
    {
        $categories = LearningCategory::with(['lessons' => fn ($q) => $q->where('is_published', true)])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'modes' => self::MODES,
            'levels' => self::LEVELS,
            'categories' => LearningCategoryResource::collection($categories),
            'recommendation' => $this->adaptive->recommendForUser($request->user()),
            'question_bank_stats' => $this->questionBankStats($categories),
        ]);
    }

    public function recommendations(Request $request): JsonResponse
    {
        return response()->json([
            'recommendation' => $this->adaptive->recommendForUser($request->user()),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $sessions = LearningSession::where('user_id', $userId)
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $attempts = LearningAttempt::with(['question.learningCategory'])
            ->where('user_id', $userId)
            ->latest('attempted_at')
            ->limit(25)
            ->get();

        return response()->json([
            'sessions' => LearningSessionResource::collection($sessions),
            'attempts' => LearningAttemptResource::collection($attempts),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = LearningCategory::with(['lessons' => fn ($q) => $q->where('is_published', true)])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->withCount('lessons')
            ->get();

        return response()->json([
            'categories' => LearningCategoryResource::collection($categories),
        ]);
    }

    public function lessons(Request $request): JsonResponse
    {
        $categorySlug = $request->query('category');
        $difficulty = $request->query('difficulty');

        $lessons = LearningLesson::with('category')
            ->where('is_published', true)
            ->when($categorySlug, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when($difficulty, fn ($q) => $q->where('difficulty', $difficulty))
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'lessons' => LearningLessonResource::collection($lessons),
        ]);
    }

    public function startSession(StartLearningSessionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $count = (int) ($data['count'] ?? ($data['mode'] === 'mixed' ? 8 : 6));
        $rawDiff = $data['language_level'] ?? $data['difficulty'] ?? 'all';

        $isLanguageLevel = in_array($rawDiff, AdaptiveDifficultyService::LEVELS, true);
        $isLegacyDifficulty = in_array($rawDiff, ['easy', 'medium', 'hard'], true);

        $lesson = isset($data['lesson_id']) ? LearningLesson::find($data['lesson_id']) : null;
        $category = isset($data['category_slug']) && $data['category_slug'] !== 'all'
            ? LearningCategory::where('slug', $data['category_slug'])->first()
            : null;

        if ($data['mode'] === 'mixed') {
            $questions = $this->buildMixedSessionQuestions(
                userId: (int) $user->id,
                count: $count,
                rawDiff: $rawDiff,
                isLanguageLevel: $isLanguageLevel,
                isLegacyDifficulty: $isLegacyDifficulty,
                lesson: $lesson,
                category: $category,
                includeListening: (bool) ($data['include_listening'] ?? true),
                includeSpeaking: (bool) ($data['include_speaking'] ?? true),
            );
        } else {
            $questions = Question::with(['options', 'tags', 'learningCategory'])
                ->where('mode', $data['mode'])
                ->where('is_approved', true)
                ->when($lesson, fn ($q) => $q->where('learning_lesson_id', $lesson->id))
                ->when($category, fn ($q) => $q->where('learning_category_id', $category->id))
                ->when($isLanguageLevel, fn ($q) => $q->where('language_level', $rawDiff))
                ->when($isLegacyDifficulty, fn ($q) => $q->where('difficulty', $rawDiff))
                ->inRandomOrder()
                ->limit($count)
                ->get();

            if ($questions->isEmpty()) {
                $questions = Question::with(['options', 'tags', 'learningCategory'])
                    ->where('mode', $data['mode'])
                    ->where('is_approved', true)
                    ->inRandomOrder()
                    ->limit($count)
                    ->get();
            }
        }

        if ($questions->isEmpty()) {
            return response()->json(['message' => 'No approved questions available for this mode yet.'], 404);
        }

        $session = LearningSession::create([
            'user_id' => $user->id,
            'learning_lesson_id' => $lesson?->id,
            'mode' => $data['mode'],
            'difficulty' => $rawDiff,
            'question_ids_json' => $questions->pluck('id')->all(),
            'total_questions' => $questions->count(),
            'status' => 'active',
            'started_at' => now(),
        ]);

        return response()->json([
            'session' => new LearningSessionResource($session),
            'questions' => QuestionResource::collection($questions),
        ], 201);
    }

    public function submitAttempt(SubmitLearningAttemptRequest $request, LearningSession $session): JsonResponse
    {
        Gate::authorize('submitAnswer', $session);

        if ($session->status !== 'active') {
            return response()->json(['message' => 'Session is already completed.'], 422);
        }

        $data = $request->validated();
        $questionId = (int) $data['question_id'];

        if (! in_array($questionId, $session->question_ids_json ?? [], true)) {
            return response()->json(['message' => 'Question does not belong to this session.'], 422);
        }

        $question = Question::with('options')->findOrFail($questionId);
        $timeMs = (int) ($data['response_time_ms'] ?? 0);
        $timedOut = (bool) ($data['timed_out'] ?? false);
        $submittedAnswer = $timedOut ? ['timeout' => true] : ($data['answer'] ?? null);

        return DB::transaction(function () use ($request, $session, $question, $submittedAnswer, $timeMs, $timedOut) {
            $lockedSession = LearningSession::where('id', $session->id)->lockForUpdate()->firstOrFail();

            $exists = LearningSessionAnswer::where('learning_session_id', $lockedSession->id)
                ->where('question_id', $question->id)
                ->exists();
            if ($exists) {
                return response()->json(['message' => 'Question already answered in this session.'], 422);
            }

            $enforceTimeLimit = $lockedSession->mode === 'timed';
            $effectiveTimedOut = $enforceTimeLimit ? $timedOut : false;
            $eval = $this->evaluator->evaluate(
                $question,
                $submittedAnswer,
                $timeMs,
                $effectiveTimedOut,
                $enforceTimeLimit
            );

            LearningSessionAnswer::create([
                'learning_session_id' => $lockedSession->id,
                'question_id' => $question->id,
                'submitted_answer_json' => ['value' => $submittedAnswer],
                'is_correct' => $eval['is_correct'],
                'points_awarded' => $eval['points_awarded'],
                'response_time_ms' => $timeMs,
            ]);

            $attempt = LearningAttempt::create([
                'user_id' => $request->user()->id,
                'learning_session_id' => $lockedSession->id,
                'learning_lesson_id' => $lockedSession->learning_lesson_id,
                'question_id' => $question->id,
                'submitted_answer_json' => ['value' => $submittedAnswer],
                'is_correct' => $eval['is_correct'],
                'points_awarded' => $eval['points_awarded'],
                'response_time_ms' => $timeMs,
                'timed_out' => $eval['timed_out'],
                'evaluation_meta_json' => $eval['evaluation_meta'],
                'attempted_at' => now(),
            ]);

            $stat = UserStatistic::firstOrCreate(['user_id' => $request->user()->id]);
            $stat->increment('questions_answered');

            if (! $eval['timed_out'] && $question->mode === 'speaking') {
                $this->progression->incrementQuestProgress($request->user(), 'speaking_exercise', 1);
            }

            if ($eval['is_correct']) {
                $lockedSession->increment('correct_count');
                $lockedSession->increment('score', $eval['points_awarded']);
                $stat->increment('questions_correct');
                $this->progression->incrementQuestProgress($request->user(), 'correct_answer', 1);
            }
            $dummyUnlocked = [];
            $this->progression->evaluateMilestones($request->user()->fresh('tier'), $dummyUnlocked);

            return response()->json([
                'attempt_id' => $attempt->id,
                'is_correct' => $eval['is_correct'],
                'timed_out' => $eval['timed_out'],
                'points_awarded' => $eval['points_awarded'],
                'correct_answer' => $eval['correct_answer_display'],
                'explanation' => $eval['explanation'],
                'indonesian_translation' => $eval['indonesian_translation'] ?? null,
                'indonesian_explanation' => $eval['indonesian_explanation'] ?? $eval['explanation'],
                'natural_alternatives' => $eval['natural_alternatives'] ?? [],
                'evaluation_meta' => $eval['evaluation_meta'],
            ]);
        });
    }

    public function completeSession(Request $request, LearningSession $session): JsonResponse
    {
        Gate::authorize('complete', $session);

        $idempotencyKey = "learning_session:{$session->id}:complete";

        $result = DB::transaction(function () use ($request, $session, $idempotencyKey) {
            $lockedSession = LearningSession::where('id', $session->id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->status === 'completed' && $lockedSession->idempotency_key === $idempotencyKey) {
                return [
                    'duplicate' => true,
                    'session' => $lockedSession,
                    'xp_awarded' => 0,
                ];
            }

            $correctCount = LearningSessionAnswer::where('learning_session_id', $lockedSession->id)
                ->where('is_correct', true)
                ->count();
            $serverScore = (int) LearningSessionAnswer::where('learning_session_id', $lockedSession->id)
                ->sum('points_awarded');

            $baseXp = $this->rules->getInt('xp_learn_session_base', 40);
            $xpEarned = max(15, $baseXp + ($correctCount * 10));

            $lockedSession->update([
                'correct_count' => $correctCount,
                'score' => $serverScore,
                'xp_earned' => $xpEarned,
                'status' => 'completed',
                'completed_at' => now(),
                'idempotency_key' => $idempotencyKey,
            ]);

            $prog = $this->xpLedger->grant(
                $request->user(),
                $idempotencyKey,
                $xpEarned,
                'learning_session',
                $lockedSession->id,
                'Completed '.$lockedSession->mode.' session',
                10,
                ['session_id' => $lockedSession->id, 'correct_count' => $correctCount]
            );

            $stat = UserStatistic::firstOrCreate(['user_id' => $request->user()->id]);
            $stat->increment('lessons_completed');
            $this->progression->incrementQuestProgress($request->user(), 'complete_session', 1);
            $this->progression->incrementQuestProgress($request->user(), 'learn_session', 1);
            if (
                $lockedSession->mode === 'grammar'
                || $lockedSession->mode === 'grammar_correction'
                || str_contains(strtolower((string) $lockedSession->lesson?->category?->slug), 'grammar')
                || ($lockedSession->mode === 'mixed' && Question::whereIn('id', $lockedSession->question_ids_json ?? [])->where('mode', 'grammar_correction')->exists())
            ) {
                $this->progression->incrementQuestProgress($request->user(), 'grammar_lesson', 1);
            }
            $unlocked = [];
            $this->progression->evaluateMilestones($request->user()->fresh('tier'), $unlocked);
            $prog['unlocked'] = $unlocked;

            return [
                'duplicate' => false,
                'session' => $lockedSession->fresh(),
                'xp_awarded' => $prog['xp_awarded'],
                'progression' => $prog,
            ];
        });

        return response()->json([
            'duplicate' => $result['duplicate'],
            'xp_awarded' => $result['xp_awarded'],
            'session' => new LearningSessionResource($result['session']),
            'progression' => $result['progression'] ?? null,
        ]);
    }

    private function buildMixedSessionQuestions(
        int $userId,
        int $count,
        string $rawDiff,
        bool $isLanguageLevel,
        bool $isLegacyDifficulty,
        ?LearningLesson $lesson,
        ?LearningCategory $category,
        bool $includeListening,
        bool $includeSpeaking,
    ) {
        $candidateModes = [
            'multiple_choice',
            'true_false',
            'fill_blank',
            'grammar_correction',
            'vocabulary_matching',
            'sentence_arrangement',
            'vocabulary',
            'timed',
        ];
        if ($includeListening) {
            $candidateModes[] = 'listening';
        }
        if ($includeSpeaking) {
            $candidateModes[] = 'speaking';
        }

        $recentCorrectIds = LearningAttempt::where('user_id', $userId)
            ->where('is_correct', true)
            ->latest('attempted_at')
            ->limit(60)
            ->pluck('question_id')
            ->all();

        $pool = Question::with(['options', 'tags', 'learningCategory'])
            ->whereIn('mode', $candidateModes)
            ->where('is_approved', true)
            ->when($lesson, fn ($q) => $q->where('learning_lesson_id', $lesson->id))
            ->when($category, fn ($q) => $q->where('learning_category_id', $category->id))
            ->when($isLanguageLevel, fn ($q) => $q->where('language_level', $rawDiff))
            ->when($isLegacyDifficulty, fn ($q) => $q->where('difficulty', $rawDiff))
            ->get();

        // Top up broadly across difficulties in allowed modes only if filtered pool is smaller than requested count
        if ($pool->count() < $count) {
            $broadPool = Question::with(['options', 'tags', 'learningCategory'])
                ->whereIn('mode', $candidateModes)
                ->where('is_approved', true)
                ->when($category && $pool->isEmpty(), fn ($q) => $q->where('learning_category_id', $category->id))
                ->when($isLanguageLevel && $pool->isEmpty(), fn ($q) => $q->where('language_level', $rawDiff))
                ->get();
            $pool = $pool->concat($broadPool)->unique('id')->values();
        }

        if ($pool->isEmpty()) {
            return collect();
        }

        // Partition each mode with unseen questions prioritized first (shuffled within each bucket)
        $byMode = $pool->groupBy('mode')->map(function ($items) use ($recentCorrectIds) {
            $unseen = $items->reject(fn ($q) => in_array($q->id, $recentCorrectIds, true))->shuffle();
            $seen = $items->filter(fn ($q) => in_array($q->id, $recentCorrectIds, true))->shuffle();

            return $unseen->concat($seen)->values();
        });

        $selected = collect();
        $modeKeys = $byMode->keys()->shuffle()->values();

        // Round-robin pick across shuffled modes so every session feels genuinely Duolingo-diverse
        while ($selected->count() < $count) {
            $pickedInPass = false;
            foreach ($modeKeys->shuffle() as $modeKey) {
                if ($selected->count() >= $count) {
                    break;
                }
                $bucket = $byMode->get($modeKey);
                if ($bucket && $bucket->isNotEmpty()) {
                    $q = $bucket->shift();
                    $byMode->put($modeKey, $bucket);
                    $selected->push($q);
                    $pickedInPass = true;
                }
            }
            if (! $pickedInPass) {
                break;
            }
        }

        // Avoid two identical modes back-to-back where possible
        return $this->interleaveModes($selected->values());
    }

    private function interleaveModes($questions)
    {
        $remaining = $questions->shuffle()->values();
        $ordered = collect();
        $lastMode = null;

        while ($remaining->isNotEmpty()) {
            $idx = $remaining->search(fn ($q) => $q->mode !== $lastMode);
            if ($idx === false) {
                $idx = 0;
            }
            $picked = $remaining->get($idx);
            $ordered->push($picked);
            $lastMode = $picked->mode;
            $remaining->forget($idx);
            $remaining = $remaining->values();
        }

        return $ordered;
    }

    private function questionBankStats($categories): array
    {
        $approved = Question::where('is_approved', true);

        $byMode = (clone $approved)
            ->selectRaw('mode, COUNT(*) as total')
            ->groupBy('mode')
            ->pluck('total', 'mode')
            ->map(fn ($v) => (int) $v)
            ->all();

        $byLevel = (clone $approved)
            ->selectRaw('language_level, COUNT(*) as total')
            ->groupBy('language_level')
            ->pluck('total', 'language_level')
            ->map(fn ($v) => (int) $v)
            ->all();

        $byDifficulty = (clone $approved)
            ->selectRaw('difficulty, COUNT(*) as total')
            ->groupBy('difficulty')
            ->pluck('total', 'difficulty')
            ->map(fn ($v) => (int) $v)
            ->all();

        $catCounts = (clone $approved)
            ->selectRaw('learning_category_id, COUNT(*) as total')
            ->groupBy('learning_category_id')
            ->pluck('total', 'learning_category_id');

        $byCategory = $categories->map(fn ($c) => [
            'id' => $c->id,
            'slug' => $c->slug,
            'name' => $c->name,
            'count' => (int) ($catCounts[$c->id] ?? 0),
        ])->values()->all();

        return [
            'total' => (int) (clone $approved)->count(),
            'by_mode' => $byMode,
            'by_level' => $byLevel,
            'by_difficulty' => $byDifficulty,
            'by_category' => $byCategory,
        ];
    }
}
