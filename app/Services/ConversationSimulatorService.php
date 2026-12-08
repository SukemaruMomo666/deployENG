<?php

namespace App\Services;

use App\Models\ConversationScenario;
use App\Models\ConversationSession;
use App\Models\User;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PromptRegistry;
use Illuminate\Support\Facades\DB;

class ConversationSimulatorService
{
    public function __construct(
        private GeminiClient $gemini,
        private PromptRegistry $prompts,
        private XpLedgerService $xpLedger,
    ) {}

    public function startSession(
        User $user,
        ConversationScenario $scenario,
        string $difficulty = 'intermediate',
        string $variety = 'us',
        string $style = 'casual'
    ): ConversationSession {
        $openingKey = sprintf('opening_line_%s_%s', $variety === 'uk' ? 'uk' : 'us', $style === 'formal' ? 'formal' : 'casual');
        $opening = $scenario->{$openingKey} ?: $scenario->opening_line_us_casual;

        $messages = [[
            'speaker' => 'partner',
            'name' => $scenario->partner_name,
            'text' => $opening,
            'indonesian_gloss' => "Pembuka situasi ({$scenario->title_id}) dalam gaya ".strtoupper($variety).' '.($style === 'formal' ? 'Formal' : 'Kasual').'.',
            'timestamp' => now()->toIso8601String(),
        ]];

        return ConversationSession::create([
            'user_id' => $user->id,
            'conversation_scenario_id' => $scenario->id,
            'difficulty' => $difficulty,
            'variety' => $variety,
            'style' => $style,
            'status' => 'active',
            'turn_count' => 0,
            'messages_json' => $messages,
        ]);
    }

    public function sendMessage(ConversationSession $session, string $userMessage): array
    {
        $session->loadMissing('scenario');
        $scenario = $session->scenario;
        $trimmed = trim($userMessage);

        $messages = $session->messages_json ?? [];
        $messages[] = [
            'speaker' => 'learner',
            'name' => 'Kamu',
            'text' => $trimmed,
            'timestamp' => now()->toIso8601String(),
        ];

        $replyData = $this->generateReply($session, $scenario, $messages, $trimmed);

        $messages[] = [
            'speaker' => 'partner',
            'name' => $scenario->partner_name,
            'text' => $replyData['partner_reply'],
            'indonesian_gloss' => $replyData['indonesian_explanation'],
            'grammar_correction' => $replyData['grammar_correction'],
            'vocabulary_tip' => $replyData['vocabulary_improvement'],
            'natural_expression' => $replyData['more_natural_expression'],
            'timestamp' => now()->toIso8601String(),
        ];

        $nextTurns = (int) $session->turn_count + 1;
        $session->update([
            'turn_count' => $nextTurns,
            'messages_json' => $messages,
        ]);

        return [
            'session' => $session->fresh('scenario'),
            'turn_feedback' => $replyData,
        ];
    }

    public function completeSession(ConversationSession $session): array
    {
        $session->loadMissing('scenario');

        return DB::transaction(function () use ($session) {
            /** @var ConversationSession $locked */
            $locked = ConversationSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'completed' && $locked->evaluation_json !== null) {
                return [
                    'session' => $locked->load('scenario'),
                    'xp_awarded' => 0,
                ];
            }

            $messages = $locked->messages_json ?? [];
            $learnerMessages = collect($messages)->where('speaker', 'learner')->values();
            $corrections = collect($messages)->pluck('grammar_correction')->filter()->values()->all();
            $vocabTips = collect($messages)->pluck('vocabulary_tip')->filter()->values()->all();
            $naturalExprs = collect($messages)->pluck('natural_expression')->filter()->values()->all();

            $eval = [
                'grammar_corrections' => $corrections !== [] ? $corrections : ['Struktur kalimat dasar sudah jelas; terus latih konsistensi tenses.'],
                'vocabulary_improvements' => $vocabTips !== [] ? $vocabTips : ['Tambahkan variasi kata penghubung seperti "actually", "besides", atau "on top of that".'],
                'more_natural_expressions' => $naturalExprs !== [] ? $naturalExprs : ($locked->scenario?->useful_phrases_json ?? []),
                'indonesian_summary' => sprintf(
                    'Bagus! Kamu menyelesaikan %d giliran percakapan pada skenario "%s" (%s • %s • %s). Terus perhatikan konteks formal vs santai agar makin alami.',
                    max(1, $learnerMessages->count()),
                    $locked->scenario?->title_id ?? 'Simulasi Percakapan',
                    ucfirst($locked->difficulty),
                    strtoupper($locked->variety),
                    ucfirst($locked->style)
                ),
                'suggested_practice_id' => 'Ulangi skenario yang sama dengan mengganti gaya (mis. Formal <-> Kasual) atau aksen (US <-> UK) untuk membandingkan perbedaan pilihan kata.',
            ];

            $locked->update([
                'status' => 'completed',
                'evaluation_json' => $eval,
                'completed_at' => now(),
            ]);

            $xpDelta = min(60, max(20, $learnerMessages->count() * 15));
            $user = User::findOrFail($locked->user_id);
            $ledger = $this->xpLedger->grant(
                user: $user,
                idempotencyKey: "conv_sim:user:{$user->id}:session:{$locked->id}",
                xpDelta: $xpDelta,
                sourceType: 'conversation_simulator',
                sourceId: $locked->id,
                description: "Completed conversation: {$locked->scenario?->title_en}",
                gemsDelta: 5,
                metadata: ['scenario_slug' => $locked->scenario?->slug]
            );

            return [
                'session' => $locked->fresh('scenario'),
                'xp_awarded' => $ledger['xp_awarded'],
            ];
        });
    }

    private function generateReply(
        ConversationSession $session,
        ConversationScenario $scenario,
        array $messages,
        string $latestUserMsg
    ): array {
        $historyText = collect(array_slice($messages, -6))
            ->map(fn ($m) => "{$m['name']}: {$m['text']}")
            ->implode("\n");

        $built = $this->prompts->buildPrompt('conversation.simulator', [
            'prefix' => $this->gemini->currentPrefix(),
            'scenario_title' => $scenario->title_en,
            'partner_name' => $scenario->partner_name,
            'difficulty' => $session->difficulty,
            'variety' => strtoupper($session->variety),
            'style' => $session->style,
            'objectives' => implode('; ', $scenario->objectives_id_json ?? []),
            'history' => $historyText,
        ]);

        $aiRes = $this->gemini->requestJson(
            feature: 'conversation_simulator',
            prompt: $built['prompt'],
            requestPayload: [
                'scenario' => $scenario->slug,
                'difficulty' => $session->difficulty,
                'variety' => $session->variety,
                'style' => $session->style,
            ],
            temperature: 0.45,
            userId: $session->user_id
        );

        if ($aiRes['ok'] && is_array($aiRes['data'])) {
            $d = $aiRes['data'];
            if (! empty($d['partner_reply']) && ! empty($d['indonesian_explanation'])) {
                return [
                    'source' => 'gemini',
                    'partner_reply' => (string) $d['partner_reply'],
                    'grammar_correction' => (string) ($d['grammar_correction'] ?? 'Tata bahasa sudah cukup rapi.'),
                    'vocabulary_improvement' => (string) ($d['vocabulary_improvement'] ?? 'Pilihan kata sudah sesuai konteks.'),
                    'more_natural_expression' => (string) ($d['more_natural_expression'] ?? ($scenario->useful_phrases_json[0] ?? 'That sounds great!')),
                    'indonesian_explanation' => (string) $d['indonesian_explanation'],
                ];
            }
        }

        // Deterministic helpful bilingual fallback
        $lower = strtolower($latestUserMsg);
        $correction = 'Kalimatmu sudah mudah dipahami.';
        if (str_contains($lower, 'thank you before')) {
            $correction = 'Hindari "thank you before" -> gunakan "Thank you in advance" atau "Thanks ahead of time".';
        } elseif (str_contains($lower, 'i am boring')) {
            $correction = 'Untuk menyatakan merasa bosan, gunakan "I’m bored" (bukan "I’m boring").';
        } elseif (preg_match('/\b(yesterday|last)\b.*\bgo\b/i', $lower)) {
            $correction = 'Karena sudah lewat (yesterday/last), ganti kata kerja "go" menjadi "went".';
        } elseif (! str_ends_with($latestUserMsg, '.') && ! str_ends_with($latestUserMsg, '?') && ! str_ends_with($latestUserMsg, '!')) {
            $correction = 'Tambahkan tanda baca akhir (. atau ?) agar kalimat lebih rapi saat tertulis.';
        }

        $isUk = $session->variety === 'uk';
        $isFormal = $session->style === 'formal';
        $useful = $scenario->useful_phrases_json[min((int) $session->turn_count, max(0, count($scenario->useful_phrases_json ?? []) - 1))] ?? 'Could you tell me a bit more about that?';

        $reply = match (true) {
            $isFormal && $isUk => "Thank you for clarifying that. Certainly, we can arrange the details straight away — how would you like to proceed?",
            $isFormal => "Thank you for sharing that clearly. We would be glad to help you take the next step — what else would you need?",
            $isUk => "Lovely, that makes complete sense! Shall we sort out the next detail together?",
            default => "Got it, thanks for sharing! That sounds really clear — what would you like to do next?",
        };

        return [
            'source' => 'fallback',
            'partner_reply' => $reply,
            'grammar_correction' => $correction,
            'vocabulary_improvement' => $isUk
                ? 'Dalam gaya British, pertimbangkan kata seperti "lovely", "straight away", atau "brilliant" untuk kesan hangat.'
                : 'Dalam gaya American, frasa seperti "sounds good", "right away", dan "I appreciate it" terdengar sangat alami.',
            'more_natural_expression' => $useful,
            'indonesian_explanation' => "Balasan partner ({$scenario->partner_name}) menyesuaikan gaya ".strtoupper($session->variety).' '.($isFormal ? 'formal' : 'kasual').'. Teruskan percakapan menggunakan salah satu ungkapan alami yang disarankan.',
        ];
    }
}
