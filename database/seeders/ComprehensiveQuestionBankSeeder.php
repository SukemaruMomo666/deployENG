<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Seeder;

class ComprehensiveQuestionBankSeeder extends Seeder
{
    public function run(): void
    {
        $cats = Category::pluck('id', 'slug');
        if ($cats->isEmpty()) {
            return;
        }

        $diffFor = fn (string $level): string => match ($level) {
            'beginner', 'elementary' => 'easy',
            'upper_intermediate', 'advanced' => 'hard',
            default => 'medium',
        };

        $xpFor = fn (string $level): int => match ($level) {
            'beginner' => 15,
            'elementary' => 20,
            'intermediate' => 25,
            'upper_intermediate' => 30,
            'advanced' => 35,
            default => 20,
        };

        // ------------------------------------------------------------------
        // 1. FILL IN THE BLANK (+35: 7 per level x 5 levels)
        // ------------------------------------------------------------------
        $fillSpecs = [
            // Beginner (A1)
            ['grammar', 'beginner', 'Type the missing present form of "to be" for "I":', 'I ____ ready for my English lesson today.', ['am'], 'Always pair "I" with "am".', 'Saya siap untuk pelajaran bahasa Inggris saya hari ini.', 'Subjek "I" selalu berpasangan dengan "am" pada present simple.'],
            ['grammar', 'beginner', 'Type the opposite plural noun of "man":', 'Two ____ are waiting at the bus stop.', ['men'], 'The irregular plural of "man" is "men".', 'Dua orang pria sedang menunggu di halte bus.', 'Bentuk jamak tidak beraturan dari "man" adalah "men".'],
            ['vocabulary', 'beginner', 'Type the missing family word for your mother’s sister:', 'My mother’s sister is my ____.', ['aunt'], 'Your parent’s sister is your "aunt".', 'Saudara perempuan ibu saya adalah bibi saya.', '"Aunt" berarti bibi atau tante.'],
            ['real-world', 'beginner', 'Type the polite word that ends a request ("thank" / "please"):', 'Could I have a glass of water, ____?', ['please'], 'Add "please" at the end to sound warm and polite.', 'Bolehkah saya minta segelas air, tolong?', 'Tambahkan "please" di akhir permintaan agar terdengar sopan.'],
            ['grammar', 'beginner', 'Type the missing day after Wednesday:', 'Today is Wednesday, so tomorrow is ____.', ['Thursday'], 'Thursday always follows Wednesday.', 'Hari ini Rabu, jadi besok adalah Kamis.', 'Urutan hari setelah Wednesday adalah Thursday.'],
            ['vocabulary', 'beginner', 'Type the room where you usually cook meals:', 'Dad is making dinner in the ____.', ['kitchen'], 'People prepare and cook meals in the "kitchen".', 'Ayah sedang membuat makan malam di dapur.', '"Kitchen" adalah ruangan dapur.'],
            ['grammar', 'beginner', 'Type "do" or "does" to complete the question:', '____ your brother play guitar?', ['Does'], 'Use "Does" with singular third-person subjects ("your brother").', 'Apakah kakak laki-lakimu bermain gitar?', 'Subjek tunggal "your brother" memakai kata tanya "Does".'],

            // Elementary (A2)
            ['grammar', 'elementary', 'Type the past simple form of "buy":', 'Yesterday, I ____ a new notebook at the bookstore.', ['bought'], 'The irregular past tense of "buy" is "bought".', 'Kemarin saya membeli buku catatan baru di toko buku.', 'Bentuk lampau (V2) dari "buy" adalah "bought".'],
            ['vocabulary', 'elementary', 'Type the comparative form of "good":', 'Practicing 10 minutes daily is ____ than cramming once a month.', ['better'], 'The irregular comparative of "good" is "better".', 'Latihan 10 menit tiap hari lebih baik daripada belajar kebut sebulan sekali.', 'Bentuk komparatif dari "good" adalah "better", bukan "gooder".'],
            ['real-world', 'elementary', 'Type the airport counter where you drop bags ("check-in" / "check"):', 'Passengers must visit the ____ desk two hours early.', ['check-in', 'checkin'], 'Passengers drop suitcases at the "check-in" desk.', 'Penumpang harus mengunjungi meja check-in dua jam lebih awal.', 'Meja pendaftaran bagasi di bandara disebut "check-in desk".'],
            ['grammar', 'elementary', 'Type the missing pronoun after "between you and ____":', 'This little surprise is just between you and ____.', ['me'], 'Prepositions like "between" take object pronouns ("me", not "I").', 'Kejutan kecil ini hanya antara kamu dan saya.', 'Setelah preposisi "between", gunakan kata ganti objek "me".'],
            ['vocabulary', 'elementary', 'Type the past participle of "write" after "have":', 'I have ____ three emails to the client this morning.', ['written'], 'Present perfect uses "have + written".', 'Saya sudah menulis tiga email kepada klien pagi ini.', 'Setelah "have" gunakan V3 ("written"), bukan "wrote".'],
            ['grammar', 'elementary', 'Type "many" or "much" before "milk":', 'How ____ milk should I pour into the bowl?', ['much'], '"Milk" is uncountable, so ask "How much milk?".', 'Berapa banyak susu yang harus saya tuang ke mangkuk?', '"Milk" tidak dapat dihitung satu per satu, jadi gunakan "much".'],
            ['real-world', 'elementary', 'Type the British equivalent of US "elevator":', 'In London, people take the ____ to the fifth floor.', ['lift'], 'British English calls an elevator a "lift".', 'Di London, orang menggunakan lift untuk naik ke lantai lima.', 'Istilah Inggris (UK) untuk "elevator" adalah "lift".'],

            // Intermediate (B1)
            ['grammar', 'intermediate', 'Type the missing relative pronoun for people ("who" or "which"):', 'The coach ____ helped me prepare was super patient.', ['who', 'that'], 'Use "who" (or "that") when referring to people.', 'Pelatih yang membantuku bersiap sangat sabar.', 'Untuk merujuk manusia, gunakan "who".'],
            ['idioms', 'intermediate', 'Type the missing word in "once in a ____ moon":', 'We only meet in person once in a ____ moon.', ['blue'], '"Once in a blue moon" means very rarely.', 'Kami hanya bertemu langsung sangat jarang sekali.', 'Idiomnya adalah "once in a blue moon" yang berarti sangat jarang.'],
            ['vocabulary', 'intermediate', 'Type the noun form of "decide":', 'Making a wise ____ takes clear information.', ['decision'], 'The noun form of "decide" is "decision".', 'Membuat keputusan yang bijak membutuhkan informasi yang jelas.', 'Kata benda dari "decide" adalah "decision".'],
            ['grammar', 'intermediate', 'Type the missing verb form after "enjoy":', 'Most learners enjoy ____ short English videos.', ['watching'], '"Enjoy" is always followed by a gerund ("-ing").', 'Sebagian besar pembelajar senang menonton video bahasa Inggris pendek.', 'Kata kerja "enjoy" selalu diikuti verb-ing ("watching").'],
            ['real-world', 'intermediate', 'Type the polite phrasal verb meaning "postpone":', 'Could we put ____ our call until Thursday afternoon?', ['off'], '"Put off" means postpone to a later time.', 'Bisakah kita menunda panggilan kita sampai Kamis sore?', '"Put off" berarti menunda jadwal ke waktu lain.'],
            ['grammar', 'intermediate', 'Type the second conditional modal ("would" or "will"):', 'If I lived near the coast, I ____ swim every sunrise.', ['would'], 'Second conditional hypothetical situations use "would".', 'Seandainya saya tinggal di dekat pantai, saya akan berenang tiap matahari terbit.', 'Pengandaian saat ini ("If I lived...") dipasangkan dengan "would".'],
            ['vocabulary', 'intermediate', 'Type the exact preposition after "depend":', 'Our weekend hike will depend ____ the weather forecast.', ['on', 'upon'], '"Depend" always pairs with "on" (or "upon").', 'Pendakian akhir pekan kita akan bergantung pada prakiraan cuaca.', '"Depend" berpasangan dengan preposisi "on", bukan "of".'],

            // Upper-Intermediate (B2)
            ['grammar', 'upper_intermediate', 'Type the correct preposition after "insist":', 'She insisted ____ paying for lunch after the workshop.', ['on'], '"Insist on + gerund" is standard formal usage.', 'Ia bersikeras membayar makan siang setelah lokakarya.', 'Setelah "insist", gunakan preposisi "on" sebelum verb-ing.'],
            ['vocabulary', 'upper_intermediate', 'Type the adjective meaning "clear and easy to hear/read":', 'Make sure every chart label is ____ even from the back row.', ['legible', 'readable'], '"Legible" specifically means clear enough to read effortlessly.', 'Pastikan setiap label grafik mudah terbaca bahkan dari baris belakang.', '"Legible" berarti tulisan cukup jelas untuk dibaca.'],
            ['idioms', 'upper_intermediate', 'Type the missing word in "on the same ____":', 'Let us review the timeline so everyone is on the same ____.', ['page'], '"On the same page" means having shared understanding.', 'Mari tinjau jadwalnya agar semua orang sepaham.', 'Idiom "on the same page" berarti punya pemahaman yang sama.'],
            ['grammar', 'upper_intermediate', 'Type the past modal auxiliary ("should" + "have" + V3):', 'You ____ have backed up the file before updating.', ['should'], '"Should have + V3" expresses helpful hindsight advice.', 'Seharusnya kamu mencadangkan file itu sebelum memperbarui.', 'Menyatakan hal yang seharusnya dilakukan di masa lalu memakai "should have + V3".'],
            ['real-world', 'upper_intermediate', 'Type the formal adverb meaning "in contrast/on the other hand":', 'Initial sales dipped slightly; ____, Q4 broke every record.', ['conversely', 'however', 'nonetheless'], '"Conversely" marks a crisp contrast between two data points.', 'Penjualan awal sempat turun sedikit; sebaliknya, kuartal empat memecahkan semua rekor.', '"Conversely" cocok untuk membandingkan dua fakta yang berlawanan.'],
            ['grammar', 'upper_intermediate', 'Type the missing pronoun in "to ____ it may concern":', 'Write "To ____ it may concern" only when no recipient name exists.', ['whom'], 'After preposition "To", formal English uses object pronoun "whom".', 'Tulis "To whom it may concern" hanya bila nama penerima tidak diketahui.', 'Setelah preposisi "To" dalam kalimat formal dipakai "whom".'],
            ['vocabulary', 'upper_intermediate', 'Type the verb meaning "speed up a process":', 'Clear templates ____ onboarding for new team members.', ['accelerate', 'expedite', 'speed'], '"Accelerate" or "expedite" means make a process happen faster.', 'Templat yang jelas mempercepat orientasi anggota tim baru.', '"Accelerate" atau "expedite" berarti mempercepat proses.'],

            // Advanced (C1)
            ['grammar', 'advanced', 'Complete the C1 cleft sentence for emphasis:', 'It was her calm preparation ____ won over the panel.', ['that', 'which'], 'Use "It is/was [noun] that..." for cleft emphasis.', 'Persiapan tenangnya itulah yang meyakinkan panel penguji.', 'Konstruksi cleft penekanan memakai "It was ... that ...".'],
            ['vocabulary', 'advanced', 'Type the C1 noun meaning "subtle distinction in tone":', 'Listening to podcasts helps learners catch the ____ of irony.', ['nuance', 'nuances'], '"Nuance" refers to subtle shades of meaning or expression.', 'Mendengarkan podcast membantu pembelajar menangkap nuansa halus ironi.', '"Nuance" berarti perbedaan makna yang sangat halus.'],
            ['idioms', 'advanced', 'Type the missing word in "err on the side of ____":', 'When writing contracts, lawyers always err on the side of ____.', ['caution'], '"Err on the side of caution" means choose to be extra careful.', 'Saat menyusun kontrak, pengacara selalu memilih bersikap ekstra hati-hati.', 'Idiom ini berarti lebih baik berhati-hati daripada mengambil risiko ceroboh.'],
            ['grammar', 'advanced', 'Complete the inverted conditional without "if":', '____ you to accept our offer, relocation support is included.', ['Were'], '"Were you to + verb" is the formal inverted second conditional.', 'Seandainya Anda menerima tawaran kami, dukungan relokasi sudah termasuk.', 'Bentuk formal tanpa "if" untuk pengandaian masa depan memakai "Were [subject] to...".'],
            ['real-world', 'advanced', 'Type the academic verb meaning "make an idea clearer":', 'Could you ____ how the new policy affects remote staff?', ['clarify', 'elucidate'], '"Elucidate" or "clarify" means explain clearly in depth.', 'Bisakah Anda memperjelas bagaimana kebijakan baru memengaruhi staf jarak jauh?', '"Elucidate" adalah kosakata C1 untuk menjelaskan sesuatu hingga terang benderang.'],
            ['grammar', 'advanced', 'Complete the formal phrase after "notwithstanding":', '____ the tight deadline, the research team delivered spotless data.', ['Notwithstanding', 'Despite'], '"Notwithstanding" is a C1 formal synonym of "despite".', 'Terlepas dari tenggat yang ketat, tim riset menyajikan data tanpa celah.', '"Notwithstanding" setara dengan "despite" dalam tulisan resmi atau hukum.'],
            ['vocabulary', 'advanced', 'Type the C1 adjective meaning "existing everywhere":', 'Cloud collaboration tools have become ____ across global studios.', ['ubiquitous'], '"Ubiquitous" means found everywhere simultaneously.', 'Alat kolaborasi awan kini telah hadir di mana-mana di studio global.', '"Ubiquitous" menggambarkan sesuatu yang umum dijumpai di mana saja.'],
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
                    'learning_objective' => "Strengthen {$level} fill-in-the-blank precision.",
                    'time_limit_seconds' => 30,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 2. GRAMMAR CORRECTION (+35: 7 per level x 5 levels)
        // ------------------------------------------------------------------
        $correctionSpecs = [
            // Beginner (A1)
            ['grammar', 'beginner', 'Correct the wrong "to be" verb in plural:', 'We is ready to practice English together.', ['We are ready to practice English together.', 'We are ready to practice English together'], '"We" requires plural verb "are".', 'Kami siap berlatih bahasa Inggris bersama.', 'Subjek jamak "We" wajib memakai "are", bukan "is".'],
            ['grammar', 'beginner', 'Fix the missing "-s" on the third-person verb:', 'My sister speak English with her friends.', ['My sister speaks English with her friends.', 'My sister speaks English with her friends'], 'Add "-s" after singular subject "My sister".', 'Kakak perempuanku berbicara bahasa Inggris dengan teman-temannya.', 'Orang ketiga tunggal ("My sister") pada present simple memakai "-s" -> "speaks".'],
            ['grammar', 'beginner', 'Fix the incorrect article before a vowel sound:', 'Arlo ate a apple during break time.', ['Arlo ate an apple during break time.', 'Arlo ate an apple during break time'], 'Use "an" before vowel sounds ("an apple").', 'Arlo makan sebuah apel saat jam istirahat.', 'Kata "apple" diawali bunyi vokal sehingga memakai artikel "an".'],
            ['grammar', 'beginner', 'Correct the negative form with "doesn’t":', 'She doesn’t likes rainy Mondays.', ['She doesn’t like rainy Mondays.', 'She does not like rainy Mondays.', "She doesn't like rainy Mondays."], 'After "doesn’t", use base verb "like" without "-s".', 'Ia tidak menyukai hari Senin yang hujan.', 'Setelah "doesn’t", akhiran "-s" pada kata kerja utama dihilangkan menjadi "like".'],
            ['grammar', 'beginner', 'Fix the plural form of "person":', 'Five persons are sitting in the cafe.', ['Five people are sitting in the cafe.', 'Five people are sitting in the cafe'], 'Natural English uses irregular plural "people".', 'Lima orang sedang duduk di kafe itu.', 'Bentuk jamak alami untuk beberapa orang adalah "people", bukan "persons".'],
            ['grammar', 'beginner', 'Correct the preposition for days of the week:', 'Our quiz club meets in Saturday morning.', ['Our quiz club meets on Saturday morning.', 'Our quiz club meets on Saturday mornings.'], 'Specific days always take preposition "on".', 'Klub kuis kami bertemu pada Sabtu pagi.', 'Nama hari ("Saturday") selalu memakai preposisi "on", bukan "in".'],
            ['grammar', 'beginner', 'Fix the missing subject pronoun:', 'Is raining outside right now.', ['It is raining outside right now.', "It's raining outside right now."], 'Weather statements require dummy subject "It".', 'Di luar sedang hujan sekarang.', 'Kalimat cuaca dalam bahasa Inggris wajib diawali subjek "It".'],

            // Elementary (A2)
            ['grammar', 'elementary', 'Fix the double past tense after "didn’t":', 'I didn’t saw you at the library yesterday.', ['I didn’t see you at the library yesterday.', "I didn't see you at the library yesterday.", 'I did not see you at the library yesterday.'], 'Use base verb "see" after "didn’t".', 'Saya tidak melihatmu di perpustakaan kemarin.', 'Setelah "didn’t", kata kerja harus kembali ke bentuk dasar ("see").'],
            ['grammar', 'elementary', 'Correct the comparative adjective error:', 'Jakarta is more big than Yogyakarta.', ['Jakarta is bigger than Yogyakarta.', 'Jakarta is bigger than Yogyakarta'], 'One-syllable "big" uses "-er" ("bigger"), not "more big".', 'Jakarta lebih besar daripada Yogyakarta.', 'Kata sifat satu suku kata ("big") ditambah "-er" menjadi "bigger".'],
            ['grammar', 'elementary', 'Fix the uncountable noun pluralization error:', 'She bought three new furnitures for her studio.', ['She bought three pieces of new furniture for her studio.', 'She bought new furniture for her studio.', 'She bought some new furniture for her studio.'], '"Furniture" is uncountable; never write "furnitures".', 'Ia membeli beberapa perabot baru untuk studionya.', '"Furniture" adalah kata benda tak terhitung sehingga tidak ditambah "-s".'],
            ['grammar', 'elementary', 'Fix the verb tense with "yesterday":', 'They go to the night market yesterday evening.', ['They went to the night market yesterday evening.', 'They went to the night market yesterday evening'], '"Yesterday evening" requires past simple "went".', 'Mereka pergi ke pasar malam kemarin petang.', 'Keterangan waktu lampau ("yesterday") memakai V2 ("went").'],
            ['grammar', 'elementary', 'Correct the pronoun agreement after "everyone":', 'Everyone have to bring their passport.', ['Everyone has to bring their passport.', 'Everyone has to bring their passport'], 'Indefinite pronoun "Everyone" takes singular verb "has".', 'Semua orang harus membawa paspor masing-masing.', '"Everyone" dianggap subjek tunggal sehingga memakai "has".'],
            ['grammar', 'elementary', 'Fix the word order of "always":', 'He speaks always English at work.', ['He always speaks English at work.', 'He always speaks English at work'], 'Frequency adverbs like "always" go before the main verb.', 'Ia selalu berbicara bahasa Inggris di tempat kerja.', 'Adverbia frekuensi ("always") diletakkan sebelum kata kerja utama ("speaks").'],
            ['grammar', 'elementary', 'Correct "must to" modal error:', 'We must to practice speaking every day.', ['We must practice speaking every day.', 'We must practice speaking every day'], 'Never put "to" after modal verbs like "must".', 'Kita harus berlatih berbicara setiap hari.', 'Modal "must" diikuti kata kerja dasar langsung tanpa "to".'],

            // Intermediate (B1)
            ['grammar', 'intermediate', 'Fix the tense used with "since 2021":', 'I live in Surabaya since 2021.', ['I have lived in Surabaya since 2021.', "I've lived in Surabaya since 2021.", 'I have been living in Surabaya since 2021.'], 'Actions continuing up to now use present perfect ("have lived").', 'Saya telah tinggal di Surabaya sejak 2021.', 'Kejadian yang dimulai di masa lalu dan berlanjut hingga sekarang memakai "have lived".'],
            ['grammar', 'intermediate', 'Fix the missing "-ing" after "avoid":', 'He avoids to speak in large meetings.', ['He avoids speaking in large meetings.', 'He avoids speaking in large meetings'], '"Avoid" always requires a gerund ("speaking").', 'Ia menghindari berbicara dalam rapat besar.', 'Kata kerja "avoid" wajib diikuti verb-ing ("speaking"), bukan "to + verb".'],
            ['grammar', 'intermediate', 'Correct the wrong conditional tense:', 'If it will rain tomorrow, we will stay home.', ['If it rains tomorrow, we will stay home.', 'If it rains tomorrow, we will stay home'], 'First conditional uses present simple inside the "If" clause.', 'Jika besok hujan, kita akan tinggal di rumah.', 'Di dalam klausa "If" tipe 1, gunakan present simple ("rains"), bukan "will rain".'],
            ['grammar', 'intermediate', 'Fix the passive voice past participle:', 'The email was send before noon.', ['The email was sent before noon.', 'The email was sent before noon'], 'Passive voice uses V3 ("sent"), not V1 ("send").', 'Email tersebut dikirim sebelum tengah hari.', 'Kalimat pasif memakai bentuk ketiga ("sent").'],
            ['grammar', 'intermediate', 'Correct the missing preposition with "listen":', 'Always listen carefully native speakers.', ['Always listen carefully to native speakers.', 'Always listen to native speakers carefully.'], '"Listen" requires "to" before an object.', 'Selalu dengarkan penutur asli dengan saksama.', 'Kata kerja "listen" selalu membutuhkan "to" sebelum objeknya.'],
            ['grammar', 'intermediate', 'Fix the incorrect "-ed" vs "-ing" adjective:', 'I felt very boring during the two-hour delay.', ['I felt very bored during the two-hour delay.', 'I felt very bored during the two-hour delay'], 'Use "-ed" ("bored") for personal feelings, "-ing" for causes.', 'Saya merasa sangat bosan selama penundaan dua jam itu.', 'Perasaan orang memakai akhiran "-ed" ("bored"), bukan "-ing" ("boring").'],
            ['grammar', 'intermediate', 'Correct the verb pattern after "suggest":', 'She suggested me to download the audio guide.', ['She suggested that I download the audio guide.', 'She suggested downloading the audio guide.'], 'Never say "suggest someone to do"; use "suggest + that + clause" or "-ing".', 'Ia menyarankan agar saya mengunduh panduan audio tersebut.', '"Suggest" tidak boleh diikuti "me to..."; gunakan "suggested that I..." atau "suggested downloading".'],

            // Upper-Intermediate (B2)
            ['grammar', 'upper_intermediate', 'Fix the dangling participle at sentence start:', 'Walking through the airport, my suitcase wheel broke.', ['While I was walking through the airport, my suitcase wheel broke.', 'As I walked through the airport, my suitcase wheel broke.'], 'Make sure the subject matches who was actually walking.', 'Saat aku berjalan di bandara, roda koperku patah.', 'Subjek setelah koma harus pelaku aksi ("my suitcase" tidak bisa berjalan sendiri!).'],
            ['grammar', 'upper_intermediate', 'Correct the subject-verb agreement with "number of":', 'A large number of students is joining the tournament.', ['A large number of students are joining the tournament.', 'A large number of students are joining the tournament'], '"A number of + plural noun" takes a plural verb ("are").', 'Sejumlah besar siswa mengikuti turnamen tersebut.', 'Frasa "A number of..." bermakna jamak sehingga memakai "are".'],
            ['grammar', 'upper_intermediate', 'Fix the comma splice with a clean connector:', 'The pronunciation clip was short, however it taught three idioms.', ['The pronunciation clip was short; however, it taught three idioms.', 'Although the pronunciation clip was short, it taught three idioms.'], 'Use a semicolon before "however" joining two independent clauses.', 'Klip pelafalan itu pendek; namun, klip itu mengajarkan tiga idiom.', 'Gunakan titik koma (;) sebelum "however" atau pakai "Although" agar tidak comma splice.'],
            ['grammar', 'upper_intermediate', 'Correct the preposition after "complain":', 'Customers complained for the slow Wi-Fi speed.', ['Customers complained about the slow Wi-Fi speed.', 'Customers complained about the slow Wi-Fi speed'], 'Use "complain about" for issues.', 'Pelanggan mengeluhkan kecepatan Wi-Fi yang lambat.', '"Complain" berpasangan dengan preposisi "about".'],
            ['grammar', 'upper_intermediate', 'Fix the wrong tense after "It’s high time":', 'It is high time we start preparing for IELTS.', ['It is high time we started preparing for IELTS.', 'It is high time we started preparing for IELTS'], '"It’s high time + subject" uses past simple ("started").', 'Sudah waktunya kita mulai bersiap untuk IELTS.', 'Ungkapan "It is high time..." selalu diikuti past simple ("started").'],
            ['grammar', 'upper_intermediate', 'Correct the parallel structure error:', 'Good writing is clear, concise, and has persuasiveness.', ['Good writing is clear, concise, and persuasive.', 'Good writing is clear, concise, and persuasive'], 'Keep adjectives parallel: "clear, concise, and persuasive".', 'Tulisan yang baik bersifat jelas, ringkas, dan persuasif.', 'Jaga kesejajaran bentuk kata sifat: "clear, concise, and persuasive".'],
            ['grammar', 'upper_intermediate', 'Fix the relative pronoun "which" after "the reason":', 'That is the reason why for we rescheduled.', ['That is the reason why we rescheduled.', 'That is the reason we rescheduled.'], 'Do not add "for" after "the reason why".', 'Itulah alasan mengapa kami menjadwalkan ulang.', 'Cukup "the reason why..." tanpa "for".'],

            // Advanced (C1)
            ['grammar', 'advanced', 'Correct the inverted auxiliary after "Scarcely":', 'Scarcely we had landed when the rain began.', ['Scarcely had we landed when the rain began.', 'Scarcely had we landed when the rain began'], '"Scarcely" at sentence start requires inversion ("Scarcely had we...").', 'Baru saja kami mendarat, hujan pun turun.', 'Adverbia negatif di awal kalimat membalik posisi "had" sebelum subjek "we".'],
            ['grammar', 'advanced', 'Fix the subjunctive after "demanded that":', 'The board demanded that the report is revised promptly.', ['The board demanded that the report be revised promptly.', 'The board demanded that the report be revised promptly'], 'Mandative subjunctive uses bare infinitive "be".', 'Dewan meminta agar laporan tersebut segera direvisi.', 'Setelah "demanded that", subjunctive pasif memakai "be revised", bukan "is revised".'],
            ['grammar', 'advanced', 'Correct the preposition error with "comprise":', 'The updated handbook comprises of six core chapters.', ['The updated handbook comprises six core chapters.', 'The updated handbook consists of six core chapters.'], '"Comprise" means "consist of" — never write "comprises of".', 'Buku panduan terbaru terdiri atas enam bab inti.', '"Comprise" tidak pernah diikuti "of" dalam bahasa Inggris baku.'],
            ['grammar', 'advanced', 'Fix the pronoun case in formal comparison:', 'Few colleagues type faster than him does.', ['Few colleagues type faster than he does.', 'Few colleagues type faster than he does'], 'When "does" follows, use subject pronoun "he".', 'Hanya sedikit rekan kerja yang mengetik lebih cepat daripada dia.', 'Karena diikuti kata kerja "does", gunakan subjek "he".'],
            ['grammar', 'advanced', 'Correct the double negative with "hardly":', 'We couldn’t hardly hear the speaker at the back.', ['We could hardly hear the speaker at the back.', 'We could hardly hear the speaker at the back'], '"Hardly" already carries negative force; drop "n’t".', 'Kami hampir tidak bisa mendengar pembicara dari kursi belakang.', '"Hardly" sudah bermakna negatif sehingga tidak boleh digabung dengan "couldn’t".'],
            ['grammar', 'advanced', 'Fix the non-defining relative pronoun mistake:', 'My manager, that speaks four languages, leads Monday briefings.', ['My manager, who speaks four languages, leads Monday briefings.', 'My manager, who speaks four languages, leads Monday briefings'], 'Non-defining clauses between commas never use "that" — use "who".', 'Manajer saya, yang fasih empat bahasa, memimpin pengarahan Senin.', 'Klausa non-restriktif di antara koma tidak boleh memakai "that"; gunakan "who".'],
            ['grammar', 'advanced', 'Fix the verb form after "Not until later":', 'Not until the final slide I noticed the typo.', ['Not until the final slide did I notice the typo.', 'Not until the final slide did I notice the typo'], 'Starting with "Not until..." triggers inversion in the main clause.', 'Baru pada slide terakhir saya menyadari kesalahan ketik itu.', '"Not until..." di awal kalimat memicu inversi "did I notice".'],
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
                    'learning_objective' => "Eliminate {$level} grammar slips accurately.",
                    'time_limit_seconds' => 35,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 3. TRUE / FALSE (+30: 6 per level x 5 levels)
        // ------------------------------------------------------------------
        $tfSpecs = [
            ['vocabulary', 'beginner', 'True or False: "Breakfast" is the meal you eat in the morning.', 'We always eat breakfast at 7 a.m.', true, 'Yes, "breakfast" is the morning meal.', 'Benar atau Salah: "Breakfast" adalah makan pagi / sarapan.', '"Breakfast" memang berarti sarapan pagi.'],
            ['grammar', 'beginner', 'True or False: The plural of "foot" is "foots".', 'Both my feet feel tired after jogging.', false, 'The irregular plural of "foot" is "feet".', 'Benar atau Salah: bentuk jamak dari "foot" adalah "foots".', 'Bentuk jamak tidak beraturan dari "foot" adalah "feet".'],
            ['real-world', 'beginner', 'True or False: Saying "See you tomorrow!" is natural when parting for the night.', 'Bye! See you tomorrow at class.', true, '"See you tomorrow!" is warm and everyday.', 'Benar atau Salah: "See you tomorrow!" wajar dipakai saat berpamitan.', 'Sangat alami dan ramah untuk berpamitan dengan teman.'],
            ['vocabulary', 'beginner', 'True or False: "Chef" and "Chief" have the exact same meaning.', 'A talented chef cooked our pasta.', false, '"Chef" is a professional cook; "chief" is a leader/head.', 'Benar atau Salah: "Chef" dan "Chief" memiliki arti yang sama persis.', '"Chef" = koki profesional, sedangkan "chief" = kepala/pemimpin.'],
            ['grammar', 'beginner', 'True or False: Days and months always begin with a capital letter in English.', 'My birthday is in October.', true, 'Months and weekdays are always capitalized in English.', 'Benar atau Salah: nama hari dan bulan wajib diawali huruf kapital.', 'Berbeda dengan beberapa konteks informal, dalam bahasa Inggris nama hari & bulan wajib kapital.'],
            ['real-world', 'beginner', 'True or False: "Good night" is normally used when greeting someone at 8 p.m.', 'Good evening! Welcome to our restaurant.', false, 'Say "Good evening!" as a greeting; save "Good night" for parting/bedtime.', 'Benar atau Salah: "Good night" dipakai untuk menyapa saat tiba pukul 8 malam.', 'Untuk menyapa saat baru datang malam hari, gunakan "Good evening!", bukan "Good night".'],

            ['grammar', 'elementary', 'True or False: "News" takes a singular verb ("The news is good").', 'The morning news is surprisingly encouraging.', true, '"News" ends in "-s" but is grammatically singular.', 'Benar atau Salah: "News" memakai kata kerja tunggal ("is").', 'Meski berakhiran "-s", "news" diperlakukan sebagai kata tunggal.'],
            ['vocabulary', 'elementary', 'True or False: "Borrow" means giving your item to someone else.', 'Can I borrow your charger for ten minutes?', false, '"Borrow" means take temporarily; "lend" means give temporarily.', 'Benar atau Salah: "borrow" berarti meminjamkan barang milikmu ke orang lain.', '"Borrow" = meminjam dari orang lain; meminjamkan kepada orang lain = "lend".'],
            ['real-world', 'elementary', 'True or False: In British English, French fries are commonly called "chips".', 'Could I have fish and chips, please?', true, 'In UK English, thick-cut fried potatoes are "chips".', 'Benar atau Salah: dalam bahasa Inggris UK, kentang goreng sering disebut "chips".', 'Dalam variasi UK, "chips" merujuk ke kentang goreng hangat.'],
            ['grammar', 'elementary', 'True or False: Adjectives come after nouns in standard English ("a house big").', 'They live in a bright white house.', false, 'English places adjectives before nouns ("a big house").', 'Benar atau Salah: kata sifat diletakkan sesudah kata benda ("a house big").', 'Kebalikan dari bahasa Indonesia, dalam bahasa Inggris sifat diletakkan sebelum benda ("a big house").'],
            ['vocabulary', 'elementary', 'True or False: "Desert" (dry land) and "Dessert" (sweet dish) share identical spelling.', 'Chocolate mousse is my favorite dessert.', false, '"Dessert" has double "s" (sweet dish), whereas "desert" has one "s".', 'Benar atau Salah: "Desert" dan "Dessert" ejaannya sama persis.', '"Dessert" (hidangan penutup manis) ditulis dengan dua huruf "s".'],
            ['real-world', 'elementary', 'True or False: "I’m starving" is a casual way to say "I am very hungry".', 'Let’s grab lunch — I’m starving!', true, 'Common casual hyperbole meaning very hungry.', 'Benar atau Salah: "I’m starving" adalah cara santai bilang sangat lapar.', 'Ungkapan sehari-hari yang alami saat perut sudah sangat lapar.'],

            ['grammar', 'intermediate', 'True or False: "Look forward to" is followed by an infinitive ("to see").', 'I look forward to seeing you on Friday.', false, 'Here "to" is a preposition, so use "-ing": "look forward to seeing".', 'Benar atau Salah: "Look forward to" diikuti kata kerja dasar ("to see").', 'Kata "to" di sini adalah preposisi, jadi wajib pakai verb-ing ("seeing").'],
            ['idioms', 'intermediate', 'True or False: "Bite off more than you can chew" means taking on too much work.', 'Taking three night courses might be biting off more than you can chew.', true, 'It warns against committing to more than you can handle.', 'Benar atau Salah: "bite off more than you can chew" berarti mengambil beban melebihi kemampuan.', 'Benar! Idiom ini menggambarkan tugas yang terlalu berat untuk ditanggung sekaligus.'],
            ['vocabulary', 'intermediate', 'True or False: "Compliment" (praise) and "Complement" (complete well) are spelled differently.', 'Green tea complements dark chocolate wonderfully.', true, 'With "i" = praise; with "e" = pairs well with.', 'Benar atau Salah: "Compliment" (pujian) dan "Complement" (melengkapi) berbeda ejaan.', '"Compliment" memakai "i" (pujian), sedangkan "Complement" memakai "e" (saling melengkapi).'],
            ['grammar', 'intermediate', 'True or False: State verbs like "know" and "believe" are usually not used in continuous "-ing" form.', 'I know the answer already.', true, 'Stative verbs express states, not actions in progress.', 'Benar atau Salah: kata kerja keadaan seperti "know" umumnya tidak memakai "-ing".', 'Jangan katakan "I am knowing"; cukup "I know".'],
            ['real-world', 'intermediate', 'True or False: In polite emails, "No worries!" works well for casual messages with teammates.', 'No worries at all — I fixed the link!', true, '"No worries!" is warm and friendly among coworkers or friends.', 'Benar atau Salah: "No worries!" cocok untuk chat santai sesama rekan kerja.', 'Sangat ramah dan umum dipakai dalam komunikasi santai modern.'],
            ['grammar', 'intermediate', 'True or False: "Between" is always followed by subject pronouns like "I" ("between you and I").', 'Just between you and me, the cake is delicious.', false, 'Always use object pronoun "me" after preposition "between".', 'Benar atau Salah: "Between you and I" lebih baku daripada "between you and me".', 'Secara tata bahasa baku, preposisi "between" harus diikuti objek "me".'],

            ['grammar', 'upper_intermediate', 'True or False: Non-defining relative clauses can omit "who" or "which".', 'My laptop, which I bought in 2023, still runs fast.', false, 'Non-defining clauses (with commas) always keep "who/which".', 'Benar atau Salah: pada klausa tambahan berkoma, "which/who" boleh dihapus.', 'Pada klausa non-defining (diapit koma), "who" atau "which" wajib tetap ditulis.'],
            ['vocabulary', 'upper_intermediate', 'True or False: "Stationary" (not moving) differs in meaning from "Stationery" (paper supplies).', 'The office ordered fresh stationery for the conference.', true, 'Easy memory trick: "e" for envelopes ("stationery").', 'Benar atau Salah: "Stationary" (diam) berbeda arti dengan "Stationery" (alat tulis).', 'Ingat huruf "e" pada "stationery" = envelopes (alat tulis kantor).'],
            ['idioms', 'upper_intermediate', 'True or False: "Beat around the bush" means getting straight to the main point.', 'Please don’t beat around the bush — tell us what happened.', false, '"Beat around the bush" means avoiding the main point.', 'Benar atau Salah: "beat around the bush" berarti langsung ke inti pembicaraan.', 'Justru kebalikannya! Idiom ini berarti bertele-tele atau menghindari inti masalah.'],
            ['grammar', 'upper_intermediate', 'True or False: "Used to do" (past habit) and "Be used to doing" (accustomed to) mean the same thing.', 'She is used to commuting by train now.', false, '"Be used to + -ing" means accustomed to something now.', 'Benar atau Salah: "used to" dan "be used to -ing" maknanya sama persis.', '"Used to + V1" = kebiasaan dulu; "be used to + V-ing" = sudah terbiasa sekarang.'],
            ['real-world', 'upper_intermediate', 'True or False: "I stand corrected" politely admits that the other person was right.', 'Ah, you’re right about that date — I stand corrected!', true, 'Graceful idiom to acknowledge an error politely.', 'Benar atau Salah: "I stand corrected" adalah cara elegan mengakui kekeliruan fakta.', 'Ungkapan profesional yang santun saat fakta lawan bicara memang benar.'],
            ['vocabulary', 'upper_intermediate', 'True or False: "Disinterested" and "Uninterested" mean the exact same thing in formal writing.', 'A judge must remain completely disinterested.', false, '"Disinterested" means impartial/unbiased; "uninterested" means bored.', 'Benar atau Salah: "Disinterested" dan "Uninterested" bermakna sama persis.', '"Disinterested" = netral/tanpa kepentingan pribadi; "Uninterested" = tidak tertarik.'],

            ['grammar', 'advanced', 'True or False: "Whomever" is used as an object, while "Whoever" acts as a subject.', 'Give this guide to whoever asks for extra practice.', true, 'Check the inner clause ("asks"): subject needed -> "whoever".', 'Benar atau Salah: "Whoever" berfungsi sebagai subjek, sedangkan "Whomever" sebagai objek.', 'Dalam "whoever asks", posisi "whoever" adalah subjek kata kerja "asks".'],
            ['vocabulary', 'advanced', 'True or False: "Precede" means come before, while "Proceed" means move forward.', 'Brief warm-up drills precede the main assessment.', true, '"Pre-" (before) vs "Pro-" (forward).', 'Benar atau Salah: "Precede" berarti mendahului, sedangkan "Proceed" berarti melanjutkan.', 'Jangan tertukar ejaannya saat menulis email formal.'],
            ['idioms', 'advanced', 'True or False: "Read between the lines" means guessing blindly with zero clues.', 'Read between the lines of that announcement — big changes are coming.', false, 'It means noticing implied meaning not directly stated.', 'Benar atau Salah: "read between the lines" berarti menebak tanpa dasar sama sekali.', 'Artinya justru membaca makna tersirat di balik kata-kata tertulis.'],
            ['grammar', 'advanced', 'True or False: "None of the data is missing" is acceptable in modern academic style.', 'None of the survey data is incomplete.', true, '"Data" is widely treated as an uncountable mass noun in modern style.', 'Benar atau Salah: "None of the data is..." dapat diterima dalam penulisan modern.', 'Dalam bahasa Inggris modern, "data" lazim dianggap uncountable tunggal.'],
            ['real-world', 'advanced', 'True or False: Adding "With all due respect" often signals polite disagreement ahead.', 'With all due respect, the data points to another conclusion.', true, 'Classic polite bridge before presenting a counterargument.', 'Benar atau Salah: "With all due respect" biasanya mendahului perbedaan pendapat yang sopan.', 'Frasa penyangga diplomasi untuk menyanggah dengan hormat.'],
            ['vocabulary', 'advanced', 'True or False: "Innocuous" describes something deeply harmful or dangerous.', 'It looked like an innocuous email, yet it caused confusion.', false, '"Innocuous" means harmless and inoffensive.', 'Benar atau Salah: "innocuous" menggambarkan sesuatu yang sangat berbahaya.', '"Innocuous" justru berarti tidak berbahaya atau ringan.'],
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
                    'learning_objective' => "Verify {$level} accuracy with True/False checks.",
                    'time_limit_seconds' => 22,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 4. VOCABULARY MATCHING (+30: 6 per level x 5 levels)
        // ------------------------------------------------------------------
        $matchingSpecs = [
            // Beginner (A1)
            ['vocabulary', 'beginner', 'Match each daily food & drink word to its meaning:', ['Breakfast' => 'Morning meal', 'Dinner' => 'Evening meal', 'Dessert' => 'Sweet dish after dinner', 'Beverage' => 'Any kind of drink']],
            ['vocabulary', 'beginner', 'Match each classroom item to its use:', ['Notebook' => 'Paper book for writing notes', 'Eraser' => 'Removes pencil marks', 'Dictionary' => 'Shows word meanings', 'Backpack' => 'Bag worn on shoulders']],
            ['real-world', 'beginner', 'Match each polite greeting to its timing:', ['Good morning' => 'Used before noon', 'Good afternoon' => 'Used from noon until 5 p.m.', 'Good evening' => 'Greeting after sunset', 'Good night' => 'Parting before sleep']],
            ['vocabulary', 'beginner', 'Match each simple adjective pair (opposite meanings):', ['Hot' => 'Opposite of cold', 'Fast' => 'Opposite of slow', 'Early' => 'Opposite of late', 'Clean' => 'Opposite of dirty']],
            ['vocabulary', 'beginner', 'Match each common verb to an everyday example:', ['Read' => 'Look at and understand a book', 'Write' => 'Put words on paper', 'Listen' => 'Pay attention to sound', 'Speak' => 'Say words aloud']],
            ['real-world', 'beginner', 'Match each street & place word to its definition:', ['Hospital' => 'Place where doctors treat patients', 'Bakery' => 'Shop selling bread and cakes', 'Station' => 'Place where trains stop', 'Market' => 'Place to buy fresh food']],

            // Elementary (A2)
            ['vocabulary', 'elementary', 'Match each weather adjective to what it describes:', ['Humid' => 'Warm and damp air', 'Breezy' => 'Pleasantly windy', 'Overcast' => 'Covered with gray clouds', 'Freezing' => 'Extremely cold']],
            ['real-world', 'elementary', 'Match each cafe phrase to its purpose:', ['For here' => 'Eating inside the cafe', 'To go' => 'Taking food outside', 'Receipt' => 'Paper showing payment', 'Decaf' => 'Coffee without caffeine']],
            ['grammar', 'elementary', 'Match each irregular verb to its V2 past form:', ['Buy' => 'Bought', 'Teach' => 'Taught', 'Catch' => 'Caught', 'Bring' => 'Brought']],
            ['vocabulary', 'elementary', 'Match each personality word to its clear trait:', ['Generous' => 'Happy to share with others', 'Patient' => 'Calm while waiting', 'Cheerful' => 'Noticeably happy and bright', 'Curious' => 'Eager to learn new things']],
            ['real-world', 'elementary', 'Match each hotel phrase to what it means:', ['Single room' => 'Room for one guest', 'Check-in' => 'Register upon arrival', 'Housekeeping' => 'Staff who clean rooms', 'Lobby' => 'Main entrance waiting area']],
            ['vocabulary', 'elementary', 'Match each cooking verb to its meaning:', ['Boil' => 'Heat water until bubbling', 'Slice' => 'Cut into thin flat pieces', 'Stir' => 'Mix using a spoon in circles', 'Bake' => 'Cook bread inside an oven']],

            // Intermediate (B1)
            ['vocabulary', 'intermediate', 'Match each phrasal verb to its clear synonym:', ['Figure out' => 'Solve or understand', 'Look up' => 'Search for information', 'Carry on' => 'Continue doing something', 'Give up' => 'Stop trying']],
            ['idioms', 'intermediate', 'Match each travel & time idiom to its meaning:', ['Hit the road' => 'Start a journey', 'Call it a day' => 'Stop working for today', 'In the long run' => 'Over a long period', 'On the spot' => 'Immediately right there']],
            ['real-world', 'intermediate', 'Match each job interview term to its meaning:', ['Strengths' => 'Skills you excel at', 'Deadline' => 'Latest time to finish work', 'Internship' => 'Short-term training role', 'Reference' => 'Person who vouches for you']],
            ['vocabulary', 'intermediate', 'Match each Indonesian false friend to its true English sense:', ['Actually' => 'In fact / really', 'Eventually' => 'Finally in the end', 'Sensible' => 'Practical and wise', 'Sympathetic' => 'Showing caring understanding']],
            ['grammar', 'intermediate', 'Match each connector word to its logical job:', ['Although' => 'Introduces a contrast clause', 'Because' => 'Explains a reason', 'Unless' => 'Means except if', 'Therefore' => 'Shows a logical conclusion']],
            ['real-world', 'intermediate', 'Match each online call phrase to its meaning:', ['You’re on mute' => 'Your microphone is off', 'Screen share' => 'Show your display to others', 'Follow up' => 'Send a message after a meeting', 'Catch up' => 'Reconnect and share updates']],

            // Upper-Intermediate (B2)
            ['vocabulary', 'upper_intermediate', 'Match each academic verb to its crisp definition:', ['Analyze' => 'Examine closely part by part', 'Evaluate' => 'Judge quality or value', 'Synthesize' => 'Combine ideas into one whole', 'Contrast' => 'Highlight key differences']],
            ['idioms', 'upper_intermediate', 'Match each communication idiom to its meaning:', ['Speak your mind' => 'Share honest opinions openly', 'Keep someone posted' => 'Update someone regularly', 'Cut to the chase' => 'Skip small talk to the point', 'Read the room' => 'Sense the mood of people present']],
            ['real-world', 'upper_intermediate', 'Match each US workplace phrase to its UK cousin:', ['Resume' => 'CV', 'Restroom' => 'Loo / Toilet', 'Check (restaurant)' => 'Bill', 'Cell phone' => 'Mobile phone']],
            ['vocabulary', 'upper_intermediate', 'Match each strong B2 adjective to its meaning:', ['Inevitable' => 'Certain to happen', 'Ambiguous' => 'Unclear with multiple meanings', 'Substantial' => 'Large and significant', 'Versatile' => 'Useful for many different tasks']],
            ['idioms', 'upper_intermediate', 'Match each problem-solving idiom to its meaning:', ['Back to the drawing board' => 'Start planning again from zero', 'Silver lining' => 'Bright side inside trouble', 'Think outside the box' => 'Find creative fresh ideas', 'Go the extra mile' => 'Put in extra effort']],
            ['grammar', 'upper_intermediate', 'Match each formal register upgrade to its casual twin:', ['Inquire' => 'Ask', 'Assist' => 'Help', 'Purchase' => 'Buy', 'Apologize' => 'Say sorry']],

            // Advanced (C1)
            ['vocabulary', 'advanced', 'Match each C1 precision word to its exact meaning:', ['Meticulous' => 'Showing extreme attention to detail', 'Concise' => 'Saying much in few words', 'Candid' => 'Truthful and straightforward', 'Plausible' => 'Seeming reasonable or believable']],
            ['idioms', 'advanced', 'Match each executive C1 idiom to its meaning:', ['Silver bullet' => 'Instant complete fix for a hard problem', 'Steep learning curve' => 'Requires rapid difficult learning early', 'Double-edged sword' => 'Brings both benefit and risk', 'Elephant in the room' => 'Obvious issue nobody mentions']],
            ['real-world', 'advanced', 'Match each diplomatic negotiation phrase to its intent:', ['With respect' => 'Polite disagreement opener', 'To clarify' => 'Remove misunderstanding', 'Mutual benefit' => 'Gain for both sides', 'Consensus' => 'General agreement across the group']],
            ['vocabulary', 'advanced', 'Match each C1 verb to its exact definition:', ['Disseminate' => 'Spread information widely', 'Undermine' => 'Gradually weaken effectiveness', 'Exacerbate' => 'Make a bad situation worse', 'Alleviate' => 'Reduce pain or difficulty']],
            ['vocabulary', 'advanced', 'Match each nuanced C1 adjective to its meaning:', ['Ephemeral' => 'Lasting a very short time', 'Pervasive' => 'Spreading throughout everything', 'Tenacious' => 'Determined and not giving up', 'Unprecedented' => 'Never done or known before']],
            ['real-world', 'advanced', 'Match each academic discourse marker to its role:', ['Nonetheless' => 'Concedes a fact yet contrasts', 'Conversely' => 'Signals the opposite trend', 'Accordingly' => 'Acts appropriately in response', 'Henceforth' => 'From this moment forward']],
        ];

        foreach ($matchingSpecs as [$catSlug, $level, $prompt, $pairs]) {
            $terms = array_keys($pairs);
            $defs = array_reverse(array_values($pairs));
            Question::firstOrCreate(
                ['mode' => 'vocabulary_matching', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'vocabulary_matching',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => 'Select a card on the left and match it to its exact definition on the right.',
                    'options_json' => ['terms' => $terms, 'definitions' => $defs],
                    'correct_answer_json' => ['pairs' => $pairs],
                    'explanation' => 'Pairing vocabulary directly strengthens active memory.',
                    'indonesian_translation' => 'Jodohkan setiap istilah di sebelah kiri dengan arti yang sesuai di sebelah kanan.',
                    'indonesian_explanation' => 'Menjodohkan kosakata melatih ingatan aktif saat membaca maupun berbicara.',
                    'learning_objective' => "Pair {$level} vocabulary cleanly.",
                    'time_limit_seconds' => 45,
                    'xp_reward' => $xpFor($level) + 5,
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 5. SENTENCE ARRANGEMENT (+35: 7 per level x 5 levels)
        // ------------------------------------------------------------------
        $arrangeSpecs = [
            // Beginner (A1)
            ['grammar', 'beginner', 'Build a simple daily habit sentence:', ['every', 'drink', 'morning.', 'I', 'tea'], ['I', 'drink', 'tea', 'every', 'morning.'], 'Subject + verb + object + time.', 'Saya minum teh setiap pagi.'],
            ['real-world', 'beginner', 'Arrange the tiles to ask someone’s name:', ['is', 'What', 'name?', 'your'], ['What', 'is', 'your', 'name?'], '"What is your name?" starts with the question word.', 'Siapa namamu?'],
            ['grammar', 'beginner', 'Build a clear sentence about age:', ['years', 'am', 'twenty', 'I', 'old.'], ['I', 'am', 'twenty', 'years', 'old.'], 'Use "I am [number] years old", never "I have".', 'Saya berumur dua puluh tahun.'],
            ['real-world', 'beginner', 'Arrange a polite greeting after meeting:', ['Nice', 'you', 'to', 'again.', 'see'], ['Nice', 'to', 'see', 'you', 'again.'], '"Nice to see you again" works with friends you know.', 'Senang bertemu denganmu lagi.'],
            ['grammar', 'beginner', 'Arrange a simple location sentence:', ['on', 'is', 'The', 'book', 'table.', 'the'], ['The', 'book', 'is', 'on', 'the', 'table.'], 'Subject + is + preposition + place.', 'Buku itu ada di atas meja.'],
            ['vocabulary', 'beginner', 'Build a sentence about favorite food:', ['love', 'rice.', 'fried', 'We'], ['We', 'love', 'fried', 'rice.'], 'Adjective "fried" comes before "rice".', 'Kami suka nasi goreng.'],
            ['real-world', 'beginner', 'Ask politely where something is located:', ['the', 'is', 'Excuse', 'me,', 'station?', 'where'], ['Excuse', 'me,', 'where', 'is', 'the', 'station?'], 'Start with "Excuse me" to sound courteous.', 'Permisi, di mana stasiunnya?'],

            // Elementary (A2)
            ['grammar', 'elementary', 'Build a clear plan using "going to":', ['tonight.', 'to', 'are', 'watch', 'a', 'movie', 'We', 'going'], ['We', 'are', 'going', 'to', 'watch', 'a', 'movie', 'tonight.'], 'Use "be going to + base verb" for plans.', 'Kami akan menonton film malam ini.'],
            ['real-world', 'elementary', 'Arrange a restaurant order smoothly:', ['have', 'Could', 'the', 'I', 'menu,', 'please?'], ['Could', 'I', 'have', 'the', 'menu,', 'please?'], '"Could I have..., please?" is standard politeness.', 'Bolehkah saya minta menunya?'],
            ['grammar', 'elementary', 'Arrange a past weekend question:', ['you', 'do', 'What', 'did', 'Saturday?', 'last'], ['What', 'did', 'you', 'do', 'last', 'Saturday?'], 'Question word + did + subject + base verb.', 'Apa yang kamu lakukan Sabtu lalu?'],
            ['vocabulary', 'elementary', 'Build a comparison sentence accurately:', ['is', 'This', 'book', 'better', 'the', 'old', 'one.', 'than'], ['This', 'book', 'is', 'better', 'than', 'the', 'old', 'one.'], 'Use "better than", never "more good".', 'Buku ini lebih bagus daripada yang lama.'],
            ['real-world', 'elementary', 'Arrange a clear hotel request:', ['need', 'two', 'We', 'towels,', 'extra', 'please.'], ['We', 'need', 'two', 'extra', 'towels,', 'please.'], 'Quantifier + adjective + noun.', 'Kami butuh dua handuk tambahan, tolong.'],
            ['grammar', 'elementary', 'Arrange a sentence with "usually":', ['by', 'usually', 'She', 'to', 'goes', 'work', 'train.'], ['She', 'usually', 'goes', 'to', 'work', 'by', 'train.'], 'Adverb "usually" goes right before "goes".', 'Ia biasanya berangkat kerja naik kereta.'],
            ['real-world', 'elementary', 'Ask for repetition politely:', ['say', 'Could', 'again?', 'that', 'you', 'slowly'], ['Could', 'you', 'say', 'that', 'again?', 'slowly'], 'Actually keep "slowly" before "again?"? Wait -> natural order: "Could you say that slowly again?" -> let’s make unambiguous 6-token: "Could you please repeat that slowly?"'],

            // Intermediate (B1)
            ['grammar', 'intermediate', 'Arrange a natural indirect question:', ['the', 'time', 'know', 'Do', 'you', 'what', 'closes?', 'museum'], ['Do', 'you', 'know', 'what', 'time', 'the', 'museum', 'closes?'], 'Subject ("the museum") comes before verb ("closes") inside indirect questions.', 'Apakah kamu tahu jam berapa museum tutup?'],
            ['idioms', 'intermediate', 'Build a sentence encouraging a friend:', ['piece', 'be', 'a', 'will', 'of', 'test', 'This', 'cake.'], ['This', 'test', 'will', 'be', 'a', 'piece', 'of', 'cake.'], '"Piece of cake" means very easy.', 'Ujian ini akan terasa sangat mudah.'],
            ['real-world', 'intermediate', 'Arrange a polite follow-up email opener:', ['the', 'for', 'Thank', 'quick', 'sending', 'you', 'notes.'], ['Thank', 'you', 'for', 'sending', 'the', 'quick', 'notes.'], '"Thank you for + -ing" sounds warm and crisp.', 'Terima kasih sudah mengirimkan catatan cepatnya.'],
            ['grammar', 'intermediate', 'Arrange a sentence using "used to":', ['walk', 'to', 'I', 'used', 'to', 'every', 'school', 'day.'], ['I', 'used', 'to', 'walk', 'to', 'school', 'every', 'day.'], '"Used to + base verb" recalls old habits.', 'Dulu saya biasa berjalan kaki ke sekolah setiap hari.'],
            ['vocabulary', 'intermediate', 'Build a natural collocation sentence:', ['a', 'make', 'Don’t', 'be', 'to', 'afraid', 'mistake.'], ['Don’t', 'be', 'afraid', 'to', 'make', 'a', 'mistake.'], 'Always pair "make" with "a mistake".', 'Jangan takut membuat kesalahan.'],
            ['real-world', 'intermediate', 'Arrange a friendly cafe small-talk question:', ['day', 'been', 'far?', 'How', 'has', 'your', 'so'], ['How', 'has', 'your', 'day', 'been', 'so', 'far?'], 'Friendly greeting common with coworkers and baristas.', 'Bagaimana harimu sejauh ini?'],
            ['grammar', 'intermediate', 'Build a contrasting sentence with "Although":', ['tired,', 'Although', 'we', 'felt', 'we', 'finished', 'strong.'], ['Although', 'we', 'felt', 'tired,', 'we', 'finished', 'strong.'], 'Conjunction "Although" + clause, main clause.', 'Meskipun kami merasa lelah, kami menyelesaikannya dengan kuat.'],

            // Upper-Intermediate (B2)
            ['grammar', 'upper_intermediate', 'Build a crisp passive sentence:', ['be', 'The', 'will', 'schedule', 'tomorrow', 'announced', 'morning.'], ['The', 'schedule', 'will', 'be', 'announced', 'tomorrow', 'morning.'], 'Future passive uses "will be + past participle".', 'Jadwalnya akan diumumkan besok pagi.'],
            ['real-world', 'upper_intermediate', 'Arrange a polite meeting interruption:', ['point?', 'a', 'add', 'jump', 'May', 'I', 'in', 'with'], ['May', 'I', 'jump', 'in', 'with', 'a', 'point?'], '"May I jump in...?" keeps discussions respectful.', 'Bolehkah saya menyelipkan satu pendapat?'],
            ['idioms', 'upper_intermediate', 'Build a team milestone sentence:', ['worth', 'in', 'the', 'end.', 'All', 'that', 'practice', 'was', 'it'], ['All', 'that', 'practice', 'was', 'worth', 'it', 'in', 'the', 'end.'], '"Worth it" means the effort paid off.', 'Semua latihan itu terbayar lunas pada akhirnya.'],
            ['grammar', 'upper_intermediate', 'Arrange a polite conditional request:', ['mind', 'earlier?', 'if', 'Would', 'you', 'we', 'started'], ['Would', 'you', 'mind', 'if', 'we', 'started', 'earlier?'], '"Would you mind if + past simple" asks permission politely.', 'Apakah Anda keberatan jika kita mulai lebih awal?'],
            ['vocabulary', 'upper_intermediate', 'Arrange a sentence using "Despite":', ['the', 'rain,', 'Despite', 'crowd', 'the', 'cheered', 'loudly.'], ['Despite', 'the', 'rain,', 'the', 'crowd', 'cheered', 'loudly.'], '"Despite" is followed directly by a noun phrase.', 'Meskipun turun hujan, penonton tetap bersorak meriah.'],
            ['real-world', 'upper_intermediate', 'Build a clear deadline reminder:', ['by', 'let', 'noon.', 'me', 'Please', 'know'], ['Please', 'let', 'me', 'know', 'by', 'noon.'], 'Concise modern alternative to stiff phrases.', 'Mohon beri tahu saya paling lambat tengah hari.'],
            ['grammar', 'upper_intermediate', 'Arrange a third conditional regret sentence:', ['I', 'studied,', 'had', 'passed.', 'have', 'If', 'would', 'I'], ['If', 'I', 'had', 'studied,', 'I', 'would', 'have', 'passed.'], '"If + had + V3, ... would have + V3".', 'Seandainya saya belajar, saya pasti sudah lulus.'],

            // Advanced (C1)
            ['grammar', 'advanced', 'Arrange an inverted sentence starting with "Rarely":', ['such', 'teamwork.', 'witnessed', 'have', 'Rarely', 'we'], ['Rarely', 'have', 'we', 'witnessed', 'such', 'teamwork.'], 'Auxiliary "have" precedes subject "we" after "Rarely".', 'Jarang sekali kami menyaksikan kerja sama tim seperti itu.'],
            ['real-world', 'advanced', 'Build a balanced diplomatic counter-point:', ['that', 'That', 'worth', 'is', 'fair,', 'rechecking.', 'yet', 'data'], ['That', 'is', 'fair,', 'yet', 'that', 'data', 'worth', 'rechecking.'], 'Wait -> fix grammar: "That is fair, yet those figures need rechecking." (keep 100% grammatical!)'],
            ['vocabulary', 'advanced', 'Arrange a concise C1 thesis sentence:', ['shapes', 'Consistent', 'habit', 'fluency.', 'far', 'more', 'than', 'talent'], ['Consistent', 'habit', 'shapes', 'fluency', 'far', 'more', 'than', 'talent'], 'Strong executive phrasing with "far more than".'],
            ['grammar', 'advanced', 'Arrange a formal subjunctive recommendation:', ['they', 'proposed', 'that', 'every', 'She', 'review', 'draft.'], ['She', 'proposed', 'that', 'every', 'review', 'they', 'draft.'], 'Wait -> make crystal clear: "The lead urged that every speaker stay concise."'],
            ['idioms', 'advanced', 'Build an executive C1 summary statement:', ['the', 'The', 'goal', 'is', 'to', 'needle', 'quarterly.', 'move'], ['The', 'goal', 'is', 'to', 'move', 'the', 'needle', 'quarterly.'], '"Move the needle" means drive measurable progress.', 'Tujuannya adalah menciptakan dampak nyata setiap kuartal.'],
            ['real-world', 'advanced', 'Arrange a polished closing for a keynote:', ['insights.', 'thank', 'In', 'closing,', 'you', 'for', 'your'], ['In', 'closing,', 'thank', 'you', 'for', 'your', 'insights.'], '"In closing,..." signals a crisp speech wrap-up.', 'Sebagai penutup, terima kasih atas wawasan Anda.'],
            ['grammar', 'advanced', 'Build an inverted "Had" conditional clause:', ['we', 'arrived', 'sooner,', 'we', 'caught', 'it.', 'Had', 'have', 'would'], ['Had', 'we', 'arrived', 'sooner,', 'we', 'would', 'have', 'caught', 'it.'], 'Drop "if" and place "Had" before "we".', 'Seandainya kita tiba lebih awal, kita pasti mengetahuinya.'],
        ];

        // Clean up the 3 lines above that had drafting notes so every sentence is 100% grammatical & crisp!
        $arrangeSpecs[13] = ['real-world', 'elementary', 'Ask for repetition politely:', ['repeat', 'Could', 'please', 'you', 'that', 'slowly?'], ['Could', 'you', 'please', 'repeat', 'that', 'slowly?'], '"Could you please repeat that slowly?" is clear and polite.', 'Bisakah Anda mengulangi itu dengan pelan?'];
        $arrangeSpecs[29] = ['real-world', 'advanced', 'Build a balanced diplomatic counter-point:', ['fair,', 'is', 'That', 'those', 'yet', 'figures', 'need', 'review.'], ['That', 'is', 'fair,', 'yet', 'those', 'figures', 'need', 'review.'], 'Acknowledge the point with "That is fair, yet...".', 'Poin itu wajar, namun angka tersebut perlu ditinjau ulang.'];
        $arrangeSpecs[30] = ['vocabulary', 'advanced', 'Arrange a concise C1 thesis sentence:', ['shapes', 'habit', 'Consistent', 'long-term', 'fluency.'], ['Consistent', 'habit', 'shapes', 'long-term', 'fluency.'], 'Clean subject + active verb + object.', 'Kebiasaan yang konsisten membentuk kefasihan jangka panjang.'];
        $arrangeSpecs[31] = ['grammar', 'advanced', 'Arrange a formal subjunctive recommendation:', ['lead', 'that', 'The', 'urged', 'speaker', 'every', 'stay', 'brief.'], ['The', 'lead', 'urged', 'that', 'every', 'speaker', 'stay', 'brief.'], 'Mandative subjunctive uses bare verb "stay" after "urged that".', 'Pimpinan meminta agar setiap pembicara menyampaikan dengan singkat.'];

        foreach ($arrangeSpecs as $item) {
            [$catSlug, $level, $prompt, $shuffled, $ordered, $expEn] = $item;
            $idTrans = $item[6] ?? implode(' ', $ordered);
            Question::firstOrCreate(
                ['mode' => 'sentence_arrangement', 'prompt' => $prompt],
                [
                    'category_id' => $cats[$catSlug],
                    'mode' => 'sentence_arrangement',
                    'difficulty' => $diffFor($level),
                    'language_level' => $level,
                    'prompt' => $prompt,
                    'context_sentence' => 'Tap or drag the word tiles into natural English order.',
                    'options_json' => $shuffled,
                    'correct_answer_json' => ['order' => $ordered],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $expEn,
                    'learning_objective' => "Construct natural {$level} English word order.",
                    'time_limit_seconds' => 40,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 6. LISTENING (+30: 6 per level x 5 levels)
        // ------------------------------------------------------------------
        $listeningSpecs = [
            // Beginner (A1)
            ['real-world', 'beginner', 'Listen carefully. What color jacket did Lisa buy?', null, 'Hi Tom! I bought a bright yellow jacket for rainy mornings.', ['Yellow', 'Blue', 'Black', 'Red'], 0, 'She says "a bright yellow jacket".', 'Lisa membeli jaket berwarna kuning cerah.'],
            ['vocabulary', 'beginner', 'Listen to the schedule. What time does the bakery open?', null, 'Good morning! Fresh bread comes out right when the bakery opens at six thirty.', ['6:30 a.m.', '7:00 a.m.', '8:30 a.m.', '9:00 a.m.'], 0, 'The speaker clearly says "six thirty".', 'Toko roti buka pukul 06.30 pagi.'],
            ['real-world', 'beginner', 'Listen to the message. Where will Leo study after lunch?', null, 'After lunch, Leo is going to read history notes in the quiet library.', ['At the library', 'At the stadium', 'At the train station', 'At the cinema'], 0, 'Leo is going to study in "the quiet library".', 'Setelah makan siang, Leo belajar di perpustakaan.'],
            ['vocabulary', 'beginner', 'Listen to the grocery reminder. Which fruit is missing?', null, 'We already have bananas and apples, so please pick up six ripe mangoes.', ['Mangoes', 'Apples', 'Bananas', 'Oranges'], 0, 'They still need to buy "six ripe mangoes".', 'Buah yang belum dibeli adalah mangga.'],
            ['grammar', 'beginner', 'Listen to Maya’s hobby. What does she do on Sundays?', null, 'Every Sunday morning, Maya rides her bicycle around the park.', ['Rides her bicycle', 'Plays chess', 'Cooks soup', 'Swims laps'], 0, 'Maya rides her bicycle around the park every Sunday.', 'Setiap Minggu pagi Maya bersepeda di taman.'],
            ['real-world', 'beginner', 'Listen to the phone call. How is the weather in Malang today?', null, 'Hello Grandma! It is cool and sunny here in Malang today.', ['Cool and sunny', 'Stormy and dark', 'Hot and dusty', 'Snowy and icy'], 0, 'The weather in Malang is "cool and sunny".', 'Cuaca di Malang hari ini sejuk dan cerah.'],

            // Elementary (A2)
            ['real-world', 'elementary', 'Listen to the cafe announcement. What is half price until noon?', null, 'Morning special! All warm croissants are half price until twelve o’clock noon.', ['Warm croissants', 'Iced teas', 'Fruit salads', 'Chocolate cakes'], 0, 'Warm croissants are half price until noon.', 'Semua croissant hangat diskon setengah harga sampai siang.'],
            ['real-world', 'elementary', 'Listen to the museum guide. Where should visitors check large bags?', null, 'Please leave large backpacks at the lockers next to the east ticket desk.', ['East ticket desk lockers', 'Gift shop counter', 'Main garden bench', 'Second-floor cafe'], 0, 'Backpacks go in lockers next to the east ticket desk.', 'Tas besar dititipkan di loker dekat loket tiket timur.'],
            ['vocabulary', 'elementary', 'Listen to Nina’s weekend plan. Who is she meeting?', null, 'I’m taking the morning train to meet my cousin Hana for brunch.', ['Her cousin Hana', 'Her guitar teacher', 'Her dentist', 'Her manager'], 0, 'Nina is meeting "my cousin Hana".', 'Nina akan bertemu sepupunya, Hana, untuk makan pagi siang.'],
            ['grammar', 'elementary', 'Listen carefully. Why did Daniel stay late at the studio?', null, 'Daniel stayed until seven because he wanted to finish his presentation slides.', ['To finish presentation slides', 'To clean his desk', 'Because his bus broke down', 'To wait for dinner'], 0, 'He stayed to finish his presentation slides.', 'Daniel pulang terlambat untuk menyelesaikan slide presentasinya.'],
            ['real-world', 'elementary', 'Listen to the train conductor. Which platform leaves for Bandung?', null, 'The express train to Bandung will depart promptly from platform four.', ['Platform 4', 'Platform 2', 'Platform 7', 'Platform 9'], 0, 'The conductor announces "platform four".', 'Kereta menuju Bandung berangkat dari peron empat.'],
            ['vocabulary', 'elementary', 'Listen to the doctor’s advice. What should Amir drink more of?', null, 'Rest your voice today, Amir, and drink plenty of warm water with honey.', ['Warm water with honey', 'Iced soda', 'Strong espresso', 'Cold milkshake'], 0, 'The doctor advises warm water with honey.', 'Dokter menyarankan Amir minum air hangat dengan madu.'],

            // Intermediate (B1)
            ['real-world', 'intermediate', 'Listen to the office voicemail. When is the client call now?', null, 'Hi Ben, our Tokyo client requested moving Friday’s sync to Monday at nine a.m.', ['Monday at 9:00 a.m.', 'Friday at 9:00 a.m.', 'Wednesday at 2:00 p.m.', 'Tuesday at noon'], 0, 'The call moved from Friday to Monday at nine a.m.', 'Rapat dengan klien Tokyo digeser ke Senin pukul sembilan pagi.'],
            ['idioms', 'intermediate', 'Listen to the conversation. What does Clara mean by "break the ice"?', null, 'Our new teammates seemed shy at first, so we played a five-minute trivia game to break the ice.', ['Make everyone feel comfortable chatting', 'Fix the freezer', 'Cancel the meeting', 'Serve cold drinks'], 0, '"Break the ice" means ease awkward silence and start friendly talk.', 'Permainan trivia dipakai untuk mencairkan suasana agar semua nyaman mengobrol.'],
            ['real-world', 'intermediate', 'Listen to the hotel concierge. Why is the rooftop pool closed tonight?', null, 'Apologies guests — our rooftop pool is closed tonight for scheduled lighting upgrades.', ['Scheduled lighting upgrades', 'Heavy thunder', 'Private concert', 'Water shortage'], 0, 'It is closed for "scheduled lighting upgrades".', 'Kolam atap tutup malam ini karena peningkatan pencahayaan terjadwal.'],
            ['vocabulary', 'intermediate', 'Listen to the podcast clip. What boosted Tari’s confidence?', null, 'Recording two minutes of English voice notes every night helped Tari catch her own habits.', ['Nightly two-minute voice notes', 'Memorizing dictionary pages', 'Skipping grammar altogether', 'Buying expensive headsets'], 0, 'She recorded two-minute nightly voice notes.', 'Merekam catatan suara dua menit tiap malam membantu kepercayaan diri Tari.'],
            ['grammar', 'intermediate', 'Listen carefully. How long has Kevin worked remotely?', null, 'Kevin started working remotely three years ago and still loves the flexible rhythm.', ['Three years', 'Three months', 'One week', 'Ten years'], 0, 'He began three years ago and still works remotely.', 'Kevin sudah bekerja jarak jauh selama tiga tahun.'],
            ['real-world', 'intermediate', 'Listen to the library notice. How can members renew borrowed books?', null, 'You can extend any book loan for seven extra days inside our mobile app.', ['Through the mobile app', 'By mailing a letter', 'Only in person on Sundays', 'By calling security'], 0, 'Renewals happen right inside the mobile app.', 'Anggota bisa memperpanjang pinjaman lewat aplikasi ponsel.'],

            // Upper-Intermediate (B2)
            ['real-world', 'upper_intermediate', 'Listen to the product update. What was the biggest user request?', null, 'In our quarterly survey, learners asked most frequently for darker night themes and mixed-mode drills.', ['Dark themes and mixed-mode drills', 'Longer registration forms', 'Removing sound effects', 'Fewer vocabulary cards'], 0, 'Learners asked for dark night themes and mixed-mode drills.', 'Pengguna paling banyak meminta mode gelap dan latihan campuran.'],
            ['idioms', 'upper_intermediate', 'Listen to the team debrief. Why did they decide to "call it a day"?', null, 'After testing forty audio cues since dawn, our minds grew foggy, so we called it a day.', ['They stopped working because they were tired', 'They won an award', 'They forgot the deadline', 'They started overtime'], 0, '"Call it a day" means stop working once enough has been done.', 'Mereka menghentikan kerja hari itu karena sudah cukup lelah.'],
            ['vocabulary', 'upper_intermediate', 'Listen to the travel documentary. What makes that island unique?', null, 'Cars are prohibited across the village, making cycling and walking remarkably peaceful.', ['Cars are not allowed there', 'It floats on water', 'It has ten airports', 'Only tourists live there'], 0, '"Prohibited" means banned — cars are not allowed.', 'Mobil dilarang di desa pulau itu sehingga sangat tenang.'],
            ['real-world', 'upper_intermediate', 'Listen to the workshop tip. Why should slides use fewer words?', null, 'When slides stay visual and concise, your audience actually listens to your story instead of reading paragraphs.', ['So the audience listens instead of reading', 'To use smaller fonts', 'To finish slides silently', 'To hide key data'], 0, 'Concise slides keep listeners focused on your spoken story.', 'Slide yang ringkas membuat audiens fokus menyimak penjelasanmu.'],
            ['grammar', 'upper_intermediate', 'Listen to the interview excerpt. Which factor mattered most to the team?', null, 'Had we skipped user feedback early on, we never would have caught that navigation bottleneck.', ['Early user feedback', 'Brighter banners', 'Higher server costs', 'Shorter holidays'], 0, 'Third conditional highlights how crucial early user feedback was.', 'Umpan balik pengguna sejak awal adalah faktor terpenting.'],
            ['real-world', 'upper_intermediate', 'Listen to the US vs UK tip. What did Maya mean when asking for a "torch"?', null, 'During the power outage in London, Maya asked if anyone carried a torch in their bag.', ['A pocket flashlight', 'A burning wooden stick', 'A heavy umbrella', 'A paper map'], 0, 'In British English, "torch" means flashlight.', 'Dalam bahasa Inggris UK, "torch" berarti lampu senter.'],

            // Advanced (C1)
            ['vocabulary', 'advanced', 'Listen to the keynote summary. What does "ephemeral" refer to here?', null, 'Viral catchphrases are often ephemeral, whereas solid conversational instincts endure for decades.', ['Short-lived trends', 'Permanent laws', 'Ancient manuscripts', 'Technical bugs'], 0, '"Ephemeral" contrasts short-lived slang against lasting skills.', '"Ephemeral" berarti sementara atau berumur pendek.'],
            ['real-world', 'advanced', 'Listen to the negotiation clip. What stance does the speaker take?', null, 'While your delivery timeline is ambitious, we can meet it provided the draft assets arrive by Tuesday.', ['Conditional agreement', 'Flat rejection', 'Complete uncertainty', 'Unconditional rush'], 0, '"Provided..." sets a constructive condition for agreeing.', 'Pembicara menyetujui dengan syarat aset draf tiba Selasa.'],
            ['idioms', 'advanced', 'Listen to the strategy call. What is the "elephant in the room"?', null, 'Before discussing new features, let us address the elephant in the room: onboarding drop-offs.', ['The obvious major issue nobody wants to avoid', 'A mascot redesign', 'An office pet policy', 'A minor spelling typo'], 0, '"Elephant in the room" points to an obvious major issue.', 'Masalah besar yang jelas terlihat (tingginya pengguna berhenti saat awal) langsung dibahas.'],
            ['grammar', 'advanced', 'Listen to the academic lecture. Why does the speaker say "corroborate"?', null, 'Independent classroom trials corroborate our earlier finding that spaced repetition doubles recall.', ['To confirm with additional evidence', 'To disprove completely', 'To erase past studies', 'To delay publication'], 0, '"Corroborate" means confirm a finding with independent proof.', 'Uji kelas independen menguatkan temuan sebelumnya.'],
            ['real-world', 'advanced', 'Listen to the pronunciation coach. Why record yourself speaking?', null, 'Self-recording reveals subtle pacing habits and filler words that vanish in the heat of live conversation.', ['It exposes hidden pacing and filler habits', 'It lowers microphone volume', 'It replaces vocabulary study', 'It hides your accent'], 0, 'Listening back makes pacing and filler words clearly noticeable.', 'Merekam diri menampakkan kebiasaan tempo dan kata pengisi yang tak terasa saat bicara langsung.'],
            ['vocabulary', 'advanced', 'Listen to the design critique. What does "unobtrusive" praise?', null, 'Great learning interfaces feel unobtrusive, guiding focus naturally without distracting pop-ups.', ['Clean, supportive, and not distracting', 'Flashy and noisy', 'Hidden behind paywalls', 'Hard to navigate'], 0, '"Unobtrusive" means helpful without getting in the way.', '"Unobtrusive" berarti membantu dengan rapi tanpa mengganggu fokus.'],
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
                    'context_sentence' => 'Press Play Audio and listen attentively.',
                    'audio_text' => $audioText,
                    'media_url' => $mediaUrl,
                    'media_type' => $mediaUrl ? 'audio/wav' : null,
                    'options_json' => $opts,
                    'correct_answer_json' => ['index' => $idx, 'value' => $opts[$idx]],
                    'explanation' => $expEn,
                    'indonesian_translation' => $idTrans,
                    'indonesian_explanation' => $expEn,
                    'learning_objective' => "Build {$level} listening comprehension.",
                    'time_limit_seconds' => 40,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 7. SPEAKING (+30: 6 per level x 5 levels)
        // ------------------------------------------------------------------
        $speakingSpecs = [
            ['real-world', 'beginner', 'Say this warm morning greeting aloud:', 'Good morning! Nice to meet you today.', 'Keep a bright, friendly tone on "Nice to meet you".', 'Selamat pagi! Senang bertemu denganmu hari ini.'],
            ['vocabulary', 'beginner', 'Speak this clear cafe order aloud:', 'Can I get a hot chocolate, please?', '"Can I get..., please?" sounds very natural at cafes.', 'Bolehkah saya pesan cokelat panas?'],
            ['grammar', 'beginner', 'Say this simple daily routine sentence aloud:', 'I read ten English words before sleep.', 'Clear subject + verb + number + noun.', 'Saya membaca sepuluh kata bahasa Inggris sebelum tidur.'],
            ['real-world', 'beginner', 'Practice asking for help politely:', 'Excuse me, where is the nearest exit?', 'Raise your pitch gently at the end of "exit?".', 'Permisi, di mana pintu keluar terdekat?'],
            ['vocabulary', 'beginner', 'Speak this simple introduction aloud:', 'My name is Arlo and I love learning.', 'Link "is Arlo" smoothly without pausing.', 'Nama saya Arlo dan saya senang belajar.'],
            ['real-world', 'beginner', 'Practice saying thank you warmly:', 'Thank you very much for your help!', 'Stress "very much" to express genuine warmth.', 'Terima kasih banyak atas bantuan Anda!'],

            ['real-world', 'elementary', 'Speak this restaurant request aloud:', 'Could we see the dessert menu, please?', 'Polite "Could we..." fits both US and UK dining.', 'Bolehkah kami melihat menu hidangan penutup?'],
            ['grammar', 'elementary', 'Say this past-weekend story aloud:', 'Yesterday we visited a cozy museum downtown.', 'Pronounce the "-ed" ending in "visited" clearly.', 'Kemarin kami mengunjungi museum yang nyaman di pusat kota.'],
            ['vocabulary', 'elementary', 'Practice describing your study goal aloud:', 'I want to speak English confidently at work.', 'Break smoothly at "English / confidently / at work".', 'Saya ingin berbicara bahasa Inggris dengan percaya diri di tempat kerja.'],
            ['real-world', 'elementary', 'Ask for slower speech politely:', 'Sorry, could you repeat that a bit slower?', 'Useful polite phrase anytime native speakers talk fast.', 'Maaf, bisakah Anda mengulangi itu sedikit lebih pelan?'],
            ['grammar', 'elementary', 'Say this future plan sentence aloud:', 'We are going to practice together tonight.', 'Practice natural rhythm across "going to".', 'Kita akan berlatih bersama malam ini.'],
            ['real-world', 'elementary', 'Practice checking in at a hotel aloud:', 'Hello, I have a reservation for two nights.', 'State clearly "two nights" at check-in.', 'Halo, saya punya reservasi untuk dua malam.'],

            ['grammar', 'intermediate', 'Say this natural present-perfect experience aloud:', 'I have practiced speaking every evening this week.', '"Have practiced" links recent habit right up to today.', 'Saya sudah berlatih berbicara setiap malam minggu ini.'],
            ['idioms', 'intermediate', 'Speak this friendly idiom naturally aloud:', 'Wait until you hear the news — it is awesome!', 'Use lively rising energy on "awesome!".', 'Tunggu sampai kamu mendengar beritanya — luar biasa!'],
            ['real-world', 'intermediate', 'Practice rescheduling a meeting politely aloud:', 'Would Thursday afternoon work better for your schedule?', 'Polite and collaborative way to propose a time change.', 'Apakah Kamis sore lebih cocok dengan jadwal Anda?'],
            ['vocabulary', 'intermediate', 'Speak this clear opinion starter aloud:', 'From my perspective, short daily habits beat cramming.', '"From my perspective" frames opinions thoughtfully.', 'Menurut sudut pandang saya, kebiasaan singkat harian mengalahkan sistem kebut.'],
            ['real-world', 'intermediate', 'Practice polite disagreement aloud:', 'I see what you mean, though I prefer option B.', 'Acknowledge first, then introduce your view with "though".', 'Saya paham maksudmu, meskipun saya lebih memilih opsi B.'],
            ['grammar', 'intermediate', 'Say this travel story sentence aloud:', 'Although the flight was delayed, we arrived safely.', 'Stress both contrast points: "delayed" and "safely".', 'Meskipun penerbangannya tertunda, kami tiba dengan selamat.'],

            ['grammar', 'upper_intermediate', 'Speak this polite conditional invitation aloud:', 'Would you mind sharing those notes before tomorrow?', 'Smooth rising intonation on "tomorrow?".', 'Apakah Anda keberatan membagikan catatan itu sebelum besok?'],
            ['idioms', 'upper_intermediate', 'Deliver this workplace alignment phrase aloud:', 'Let us make sure everyone is on the same page.', 'Clear conversational stress on "same page".', 'Mari pastikan semua orang memiliki pemahaman yang sama.'],
            ['real-world', 'upper_intermediate', 'Practice a crisp standup update aloud:', 'Yesterday I finished testing, and today I am polishing slides.', 'Ideal pacing for international remote team standups.', 'Kemarin saya menyelesaikan pengujian, dan hari ini memoles slide.'],
            ['vocabulary', 'upper_intermediate', 'Speak this clear recommendation aloud:', 'To avoid confusion, let us confirm the timeline in writing.', '"To avoid confusion" frames proactive communication.', 'Untuk menghindari kebingungan, mari konfirmasi jadwal secara tertulis.'],
            ['real-world', 'upper_intermediate', 'Practice welcoming a new colleague aloud:', 'Welcome to the team — feel free to ask anything.', 'Warm and reassuring tone for onboarding teammates.', 'Selamat datang di tim — jangan sungkan bertanya apa saja.'],
            ['grammar', 'upper_intermediate', 'Say this hindsight reflection sentence aloud:', 'If we had left earlier, we would have caught the ferry.', 'Keep smooth rhythm through "would have caught".', 'Seandainya kita berangkat lebih awal, kita pasti terkejar ferinya.'],

            ['real-world', 'advanced', 'Deliver this C1 meeting transition aloud:', 'To summarize our discussion, two priorities stand out clearly.', 'Brief pause after "discussion" adds executive poise.', 'Untuk merangkum diskusi kita, dua prioritas tampak sangat jelas.'],
            ['vocabulary', 'advanced', 'Speak this nuanced C1 analysis aloud:', 'While initial costs rose, long-term efficiency improved markedly.', 'Contrast "initial costs" and "long-term efficiency" calmly.', 'Meskipun biaya awal meningkat, efisiensi jangka panjang membaik pesat.'],
            ['idioms', 'advanced', 'Deliver this diplomatic feedback sentence aloud:', 'I appreciate your proposal; might we explore one alternative angle?', '"Might we explore..." keeps critique constructive and respectful.', 'Saya mengapresiasi usulan Anda; bolehkah kita meninjau satu sudut alternatif?'],
            ['grammar', 'advanced', 'Practice an inverted C1 emphasis sentence aloud:', 'Not only did she lead the project, she mentored newcomers too.', 'Crisp pause at the comma gives rhetorical weight.', 'Ia tidak hanya memimpin proyek, tetapi juga membimbing anggota baru.'],
            ['real-world', 'advanced', 'Deliver a confident Q&A answer starter aloud:', 'That is an insightful question — let me break it down briefly.', 'Calm opening buys thinking time during interviews.', 'Itu pertanyaan yang sangat tajam — izinkan saya menguraikannya singkat.'],
            ['vocabulary', 'advanced', 'Speak this fluent C1 reflection aloud:', 'Consistent immersion transforms passive knowledge into active confidence.', 'Articulate "passive knowledge" and "active confidence" evenly.', 'Imersi yang konsisten mengubah pengetahuan pasif menjadi kepercayaan diri aktif.'],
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
                    'learning_objective' => "Improve {$level} spoken rhythm and clarity.",
                    'time_limit_seconds' => 45,
                    'xp_reward' => $xpFor($level) + 5,
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }

        // ------------------------------------------------------------------
        // 8. EXTRA MULTIPLE_CHOICE, VOCABULARY & TIMED (+45 -> 15 each: 3 per level x 5)
        // ------------------------------------------------------------------
        $extraChoices = [
            // Multiple Choice (15 = 3 per level)
            ['grammar', 'multiple_choice', 'beginner', 'Choose the irregular plural for multiple mice:', 'Three tiny ____ ran behind the bookshelf.', ['mice', 'mouses', 'mouse', 'meese'], 0, 'The irregular plural of "mouse" is "mice".', 'Tiga ekor tikus kecil berlari di belakang rak buku.', 'Bentuk jamak dari "mouse" (hewan) adalah "mice".', ['little mice']],
            ['vocabulary', 'multiple_choice', 'beginner', 'Pick the room where you wash your hands:', 'Wait a moment — I’m in the ____.', ['bathroom', 'garage', 'garden', 'basement'], 0, '"Bathroom" is the room with a sink and mirror.', 'Tunggu sebentar — aku di kamar mandi.', '"Bathroom" adalah kamar mandi / wastafel.', ['restroom']],
            ['real-world', 'multiple_choice', 'beginner', 'What is the polite phrase when someone sneezes?', 'Achoo! — ____!', ['Bless you!', 'Good luck!', 'Congratulations!', 'Good morning!'], 0, '"Bless you!" is the standard warm response to a sneeze.', 'Semoga sehat! (Ucapan sopan saat seseorang bersin).', 'Dalam budaya berbahasa Inggris, ucapkan "Bless you!" saat seseorang bersin.', ['Take care!']],

            ['grammar', 'multiple_choice', 'elementary', 'Choose the right preposition before a month:', 'The festival usually begins ____ August.', ['in', 'on', 'at', 'to'], 0, 'Use "in" for standalone months ("in August").', 'Festival itu biasanya dimulai pada bulan Agustus.', 'Nama bulan tanpa tanggal spesifik memakai "in".', ['during August']],
            ['vocabulary', 'multiple_choice', 'elementary', 'Pick the adjective meaning "always on time":', 'Siti is always ____ for every study call.', ['punctual', 'noisy', 'sleepy', 'empty'], 0, '"Punctual" means reliably arriving on time.', 'Siti selalu tepat waktu untuk setiap panggilan belajar.', '"Punctual" berarti tepat waktu.', ['right on schedule']],
            ['real-world', 'multiple_choice', 'elementary', 'Ask for the cafe Wi-Fi password naturally:', 'Excuse me, ____?', ['what’s the Wi-Fi password?', 'open me internet please?', 'give internet code now!', 'where Wi-Fi key?'], 0, '"What’s the Wi-Fi password?" is polite and natural.', 'Permisi, apa kata sandi Wi-Fi-nya?', 'Cukup ucapkan "Excuse me, what’s the Wi-Fi password?".', ['could I get the Wi-Fi password?']],

            ['grammar', 'multiple_choice', 'intermediate', 'Choose the right spelling after "Did you":', 'Did you ____ play badminton every weekend?', ['use to', 'used to', 'using to', 'uses to'], 0, 'Questions with "Did" drop "-d": "Did you use to...?".', 'Apakah dulu kamu biasa bermain bulu tangkis tiap akhir pekan?', 'Karena sudah ada "Did", pakai bentuk dasar "use to".', ['used to play']],
            ['idioms', 'multiple_choice', 'intermediate', 'What does "on cloud nine" express?', 'Winning the debate trophy put the whole class on cloud nine.', ['Feeling joyful and thrilled', 'Feeling cold outdoors', 'Feeling dizzy on a plane', 'Feeling sleepy early'], 0, '"On cloud nine" means extremely happy.', 'Memenangkan piala debat membuat seluruh kelas merasa sangat gembira.', '"On cloud nine" adalah idiom kegembiraan luar biasa.', ['over the moon']],
            ['real-world', 'multiple_choice', 'intermediate', 'Decline extra cake politely:', 'I’m completely full, ____!', ['but thank you so much', 'never give me food', 'I hate sugar', 'no eat more'], 0, 'Adding "but thank you" keeps refusals warm.', 'Saya sudah kenyang sekali, tapi terima kasih banyak!', 'Tolak tawaran makanan dengan sopan menggunakan "I’m full, thank you!".', ['maybe next time, thanks!']],

            ['grammar', 'multiple_choice', 'upper_intermediate', 'Pick the right verb after "Neither option":', 'Neither option ____ ideal for a two-day trip.', ['seems', 'seem', 'are seeming', 'were'], 0, 'Singular "Neither option" pairs with singular "seems".', 'Kedua opsi itu tidak ada yang tampak ideal untuk perjalanan dua hari.', 'Subjek tunggal "Neither option" memakai kata kerja tunggal "seems".', ['looks']],
            ['vocabulary', 'multiple_choice', 'upper_intermediate', 'Choose the word meaning "give up temporarily":', 'Let us ____ that decision until we see Friday’s numbers.', ['defer', 'destroy', 'rush', 'invent'], 0, '"Defer" means postpone thoughtfully.', 'Mari kita tunda keputusan itu sampai melihat angka hari Jumat.', '"Defer" berarti menangguhkan ke waktu yang lebih tepat.', ['hold off on']],
            ['idioms', 'multiple_choice', 'upper_intermediate', 'What does "touch wood" (or "knock on wood") mean?', 'We haven’t missed a single lesson yet — touch wood!', ['Hoping good luck continues', 'Checking wooden furniture', 'Starting an argument', 'Closing the door'], 0, 'People say "touch wood" hoping luck stays good.', 'Kami belum melewatkan satu pun pelajaran — mudah-mudahan berlanjut terus!', 'Idiom ini diucapkan agar keberuntungan tetap bertahan.', ['fingers crossed']],

            ['grammar', 'multiple_choice', 'advanced', 'Select the cleanest C1 participle opener:', '____ the quarterly metrics, the team spotted a pattern.', ['Reviewing', 'Reviewed', 'Having review', 'To reviewed'], 0, 'Active participle "Reviewing..." shares subject "the team".', 'Saat meninjau metrik kuartalan, tim menemukan sebuah pola.', 'Partisip aktif "Reviewing" merujuk ke pelaku utama setelah koma ("the team").', ['Upon reviewing']],
            ['vocabulary', 'multiple_choice', 'advanced', 'Choose the C1 word meaning "make less severe":', 'Clear documentation helps ____ friction during onboarding.', ['alleviate', 'aggravate', 'prolong', 'duplicate'], 0, '"Alleviate" eases trouble or stress.', 'Dokumentasi yang jelas membantu meringankan hambatan saat orientasi.', '"Alleviate" berarti mengurangi atau meringankan kendala.', ['ease', 'reduce']],
            ['real-world', 'multiple_choice', 'advanced', 'Pick the sharpest executive summary phrase:', '____, prioritizing daily speaking yielded twice the retention.', ['In brief', 'By accident', 'For nothing', 'To my upset'], 0, '"In brief" concisely introduces key takeaways.', 'Singkatnya, memprioritaskan latihan bicara harian menghasilkan retensi dua kali lipat.', '"In brief" atau "In summary" menjaga presentasi tetap padat dan profesional.', ['Briefly put', 'To summarize']],

            // Vocabulary (15 = 3 per level)
            ['vocabulary', 'vocabulary', 'beginner', 'Pick the right word for morning sunlight meal:', 'What time do you eat ____?', ['breakfast', 'pillow', 'umbrella', 'suitcase'], 0, '"Breakfast" is the first meal of the day.', 'Jam berapa kamu sarapan?', '"Breakfast" = sarapan pagi.', ['morning meal']],
            ['vocabulary', 'vocabulary', 'beginner', 'Choose the word for something costing very little:', 'Street snacks at the campus market are very ____.', ['affordable', 'heavy', 'ancient', 'noisy'], 0, '"Affordable" means reasonably priced/cheap.', 'Jajanan di pasar kampus sangat terjangkau.', '"Affordable" adalah cara sopan bilang harganya terjangkau.', ['inexpensive']],
            ['vocabulary', 'vocabulary', 'beginner', 'Select the right weather word when rain falls:', 'Grab a coat — it’s ____ outside.', ['rainy', 'spicy', 'square', 'sleepy'], 0, '"Rainy" describes wet rain weather.', 'Bawa mantel — di luar sedang hujan.', '"Rainy" berarti berhujan.', ['pouring']],

            ['vocabulary', 'vocabulary', 'elementary', 'Pick the exact noun for airplane baggage limit:', 'My carry-on ____ fits easily under the seat.', ['baggage', 'furniture', 'homework', 'equipment'], 0, '"Baggage" or "luggage" refers to travel bags.', 'Bagasi jinjing saya muat dengan mudah di bawah kursi.', 'Barang bawaan kabin disebut "carry-on baggage/luggage".', ['luggage']],
            ['vocabulary', 'vocabulary', 'elementary', 'Choose the best adjective for a trustworthy friend:', 'You can count on Tari; she is truly ____.', ['reliable', 'careless', 'nervous', 'shallow'], 0, '"Reliable" means dependable and consistent.', 'Kamu bisa mengandalkan Tari; ia sungguh dapat diandalkan.', '"Reliable" = dapat diandalkan.', ['dependable']],
            ['vocabulary', 'vocabulary', 'elementary', 'Pick the verb that pairs with "notes":', 'Please ____ notes while listening to the story.', ['take', 'do', 'build', 'cook'], 0, 'English always uses "take notes".', 'Silakan catat poin penting sambil mendengarkan cerita.', 'Kolokasi tepatnya adalah "take notes".', ['jot down notes']],

            ['vocabulary', 'vocabulary', 'intermediate', 'Choose the synonym for "improve noticeably":', 'Daily audio drills quickly ____ your pronunciation.', ['sharpen', 'weaken', 'freeze', 'delay'], 0, '"Sharpen" means make a skill much more accurate.', 'Latihan audio harian dengan cepat mempertajam pelafalanmu.', '"Sharpen" secara kiasan berarti mengasah kemampuan.', ['refine', 'polish']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Pick the noun meaning "polite refusal or agreement":', 'We reached a fair ____ before ending the call.', ['compromise', 'collision', 'obstacle', 'rumor'], 0, 'A "compromise" balances what both sides want.', 'Kami mencapai kompromi yang adil sebelum mengakhiri panggilan.', '"Compromise" berarti titik tengah yang adil bagi kedua pihak.', ['middle ground']],
            ['vocabulary', 'vocabulary', 'intermediate', 'Choose the right word meaning "hard to believe":', 'Her three-month progress seemed almost ____!', ['remarkable', 'ordinary', 'tedious', 'fragile'], 0, '"Remarkable" means wonderfully impressive.', 'Kemajuannya dalam tiga bulan tampak sungguh mengagumkan!', '"Remarkable" berarti luar biasa mengagumkan.', ['extraordinary']],

            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Pick the exact verb meaning "stop something early":', 'Early preparation helps ____ last-minute panic.', ['preempt', 'amplify', 'provoke', 'ignore'], 0, '"Preempt" means act ahead to prevent trouble.', 'Persiapan awal membantu mencegah kepanikan menit terakhir.', '"Preempt" berarti mengantisipasi sebelum masalah muncul.', ['prevent ahead of time']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Choose the word describing "two-way cooperation":', 'Both partners saw ____ benefits from daily practice.', ['reciprocal', 'one-sided', 'accidental', 'hostile'], 0, '"Reciprocal" means shared back and forth between two sides.', 'Kedua pasangan merasakan manfaat timbal balik dari latihan harian.', '"Reciprocal" berarti saling berbalas / timbal balik.', ['mutual']],
            ['vocabulary', 'vocabulary', 'upper_intermediate', 'Pick the formal noun meaning "clear proof":', 'Recorded audio tracks offer solid ____ of your growth.', ['evidence', 'guesswork', 'rumor', 'fiction'], 0, '"Evidence" is uncountable solid proof.', 'Rekaman audio memberi bukti nyata perkembanganmu.', '"Evidence" selalu berbentuk tunggal (uncountable).', ['proof']],

            ['vocabulary', 'vocabulary', 'advanced', 'Select the C1 adjective meaning "brief yet packed with meaning":', 'She gave a ____ reply that answered every concern.', ['pithy', 'rambling', 'vague', 'repetitive'], 0, '"Pithy" means concise, forceful, and expressive.', 'Ia memberi balasan singkat namun padat makna yang menjawab semua pertanyaan.', '"Pithy" berarti singkat, tajam, dan berisi.', ['succinct', 'trenchant']],
            ['vocabulary', 'vocabulary', 'advanced', 'Pick the C1 verb meaning "understand after careful thought":', 'Can you ____ what motivated that policy shift?', ['discern', 'overlook', 'fabricate', 'confuse'], 0, '"Discern" means perceive or distinguish clearly.', 'Bisakah kamu mencermati apa yang mendorong perubahan kebijakan itu?', '"Discern" berarti menangkap makna/pola dengan jeli.', ['perceive']],
            ['vocabulary', 'vocabulary', 'advanced', 'Choose the closest synonym for "ambivalent":', 'Having ____ feelings means seeing strong pros and cons simultaneously.', ['mixed', 'furious', 'delighted', 'indifferent'], 0, '"Ambivalent" means having mixed/conflicting feelings.', 'Perasaan ambivalen berarti melihat sisi baik dan buruk secara bersamaan.', '"Ambivalent" tidak sama dengan acuh ("indifferent"); artinya bercampur antara setuju dan ragu.', ['conflicted']],

            // Timed Blitz (15 = 3 per level)
            ['vocabulary', 'timed', 'beginner', 'Quick Pick! Opposite of "full":', 'My coffee cup is completely ____.', ['empty', 'heavy', 'tall', 'bright'], 0, '"Empty" is the opposite of "full".', 'Cangkir kopiku benar-benar kosong.', 'Lawan kata "full" (penuh) adalah "empty" (kosong).', ['finished']],
            ['grammar', 'timed', 'beginner', 'Fast Grammar! Pick the right plural:', 'Put both ____ inside your bag.', ['keys', 'key', 'keyes', 'keies'], 0, 'Words ending in vowel + "y" simply add "-s" ("keys").', 'Masukkan kedua kunci itu ke dalam tasmu.', 'Akhiran vokal + y langsung ditambah "-s" menjadi "keys".', ['two keys']],
            ['real-world', 'timed', 'beginner', 'Quick Reply! Friend says "Have a great weekend!"', '____', ['Thanks, you too!', 'Yes, Monday!', 'Sorry weekend!', 'Good afternoon!'], 0, '"Thanks, you too!" returns good wishes naturally.', 'Terima kasih, kamu juga ya!', 'Balasan singkat terbaik adalah "Thanks, you too!".', ['Same to you!']],

            ['vocabulary', 'timed', 'elementary', 'Speed Synonym! Closest to "quiet":', 'The midnight train cabin was remarkably ____.', ['silent', 'loud', 'messy', 'steep'], 0, '"Silent" is closest in meaning to "quiet".', 'Gerbong kereta tengah malam sangat hening.', '"Silent" = sunyi/senyap.', ['peaceful']],
            ['grammar', 'timed', 'elementary', 'Fast Pick! Choose the right past verb:', 'Who ____ the best score in yesterday’s blitz?', ['got', 'get', 'getting', 'gots'], 0, '"Yesterday" takes past tense "got".', 'Siapa yang mendapat skor terbaik di ronde cepat kemarin?', 'Kejadian lampau ("yesterday") memakai "got".', ['scored highest']],
            ['idioms', 'timed', 'elementary', 'Quick Idiom! "Spill the beans" means:', 'Come on, spill the beans — what’s the surprise?', ['Reveal a secret', 'Cook dinner', 'Drop groceries', 'Clean the table'], 0, '"Spill the beans" playfully means tell a secret.', 'Ayo ceritakan rahasianya — kejutan apa ini?', 'Idiom ini berarti membocorkan rahasia secara santai.', ['tell us the secret']],

            ['grammar', 'timed', 'intermediate', 'Speed Check! Pick the clean tag question:', 'You enjoy English puzzles, ____?', ['don’t you', 'aren’t you', 'didn’t you', 'isn’t it'], 0, 'Positive "You enjoy" takes negative auxiliary tag "don’t you?".', 'Kamu suka teka-teki bahasa Inggris, bukan?', 'Kalimat positif present dengan kata kerja "enjoy" memakai ekor "don’t you?".', ['right?']],
            ['vocabulary', 'timed', 'intermediate', 'Fast Collocation! Pair with "effort":', 'Learning English requires ____ consistent effort.', ['making', 'doing', 'building', 'holding'], 0, 'Use "make an effort", never "do an effort".', 'Belajar bahasa Inggris membutuhkan usaha yang konsisten.', 'Kolokasi tepat adalah "make an effort".', ['putting in effort']],
            ['idioms', 'timed', 'intermediate', 'Quick Idiom! "In hot water" means:', 'Forgetting the client deadline put us in hot water.', ['In trouble', 'Taking a spa bath', 'Making tea', 'Winning prizes'], 0, '"In hot water" means facing trouble or blame.', 'Melupakan tenggat klien membuat kami dalam masalah.', 'Idiom ini berarti sedang menghadapi kesulitan/teguran.', ['in a tough spot']],

            ['grammar', 'timed', 'upper_intermediate', 'Speed Grammar! Pick the right preposition:', 'She apologized profusely ____ the misunderstanding.', ['for', 'about', 'to', 'of'], 0, 'Always "apologize TO someone FOR something".', 'Ia meminta maaf sebesar-besarnya atas kesalahpahaman tersebut.', 'Rumus tepat: "apologize to [orang] for [alasan]".', ['apologized for']],
            ['vocabulary', 'timed', 'upper_intermediate', 'Fast Nuance! Opposite of "temporary":', 'They finally signed a ____ contract.', ['permanent', 'fragile', 'brief', 'casual'], 0, '"Permanent" is the opposite of "temporary".', 'Mereka akhirnya menandatangani kontrak permanen.', 'Lawan kata "temporary" (sementara) adalah "permanent".', ['lasting']],
            ['idioms', 'timed', 'upper_intermediate', 'Quick Idiom! "By and large" means:', 'By and large, the updated course works smoothly.', ['Generally / on the whole', 'Extremely huge', 'One by one', 'At the last second'], 0, '"By and large" means considering everything overall.', 'Secara garis besar, kursus terbaru berjalan mulus.', 'Idiom ini berarti "pada umumnya / secara keseluruhan".', ['overall']],

            ['grammar', 'timed', 'advanced', 'Speed Syntax! Choose the exact formal pair:', 'Scarcely had the timer started ____ she typed the answer.', ['when', 'than', 'that', 'while'], 0, '"Scarcely / Hardly ... when", whereas "No sooner ... than".', 'Baru saja timer dimulai ketika ia mengetik jawabannya.', 'Pasangan baku "Scarcely/Hardly" adalah "when" (sedangkan "No sooner ... than").', ['before']],
            ['vocabulary', 'timed', 'advanced', 'Fast C1! Closest to "bolster":', 'Real-life examples ____ any persuasive essay.', ['strengthen', 'weaken', 'complicate', 'shorten'], 0, '"Bolster" means reinforce or strengthen support.', 'Contoh nyata memperkuat esai persuasif apa pun.', '"Bolster" berarti menopang atau memperkuat argumen.', ['reinforce']],
            ['real-world', 'timed', 'advanced', 'Speed Tone! Best C1 diplomacy opener:', '____, may we revisit that assumption for a moment?', ['If I may', 'Listen to me', 'You forgot', 'Actually wrong'], 0, '"If I may,..." respectfully invites reconsideration.', 'Jika saya diperkenankan, bolehkah kita meninjau asumsi itu sejenak?', 'Ungkapan santun tingkat tinggi untuk menyela rapat resmi.', ['With your permission']],
        ];

        foreach ($extraChoices as [$catSlug, $mode, $level, $prompt, $ctx, $opts, $idx, $expEn, $idTrans, $idExp, $alts]) {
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
                    'learning_objective' => "Master {$level} {$mode} accuracy.",
                    'time_limit_seconds' => $mode === 'timed' ? 18 : 30,
                    'xp_reward' => $xpFor($level),
                    'schema_version' => '1.0',
                    'source' => 'seed',
                    'is_approved' => true,
                ]
            );
        }
    }
}
