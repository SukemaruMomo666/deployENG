<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\ArenaMatch;
use App\Models\Category;
use App\Models\ContentReport;
use App\Models\GameRule;
use App\Models\Question;
use App\Models\User;
use App\Services\GameRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private GameRuleService $rules) {}

    public function overview(): JsonResponse
    {
        return response()->json([
            'stats' => [
                'users_count' => User::count(),
                'questions_count' => Question::count(),
                'active_matches_count' => ArenaMatch::where('status', 'active')->count(),
                'total_matches_count' => ArenaMatch::count(),
                'open_reports_count' => ContentReport::where('status', 'open')->count(),
            ],
        ]);
    }

    public function users(): JsonResponse
    {
        return response()->json([
            'users' => User::with('tier')->latest('id')->get(),
        ]);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['sometimes', 'in:learner,admin'],
            'is_banned' => ['sometimes', 'boolean'],
        ]);

        $user->update($data);

        return response()->json(['user' => $user->fresh('tier')]);
    }

    public function questions(): JsonResponse
    {
        return response()->json([
            'questions' => Question::with('category')->latest('id')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function storeQuestion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'mode' => ['required', 'in:multiple_choice,grammar_correction,vocabulary,sentence_arrangement,listening,speaking,timed'],
            'difficulty' => ['required', 'in:easy,medium,hard'],
            'prompt' => ['required', 'string', 'min:4'],
            'context_sentence' => ['nullable', 'string'],
            'options_json' => ['nullable', 'array'],
            'correct_answer_json' => ['required', 'array'],
            'explanation' => ['required', 'string', 'min:4'],
            'audio_text' => ['nullable', 'string'],
            'is_approved' => ['boolean'],
        ]);

        $question = Question::create(array_merge($data, [
            'source' => 'admin',
            'created_by' => $request->user()->id,
        ]));

        return response()->json(['question' => $question->load('category')], 201);
    }

    public function updateQuestion(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['sometimes', 'string', 'min:4'],
            'difficulty' => ['sometimes', 'in:easy,medium,hard'],
            'explanation' => ['sometimes', 'string'],
            'is_approved' => ['sometimes', 'boolean'],
        ]);

        $question->update($data);

        return response()->json(['question' => $question->fresh('category')]);
    }

    public function deleteQuestion(Question $question): JsonResponse
    {
        $question->delete();
        return response()->json(['message' => 'Question deleted.']);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => Category::withCount('questions')->orderBy('sort_order')->get(),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['required', 'string', 'max:60', 'unique:categories,slug'],
            'description' => ['nullable', 'string', 'max:200'],
            'color_hex' => ['nullable', 'string', 'max:20'],
            'soft_hex' => ['nullable', 'string', 'max:20'],
        ]);

        $cat = Category::create($data);
        return response()->json(['category' => $cat], 201);
    }

    public function rules(): JsonResponse
    {
        return response()->json([
            'rules' => GameRule::orderBy('key')->get(),
        ]);
    }

    public function updateRule(Request $request, GameRule $rule): JsonResponse
    {
        $data = $request->validate([
            'value' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $rule->update(['value_json' => ['value' => $data['value']]]);
        $this->rules->clearCache();

        return response()->json(['rule' => $rule->fresh()]);
    }

    public function aiSettings(): JsonResponse
    {
        return response()->json([
            'settings' => AiSetting::first(),
        ]);
    }

    public function updateAiSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'model' => ['sometimes', 'string', 'max:80'],
            'temperature' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'enabled' => ['sometimes', 'boolean'],
            'system_prompt_prefix' => ['nullable', 'string', 'max:500'],
            'daily_generation_limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);

        $settings = AiSetting::firstOrCreate([]);
        $settings->update($data);

        return response()->json(['settings' => $settings->fresh()]);
    }

    public function matches(): JsonResponse
    {
        return response()->json([
            'matches' => ArenaMatch::with(['player1', 'player2', 'winner'])
                ->latest('id')
                ->limit(30)
                ->get(),
        ]);
    }

    public function reports(): JsonResponse
    {
        return response()->json([
            'reports' => ContentReport::with(['user', 'question'])
                ->latest('id')
                ->get(),
        ]);
    }

    public function resolveReport(Request $request, ContentReport $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:resolved,dismissed'],
            'resolution_note' => ['nullable', 'string', 'max:300'],
        ]);

        $report->update([
            'status' => $data['status'],
            'resolved_by' => $request->user()->id,
            'resolution_note' => $data['resolution_note'] ?? null,
        ]);

        return response()->json(['report' => $report->fresh(['user', 'question'])]);
    }
}
