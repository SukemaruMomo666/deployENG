<?php

namespace App\Services;

use App\Models\CefrModule;
use App\Models\CoupleGroup;
use App\Models\LearningAttempt;
use App\Models\LearningSession;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserCefrProgress;
use App\Models\UserStatistic;
use Illuminate\Support\Facades\DB;

class PersonalLearningProfileService
{
    public const CEFR_ORDER = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

    public function buildSummary(User $user): array
    {
        $user->loadMissing(['tier', 'profile', 'statistic', 'preference']);
        $profile = $user->profile;
        $pref = $user->preference;
        $stat = $user->statistic ?? UserStatistic::firstOrCreate(['user_id' => $user->id]);

        // Performance-based CEFR estimation (never derived from XP alone)
        $attempts = LearningAttempt::with('question')
            ->where('user_id', $user->id)
            ->latest('attempted_at')
            ->limit(100)
            ->get();

        $totalAttempts = $attempts->count();
        $correctCount = $attempts->where('is_correct', true)->count();
        $accuracyPct = $totalAttempts > 0 ? (int) round(($correctCount / $totalAttempts) * 100) : 0;

        $cefrProgress = UserCefrProgress::with('module')
            ->where('user_id', $user->id)
            ->get();

        $completedLevels = $cefrProgress
            ->filter(fn ($p) => $p->assessment_score_pct >= 70 && $p->module)
            ->pluck('module.cefr_level')
            ->unique()
            ->values()
            ->all();

        $estimatedCefr = $profile?->cefr_level ?? 'A2';
        if ($completedLevels !== []) {
            $highestIdx = 0;
            foreach ($completedLevels as $lvl) {
                $idx = array_search($lvl, self::CEFR_ORDER, true);
                if ($idx !== false && $idx > $highestIdx) {
                    $highestIdx = $idx;
                }
            }
            // Advance estimate to current mastered CEFR or next band when assessment + accuracy support it
            $nextIdx = ($accuracyPct >= 75 && $highestIdx < 5) ? $highestIdx + 1 : $highestIdx;
            $estimatedCefr = self::CEFR_ORDER[$nextIdx];
        } elseif ($totalAttempts >= 8 && $accuracyPct >= 85) {
            $estimatedCefr = 'B1';
        } elseif ($totalAttempts >= 4 && $accuracyPct >= 65 && $estimatedCefr === 'A1') {
            $estimatedCefr = 'A2';
        }

        // Weak topic identification strictly from recorded mistakes
        $byMode = [];
        foreach ($attempts as $att) {
            $mode = $att->question?->mode ?? 'general';
            $byMode[$mode] ??= ['mode' => $mode, 'attempts' => 0, 'correct' => 0];
            $byMode[$mode]['attempts']++;
            if ($att->is_correct) {
                $byMode[$mode]['correct']++;
            }
        }

        $weakTopics = collect($byMode)
            ->map(function (array $row) {
                $acc = $row['attempts'] > 0 ? (int) round(($row['correct'] / $row['attempts']) * 100) : 0;

                return [
                    'topic' => $row['mode'],
                    'accuracy_pct' => $acc,
                    'attempts' => $row['attempts'],
                ];
            })
            ->filter(fn ($r) => $r['attempts'] >= 1 && $r['accuracy_pct'] < 75)
            ->sortBy('accuracy_pct')
            ->values()
            ->take(4)
            ->all();

        $vocabCorrect = $attempts
            ->filter(fn ($a) => $a->is_correct && in_array($a->question?->mode, ['vocabulary', 'vocabulary_matching', 'multiple_choice'], true))
            ->pluck('question_id')
            ->unique()
            ->count();
        $cefrModulesDone = $cefrProgress->where('lesson_completed', true)->count();
        $vocabLearnedCount = $vocabCorrect + ($cefrModulesDone * 8);

        $grammarAttempts = $attempts->filter(fn ($a) => in_array($a->question?->mode, ['grammar_correction', 'fill_blank', 'sentence_arrangement'], true));
        $grammarMasteryPct = $grammarAttempts->count() > 0
            ? (int) round(($grammarAttempts->where('is_correct', true)->count() / $grammarAttempts->count()) * 100)
            : max(0, (int) ($profile?->grammar_mastery_pct ?? 0));

        $speakingSessions = LearningSession::where('user_id', $user->id)
            ->where('mode', 'speaking')
            ->count();
        $speakingAttempts = $attempts->filter(fn ($a) => $a->question?->mode === 'speaking')->count();

        $listeningAttempts = $attempts->filter(fn ($a) => $a->question?->mode === 'listening');
        $listeningAccuracy = $listeningAttempts->count() > 0
            ? (int) round(($listeningAttempts->where('is_correct', true)->count() / $listeningAttempts->count()) * 100)
            : 0;

        // Sync estimated CEFR metrics back to user_profiles cleanly
        if ($profile) {
            $profile->update([
                'cefr_level' => $estimatedCefr,
                'weak_topics_json' => array_column($weakTopics, 'topic'),
                'vocabulary_mastered_count' => $vocabLearnedCount,
                'grammar_mastery_pct' => $grammarMasteryPct,
            ]);
        }

        // Recommended next CEFR modules not yet passed
        $passedIds = $cefrProgress->where('assessment_score_pct', '>=', 70)->pluck('cefr_module_id')->all();
        $recommendedModules = CefrModule::where('is_active', true)
            ->whereNotIn('id', $passedIds)
            ->orderByRaw("CASE cefr_level WHEN 'A1' THEN 1 WHEN 'A2' THEN 2 WHEN 'B1' THEN 3 WHEN 'B2' THEN 4 WHEN 'C1' THEN 5 ELSE 6 END")
            ->orderBy('sort_order')
            ->limit(4)
            ->get(['id', 'cefr_level', 'skill_track', 'slug', 'title_id', 'title_en', 'objective_id']);

        $coupleGroup = CoupleGroup::with(['owner:id,name,xp,daily_streak', 'partner:id,name,xp,daily_streak'])
            ->where('status', 'active')
            ->where(fn ($q) => $q->where('owner_user_id', $user->id)->orWhere('partner_user_id', $user->id))
            ->first();

        $recentAchievements = UserAchievement::with('achievement')
            ->where('user_id', $user->id)
            ->latest('unlocked_at')
            ->limit(3)
            ->get()
            ->map(fn ($ua) => [
                'id' => $ua->achievement_id,
                'title' => $ua->achievement?->title,
                'description' => $ua->achievement?->description,
                'unlocked_at' => $ua->unlocked_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'cefr_estimate' => $estimatedCefr,
            'proficiency_note_id' => 'Estimasi CEFR dihitung dari hasil latihan & asesmen modul, bukan dari total XP semata.',
            'ui_language' => $pref?->ui_language ?: ($pref?->locale ?: 'id'),
            'english_variety' => $pref?->english_variety ?: 'both',
            'show_translations_default' => (bool) ($pref?->show_translations_default ?? true),
            'immersion_mode' => (bool) ($pref?->immersion_mode ?? false),
            'daily_goal_minutes' => (int) ($profile?->daily_goal_minutes ?? 15),
            'learning_goals' => $profile?->learning_goals_json ?? ['Percakapan sehari-hari', 'Karier & presentasi kerja'],
            'daily_streak' => (int) $user->daily_streak,
            'xp' => (int) $user->xp,
            'accuracy_pct' => $accuracyPct,
            'vocabulary_learned' => $vocabLearnedCount,
            'grammar_mastery_pct' => $grammarMasteryPct,
            'speaking_activity_count' => $speakingSessions + $speakingAttempts,
            'listening_accuracy_pct' => $listeningAccuracy,
            'lessons_completed' => (int) $stat->lessons_completed + $cefrModulesDone,
            'weak_topics' => $weakTopics,
            'recommended_modules' => $recommendedModules,
            'recent_achievements' => $recentAchievements,
            'couple_snapshot' => $coupleGroup ? [
                'id' => $coupleGroup->id,
                'name' => $coupleGroup->name,
                'shared_streak' => (int) $coupleGroup->shared_streak,
                'shared_xp' => (int) $coupleGroup->shared_xp,
                'partner_name' => $coupleGroup->owner_user_id === $user->id
                    ? $coupleGroup->partner?->name
                    : $coupleGroup->owner?->name,
            ] : null,
        ];
    }
}
