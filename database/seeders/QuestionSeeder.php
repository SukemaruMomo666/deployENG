<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $vocab = Category::where('slug', 'vocabulary')->firstOrFail()->id;
        $grammar = Category::where('slug', 'grammar')->firstOrFail()->id;
        $idioms = Category::where('slug', 'idioms')->firstOrFail()->id;
        $realWorld = Category::where('slug', 'real-world')->firstOrFail()->id;

        $questions = [
            // --- MULTIPLE CHOICE ---
            [
                'category_id' => $vocab,
                'mode' => 'multiple_choice',
                'difficulty' => 'easy',
                'prompt' => 'Which word is closest in meaning to "enthusiastic"?',
                'context_sentence' => 'Maya felt enthusiastic about starting her first design internship.',
                'options_json' => ['Eager', 'Exhausted', 'Uncertain', 'Quiet'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Eager'],
                'explanation' => '"Eager" describes someone excited and ready to jump in, just like "enthusiastic".',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'multiple_choice',
                'difficulty' => 'easy',
                'prompt' => 'Choose the right preposition for days of the week:',
                'context_sentence' => 'Our friendly English club meets ____ Friday afternoons.',
                'options_json' => ['on', 'in', 'at', 'by'],
                'correct_answer_json' => ['index' => 0, 'value' => 'on'],
                'explanation' => 'Use "on" with specific days and parts of days ("on Friday afternoons").',
            ],
            [
                'category_id' => $idioms,
                'mode' => 'multiple_choice',
                'difficulty' => 'easy',
                'prompt' => 'What does "a piece of cake" mean?',
                'context_sentence' => 'After practicing with Arlo, the quiz felt like a piece of cake!',
                'options_json' => ['Very easy to do', 'A sweet dessert', 'Slightly confusing', 'Too long'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Very easy to do'],
                'explanation' => '"A piece of cake" is a cheerful idiom meaning something is surprisingly easy.',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'multiple_choice',
                'difficulty' => 'medium',
                'prompt' => 'Complete the sentence with the right past form:',
                'context_sentence' => 'By the time we reached the station, the express train ____.',
                'options_json' => ['had already left', 'has already leave', 'already leaving', 'was leave'],
                'correct_answer_json' => ['index' => 0, 'value' => 'had already left'],
                'explanation' => 'Past perfect ("had already left") shows an action completed before another past moment.',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'multiple_choice',
                'difficulty' => 'medium',
                'prompt' => 'Choose the natural second conditional form:',
                'context_sentence' => 'If I ____ closer to campus, I would walk there every morning.',
                'options_json' => ['lived', 'live', 'will live', 'am living'],
                'correct_answer_json' => ['index' => 0, 'value' => 'lived'],
                'explanation' => 'Second conditional uses "If + past simple, ... would + verb" for an imagined present.',
            ],
            [
                'category_id' => $idioms,
                'mode' => 'multiple_choice',
                'difficulty' => 'medium',
                'prompt' => 'What does "on the same page" mean?',
                'context_sentence' => 'Let’s review the checklist so everyone is on the same page.',
                'options_json' => ['Sharing the same understanding', 'Reading the same book', 'Working late', 'Sitting nearby'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Sharing the same understanding'],
                'explanation' => 'Being "on the same page" means the group agrees and understands the plan.',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'multiple_choice',
                'difficulty' => 'hard',
                'prompt' => 'Pick the correct indirect question word order:',
                'context_sentence' => 'Could you tell me ____?',
                'options_json' => ['where the check-in desk is', 'where is the check-in desk', 'where are the desk', 'is where the desk'],
                'correct_answer_json' => ['index' => 0, 'value' => 'where the check-in desk is'],
                'explanation' => 'Indirect questions ("Could you tell me...") place the subject before the verb.',
            ],
            [
                'category_id' => $vocab,
                'mode' => 'multiple_choice',
                'difficulty' => 'hard',
                'prompt' => 'Select the cleanest sentence using "affect" and "effect":',
                'context_sentence' => null,
                'options_json' => [
                    'Good sleep has a positive effect on focus.',
                    'Good sleep has a positive affect on focus.',
                    'Good sleep effects your focus.',
                    'Good sleep is an affect for focus.',
                ],
                'correct_answer_json' => ['index' => 0, 'value' => 'Good sleep has a positive effect on focus.'],
                'explanation' => '"Effect" is usually a noun ("a positive effect"), while "affect" is usually a verb.',
            ],

            // --- VOCABULARY ---
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary',
                'difficulty' => 'easy',
                'prompt' => 'Choose the best word to complete the collocation:',
                'context_sentence' => 'Our study team made ____ progress this week.',
                'options_json' => ['remarkable', 'fragile', 'narrow', 'distant'],
                'correct_answer_json' => ['index' => 0, 'value' => 'remarkable'],
                'explanation' => '"Remarkable progress" naturally expresses noticeable, impressive improvement.',
            ],
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary',
                'difficulty' => 'medium',
                'prompt' => 'What does "approachable" describe?',
                'context_sentence' => 'Even on day one, our mentor seemed warm and approachable.',
                'options_json' => ['Friendly and easy to talk to', 'Always rushing', 'Strict and distant', 'Shy'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Friendly and easy to talk to'],
                'explanation' => '"Approachable" means welcoming so others feel comfortable asking questions.',
            ],
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary',
                'difficulty' => 'medium',
                'prompt' => 'Pick the verb that naturally pairs with "a decision":',
                'context_sentence' => 'Leo had to ____ a tough decision before noon.',
                'options_json' => ['make', 'do', 'earn', 'borrow'],
                'correct_answer_json' => ['index' => 0, 'value' => 'make'],
                'explanation' => 'In English, we "make a decision" (not "do a decision").',
            ],
            [
                'category_id' => $vocab,
                'mode' => 'vocabulary',
                'difficulty' => 'hard',
                'prompt' => 'Which word means "able to recover quickly from setbacks"?',
                'context_sentence' => 'Confident speakers grow more resilient every time they practice.',
                'options_json' => ['Resilient', 'Hesitant', 'Reluctant', 'Fragile'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Resilient'],
                'explanation' => '"Resilient" describes someone who bounces back strong after challenges.',
            ],

            // --- GRAMMAR CORRECTION (type or choose corrected sentence) ---
            [
                'category_id' => $grammar,
                'mode' => 'grammar_correction',
                'difficulty' => 'easy',
                'prompt' => 'Fix the grammar error in the sentence below (type the corrected full sentence):',
                'context_sentence' => 'She go to the library every morning.',
                'options_json' => ['She goes to the library every morning.', 'She going to the library every morning.'],
                'correct_answer_json' => ['accepted' => ['She goes to the library every morning.', 'She goes to the library every morning']],
                'explanation' => 'With third-person singular ("She"), simple present takes "-es": "goes".',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'grammar_correction',
                'difficulty' => 'medium',
                'prompt' => 'Correct the sentence below (type the corrected full sentence):',
                'context_sentence' => 'He did not went to the cafe yesterday.',
                'options_json' => ['He did not go to the cafe yesterday.', 'He did not goes to the cafe yesterday.'],
                'correct_answer_json' => ['accepted' => ['He did not go to the cafe yesterday.', "He didn't go to the cafe yesterday."]],
                'explanation' => 'After "did not", always use the base verb "go", not past "went".',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'grammar_correction',
                'difficulty' => 'medium',
                'prompt' => 'Fix the subject-verb agreement error (type the corrected full sentence):',
                'context_sentence' => 'A box of apples are on the kitchen counter.',
                'options_json' => ['A box of apples is on the kitchen counter.', 'A box of apples were on the kitchen counter.'],
                'correct_answer_json' => ['accepted' => ['A box of apples is on the kitchen counter.']],
                'explanation' => 'The core subject is singular ("A box"), so the verb should be "is".',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'grammar_correction',
                'difficulty' => 'hard',
                'prompt' => 'Fix the gerund error after "look forward to" (type the corrected full sentence):',
                'context_sentence' => 'I look forward to meet you tomorrow.',
                'options_json' => ['I look forward to meeting you tomorrow.'],
                'correct_answer_json' => ['accepted' => ['I look forward to meeting you tomorrow.']],
                'explanation' => 'In "look forward to", "to" is a preposition, so it takes the -ing form ("meeting").',
            ],

            // --- SENTENCE ARRANGEMENT (DRAG & DROP) ---
            [
                'category_id' => $grammar,
                'mode' => 'sentence_arrangement',
                'difficulty' => 'easy',
                'prompt' => 'Arrange the words to build a natural morning sentence:',
                'context_sentence' => 'Drag or tap tiles into the correct order.',
                'options_json' => ['always', 'Every', 'coffee', 'drinks', 'morning,', 'she'],
                'correct_answer_json' => ['order' => ['Every', 'morning,', 'she', 'always', 'drinks', 'coffee']],
                'explanation' => 'Time phrase ("Every morning,") + subject ("she") + adverb ("always") + verb + object.',
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'sentence_arrangement',
                'difficulty' => 'easy',
                'prompt' => 'Build a polite cafe request:',
                'context_sentence' => 'Arrange the tiles into a polite order.',
                'options_json' => ['please?', 'iced', 'May', 'have', 'latte,', 'I', 'an'],
                'correct_answer_json' => ['order' => ['May', 'I', 'have', 'an', 'iced', 'latte,', 'please?']],
                'explanation' => '"May I have [item], please?" is warm, polite, and natural at any cafe.',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'sentence_arrangement',
                'difficulty' => 'medium',
                'prompt' => 'Arrange the tiles into a smooth indirect question:',
                'context_sentence' => 'Great for asking directions at an airport or hotel.',
                'options_json' => ['is?', 'where', 'know', 'you', 'the', 'Do', 'gate'],
                'correct_answer_json' => ['order' => ['Do', 'you', 'know', 'where', 'the', 'gate', 'is?']],
                'explanation' => 'Indirect questions keep "the gate" before "is" ("where the gate is?").',
            ],
            [
                'category_id' => $idioms,
                'mode' => 'sentence_arrangement',
                'difficulty' => 'hard',
                'prompt' => 'Arrange this encouraging English expression:',
                'context_sentence' => 'Put the tiles in order.',
                'options_json' => ['practice', 'makes', 'every', 'little', 'a', 'day', 'difference'],
                'correct_answer_json' => ['order' => ['a', 'little', 'practice', 'every', 'day', 'makes', 'difference']],
                'explanation' => '"A little practice every day makes a difference" highlights steady daily habits.',
            ],

            // --- LISTENING ---
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'easy',
                'prompt' => 'Listen to the announcement and pick the right gate number:',
                'context_sentence' => 'Press Play Audio to hear the airport announcement.',
                'audio_text' => 'Good morning travelers! Flight 204 to Vancouver is now boarding at Gate B12.',
                'options_json' => ['Gate B12', 'Gate A20', 'Gate C04', 'Gate D12'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Gate B12'],
                'explanation' => 'The announcement clearly stated: "now boarding at Gate B12".',
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'medium',
                'prompt' => 'Listen carefully to the cafe order and pick what the customer asked for:',
                'context_sentence' => 'Press Play Audio to listen.',
                'audio_text' => 'Hi! Could I get a medium oat milk cappuccino and a blueberry muffin to go?',
                'options_json' => [
                    'Medium oat milk cappuccino and blueberry muffin',
                    'Large iced tea and chocolate croissant',
                    'Small espresso and banana bread',
                    'Hot chocolate and blueberry scone',
                ],
                'correct_answer_json' => ['index' => 0, 'value' => 'Medium oat milk cappuccino and blueberry muffin'],
                'explanation' => 'They ordered "a medium oat milk cappuccino and a blueberry muffin to go".',
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'listening',
                'difficulty' => 'hard',
                'prompt' => 'Listen to the hotel front desk message and identify when breakfast opens:',
                'context_sentence' => 'Press Play Audio to listen.',
                'audio_text' => 'Welcome to Harborview Hotel! Your room is on the fourth floor, and complimentary breakfast is served from six thirty until ten every morning.',
                'options_json' => ['6:30 AM to 10:00 AM', '7:00 AM to 11:00 AM', '6:00 AM to 9:30 AM', '7:30 AM to 10:30 AM'],
                'correct_answer_json' => ['index' => 0, 'value' => '6:30 AM to 10:00 AM'],
                'explanation' => 'Breakfast is served from "six thirty until ten every morning".',
            ],

            // --- SPEAKING ---
            [
                'category_id' => $realWorld,
                'mode' => 'speaking',
                'difficulty' => 'easy',
                'prompt' => 'Read this friendly greeting aloud (or type it if mic is unavailable):',
                'context_sentence' => 'Good morning! Could you help me find the boarding gate?',
                'audio_text' => 'Good morning! Could you help me find the boarding gate?',
                'options_json' => [],
                'correct_answer_json' => ['target' => 'Good morning! Could you help me find the boarding gate?'],
                'explanation' => 'Clear pronunciation and polite phrasing ("Could you help me...") make travel conversations smooth.',
            ],
            [
                'category_id' => $realWorld,
                'mode' => 'speaking',
                'difficulty' => 'medium',
                'prompt' => 'Practice this confident interview opener aloud:',
                'context_sentence' => 'I enjoy collaborating with teammates to solve tricky problems.',
                'audio_text' => 'I enjoy collaborating with teammates to solve tricky problems.',
                'options_json' => [],
                'correct_answer_json' => ['target' => 'I enjoy collaborating with teammates to solve tricky problems.'],
                'explanation' => 'Remember "enjoy" always pairs with "-ing" ("enjoy collaborating").',
            ],
            [
                'category_id' => $idioms,
                'mode' => 'speaking',
                'difficulty' => 'hard',
                'prompt' => 'Speak this upbeat team expression clearly:',
                'context_sentence' => 'Let us review the plan so everyone is on the same page.',
                'audio_text' => 'Let us review the plan so everyone is on the same page.',
                'options_json' => [],
                'correct_answer_json' => ['target' => 'Let us review the plan so everyone is on the same page.'],
                'explanation' => 'Great job using "on the same page" naturally in a team context!',
            ],

            // --- TIMED CHALLENGES ---
            [
                'category_id' => $vocab,
                'mode' => 'timed',
                'difficulty' => 'easy',
                'prompt' => 'Quick Pick! Which word means the opposite of "scarce"?',
                'context_sentence' => 'Fresh fruit is ____ along the sunny coast.',
                'options_json' => ['Abundant', 'Hidden', 'Costly', 'Tiny'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Abundant'],
                'explanation' => '"Abundant" means plentiful, the opposite of "scarce".',
            ],
            [
                'category_id' => $grammar,
                'mode' => 'timed',
                'difficulty' => 'medium',
                'prompt' => 'Fast Grammar! Pick the right connector:',
                'context_sentence' => '____ it rained softly, our outdoor picnic stayed cheerful.',
                'options_json' => ['Although', 'Because', 'Unless', 'Therefore'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Although'],
                'explanation' => '"Although" contrasts the soft rain with the cheerful picnic.',
            ],
            [
                'category_id' => $idioms,
                'mode' => 'timed',
                'difficulty' => 'medium',
                'prompt' => 'Speed Idiom! What does "break the ice" mean?',
                'context_sentence' => null,
                'options_json' => ['Help people relax and start chatting', 'Cancel a winter trip', 'Drop a glass', 'Work silently'],
                'correct_answer_json' => ['index' => 0, 'value' => 'Help people relax and start chatting'],
                'explanation' => '"Break the ice" means easing first-meeting awkwardness.',
            ],
            [
                'category_id' => $vocab,
                'mode' => 'timed',
                'difficulty' => 'hard',
                'prompt' => 'Speed Nuance! Complete the sentence:',
                'context_sentence' => 'Could you ____ me your pen for a minute?',
                'options_json' => ['lend', 'borrow', 'owe', 'spend'],
                'correct_answer_json' => ['index' => 0, 'value' => 'lend'],
                'explanation' => 'You "lend" something to another person; you "borrow" from them.',
            ],
        ];

        foreach ($questions as $q) {
            Question::updateOrCreate(
                ['mode' => $q['mode'], 'prompt' => $q['prompt']],
                array_merge($q, ['source' => 'seed', 'is_approved' => true])
            );
        }
    }
}
