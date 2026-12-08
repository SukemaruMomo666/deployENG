<?php

namespace App\Services\Ai;

class PromptRegistry
{
    public const VERSION = 'v1.0';

    public const TEMPLATES = [
        'question_generation.grammar' => [
            'version' => 'v1.0',
            'feature' => 'question_generation',
            'description' => 'Generates structured English grammar multiple-choice questions.',
            'schema' => '{"questions":[{"prompt":"string","context_sentence":"string|null","options":["string","string","string","string"],"correct_index":"0..3","explanation":"string","learning_objective":"string"}]}',
            'template' => "{prefix} Task: Generate {count} grammar multiple-choice questions for level '{level}' (difficulty '{difficulty}'). Learning objectives: {objectives}. Rules: keep language safe, clear, encouraging, educational, and non-repetitive. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'question_generation.vocabulary' => [
            'version' => 'v1.0',
            'feature' => 'question_generation',
            'description' => 'Generates contextual English vocabulary, collocation, and synonym questions.',
            'schema' => '{"questions":[{"prompt":"string","context_sentence":"string|null","options":["string","string","string","string"],"correct_index":"0..3","explanation":"string","learning_objective":"string"}]}',
            'template' => "{prefix} Task: Generate {count} vocabulary multiple-choice questions for level '{level}' (difficulty '{difficulty}'). Learning objectives: {objectives}. Rules: test natural collocations and nuance with 4 distinct options. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'question_generation.conversation' => [
            'version' => 'v1.0',
            'feature' => 'question_generation',
            'description' => 'Generates natural dialogue-response questions for conversational English.',
            'schema' => '{"questions":[{"prompt":"string","context_sentence":"string|null","options":["string","string","string","string"],"correct_index":"0..3","explanation":"string","learning_objective":"string"}]}',
            'template' => "{prefix} Task: Generate {count} practical conversation questions for level '{level}' (difficulty '{difficulty}'). Learning objectives: {objectives}. Each prompt should present a realistic conversational turn and ask for the most polite/natural reply. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'question_generation.listening' => [
            'version' => 'v1.0',
            'feature' => 'question_generation',
            'description' => 'Generates spoken-style listening comprehension scripts with multiple-choice questions.',
            'schema' => '{"questions":[{"prompt":"string","context_sentence":"string|null","audio_transcript":"string","options":["string","string","string","string"],"correct_index":"0..3","explanation":"string","learning_objective":"string"}]}',
            'template' => "{prefix} Task: Generate {count} listening comprehension questions for level '{level}' (difficulty '{difficulty}'). Learning objectives: {objectives}. Include concise spoken transcript in 'audio_transcript' and comprehension question in 'prompt'. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'question_generation.scenario' => [
            'version' => 'v1.0',
            'feature' => 'question_generation',
            'description' => 'Generates real-world situational decision questions (airport, cafe, hotel, shopping, work).',
            'schema' => '{"questions":[{"prompt":"string","context_sentence":"string|null","options":["string","string","string","string"],"correct_index":"0..3","explanation":"string","learning_objective":"string"}]}',
            'template' => "{prefix} Task: Generate {count} scenario-based real-world English questions for level '{level}' (difficulty '{difficulty}'). Learning objectives: {objectives}. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'feedback.analysis' => [
            'version' => 'v1.0',
            'feature' => 'feedback',
            'description' => 'Provides structured grammar and vocabulary feedback, corrections, natural alternatives, and a learning tip.',
            'schema' => '{"is_natural":"boolean","corrected_sentence":"string","grammar_explanation":"string","vocabulary_explanation":"string","natural_alternatives":["string"],"learning_tip":"string"}',
            'template' => "{prefix} Analyze this learner sentence at '{level}' level: \"{sentence}\". Target vocabulary word/focus: \"{target_word}\". Provide constructive, concise explanations without judging the learner. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'roleplay.turn' => [
            'version' => 'v1.0',
            'feature' => 'roleplay',
            'description' => 'Generates an in-character NPC reply, constructive mistake coaching, objective tracking, and 5-metric rubric feedback for real-world roleplay.',
            'schema' => '{"boss_reply":"string","coach_tip":"string","mistake_explanation":"string","suggested_improvement":"string","boss_mood":"happy|encouraging|thinking|impressed|curious","completed_objective_indices":[0],"grammar":"50..100","vocabulary":"50..100","relevance":"50..100","clarity":"50..100","task_completion":"50..100"}',
            'template' => "{prefix} You are roleplaying as {boss_name} ({boss_role}) in scenario '{scenario_title}' ({setting_label}). Personality: {personality}. Conversation style: {conversation_style}. Objectives: {objectives}. Conversation history:\n{history}\nRespond warmly in character in 1-2 sentences, explain any grammar/phrasing mistake constructively without judging or claiming language certification, list 0-based objective indices satisfied so far, and score grammar/vocabulary/relevance/clarity/task_completion. Return ONLY valid JSON matching schema: {schema}.",
        ],
        'conversation.simulator' => [
            'version' => 'v1.0',
            'feature' => 'conversation_simulator',
            'description' => 'Generates bilingual-supported real-life conversation partner replies and Indonesian coaching feedback.',
            'schema' => '{"partner_reply":"string","grammar_correction":"string","vocabulary_improvement":"string","more_natural_expression":"string","indonesian_explanation":"string"}',
            'template' => "{prefix} Roleplay as {partner_name} in '{scenario_title}' (difficulty: {difficulty}, variety: {variety}, style: {style}). Objectives: {objectives}. Conversation:\n{history}\nReply naturally in 1-2 sentences matching the selected variety ({variety}) and style ({style}), then provide concise grammar_correction, vocabulary_improvement, more_natural_expression, and indonesian_explanation (in Bahasa Indonesia). Return ONLY valid JSON matching schema: {schema}.",
        ],
        'tutor.coach' => [
            'version' => 'v1.0',
            'feature' => 'owl_tutor_id',
            'description' => 'Bilingual Owl English Coach answering Indonesian learners clearly using verified reference rules.',
            'schema' => '{"answer_id":"string","corrected_sentence":"string|null","natural_expressions":["string"],"us_vs_uk_note":"string|null","recommended_practice":"string","uncertainty_note":"string|null"}',
            'template' => "{prefix} Help an Indonesian English learner (CEFR {cefr}, variety preference {variety}, mode {mode}) with question: \"{question}\". Verified DB references: {references}. Explain clearly in Bahasa Indonesia, keep English examples natural, never invent unverified rules (use uncertainty_note if uncertain). Return ONLY valid JSON matching schema: {schema}.",
        ],
    ];

    public function version(): string
    {
        return (string) config('ai.gemini.prompt_version', self::VERSION);
    }

    public function buildPrompt(string $templateKey, array $variables = []): array
    {
        $def = self::TEMPLATES[$templateKey] ?? self::TEMPLATES['question_generation.grammar'];
        $prompt = $def['template'];

        $replacements = array_merge([
            'prefix' => 'You are Arlo, an encouraging and accurate English learning coach.',
            'schema' => $def['schema'],
            'count' => 3,
            'level' => 'intermediate',
            'difficulty' => 'medium',
            'objectives' => 'Practice clear, natural everyday English.',
            'sentence' => '',
            'target_word' => 'none',
            'boss_name' => 'Coach',
            'boss_role' => 'Conversation Partner',
            'personality' => 'Friendly, patient, and encouraging.',
            'conversation_style' => 'Warm everyday conversation.',
            'scenario_title' => 'Everyday Chat',
            'setting_label' => 'Cafe',
            'objectives' => 'Respond politely in complete sentences.',
            'history' => '',
        ], $variables);

        foreach ($replacements as $key => $val) {
            $stringVal = is_array($val) ? implode('; ', $val) : (string) $val;
            $prompt = str_replace('{'.$key.'}', $stringVal, $prompt);
        }

        return [
            'template_key' => $templateKey,
            'version' => $def['version'],
            'feature' => $def['feature'],
            'schema' => $def['schema'],
            'prompt' => $prompt,
        ];
    }

    public function catalog(): array
    {
        return collect(self::TEMPLATES)->map(fn (array $t, string $key) => [
            'key' => $key,
            'version' => $t['version'],
            'feature' => $t['feature'],
            'description' => $t['description'],
            'schema' => $t['schema'],
        ])->values()->all();
    }
}
