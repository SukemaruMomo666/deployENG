<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\AiGenerationLog;
use App\Models\ContentReport;
use App\Models\GameMatch;
use App\Models\LearningAttempt;
use App\Models\LearningCategory;
use App\Models\LearningLesson;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\Tier;
use App\Models\User;
use App\Models\XpTransaction;
use App\Services\Ai\GeminiClient;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsService
{
    public function __construct(private GeminiClient $gemini) {}

    public function overviewStats(): array
    {
        $now = now();
        $sixDaysAgoStart = $now->copy()->subDays(6)->startOfDay();
        $sevenDaysAgo = $now->copy()->subDays(7);
        $thirtyDaysAgo = $now->copy()->subDays(30);

        $dbHealthy = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbHealthy = false;
        }

        $sessionsByDay = LearningSession::where('created_at', '>=', $sixDaysAgoStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as cnt')
            ->groupByRaw('DATE(created_at)')
            ->pluck('cnt', 'day');

        $matchesByDay = GameMatch::where('created_at', '>=', $sixDaysAgoStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as cnt')
            ->groupByRaw('DATE(created_at)')
            ->pluck('cnt', 'day');

        $xpByDay = XpTransaction::where('created_at', '>=', $sixDaysAgoStart)
            ->selectRaw('DATE(created_at) as day, SUM(xp_delta) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');

        $usersByDay = User::where('created_at', '>=', $sixDaysAgoStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as cnt')
            ->groupByRaw('DATE(created_at)')
            ->pluck('cnt', 'day');

        $weeklyEngagement = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateKey = $day->toDateString();

            $weeklyEngagement[] = [
                'date' => $dateKey,
                'label' => $day->format('D'),
                'sessions' => (int) ($sessionsByDay[$dateKey] ?? 0),
                'matches' => (int) ($matchesByDay[$dateKey] ?? 0),
                'xp_earned' => (int) ($xpByDay[$dateKey] ?? 0),
                'new_users' => (int) ($usersByDay[$dateKey] ?? 0),
            ];
        }

        $byMode = Question::selectRaw('mode, COUNT(*) as count')
            ->groupBy('mode')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($r) => ['mode' => $r->mode, 'count' => (int) $r->count])
            ->values()
            ->all();

        $byDifficulty = Question::selectRaw('difficulty, COUNT(*) as count')
            ->groupBy('difficulty')
            ->get()
            ->map(fn ($r) => ['difficulty' => $r->difficulty, 'count' => (int) $r->count])
            ->values()
            ->all();

        $userAgg = User::selectRaw(
            'COUNT(*) as total,
            SUM(CASE WHEN last_activity_date >= ? THEN 1 ELSE 0 END) as active_7d,
            SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_7d,
            SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_30d',
            [$sevenDaysAgo->toDateString(), $sevenDaysAgo, $thirtyDaysAgo]
        )->first();

        $matchAgg = GameMatch::selectRaw(
            "COUNT(*) as total,
            SUM(CASE WHEN status IN ('waiting', 'matched', 'countdown', 'in_progress', 'active') THEN 1 ELSE 0 END) as active_cnt,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_cnt,
            SUM(CASE WHEN status = 'abandoned' THEN 1 ELSE 0 END) as abandoned_cnt"
        )->first();

        $questionAgg = Question::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved_cnt'
        )->first();

        $aiAgg = AiGenerationLog::selectRaw(
            "COUNT(*) as total,
            SUM(CASE WHEN status IN ('failed', 'rejected_output') THEN 1 ELSE 0 END) as failed_cnt,
            COALESCE(SUM(tokens_used), 0) as tokens_total"
        )->first();

        return [
            'stats' => [
                'users_count' => (int) ($userAgg->total ?? 0),
                'active_users_7d' => (int) ($userAgg->active_7d ?? 0),
                'new_registrations_7d' => (int) ($userAgg->new_7d ?? 0),
                'new_registrations_30d' => (int) ($userAgg->new_30d ?? 0),
                'lessons_completed' => LearningSession::where('status', 'completed')->count(),
                'matches_played' => (int) ($matchAgg->total ?? 0),
                'active_matches_count' => (int) ($matchAgg->active_cnt ?? 0),
                'completed_matches_count' => (int) ($matchAgg->completed_cnt ?? 0),
                'abandoned_matches_count' => (int) ($matchAgg->abandoned_cnt ?? 0),
                'total_matches_count' => (int) ($matchAgg->total ?? 0),
                'categories_count' => LearningCategory::count(),
                'lessons_count' => LearningLesson::count(),
                'questions_count' => (int) ($questionAgg->total ?? 0),
                'approved_questions_count' => (int) ($questionAgg->approved_cnt ?? 0),
                'open_reports_count' => ContentReport::where('status', 'open')->count(),
                'ai_logs_count' => (int) ($aiAgg->total ?? 0),
                'ai_failed_count' => (int) ($aiAgg->failed_cnt ?? 0),
                'ai_tokens_total' => (int) ($aiAgg->tokens_total ?? 0),
                'audit_logs_count' => AdminAuditLog::count(),
            ],
            'weekly_engagement' => $weeklyEngagement,
            'question_stats' => [
                'by_mode' => $byMode,
                'by_difficulty' => $byDifficulty,
            ],
            'system_health' => [
                'database_ok' => $dbHealthy,
                'database_connection' => config('database.default'),
                'cache_store' => config('cache.default'),
                'queue_connection' => config('queue.default'),
                'broadcast_connection' => config('broadcasting.default'),
                'gemini_configured' => $this->gemini->isConfigured(),
            ],
        ];
    }

    public function reports(): array
    {
        $now = now();
        $sevenDaysAgo = $now->copy()->subDays(7)->toDateString();
        $thirtyDaysAgo = $now->copy()->subDays(30)->toDateString();

        $totalUsers = User::count();
        $active7d = User::where('last_activity_date', '>=', $sevenDaysAgo)->count();
        $active30d = User::where('last_activity_date', '>=', $thirtyDaysAgo)->count();

        $totalSessions = LearningSession::count();
        $completedSessions = LearningSession::where('status', 'completed')->count();
        $totalAttempts = LearningAttempt::count();
        $correctAttempts = LearningAttempt::where('is_correct', true)->count();

        $sessionsByMode = LearningSession::selectRaw('mode, COUNT(*) as total, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed')
            ->groupBy('mode')
            ->get()
            ->map(fn ($r) => [
                'mode' => $r->mode,
                'total' => (int) $r->total,
                'completed' => (int) $r->completed,
            ])
            ->values()
            ->all();

        $xpBySource = XpTransaction::selectRaw('source_type, COUNT(*) as entries, SUM(xp_delta) as total_xp')
            ->groupBy('source_type')
            ->orderByDesc('total_xp')
            ->get()
            ->map(fn ($r) => [
                'source_type' => $r->source_type,
                'entries' => (int) $r->entries,
                'total_xp' => (int) $r->total_xp,
            ])
            ->values()
            ->all();

        $tierDistribution = Tier::withCount('users')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Tier $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'min_xp' => (int) $t->min_xp,
                'badge_color' => $t->badge_color,
                'users_count' => (int) $t->users_count,
            ])
            ->values()
            ->all();

        $aiByFeature = AiGenerationLog::selectRaw('feature, COUNT(*) as calls, SUM(tokens_used) as tokens, AVG(latency_ms) as avg_latency_ms')
            ->groupBy('feature')
            ->get()
            ->map(fn ($r) => [
                'feature' => $r->feature,
                'calls' => (int) $r->calls,
                'tokens' => (int) $r->tokens,
                'avg_latency_ms' => (int) round((float) $r->avg_latency_ms),
            ])
            ->values()
            ->all();

        $streak3Plus = User::where('daily_streak', '>=', 3)->count();
        $streak7Plus = User::where('daily_streak', '>=', 7)->count();

        return [
            'user_engagement' => [
                'total_users' => $totalUsers,
                'active_7d' => $active7d,
                'active_30d' => $active30d,
                'avg_daily_streak' => round((float) User::avg('daily_streak'), 1),
                'avg_xp' => (int) round((float) User::avg('xp')),
            ],
            'learning_completion' => [
                'total_sessions' => $totalSessions,
                'completed_sessions' => $completedSessions,
                'completion_rate' => $totalSessions > 0 ? round(($completedSessions / $totalSessions) * 100, 1) : 0.0,
                'accuracy_rate' => $totalAttempts > 0 ? round(($correctAttempts / $totalAttempts) * 100, 1) : 0.0,
                'by_mode' => $sessionsByMode,
            ],
            'match_activity' => [
                'total_matches' => GameMatch::count(),
                'active' => GameMatch::whereIn('status', ['waiting', 'matched', 'countdown', 'in_progress', 'active'])->count(),
                'completed' => GameMatch::where('status', 'completed')->count(),
                'abandoned' => GameMatch::where('status', 'abandoned')->count(),
                'human_matches' => GameMatch::where('is_ai_opponent', false)->count(),
                'ai_matches' => GameMatch::where('is_ai_opponent', true)->count(),
            ],
            'xp_distribution' => [
                'total_xp_minted' => (int) XpTransaction::sum('xp_delta'),
                'by_source_type' => $xpBySource,
            ],
            'tier_distribution' => $tierDistribution,
            'ai_usage' => [
                'total_calls' => AiGenerationLog::count(),
                'success' => AiGenerationLog::where('status', 'success')->count(),
                'failed' => AiGenerationLog::where('status', 'failed')->count(),
                'rejected_output' => AiGenerationLog::where('status', 'rejected_output')->count(),
                'tokens_used' => (int) AiGenerationLog::sum('tokens_used'),
                'avg_latency_ms' => (int) round((float) AiGenerationLog::avg('latency_ms')),
                'by_feature' => $aiByFeature,
            ],
            'retention_indicators' => [
                'multi_day_learners' => User::where('longest_streak', '>=', 2)->count(),
                'streak_3_plus' => $streak3Plus,
                'streak_7_plus' => $streak7Plus,
                'retention_rate_pct' => $totalUsers > 0 ? round(($active7d / $totalUsers) * 100, 1) : 0.0,
            ],
        ];
    }

    public function exportCsv(string $type): array
    {
        $rows = [];
        $filename = "english-arena-{$type}-".now()->format('Y-m-d').'.csv';

        if ($type === 'users') {
            $rows[] = ['ID', 'Name', 'Email', 'Role', 'Status', 'XP', 'Level', 'Tier', 'Daily Streak', 'Joined At'];
            foreach (User::with('tier')->orderBy('id')->get() as $u) {
                $rows[] = [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->role,
                    $u->is_banned ? 'banned' : 'active',
                    $u->xp,
                    $u->level,
                    $u->tier?->name ?? 'Novice',
                    $u->daily_streak,
                    $u->created_at?->toIso8601String(),
                ];
            }
        } elseif ($type === 'questions') {
            $rows[] = ['ID', 'Mode', 'Difficulty', 'Approved', 'Source', 'Prompt', 'Created At'];
            foreach (Question::with('learningCategory')->orderBy('id')->get() as $q) {
                $rows[] = [
                    $q->id,
                    $q->mode,
                    $q->difficulty,
                    $q->is_approved ? 'yes' : 'no',
                    $q->source,
                    $q->prompt,
                    $q->created_at?->toIso8601String(),
                ];
            }
        } elseif ($type === 'matches') {
            $rows[] = ['ID', 'Mode', 'Status', 'Opponent Type', 'Rounds', 'Winner User ID', 'Started At', 'Ended At'];
            foreach (GameMatch::orderBy('id')->get() as $m) {
                $rows[] = [
                    $m->id,
                    $m->mode,
                    $m->status,
                    $m->is_ai_opponent ? 'ai' : 'human',
                    $m->total_rounds,
                    $m->winner_user_id ?? '',
                    $m->started_at?->toIso8601String() ?? '',
                    $m->ended_at?->toIso8601String() ?? '',
                ];
            }
        } elseif ($type === 'ai_logs') {
            $rows[] = ['ID', 'Feature', 'Model', 'Status', 'Tokens Used', 'Latency MS', 'Error', 'Created At'];
            foreach (AiGenerationLog::orderBy('id')->get() as $l) {
                $rows[] = [
                    $l->id,
                    $l->feature,
                    $l->model,
                    $l->status,
                    $l->tokens_used,
                    $l->latency_ms,
                    $l->error_message ?? '',
                    $l->created_at?->toIso8601String(),
                ];
            }
        } else {
            // Default summary analytics export
            $report = $this->reports();
            $rows[] = ['Category', 'Metric', 'Value'];
            foreach ($report['user_engagement'] as $k => $v) {
                $rows[] = ['user_engagement', $k, $v];
            }
            foreach ($report['learning_completion'] as $k => $v) {
                if (! is_array($v)) {
                    $rows[] = ['learning_completion', $k, $v];
                }
            }
            foreach ($report['match_activity'] as $k => $v) {
                $rows[] = ['match_activity', $k, $v];
            }
            foreach ($report['retention_indicators'] as $k => $v) {
                $rows[] = ['retention_indicators', $k, $v];
            }
        }

        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($stream, array_map([$this, 'sanitizeCsvCell'], $row));
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return [
            'filename' => $filename,
            'csv' => $csv ?: '',
        ];
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        $trimmed = ltrim($cell, " \x0B\0");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$cell;
        }

        return $cell;
    }
}
