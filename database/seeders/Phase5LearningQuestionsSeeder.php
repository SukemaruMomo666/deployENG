<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;

class Phase5LearningQuestionsSeeder extends Seeder
{
    public function run(): void
    {
        $vocab = Category::where('slug', 'vocabulary')->firstOrFail()->id;
        $grammar = Category::where('slug', 'grammar')->firstOrFail()->id;
        $idioms = Category::where('slug', 'idioms')->firstOrFail()->id;
        $realWorld = Category::where('slug', 'real-world')->firstOrFail()->id;

        // 1. Backfill existing questions with Phase 5 metadata
        foreach (Question::all() as $q) {
            $level = $q->language_level ?: match ($q->difficulty) {
                'easy' => 'beginner',
                'hard' => 'upper_intermediate',
                default => 'intermediate',
            };

            $mediaUrl = $q->media_url;
            $mediaType = $q->media_type;
            if ($q->mode === 'listening' && ! $mediaUrl) {
                $mediaUrl = '/audio/listening/cafe-order.wav';
                $mediaType = 'audio/wav';
            }

            $q->update([
                'schema_version' => '1.0',
                'language_level' => $level,
                'learning_objective' => $q->learning_objective ?: 'Practice core '.str_replace('_', ' ', $q->mode).' skills.',
                'time_limit_seconds' => $q->time_limit_seconds ?: ($q->mode === 'timed' ? 15 : 30),
                'xp_reward' => $q->xp_reward ?: match ($level) {
                    'advanced', 'upper_intermediate' => 30,
                    'intermediate' => 25,
                    default => 20,
                },
                'media_url' => $mediaUrl,
                'media_type' => $mediaType,
            ]);
        }

        // 2. Seed all 8 Phase 5 question types across all 5 language levels
        $questions = [
            // --- TRUE OR FALSE ---
            [
                'category_id' => $grammar,
                'mode' => 'true_false',
                'difficulty' => 'easy',
                'language_level' => 'beginner',
                'prompt' => 'True or False: The sentence below uses "an" correctly.',
                'context_sentence' => 'Sofia always carries an umbrella in her backpack.',
                'options_json' => ['True', 'False'],
                'correct_answer_json' => ['value' => true],
                'explanation' => 'Use "an" before vowel sounds like "umbrella" (/ʌ/).',
                'learning_objective' => 'Choose indefinite articles ("a" vs "an") accurately.',
                'time_limit_seconds' => 20,
                'xp_reward' => 20,
            ],
            [
                'category_id' => $grammar,
                'mode' => 'true_false',
                'difficulty' => 'easy',
                'language_level' => 'elementary',
                'prompt' => 'True or False: "Information" can take a plural "-s" as "informations".',
                'context_sentence' => 'Could you share any useful informations before Friday?',
                'options_json' => ['True', 'False'],
                'correct_answer_json' => ['value' => false],
                'explanation' => '"Information" is an uncountable noun in English, so say "information" or "pieces of information".',
                'learning_objective' => 'Distinguish countable and uncountable English nouns.',
                'time_limit_seconds' => 20,
                'xp_reward' => 20,
            ],
            [
                'category_id' => $grammar,
                'mode' => 'true_false',
                'difficulty' => 'medium',
                'language_level' => 'intermediate',
                'prompt' => 'True or False: "Looking forward to" is followed by a gerund (-ing verb) or noun.',
                'context_sentence' => 'We are looking forward to meeting our exchange partners next week.',
                'options_json' => ['True', 'False'],
                'correct_answer_json' => ['value' => true],
                'explanation' => 'Here "to" is a preposition, so it must be followed by a noun or verb+ing ("meeting").',
                'learning_objective' => 'Use prepositional phrases with gerunds.',
                'time_limit_seconds' => 25,
                'xp_reward' => 25,
            ],

            // --- FILL IN THE BLANK ---
            [
                'category_id' => $vocab,
                'mode' => 'fill_blank',
                'difficulty' => 'easy',
                'language_level' => 'beginner',
                'prompt' => 'Type the missing verb to complete the daily habit:',
                'context_sentence' => 'Every morning, Arlo ____ a cup of green tea before reading.',
                'options_json' => null,
                'correct_answer_json' => ['accepted' => ['drinks', 'makes', 'brews', 'enjoys']],
                'explanation' => 'With the third-person singular subject "Arlo", the present simple verb takes "-s" ("drinks" or "makes").',
                'learning_objective' => 'Apply third-person singular "-s" in present simple habits.',
                'time_limit_seconds' => 30,
                'xp_reward' => 20,
            ],
            [
                'category_id' => $grammar,
                'mode' => 'fill_blank',
                'difficulty' => 'medium',
                'language_level' => 'elementary',
                'prompt' => 'Fill in the blank with the right comparative word ("than"):',
                'context_sentence' => 'Taking the express train is much faster ____ driving in traffic.',
                'options_json' => null,
                'correct_answer_json' => ['accepted' => ['than']],
                'explanation' => 'Comparative adjectives ("faster", "brighter") pair with "than", not "then".',
                'learning_objective' => 'Differentiate "than" from "then" in comparisons.',
                'time_limit_seconds' => 25,
                'xp_reward' => 20,
            ],
            [
                'category_id' => $grammar,
                'mode' => 'fill_blank',
                'difficulty' => 'hard',
                'language_level' => 'upper_intermediate',
                'prompt' => 'Complete the inversion structure cleanly:',
                'context_sentence' => 'Not only ____ she speak Spanish fluently, but she also writes poetry.',
                'options_json' => null,
                'correct_answer_json' => ['accepted' => ['does']],
                'explanation' => 'When a sentence begins with "Not only", invert the auxiliary verb before the subject ("does she speak").',
                'learning_objective' => 'Form negative inversion clauses accurately.',
                'time_limit_seconds' => 35,
                'xp_reward' => 30,
            ],

            // --- VOCABULARY MATCHING ---
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary_matching',
                'difficulty' => 'easy',
                'language_level' => 'beginner',
                'prompt' => 'Match each everyday English word to its clear definition:',
                'context_sentence' => 'Select a word on the left, then tap its matching meaning on the right.',
                'options_json' => [
                    'terms' => ['Concise', 'Dependable', 'Curious', 'Generous'],
                    'definitions' => ['Brief and clear', 'Trustworthy and steady', 'Eager to learn more', 'Willing to give freely'],
                ],
                'correct_answer_json' => [
                    'pairs' => [
                        'Concise' => 'Brief and clear',
                        'Dependable' => 'Trustworthy and steady',
                        'Curious' => 'Eager to learn more',
                        'Generous' => 'Willing to give freely',
                    ],
                ],
                'explanation' => 'Building clear mental links between adjectives and concise meanings boosts reading speed.',
                'learning_objective' => 'Connect high-frequency descriptive adjectives to meanings.',
                'time_limit_seconds' => 45,
                'xp_reward' => 30,
            ],
            [
                'category_id' => $idioms,
                'mode' => 'vocabulary_matching',
                'difficulty' => 'medium',
                'language_level' => 'intermediate',
                'prompt' => 'Match each natural phrasal verb to its everyday meaning:',
                'context_sentence' => 'Pair all four expressions accurately.',
                'options_json' => [
                    'terms' => ['Call off', 'Look after', 'Figure out', 'Put off'],
                    'definitions' => ['Cancel an event', 'Take care of someone', 'Solve or understand', 'Delay until later'],
                ],
                'correct_answer_json' => [
                    'pairs' => [
                        'Call off' => 'Cancel an event',
                        'Look after' => 'Take care of someone',
                        'Figure out' => 'Solve or understand',
                        'Put off' => 'Delay until later',
                    ],
                ],
                'explanation' => 'Common phrasal verbs like "call off" (cancel) and "put off" (postpone) appear constantly in conversation.',
                'learning_objective' => 'Distinguish common separable phrasal verbs in context.',
                'time_limit_seconds' => 45,
                'xp_reward' => 30,
            ],
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary_matching',
                'difficulty' => 'hard',
                'language_level' => 'advanced',
                'prompt' => 'Match each academic verb to its precise synonym:',
                'context_sentence' => 'Use formal academic precision.',
                'options_json' => [
                    'terms' => ['Mitigate', 'Corroborate', 'Synthesize', 'Scrutinize'],
                    'definitions' => ['Make less severe', 'Confirm with evidence', 'Combine into a whole', 'Inspect very closely'],
                ],
                'correct_answer_json' => [
                    'pairs' => [
                        'Mitigate' => 'Make less severe',
                        'Corroborate' => 'Confirm with evidence',
                        'Synthesize' => 'Combine into a whole',
                        'Scrutinize' => 'Inspect very closely',
                    ],
                ],
                'explanation' => 'Academic verbs add exact nuance when summarizing research or making persuasive arguments.',
                'learning_objective' => 'Master C1-level academic vocabulary.',
                'time_limit_seconds' => 50,
                'xp_reward' => 35,
            ],

            // --- LISTENING WITH ORIGINAL WAV AUDIO ASSETS ---
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'easy',
                'language_level' => 'elementary',
                'prompt' => 'Listen carefully to the cafe announcement. What pastry does the customer order?',
                'context_sentence' => 'Play the audio clip and listen for food details.',
                'audio_text' => 'Good morning! Could I have an iced oat latte and a blueberry muffin to go, please?',
                'media_url' => '/audio/listening/cafe-order.wav',
                'media_type' => 'audio/wav',
                'options_json' => ['A blueberry muffin', 'A chocolate croissant', 'A cinnamon roll', 'A banana bread'],
                'correct_answer_json' => ['index' => 0, 'value' => 'A blueberry muffin'],
                'explanation' => 'The speaker politely asks for "an iced oat latte and a blueberry muffin to go".',
                'learning_objective' => 'Catch specific order details in polite cafe conversations.',
                'time_limit_seconds' => 40,
                'xp_reward' => 25,
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'medium',
                'language_level' => 'intermediate',
                'prompt' => 'Listen to the airport gate announcement. Where is flight 402 boarding?',
                'context_sentence' => 'Listen for numbers and gate letters.',
                'audio_text' => 'Attention passengers on flight 402 to London: boarding now begins at gate B12.',
                'media_url' => '/audio/listening/airport-gate.wav',
                'media_type' => 'audio/wav',
                'options_json' => ['Gate B12', 'Gate A20', 'Gate C04', 'Gate B21'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Gate B12'],
                'explanation' => 'Flight 402 to London boards at Gate B12.',
                'learning_objective' => 'Identify alphanumeric gate details in spoken announcements.',
                'time_limit_seconds' => 40,
                'xp_reward' => 25,
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'medium',
                'language_level' => 'upper_intermediate',
                'prompt' => 'Listen to the team update. When is the rescheduled design review?',
                'context_sentence' => 'Catch both the new day and exact time.',
                'audio_text' => 'Hi Jordan, our design review moved from Tuesday afternoon to Wednesday at ten a.m.',
                'media_url' => '/audio/listening/meeting-reschedule.wav',
                'media_type' => 'audio/wav',
                'options_json' => ['Wednesday at 10:00 a.m.', 'Tuesday afternoon', 'Wednesday afternoon', 'Thursday at 10:00 a.m.'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Wednesday at 10:00 a.m.'],
                'explanation' => 'The meeting moved to Wednesday at 10:00 a.m.',
                'learning_objective' => 'Distinguish original vs rescheduled times in workplace speech.',
                'time_limit_seconds' => 40,
                'xp_reward' => 30,
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'hard',
                'language_level' => 'advanced',
                'prompt' => 'Listen to the weather outlook. When is light rain expected?',
                'context_sentence' => 'Note the contrast between Saturday and Sunday.',
                'audio_text' => 'Expect clear sunny skies on Saturday, followed by light afternoon rain on Sunday.',
                'media_url' => '/audio/listening/weather-weekend.wav',
                'media_type' => 'audio/wav',
                'options_json' => ['Sunday afternoon', 'Saturday morning', 'Saturday evening', 'Monday afternoon'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Sunday afternoon'],
                'explanation' => 'Saturday stays sunny, while light afternoon rain arrives on Sunday.',
                'learning_objective' => 'Follow multi-clause contrast cues in forecasts.',
                'time_limit_seconds' => 40,
                'xp_reward' => 30,
            ],

            // --- EXTRA UPPER-INTERMEDIATE & ADVANCED SPEAKING / GRAMMAR ---
            [
                'category_id' => $grammar,
                'mode' => 'multiple_choice',
                'difficulty' => 'hard',
                'language_level' => 'advanced',
                'prompt' => 'Select the cleanest mixed conditional sentence:',
                'context_sentence' => 'Express a past action affecting a present result.',
                'options_json' => [
                    'If I had practiced daily last year, I would speak confidently today.',
                    'If I practice daily last year, I will spoke confidently today.',
                    'If I would have practiced last year, I spoke today.',
                    'If I practiced daily last year, I would had spoken today.',
                ],
                'correct_answer_json' => [
                    'index' => 0,
                    'value' => 'If I had practiced daily last year, I would speak confidently today.',
                ],
                'explanation' => 'Mixed conditionals pair a past-perfect "if" clause with a present "would + base verb" result.',
                'learning_objective' => 'Use mixed conditionals accurately at C1 level.',
                'time_limit_seconds' => 35,
                'xp_reward' => 35,
            ],
        ];

        foreach ($questions as $q) {
            Question::updateOrCreate(
                ['mode' => $q['mode'], 'prompt' => $q['prompt']],
                array_merge($q, [
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ])
            );
        }
    }
}
