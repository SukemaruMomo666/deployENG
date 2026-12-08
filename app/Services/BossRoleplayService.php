<?php

namespace App\Services;

use App\Models\AiGenerationLog;
use App\Models\AiSetting;
use App\Models\BossMessage;
use App\Models\BossScenario;
use App\Models\BossSession;
use App\Models\User;
use App\Models\UserStatistic;
use App\Services\Ai\AiOutputValidator;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PromptRegistry;
use Illuminate\Support\Facades\DB;

class BossRoleplayService
{
    public const DISCLAIMER = 'This AI evaluation provides supportive practice feedback for learning purposes only and is not an official language proficiency certification.';

    private const RUBRIC_KEYS = [
        'grammar',
        'vocabulary',
        'relevance',
        'clarity',
        'task_completion',
    ];

    public function __construct(
        private GeminiService $gemini,
        private GameRuleService $rules,
        private ProgressionService $progression,
        private ?PromptRegistry $prompts = null,
        private ?GeminiClient $aiClient = null,
        private ?AiOutputValidator $aiValidator = null,
    ) {}

    public function startSession(User $user, BossScenario $scenario): BossSession
    {
        $timeLimit = (int) ($scenario->time_limit_seconds ?: 240);
        $maxTurns = (int) ($scenario->max_turns ?: 3);
        $startedAt = now();

        $objectivesProgress = collect($scenario->objectives_json ?? [])
            ->values()
            ->map(fn (string $text, int $idx) => [
                'index' => $idx,
                'text' => $text,
                'completed' => false,
                'completed_turn' => null,
            ])
            ->all();

        $session = BossSession::create([
            'user_id' => $user->id,
            'boss_scenario_id' => $scenario->id,
            'transcript_json' => [
                [
                    'speaker' => 'boss',
                    'name' => $scenario->boss_name,
                    'text' => $scenario->opening_line,
                    'boss_mood' => 'happy',
                    'timestamp' => $startedAt->toIso8601String(),
                ],
            ],
            'rubric_scores_json' => [
                'grammar' => 0,
                'vocabulary' => 0,
                'relevance' => 0,
                'clarity' => 0,
                'task_completion' => 0,
            ],
            'objectives_progress_json' => $objectivesProgress,
            'turn_count' => 0,
            'max_turns' => $maxTurns,
            'total_score' => 0,
            'xp_earned' => 0,
            'time_limit_seconds' => $timeLimit,
            'started_at' => $startedAt,
            'expires_at' => $startedAt->copy()->addSeconds($timeLimit),
            'timed_out' => false,
            'status' => 'active',
        ]);

        BossMessage::create([
            'boss_session_id' => $session->id,
            'sender' => 'boss',
            'content' => $scenario->opening_line,
            'turn_number' => 0,
            'score_delta' => 0,
        ]);

        return $session;
    }

    public function processTurn(BossSession $session, string $userMessage): array
    {
        $cleanMessage = trim($userMessage);

        return DB::transaction(function () use ($session, $cleanMessage) {
            /** @var BossSession $locked */
            $locked = BossSession::with(['scenario', 'user'])
                ->where('id', $session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'active') {
                abort(422, 'This Boss Fight session is already completed.');
            }

            // If timer expired before this turn arrived, finalize gracefully as timed_out
            if ($locked->expires_at && now()->greaterThan($locked->expires_at)) {
                $final = $this->finalizeLockedSession($locked, true);

                return [
                    'source' => 'timeout',
                    'coach_tip' => 'Scenario timer ended! Review your transcript and rubric summary below.',
                    'mistake_explanation' => 'The scenario clock ran out before this final turn could be submitted.',
                    'suggested_improvement' => 'Next round, send shorter polite sentences to stay within the timer.',
                    'boss_mood' => 'encouraging',
                    'session' => $final->fresh(['scenario', 'messages']),
                    'progression' => null,
                ];
            }

            $scenario = $locked->scenario;
            $transcript = $locked->transcript_json ?? [];
            $turnIndex = (int) $locked->turn_count;
            $nextTurn = $turnIndex + 1;

            $transcript[] = [
                'speaker' => 'player',
                'name' => $locked->user->name,
                'text' => $cleanMessage,
                'timestamp' => now()->toIso8601String(),
            ];

            $replyData = $this->generateBossReply($scenario, $transcript, $turnIndex, $cleanMessage, $locked->user_id);

            $transcript[] = [
                'speaker' => 'boss',
                'name' => $scenario->boss_name,
                'text' => $replyData['boss_reply'],
                'coach_tip' => $replyData['coach_tip'],
                'mistake_explanation' => $replyData['mistake_explanation'],
                'suggested_improvement' => $replyData['suggested_improvement'],
                'boss_mood' => $replyData['boss_mood'],
                'source' => $replyData['source'],
                'timestamp' => now()->toIso8601String(),
            ];

            $scores = $this->blendRubricScores($locked->rubric_scores_json ?? [], $replyData['turn_scores']);
            $avgScore = (int) round(array_sum($scores) / count(self::RUBRIC_KEYS));

            $objectivesProgress = $this->updateObjectivesProgress(
                $locked->objectives_progress_json ?? $this->buildInitialObjectives($scenario),
                $scenario,
                $cleanMessage,
                $nextTurn,
                $replyData['completed_objective_indices'] ?? []
            );

            BossMessage::create([
                'boss_session_id' => $locked->id,
                'sender' => 'player',
                'content' => $cleanMessage,
                'turn_number' => $nextTurn,
                'score_delta' => $avgScore,
            ]);

            BossMessage::create([
                'boss_session_id' => $locked->id,
                'sender' => 'boss',
                'content' => $replyData['boss_reply'],
                'turn_number' => $nextTurn,
                'score_delta' => 0,
                'feedback_json' => [
                    'coach_tip' => $replyData['coach_tip'],
                    'mistake_explanation' => $replyData['mistake_explanation'],
                    'suggested_improvement' => $replyData['suggested_improvement'],
                    'boss_mood' => $replyData['boss_mood'],
                    'source' => $replyData['source'],
                    'turn_scores' => $replyData['turn_scores'],
                ],
            ]);

            $locked->transcript_json = $transcript;
            $locked->rubric_scores_json = $scores;
            $locked->objectives_progress_json = $objectivesProgress;
            $locked->turn_count = $nextTurn;
            $locked->total_score = $avgScore;

            $progressionResult = null;
            if ($nextTurn >= (int) $locked->max_turns) {
                $progressionResult = $this->finalizeLockedSessionWithProgression($locked, false);
            } else {
                $locked->save();
            }

            return [
                'source' => $replyData['source'],
                'coach_tip' => $replyData['coach_tip'],
                'mistake_explanation' => $replyData['mistake_explanation'],
                'suggested_improvement' => $replyData['suggested_improvement'],
                'boss_mood' => $replyData['boss_mood'],
                'session' => $locked->fresh(['scenario', 'messages']),
                'progression' => $progressionResult,
            ];
        });
    }

    public function completeSession(BossSession $session, bool $timedOut = false): array
    {
        return DB::transaction(function () use ($session, $timedOut) {
            /** @var BossSession $locked */
            $locked = BossSession::with(['scenario', 'user'])
                ->where('id', $session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'completed') {
                return [
                    'session' => $locked->load(['scenario', 'messages']),
                    'progression' => null,
                ];
            }

            if ((int) $locked->turn_count < 1 && ! $timedOut) {
                abort(422, 'Send at least one reply before completing the boss scenario.');
            }

            $progression = $this->finalizeLockedSessionWithProgression($locked, $timedOut);

            return [
                'session' => $locked->fresh(['scenario', 'messages']),
                'progression' => $progression,
            ];
        });
    }

    private function finalizeLockedSession(BossSession $locked, bool $timedOut): BossSession
    {
        $this->finalizeLockedSessionWithProgression($locked, $timedOut);

        return $locked;
    }

    private function finalizeLockedSessionWithProgression(BossSession $locked, bool $timedOut): ?array
    {
        $scenario = $locked->scenario;
        $scores = $locked->rubric_scores_json ?? [
            'grammar' => 0,
            'vocabulary' => 0,
            'relevance' => 0,
            'clarity' => 0,
            'task_completion' => 0,
        ];
        $avgScore = (int) round(array_sum($scores) / max(1, count(self::RUBRIC_KEYS)));
        $objectivesProgress = $locked->objectives_progress_json ?? $this->buildInitialObjectives($scenario);
        $objectivesCompleted = collect($objectivesProgress)->where('completed', true)->count();
        $objectivesTotal = count($objectivesProgress);

        $constructiveNotes = [];
        foreach ($locked->transcript_json ?? [] as $entry) {
            if (($entry['speaker'] ?? '') === 'boss' && ! empty($entry['mistake_explanation'])) {
                $constructiveNotes[] = $entry['mistake_explanation'];
            }
        }
        $constructiveNotes = array_values(array_unique(array_slice($constructiveNotes, 0, 4)));

        $strengths = [];
        if (($scores['clarity'] ?? 0) >= 75) {
            $strengths[] = 'Clear, polite communication structure.';
        }
        if (($scores['relevance'] ?? 0) >= 75) {
            $strengths[] = 'Stayed focused on the real-world scenario goals.';
        }
        if (($scores['vocabulary'] ?? 0) >= 75) {
            $strengths[] = 'Used natural everyday expressions appropriately.';
        }
        if (count($strengths) === 0) {
            $strengths[] = 'Completed active conversational practice in a realistic scenario.';
        }

        $baseXp = $this->rules->getInt('xp_boss_base', 80);
        if ((int) $locked->turn_count === 0) {
            $xpEarned = 10;
            $gems = 5;
        } else {
            $xpEarned = (int) round($baseXp * max(0.6, $avgScore / 100)) + 20;
            if ($timedOut && (int) $locked->turn_count < (int) $locked->max_turns) {
                $xpEarned = max(25, (int) round($xpEarned * 0.65));
            }
            $gems = 25;
        }

        $badgeAwarded = (int) $locked->turn_count >= 1
            ? [
                'code' => $scenario->badge_code ?: ($scenario->slug . '_badge'),
                'title' => $scenario->badge_title ?: ($scenario->title . ' Badge'),
                'accent_hex' => $scenario->accent_hex ?: '#FFC800',
                'earned_at' => now()->toIso8601String(),
            ]
            : null;

        $locked->total_score = $avgScore;
        $locked->xp_earned = $xpEarned;
        $locked->timed_out = $timedOut;
        $locked->status = 'completed';
        $locked->completed_at = now();
        $locked->badge_awarded_json = $badgeAwarded;
        $locked->evaluation_summary_json = [
            'overall_score' => $avgScore,
            'rubric' => $scores,
            'strengths' => $strengths,
            'constructive_notes' => $constructiveNotes,
            'objectives_completed' => $objectivesCompleted,
            'objectives_total' => $objectivesTotal,
            'timed_out' => $timedOut,
            'disclaimer' => self::DISCLAIMER,
        ];
        $locked->save();

        $progressionResult = $this->progression->awardXp(
            $locked->user,
            $xpEarned,
            'boss_fight',
            "Completed {$scenario->title}",
            $gems,
            ['boss_session_id' => $locked->id, 'score' => $avgScore, 'source_id' => $locked->id],
            "boss_session:{$locked->id}:complete"
        );

        if ((int) $locked->turn_count >= 1) {
            $stat = UserStatistic::firstOrCreate(['user_id' => $locked->user_id]);
            $stat->increment('boss_wins');
            $this->progression->incrementQuestProgress($locked->user, 'boss_complete', 1);
            $unlocked = [];
            $this->progression->unlockAchievement($locked->user, 'boss_slayer', $unlocked);
            $this->progression->unlockCollectible($locked->user, 'boss_crown', $unlocked);
            $this->progression->evaluateMilestones($locked->user->fresh('tier'), $unlocked);
        }

        return $progressionResult;
    }

    private function generateBossReply(
        BossScenario $scenario,
        array $transcript,
        int $turnIndex,
        string $userMessage,
        ?int $userId = null
    ): array {
        $startedAt = microtime(true);
        $client = $this->aiClient ?? app(GeminiClient::class);
        $prompts = $this->prompts ?? app(PromptRegistry::class);
        $validator = $this->aiValidator ?? app(AiOutputValidator::class);

        $dailyLimit = (int) (AiSetting::first()?->daily_generation_limit ?? 50);
        $todayUsage = $userId
            ? AiGenerationLog::where('user_id', $userId)->whereDate('created_at', today())->count()
            : 0;

        if ($todayUsage >= $dailyLimit && $dailyLimit > 0) {
            return $this->buildFallbackReply($scenario, $turnIndex, $userMessage, 'fallback_limit');
        }

        if ($this->gemini->isConfigured()) {
            $historyText = collect($transcript)
                ->map(fn ($m) => "{$m['name']}: {$m['text']}")
                ->implode("\n");

            $built = $prompts->buildPrompt('roleplay.turn', [
                'prefix' => $client->currentPrefix(),
                'boss_name' => $scenario->boss_name,
                'boss_role' => $scenario->boss_role,
                'personality' => $scenario->personality ?? 'Warm, approachable, and encouraging.',
                'conversation_style' => $scenario->conversation_style ?? 'Natural everyday conversation.',
                'scenario_title' => $scenario->title,
                'setting_label' => $scenario->setting_label,
                'objectives' => $scenario->objectives_json ?? [],
                'history' => $historyText,
            ]);

            $res = $client->requestJson(
                feature: 'roleplay_turn',
                prompt: $built['prompt'],
                requestPayload: ['scenario' => $scenario->slug, 'turn' => $turnIndex + 1],
                temperature: 0.55,
                userId: $userId,
                useCache: false
            );

            if ($res['ok'] && is_array($res['data'])) {
                $validated = $validator->validateRoleplayTurn($res['data']);
                if ($validated !== null) {
                    $client->logEvent(
                        userId: $userId,
                        model: $res['model'],
                        feature: 'roleplay_turn',
                        promptHash: $res['prompt_hash'],
                        requestPayload: ['scenario' => $scenario->slug, 'turn' => $turnIndex + 1],
                        responseSummary: ['source' => 'gemini'],
                        status: 'success',
                        startedAt: $startedAt,
                        tokensUsed: (int) ($res['tokens_used'] ?? 0)
                    );

                    return array_merge($validated, ['source' => 'gemini']);
                }

                $client->logEvent(
                    userId: $userId,
                    model: $res['model'],
                    feature: 'roleplay_turn',
                    promptHash: $res['prompt_hash'],
                    requestPayload: ['scenario' => $scenario->slug, 'turn' => $turnIndex + 1],
                    responseSummary: ['reason' => 'rejected_roleplay_output'],
                    status: 'rejected_output',
                    startedAt: $startedAt,
                    tokensUsed: (int) ($res['tokens_used'] ?? 0),
                    errorMessage: 'Roleplay reply failed safety/schema validation.'
                );
            }
        }

        return $this->buildFallbackReply($scenario, $turnIndex, $userMessage, 'fallback');
    }

    private function buildFallbackReply(
        BossScenario $scenario,
        int $turnIndex,
        string $userMessage,
        string $source = 'fallback'
    ): array {
        $fallbacks = $scenario->fallback_turns_json ?? [];
        $reply = $fallbacks[$turnIndex] ?? ($fallbacks[count($fallbacks) - 1] ?? 'Thank you for that clear response!');
        $wordCount = str_word_count($userMessage);
        $hasPoliteMarker = (bool) preg_match('/\b(please|thank|could|would|may|excuse me|hello|hi|good)\b/i', $userMessage);
        $hasQuestion = str_contains($userMessage, '?')
            || (bool) preg_match('/\b(where|which|what|how|could|would|can|is there|do you)\b/i', $userMessage);

        $mistakeNotes = [];
        $suggested = trim($userMessage);

        if (preg_match('/\bi\b/', $userMessage) === 1) {
            $mistakeNotes[] = 'Remember to capitalize the pronoun "I".';
            $suggested = preg_replace('/\bi\b/', 'I', $suggested);
        }
        if (preg_match('/\b(he|she|it)\s+go\b/i', $userMessage) === 1) {
            $mistakeNotes[] = 'With "he/she/it" in the present simple, use "goes" instead of "go".';
            $suggested = preg_replace('/\b(he|she|it)\s+go\b/i', '$1 goes', $suggested);
        }
        if (preg_match('/\b(dont|cant|wont|im)\b/i', $userMessage) === 1) {
            $mistakeNotes[] = 'Include apostrophes in contractions such as "don\'t", "can\'t", or "I\'m".';
        }
        if ($wordCount < 4) {
            $mistakeNotes[] = 'Try expanding brief replies into full polite sentences for stronger fluency.';
        }

        // Check scenario relevance via keyword overlap
        $scenarioKeywords = collect($scenario->objectives_json ?? [])
            ->implode(' ') . ' ' . $scenario->description . ' ' . $scenario->title;
        $userWords = array_filter(
            preg_split('/[^a-z]+/i', strtolower($userMessage)),
            fn ($w) => strlen($w) >= 3
        );
        $matches = 0;
        foreach ($userWords as $w) {
            if (str_contains(strtolower($scenarioKeywords), $w)) {
                $matches++;
            }
        }
        $relevance = min(98, 72 + min(16, $matches * 5) + ($hasQuestion ? 6 : 0));
        $clarity = min(98, 70 + min(18, $wordCount * 2) + ($hasPoliteMarker ? 8 : 0));
        $grammar = count($mistakeNotes) === 0 ? min(96, $clarity) : max(64, $clarity - (count($mistakeNotes) * 7));
        $vocabulary = min(96, 68 + min(16, count(array_unique($userWords)) * 2) + ($hasPoliteMarker ? 6 : 0));
        $taskCompletion = min(98, 74 + min(14, $wordCount) + ($hasPoliteMarker || $hasQuestion ? 8 : 0));

        $mistakeExplanation = count($mistakeNotes) > 0
            ? implode(' ', $mistakeNotes)
            : 'Clean grammar and polite tone! Keep practicing natural follow-up questions.';

        if ($suggested === trim($userMessage) && ! $hasPoliteMarker) {
            $suggested = 'Excuse me, ' . lcfirst($suggested);
        }

        $bossMood = $clarity >= 86 ? 'impressed' : ($hasQuestion ? 'curious' : 'happy');

        return [
            'source' => $source,
            'boss_reply' => $reply,
            'coach_tip' => $hasPoliteMarker
                ? 'Warm, polite phrasing! That sounds natural in real-life conversation.'
                : 'Tip: Polite openers like "Could I..." or "Excuse me..." make everyday requests sound smoother.',
            'mistake_explanation' => $mistakeExplanation,
            'suggested_improvement' => $suggested,
            'boss_mood' => $bossMood,
            'completed_objective_indices' => [$turnIndex],
            'turn_scores' => [
                'grammar' => $grammar,
                'vocabulary' => $vocabulary,
                'relevance' => $relevance,
                'clarity' => $clarity,
                'task_completion' => $taskCompletion,
            ],
        ];
    }

    private function blendRubricScores(array $prev, array $curr): array
    {
        $out = [];
        foreach (self::RUBRIC_KEYS as $key) {
            $oldVal = (int) ($prev[$key] ?? 0);
            $newVal = (int) ($curr[$key] ?? 80);
            $out[$key] = $oldVal === 0 ? $newVal : (int) round(($oldVal + $newVal) / 2);
        }

        return $out;
    }

    private function buildInitialObjectives(BossScenario $scenario): array
    {
        return collect($scenario->objectives_json ?? [])
            ->values()
            ->map(fn (string $text, int $idx) => [
                'index' => $idx,
                'text' => $text,
                'completed' => false,
                'completed_turn' => null,
            ])
            ->all();
    }

    private function updateObjectivesProgress(
        array $progress,
        BossScenario $scenario,
        string $userMessage,
        int $turnNumber,
        array $aiIndices = []
    ): array {
        $lowerMsg = strtolower($userMessage);
        $objectives = $scenario->objectives_json ?? [];

        foreach ($progress as $i => $item) {
            if (! empty($item['completed'])) {
                continue;
            }

            $matchedByAi = in_array((int) ($item['index'] ?? $i), $aiIndices, true);
            $matchedByTurn = ($i === ($turnNumber - 1)) && str_word_count($userMessage) >= 3;

            $objText = strtolower((string) ($objectives[$i] ?? $item['text'] ?? ''));
            $objWords = array_filter(
                preg_split('/[^a-z]+/', $objText),
                fn ($w) => strlen($w) >= 4
            );
            $keywordHit = false;
            foreach ($objWords as $kw) {
                if (str_contains($lowerMsg, $kw)) {
                    $keywordHit = true;
                    break;
                }
            }

            if ($matchedByAi || $keywordHit || $matchedByTurn) {
                $progress[$i]['completed'] = true;
                $progress[$i]['completed_turn'] = $turnNumber;
            }
        }

        return array_values($progress);
    }
}
