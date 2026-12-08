<?php

namespace App\Services\Ai;

use App\Models\IndonesianChallenge;
use App\Models\RegisterExpression;
use App\Models\User;
use App\Models\VarietyComparison;

class AiTutorService
{
    public function __construct(
        private PromptRegistry $prompts,
        private GeminiClient $client,
        private AiFeedbackService $feedbackService,
    ) {}

    public function ask(User $user, string $question, string $mode = 'general'): array
    {
        $trimmed = trim($question);
        $cefr = $user->profile?->cefr_level ?? 'A2';
        $variety = $user->preference?->english_variety ?? 'both';

        // Gather verified internal reference snippets to prevent hallucinated linguistic rules
        $references = $this->findVerifiedReferences($trimmed);

        $built = $this->prompts->buildPrompt('tutor.coach', [
            'prefix' => $this->client->currentPrefix(),
            'question' => $trimmed,
            'mode' => $mode,
            'cefr' => $cefr,
            'variety' => $variety,
            'references' => json_encode($references, JSON_UNESCAPED_UNICODE) ?: '[]',
        ]);

        $geminiRes = $this->client->requestJson(
            feature: 'owl_tutor_id',
            prompt: $built['prompt'],
            requestPayload: ['question' => $trimmed, 'mode' => $mode, 'cefr' => $cefr],
            temperature: 0.3,
            userId: $user->id
        );

        if ($geminiRes['ok'] && is_array($geminiRes['data'])) {
            $d = $geminiRes['data'];
            if (! empty($d['answer_id'])) {
                return [
                    'source' => 'gemini',
                    'prompt_version' => $built['version'],
                    'mascot_mood' => 'happy',
                    'answer_id' => (string) $d['answer_id'],
                    'corrected_sentence' => $d['corrected_sentence'] ?? null,
                    'natural_expressions' => is_array($d['natural_expressions'] ?? null) ? $d['natural_expressions'] : [],
                    'us_vs_uk_note' => $d['us_vs_uk_note'] ?? null,
                    'recommended_practice' => (string) ($d['recommended_practice'] ?? 'Coba modul terkait di menu Kurikulum CEFR atau Tantangan Indonesia.'),
                    'uncertainty_note' => $d['uncertainty_note'] ?? null,
                    'verified_references' => $references,
                ];
            }
        }

        // Grounded deterministic bilingual tutor fallback (never fabricates uncertain rules)
        if ($mode === 'correct_sentence') {
            $fb = $this->feedbackService->analyze($trimmed, null, $user->profile?->english_level ?? 'intermediate', $user->id);

            return [
                'source' => 'fallback',
                'prompt_version' => $built['version'],
                'mascot_mood' => $fb['is_natural'] ? 'celebrating' : 'encouraging',
                'answer_id' => "Analisis kalimatmu (Level {$cefr}): ".$fb['grammar_explanation'].' '.$fb['vocabulary_explanation'],
                'corrected_sentence' => $fb['corrected_sentence'],
                'natural_expressions' => $fb['natural_alternatives'],
                'us_vs_uk_note' => 'Pastikan konsistensi ejaan: mis. "color/realize" untuk US atau "colour/realise" untuk UK.',
                'recommended_practice' => 'Latih pola serupa di halaman Tantangan Bahasa Indonesia -> English (/indonesian-tips).',
                'uncertainty_note' => null,
                'verified_references' => $references,
            ];
        }

        if ($references['variety'] !== []) {
            $first = $references['variety'][0];

            return [
                'source' => 'fallback',
                'prompt_version' => $built['version'],
                'mascot_mood' => 'happy',
                'answer_id' => "Berdasarkan referensi terverifikasi kami: \"{$first['us_expression']}\" (US) dan \"{$first['uk_expression']}\" (UK) bermakna \"{$first['indonesian_meaning']}\". {$first['usage_context_id']}",
                'corrected_sentence' => null,
                'natural_expressions' => [$first['example_us'], $first['example_uk']],
                'us_vs_uk_note' => $first['pronunciation_guidance_id'],
                'recommended_practice' => 'Buka halaman US vs UK (/us-uk) untuk membandingkan audio & konteks budaya lebih lengkap.',
                'uncertainty_note' => null,
                'verified_references' => $references,
            ];
        }

        if ($references['registers'] !== []) {
            $first = $references['registers'][0];
            $caution = $first['caution_note_id'] ? " Catatan konteks: {$first['caution_note_id']}" : '';

            return [
                'source' => 'fallback',
                'prompt_version' => $built['version'],
                'mascot_mood' => 'encouraging',
                'answer_id' => "Ungkapan \"{$first['expression']}\" ({$first['formality_level']}) berarti \"{$first['indonesian_meaning']}\". {$first['context_id']}{$caution}",
                'corrected_sentence' => null,
                'natural_expressions' => [$first['example_dialogue']],
                'us_vs_uk_note' => 'Varietas: '.strtoupper((string) $first['variety']),
                'recommended_practice' => 'Lihat semua variasi formal, santai, profesional, dan slang di /registers.',
                'uncertainty_note' => $first['register_category'] === 'internet_slang'
                    ? 'Penggunaan internet slang terus berubah dari waktu ke waktu; selalu cek konteks sebelum dipakai.'
                    : null,
                'verified_references' => $references,
            ];
        }

        if ($references['challenges'] !== []) {
            $first = $references['challenges'][0];

            return [
                'source' => 'fallback',
                'prompt_version' => $built['version'],
                'mascot_mood' => 'encouraging',
                'answer_id' => "{$first['title_id']}: {$first['indonesian_explanation']} (Mengapa sering terjadi: {$first['why_it_happens_id']})",
                'corrected_sentence' => $first['correct_expression'],
                'natural_expressions' => $first['natural_alternatives_json'] ?? [],
                'us_vs_uk_note' => null,
                'recommended_practice' => "Kerjakan soal latihan cepat topik \"{$first['title_id']}\" di /indonesian-tips.",
                'uncertainty_note' => null,
                'verified_references' => $references,
            ];
        }

        return [
            'source' => 'fallback',
            'prompt_version' => $built['version'],
            'mascot_mood' => 'thinking',
            'answer_id' => "Arlo siap membantu! Untuk pertanyaan spesifik di luar referensi cepat offline saat ini (\"{$trimmed}\"), aku tidak ingin mengarang aturan bahasa yang tidak pasti. Kamu dapat mengaktifkan GEMINI_API_KEY di server untuk penjelasan AI mendalam, atau jelajahi contoh terverifikasi pada menu US vs UK, Formal & Slang, dan Tantangan Indonesia.",
            'corrected_sentence' => null,
            'natural_expressions' => [
                'Could you help me? (Informal sopan)',
                'I would appreciate your assistance. (Formal)',
                'Can you give me a hand? (Kasual akrab)',
            ],
            'us_vs_uk_note' => 'Ingat bahwa American (US) dan British (UK) English sama-sama benar; pilih gaya sesuai audiens.',
            'recommended_practice' => 'Coba fitur Koreksi Kalimat di Coach Arlo atau buka Kurikulum CEFR sesuai levelmu ('.$cefr.').',
            'uncertainty_note' => 'Mode fallback offline hanya menjawab aturan bahasa yang sudah terverifikasi di basis data referensi tanpa menebak aturan yang meragukan.',
            'verified_references' => $references,
        ];
    }

    private function findVerifiedReferences(string $query): array
    {
        $words = array_values(array_filter(
            preg_split('/\s+/', strtolower(preg_replace('/[^\w\s]/u', ' ', $query) ?? '')) ?: [],
            fn ($w) => strlen($w) >= 3
        ));

        $varietyHits = VarietyComparison::query()
            ->when($words !== [], function ($q) use ($words) {
                $q->where(function ($sub) use ($words) {
                    foreach (array_slice($words, 0, 4) as $w) {
                        $sub->orWhere('us_expression', 'like', "%{$w}%")
                            ->orWhere('uk_expression', 'like', "%{$w}%")
                            ->orWhere('indonesian_meaning', 'like', "%{$w}%");
                    }
                });
            })
            ->limit(2)
            ->get()
            ->toArray();

        $registerHits = RegisterExpression::query()
            ->when($words !== [], function ($q) use ($words) {
                $q->where(function ($sub) use ($words) {
                    foreach (array_slice($words, 0, 4) as $w) {
                        $sub->orWhere('expression', 'like', "%{$w}%")
                            ->orWhere('register_category', 'like', "%{$w}%")
                            ->orWhere('indonesian_meaning', 'like', "%{$w}%");
                    }
                });
            })
            ->limit(2)
            ->get()
            ->toArray();

        $challengeHits = IndonesianChallenge::query()
            ->when($words !== [], function ($q) use ($words) {
                $q->where(function ($sub) use ($words) {
                    foreach (array_slice($words, 0, 4) as $w) {
                        $sub->orWhere('topic_slug', 'like', "%{$w}%")
                            ->orWhere('title_id', 'like', "%{$w}%")
                            ->orWhere('common_mistake', 'like', "%{$w}%");
                    }
                });
            })
            ->limit(2)
            ->get()
            ->toArray();

        return [
            'variety' => $words !== [] ? $varietyHits : [],
            'registers' => $words !== [] ? $registerHits : [],
            'challenges' => $words !== [] ? $challengeHits : [],
        ];
    }
}
