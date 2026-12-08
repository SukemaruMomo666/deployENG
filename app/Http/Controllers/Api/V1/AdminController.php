<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AdminStoreCategoryRequest;
use App\Http\Requests\V1\AdminStoreLessonRequest;
use App\Http\Requests\V1\AdminStoreQuestionRequest;
use App\Http\Requests\V1\AdminUpdateAiSettingsRequest;
use App\Http\Requests\V1\AdminUpdateQuestionRequest;
use App\Http\Requests\V1\AdminUpdateRuleRequest;
use App\Http\Requests\V1\AdminUpdateUserRequest;
use App\Http\Resources\V1\AiGenerationLogResource;
use App\Http\Resources\V1\GameMatchResource;
use App\Http\Resources\V1\LearningCategoryResource;
use App\Http\Resources\V1\LearningLessonResource;
use App\Http\Resources\V1\QuestionResource;
use App\Http\Resources\V1\UserResource;
use App\Models\AdminAuditLog;
use App\Models\AiGenerationLog;
use App\Models\AiSetting;
use App\Models\Category;
use App\Models\ContentReport;
use App\Models\GameMatch;
use App\Models\GameRule;
use App\Models\LearningCategory;
use App\Models\LearningLesson;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionTag;
use App\Models\User;
use App\Models\XpTransaction;
use App\Services\AdminAnalyticsService;
use App\Services\AdminAuditService;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PromptRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(
        private AdminAuditService $audit,
        private AdminAnalyticsService $analyticsService,
    ) {}

    public function overview(): JsonResponse
    {
        $overview = $this->analyticsService->overviewStats();

        return response()->json([
            'stats' => $overview['stats'],
            'weekly_engagement' => $overview['weekly_engagement'],
            'question_stats' => $overview['question_stats'],
            'system_health' => $overview['system_health'],
            'rules' => GameRule::orderBy('key')->get(),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $tierSlug = trim((string) $request->query('tier', ''));
        $perPage = max(5, min(50, (int) $request->query('per_page', 15)));

        $paginator = User::with(['tier', 'profile', 'statistic'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, ['learner', 'admin'], true), fn ($q) => $q->where('role', $role))
            ->when($status === 'banned', fn ($q) => $q->where('is_banned', true))
            ->when($status === 'active', fn ($q) => $q->where('is_banned', false))
            ->when($tierSlug !== '', fn ($q) => $q->whereHas('tier', fn ($t) => $t->where('slug', $tierSlug)))
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'users' => UserResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showUser(User $user): JsonResponse
    {
        $user->load(['tier', 'profile', 'statistic', 'preference']);

        $sessions = LearningSession::with('lesson')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (LearningSession $s) => [
                'id' => $s->id,
                'mode' => $s->mode,
                'difficulty' => $s->difficulty,
                'status' => $s->status,
                'score' => (int) $s->score,
                'correct_count' => (int) $s->correct_count,
                'total_questions' => (int) $s->total_questions,
                'xp_earned' => (int) $s->xp_earned,
                'lesson_title' => $s->lesson?->title,
                'completed_at' => $s->completed_at?->toIso8601String(),
            ]);

        $matches = GameMatch::with(['players.user.tier', 'winner'])
            ->whereHas('players', fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(10)
            ->get();

        $transactions = XpTransaction::where('user_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (XpTransaction $tx) => [
                'id' => $tx->id,
                'source_type' => $tx->source_type,
                'xp_delta' => (int) $tx->xp_delta,
                'description' => $tx->description,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]);

        $auditHistory = AdminAuditLog::with('admin:id,name,email')
            ->where('target_type', 'user')
            ->where('target_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get();

        return response()->json([
            'user' => new UserResource($user),
            'learning_sessions' => $sessions,
            'matches' => GameMatchResource::collection($matches),
            'xp_transactions' => $transactions,
            'audit_logs' => $auditHistory,
        ]);
    }

    public function updateUser(AdminUpdateUserRequest $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id && $request->has('is_banned')) {
            return response()->json(['message' => 'Administrators cannot ban their own account.'], 422);
        }

        if ($user->id === $request->user()->id && $request->has('role') && $request->input('role') !== 'admin') {
            return response()->json(['message' => 'Administrators cannot remove their own admin role.'], 422);
        }

        $validated = $request->validated();
        $before = ['role' => $user->role, 'is_banned' => (bool) $user->is_banned];
        $user->update($validated);
        $after = ['role' => $user->role, 'is_banned' => (bool) $user->is_banned];

        $this->audit->record(
            admin: $request->user(),
            action: 'user.updated',
            targetType: 'user',
            targetId: $user->id,
            summary: "Updated {$user->email} (role={$after['role']}, banned=".($after['is_banned'] ? 'true' : 'false').')',
            before: $before,
            after: $after,
            request: $request
        );

        return response()->json([
            'user' => new UserResource($user->fresh(['tier', 'profile', 'statistic'])),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = LearningCategory::withCount('lessons')->orderBy('sort_order')->get();

        return response()->json([
            'categories' => LearningCategoryResource::collection($categories),
        ]);
    }

    public function storeCategory(AdminStoreCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $slug = $data['slug'] ?? Str::slug($data['name']);

        $category = LearningCategory::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? 'book',
            'color_hex' => $data['color_hex'] ?? '#58CC02',
            'sort_order' => (int) ($data['sort_order'] ?? (LearningCategory::max('sort_order') + 1)),
            'is_active' => true,
        ]);

        Category::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $category->name,
                'description' => $category->description,
                'color_hex' => $category->color_hex,
                'sort_order' => $category->sort_order,
                'is_active' => true,
            ]
        );

        $this->audit->record(
            admin: $request->user(),
            action: 'category.created',
            targetType: 'learning_category',
            targetId: $category->id,
            summary: "Created category '{$category->name}' ({$category->slug})",
            after: ['name' => $category->name, 'slug' => $category->slug],
            request: $request
        );

        return response()->json([
            'category' => new LearningCategoryResource($category),
        ], 201);
    }

    public function updateCategory(Request $request, LearningCategory $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
            'color_hex' => ['sometimes', 'string', 'max:16'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $before = ['name' => $category->name, 'is_active' => (bool) $category->is_active];
        $category->update($data);

        $this->audit->record(
            admin: $request->user(),
            action: 'category.updated',
            targetType: 'learning_category',
            targetId: $category->id,
            summary: "Updated category '{$category->name}'",
            before: $before,
            after: ['name' => $category->name, 'is_active' => (bool) $category->is_active],
            request: $request
        );

        return response()->json([
            'category' => new LearningCategoryResource($category->fresh()),
        ]);
    }

    public function deleteCategory(Request $request, LearningCategory $category): JsonResponse
    {
        $name = $category->name;
        $id = $category->id;
        $category->delete();

        $this->audit->record(
            admin: $request->user(),
            action: 'category.deleted',
            targetType: 'learning_category',
            targetId: $id,
            summary: "Deleted category '{$name}'",
            before: ['name' => $name],
            request: $request
        );

        return response()->json(['message' => 'Category archived cleanly.']);
    }

    public function lessons(Request $request): JsonResponse
    {
        $categoryId = $request->query('category_id');
        $difficulty = $request->query('difficulty');

        $lessons = LearningLesson::with('category')
            ->when($categoryId, fn ($q) => $q->where('learning_category_id', (int) $categoryId))
            ->when($difficulty, fn ($q) => $q->where('difficulty', $difficulty))
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'lessons' => LearningLessonResource::collection($lessons),
        ]);
    }

    public function storeLesson(AdminStoreLessonRequest $request): JsonResponse
    {
        $data = $request->validated();
        $slug = $data['slug'] ?? Str::slug($data['title']).'-'.Str::lower(Str::random(4));

        $lesson = LearningLesson::create([
            'learning_category_id' => $data['learning_category_id'],
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'difficulty' => $data['difficulty'],
            'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 5),
            'xp_reward' => (int) ($data['xp_reward'] ?? 50),
            'sort_order' => (int) ($data['sort_order'] ?? 1),
            'is_published' => true,
        ]);

        $this->audit->record(
            admin: $request->user(),
            action: 'lesson.created',
            targetType: 'learning_lesson',
            targetId: $lesson->id,
            summary: "Created lesson '{$lesson->title}'",
            after: ['title' => $lesson->title, 'difficulty' => $lesson->difficulty],
            request: $request
        );

        return response()->json([
            'lesson' => new LearningLessonResource($lesson->load('category')),
        ], 201);
    }

    public function updateLesson(Request $request, LearningLesson $lesson): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'min:2', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'difficulty' => ['sometimes', 'in:easy,medium,hard'],
            'estimated_minutes' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'xp_reward' => ['sometimes', 'integer', 'min:10', 'max:300'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $before = ['title' => $lesson->title, 'is_published' => (bool) $lesson->is_published];
        $lesson->update($data);

        $this->audit->record(
            admin: $request->user(),
            action: 'lesson.updated',
            targetType: 'learning_lesson',
            targetId: $lesson->id,
            summary: "Updated lesson '{$lesson->title}'",
            before: $before,
            after: ['title' => $lesson->title, 'is_published' => (bool) $lesson->is_published],
            request: $request
        );

        return response()->json([
            'lesson' => new LearningLessonResource($lesson->fresh('category')),
        ]);
    }

    public function deleteLesson(Request $request, LearningLesson $lesson): JsonResponse
    {
        $title = $lesson->title;
        $id = $lesson->id;
        $lesson->delete();

        $this->audit->record(
            admin: $request->user(),
            action: 'lesson.deleted',
            targetType: 'learning_lesson',
            targetId: $id,
            summary: "Deleted lesson '{$title}'",
            before: ['title' => $title],
            request: $request
        );

        return response()->json(['message' => 'Lesson archived cleanly.']);
    }

    public function contentSummary(): JsonResponse
    {
        return response()->json([
            'summary' => [
                'paths_count' => LearningCategory::count(),
                'lessons_count' => LearningLesson::count(),
                'vocabulary_count' => Question::whereIn('mode', ['vocabulary', 'vocabulary_matching'])->count(),
                'grammar_count' => Question::where('mode', 'grammar_correction')->count(),
                'listening_count' => Question::where('mode', 'listening')->count(),
                'speaking_count' => Question::where('mode', 'speaking')->count(),
            ],
        ]);
    }

    public function questions(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $mode = trim((string) $request->query('mode', ''));
        $difficulty = trim((string) $request->query('difficulty', ''));
        $categoryId = $request->query('category_id');
        $perPage = max(5, min(100, (int) $request->query('per_page', 20)));

        $paginator = Question::with(['options', 'tags', 'learningCategory'])
            ->when($search !== '', fn ($q) => $q->where('prompt', 'like', "%{$search}%"))
            ->when($mode !== '', fn ($q) => $q->where('mode', $mode))
            ->when($difficulty !== '', fn ($q) => $q->where('difficulty', $difficulty))
            ->when($categoryId, fn ($q) => $q->where('learning_category_id', (int) $categoryId))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'questions' => QuestionResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function previewQuestion(AdminStoreQuestionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $hasCorrect = collect($data['options'])->contains(fn ($o) => (bool) ($o['is_correct'] ?? false));
        if (! $hasCorrect) {
            return response()->json(['message' => 'At least one option must be marked as correct.'], 422);
        }

        $category = LearningCategory::find($data['learning_category_id']);

        return response()->json([
            'valid' => true,
            'preview' => [
                'category_name' => $category?->name ?? 'General',
                'mode' => $data['mode'],
                'difficulty' => $data['difficulty'],
                'language_level' => $data['language_level'] ?? 'intermediate',
                'prompt' => $data['prompt'],
                'context_sentence' => $data['context_sentence'] ?? null,
                'explanation' => $data['explanation'],
                'audio_text' => $data['audio_text'] ?? null,
                'media_url' => $data['media_url'] ?? null,
                'options' => array_values($data['options']),
                'tags' => array_values(array_unique($data['tags'] ?? [$data['mode'], $data['difficulty']])),
            ],
        ]);
    }

    public function storeQuestion(AdminStoreQuestionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $hasCorrect = collect($data['options'])->contains(fn ($o) => (bool) ($o['is_correct'] ?? false));
        if (! $hasCorrect) {
            return response()->json(['message' => 'At least one option must be marked as correct.'], 422);
        }

        $question = DB::transaction(function () use ($data, $request) {
            $learningCat = LearningCategory::findOrFail($data['learning_category_id']);
            $legacyCat = Category::firstOrCreate(
                ['slug' => $learningCat->slug],
                ['name' => $learningCat->name, 'color_hex' => $learningCat->color_hex, 'is_active' => true]
            );

            $optionLabels = collect($data['options'])->pluck('label')->values()->all();
            $correctEntry = collect(array_values($data['options']))
                ->map(fn ($o, $idx) => ['idx' => $idx, 'label' => $o['label'], 'is_correct' => (bool) $o['is_correct']])
                ->firstWhere('is_correct', true);

            $question = Question::create([
                'category_id' => $legacyCat->id,
                'learning_category_id' => $learningCat->id,
                'learning_lesson_id' => $data['learning_lesson_id'] ?? null,
                'mode' => $data['mode'],
                'difficulty' => $data['difficulty'],
                'language_level' => $data['language_level'] ?? 'intermediate',
                'prompt' => $data['prompt'],
                'context_sentence' => $data['context_sentence'] ?? null,
                'options_json' => $optionLabels,
                'correct_answer_json' => [
                    'index' => $correctEntry['idx'] ?? 0,
                    'value' => $correctEntry['label'] ?? '',
                ],
                'explanation' => $data['explanation'],
                'learning_objective' => $data['learning_objective'] ?? null,
                'audio_text' => $data['audio_text'] ?? null,
                'media_url' => $data['media_url'] ?? null,
                'media_type' => ! empty($data['media_url']) ? 'audio' : null,
                'time_limit_seconds' => (int) ($data['time_limit_seconds'] ?? 30),
                'xp_reward' => (int) ($data['xp_reward'] ?? 20),
                'source' => 'admin',
                'is_approved' => (bool) ($data['is_approved'] ?? true),
                'created_by' => $request->user()->id,
            ]);

            foreach (array_values($data['options']) as $idx => $opt) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'option_key' => 'opt_'.($idx + 1),
                    'label' => $opt['label'],
                    'is_correct' => (bool) $opt['is_correct'],
                    'sort_order' => $idx,
                ]);
            }

            foreach (array_unique($data['tags'] ?? [$data['mode'], $data['difficulty']]) as $tag) {
                QuestionTag::firstOrCreate([
                    'question_id' => $question->id,
                    'tag' => Str::slug($tag),
                ]);
            }

            return $question->fresh(['options', 'tags', 'learningCategory']);
        });

        $this->audit->record(
            admin: $request->user(),
            action: 'question.created',
            targetType: 'question',
            targetId: $question->id,
            summary: "Published question #{$question->id} ({$question->mode}/{$question->difficulty})",
            after: ['prompt' => Str::limit($question->prompt, 120)],
            request: $request
        );

        return response()->json([
            'question' => new QuestionResource($question),
        ], 201);
    }

    public function updateQuestion(AdminUpdateQuestionRequest $request, Question $question): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['options'])) {
            $hasCorrect = collect($data['options'])->contains(fn ($o) => (bool) ($o['is_correct'] ?? false));
            if (! $hasCorrect) {
                return response()->json(['message' => 'At least one option must be marked as correct.'], 422);
            }
        }

        $before = ['prompt' => $question->prompt, 'difficulty' => $question->difficulty, 'is_approved' => (bool) $question->is_approved];

        $updated = DB::transaction(function () use ($data, $question) {
            $fields = array_intersect_key($data, array_flip([
                'learning_category_id',
                'learning_lesson_id',
                'mode',
                'difficulty',
                'language_level',
                'prompt',
                'context_sentence',
                'explanation',
                'learning_objective',
                'audio_text',
                'media_url',
                'time_limit_seconds',
                'xp_reward',
                'is_approved',
            ]));

            if (isset($data['options'])) {
                $optionLabels = collect($data['options'])->pluck('label')->values()->all();
                $correctEntry = collect(array_values($data['options']))
                    ->map(fn ($o, $idx) => ['idx' => $idx, 'label' => $o['label'], 'is_correct' => (bool) $o['is_correct']])
                    ->firstWhere('is_correct', true);

                $fields['options_json'] = $optionLabels;
                $fields['correct_answer_json'] = [
                    'index' => $correctEntry['idx'] ?? 0,
                    'value' => $correctEntry['label'] ?? '',
                ];

                QuestionOption::where('question_id', $question->id)->delete();
                foreach (array_values($data['options']) as $idx => $opt) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'option_key' => 'opt_'.($idx + 1),
                        'label' => $opt['label'],
                        'is_correct' => (bool) $opt['is_correct'],
                        'sort_order' => $idx,
                    ]);
                }
            }

            if ($fields) {
                $question->update($fields);
            }

            if (isset($data['tags'])) {
                QuestionTag::where('question_id', $question->id)->delete();
                foreach (array_unique($data['tags']) as $tag) {
                    QuestionTag::firstOrCreate([
                        'question_id' => $question->id,
                        'tag' => Str::slug($tag),
                    ]);
                }
            }

            return $question->fresh(['options', 'tags', 'learningCategory']);
        });

        $this->audit->record(
            admin: $request->user(),
            action: 'question.updated',
            targetType: 'question',
            targetId: $question->id,
            summary: "Updated question #{$question->id}",
            before: $before,
            after: ['prompt' => $updated->prompt, 'difficulty' => $updated->difficulty, 'is_approved' => (bool) $updated->is_approved],
            request: $request
        );

        return response()->json([
            'question' => new QuestionResource($updated),
        ]);
    }

    public function deleteQuestion(Request $request, Question $question): JsonResponse
    {
        $id = $question->id;
        $prompt = Str::limit($question->prompt, 120);
        $question->delete();

        $this->audit->record(
            admin: $request->user(),
            action: 'question.deleted',
            targetType: 'question',
            targetId: $id,
            summary: "Archived question #{$id}",
            before: ['prompt' => $prompt],
            request: $request
        );

        return response()->json(['message' => 'Question archived cleanly.']);
    }

    public function matches(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $perPage = max(5, min(50, (int) $request->query('per_page', 20)));

        $paginator = GameMatch::with(['players.user.tier', 'winner'])
            ->when($status !== '' && $status !== 'all', function ($q) use ($status) {
                if ($status === 'active') {
                    $q->whereIn('status', ['waiting', 'matched', 'countdown', 'in_progress', 'active']);
                } else {
                    $q->where('status', $status);
                }
            })
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'counts' => [
                'active' => GameMatch::whereIn('status', ['waiting', 'matched', 'countdown', 'in_progress', 'active'])->count(),
                'completed' => GameMatch::where('status', 'completed')->count(),
                'abandoned' => GameMatch::where('status', 'abandoned')->count(),
                'cancelled' => GameMatch::where('status', 'cancelled')->count(),
                'error_reports' => ContentReport::where('status', 'open')->count(),
            ],
            'matches' => GameMatchResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showMatch(GameMatch $match): JsonResponse
    {
        $match->load(['players.user.tier', 'players.user.profile', 'questions.question.options', 'winner']);

        return response()->json([
            'match' => new GameMatchResource($match),
        ]);
    }

    public function aiSettings(GeminiClient $client, PromptRegistry $prompts): JsonResponse
    {
        $setting = AiSetting::first();

        return response()->json([
            'settings' => $this->formatAiSettings($setting, $client, $prompts),
            'prompts' => $prompts->catalog(),
            'usage_summary' => [
                'total_calls' => AiGenerationLog::count(),
                'failed_calls' => AiGenerationLog::whereIn('status', ['failed', 'rejected_output'])->count(),
                'tokens_used' => (int) AiGenerationLog::sum('tokens_used'),
            ],
        ]);
    }

    public function updateAiSettings(
        AdminUpdateAiSettingsRequest $request,
        GeminiClient $client,
        PromptRegistry $prompts
    ): JsonResponse {
        $setting = AiSetting::firstOrCreate([], [
            'provider' => 'gemini',
            'model' => config('services.gemini.model', 'gemini-2.0-flash'),
            'base_url' => config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'),
            'temperature' => 0.45,
            'enabled' => true,
            'fallback_enabled' => true,
            'prompt_version' => 'v1.0',
            'system_prompt_prefix' => 'You are Arlo, a warm, encouraging English learning coach.',
            'daily_generation_limit' => 50,
        ]);

        $validated = $request->validated();
        $apiKeyChanged = false;

        if (! empty($validated['clear_api_key'])) {
            $validated['api_key_encrypted'] = null;
            $apiKeyChanged = true;
        } elseif (isset($validated['api_key']) && trim((string) $validated['api_key']) !== '') {
            $validated['api_key_encrypted'] = Crypt::encryptString(trim((string) $validated['api_key']));
            $apiKeyChanged = true;
        }
        unset($validated['api_key'], $validated['clear_api_key']);

        $before = $setting->only(['provider', 'model', 'base_url', 'temperature', 'enabled', 'fallback_enabled', 'prompt_version', 'daily_generation_limit']);
        $setting->update($validated);
        $fresh = $setting->fresh();
        $after = $fresh->only(['provider', 'model', 'base_url', 'temperature', 'enabled', 'fallback_enabled', 'prompt_version', 'daily_generation_limit']);
        $after['api_key_changed'] = $apiKeyChanged;

        $this->audit->record(
            admin: $request->user(),
            action: 'ai_settings.updated',
            targetType: 'ai_setting',
            targetId: $setting->id,
            summary: "Updated AI configuration (model={$after['model']}, enabled=".($after['enabled'] ? 'true' : 'false').($apiKeyChanged ? ', api_key=updated' : '').')',
            before: $before,
            after: $after,
            request: $request
        );

        return response()->json([
            'settings' => $this->formatAiSettings($fresh, $client, $prompts),
        ]);
    }

    public function testAiConnection(Request $request, GeminiClient $client): JsonResponse
    {
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:512'],
            'model' => ['nullable', 'string', 'max:80'],
            'base_url' => ['nullable', 'url', 'max:255'],
        ]);

        $result = $client->testConnection(
            overrideKey: $data['api_key'] ?? null,
            overrideModel: $data['model'] ?? null,
            overrideBaseUrl: $data['base_url'] ?? null,
        );

        return response()->json($result, $result['ok'] ? 200 : 200);
    }

    public function importQuestions(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*.category_slug' => ['nullable', 'string', 'max:80'],
            'questions.*.learning_category_id' => ['nullable', 'integer'],
            'questions.*.mode' => ['required', 'string', 'in:multiple_choice,true_false,fill_blank,grammar_correction,vocabulary,vocabulary_matching,sentence_arrangement,listening,speaking,timed'],
            'questions.*.difficulty' => ['required', 'string', 'in:easy,medium,hard'],
            'questions.*.language_level' => ['nullable', 'string', 'in:beginner,elementary,intermediate,upper_intermediate,advanced'],
            'questions.*.prompt' => ['required', 'string', 'min:4', 'max:500'],
            'questions.*.context_sentence' => ['nullable', 'string', 'max:600'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.correct_index' => ['nullable', 'integer', 'min:0', 'max:10'],
            'questions.*.correct_answer_json' => ['nullable', 'array'],
            'questions.*.explanation' => ['required', 'string', 'min:4', 'max:1000'],
            'questions.*.indonesian_translation' => ['nullable', 'string', 'max:600'],
            'questions.*.indonesian_explanation' => ['nullable', 'string', 'max:1000'],
            'questions.*.natural_alternatives' => ['nullable', 'array'],
            'questions.*.learning_objective' => ['nullable', 'string', 'max:255'],
            'questions.*.audio_text' => ['nullable', 'string', 'max:600'],
            'questions.*.media_url' => ['nullable', 'string', 'max:255'],
            'questions.*.tags' => ['nullable', 'array'],
        ]);

        $defaultLearningCat = LearningCategory::orderBy('id')->first();
        $defaultLegacyCat = Category::orderBy('id')->first();
        if (! $defaultLearningCat || ! $defaultLegacyCat) {
            return response()->json(['message' => 'Learning categories must exist before importing questions.'], 422);
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($payload, $request, $defaultLearningCat, $defaultLegacyCat, &$imported, &$skipped) {
            foreach ($payload['questions'] as $item) {
                if (Question::where('mode', $item['mode'])->where('prompt', $item['prompt'])->exists()) {
                    $skipped++;
                    continue;
                }

                $learningCat = ! empty($item['learning_category_id'])
                    ? (LearningCategory::find($item['learning_category_id']) ?? $defaultLearningCat)
                    : (! empty($item['category_slug'])
                        ? (LearningCategory::where('slug', $item['category_slug'])->first() ?? $defaultLearningCat)
                        : $defaultLearningCat);
                $legacyCat = Category::where('slug', $learningCat->slug)->first() ?? $defaultLegacyCat;

                $rawOpts = $item['options'] ?? [];
                $optionLabels = [];
                foreach ($rawOpts as $opt) {
                    $optionLabels[] = is_array($opt) ? (string) ($opt['label'] ?? '') : (string) $opt;
                }

                $correctJson = $item['correct_answer_json'] ?? null;
                if (! $correctJson) {
                    $cIdx = (int) ($item['correct_index'] ?? 0);
                    $correctJson = [
                        'index' => $cIdx,
                        'value' => $optionLabels[$cIdx] ?? '',
                    ];
                }

                $question = Question::create([
                    'category_id' => $legacyCat->id,
                    'learning_category_id' => $learningCat->id,
                    'mode' => $item['mode'],
                    'difficulty' => $item['difficulty'],
                    'language_level' => $item['language_level'] ?? match ($item['difficulty']) {
                        'easy' => 'beginner',
                        'hard' => 'upper_intermediate',
                        default => 'intermediate',
                    },
                    'prompt' => $item['prompt'],
                    'context_sentence' => $item['context_sentence'] ?? null,
                    'options_json' => $optionLabels ?: null,
                    'correct_answer_json' => $correctJson,
                    'explanation' => $item['explanation'],
                    'indonesian_translation' => $item['indonesian_translation'] ?? null,
                    'indonesian_explanation' => $item['indonesian_explanation'] ?? null,
                    'natural_alternatives_json' => $item['natural_alternatives'] ?? null,
                    'learning_objective' => $item['learning_objective'] ?? null,
                    'audio_text' => $item['audio_text'] ?? null,
                    'media_url' => $item['media_url'] ?? null,
                    'media_type' => ! empty($item['media_url']) ? 'audio/wav' : null,
                    'time_limit_seconds' => $item['mode'] === 'timed' ? 15 : 30,
                    'xp_reward' => $item['difficulty'] === 'hard' ? 30 : ($item['difficulty'] === 'medium' ? 25 : 20),
                    'source' => 'admin_import',
                    'is_approved' => true,
                    'created_by' => $request->user()->id,
                ]);

                if ($optionLabels !== [] && $item['mode'] !== 'vocabulary_matching') {
                    $cIdx = (int) ($correctJson['index'] ?? 0);
                    foreach (array_values($optionLabels) as $idx => $label) {
                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_key' => 'opt_'.($idx + 1),
                            'label' => Str::limit($label, 250, ''),
                            'is_correct' => $idx === $cIdx,
                            'sort_order' => $idx,
                        ]);
                    }
                }

                foreach (array_unique($item['tags'] ?? [$item['mode'], $item['difficulty']]) as $tag) {
                    QuestionTag::firstOrCreate([
                        'question_id' => $question->id,
                        'tag' => Str::slug((string) $tag),
                    ]);
                }

                $imported++;
            }
        });

        $this->audit->record(
            admin: $request->user(),
            action: 'question.bulk_imported',
            targetType: 'question',
            targetId: null,
            summary: "Bulk imported {$imported} questions ({$skipped} duplicates skipped)",
            before: null,
            after: ['imported' => $imported, 'skipped' => $skipped],
            request: $request
        );

        return response()->json([
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'message' => "Berhasil mengimpor {$imported} soal baru ({$skipped} duplikat dilewati).",
        ], 201);
    }

    private function formatAiSettings(?AiSetting $setting, GeminiClient $client, PromptRegistry $prompts): array
    {
        $envKey = trim((string) config('services.gemini.api_key'));
        $envMasked = $envKey !== ''
            ? (strlen($envKey) >= 10 ? substr($envKey, 0, 6).'••••••'.substr($envKey, -4) : '••••••')
            : null;
        $source = $client->apiKeySource();

        return [
            'id' => $setting?->id,
            'provider' => $setting?->provider ?? 'gemini',
            'model' => $setting?->model ?? config('services.gemini.model', 'gemini-2.0-flash'),
            'base_url' => $setting?->base_url ?: config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'),
            'temperature' => (float) ($setting?->temperature ?? 0.45),
            'enabled' => (bool) ($setting?->enabled ?? true),
            'fallback_enabled' => (bool) ($setting?->fallback_enabled ?? true),
            'prompt_version' => $setting?->prompt_version ?? $prompts->version(),
            'system_prompt_prefix' => $setting?->system_prompt_prefix ?? $client->currentPrefix(),
            'daily_generation_limit' => (int) ($setting?->daily_generation_limit ?? 50),
            'gemini_configured' => $client->isConfigured(),
            'has_api_key' => $source !== 'none',
            'api_key_source' => $source,
            'api_key_masked' => $setting?->getMaskedApiKey() ?: $envMasked,
        ];
    }

    public function updateRule(AdminUpdateRuleRequest $request, GameRule $rule): JsonResponse
    {
        $before = ['value' => $rule->value];
        $rule->update($request->validated());

        $this->audit->record(
            admin: $request->user(),
            action: 'rule.updated',
            targetType: 'game_rule',
            targetId: $rule->id,
            summary: "Updated rule '{$rule->key}' from {$before['value']} to {$rule->value}",
            before: $before,
            after: ['value' => $rule->value],
            request: $request
        );

        return response()->json(['rule' => $rule->fresh()]);
    }

    public function aiLogs(Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', ''));
        $feature = trim((string) $request->query('feature', ''));
        $perPage = max(10, min(100, (int) $request->query('per_page', 30)));

        $paginator = AiGenerationLog::when($status !== '' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($feature !== '', fn ($q) => $q->where('feature', $feature))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'logs' => AiGenerationLogResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function reports(): JsonResponse
    {
        $reports = ContentReport::with(['user:id,name,email', 'question:id,prompt,mode'])
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json(['reports' => $reports]);
    }

    public function resolveReport(Request $request, ContentReport $report): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:resolved,dismissed'],
            'resolution_note' => ['nullable', 'string', 'max:255'],
        ]);

        $before = ['status' => $report->status];
        $report->update([
            'status' => $data['status'],
            'resolution_note' => $data['resolution_note'] ?? null,
            'resolved_by' => $request->user()->id,
        ]);

        $this->audit->record(
            admin: $request->user(),
            action: 'report.resolved',
            targetType: 'content_report',
            targetId: $report->id,
            summary: "Marked report #{$report->id} as {$data['status']}",
            before: $before,
            after: ['status' => $data['status']],
            request: $request
        );

        return response()->json(['report' => $report->fresh()]);
    }

    public function analytics(): JsonResponse
    {
        return response()->json([
            'reports' => $this->analyticsService->reports(),
        ]);
    }

    public function exportAnalytics(Request $request): Response
    {
        $type = (string) $request->query('type', 'summary');
        if (! in_array($type, ['summary', 'users', 'questions', 'matches', 'ai_logs'], true)) {
            $type = 'summary';
        }

        $export = $this->analyticsService->exportCsv($type);

        $this->audit->record(
            admin: $request->user(),
            action: 'report.exported',
            targetType: 'analytics_export',
            targetId: null,
            summary: "Exported {$type} CSV analytics report ({$export['filename']})",
            after: ['type' => $type, 'filename' => $export['filename']],
            request: $request
        );

        return response($export['csv'], 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$export['filename']}\"",
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $action = trim((string) $request->query('action', ''));
        $search = trim((string) $request->query('search', ''));
        $perPage = max(10, min(50, (int) $request->query('per_page', 20)));

        $paginator = AdminAuditLog::with('admin:id,name,email')
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($search !== '', fn ($q) => $q->where('summary', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'audit_logs' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
