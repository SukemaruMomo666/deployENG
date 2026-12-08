<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;

class ExtendedQuestionBankSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            'vocabulary' => Category::where('slug', 'vocabulary')->firstOrFail()->id,
            'grammar' => Category::where('slug', 'grammar')->firstOrFail()->id,
            'idioms' => Category::where('slug', 'idioms')->firstOrFail()->id,
            'real-world' => Category::where('slug', 'real-world')->firstOrFail()->id,
        ];

        $xpFor = fn (string $level): int => match ($level) {
            'advanced', 'upper_intermediate' => 30,
            'intermediate' => 25,
            default => 20,
        };

        $diffFor = fn (string $level): string => match ($level) {
            'beginner', 'elementary' => 'easy',
            'upper_intermediate', 'advanced' => 'hard',
            default => 'medium',
        };

        // 1. Multiple Choice & Vocabulary & Timed (60 items -> [cat, mode, level, prompt, ctx, opts, ansIdx, expEn, idTrans, idExp, alts])
        $choiceSpecs = [
            // --- MULTIPLE CHOICE (18) ---
            ['grammar', 'multiple_choice', 'beginner', 'Choose the correct form of "to be" for "they":', 'They ____ excited for the English trip tomorrow.', ['are', 'is', 'am', 'be'], 0, 'Plural subject "they" always takes "are".', 'Mereka bersemangat untuk perjalanan bahasa Inggris besok.', 'Subjek jamak "they" selalu memakai "are", bukan "is" atau "am".', ['They’re really excited!']],
            ['grammar', 'multiple_choice', 'beginner', 'Pick the right possessive adjective:', 'Arlo always cleans ____ desk before studying.', ['his', 'him', 'he', 'they'], 0, 'Use "his" before a noun ("his desk").', 'Arlo selalu membersihkan mejanya sebelum belajar.', 'Kata ganti milik sebelum kata benda ("desk") untuk laki-laki adalah "his".', ['Arlo tidies up his desk']],
            ['vocabulary', 'multiple_choice', 'beginner', 'Which word means the opposite of "noisy"?', 'The library is very ____ in the morning.', ['quiet', 'crowded', 'bright', 'heavy'], 0, '"Quiet" is the opposite of "noisy".', 'Perpustakaan sangat tenang di pagi hari.', 'Lawan kata dari "noisy" (berisik) adalah "quiet" (tenang).', ['peaceful', 'calm']],
            ['real-world', 'multiple_choice', 'beginner', 'How do you politely ask for the bill in a restaurant?', 'Excuse me, ____', ['could we have the bill, please?', 'give me money paper now.', 'pay for us please.', 'where is my food bill?'], 0, '"Could we have the bill, please?" is polite and natural.', 'Permisi, bolehkah kami minta tagihannya?', 'Gunakan "Could we have..." agar terdengar sopan kepada pelayan.', ['Could we get the check, please?']],
            ['grammar', 'multiple_choice', 'elementary', 'Choose the correct past simple verb:', 'Yesterday, I ____ a helpful podcast on my commute.', ['listened to', 'listen to', 'listening', 'am listening'], 0, '"Yesterday" requires past simple "listened to".', 'Kemarin saya mendengarkan podcast yang bermanfaat saat perjalanan.', 'Keterangan waktu "yesterday" memakai past simple ("listened to").', ['I caught a great podcast yesterday']],
            ['grammar', 'multiple_choice', 'elementary', 'Pick the right quantifier for countable nouns:', 'There are ____ interesting books on the shelf.', ['several', 'much', 'a little', 'less'], 0, '"Books" is countable plural, so use "several".', 'Ada beberapa buku menarik di rak.', '"Books" dapat dihitung (countable), jadi gunakan "several", bukan "much".', ['a few', 'quite a few']],
            ['vocabulary', 'multiple_choice', 'elementary', 'Choose the closest synonym for "reliable":', 'Nadia is a ____ teammate who meets every deadline.', ['dependable', 'careless', 'nervous', 'stubborn'], 0, '"Dependable" means trustworthy and reliable.', 'Nadia adalah rekan tim yang dapat diandalkan dan selalu tepat waktu.', '"Reliable" dan "dependable" sama-sama berarti dapat diandalkan.', ['trustworthy']],
            ['real-world', 'multiple_choice', 'elementary', 'Which phrase fits when checking into a hotel?', 'Good afternoon! I have a ____ under the name Budi.', ['reservation', 'prescription', 'destination', 'invitation'], 0, 'Hotels use "reservation" or "booking".', 'Selamat siang! Saya punya reservasi atas nama Budi.', 'Di hotel gunakan "reservation" (pemesanan kamar).', ['I have a booking under Budi']],
            ['grammar', 'multiple_choice', 'intermediate', 'Choose the correct present perfect form:', 'We ____ in Jakarta since 2022.', ['have lived', 'are living', 'lived', 'live'], 0, 'Use present perfect ("have lived") with "since" + starting point.', 'Kami sudah tinggal di Jakarta sejak 2022.', 'Karena masih berlangsung hingga sekarang dengan "since", pakai "have lived".', ['We’ve lived here since 2022']],
            ['grammar', 'multiple_choice', 'intermediate', 'Select the natural relative pronoun for a place:', 'That is the cozy cafe ____ we practiced speaking last week.', ['where', 'which', 'who', 'whom'], 0, 'Use "where" for locations where an action happens.', 'Itu adalah kafe nyaman tempat kita berlatih bicara minggu lalu.', 'Gunakan "where" untuk merujuk tempat terjadinya suatu kegiatan.', ['the cafe that we practiced at']],
            ['idioms', 'multiple_choice', 'intermediate', 'What does "hit the nail on the head" mean?', 'You hit the nail on the head with that summary!', ['Describe something accurately', 'Break a tool', 'Start an argument', 'Work overtime'], 0, '"Hit the nail on the head" means being completely accurate.', 'Ringkasanmu tepat sasaran!', 'Idiom ini berarti menebak atau menjelaskan sesuatu dengan sangat tepat.', ['spot on']],
            ['real-world', 'multiple_choice', 'intermediate', 'What is a polite way to disagree in a meeting?', 'I see your point; ____, we should check the budget first.', ['however', 'wrongly', 'nevermore', 'instead of'], 0, '"I see your point; however,..." keeps disagreement respectful.', 'Saya paham maksud Anda; namun, sebaiknya kita cek anggaran dulu.', 'Awali dengan mengakui pendapat lawan bicara lalu gunakan "however".', ['That makes sense, though...']],
            ['grammar', 'multiple_choice', 'upper_intermediate', 'Pick the correct third conditional sentence:', 'If they had left earlier, they ____ the flight.', ['would have caught', 'will catch', 'would catch', 'caught'], 0, 'Third conditional uses "If + past perfect, ... would have + past participle".', 'Seandainya mereka berangkat lebih awal, mereka pasti terkejar pesawatnya.', 'Pengandaian masa lalu (third conditional) memakai "would have + V3".', ['They’d have made the flight']],
            ['vocabulary', 'multiple_choice', 'upper_intermediate', 'Which collocation sounds most natural in business English?', 'Let us ____ a brief meeting to align on next steps.', ['schedule', 'do', 'create', 'invent'], 0, 'Natural collocations use "schedule/set up a meeting".', 'Mari jadwalkan rapat singkat untuk menyelaraskan langkah berikutnya.', 'Dalam bahasa Inggris profesional, rapat dipasangkan dengan "schedule" atau "hold".', ['set up a quick meeting']],
            ['idioms', 'multiple_choice', 'upper_intermediate', 'What does "play it by ear" mean?', 'We have no strict agenda yet, so let’s play it by ear.', ['Decide as the situation develops', 'Practice music without notes', 'Ignore everyone', 'Cancel early'], 0, '"Play it by ear" means staying flexible instead of following a rigid plan.', 'Kita belum punya jadwal kaku, jadi lihat situasi nanti saja.', 'Idiom ini berarti bertindak fleksibel menyesuaikan keadaan.', ['go with the flow']],
            ['grammar', 'multiple_choice', 'advanced', 'Select the sentence with correct subjunctive mood:', 'The committee recommended that every applicant ____ a portfolio.', ['submit', 'submits', 'submitted', 'will submit'], 0, 'After verbs like "recommend/insist + that", formal English uses bare infinitive ("submit").', 'Komite merekomendasikan agar setiap pelamar mengumpulkan portofolio.', 'Subjunctive formal setelah "recommend that" memakai kata kerja dasar tanpa "-s".', ['should submit']],
            ['vocabulary', 'multiple_choice', 'advanced', 'Which word best completes this nuanced sentence?', 'Her explanation was so ____ that even beginners grasped the concept.', ['lucid', 'ambiguous', 'obscure', 'mundane'], 0, '"Lucid" means crystal clear and easy to understand.', 'Penjelasannya sangat jernih sehingga pemula pun langsung paham.', '"Lucid" berarti sangat jelas dan mudah dipahami.', ['crystal clear']],
            ['real-world', 'multiple_choice', 'advanced', 'Pick the most diplomatic email closing when requesting action:', 'I would appreciate it if you ____ confirm by Friday.', ['could', 'must', 'have to', 'are going to'], 0, '"I would appreciate it if you could..." is polished and polite.', 'Saya akan sangat menghargai jika Anda dapat mengonfirmasi sebelum Jumat.', 'Bentuk "would appreciate it if you could..." jauh lebih sopan daripada perintah langsung.', ['Could you please confirm by Friday?']],

            // --- VOCABULARY MODE (18) ---
            ['vocabulary', 'vocabulary', 'beginner', 'Choose the right daily noun:', 'I always carry an ____ when the sky looks dark.', ['umbrella', 'envelope', 'armchair', 'elevator'], 0, 'An "umbrella" protects you from rain.', 'Saya selalu membawa payung saat langit terlihat mendung.', '"Umbrella" adalah payung.', ['raincoat']],
            ['vocabulary', 'vocabulary', 'beginner', 'Pick the natural verb for breakfast:', 'We usually ____ breakfast together at 7 a.m.', ['have', 'do', 'say', 'build'], 0, 'English uses "have breakfast" (not "do/make" when eating).', 'Kami biasanya sarapan bersama pukul 7 pagi.', 'Untuk makan pagi, gunakan "have breakfast" atau "eat breakfast".', ['eat breakfast']],
            ['vocabulary', 'vocabulary', 'beginner', 'Choose the word meaning "very tired":', 'After walking all afternoon, my legs felt ____.', ['exhausted', 'cheerful', 'fresh', 'polite'], 0, '"Exhausted" means extremely tired.', 'Setelah berjalan sepanjang sore, kakiku terasa sangat lelah.', '"Exhausted" adalah bentuk lebih kuat dari "tired".', ['worn out']],
            ['vocabulary', 'vocabulary', 'elementary', 'Pick the right adjective for weather:', 'It is quite ____ today, so bring a light jacket.', ['chilly', 'spicy', 'loud', 'crowded'], 0, '"Chilly" means noticeably cool/cold.', 'Hari ini cukup sejuk dingin, jadi bawalah jaket tipis.', '"Chilly" berarti agak dingin/sejuk menusuk.', ['breezy', 'cool']],
            ['vocabulary', 'vocabulary', 'elementary', 'Choose the right word for a travel bag:', 'Please place your ____ inside the overhead bin.', ['luggage', 'furniture', 'traffic', 'knowledge'], 0, '"Luggage" refers to travel bags/suitcases.', 'Silakan letakkan bagasi Anda di kompartemen atas.', '"Luggage" (atau "baggage") adalah barang bawaan perjalanan.', ['carry-on bag']],
            ['vocabulary', 'vocabulary', 'elementary', 'Select the verb that collocates with "a mistake":', 'Don’t worry if you ____ a mistake while speaking.', ['make', 'do', 'create', 'run'], 0, 'Always say "make a mistake", never "do a mistake".', 'Jangan khawatir jika kamu membuat kesalahan saat berbicara.', 'Kolokasi yang benar adalah "make a mistake", bukan "do a mistake".', ['slip up']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Pick the accurate verb for improving a skill:', 'Daily reading helps you ____ your English vocabulary.', ['expand', 'shrink', 'delay', 'ignore'], 0, '"Expand your vocabulary" means grow the words you know.', 'Membaca setiap hari membantumu memperluas kosakata bahasa Inggris.', '"Expand" berarti memperluas atau mengembangkan.', ['broaden', 'build up']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Choose the right word for "someone who works with you":', 'My ____ at the studio helped me rehearse my presentation.', ['colleague', 'passenger', 'neighbor', 'stranger'], 0, 'A "colleague" (or coworker) works in the same organization.', 'Rekan kerjaku di studio membantu latihan presentasiku.', '"Colleague" adalah rekan kerja profesional.', ['coworker']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Which adjective describes someone who adapts easily?', 'In a fast-moving team, being ____ is a huge strength.', ['flexible', 'rigid', 'fragile', 'distant'], 0, '"Flexible" describes adapting smoothly to change.', 'Dalam tim yang bergerak cepat, sikap fleksibel adalah kekuatan besar.', '"Flexible" berarti mudah menyesuaikan diri.', ['adaptable']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Pick the exact verb that pairs with "research":', 'The university will ____ research on bilingual learning.', ['conduct', 'make', 'invent', 'paint'], 0, 'Use "conduct research" or "do research".', 'Universitas akan melakukan penelitian tentang pembelajaran dwibahasa.', 'Penelitian memakai kata kerja "conduct" atau "carry out", bukan "make".', ['carry out']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Choose the precise adjective meaning "short-lived":', 'Trendy internet slang is often ____, fading within months.', ['ephemeral', 'permanent', 'essential', 'abundant'], 0, '"Ephemeral" means lasting for a very short time.', 'Slang internet yang tren sering kali berumur pendek dan memudar dalam hitungan bulan.', '"Ephemeral" berarti sementara/tidak bertahan lama.', ['fleeting', 'short-lived']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Pick the formal verb meaning "reduce the harm of":', 'Clear communication helps ____ misunderstandings in remote teams.', ['mitigate', 'amplify', 'provoke', 'neglect'], 0, '"Mitigate" means make a risk or problem less severe.', 'Komunikasi yang jelas membantu mengurangi kesalahpahaman di tim jarak jauh.', '"Mitigate" berarti meredam atau mengurangi dampak buruk.', ['alleviate', 'minimize']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Choose the right noun for a tough choice:', 'She faced a ____ between accepting the overseas offer or staying.', ['dilemma', 'celebration', 'routine', 'bargain'], 0, 'A "dilemma" is a difficult choice between two options.', 'Ia menghadapi dilema antara menerima tawaran luar negeri atau tetap tinggal.', '"Dilemma" adalah situasi sulit saat harus memilih dua opsi.', ['tough choice']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Which word describes an argument based on facts?', 'He presented a ____ case backed by clear data.', ['compelling', 'hollow', 'trivial', 'vague'], 0, '"Compelling" means convincing and persuasive.', 'Ia menyampaikan argumen kuat yang didukung data yang jelas.', '"Compelling" berarti sangat meyakinkan.', ['persuasive', 'convincing']],
            ['vocabulary', 'vocabulary', 'advanced', 'Select the C1 adjective meaning "present everywhere":', 'Smartphones have become ____ in modern city life.', ['ubiquitous', 'scarce', 'obsolete', 'clumsy'], 0, '"Ubiquitous" means found everywhere.', 'Ponsel pintar telah menjadi sesuatu yang ada di mana-mana dalam kehidupan kota modern.', '"Ubiquitous" berarti sangat umum dijumpai di mana saja.', ['omnipresent']],
            ['vocabulary', 'vocabulary', 'advanced', 'Pick the C1 verb meaning "verify with additional proof":', 'Witness reports ____ the timeline shown in the records.', ['corroborate', 'contradict', 'obscure', 'fabricate'], 0, '"Corroborate" means confirm or support with evidence.', 'Laporan saksi menguatkan lini masa yang tercatat dalam dokumen.', '"Corroborate" berarti memperkuat atau membenarkan dengan bukti.', ['substantiate']],
            ['vocabulary', 'vocabulary', 'advanced', 'Choose the closest synonym for "pragmatic":', 'Let us take a ____ approach that works within our timeline.', ['practical', 'idealistic', 'chaotic', 'reckless'], 0, '"Pragmatic" means realistic and focused on practical results.', 'Mari ambil pendekatan pragmatis yang realistis dengan tenggat kita.', '"Pragmatic" berarti praktis dan realistis.', ['realistic']],
            ['vocabulary', 'vocabulary', 'advanced', 'Which noun means "a sudden clear realization"?', 'Talking through the problem led to an unexpected ____.', ['epiphany', 'obstacle', 'monotony', 'ambiguity'], 0, 'An "epiphany" is a sudden moment of clarity or insight.', 'Membahas masalah itu memunculkan pencerahan yang tak terduga.', '"Epiphany" adalah momen pencerahan mendadak.', ['breakthrough']],

            // --- TIMED BLITZ (16) ---
            ['vocabulary', 'timed', 'beginner', 'Quick Pick! Opposite of "cheap":', 'That leather suitcase looks very ____.', ['expensive', 'tiny', 'sleepy', 'empty'], 0, '"Expensive" is the opposite of "cheap".', 'Koper kulit itu terlihat sangat mahal.', 'Lawan kata "cheap" (murah) adalah "expensive" (mahal).', ['pricey']],
            ['grammar', 'timed', 'beginner', 'Fast Grammar! Pick the right article:', 'She wants to adopt ____ adorable kitten.', ['an', 'a', 'the', 'two'], 0, 'Use "an" before vowel sound "adorable".', 'Ia ingin mengadopsi seekor anak kucing yang menggemaskan.', 'Karena "adorable" diawali bunyi vokal, pakai "an".', ['a cute kitten']],
            ['real-world', 'timed', 'beginner', 'Quick Reply! Someone says "Thank you so much!"', '____', ['You’re very welcome!', 'No thank you!', 'Yes, I am.', 'Good night!'], 0, '"You’re very welcome!" is the warmest response.', 'Sama-sama!', 'Balasan alami untuk ucapan terima kasih adalah "You’re welcome!".', ['My pleasure!']],
            ['vocabulary', 'timed', 'elementary', 'Speed Synonym! Closest to "begin":', 'The workshop will ____ at nine sharp.', ['commence', 'pause', 'vanish', 'borrow'], 0, '"Commence" is a synonym for "begin/start".', 'Lokakarya akan dimulai tepat pukul sembilan.', '"Commence" berarti memulai (lebih formal dari "start").', ['start', 'kick off']],
            ['grammar', 'timed', 'elementary', 'Fast Pick! Choose the right preposition of time:', 'Our online session starts ____ 8:00 p.m.', ['at', 'on', 'in', 'to'], 0, 'Exact clock times always use "at".', 'Sesi daring kita dimulai pukul 8 malam.', 'Jam yang spesifik selalu memakai preposisi "at".', ['at 8 o’clock']],
            ['idioms', 'timed', 'elementary', 'Quick Idiom! "Under the weather" means:', 'I’m feeling a bit under the weather today.', ['Slightly sick or unwell', 'Standing in the rain', 'Very excited', 'Lost outdoors'], 0, '"Under the weather" means feeling mildly ill.', 'Saya merasa agak kurang enak badan hari ini.', 'Idiom "under the weather" berarti sedang kurang sehat/meriang.', ['a bit off']],
            ['grammar', 'timed', 'intermediate', 'Speed Check! Pick the correct verb form:', 'Neither Leo nor his friends ____ ready yet.', ['are', 'is', 'was', 'has'], 0, 'With "neither...nor", the verb agrees with the closer noun ("friends" -> "are").', 'Baik Leo maupun teman-temannya belum siap.', 'Pada "neither...nor", kata kerja mengikuti subjek terdekat ("friends" = jamak -> "are").', ['aren’t ready']],
            ['vocabulary', 'timed', 'intermediate', 'Fast Collocation! Pair with "attention":', 'Please ____ close attention to the pronunciation.', ['pay', 'give', 'make', 'do'], 0, 'English always uses "pay attention".', 'Mohon perhatikan pelafalannya baik-baik.', 'Kolokasi wajibnya adalah "pay attention", bukan "give/make attention".', ['focus closely on']],
            ['idioms', 'timed', 'intermediate', 'Quick Idiom! "Cost an arm and a leg" means:', 'Concert tickets cost an arm and a leg!', ['Extremely expensive', 'Completely free', 'Easy to carry', 'Sold out fast'], 0, '"Cost an arm and a leg" means very expensive.', 'Tiket konser itu mahal sekali!', 'Idiom ini berarti harganya sangat mahal.', ['break the bank']],
            ['real-world', 'timed', 'intermediate', 'Fast Travel! What do you show at airport security?', 'Please have your ____ and ID ready.', ['boarding pass', 'menu card', 'library card', 'receipt'], 0, 'Passengers present a "boarding pass" and ID at airport security.', 'Mohon siapkan boarding pass dan kartu identitas Anda.', 'Di bandara, dokumen naik pesawat disebut "boarding pass".', ['ticket']],
            ['grammar', 'timed', 'upper_intermediate', 'Speed Grammar! Pick the right connector:', '____ her busy schedule, she never skips practice.', ['Despite', 'Although', 'Because', 'Unless'], 0, '"Despite" is followed by a noun phrase ("her busy schedule").', 'Meskipun jadwalnya padat, ia tak pernah melewatkan latihan.', '"Despite" diikuti frasa benda, sedangkan "Although" diikuti klausa lengkap.', ['In spite of']],
            ['vocabulary', 'timed', 'upper_intermediate', 'Fast Nuance! Pick the accurate verb:', 'Can you ____ the difference between "borrow" and "lend"?', ['tell', 'say', 'speak', 'talk'], 0, 'Use "tell the difference" in English.', 'Bisakah kamu membedakan antara "borrow" dan "lend"?', 'Ungkapan bakunya adalah "tell the difference".', ['spot the difference']],
            ['idioms', 'timed', 'upper_intermediate', 'Quick Idiom! "Bite the bullet" means:', 'I finally bit the bullet and booked my IELTS test.', ['Face a tough task bravely', 'Cancel everything', 'Eat quickly', 'Wait forever'], 0, '"Bite the bullet" means deciding to do something difficult you delayed.', 'Akhirnya saya memberanikan diri mendaftar tes IELTS.', 'Idiom ini berarti memutuskan menghadapi hal sulit yang sempat ditunda.', ['take the plunge']],
            ['grammar', 'timed', 'advanced', 'Speed Syntax! Choose the cleanest inversion:', 'Seldom ____ such clear progress in one month.', ['have I seen', 'I have seen', 'did I saw', 'saw I'], 0, 'Negative/restrictive adverbials like "Seldom" trigger auxiliary inversion.', 'Jarang sekali saya melihat kemajuan sejelas itu dalam sebulan.', 'Kata keterangan negatif di awal kalimat ("Seldom") membalikkan "have" sebelum "I".', ['Rarely have I witnessed']],
            ['vocabulary', 'timed', 'advanced', 'Fast Academic! Closest to "mitigate":', 'New guidelines aim to ____ communication delays.', ['alleviate', 'worsen', 'duplicate', 'ignore'], 0, '"Alleviate" reduces severity, similar to "mitigate".', 'Panduan baru bertujuan mengurangi keterlambatan komunikasi.', '"Alleviate" dan "mitigate" sama-sama berarti meringankan masalah.', ['ease', 'lessen']],
            ['real-world', 'timed', 'advanced', 'Speed Tone! Most diplomatic feedback phrase:', '____ we explore another angle for the opening slide?', ['Might I suggest', 'You must change', 'That slide is bad', 'Do it again'], 0, '"Might I suggest..." softens constructive feedback gracefully.', 'Bolehkah saya menyarankan agar kita mencoba sudut pandang lain untuk slide pembuka?', '"Might I suggest..." adalah cara paling diplomatis memberi masukan.', ['Perhaps we could consider']],
            // --- EXTRA INDONESIAN -> ENGLISH NATURAL FLUENCY (8) ---
            ['real-world', 'multiple_choice', 'beginner', 'How do you naturally say "Terima kasih sebelumnya" in an email?', 'Thanks ____ advance for your reply!', ['in', 'on', 'at', 'by'], 0, 'The fixed phrase is "Thanks in advance".', 'Terima kasih sebelumnya atas balasan Anda!', 'Ungkapan tetap bahasa Inggris untuk "terima kasih sebelumnya" adalah "Thanks in advance".', ['Thank you in advance']],
            ['grammar', 'multiple_choice', 'elementary', 'Fix the common "I am agree" mistake:', 'Which sentence is natural English?', ['I completely agree with your idea.', 'I am completely agree with your idea.', 'I am agreeing completely your idea.', 'I agree completely to your idea.'], 0, '"Agree" is a verb, so never place "am" before it.', 'Saya sepenuhnya setuju dengan idemu.', '"Agree" adalah kata kerja, jadi cukup "I agree", bukan "I am agree".', ['I couldn’t agree more!']],
            ['vocabulary', 'multiple_choice', 'elementary', 'Which word translates "ikut / bergabung" naturally in a hangout?', 'Hey, do you want to ____ us for lunch?', ['join', 'follow', 'enter', 'include'], 0, 'Use "join us" (not "follow us") when inviting someone.', 'Hei, apakah kamu mau ikut makan siang bersama kami?', 'Untuk mengajak teman bergabung, pakai "join us", bukan "follow us".', ['come along with us']],
            ['real-world', 'multiple_choice', 'intermediate', 'Choose the natural way to say "terserah kamu":', 'Where should we eat tonight? ____', ['It’s up to you!', 'Up to you lah!', 'Free to you!', 'Follow your mood!'], 0, '"It’s up to you" is warm and natural.', 'Terserah kamu saja!', 'Gunakan kalimat lengkap yang ramah seperti "It’s up to you" atau "I’m easy!".', ['Whatever you prefer!']],
            ['grammar', 'multiple_choice', 'intermediate', 'Which sentence correctly translates "Saya sudah menunggu sejak sejam lalu"?', 'Choose the natural English tense:', ['I have been waiting for an hour.', 'I am waiting since one hour.', 'I wait since an hour ago.', 'I waited for one hour already now.'], 0, 'Use present perfect continuous ("have been waiting for...") for duration until now.', 'Saya sudah menunggu selama satu jam.', 'Durasi yang masih berlanjut hingga sekarang memakai "have been waiting for + durasi".', ['I’ve been waiting an hour']],
            ['idioms', 'multiple_choice', 'upper_intermediate', 'What does "get the hang of something" mean?', 'At first phrasal verbs were tricky, but now I’m getting the hang of them.', ['Learn how to do something smoothly', 'Forget the rules completely', 'Give up halfway', 'Hang posters on the wall'], 0, '"Get the hang of" means starting to understand and feel comfortable.', 'Awalnya phrasal verb terasa sulit, tapi sekarang aku mulai terbiasa menguasainya.', '"Get the hang of..." berarti mulai paham dan luwes melakukannya.', ['pick it up']],
            ['vocabulary', 'multiple_choice', 'upper_intermediate', 'Pick the best way to say "jangan sungkan" to a guest:', 'Please ____ yourself at home!', ['make', 'feel', 'do', 'take'], 0, 'Say "Make yourself at home!" to welcome guests warmly.', 'Silakan anggap seperti rumah sendiri / jangan sungkan!', 'Ungkapan hangat untuk tamu adalah "Make yourself at home!".', ['Feel free to relax']],
            ['real-world', 'multiple_choice', 'advanced', 'Choose the most natural C1 transition to summarize:', '____, daily micro-practice outperforms occasional cramming.', ['In essence', 'To resume', 'In the resume', 'For the last'], 0, '"In essence" concisely summarizes the core takeaway.', 'Intinya, latihan singkat harian jauh lebih efektif daripada belajar kebut sesekali.', 'Hindari "to resume" (artinya melanjutkan); gunakan "In essence" atau "All in all".', ['All in all', 'To sum up']],
        ];

        foreach ($choiceSpecs as [$catSlug, $mode, $level, $prompt, $ctx, $opts, $idx, $expEn, $idTrans, $idExp, $alts]) {
            Question::firstOrCreate(
                ['mode' => $mode, 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => $mode,
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => $ctx,
                    'options_json' => $opts,
                    'correct_answer_json' => ['index' => $idx, 'value' => $opts[$idx]],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $idExp,
                    'natural_alternatives_json' => $alts,
                    'learning_objective' => "Master {$level} {$catSlug} accuracy.",
                    'time_limit_seconds' => $mode === 'timed' ? 18 : 30,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 2. True / False (14 items)
        $tfSpecs = [
            ['grammar', 'beginner', 'True or False: "She don’t like coffee" is grammatically correct.', 'She don’t like coffee in the morning.', false, 'Third-person singular "she" requires "doesn’t" ("She doesn’t like coffee").', 'Benar atau Salah: kalimat "She don’t like coffee" sudah tepat.', 'Subjek tunggal orang ketiga ("she") wajib memakai "doesn’t", bukan "don’t".'],
            ['grammar', 'beginner', 'True or False: Plural "children" does not need an "-s" at the end.', 'Three children are playing in the park.', true, '"Children" is already the irregular plural of "child".', 'Benar atau Salah: bentuk jamak "children" tidak perlu ditambah "-s".', '"Children" sudah jamak tidak beraturan; jangan tulis "childrens".'],
            ['vocabulary', 'beginner', 'True or False: "Library" means a place where you buy books.', 'I borrowed three novels from the library.', false, 'You borrow books from a "library" (perpustakaan) and buy them at a "bookstore" (toko buku).', 'Benar atau Salah: "library" artinya toko untuk membeli buku.', 'Hati-hati false friend! "Library" adalah perpustakaan, bukan toko buku ("bookstore").'],
            ['grammar', 'elementary', 'True or False: "Advice" is an uncountable noun in English.', 'Thank you for giving me such helpful advice.', true, '"Advice" has no plural "advices"; use "a piece of advice".', 'Benar atau Salah: kata "advice" tidak dapat dihitung (uncountable).', 'Jangan katakan "advices"; gunakan "some advice" atau "a piece of advice".'],
            ['grammar', 'elementary', 'True or False: Use "did" with past-tense verb ("Did you went?").', 'Did you went to Bandung last weekend?', false, 'After "Did", always use the base verb: "Did you go?".', 'Benar atau Salah: setelah "Did" tetap memakai verb-2 seperti "Did you went?".', 'Setelah "Did", kata kerja harus kembali ke bentuk dasar ("Did you go?").'],
            ['real-world', 'elementary', 'True or False: "Actually" means "sebenarnya/nyatanya", not "saat ini".', 'Actually, I prefer tea over coffee.', true, '"Actually" means "in fact/truth", whereas "saat ini" is "currently".', 'Benar atau Salah: "actually" berarti "sebenarnya", bukan "saat ini".', 'Banyak pembelajar Indonesia tertukar! Untuk "saat ini" gunakan "currently".'],
            ['grammar', 'intermediate', 'True or False: "Used to" describes a past habit that stopped.', 'I used to stay up late, but now I sleep at ten.', true, '"Used to + base verb" expresses past habits no longer true.', 'Benar atau Salah: "used to" dipakai untuk kebiasaan masa lalu yang sudah berhenti.', '"Used to" menggambarkan kebiasaan dulu yang sekarang tidak lagi dilakukan.'],
            ['grammar', 'intermediate', 'True or False: "Despite of the rain" is standard English.', 'Despite of the rain, we walked to the museum.', false, 'Never put "of" after "despite". Say "Despite the rain" or "In spite of the rain".', 'Benar atau Salah: "Despite of the rain" adalah susunan yang baku.', 'Jangan pernah pakai "of" setelah "despite". Yang benar: "Despite the rain".'],
            ['idioms', 'intermediate', 'True or False: "Break a leg" wishes someone good luck before performing.', 'Break a leg in your presentation tonight!', true, '"Break a leg" is a friendly theater idiom meaning "Good luck!".', 'Benar atau Salah: "break a leg" berarti mendoakan keberuntungan sebelum tampil.', 'Ungkapan unik ini sering dipakai sebelum pidato atau pertunjukan untuk bilang "Semoga sukses!".'],
            ['grammar', 'upper_intermediate', 'True or False: In "I wish I were taller", "were" is correct.', 'I wish I were fluent in three languages.', true, 'Formal hypothetical "wish" clauses accept "were" for all subjects.', 'Benar atau Salah: pada "I wish I were...", penggunaan "were" benar.', 'Dalam kalimat pengandaian "wish", "were" dipakai secara baku untuk semua subjek.'],
            ['vocabulary', 'upper_intermediate', 'True or False: "Eventually" means "akhirnya", not "seandainya/mungkin".', 'After months of practice, she eventually spoke effortlessly.', true, '"Eventually" means "in the end", not "possibly".', 'Benar atau Salah: "eventually" berarti "pada akhirnya", bukan "mungkin".', 'Jangan tertukar dengan bahasa lain; "eventually" = pada akhirnya.'],
            ['grammar', 'upper_intermediate', 'True or False: "Fewer" is used for uncountable nouns like "water".', 'Please drink fewer water during the race.', false, 'Use "less" with uncountable nouns ("less water") and "fewer" with countable nouns ("fewer bottles").', 'Benar atau Salah: "fewer" dipakai untuk benda tak terhitung seperti "water".', 'Gunakan "less" untuk uncountable ("less water") dan "fewer" untuk countable ("fewer cups").'],
            ['grammar', 'advanced', 'True or False: "Had I known earlier" omits "if" correctly.', 'Had I known earlier, I would have joined the call.', true, 'Inverted third conditionals drop "if" and place "Had" before the subject.', 'Benar atau Salah: "Had I known earlier" adalah bentuk inversi tanpa "if" yang benar.', 'Inversi formal menghilangkan "if" menjadi "Had I known...".'],
            ['real-world', 'advanced', 'True or False: "Kindly revert back" is preferred over "Please reply" in modern US/UK emails.', 'Kindly revert back to me at your earliest convenience.', false, 'Modern US and UK writing prefers concise "Please reply" or "Let me know".', 'Benar atau Salah: "Kindly revert back" adalah gaya email modern paling alami.', 'Penutur asli modern lebih sering memakai "Please let me know" atau "Please reply".'],
        ];

        foreach ($tfSpecs as [$catSlug, $level, $prompt, $ctx, $val, $expEn, $idTrans, $idExp]) {
            Question::firstOrCreate(
                ['mode' => 'true_false', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'true_false',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => $ctx,
                    'options_json' => ['True', 'False'],
                    'correct_answer_json' => ['value' => $val],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $idExp,
                    'learning_objective' => "Evaluate {$level} accuracy in {$catSlug}.",
                    'time_limit_seconds' => 22,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 3. Fill in the Blank (12 items)
        $fillSpecs = [
            ['grammar', 'beginner', 'Type the missing plural noun for "child":', 'Three ____ are reading in the garden.', ['children'], 'The irregular plural of "child" is "children".', 'Tiga anak sedang membaca di taman.', 'Bentuk jamak dari "child" adalah "children".'],
            ['grammar', 'beginner', 'Type the correct preposition ("in", "on", or "at"):', 'My English class starts ____ 9 a.m.', ['at'], 'Use "at" for exact clock times.', 'Kelas bahasa Inggrisku dimulai pukul 9 pagi.', 'Jam spesifik selalu memakai "at".'],
            ['vocabulary', 'elementary', 'Type the past tense of "go":', 'Last Sunday, we ____ to the botanical garden.', ['went'], 'The past simple of "go" is "went".', 'Minggu lalu kami pergi ke kebun raya.', 'Bentuk lampau (V2) dari "go" adalah "went".'],
            ['grammar', 'elementary', 'Type the missing possessive pronoun ("mine", "yours", etc.):', 'This notebook belongs to me — it is ____.', ['mine'], 'Use "mine" when no noun follows.', 'Buku catatan ini milikku — ini punyaku.', 'Kata ganti milik tanpa kata benda di belakangnya adalah "mine".'],
            ['grammar', 'intermediate', 'Complete the present perfect sentence with "since" or "for":', 'She has studied English ____ five years.', ['for'], 'Use "for" with a duration ("five years").', 'Ia sudah belajar bahasa Inggris selama lima tahun.', 'Durasi waktu ("five years") memakai "for", sedangkan titik awal memakai "since".'],
            ['vocabulary', 'intermediate', 'Type the missing verb ("make" or "do"):', 'Please ____ sure you double-check your spelling.', ['make'], 'Always say "make sure".', 'Pastikan kamu memeriksa ulang ejaanmu.', 'Ungkapan yang tepat adalah "make sure".'],
            ['grammar', 'intermediate', 'Complete the preposition after "interested":', 'I am very interested ____ learning British idioms.', ['in'], '"Interested" always pairs with "in".', 'Saya sangat tertarik mempelajari idiom Inggris.', 'Kata sifat "interested" berpasangan dengan preposisi "in".'],
            ['grammar', 'upper_intermediate', 'Complete the passive voice sentence:', 'The presentation slides were ____ by Maya yesterday.', ['prepared', 'created', 'designed', 'made'], 'Passive voice uses "were + past participle (prepared)".', 'Slide presentasi disiapkan oleh Maya kemarin.', 'Kalimat pasif lampau memakai "were + V3 (prepared)".'],
            ['vocabulary', 'upper_intermediate', 'Complete the phrasal verb meaning "cancel":', 'They decided to call ____ the outdoor picnic due to rain.', ['off'], '"Call off" means cancel.', 'Mereka memutuskan membatalkan piknik luar ruangan karena hujan.', '"Call off" berarti membatalkan.'],
            ['grammar', 'upper_intermediate', 'Complete the conditional ("had" or "have"):', 'If I ____ known you were waiting, I would have hurried.', ['had'], 'Third conditional uses "If + subject + had + V3".', 'Seandainya aku tahu kamu menunggu, aku pasti bergegas.', 'Pengandaian masa lalu memakai "If + had + V3".'],
            ['grammar', 'advanced', 'Complete the formal inversion clause:', 'Rarely ____ we seen such steady improvement.', ['have'], '"Rarely" at the start triggers auxiliary inversion ("Rarely have we seen").', 'Jarang sekali kami melihat peningkatan sekonsisten ini.', 'Adverbia negatif di awal kalimat membalikkan "have" sebelum subjek "we".'],
            ['vocabulary', 'advanced', 'Complete the academic preposition after "attributed":', 'Her fluency is largely attributed ____ daily speaking practice.', ['to'], '"Attributed" pairs with "to".', 'Kefasihannya sebagian besar disebabkan oleh latihan berbicara harian.', '"Attributed" selalu berpasangan dengan preposisi "to".'],
        ];

        foreach ($fillSpecs as [$catSlug, $level, $prompt, $ctx, $accepted, $expEn, $idTrans, $idExp]) {
            Question::firstOrCreate(
                ['mode' => 'fill_blank', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'fill_blank',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => $ctx,
                    'options_json' => null,
                    'correct_answer_json' => ['accepted' => $accepted],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $idExp,
                    'learning_objective' => "Recall accurate {$level} vocabulary and grammar.",
                    'time_limit_seconds' => 30,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 4. Grammar Correction (10 items)
        $correctionSpecs = [
            ['grammar', 'beginner', 'Fix the subject-verb agreement error:', 'He go to the library every morning.', ['He goes to the library every morning.', 'He goes to the library every morning'], 'Third-person singular "He" takes "goes".', 'Ia pergi ke perpustakaan setiap pagi.', 'Subjek "He" pada present simple wajib memakai "goes".'],
            ['grammar', 'beginner', 'Correct the missing verb "to be":', 'They very happy with the result.', ['They are very happy with the result.', 'They are very happy with the result', "They're very happy with the result."], 'English sentences require a linking verb ("are") before adjectives.', 'Mereka sangat senang dengan hasilnya.', 'Kalimat bahasa Inggris tidak boleh tanpa kata kerja bantu "are" sebelum kata sifat.'],
            ['grammar', 'elementary', 'Fix the past-tense double marking error:', 'Did she went to the airport on time?', ['Did she go to the airport on time?', 'Did she go to the airport on time'], 'Use base verb "go" after "Did".', 'Apakah ia pergi ke bandara tepat waktu?', 'Setelah "Did", kata kerja kembali ke bentuk dasar "go".'],
            ['grammar', 'elementary', 'Correct the uncountable noun error:', 'Could you give me some informations about the course?', ['Could you give me some information about the course?', 'Could you give me some information about the course'], '"Information" never takes "-s".', 'Bisakah Anda memberi saya beberapa informasi tentang kursusnya?', '"Information" adalah uncountable noun, jangan tambah "-s".'],
            ['grammar', 'intermediate', 'Fix the indirect question order:', 'Do you know where is the nearest subway station?', ['Do you know where the nearest subway station is?', 'Do you know where the nearest subway station is'], 'Keep subject before verb inside indirect questions.', 'Apakah Anda tahu di mana stasiun kereta bawah tanah terdekat?', 'Dalam kalimat tanya tidak langsung, subjek diletakkan sebelum "is".'],
            ['grammar', 'intermediate', 'Fix the prepositional gerund error:', 'I look forward to meet you tomorrow.', ['I look forward to meeting you tomorrow.', 'I look forward to meeting you tomorrow'], '"Look forward to" requires a gerund ("meeting").', 'Saya menantikan pertemuan dengan Anda besok.', 'Di sini "to" adalah preposisi sehingga diikuti verb-ing ("meeting").'],
            ['grammar', 'upper_intermediate', 'Remove the unnecessary preposition after "despite":', 'Despite of the heavy traffic, we arrived early.', ['Despite the heavy traffic, we arrived early.', 'Despite the heavy traffic, we arrived early', 'In spite of the heavy traffic, we arrived early.'], 'Say "Despite [noun]" or "In spite of [noun]".', 'Meskipun lalu lintas padat, kami tiba lebih awal.', '"Despite" tidak pernah diikuti kata "of".'],
            ['grammar', 'upper_intermediate', 'Correct the comparative structure:', 'This route is more faster than the highway.', ['This route is faster than the highway.', 'This route is faster than the highway', 'This route is much faster than the highway.'], 'Do not combine "more" with an "-er" comparative ("faster").', 'Rute ini lebih cepat daripada jalan tol.', 'Jangan gabungkan "more" dan akhiran "-er" sekaligus; cukup "faster".'],
            ['grammar', 'advanced', 'Correct the modal past error:', 'If you had told me, I would had helped immediately.', ['If you had told me, I would have helped immediately.', 'If you had told me, I would have helped immediately'], 'Always use "would have + V3", never "would had".', 'Seandainya kamu memberi tahu saya, saya pasti langsung membantu.', 'Setelah modal "would" selalu gunakan "have", bukan "had".'],
            ['grammar', 'advanced', 'Fix the subject-verb agreement with "neither":', 'Neither of the proposals were approved yesterday.', ['Neither of the proposals was approved yesterday.', 'Neither of the proposals was approved yesterday'], 'Formal English treats "Neither of + plural noun" as singular ("was").', 'Tidak satu pun dari kedua proposal itu disetujui kemarin.', 'Dalam bahasa formal, "Neither of..." memakai kata kerja tunggal ("was").'],
        ];

        foreach ($correctionSpecs as [$catSlug, $level, $prompt, $ctx, $accepted, $expEn, $idTrans, $idExp]) {
            Question::firstOrCreate(
                ['mode' => 'grammar_correction', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'grammar_correction',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => $ctx,
                    'options_json' => null,
                    'correct_answer_json' => ['accepted' => $accepted],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $idExp,
                    'learning_objective' => "Fix common {$level} grammar errors cleanly.",
                    'time_limit_seconds' => 35,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 5. Vocabulary Matching (8 sets)
        $matchingSpecs = [
            ['vocabulary', 'beginner', 'Pair each everyday verb with its Indonesian-friendly meaning:', ['Borrow' => 'Take temporarily with permission', 'Lend' => 'Give temporarily to someone', 'Arrive' => 'Reach a destination', 'Depart' => 'Leave to start a trip']],
            ['real-world', 'elementary', 'Match each travel sign phrase to its meaning:', ['Boarding Gate' => 'Door where passengers enter the plane', 'Baggage Claim' => 'Area to pick up suitcases', 'Round-Trip' => 'Ticket to go and return', 'Check-Out' => 'Return hotel key and finish stay']],
            ['vocabulary', 'intermediate', 'Match each workplace adjective to its clear definition:', ['Punctual' => 'Always arriving on time', 'Proactive' => 'Taking action before being asked', 'Thorough' => 'Careful with every detail', 'Resilient' => 'Recovering quickly from setbacks']],
            ['idioms', 'intermediate', 'Match each everyday English idiom to what it means:', ['Break the ice' => 'Ease tension and start chatting', 'Under the weather' => 'Feeling slightly unwell', 'Piece of cake' => 'Very easy to complete', 'Once in a blue moon' => 'Happening very rarely']],
            ['vocabulary', 'upper_intermediate', 'Match each formal transition word to its role:', ['However' => 'Introduces a contrast', 'Therefore' => 'Shows a logical result', 'Furthermore' => 'Adds another supporting point', 'Meanwhile' => 'Happening at the same time']],
            ['real-world', 'upper_intermediate', 'Match each US term to its UK counterpart:', ['Elevator' => 'Lift', 'Apartment' => 'Flat', 'Vacation' => 'Holiday', 'Subway' => 'Underground']],
            ['idioms', 'advanced', 'Match each advanced business idiom to its meaning:', ['Move the needle' => 'Make a noticeable impact', 'Touch base' => 'Briefly reconnect and update', 'Ballpark figure' => 'Rough numerical estimate', 'Cut corners' => 'Skip steps to save effort']],
            ['vocabulary', 'advanced', 'Match each C1 precision verb to its definition:', ['Elucidate' => 'Make something crystal clear', 'Substantiate' => 'Back up with solid proof', 'Reconcile' => 'Make two ideas agree', 'Bolster' => 'Strengthen or support']],
        ];

        foreach ($matchingSpecs as [$catSlug, $level, $prompt, $pairs]) {
            $terms = array_keys($pairs);
            $defs = array_values($pairs);
            $reversedDefs = array_reverse($defs);
            Question::firstOrCreate(
                ['mode' => 'vocabulary_matching', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'vocabulary_matching',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => 'Select a term on the left and match it to its definition on the right.',
                    'options_json' => ['terms' => $terms, 'definitions' => $reversedDefs],
                    'correct_answer_json' => ['pairs' => $pairs],
                    'explanation' => 'Connecting English expressions directly to clear meanings builds rapid recall.',
                    'indonesian_translation' => 'Pasangkan setiap kata/ungkapan di sebelah kiri dengan arti yang tepat di sebelah kanan.',
                    'indonesian_explanation' => 'Melatih asosiasi kata langsung mempercepat pemahaman membaca dan berbicara.',
                    'learning_objective' => "Master {$level} {$catSlug} pairs.",
                    'time_limit_seconds' => 45,
                    'xp_reward' => $xpFor($level) + 5,
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 6. Sentence Arrangement (10 items)
        $arrangeSpecs = [
            ['grammar', 'beginner', 'Arrange the words to introduce yourself politely:', ['name', 'Nice', 'is', 'to', 'meet', 'you,', 'my', 'Arlo.'], ['Nice', 'to', 'meet', 'you,', 'my', 'name', 'is', 'Arlo.'], 'Greeting + "my name is...".', 'Senang bertemu denganmu, nama saya Arlo.'],
            ['real-world', 'beginner', 'Arrange the tiles to ask the price politely:', ['much', 'How', 'this', 'does', 'cost?'], ['How', 'much', 'does', 'this', 'cost?'], '"How much does [item] cost?" is natural for shopping.', 'Berapa harga barang ini?'],
            ['grammar', 'elementary', 'Build a natural past-weekend sentence:', ['visited', 'museum', 'Last', 'we', 'the', 'Sunday,', 'science'], ['Last', 'Sunday,', 'we', 'visited', 'the', 'science', 'museum'], 'Time phrase + subject + past verb + object.', 'Minggu lalu kami mengunjungi museum sains.'],
            ['real-world', 'elementary', 'Arrange a polite request for help:', ['help', 'Could', 'me', 'you', 'with', 'this', 'form?'], ['Could', 'you', 'help', 'me', 'with', 'this', 'form?'], '"Could you help me with...?" is warm and polite.', 'Bisakah Anda membantu saya mengisi formulir ini?'],
            ['grammar', 'intermediate', 'Arrange a clear present-perfect experience:', ['never', 'have', 'to', 'I', 'London', 'been', 'before.'], ['I', 'have', 'never', 'been', 'to', 'London', 'before.'], 'Subject + have + never + been + to + place.', 'Saya belum pernah ke London sebelumnya.'],
            ['real-world', 'intermediate', 'Build a polite workplace schedule check:', ['works', 'What', 'best', 'for', 'time', 'you', 'tomorrow?'], ['What', 'time', 'works', 'best', 'for', 'you', 'tomorrow?'], '"What time works best for you?" is standard in meetings.', 'Jam berapa yang paling cocok untuk Anda besok?'],
            ['grammar', 'upper_intermediate', 'Arrange the second conditional advice:', ['more', 'were', 'If', 'I', 'practice', 'would', 'you,', 'I', 'daily.'], ['If', 'I', 'were', 'you,', 'I', 'would', 'practice', 'more', 'daily.'], 'Classic second conditional advice: "If I were you, I would...".', 'Jika saya jadi kamu, saya akan berlatih lebih banyak setiap hari.'],
            ['idioms', 'upper_intermediate', 'Build an encouraging team sentence:', ['are', 'glad', 'We', 'all', 'same', 'on', 'the', 'page.'], ['We', 'are', 'all', 'glad', 'on', 'the', 'same', 'page.'], '"We are all on the same page" means full alignment.', 'Senang kita semua sepaham.'],
            ['grammar', 'advanced', 'Arrange the formal negative inversion sentence:', ['only', 'did', 'Not', 'she', 'win,', 'she', 'helped', 'others', 'too.'], ['Not', 'only', 'did', 'she', 'win,', 'she', 'helped', 'others', 'too.'], '"Not only did [subject]..." inverts the auxiliary verb.', 'Ia tidak hanya menang, tetapi juga membantu peserta lain.'],
            ['real-world', 'advanced', 'Arrange a diplomatic feedback sentence:', ['would', 'I', 'suggest', 'another', 'trying', 'approach', 'first.'], ['I', 'would', 'suggest', 'trying', 'another', 'approach', 'first.'], '"I would suggest + -ing" offers gentle recommendations.', 'Saya menyarankan untuk mencoba pendekatan lain terlebih dahulu.'],
        ];

        foreach ($arrangeSpecs as [$catSlug, $level, $prompt, $shuffled, $ordered, $expEn, $idTrans]) {
            Question::firstOrCreate(
                ['mode' => 'sentence_arrangement', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'sentence_arrangement',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => 'Tap or drag the word tiles into the most natural order.',
                    'options_json' => $shuffled,
                    'correct_answer_json' => ['order' => $ordered],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $expEn,
                    'learning_objective' => "Build {$level} English word order.",
                    'time_limit_seconds' => 40,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 7. Listening (6 items using existing local WAVs + browser TTS cleanly)
        $listeningSpecs = [
            ['real-world', 'beginner', 'Listen to the morning greeting. What drink is ordered?', '/audio/listening/cafe-order.wav', 'Good morning! Could I have an iced oat latte and a blueberry muffin to go, please?', ['An iced oat latte', 'A hot green tea', 'An orange juice', 'A sparkling water'], 0, 'The customer asks for "an iced oat latte".', 'Pelanggan memesan es oat latte dan muffin bluberi.'],
            ['real-world', 'elementary', 'Listen to the departure update. Which city is flight 402 flying to?', '/audio/listening/airport-gate.wav', 'Attention passengers on flight 402 to London: boarding now begins at gate B12.', ['London', 'Paris', 'Tokyo', 'Sydney'], 0, 'The announcement says "flight 402 to London".', 'Penerbangan 402 tujuan London mulai naik pesawat di gerbang B12.'],
            ['real-world', 'intermediate', 'Listen to the team update. Which meeting is rescheduled?', '/audio/listening/meeting-reschedule.wav', 'Hi Jordan, our design review moved from Tuesday afternoon to Wednesday at ten a.m.', ['The design review', 'The budget audit', 'The client dinner', 'The hiring call'], 0, 'Jordan is told "our design review moved to Wednesday at ten a.m.".', 'Pertemuan yang dijadwal ulang adalah "design review".'],
            ['real-world', 'upper_intermediate', 'Listen to the weekend weather report. What is Saturday’s weather like?', '/audio/listening/weather-weekend.wav', 'Expect clear sunny skies on Saturday, followed by light afternoon rain on Sunday.', ['Clear and sunny', 'Heavy thunderstorms', 'Foggy and freezing', 'Windy with snow'], 0, 'Saturday brings "clear sunny skies".', 'Hari Sabtu diprakirakan cerah berawan, lalu hujan ringan pada Minggu sore.'],
            ['real-world', 'intermediate', 'Listen to the hotel message. How can the guest reach reception?', null, 'Welcome to Greenleaf Hotel! Please dial zero from your room phone anytime you need extra towels or local tips.', ['Dial zero from the room phone', 'Send a postcard', 'Wait outside', 'Ring the kitchen bell'], 0, 'Guests can dial zero from their room phone anytime.', 'Tamu cukup menekan angka nol dari telepon kamar.'],
            ['real-world', 'advanced', 'Listen to the career coach tip. What helps interviewers remember you?', null, 'Always close your interview with one thoughtful question about the team’s goals for the next ninety days.', ['Asking a thoughtful question about 90-day goals', 'Speaking as fast as possible', 'Repeating your resume word for word', 'Leaving early'], 0, 'Asking about 90-day team goals shows preparation and curiosity.', 'Menutup wawancara dengan pertanyaan cerdas tentang target 90 hari tim membuatmu berkesan.'],
        ];

        foreach ($listeningSpecs as [$catSlug, $level, $prompt, $mediaUrl, $audioText, $opts, $idx, $expEn, $idTrans]) {
            Question::firstOrCreate(
                ['mode' => 'listening', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'listening',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => 'Press Play Audio and listen carefully.',
                    'audio_text' => $audioText,
                    'media_url' => $mediaUrl,
                    'media_type' => $mediaUrl ? 'audio/wav' : null,
                    'options_json' => $opts,
                    'correct_answer_json' => ['index' => $idx, 'value' => $opts[$idx]],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $expEn,
                    'learning_objective' => "Strengthen {$level} listening comprehension.",
                    'time_limit_seconds' => 40,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // 8. Speaking (6 items)
        $speakingSpecs = [
            ['real-world', 'beginner', 'Say this polite coffee order aloud:', 'Could I have a medium iced coffee, please?', 'Polite "Could I have..., please?" works in US and UK cafes.', 'Bolehkah saya pesan es kopi ukuran sedang?'],
            ['real-world', 'elementary', 'Practice asking for directions clearly:', 'Excuse me, how do I get to the train station?', 'Start with "Excuse me" so strangers happily pause to help.', 'Permisi, bagaimana cara menuju ke stasiun kereta?'],
            ['grammar', 'intermediate', 'Speak this natural present-perfect sentence:', 'I have been learning English for six months.', '"Have been + -ing" emphasizes ongoing practice.', 'Saya sudah belajar bahasa Inggris selama enam bulan.'],
            ['real-world', 'intermediate', 'Say this polite workplace follow-up aloud:', 'Thank you for your time — I look forward to hearing from you.', 'Warm, professional closing for interviews and meetings.', 'Terima kasih atas waktunya — saya menantikan kabar dari Anda.'],
            ['idioms', 'upper_intermediate', 'Practice this friendly team idiom aloud:', 'Let us touch base tomorrow morning before the presentation.', '"Touch base" means have a quick check-in conversation.', 'Mari kita koordinasi singkat besok pagi sebelum presentasi.'],
            ['real-world', 'advanced', 'Deliver this confident C1 summary statement aloud:', 'Based on our recent metrics, expanding daily practice will boost retention.', 'Clear signposting ("Based on...") makes executive summaries authoritative.', 'Berdasarkan metrik terbaru kita, memperluas latihan harian akan meningkatkan retensi.'],
        ];

        foreach ($speakingSpecs as [$catSlug, $level, $prompt, $sentence, $expEn, $idTrans]) {
            Question::firstOrCreate(
                ['mode' => 'speaking', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'speaking',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => $sentence,
                    'audio_text' => $sentence,
                    'options_json' => [],
                    'correct_answer_json' => ['target' => $sentence],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $expEn,
                    'learning_objective' => "Practice {$level} spoken fluency and rhythm.",
                    'time_limit_seconds' => 45,
                    'xp_reward' => $xpFor($level) + 5,
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }
    }
}
