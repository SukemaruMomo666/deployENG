<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CefrModule;
use App\Models\IndonesianChallenge;
use App\Models\RegisterExpression;
use App\Models\UserCefrProgress;
use App\Models\VarietyComparison;
use App\Services\PersonalLearningProfileService;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurriculumController extends Controller
{
    public function __construct(
        private PersonalLearningProfileService $profileService,
        private XpLedgerService $xpLedger,
    ) {}

    public function learningSummary(Request $request): JsonResponse
    {
        return response()->json(
            $this->profileService->buildSummary($request->user())
        );
    }

    public function cefrModules(Request $request): JsonResponse
    {
        $level = strtoupper((string) $request->query('level', ''));
        $track = (string) $request->query('track', '');
        $userId = $request->user()->id;

        $modules = CefrModule::where('is_active', true)
            ->when(in_array($level, PersonalLearningProfileService::CEFR_ORDER, true), fn ($q) => $q->where('cefr_level', $level))
            ->when($track !== '', fn ($q) => $q->where('skill_track', $track))
            ->orderBy('sort_order')
            ->get();

        $progressMap = UserCefrProgress::where('user_id', $userId)
            ->get()
            ->keyBy('cefr_module_id');

        $payload = $modules->map(function (CefrModule $m) use ($progressMap) {
            $prog = $progressMap->get($m->id);

            return [
                'id' => $m->id,
                'cefr_level' => $m->cefr_level,
                'skill_track' => $m->skill_track,
                'slug' => $m->slug,
                'title_id' => $m->title_id,
                'title_en' => $m->title_en,
                'objective_id' => $m->objective_id,
                'objective_en' => $m->objective_en,
                'lesson_content' => $m->lesson_content_json,
                'practice_questions' => $m->practice_questions_json,
                'review_exercises' => $m->review_exercises_json,
                'assessment_items' => $m->assessment_items_json,
                'progress' => $prog ? [
                    'lesson_completed' => $prog->lesson_completed,
                    'practice_score_pct' => $prog->practice_score_pct,
                    'assessment_score_pct' => $prog->assessment_score_pct,
                    'attempts_count' => $prog->attempts_count,
                    'completed_at' => $prog->completed_at?->toIso8601String(),
                ] : null,
            ];
        });

        return response()->json([
            'levels' => PersonalLearningProfileService::CEFR_ORDER,
            'tracks' => [
                'grammar', 'vocabulary', 'reading', 'writing', 'listening',
                'speaking', 'pronunciation', 'conversation', 'idioms',
                'phrasal_verbs', 'everyday_expressions', 'professional_communication', 'cultural_context',
            ],
            'modules' => $payload,
            'summary' => $this->profileService->buildSummary($request->user()),
        ]);
    }

    public function completeCefrModule(Request $request, CefrModule $module): JsonResponse
    {
        $data = $request->validate([
            'practice_score_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'assessment_score_pct' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $user = $request->user();
        $progress = UserCefrProgress::firstOrNew([
            'user_id' => $user->id,
            'cefr_module_id' => $module->id,
        ]);

        $practicePct = max((int) $progress->practice_score_pct, (int) ($data['practice_score_pct'] ?? $data['assessment_score_pct']));
        $assessPct = max((int) $progress->assessment_score_pct, (int) $data['assessment_score_pct']);

        $progress->lesson_completed = true;
        $progress->practice_score_pct = $practicePct;
        $progress->assessment_score_pct = $assessPct;
        $progress->attempts_count = (int) $progress->attempts_count + 1;
        if ($assessPct >= 70 && $progress->completed_at === null) {
            $progress->completed_at = now();
        }
        $progress->save();

        $ledger = $this->xpLedger->grant(
            user: $user,
            idempotencyKey: "cefr_module:user:{$user->id}:mod:{$module->id}",
            xpDelta: $assessPct >= 70 ? 35 : 15,
            sourceType: 'cefr_module',
            sourceId: $module->id,
            description: "Completed CEFR {$module->cefr_level} module: {$module->title_en}",
            gemsDelta: 8
        );

        return response()->json([
            'progress' => $progress->fresh(),
            'xp_awarded' => $ledger['xp_awarded'],
            'summary' => $this->profileService->buildSummary($user->fresh()),
        ]);
    }

    public function usUkComparisons(Request $request): JsonResponse
    {
        $category = trim((string) $request->query('category', ''));

        $items = VarietyComparison::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('id')
            ->get();

        return response()->json([
            'categories' => ['vocabulary', 'spelling', 'pronunciation', 'expressions', 'cultural_context'],
            'items' => $items,
            'preference' => $request->user()->preference?->english_variety ?: 'both',
        ]);
    }

    public function registerExpressions(Request $request): JsonResponse
    {
        $category = trim((string) $request->query('category', ''));

        $items = RegisterExpression::query()
            ->when($category !== '', fn ($q) => $q->where('register_category', $category))
            ->orderBy('id')
            ->get();

        return response()->json([
            'categories' => [
                'formal',
                'informal',
                'casual',
                'slang',
                'internet_slang',
                'professional',
                'academic',
                'romantic_affectionate',
                'everyday_native',
            ],
            'items' => $items,
        ]);
    }

    public function indonesianChallenges(): JsonResponse
    {
        return response()->json([
            'challenges' => IndonesianChallenge::orderBy('sort_order')->get(),
        ]);
    }

    public function submitIndonesianChallenge(Request $request, IndonesianChallenge $challenge): JsonResponse
    {
        $data = $request->validate([
            'selected_index' => ['required', 'integer', 'min:0', 'max:5'],
        ]);

        $pq = $challenge->practice_question_json ?? [];
        $expected = (int) ($pq['correct_index'] ?? 0);
        $isCorrect = (int) $data['selected_index'] === $expected;

        $xpAwarded = 0;
        if ($isCorrect) {
            $res = $this->xpLedger->grant(
                user: $request->user(),
                idempotencyKey: "id_challenge:user:{$request->user()->id}:ch:{$challenge->id}",
                xpDelta: 20,
                sourceType: 'indonesian_challenge',
                sourceId: $challenge->id,
                description: "Solved Indonesian challenge: {$challenge->title_en}",
                gemsDelta: 4
            );
            $xpAwarded = $res['xp_awarded'];
        }

        return response()->json([
            'is_correct' => $isCorrect,
            'correct_index' => $expected,
            'explanation_id' => $pq['explanation_id'] ?? $challenge->indonesian_explanation,
            'xp_awarded' => $xpAwarded,
        ]);
    }
}
