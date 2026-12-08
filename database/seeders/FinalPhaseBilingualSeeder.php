<?php

namespace Database\Seeders;

use App\Models\CefrModule;
use App\Models\ConversationScenario;
use App\Models\IndonesianChallenge;
use App\Models\Question;
use App\Models\RegisterExpression;
use App\Models\UserPreference;
use App\Models\UserProfile;
use App\Models\VarietyComparison;
use Illuminate\Database\Seeder;

class FinalPhaseBilingualSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCefrModules();
        $this->seedVarietyComparisons();
        $this->seedRegisterExpressions();
        $this->seedIndonesianChallenges();
        $this->seedConversationScenarios();
        $this->enrichExistingDataSafely();
    }

    private function seedCefrModules(): void
    {
        $modules = [
            // A1 - Beginner
            [
                'cefr_level' => 'A1',
                'skill_track' => 'grammar',
                'slug' => 'a1-grammar-to-be-and-simple-present',
                'title_id' => 'Dasar Kata Kerja "To Be" & Kebiasaan Harian',
                'title_en' => 'Verb "To Be" & Daily Routines (Simple Present)',
                'objective_id' => 'Mampu memperkenalkan diri, menyatakan keadaan, dan menceritakan rutinitas harian tanpa melupakan "am/is/are" atau akhiran "-s/-es".',
                'objective_en' => 'Introduce yourself, describe states using am/is/are, and express daily habits accurately.',
                'lesson_content_json' => [
                    'summary_id' => 'Dalam Bahasa Indonesia kita sering berkata "Saya capek" tanpa kata penghubung. Dalam Bahasa Inggris, kata sifat/benda membutuhkan to be (I am tired, She is a nurse, They are ready).',
                    'key_rules' => [
                        ['rule' => 'I -> am | You/We/They -> are | He/She/It -> is', 'example' => 'I am excited to learn English together.'],
                        ['rule' => 'Simple Present: He/She/It + verb(-s/-es)', 'example' => 'She studies English every evening before sleep.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'My partner and I ___ practicing English tonight.', 'options' => ['am', 'is', 'are', 'be'], 'correct_index' => 2, 'explanation_id' => 'Subjek jamak ("My partner and I" = we) selalu memakai "are".'],
                    ['prompt' => 'Rani ___ coffee every morning before work.', 'options' => ['drink', 'drinks', 'drinking', 'drank'], 'correct_index' => 1, 'explanation_id' => 'Rutinitas dengan subjek tunggal orang ketiga ("Rani") memakai akhiran "-s": drinks.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Terjemahkan secara alami: "Dia sangat ramah di tempat kerja."', 'sample_answer' => 'She is very friendly at work.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Choose the natural sentence:', 'options' => ['I very happy today.', 'I am very happy today.', 'I is very happy today.', 'I be happy today.'], 'correct_index' => 1, 'explanation_id' => '"Happy" adalah kata sifat (adjective), jadi wajib ada "am" setelah "I".'],
                ],
                'sort_order' => 1,
            ],
            [
                'cefr_level' => 'A1',
                'skill_track' => 'pronunciation',
                'slug' => 'a1-pronunciation-vowel-th-endings',
                'title_id' => 'Pelafalan Dasar: Bunyi "th", Vokal Panjang, & Akhir Kata',
                'title_en' => 'Core Pronunciation: "th" Sounds, Vowel Length & Final Consonants',
                'objective_id' => 'Membedakan bunyi /θ/ (think), /ð/ (this), serta konsonan akhir agar tidak tertukar antara "three" dan "tree".',
                'objective_en' => 'Distinguish /θ/ vs /t/, /ð/ vs /d/, and pronounce clear word endings.',
                'lesson_content_json' => [
                    'summary_id' => 'Bahasa Indonesia tidak memiliki bunyi "th" (/θ/ dan /ð/). Letakkan ujung lidah sangat ringan di antara gigi atas dan bawah saat mengucapkan "thank you" (/θæŋk juː/) dan "this" (/ðɪs/).',
                    'key_rules' => [
                        ['rule' => 'Voiceless /θ/ (tanpa getaran tenggorokan): think, three, thank', 'example' => 'Thank you for helping me with three sentences.'],
                        ['rule' => 'Voiced /ð/ (dengan getaran tenggorokan): this, that, together', 'example' => 'We learn this lesson together.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Which pair starts with different initial sounds in English?', 'options' => ['thank / tank', 'book / look (only first)', 'sun / see', 'cat / car'], 'correct_index' => 0, 'explanation_id' => '"Thank" memakai /θ/ (lidah di antara gigi), sedangkan "tank" memakai /t/.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Latih kalimat: "I think this Thursday is the best day to study together."', 'sample_answer' => 'Focus on gentle tongue placement on think, this, Thursday, the.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which word uses voiced /ð/?', 'options' => ['think', 'three', 'together', 'thumb'], 'correct_index' => 2, 'explanation_id' => '"Together" (/təˈɡeðər/) memakai /ð/ yang bergetar, berbeda dengan "think/three/thumb" (/θ/).'],
                ],
                'sort_order' => 2,
            ],
            [
                'cefr_level' => 'A1',
                'skill_track' => 'vocabulary',
                'slug' => 'a1-vocabulary-daily-life-partner',
                'title_id' => 'Kosakata Kehidupan Sehari-hari & Pasangan',
                'title_en' => 'Everyday Home, Food & Partner Vocabulary',
                'objective_id' => 'Menguasai kata kerja dan ungkapan harian untuk mengobrol santai di rumah maupun kafe.',
                'objective_en' => 'Use everyday verbs, food terms, and polite home expressions confidently.',
                'lesson_content_json' => [
                    'summary_id' => 'Pelajari kata dalam konteks frasa (chunking), bukan kata terpisah: misalnya "grab dinner", "take a break", dan "on my way".',
                    'key_rules' => [
                        ['rule' => 'have breakfast / lunch / dinner (bukan "eat breakfast" secara kaku)', 'example' => 'Let’s have dinner after work!'],
                        ['rule' => 'on my way = sedang di jalan menuju tempatmu', 'example' => 'I’m on my way home now.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Natural phrasing when texting your partner that you are heading over:', 'options' => ['I am on the road going.', 'I’m on my way!', 'I walk going now.', 'I am reach soon.'], 'correct_index' => 1, 'explanation_id' => '"I’m on my way!" adalah ungkapan paling alami untuk "Aku sedang di jalan".'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Sebutkan 3 aktivitas malam dengan frasa bahasa Inggris yang alami.', 'sample_answer' => 'Cook dinner, take a shower, read a short story.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which verb pairs most naturally with "a quick break"?', 'options' => ['make a quick break', 'take a quick break', 'do a quick break', 'bring a quick break'], 'correct_index' => 1, 'explanation_id' => 'Kolokasi alaminya adalah "take a break" (istirahat sebentar).'],
                ],
                'sort_order' => 3,
            ],

            // A2 - Elementary
            [
                'cefr_level' => 'A2',
                'skill_track' => 'listening',
                'slug' => 'a2-listening-connected-speech-cafe',
                'title_id' => 'Memahami Percakapan Cepat & Connected Speech',
                'title_en' => 'Understanding Connected Speech in Cafes & Travel',
                'objective_id' => 'Menangkap makna kata yang terdengar menyatu ("want to" -> "wanna", "cup of" -> "cuppa") tanpa panik.',
                'objective_en' => 'Recognize natural reductions and linked words in everyday spoken English.',
                'lesson_content_json' => [
                    'summary_id' => 'Penutur asli jarang mengucapkan setiap kata terpisah saat berbicara santai. Misalnya "Would you like a..." terdengar seperti "Wudja like a...".',
                    'key_rules' => [
                        ['rule' => 'going to -> gonna (hanya lisan/santai, bukan tulisan resmi)', 'example' => 'We’re gonna try that new bakery.'],
                        ['rule' => 'did you -> didja / whatcha', 'example' => 'Did you sleep well last night?'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'When someone casually says "Whatcha up to tonight?", what are they asking?', 'options' => ['What are you doing tonight?', 'Where is your watch?', 'Why did you wake up?', 'Who is coming up?'], 'correct_index' => 0, 'explanation_id' => '"Whatcha up to?" = "What are you up to?" (Lagi ngapain / ada rencana apa?).'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Dengarkan contoh audio "Would you like iced or hot?" di studio Listening.', 'sample_answer' => 'Recognize polite café preference questions.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which context is "gonna" appropriate for?', 'options' => ['Formal cover letter', 'Casual spoken chat with friends', 'Academic journal', 'Legal contract'], 'correct_index' => 1, 'explanation_id' => '"Gonna" wajar dalam percakapan santai, hindari di surat resmi atau akademik.'],
                ],
                'sort_order' => 4,
            ],
            [
                'cefr_level' => 'A2',
                'skill_track' => 'everyday_expressions',
                'slug' => 'a2-everyday-polite-requests-responses',
                'title_id' => 'Ungkapan Sehari-hari yang Ramah & Alami',
                'title_en' => 'Natural Everyday Requests, Thanks & Warm Replies',
                'objective_id' => 'Menghindari jawaban kaku seperti "Yes, you can" dan menggantinya dengan respons alami penutur asli.',
                'objective_en' => 'Use warm, natural responses in shops, restaurants, and daily chats.',
                'lesson_content_json' => [
                    'summary_id' => 'Alih-alih hanya menjawab "Thank you" dan "You are welcome", penutur asli sering berkata "No worries!", "Appreciate it!", atau "My pleasure."',
                    'key_rules' => [
                        ['rule' => 'Can I get... / Could I have... (memesan makanan dengan sopan)', 'example' => 'Could I have an iced latte, please?'],
                        ['rule' => 'No worries! / Happy to help! (balasan santai dan hangat)', 'example' => 'Thanks for checking that! — No worries at all!'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Which reply sounds warm and natural when a friend thanks you?', 'options' => ['You must thank me.', 'Anytime! Happy to help.', 'It is your obligation.', 'No problem, go away.'], 'correct_index' => 1, 'explanation_id' => '"Anytime! Happy to help." terdengar hangat, sopan, dan sangat alami.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Buat 2 cara memesan kopi tanpa terdengar memerintah.', 'sample_answer' => 'Could I get a flat white, please? / I’d love a caramel latte, please.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Best way to ask a barista politely:', 'options' => ['Give me coffee.', 'I want coffee now.', 'Could I get an iced latte, please?', 'Coffee for me.'], 'correct_index' => 2, 'explanation_id' => '"Could I get..., please?" terdengar sopan baik di AS maupun Inggris.'],
                ],
                'sort_order' => 5,
            ],
            [
                'cefr_level' => 'A2',
                'skill_track' => 'speaking',
                'slug' => 'a2-speaking-tell-your-day',
                'title_id' => 'Berbicara Lancar: Menceritakan Aktivitas Hari Ini',
                'title_en' => 'Speaking Flow: Sharing Your Day Naturally',
                'objective_id' => 'Merangkai 3-4 kalimat runtut tentang aktivitas yang baru terjadi dengan kata penghubung waktu.',
                'objective_en' => 'Connect 3-4 past-tense sentences smoothly using time connectors.',
                'lesson_content_json' => [
                    'summary_id' => 'Gunakan urutan sederhana: "Earlier today...", "After that...", dan "By the evening...". Pastikan kata kerja lampau konsisten (went, had, finished).',
                    'key_rules' => [
                        ['rule' => 'Time markers: Earlier today / This morning / After lunch', 'example' => 'This morning I finished my report, and then we went for noodles.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Pick the clearest past-tense transition:', 'options' => ['After that, I go home and sleep.', 'After that, I went home and got some rest.', 'After that, I going home.', 'After that, I am went home.'], 'correct_index' => 1, 'explanation_id' => 'Kejadian lampau konsisten memakai Verb 2 ("went" dan "got").'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Ucapkan 3 kalimat tentang harimu dalam mode Speaking Coach.', 'sample_answer' => 'Earlier today I had a busy morning, then I practiced English with my partner.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'What comes after "Earlier today, I ___"?', 'options' => ['had a meeting', 'have a meeting yesterday', 'having a meeting', 'am have a meeting'], 'correct_index' => 0, 'explanation_id' => '"Earlier today" merujuk waktu yang sudah lewat pada hari ini -> "had a meeting".'],
                ],
                'sort_order' => 6,
            ],

            // B1 - Intermediate
            [
                'cefr_level' => 'B1',
                'skill_track' => 'phrasal_verbs',
                'slug' => 'b1-phrasal-verbs-daily-work',
                'title_id' => 'Phrasal Verbs Wajib untuk Percakapan & Kerja',
                'title_en' => 'High-Impact Phrasal Verbs for Life & Work',
                'objective_id' => 'Memahami dan memakai phrasal verbs yang paling sering dipakai penutur asli (figure out, look forward to, catch up).',
                'objective_en' => 'Master high-frequency phrasal verbs used in daily conversations and emails.',
                'lesson_content_json' => [
                    'summary_id' => 'Penutur asli sering memilih phrasal verb dibanding kata formal: misalnya "figure out" (mencari solusi) daripada "ascertain", dan "catch up" (ngobrol melepas rindu/mengejar ketertinggalan).',
                    'key_rules' => [
                        ['rule' => 'look forward to + noun / verb-ing', 'example' => 'I look forward to seeing you this weekend!'],
                        ['rule' => 'catch up (with someone) = bertukar kabar setelah lama tidak bertemu', 'example' => 'Let’s grab coffee and catch up!'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Choose the grammatically accurate sentence:', 'options' => ['I look forward to meet you.', 'I look forward to meeting you.', 'I looking forward to meet you.', 'I look forward seeing you.'], 'correct_index' => 1, 'explanation_id' => 'Dalam "look forward to", kata "to" adalah preposisi sehingga diikuti V-ing ("meeting").'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Gunakan "figure out" dalam satu kalimat tentang memecahkan masalah.', 'sample_answer' => 'We finally figured out why the audio was muted.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'What does "run out of time" mean?', 'options' => ['Berlari keluar', 'Kehabisan waktu', 'Memulai waktu baru', 'Menunda rapat'], 'correct_index' => 1, 'explanation_id' => '"Run out of..." berarti kehabisan sesuatu (waktu, baterai, stok).'],
                ],
                'sort_order' => 7,
            ],
            [
                'cefr_level' => 'B1',
                'skill_track' => 'conversation',
                'slug' => 'b1-conversation-opinions-polite-disagreement',
                'title_id' => 'Menyampaikan Pendapat & Tidak Setuju dengan Sopan',
                'title_en' => 'Sharing Opinions & Disagreeing Politely',
                'objective_id' => 'Menghindari kalimat terlalu tajam seperti "You are wrong" dengan bantalan kesopanan alami.',
                'objective_en' => 'Express balanced viewpoints and soften disagreement naturally.',
                'lesson_content_json' => [
                    'summary_id' => 'Dalam diskusi kerja atau debat santai, gunakan frasa pelunak seperti "I see what you mean, though...", "From my perspective...", atau "That’s a fair point, but..."',
                    'key_rules' => [
                        ['rule' => 'Acknowledge first, then add your view', 'example' => 'I see your point; however, I think starting earlier helps us finish calmly.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Most diplomatic way to disagree in a team meeting:', 'options' => ['No, that idea is terrible.', 'You are completely mistaken.', 'I see your point, though another option could be faster.', 'Stop talking about that.'], 'correct_index' => 2, 'explanation_id' => 'Mengakui sudut pandang lawan bicara terlebih dahulu membuat kritik terdengar profesional.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Berlatihlah di Simulator Percakapan skenario "Menolak atau Tidak Setuju dengan Sopan".', 'sample_answer' => 'I appreciate the suggestion, though I worry about the timeline.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which phrase softens a disagreement?', 'options' => ['That makes no sense.', 'To be fair, I look at it slightly differently.', 'Listen to me only.', 'Never say that.'], 'correct_index' => 1, 'explanation_id' => '"To be fair, I look at it slightly differently" sopan dan konstruktif.'],
                ],
                'sort_order' => 8,
            ],
            [
                'cefr_level' => 'B1',
                'skill_track' => 'reading',
                'slug' => 'b1-reading-inference-main-idea',
                'title_id' => 'Membaca Efektif: Ide Pokok & Makna Tersirat',
                'title_en' => 'Active Reading: Main Ideas & Context Inference',
                'objective_id' => 'Memahami isi paragraf bahasa Inggris dari konteks kalimat tanpa harus membuka kamus di setiap kata.',
                'objective_en' => 'Identify main points and infer unfamiliar vocabulary from surrounding clues.',
                'lesson_content_json' => [
                    'summary_id' => 'Cari kata kunci penghubung seperti "however", "consequently", dan "for instance" untuk menebak arah argumen penulis dengan cepat.',
                    'key_rules' => [
                        ['rule' => '"Although / Even though / However" menandai ide yang berlawanan', 'example' => 'Although the commute was long, the team welcomed her warmly.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => '"Even though the café was packed, service remained remarkably brisk." What does "brisk" mean here?', 'options' => ['Slow and rude', 'Quick and efficient', 'Closed early', 'Expensive'], 'correct_index' => 1, 'explanation_id' => '"Even though packed" (meski penuh sesak) memberi kontras positif -> cepat dan sigap ("brisk").'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Ringkas ide pokok 1 paragraf berita pendek dalam 1 kalimat bahasa Inggris.', 'sample_answer' => 'Focus on who did what and why.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which transition signals a result?', 'options' => ['Meanwhile', 'Consequently', 'Although', 'Instead'], 'correct_index' => 1, 'explanation_id' => '"Consequently" berarti "akibatnya / oleh karena itu".'],
                ],
                'sort_order' => 9,
            ],

            // B2 - Upper Intermediate
            [
                'cefr_level' => 'B2',
                'skill_track' => 'idioms',
                'slug' => 'b2-idioms-natural-english',
                'title_id' => 'Idiom Populer & Makna Kontekstual',
                'title_en' => 'Natural Idioms in Stories & Work',
                'objective_id' => 'Memahami arti idiom yang sering muncul di film, podcast, dan rapat kerja tanpa menerjemahkan secara harfiah.',
                'objective_en' => 'Interpret and appropriately apply common English idioms.',
                'lesson_content_json' => [
                    'summary_id' => 'Idiom tidak bisa diartikan kata per kata. Contoh: "on the same page" berarti sepakat/sejalan, bukan berada di halaman kertas yang sama.',
                    'key_rules' => [
                        ['rule' => 'on the same page = sepakat / satu pemahaman', 'example' => 'Let’s have a quick call so we’re all on the same page.'],
                        ['rule' => 'call it a day = menyudahi pekerjaan hari ini', 'example' => 'We’ve studied for an hour — let’s call it a day!'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'If your team says "Let’s touch base tomorrow", they want to:', 'options' => ['Play baseball', 'Check in briefly for an update', 'Cancel the project', 'Move offices'], 'correct_index' => 1, 'explanation_id' => '"Touch base" berarti menghubungi sebentar untuk menyamakan kabar/progres.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Bandingkan terjemahan harfiah vs makna asli dari "break a leg".', 'sample_answer' => 'Literally breaking a bone vs wishing someone good luck before a performance.'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Meaning of "get the hang of something":', 'options' => ['Give up immediately', 'Gradually learn how to do something well', 'Hang a picture', 'Forget a rule'], 'correct_index' => 1, 'explanation_id' => '"Get the hang of..." = mulai menguasai/terbiasa melakukan sesuatu.'],
                ],
                'sort_order' => 10,
            ],
            [
                'cefr_level' => 'B2',
                'skill_track' => 'writing',
                'slug' => 'b2-writing-clarity-conciseness',
                'title_id' => 'Menulis Jelas & Ringkas untuk Email Maupun Esai',
                'title_en' => 'Clear, Concise Email & Essay Writing',
                'objective_id' => 'Menyusun pesan tertulis yang sopan, langsung pada inti, dan mudah dipahami pembaca internasional.',
                'objective_en' => 'Write well-structured emails and short essays with clear tone.',
                'lesson_content_json' => [
                    'summary_id' => 'Pembaca profesional menyukai struktur: 1) Tujuan utama di kalimat pertama, 2) Detail singkat, 3) Langkah selanjutnya (action item) yang jelas.',
                    'key_rules' => [
                        ['rule' => 'Ganti frasa bertele-tele: "in order to" -> "to", "due to the fact that" -> "because"', 'example' => 'I’m writing to confirm tomorrow’s schedule.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Best opening for a concise professional follow-up email:', 'options' => ['Hi, sorry to disturb your precious life maybe if you have time.', 'Hi Maya, following up on our discussion about Friday’s launch.', 'Hey yo Maya check this!', 'I hereby demand an immediate response.'], 'correct_index' => 1, 'explanation_id' => 'Langsung menyebut konteks, sopan, dan ramah.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Perbaiki email singkat agar lebih ringkas di AI Coach Lab.', 'sample_answer' => 'Thanks for sending the draft. Could you share the updated budget by Thursday?'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which closing is appropriate for a polite work email?', 'options' => ['Peace out!', 'Best regards,', 'See ya never,', 'From your friend forever,'], 'correct_index' => 1, 'explanation_id' => '"Best regards," aman dan sopan untuk hampir semua email kerja.'],
                ],
                'sort_order' => 11,
            ],

            // C1 - Advanced
            [
                'cefr_level' => 'C1',
                'skill_track' => 'professional_communication',
                'slug' => 'c1-professional-hedging-executive-tone',
                'title_id' => 'Komunikasi Profesional: Hedging, Negosiasi & Presentasi',
                'title_en' => 'Executive Communication: Hedging, Negotiation & Alignment',
                'objective_id' => 'Menggunakan bahasa diplomatis untuk menyampaikan risiko, negosiasi tenggat, dan memimpin rapat lintas budaya.',
                'objective_en' => 'Communicate risk, negotiate timelines, and align stakeholders diplomatically.',
                'lesson_content_json' => [
                    'summary_id' => 'Di level C1, ketepatan nada (tone) sangat menentukan. Hedging verbs seperti "appears to", "tends to", dan "may indicate" mencegah klaim terdengar terlalu mutlak tanpa bukti.',
                    'key_rules' => [
                        ['rule' => 'Soften urgent escalations with collaborative framing', 'example' => 'To keep our Friday release on track, we’ll need design sign-off by Wednesday afternoon.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'Which sentence communicates a delay constructively to a client?', 'options' => ['Your requirements broke our schedule.', 'We can’t do it on time.', 'Because the scope expanded, delivering full quality will require an additional three days.', 'Wait until next month.'], 'correct_index' => 2, 'explanation_id' => 'Menjelaskan sebab-akibat secara objektif sekaligus menegaskan standar kualitas.'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Ubah keluhan langsung menjadi saran solusi di rapat.', 'sample_answer' => 'One concern I’d flag is server capacity; could we load-test before rollout?'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Why use hedging ("appears to suggest") in analysis?', 'options' => ['To sound confused', 'To avoid overstating claims beyond available evidence', 'To make sentences longer', 'Only for casual slang'], 'correct_index' => 1, 'explanation_id' => 'Hedging menjaga akurasi ilmiah/profesional ketika data masih bersifat indikatif.'],
                ],
                'sort_order' => 12,
            ],

            // C2 - Proficiency
            [
                'cefr_level' => 'C2',
                'skill_track' => 'cultural_context',
                'slug' => 'c2-cultural-nuance-humor-subtext',
                'title_id' => 'Nuansa Budaya: Understatement Inggris vs Antusiasme Amerika',
                'title_en' => 'Cultural Pragmatics: Nuance, Understatement & Subtext',
                'objective_id' => 'Menangkap makna tersirat antarbudaya (misalnya British understatement vs American direct warmth) dan menyesuaikan register secara luwes.',
                'objective_en' => 'Interpret pragmatic subtext across cultures and shift registers effortlessly.',
                'lesson_content_json' => [
                    'summary_id' => 'Di Inggris, "That’s quite brave" atau "Not bad" bisa memiliki makna sangat berbeda tergantung intonasi; di AS, pujian sering terdengar lebih ekspresif ("Awesome!"). Memahami konteks budaya mencegah salah paham.',
                    'key_rules' => [
                        ['rule' => 'British polite understatement vs American direct enthusiasm', 'example' => 'UK "Not bad at all!" often means "Very good!"; US "I’m super impressed!" expresses the same directly.'],
                    ],
                ],
                'practice_questions_json' => [
                    ['prompt' => 'In British conversation, "With the greatest respect, there may be a slight issue" usually signals:', 'options' => ['Total agreement', 'A polite but firm objection or serious concern', 'A funny joke', 'No opinion'], 'correct_index' => 1, 'explanation_id' => 'Dalam budaya komunikasi Inggris, ungkapan sangat sopan sering menandakan keberatan yang serius ("polite firmness").'],
                ],
                'review_exercises_json' => [
                    ['prompt_id' => 'Bandingkan cara memuji presentasi teman dalam konteks AS vs Inggris.', 'sample_answer' => 'US: "You crushed it!" vs UK: "Really well handled — spot on."'],
                ],
                'assessment_items_json' => [
                    ['prompt' => 'Which principle best reflects pragmatic mastery at C2?', 'options' => ['Using rare words in every sentence', 'Matching tone, variety, and clarity to audience and cultural context', 'Using internet slang in boardrooms', 'Ignoring local conventions'], 'correct_index' => 1, 'explanation_id' => 'Kemahiran C2 tampak dari ketepatan register, empati budaya, dan kejelasan komunikasi.'],
                ],
                'sort_order' => 13,
            ],
        ];

        foreach ($modules as $mod) {
            CefrModule::updateOrCreate(['slug' => $mod['slug']], $mod);
        }
    }

    private function seedVarietyComparisons(): void
    {
        $items = [
            // Vocabulary
            ['vocabulary', 'apartment-vs-flat', 'apartment', 'flat', '/əˈpɑːrtmənt/', '/flæt/', 'Apartemen / hunian sewa bertingkat', 'We just rented a cozy two-bedroom apartment downtown.', 'We’ve just moved into a lovely two-bedroom flat near the station.', 'Kami baru menyewa apartemen dua kamar yang nyaman.', 'Keduanya benar dan umum dipakai; "apartment" standar di AS, sedangkan "flat" umum di Inggris.', 'US melafalkan huruf /r/ jelas (/ɑːrt/); UK tidak melafalkan /r/ akhir dan vokal /æ/ lebih pendek.', 'Di Inggris, kata "apartment" kadang digunakan khusus untuk unit mewah/modern di brosur properti.', 'A1'],
            ['vocabulary', 'elevator-vs-lift', 'elevator', 'lift', '/ˈelɪveɪtər/', '/lɪft/', 'Lift (alat naik-turun antar lantai gedung)', 'Take the elevator to the fourth floor.', 'Take the lift up to the fourth floor.', 'Naik lift ke lantai empat.', 'Di bandara dan hotel, papan petunjuk di AS menulis "Elevator", sementara di Inggris dan Singapura/Malaysia menulis "Lift".', 'US: penekanan di suku kata pertama "EL-uh-vay-ter". UK: singkat dan tegas "lift".', 'Indonesia mengadopsi kata "lift" yang juga dipakai dalam British English.', 'A1'],
            ['vocabulary', 'truck-vs-lorry', 'truck', 'lorry', '/trʌk/', '/ˈlɒri/', 'Truk angkutan barang', 'A delivery truck parked outside the warehouse.', 'A delivery lorry pulled up outside the warehouse.', 'Sebuah truk pengiriman berhenti di luar gudang.', 'Gunakan "truck" untuk audiens AS/global dan "lorry" saat berada di Inggris (terutama kendaraan besar).', 'UK "lorry" menggunakan vokal pendek bulat /ɒ/ seperti "hot".', 'Di rambu lalu lintas Inggris sering tertulis "Heavy lorries" atau "HGV".', 'A2'],
            ['vocabulary', 'vacation-vs-holiday', 'vacation', 'holiday', '/veɪˈkeɪʃən/', '/ˈhɒlədeɪ/', 'Liburan / cuti bepergian', 'We’re planning a beach vacation next month.', 'We’re planning a seaside holiday next month.', 'Kami merencanakan liburan ke pantai bulan depan.', 'Di AS, "holiday" berarti hari libur nasional (seperti Lebaran/Natal), sedangkan liburan pribadi disebut "vacation". Di Inggris, "holiday" dipakai untuk keduanya.', 'US "vacation": tekanan di "KAY" (/veɪˈkeɪʃən/). UK "holiday": "HOL-ih-day".', 'Banyak pembelajar Indonesia berkata "I have a holiday to Bali" — di UK wajar, di AS lebih alami "I’m going on vacation to Bali".', 'A1'],
            ['vocabulary', 'cookie-vs-biscuit', 'cookie', 'biscuit', '/ˈkʊki/', '/ˈbɪskɪt/', 'Kue kering / biskuit renyah', 'Would you like a chocolate chip cookie with your milk?', 'Fancy a chocolate biscuit with your cup of tea?', 'Mau kue cokelat menemani minumanmu?', 'Di Inggris, "cookie" biasanya merujuk pada kukis lembut gaya Amerika (seperti choc-chip cookie), sedangkan biskuit renyah sehari-hari disebut "biscuit".', 'Di "biscuit", huruf "u" tidak dibaca: /ˈbɪskɪt/, bukan "bis-kyuit".', 'Jangan tertukar: di AS bagian selatan, "biscuit" justru berarti roti gurih hangat untuk sarapan!', 'A2'],
            ['vocabulary', 'sneakers-vs-trainers', 'sneakers', 'trainers', '/ˈsniːkərz/', '/ˈtreɪnəz/', 'Sepatu kets / sepatu olahraga kasual', 'I bought white sneakers for our weekend trip.', 'I bought a new pair of white trainers for the weekend.', 'Aku membeli sepatu kets putih untuk perjalanan akhir pekan.', 'Keduanya sama-sama umum di dunia mode; "sneakers" populer di AS/global, "trainers" standar di Inggris.', 'Perhatikan bunyi /z/ halus di akhir kata jamak karena sepatu berpasangan.', 'Di Australia sepatu ini juga sering disebut "runners".', 'A2'],

            // Spelling
            ['spelling', 'color-vs-colour', 'color', 'colour', '/ˈkʌlər/', '/ˈkʌlə/', 'Warna', 'What is your favorite color?', 'What is your favourite colour?', 'Apa warna favoritmu?', 'Ejaan AS menghilangkan "u" (-or), sementara ejaan Inggris mempertahankan "-our". Kedua sistem ejaan sama-sama sah; jaga konsistensi dalam satu dokumen.', 'Pelafalannya identik di luar aksen rhotic (/r/) di akhir kata.', 'Bahasa Indonesia menyerap konsep penulisan yang ringkas, tetapi dokumen akademik internasional di Eropa/Persemakmuran sering memakai "-our".', 'A1'],
            ['spelling', 'favorite-vs-favourite', 'favorite', 'favourite', '/ˈfeɪvərɪt/', '/ˈfeɪvərɪt/', 'Favorit / kesukaan', 'This café is our favorite study spot.', 'This café is our favourite spot to revise.', 'Kafe ini tempat belajar favorit kami.', 'Konsisten: jika memakai bahasa Inggris Amerika, tulis "favorite" (tanpa u); jika Inggris Britania, tulis "favourite".', 'Keduanya sering diucapkan 2-3 suku kata cepat: "FAY-vrit" atau "FAY-vuh-rit".', 'Microsoft Word/Google Docs memberi opsi spellcheck "English (US)" atau "English (UK)" agar konsisten.', 'A1'],
            ['spelling', 'center-vs-centre', 'center', 'centre', '/ˈsentər/', '/ˈsentə/', 'Pusat / bagian tengah', 'Let’s meet at the city center at six.', 'Let’s meet in the town centre at six.', 'Ayo bertemu di pusat kota jam enam.', 'Akhiran "-er" khas US ("center, theater, meter"), sedangkan "-re" khas UK ("centre, theatre, metre").', 'Huruf "re" pada "centre" tetap dilafalkan seperti /ər/ atau schwa /ə/, bukan "cen-treh".', 'Nama tempat resmi tetap memakai ejaan asli pemiliknya, mis. "Lincoln Center" (New York) vs "Barbican Centre" (London).', 'A2'],
            ['spelling', 'realize-vs-realise', 'realize', 'realise', '/ˈriːəlaɪz/', '/ˈriːəlaɪz/', 'Menyadari', 'I didn’t realize how fast time flew.', 'I didn’t realise how late it had got.', 'Aku tidak sadar waktu berlalu begitu cepat.', 'AS selalu memakai "-ize" (realize, organize); UK memakai "-ise" atau "-ize" (Oxford style), tetapi "-ise" paling umum di media Inggris.', 'Pelafalan sama persis: "REE-uh-lyz".', 'Pilih satu standar untuk skripsi, CV, atau presentasi kerja dan pertahankan dari awal hingga akhir.', 'B1'],

            // Pronunciation
            ['pronunciation', 'schedule-us-vs-uk', 'schedule (SKED-jool)', 'schedule (SHED-yool)', '/ˈskedʒuːl/', '/ˈʃedjuːl/', 'Jadwal / agenda', 'Let’s check our study schedule for Tuesday.', 'Let’s check our revision schedule for Tuesday.', 'Mari cek jadwal belajar kita untuk Selasa.', 'Keduanya dipahami di seluruh dunia; jangan ragu saat mendengar salah satunya di podcast atau rapat.', 'US memulai dengan bunyi /sk/ ("SKED-jool"), sedangkan UK tradisional memakai /ʃ/ ("SHED-yool"), meski generasi muda UK kini juga sering memakai /sk/.', 'Banyak orang Indonesia terbiasa dengan "SKE-dul"; latih sedikit bunyi /dʒ/ di tengah agar jelas.', 'B1'],
            ['pronunciation', 'tomato-us-vs-uk', 'tomato (tuh-MAY-toh)', 'tomato (tuh-MAH-toh)', '/təˈmeɪtoʊ/', '/təˈmɑːtəʊ/', 'Tomat', 'Could you pass the tomato sauce, please?', 'Could you pass the tomato sauce, please?', 'Bisa tolong oper saus tomatnya?', 'Perbedaan aksen klasik antara vokal /eɪ/ (US) dan /ɑː/ (UK).', 'US: vokal tengah mirip "may" (/eɪ/). UK: vokal lebar "mah" (/ɑː/) dan T lebih tegas.', 'Ungkapan idiom AS "Tomato, tomahto" berarti dua hal berbeda cara sebut tetapi maksudnya sama!', 'A2'],
            ['pronunciation', 'water-flap-t-vs-glottal', 'water (WAA-der)', 'water (WAW-tuh)', '/ˈwɑːtər/', '/ˈwɔːtə/', 'Air minum', 'A bottle of cold water, please.', 'Could I have a glass of still water, please?', 'Tolong segelas air mineral.', 'Dalam percakapan cepat AS, huruf T di antara dua vokal terdengar lembut mirip D ringan ("flap T"). Di UK, bunyi T cenderung lebih jelas (/t/) dan R akhir tidak dibunyikan.', 'US: lidah menyentuh langit-langit sangat cepat pada T ("flap T"). UK RP: vokal "aw" panjang + T jelas.', 'Pelajari perbedaan ini terutama untuk melatih pendengaran (listening), bukan berarti satu pelafalan lebih "benar".', 'A2'],

            // Expressions
            ['expressions', 'bill-vs-check', 'Could we get the check?', 'Could we have the bill, please?', '/tʃek/', '/bɪl/', 'Meminta bon / tagihan makan di restoran', 'Excuse me, could we get the check when you have a moment?', 'Excuse me, could we get the bill, please?', 'Permisi, boleh kami minta tagihannya?', 'Di restoran AS, pelayan paham "check" sebagai tagihan meja; di Inggris, "bill" adalah istilah standar (di UK "cheque" berarti cek bank).', 'Pastikan "please" tetap terdengar ramah saat memanggil pelayan.', 'Tips budaya: di AS biasanya pelayan membawa tagihan lengkap sekaligus menanyakan tip; di Inggris pembayaran sering dilakukan dengan mesin EDC nirkabel langsung di meja.', 'B1'],
            ['expressions', 'line-vs-queue', 'wait in line', 'stand in a queue', '/laɪn/', '/kjuː/', 'Mengantre', 'We had to wait in line for twenty minutes.', 'We had to queue for twenty minutes outside the museum.', 'Kami harus mengantre selama dua puluh menit.', 'AS memakai kata "line"; Inggris memakai "queue" sebagai kata benda maupun kata kerja ("queue up").', '"Queue" dieja 5 huruf tetapi dibaca persis seperti huruf alfabet "Q" (/kjuː/).', 'Di Inggris, menyerobot antrean ("jumping the queue") dianggap pelanggaran etika sosial yang cukup serius.', 'B1'],

            // Cultural Context
            ['cultural_context', 'small-talk-how-are-you', 'How’s it going? / How are you doing?', 'You alright? / How are you?', '/haʊz ɪt ˈɡoʊɪŋ/', '/juː ɔːlˈraɪt/', 'Sapaan ramah saat berpapasan', 'Hey, how’s it going? — Doing great, thanks! How about you?', 'Alright? — Yeah, not bad thanks, you?', 'Apa kabar? (basa-basi sapaan akrab)', 'Di AS maupun Inggris, pertanyaan ini adalah sapaan pembuka, bukan permintaan laporan kesehatan detail (kecuali dengan sahabat dekat).', 'UK "You alright?" terdengar seperti menanyakan apakah seseorang sedang sakit bagi orang luar Inggris, padahal itu hanya sapaan ramah setara "Apa kabar?".', 'Jawablah singkat dan balik bertanya: "I’m good, thanks! How about you?" (US) atau "Not bad, thanks! You?" (UK).', 'B2'],
            ['cultural_context', 'directness-feedback-us-uk', 'I’d love to adjust two parts of this draft.', 'Perhaps we might want to revisit a couple of points here.', '/ədˈdʒʌst/', '/ˌriːˈvɪzɪt/', 'Cara memberi masukan revisi kerja', 'I really liked the intro! Let’s tighten section two so it pops more.', 'That’s a lovely start; I wonder if we might tighten the second section just a touch.', 'Draf awal sudah bagus, mari rapikan bagian kedua.', 'Budaya kerja AS cenderung memuji dengan antusias lalu langsung memberi saran aksi; budaya Inggris sering memakai kalimat kondisional lebih halus ("might", "perhaps", "just a touch").', 'Latih intonasi hangat dan turun lembut agar terdengar kolaboratif, bukan menyindir.', 'Memahami perbedaan gaya ini membantu saat bekerja dengan klien dari New York maupun London.', 'C1'],
        ];

        foreach ($items as [$cat, $slug, $us, $uk, $usIpa, $ukIpa, $idMean, $exUs, $exUk, $exId, $ctx, $pron, $cult, $cefr]) {
            VarietyComparison::updateOrCreate(
                ['slug' => $slug],
                [
                    'category' => $cat,
                    'us_expression' => $us,
                    'uk_expression' => $uk,
                    'us_ipa' => $usIpa,
                    'uk_ipa' => $ukIpa,
                    'indonesian_meaning' => $idMean,
                    'example_us' => $exUs,
                    'example_uk' => $exUk,
                    'example_id' => $exId,
                    'usage_context_id' => $ctx,
                    'pronunciation_guidance_id' => $pron,
                    'cultural_note_id' => $cult,
                    'cefr_level' => $cefr,
                ]
            );
        }
    }

    private function seedRegisterExpressions(): void
    {
        $items = [
            // Group: Asking for help (all 5 core levels)
            ['ask_help', 'formal', 'I would appreciate your assistance.', 'Saya akan sangat menghargai bantuan Anda.', 'Sangat Formal', 'Cocok untuk surat resmi, email ke rektor/eksekutif, atau layanan formal.', 'Atasan senior, dosen, klien baru, pihak instansi resmi.', true, 'both', "A: I would appreciate your assistance with the visa documentation.\nB: Certainly. Let me review your forms right away.", null, null, 'B2'],
            ['ask_help', 'professional', 'Could you assist me with this task?', 'Bisakah Anda membantu saya mengerjakan tugas ini?', 'Profesional', 'Bahasa sopan, jelas, dan langsung untuk rapat kantor, Slack kerja, atau email rekan tim.', 'Rekan kerja, manajer proyek, klien.', true, 'both', "A: Could you assist me with this task before the 3 PM sync?\nB: Sure thing! Share the document link with me.", null, null, 'B1'],
            ['ask_help', 'informal', 'Could you help me?', 'Bisa tolong bantu saya/aku?', 'Informal Sopan', 'Aman dan alami di hampir semua situasi harian: toko, kampus, tetangga, maupun teman.', 'Siapa saja dalam situasi kasual maupun semi-formal.', true, 'both', "A: Excuse me, could you help me find platform four?\nB: Of course! Head straight down those stairs.", null, null, 'A1'],
            ['ask_help', 'casual', 'Can you give me a hand?', 'Bisa bantu sebentar nggak?', 'Kasual / Santai', 'Ungkapan idiomatik ramah saat meminta bantuan praktis (mengangkat barang, mengecek sesuatu).', 'Teman, pasangan, keluarga, rekan kerja yang sudah akrab.', false, 'both', "A: Hey, can you give me a hand with these grocery bags?\nB: Coming right over!", null, null, 'A2'],
            ['ask_help', 'slang', 'Could you spot me a quick favor / bail me out here?', 'Tolong bantuin aku cepat dong di situasi ini.', 'Slang / Kolokial', 'Ungkapan santai antar sahabat dekat saat sedang kepepet waktu.', 'Sahabat dekat atau pasangan sebaya.', false, 'us', "A: Wait, my slide won't load — bail me out here!\nB: Haha, plug into my laptop right now.", 'casual_only', 'Jangan digunakan kepada dosen, pewawancara kerja, atau atasan karena terdengar terlalu santai dan tidak resmi.', 'B2'],

            // Remaining 9 required register categories
            ['greets_work', 'formal', 'It is a pleasure to make your acquaintance.', 'Suatu kehormatan dapat berkenalan dengan Anda.', 'Sangat Formal', 'Perkenalan diplomatik atau acara resmi tingkat tinggi.', 'Tamu kehormatan, pimpinan senior, acara seremonial.', true, 'both', "A: Good evening, Dr. Tan. It is a pleasure to make your acquaintance.\nB: Thank you, the pleasure is mine.", 'dated', 'Untuk rapat startup atau kantor modern, frasa ini sering terasa terlalu kaku; gunakan "Nice to meet you" atau "Pleased to meet you".', 'C1'],
            ['greets_work', 'professional', 'Thanks for looping me in on this.', 'Terima kasih sudah melibatkan/mengabari saya soal ini.', 'Profesional Modern', 'Sangat lazim dipakai di email atau pesan tim saat seseorang menandai kita di diskusi.', 'Rekan tim, manajer produk, mitra bisnis.', true, 'both', "A: Thanks for looping me in on the client feedback.\nB: Happy to! Wanted your perspective early.", null, null, 'B2'],
            ['daily_chat', 'informal', 'That sounds good to me!', 'Kedengarannya bagus / aku setuju!', 'Informal Sehari-hari', 'Menyetujui rencana makan malam, jadwal belajar, atau ide santai.', 'Teman, pasangan, rekan akrab.', true, 'both', "A: Want to review vocabulary at 8 tonight?\nB: That sounds good to me!", null, null, 'A2'],
            ['daily_chat', 'casual', 'I’m down for whatever!', 'Aku ikut aja / terserah yang seru!', 'Kasual Akrab', 'Menunjukkan sikap santai dan fleksibel terhadap rencana bersama.', 'Teman dekat dan pasangan.', false, 'us', "A: Thai food or ramen tonight?\nB: I’m down for whatever — maybe ramen!", 'regional', 'Lebih populer di Amerika Utara dan percakapan anak muda global; hindari untuk email profesional.', 'B1'],
            ['slang_expr', 'slang', 'That was lowkey amazing.', 'Itu diam-diam keren banget sih.', 'Slang Kontemporer', 'Menyatakan kekaguman secara santai tanpa berlebihan.', 'Teman sebaya dan pasangan.', false, 'us', "A: How was the cozy café we visited?\nB: Honestly, the matcha was lowkey amazing.", 'slang_evolving', 'Slang anak muda ("lowkey") hanya cocok untuk percakapan santai sebaya; jangan dipakai dalam presentasi atau laporan tertulis.', 'B2'],
            ['slang_caution', 'slang', 'My bad, I totally spaced out.', 'Salahku, tadi aku sempat melamun/lupa.', 'Slang Santai', 'Mengakui kesalahan kecil ringan tanpa suasana tegang.', 'Teman akrab atau pasangan.', false, 'us', "A: Did you bring the charger?\nB: Oh, my bad — I totally spaced out!", 'caution_inappropriate', 'Hindari mengatakan "My bad" ke atasan atau klien saat terjadi masalah serius; gunakan "Apologies, that was my oversight."', 'B1'],
            ['internet_expr', 'internet_slang', 'FYI / Heads up, I’m running five mins late.', 'Sekadar info, aku telat sekitar 5 menit ya.', 'Internet & Chat Cepat', 'Umum di WhatsApp, Discord, dan chat kasual ("FYI", "brb", "tbh").', 'Teman, pasangan, atau rekan chat internal ("heads up" cocok juga di Slack kantor).', false, 'both', "A: Quick heads up — traffic is wild, I’ll be 5 mins late!\nB: No worries, take your time!", 'slang_evolving', 'Bahasa internet dan singkatan seperti "ngl", "fr", "iykyk" cepat berubah mengikuti tren media sosial dan maknanya bisa bergeser antar komunitas.', 'B1'],
            ['academic_expr', 'academic', 'The findings suggest a strong correlation between consistent exposure and fluency.', 'Temuan tersebut mengindikasikan hubungan kuat antara paparan konsisten dan kelancaran.', 'Akademik', 'Penulisan skripsi, jurnal ilmiah, esai IELTS/TOEFL, dan presentasi riset.', 'Dosen, penguji akademik, pembaca makalah.', true, 'both', "A: What does the study conclude?\nB: The findings suggest a strong correlation rather than immediate mastery.", null, null, 'C1'],
            ['romantic_couple', 'romantic_affectionate', 'I’m so proud of how hard you’ve been practicing.', 'Aku bangga banget melihat kamu rajin berlatih.', 'Hangat & Penuh Kasih', 'Kalimat suportif dan romantis untuk menyemangati pasangan belajar bersama.', 'Pasangan / kekasih.', false, 'both', "A: I got 90% on my B1 listening quiz!\nB: That’s amazing — I’m so proud of how hard you’ve been practicing.", null, null, 'A2'],
            ['romantic_couple', 'romantic_affectionate', 'Make sure you get home safely and text me when you’re back.', 'Hati-hati di jalan pulang dan kabari aku kalau sudah sampai ya.', 'Perhatian Hangat', 'Ekspresi perhatian alami yang sangat sering dicari pembelajar Indonesia untuk pasangan.', 'Pasangan, keluarga, sahabat dekat.', false, 'both', "A: Heading home from the office now!\nB: Make sure you get home safely and text me when you’re back.", null, null, 'A2'],
            ['native_everyday', 'everyday_native', 'Let’s play it by ear.', 'Kita lihat situasinya nanti saja / fleksibel dulu.', 'Ekspresi Alami Penutur Asli', 'Ungkapan umum saat belum membuat rencana kaku.', 'Teman, pasangan, rekan akrab.', false, 'both', "A: What time should we start studying Sunday?\nB: Let’s play it by ear after breakfast.", null, null, 'B2'],
            ['native_everyday', 'everyday_native', 'Better safe than sorry.', 'Lebih baik mencegah / berhati-hati daripada menyesal nanti.', 'Ekspresi Alami Penutur Asli', 'Menjelaskan mengapa kita memilih opsi yang aman dan teliti.', 'Semua kalangan dalam situasi santai hingga semi-formal.', true, 'both', "A: Should I bring an umbrella?\nB: Yeah, better safe than sorry.", null, null, 'B1'],
        ];

        foreach ($items as [$group, $cat, $expr, $idMean, $formality, $ctx, $aud, $work, $variety, $dialogue, $cautionLbl, $cautionNote, $cefr]) {
            RegisterExpression::updateOrCreate(
                ['register_category' => $cat, 'expression' => $expr],
                [
                    'group_key' => $group,
                    'indonesian_meaning' => $idMean,
                    'formality_level' => $formality,
                    'context_id' => $ctx,
                    'audience_id' => $aud,
                    'work_suitable' => $work,
                    'variety' => $variety,
                    'example_dialogue' => $dialogue,
                    'caution_label' => $cautionLbl,
                    'caution_note_id' => $cautionNote,
                    'cefr_level' => $cefr,
                ]
            );
        }
    }

    private function seedIndonesianChallenges(): void
    {
        $items = [
            ['tenses', 'Penggunaan Tenses Waktu Lampau vs Sekarang', 'Tenses: Past vs Present Time Markers', 'Yesterday I go to the bookstore with my partner.', 'Yesterday I went to the bookstore with my partner.', 'Dalam Bahasa Indonesia, kata kerja tidak berubah bentuk saat diberi keterangan "kemarin" atau "besok" (tetap "pergi").', 'Dalam Bahasa Inggris, kata kerja wajib menyesuaikan waktu. Karena ada "yesterday" (sudah terjadi), gunakan bentuk lampau Verb 2 ("went"), bukan "go".', ['Last night I went to the bookstore.', 'I visited the bookstore yesterday.'], ['prompt' => 'Last weekend we ___ a great English movie together.', 'options' => ['watch', 'watched', 'watching', 'watches'], 'correct_index' => 1, 'explanation_id' => 'Penanda waktu "Last weekend" menuntut kata kerja lampau: "watched".'], 'A1', 1],
            ['subject_verb_agreement', 'Kesesuaian Subjek & Kata Kerja (-s/-es)', 'Subject-Verb Agreement (-s/-es)', 'My girlfriend like practicing British accents.', 'My girlfriend likes practicing British accents.', 'Di Bahasa Indonesia kata kerja ("suka") selalu sama untuk "aku", "kamu", maupun "dia".', 'Di Simple Present untuk subjek tunggal orang ketiga (he, she, it, atau nama 1 orang seperti "My girlfriend"), kata kerja wajib ditambah "-s/-es": "likes".', ['She enjoys practicing British accents.', 'He studies daily for 15 minutes.'], ['prompt' => 'This lesson ___ clear Indonesian explanations.', 'options' => ['provide', 'provides', 'providing', 'are provide'], 'correct_index' => 1, 'explanation_id' => '"This lesson" tunggal -> kata kerja mendapat "-s": "provides".'], 'A1', 2],
            ['articles', 'Penggunaan Artikel: "a", "an", dan "the"', 'Articles: a, an, and the', 'She is doctor and works at hospital.', 'She is a doctor and works at a hospital.', 'Bahasa Indonesia tidak mewajibkan kata sandang sebelum profesi ("Dia dokter").', 'Kata benda tunggal yang dapat dihitung dalam Bahasa Inggris (seperti "doctor", "idea", "lesson") membutuhkan artikel: "a/an" untuk hal umum, "the" untuk hal spesifik yang sudah sama-sama diketahui.', ['He is an engineer in Jakarta.', 'The hospital near our house is clean.'], ['prompt' => 'Wait — I have ___ idea for our conversation practice!', 'options' => ['a', 'an', 'the (only general)', 'no article'], 'correct_index' => 1, 'explanation_id' => '"Idea" berawalan bunyi vokal /aɪ/ -> gunakan "an idea".'], 'A2', 3],
            ['prepositions', 'Kata Depan Waktu & Tempat: "in", "on", "at"', 'Prepositions: in, on, at (Time & Place)', 'I was born on 1999 in Monday at Jakarta.', 'I was born in 1999 on a Monday in Jakarta.', 'Dalam Bahasa Indonesia, "di" dan "pada" mencakup hampir semua tempat dan waktu.', 'Ingat pola piramida Inggris: "in" untuk bulan/tahun/kota/negara (in Jakarta, in 1999), "on" untuk hari/tanggal/permukaan (on Monday), "at" untuk jam tepat/titik lokasi (at 7 PM, at the airport gate).', ['Let’s meet at 7 PM on Friday in Bandung.', 'I’ll wait at the café.'], ['prompt' => 'Our weekly couple quiz starts ___ Sunday evening ___ 8 PM.', 'options' => ['in / on', 'on / at', 'at / in', 'on / in'], 'correct_index' => 1, 'explanation_id' => 'Hari ("Sunday") memakai "on"; jam tepat ("8 PM") memakai "at".'], 'A2', 4],
            ['singular_plural', 'Kata Benda Tunggal vs Jamak (Countable & Uncountable)', 'Singular, Plural & Uncountable Nouns', 'I need some advices and informations about grammar.', 'I need some advice and information about grammar.', 'Di Indonesia banyak kata benda bersifat netral atau diulang ("nasihat-nasihat").', 'Kata seperti "advice", "information", "homework", dan "luggage" termasuk Uncountable Noun (tidak memakai "-s"). Sebaliknya, benda terhitung jamak wajib memakai "-s/-es" seperti "three tips" atau "two lessons".', ['I need a piece of advice.', 'Here are three helpful tips.'], ['prompt' => 'Thanks for sharing so much helpful ___!', 'options' => ['informations', 'information', 'an information', 'many information'], 'correct_index' => 1, 'explanation_id' => '"Information" tidak pernah berbentuk jamak "informations" dalam Bahasa Inggris standar.'], 'B1', 5],
            ['word_order', 'Urutan Kata Sifat & Keterangan (Word Order)', 'Adjective & Clause Word Order', 'She bought a bag leather brown very nice.', 'She bought a very nice brown leather bag.', 'Bahasa Indonesia menyusun "benda dulu lalu sifat" ("tas kulit cokelat").', 'Bahasa Inggris meletakkan kata sifat SEBELUM kata benda ("brown leather bag"), mengikuti urutan opini sebelum warna dan bahan.', ['We found a cozy little coffee shop.', 'He wrote a clear short message.'], ['prompt' => 'Pick the natural English order:', 'options' => ['A cup warm ceramic', 'A warm ceramic cup', 'Ceramic warm a cup', 'A cup ceramic warm'], 'correct_index' => 1, 'explanation_id' => 'Kata sifat ("warm", "ceramic") selalu mendahului kata benda inti ("cup").'], 'A2', 6],
            ['pronouns', 'Kata Ganti Milik & Objek (Pronouns: he/she/him/her)', 'Pronouns: Subject, Object & Possessive Forms', 'Tell she that I miss he.', 'Tell her that I miss him.', 'Dalam Bahasa Indonesia, "dia" tetap sama baik di awal kalimat maupun setelah kata kerja.', 'Bahasa Inggris membedakan posisi subjek (he/she/they) dan objek setelah kata kerja/preposisi (him/her/them).', ['Please invite them to join us.', 'Give it to her when she arrives.'], ['prompt' => 'Arlo cheered for ___ after our duel!', 'options' => ['we', 'us', 'our', 'ourselves (incorrect here)'], 'correct_index' => 1, 'explanation_id' => 'Setelah preposisi "for", gunakan pronoun objek: "us".'], 'A1', 7],
            ['modal_verbs', 'Kata Kerja Modal (can, could, should, must, might)', 'Modal Verbs Without "to"', 'You should to practice speaking every day.', 'You should practice speaking every day.', 'Terpengaruh terjemahan "harus untuk berlatih" ("should to...").', 'Setelah modal verb (can, could, will, would, should, must, may, might), kata kerja selalu kembali ke bentuk dasar TANPA "to" dan TANPA "-s". (Pengecualian khusus adalah "have to" dan "ought to").', ['You ought to practice daily.', 'We must stay consistent.'], ['prompt' => 'Which sentence is grammatically accurate?', 'options' => ['She can speaks English fluently.', 'She can speak English fluently.', 'She can to speak English fluently.', 'She could spoke clearly.'], 'correct_index' => 1, 'explanation_id' => 'Setelah modal "can", kata kerja selalu berbentuk dasar ("speak").'], 'A2', 8],
            ['question_formation', 'Menyusun Kalimat Tanya dengan Do / Does / Did / Auxiliary', 'Question Formation & Word Order', 'Where you are going tonight? / Why you didn’t reply?', 'Where are you going tonight? / Why didn’t you reply?', 'Dalam percakapan Indonesia, kalimat tanya sering hanya memindahkan kata tanya tanpa membalik urutan kata kerja.', 'Pada kalimat tanya Bahasa Inggris, kata bantu (am/is/are, do/does/did, can/will) selalu pindah ke SEBELUM subjek: "Where ARE you going?" atau "Why DIDN’T you reply?".', ['What time does the café close?', 'How did you figure that out?'], ['prompt' => 'Select the natural question:', 'options' => ['Do you know where is the gate?', 'Do you know where the gate is?', 'Where the gate is?', 'Is where the gate?'], 'correct_index' => 1, 'explanation_id' => 'Pertanyaan tidak langsung ("Do you know...") menjaga urutan subjek + verb di klausa kedua: "where the gate is".'], 'B1', 9],
            ['pronunciation', 'Perbedaan Pelafalan P/F/V, TH, & Silent Letters', 'Indonesian-English Pronunciation Pitfalls', 'Membaca "comfortable" sebagai "com-for-tay-bel" atau "vegetable" 4 suku kata.', 'comf-ter-bul (/ˈkʌmftəbəl/) & veg-tuh-bul (/ˈvedʒtəbəl/)', 'Bahasa Indonesia bersifat fonetik (dibaca sesuai tulisan), sehingga huruf tertulis cenderung diucapkan penuh.', 'Banyak kata Inggris memiliki suku kata yang menyatu ("silent syllables") atau konsonan lembut seperti /v/ dan /f/ yang perlu dibedakan ("very" vs "ferry").', ['often (/ˈɒfən/ or /ˈɔːftən/)', 'receipt (/rɪˈsiːt/ - silent p)'], ['prompt' => 'Which letter is silent in "receipt" and "psychology"?', 'options' => ['r', 'p', 't', 'c'], 'correct_index' => 1, 'explanation_id' => 'Huruf "p" pada "receipt" dan "psychology" tidak dibaca (/rɪˈsiːt/).'], 'B1', 10],
            ['translation_mistakes', 'Kesalahan Terjemahan Langsung Indonesia -> Inggris', 'Direct Indonesian-to-English Translation Traps', 'Today is very hot, I am boring, and my phone is lowbat.', 'It’s very hot today, I’m bored, and my phone is almost dead / low on battery.', 'Penerjemahan kata per kata ("saya membosankan" vs "saya merasa bosan"; "today is hot").', 'Gunakan "I’m bored" (merasa bosan) bukan "I’m boring" (membosankan orang lain); gunakan "It’s hot today" untuk cuaca, dan "My battery is low / almost dead" (bukan "lowbat").', ['I’m running low on battery.', 'Thank you in advance / Beforehand (avoid "Thank you before").'], ['prompt' => 'What is the natural way to say "Terima kasih sebelumnya" in an email?', 'options' => ['Thank you before.', 'Thank you in advance.', 'Thanks previously.', 'Thank you front.'], 'correct_index' => 1, 'explanation_id' => 'Ungkapan yang tepat adalah "Thank you in advance" atau "Thanks so much for your help".'], 'A2', 11],
            ['false_friends', 'False Friends & Kosakata yang Sering Tertukar', 'False Friends & Confusing Word Pairs', 'Please follow our meeting & open your shoes.', 'Please join our meeting & take off your shoes.', 'Kemiripan kata seperti "follow/join", "open/take off", atau kata serapan seperti "eventually" vs "eventual".', 'Bahasa Inggris membedakan "take off" (melepas pakaian/sepatu), "turn on/off" (menyalakan/mematikan alat, bukan open/close), dan "borrow vs lend" (meminjam vs meminjami).', ['Could I borrow your pen? / Could you lend me your pen?', 'Please turn off the light.'], ['prompt' => 'Your partner left the AC on. What do you naturally say?', 'options' => ['Please close the AC.', 'Please turn off the AC.', 'Please off the AC.', 'Please kill the AC.'], 'correct_index' => 1, 'explanation_id' => 'Alat elektronik memakai "turn on" / "turn off", bukan "open/close".'], 'B1', 12],
            ['natural_construction', 'Menyusun Kalimat Inggris yang Ringkas & Alami', 'Natural English Sentence Construction', 'In my opinion I think that maybe this lesson is very good for us to improve.', 'I think this lesson is really helpful for improving our fluency.', 'Mengulang penanda opini ("in my opinion I think") dan kalimat terlalu berputar.', 'Bahasa Inggris modern menghargai kalimat aktif, ringkas, dan jelas. Pilih salah satu pembuka ("I think..." atau "In my view..."), lalu fokus pada kata kerja utama yang kuat.', ['This exercise really helped me sound more natural.', 'Let’s practice this pattern for five minutes.'], ['prompt' => 'Which sentence sounds cleanest and most natural?', 'options' => ['In my opinion, I think according to me it is good.', 'I think this approach works really well.', 'Me opinion is that works well good.', 'By my thinking it is goodly working.'], 'correct_index' => 1, 'explanation_id' => 'Ringkas, jelas, dan menghindari pengulangan frasa opini ganda.'], 'B2', 13],
        ];

        foreach ($items as [$slug, $titleId, $titleEn, $mistake, $correct, $why, $explId, $alts, $pq, $cefr, $order]) {
            IndonesianChallenge::updateOrCreate(
                ['topic_slug' => $slug],
                [
                    'title_id' => $titleId,
                    'title_en' => $titleEn,
                    'common_mistake' => $mistake,
                    'correct_expression' => $correct,
                    'why_it_happens_id' => $why,
                    'indonesian_explanation' => $explId,
                    'natural_alternatives_json' => $alts,
                    'practice_question_json' => $pq,
                    'cefr_level' => $cefr,
                    'sort_order' => $order,
                ]
            );
        }
    }

    private function seedConversationScenarios(): void
    {
        $scenarios = [
            ['meeting_new_people', 'Berkenalan dengan Orang Baru', 'Meeting New People', 'Claire', 'Teman Komunitas Bahasa', 'Berlatih memulai percakapan hangat saat baru pertama kali bertemu.', 'Hey there! I don’t think we’ve met yet — I’m Claire!', 'Good evening. I don’t believe we have been introduced yet — I am Claire.', 'Hi there! Don’t think we’ve met before — I’m Claire!', 'Good evening. I don’t believe we have met — I’m Claire.', ['Sapa balik dan sebutkan nama', 'Ceritakan minat/asal secara singkat', 'Ajukan 1 pertanyaan balik agar obrolan berlanjut'], ['Nice to meet you!', 'What brings you here today?', 'I’m currently practicing my English.'], 1],
            ['talking_with_friends', 'Mengobrol Santai dengan Teman', 'Talking With Friends', 'Leo', 'Sahabat Nongkrong', 'Berbagi cerita akhir pekan, rencana nonton, dan bercanda santai.', 'Yo! What have you been up to all week?', 'Hello! How has your week been going so far?', 'Alright mate? What have you been up to this week?', 'Hello! It’s lovely to catch up — how has your week been?', ['Ceritakan aktivitas minggu ini', 'Tanggapi ajakan teman dengan alami', 'Gunakan ekspresi antusias atau santai'], ['Not much, mostly working and studying!', 'I’m down for Friday!', 'No way, really?'], 2],
            ['talking_to_partner', 'Mengobrol Hangat dengan Pasangan', 'Talking to a Partner', 'Rina / Arlo', 'Partner Belajar', 'Berlatih kalimat perhatian, apresiasi, dan diskusi rencana berdua dalam Bahasa Inggris.', 'Hey love, how was your day? Ready for our 10-minute English chat?', 'Good evening, my dear. How did your day unfold?', 'Hey sweetheart, how was your day? Fancy a quick English catch-up?', 'Good evening, darling. How was your day today?', ['Tanya kabar pasangan dengan hangat', 'Apresiasi usaha atau cerita pasangan', 'Usulkan rencana sederhana untuk akhir pekan'], ['How was your day?', 'I’m proud of you!', 'Want to grab dinner later?'], 3],
            ['ordering_food', 'Memesan Makanan & Minuman', 'Ordering Food', 'Sam', 'Pelayan Restoran / Kafe', 'Memesan menu, menanyakan bahan alergi, dan meminta bon dengan sopan.', 'Hey welcome in! What can I get started for you today?', 'Good evening and welcome. May I take your order?', 'Hiya! What can I get for you today?', 'Good evening. Are you ready to order?', ['Pesan makanan dan minuman dengan sopan', 'Tanyakan atau sebutkan preferensi (mis. less sugar / no nuts)', 'Minta tagihan dengan istilah US/UK yang sesuai'], ['Could I get..., please?', 'Does this contain nuts?', 'Could we have the check / bill?'], 4],
            ['traveling', 'Perjalanan & Menanya Arah Kota', 'Traveling & Getting Around', 'Maya', 'Warga Lokal Ramah', 'Bertanya arah transportasi umum, jam buka tempat wisata, dan saran lokal.', 'Hey! Need a hand figuring out which train to take?', 'Excuse me, may I help you with directions?', 'Hi there! Looking for the right bus or tube stop?', 'Pardon me, might I assist you with your route?', ['Tanyakan arah tujuan secara jelas', 'Konfirmasi waktu tempuh atau halte transit', 'Ucapkan terima kasih dengan ramah'], ['How do I get to...?', 'Is it within walking distance?', 'Appreciate the help!'], 5],
            ['airport', 'Percakapan Bandara & Check-In', 'Airport Conversations', 'Maya', 'Petugas Maskapai Bandara', 'Check-in bagasi, pilih kursi, dan konfirmasi gerbang keberangkatan.', 'Hi there! Ready to check in? Passport and confirmation, please.', 'Good morning. May I see your passport and booking reference, please?', 'Hello! Checking in for London? Could I pop your passport through?', 'Good morning. May I take your passport and flight details, please?', ['Serahkan paspor secara sopan', 'Sampaikan preferensi kursi (aisle/window)', 'Konfirmasi nomor gerbang (gate) dan waktu boarding'], ['Window seat, please.', 'Which gate does boarding start at?', 'Here is my carry-on bag.'], 6],
            ['hotel_checkin', 'Check-In & Layanan Hotel', 'Hotel Check-In', 'Oliver', 'Resepsionis Hotel', 'Konfirmasi reservasi kamar, jam sarapan, Wi-Fi, dan permintaan bantal tambahan.', 'Welcome to Meadow Suites! Checking in today?', 'Good afternoon and welcome to Meadow Suites. Do you have a reservation?', 'Afternoon! Checking in with us today?', 'Good afternoon. Welcome to Meadow Suites. May I take your name?', ['Konfirmasi nama reservasi kamar', 'Tanyakan fasilitas (sarapan/Wi-Fi)', 'Ajukan satu permintaan sopan'], ['I have a reservation under...', 'What time is breakfast served?', 'Could we ask for an extra towel?'], 7],
            ['shopping', 'Belanja & Bertanya Ukuran/Harga', 'Shopping', 'Nadia', 'Staf Butik', 'Menanyakan ukuran, warna lain, harga diskon, serta mencoba barang.', 'Hey! Let me know if you want to try another size.', 'Hello. Please let me know if I may assist you with any sizes.', 'Hiya! Shout if you need another size from the stockroom.', 'Good afternoon. Do let me know if you’d like to try anything on.', ['Tanyakan ukuran atau warna berbeda', 'Tanyakan letak kamar pas / harga promo', 'Putuskan apakah membeli atau melihat dulu'], ['Do you have this in medium?', 'Where is the fitting room?', 'I’m just browsing for now, thanks!'], 8],
            ['university', 'Diskusi Kampus & Akademik', 'University & Campus Life', 'Prof. Bennett', 'Dosen Pembimbing', 'Berdiskusi topik tugas, meminta klarifikasi tenggat, dan memberi ide kelas.', 'Hey, swing on in! Questions about Friday’s paper?', 'Good afternoon. How may I help you regarding your coursework?', 'Come on in! Any thoughts on Friday’s essay?', 'Good afternoon. Please have a seat — how is the dissertation progressing?', ['Jelaskan bagian tugas yang sedang dikerjakan', 'Ajukan pertanyaan spesifik dengan sopan', 'Konfirmasi langkah revisi berikutnya'], ['Could you clarify the word limit?', 'I was wondering if I could focus on...', 'Thank you for your guidance.'], 9],
            ['job_interview', 'Wawancara Kerja', 'Job Interview', 'Elena', 'Manajer Rekrutmen', 'Memperkenalkan latar belakang, menjelaskan kekuatan, dan menjawab pertanyaan perilaku.', 'Great to meet you! Want to kick things off by telling me a bit about yourself?', 'Thank you for coming in today. Could you please start by summarizing your background?', 'Lovely to meet you! Shall we start with a bit about your background?', 'Thank you for joining us today. Perhaps you could walk us through your experience.', ['Jelaskan pengalaman relevan dengan ringkas', 'Berikan contoh pencapaian nyata', 'Ajukan 1 pertanyaan balik untuk pewawancara'], ['In my previous role, I led...', 'One challenge I solved was...', 'What does success look like in the first 90 days?'], 10],
            ['workplace_meetings', 'Rapat Tim di Tempat Kerja', 'Workplace Meetings', 'Marcus', 'Lead Produk', 'Memberi update progres, menyampaikan kendala, dan menyepakati langkah lanjut.', 'Alright team, quick round-the-table — how’s your track looking?', 'Good morning everyone. Let us begin with brief status updates.', 'Morning all — how’s everyone getting on with this sprint?', 'Good morning, team. Shall we review our milestones for the week?', ['Sampaikan progres kerja saat ini', 'Sebutkan kendala secara objektif', 'Tawarkan atau konfirmasi tenggat'], ['We’re on track for...', 'One blocker we spotted is...', 'I’ll follow up after the call.'], 11],
            ['phone_calls', 'Panggilan Telepon & Janji Temu', 'Phone Calls', 'Hannah', 'Koordinator Klinik / Layanan', 'Mengatasi suara putus-putus, menjadwalkan ulang janji, dan mengeja nama lewat telepon.', 'Hi, you’ve reached BrightCare Dental! How can I help today?', 'Good morning, BrightCare Dental. To whom am I speaking, please?', 'Hello, BrightCare Surgery speaking, how may I help?', 'Good morning, BrightCare Practice. How may I be of assistance?', ['Sebutkan tujuan panggilan telepon dengan jelas', 'Minta pengulangan dengan sopan jika kurang jelas', 'Konfirmasi ulang tanggal dan jam'], ['Sorry, you broke up for a second — could you repeat that?', 'Could we reschedule to Thursday?', 'Yes, let me spell that for you.'], 12],
            ['online_conversations', 'Obrolan Online & Pesan Teks', 'Online Conversations & Chat', 'Jules', 'Teman Komunitas Global', 'Berbalas chat dengan alami, memahami singkatan umum tanpa salah paham nada.', 'Hey!! Just saw your message — what are you working on today?', 'Hello! Thank you for messaging. How can we collaborate today?', 'Heya! Just spotted your ping — what are you up to?', 'Hello there! Thanks for reaching out. How have things been?', ['Balas pesan dengan ramah dan jelas', 'Tanyakan klarifikasi jika ada ungkapan/slang baru', 'Akhiri chat dengan hangat'], ['No rush at all!', 'What do you mean by that phrase?', 'Catch you later!'], 13],
            ['expressing_opinions', 'Menyampaikan Pendapat Secara Jelas', 'Expressing Opinions', 'Devon', 'Moderator Diskusi', 'Mengemukakan pendapat dengan alasan pendukung yang logis dan alami.', 'So what’s your honest take on working remotely full-time?', 'In your considered view, what are the primary merits of remote work?', 'What’s your honest view on working from home?', 'Might I ask your perspective on hybrid versus remote arrangements?', ['Nyatakan pendapat pribadi dengan jelas', 'Berikan minimal satu alasan atau contoh', 'Ajak lawan bicara menanggapi'], ['From my experience...', 'The main reason is...', 'How do you see it?'], 14],
            ['disagreeing_politely', 'Tidak Setuju dengan Sopan', 'Disagreeing Politely', 'Sofia', 'Rekan Diskusi', 'Menyatakan pandangan berbeda tanpa terdengar kasar atau konfrontatif.', 'I really think we should skip grammar completely and only memorize movies!', 'I strongly believe skipping structured fundamentals is the optimal route.', 'Honestly, I reckon skipping grammar rules altogether is way faster!', 'I remain convinced that bypassing foundational grammar is preferable.', ['Akui niat baik dari pendapat lawan bicara', 'Sampaikan pandangan berbeda secara sopan', 'Usulkan jalan tengah yang seimbang'], ['I see where you’re coming from, though...', 'That’s an interesting angle, however...', 'Maybe combining both works best.'], 15],
            ['telling_stories', 'Bercerita Pengalaman Menarik', 'Telling Stories', 'Liam', 'Teman Pendengar', 'Menceritakan pengalaman lucu atau tak terlupakan dengan alur awal-tengah-akhir.', 'No way! You’ve got to tell me what happened during your trip!', 'I would love to hear the full story of your recent trip.', 'Go on then — tell me the whole story from the start!', 'Do tell me how your journey unfolded — I’m all ears.', ['Buka cerita dengan konteks waktu & tempat', 'Pakai kata sambung alur ("Suddenly...", "Turns out...")', 'Tutup dengan kesan akhir'], ['Wait until you hear what happened next...', 'Long story short...', 'Looking back, it was hilarious!'], 16],
            ['asking_for_help', 'Meminta Bantuan dalam Berbagai Situasi', 'Asking for Help', 'Kevin', 'Tetangga / Rekan', 'Menyesuaikan pilihan kata saat meminta tolong dalam situasi kasual vs profesional.', 'Hey, you look stuck! Need a quick hand with something?', 'Pardon me, do you require assistance with anything today?', 'Alright? You look like you could use a hand!', 'Excuse me, may I be of assistance to you?', ['Jelaskan bantuan yang dibutuhkan dengan sopan', 'Sesuaikan tingkat formalitas dengan situasi', 'Ucapkan apresiasi tulus setelah dibantu'], ['Could you give me a quick hand with...?', 'Would you mind helping me check this?', 'Thanks so much — really appreciate it!'], 17],
        ];

        foreach ($scenarios as $s) {
            ConversationScenario::updateOrCreate(
                ['slug' => $s[0]],
                [
                    'title_id' => $s[1],
                    'title_en' => $s[2],
                    'partner_name' => $s[3],
                    'partner_role_id' => $s[4],
                    'description_id' => $s[5],
                    'opening_line_us_casual' => $s[6],
                    'opening_line_us_formal' => $s[7],
                    'opening_line_uk_casual' => $s[8],
                    'opening_line_uk_formal' => $s[9],
                    'objectives_id_json' => $s[10],
                    'useful_phrases_json' => $s[11],
                    'sort_order' => $s[12],
                    'is_active' => true,
                ]
            );
        }
    }

    private function enrichExistingDataSafely(): void
    {
        // Set Indonesian-first defaults ONLY if still on starter generic 'en'
        UserPreference::where('locale', 'en')->update(['locale' => 'id']);
        UserPreference::whereNull('ui_language')->update(['ui_language' => 'id']);
        UserPreference::whereNull('english_variety')->update(['english_variety' => 'both']);
        UserProfile::whereNull('native_language')->update([
            'native_language' => 'Bahasa Indonesia',
            'country_code' => 'ID',
        ]);

        // Enrich existing questions with Indonesian explanations & translations safely
        $translations = [
            'sentence_arrangement' => [
                'trans' => 'Susun kata menjadi kalimat Bahasa Inggris yang runtut dan alami.',
                'expl' => 'Perhatikan urutan Subjek + Kata Kerja + Objek/Keterangan agar makna kalimat utuh.',
                'alts' => ['Check word order carefully.', 'Notice subject before verb placement.'],
            ],
            'grammar_correction' => [
                'trans' => 'Temukan dan perbaiki kesalahan tata bahasa dalam kalimat ini.',
                'expl' => 'Periksa kesesuaian subjek-kata kerja (subject-verb agreement), tenses, atau kata depan.',
                'alts' => ['Double-check time markers and verb form.'],
            ],
            'speaking' => [
                'trans' => 'Ucapkan kalimat Bahasa Inggris ini dengan jelas dan alami.',
                'expl' => 'Fokus pada kejelasan kata inti, intonasi sopan, dan ritme kalimat.',
                'alts' => ['Speak slowly and clearly if needed — text fallback is always supported.'],
            ],
            'listening' => [
                'trans' => 'Dengarkan rekaman audio dan tangkap informasi utamanya.',
                'expl' => 'Perhatikan kata kunci serta penekanan suara pembicara.',
                'alts' => ['Replay the audio as many times as helpful.'],
            ],
        ];

        Question::whereNull('indonesian_explanation')
            ->chunkById(50, function ($questions) use ($translations) {
                foreach ($questions as $q) {
                    $meta = $translations[$q->mode] ?? [
                        'trans' => 'Pilih jawaban Bahasa Inggris yang paling tepat sesuai konteks kalimat.',
                        'expl' => $q->explanation ?: 'Perhatikan konteks kalimat, tenses, dan pilihan kosakata yang paling alami.',
                        'alts' => ['Review this pattern inside the CEFR or Indonesian Challenges module.'],
                    ];

                    $cefr = $q->cefr_level ?? match ($q->language_level) {
                        'beginner' => 'A1',
                        'elementary' => 'A2',
                        'upper_intermediate' => 'B2',
                        'advanced' => 'C1',
                        default => 'B1',
                    };

                    $q->update([
                        'cefr_level' => $cefr,
                        'indonesian_translation' => $q->indonesian_translation ?: ($q->context_sentence ? $meta['trans'] : $meta['trans']),
                        'indonesian_explanation' => $q->indonesian_explanation ?: ($q->explanation ? "{$meta['expl']} ({$q->explanation})" : $meta['expl']),
                        'natural_alternatives_json' => $q->natural_alternatives_json ?: $meta['alts'],
                        'english_variety' => $q->english_variety ?: 'both',
                        'register_level' => $q->register_level ?: 'neutral',
                    ]);
                }
            });
    }
}
