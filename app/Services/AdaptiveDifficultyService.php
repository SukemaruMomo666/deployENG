<?php

namespace App\Services;

use App\Models\LearningAttempt;
use App\Models\User;

class AdaptiveDifficultyService
{
    public const LEVELS = [
        'beginner',
        'elementary',
        'intermediate',
        'upper_intermediate',
        'advanced',
    ];

    public function recommendForUser(User $user): array
    {
        $attempts = LearningAttempt::with('question:id,language_level,mode')
            ->where('user_id', $user->id)
            ->latest('attempted_at')
            ->limit(15)
            ->get();

        $profileLevel = $user->profile?->english_level;
        $fallbackLevel = match ($user->preferred_difficulty ?? 'medium') {
            'easy' => 'beginner',
            'hard' => 'upper_intermediate',
            default => 'intermediate',
        };
        $baseLevel = in_array($profileLevel, self::LEVELS, true) ? $profileLevel : $fallbackLevel;

        if ($attempts->isEmpty()) {
            return [
                'recommended_level' => $baseLevel,
                'current_level' => $baseLevel,
                'recent_accuracy_percent' => 0,
                'attempts_analyzed' => 0,
                'rationale' => 'Starting with your profile level until you complete a few drills.',
                'level_breakdown' => [],
            ];
        }

        $analyzed = $attempts->count();
        $correct = $attempts->where('is_correct', true)->count();
        $accuracy = (int) round(($correct / $analyzed) * 100);

        $latestAttemptLevel = $attempts->first()?->question?->language_level;
        $currentLevel = in_array($latestAttemptLevel, self::LEVELS, true) ? $latestAttemptLevel : $baseLevel;
        $idx = array_search($currentLevel, self::LEVELS, true);
        if ($idx === false) {
            $idx = 2;
        }

        $recommended = $currentLevel;
        $rationale = 'Steady accuracy! Keep reinforcing this level before advancing.';

        if ($analyzed >= 3 && $accuracy >= 85 && $idx < count(self::LEVELS) - 1) {
            $recommended = self::LEVELS[$idx + 1];
            $rationale = "High accuracy ({$accuracy}%) across your last {$analyzed} questions — ready to step up to ".str_replace('_', ' ', $recommended).'!';
        } elseif ($analyzed >= 3 && $accuracy < 50 && $idx > 0) {
            $recommended = self::LEVELS[$idx - 1];
            $rationale = "Accuracy dipped to {$accuracy}% — try consolidating confidence at ".str_replace('_', ' ', $recommended).' level.';
        }

        $breakdown = [];
        foreach (self::LEVELS as $lvl) {
            $subset = $attempts->filter(fn ($a) => $a->question?->language_level === $lvl);
            if ($subset->isNotEmpty()) {
                $c = $subset->where('is_correct', true)->count();
                $t = $subset->count();
                $breakdown[$lvl] = [
                    'attempts' => $t,
                    'correct' => $c,
                    'accuracy_percent' => (int) round(($c / $t) * 100),
                ];
            }
        }

        return [
            'recommended_level' => $recommended,
            'current_level' => $currentLevel,
            'recent_accuracy_percent' => $accuracy,
            'attempts_analyzed' => $analyzed,
            'rationale' => $rationale,
            'level_breakdown' => $breakdown,
        ];
    }
}
