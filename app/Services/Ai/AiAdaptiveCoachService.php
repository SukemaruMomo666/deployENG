<?php

namespace App\Services\Ai;

use App\Http\Resources\V1\LearningLessonResource;
use App\Http\Resources\V1\QuestionResource;
use App\Models\LearningAttempt;
use App\Models\LearningLesson;
use App\Models\Question;
use App\Models\User;
use App\Services\AdaptiveDifficultyService;

class AiAdaptiveCoachService
{
    public function __construct(private AdaptiveDifficultyService $adaptive) {}

    public function buildPlan(User $user): array
    {
        // Strictly derived from persisted academic performance — never infers sensitive personal attributes
        $rec = $this->adaptive->recommendForUser($user);
        $nextDifficulty = $rec['recommended_level'];

        $recentAttempts = LearningAttempt::with(['question.learningCategory'])
            ->where('user_id', $user->id)
            ->latest('attempted_at')
            ->limit(30)
            ->get();

        $topicStats = [];
        $missedQuestionIds = [];
        foreach ($recentAttempts as $attempt) {
            $cat = $attempt->question?->learningCategory;
            $slug = $cat?->slug ?? 'general';
            $name = $cat?->name ?? 'General English';

            if (! isset($topicStats[$slug])) {
                $topicStats[$slug] = ['slug' => $slug, 'name' => $name, 'attempts' => 0, 'correct' => 0];
            }
            $topicStats[$slug]['attempts']++;
            if ($attempt->is_correct) {
                $topicStats[$slug]['correct']++;
            } else {
                $missedQuestionIds[] = $attempt->question_id;
            }
        }

        $weakTopics = collect($topicStats)
            ->map(function (array $t) {
                $acc = $t['attempts'] > 0 ? (int) round(($t['correct'] / $t['attempts']) * 100) : 0;

                return array_merge($t, ['accuracy_percent' => $acc]);
            })
            ->sortBy('accuracy_percent')
            ->values()
            ->take(3)
            ->all();

        $missedIds = array_values(array_unique(array_filter($missedQuestionIds)));
        $revisionQuestions = count($missedIds) > 0
            ? Question::with(['options', 'tags', 'learningCategory'])
                ->whereIn('id', array_slice($missedIds, 0, 5))
                ->where('is_approved', true)
                ->get()
            : Question::with(['options', 'tags', 'learningCategory'])
                ->where('language_level', $nextDifficulty)
                ->where('is_approved', true)
                ->limit(3)
                ->get();

        $weakSlugs = array_column($weakTopics, 'slug');
        $recommendedLessons = LearningLesson::with('category')
            ->where('is_published', true)
            ->when(count($weakSlugs) > 0, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', $weakSlugs)))
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        if ($recommendedLessons->isEmpty()) {
            $recommendedLessons = LearningLesson::with('category')
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->limit(4)
                ->get();
        }

        return [
            'next_difficulty' => $nextDifficulty,
            'current_level' => $rec['current_level'],
            'recent_accuracy_percent' => $rec['recent_accuracy_percent'],
            'rationale' => $rec['rationale'],
            'weak_topics' => $weakTopics,
            'revision_questions' => QuestionResource::collection($revisionQuestions),
            'recommended_lessons' => LearningLessonResource::collection($recommendedLessons),
        ];
    }
}
