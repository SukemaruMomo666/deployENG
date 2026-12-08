<?php

namespace App\Services;

use App\Models\CoupleActivity;
use App\Models\CoupleGroup;
use App\Models\CoupleMessage;
use App\Models\GameMatch;
use App\Models\LearningSession;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CoupleLearningService
{
    public function __construct(private XpLedgerService $xpLedger) {}

    public function getGroupForUser(User $user): ?CoupleGroup
    {
        return CoupleGroup::with([
            'owner.tier',
            'owner.profile',
            'owner.statistic',
            'partner.tier',
            'partner.profile',
            'partner.statistic',
            'activities',
            'messages.user:id,name',
        ])
            ->whereIn('status', ['pending', 'active'])
            ->where(fn ($q) => $q->where('owner_user_id', $user->id)->orWhere('partner_user_id', $user->id))
            ->latest('id')
            ->first();
    }

    public function createGroup(User $owner, string $name = 'Partner Belajar Inggris'): CoupleGroup
    {
        $existing = $this->getGroupForUser($owner);
        if ($existing) {
            throw ValidationException::withMessages([
                'couple' => ['Kamu sudah tergabung dalam grup Couple Learning yang aktif atau menunggu pasangan.'],
            ]);
        }

        do {
            $code = strtoupper(Str::random(8));
        } while (CoupleGroup::where('invite_code', $code)->exists());

        return CoupleGroup::create([
            'owner_user_id' => $owner->id,
            'name' => trim($name) ?: 'Partner Belajar Inggris',
            'invite_code' => $code,
            'status' => 'pending',
            'shared_streak' => 1,
            'shared_xp' => 0,
        ]);
    }

    public function joinByInviteCode(User $partner, string $inviteCode): CoupleGroup
    {
        $existing = $this->getGroupForUser($partner);
        if ($existing) {
            throw ValidationException::withMessages([
                'invite_code' => ['Kamu sudah berada di grup Couple Learning lain. Keluar dulu jika ingin bergabung dengan pasangan baru.'],
            ]);
        }

        return DB::transaction(function () use ($partner, $inviteCode) {
            /** @var CoupleGroup|null $group */
            $group = CoupleGroup::where('invite_code', strtoupper(trim($inviteCode)))
                ->lockForUpdate()
                ->first();

            if (! $group) {
                throw ValidationException::withMessages([
                    'invite_code' => ['Kode undangan pasangan tidak ditemukan.'],
                ]);
            }

            if ($group->owner_user_id === $partner->id) {
                throw ValidationException::withMessages([
                    'invite_code' => ['Kamu tidak dapat memakai kode undangan milikmu sendiri. Bagikan kode ini ke pasanganmu!'],
                ]);
            }

            if ($group->status !== 'pending' || $group->partner_user_id !== null) {
                throw ValidationException::withMessages([
                    'invite_code' => ['Kode undangan ini sudah terpakai oleh pasangan lain.'],
                ]);
            }

            $group->update([
                'partner_user_id' => $partner->id,
                'status' => 'active',
                'connected_at' => now(),
            ]);

            $this->seedStarterActivities($group);

            CoupleMessage::create([
                'couple_group_id' => $group->id,
                'user_id' => $partner->id,
                'message_type' => 'celebration',
                'body' => "{$partner->name} bergabung! Mari belajar bersama dan saling menyemangati.",
            ]);

            return $group->fresh();
        });
    }

    public function leaveGroup(User $user): void
    {
        $group = $this->getGroupForUser($user);
        if (! $group) {
            return;
        }

        $group->update(['status' => 'archived']);
    }

    public function createActivity(User $user, string $activityType): CoupleActivity
    {
        $group = $this->requireActiveGroup($user);
        $payload = $this->buildActivityPayload($activityType);

        return CoupleActivity::create([
            'couple_group_id' => $group->id,
            'activity_type' => $activityType,
            'title_id' => $payload['title_id'],
            'prompt_payload_json' => $payload,
            'created_by_user_id' => $user->id,
            'status' => 'active',
        ]);
    }

    public function submitActivity(User $user, CoupleActivity $activity, mixed $answerPayload): array
    {
        $group = CoupleGroup::whereKey($activity->couple_group_id)->firstOrFail();
        if (! $group->includesUser($user->id) || $group->status !== 'active') {
            abort(403, 'Akses ditolak: aktivitas ini bersifat privat untuk pasangan terkait.');
        }

        return DB::transaction(function () use ($user, $activity, $group, $answerPayload) {
            /** @var CoupleActivity $locked */
            $locked = CoupleActivity::whereKey($activity->id)->lockForUpdate()->firstOrFail();
            $isOwner = $group->owner_user_id === $user->id;
            $column = $isOwner ? 'owner_submission_json' : 'partner_submission_json';

            if ($locked->{$column} !== null) {
                throw ValidationException::withMessages([
                    'activity' => ['Kamu sudah mengirimkan jawaban untuk aktivitas ini.'],
                ]);
            }

            $promptData = $locked->prompt_payload_json ?? [];
            $score = 0;
            $isCorrect = false;
            $feedbackId = 'Bagus! Progresmu sudah tersimpan untuk pasanganmu lihat.';

            if (in_array($locked->activity_type, ['vocab_duel', 'grammar_battle', 'daily_quest'], true)) {
                $expectedIdx = (int) ($promptData['correct_index'] ?? 0);
                $pickedIdx = is_array($answerPayload) && array_key_exists('index', $answerPayload)
                    ? (int) $answerPayload['index']
                    : (int) $answerPayload;
                $isCorrect = $pickedIdx === $expectedIdx;
                $score = $isCorrect ? 100 : 40;
                $feedbackId = $isCorrect
                    ? 'Tepat sekali! '.($promptData['explanation_id'] ?? '')
                    : 'Belum tepat, tapi tetap dapat poin latihan! '.($promptData['explanation_id'] ?? '');
            } else {
                $text = trim((string) (is_array($answerPayload) ? ($answerPayload['text'] ?? '') : $answerPayload));
                $words = count(array_filter(preg_split('/\s+/', $text) ?: []));
                $isCorrect = $words >= 3;
                $score = min(100, max(50, $words * 12));
                $feedbackId = "Tersimpan ({$words} kata): {$text}";
            }

            $submission = [
                'user_id' => $user->id,
                'answer' => $answerPayload,
                'is_correct' => $isCorrect,
                'score' => $score,
                'feedback_id' => $feedbackId,
                'submitted_at' => now()->toIso8601String(),
            ];

            $locked->{$column} = $submission;

            $otherCol = $isOwner ? 'partner_submission_json' : 'owner_submission_json';
            $otherSub = $locked->{$otherCol};

            if ($otherSub !== null) {
                $locked->status = 'completed';
                $locked->completed_at = now();
                $ownerScore = $isOwner ? $score : (int) ($otherSub['score'] ?? 0);
                $partnerScore = $isOwner ? (int) ($otherSub['score'] ?? 0) : $score;
                if ($ownerScore > $partnerScore) {
                    $locked->winner_user_id = $group->owner_user_id;
                } elseif ($partnerScore > $ownerScore) {
                    $locked->winner_user_id = $group->partner_user_id;
                }
                $group->increment('shared_xp', 40);
                $group->increment('shared_streak', 1);
            } else {
                $group->increment('shared_xp', 15);
            }

            $locked->save();

            $ledger = $this->xpLedger->grant(
                user: $user,
                idempotencyKey: "couple_activity:user:{$user->id}:act:{$locked->id}",
                xpDelta: $isCorrect ? 25 : 15,
                sourceType: 'couple_learning',
                sourceId: $locked->id,
                description: "Couple activity: {$locked->title_id}",
                gemsDelta: 5
            );

            return [
                'activity' => $locked->fresh(),
                'submission' => $submission,
                'xp_awarded' => $ledger['xp_awarded'],
            ];
        });
    }

    public function postMessage(User $user, string $body, string $type = 'note'): CoupleMessage
    {
        $group = $this->requireActiveGroup($user);

        return CoupleMessage::create([
            'couple_group_id' => $group->id,
            'user_id' => $user->id,
            'message_type' => $type,
            'body' => trim($body),
        ]);
    }

    public function buildDashboardPayload(User $user): array
    {
        $group = $this->getGroupForUser($user);
        if (! $group) {
            return ['group' => null];
        }

        $ownerStats = $this->memberWeeklySnapshot($group->owner);
        $partnerStats = $group->partner ? $this->memberWeeklySnapshot($group->partner) : null;

        return [
            'group' => [
                'id' => $group->id,
                'name' => $group->name,
                'invite_code' => $group->invite_code,
                'status' => $group->status,
                'shared_streak' => (int) $group->shared_streak,
                'shared_xp' => (int) $group->shared_xp,
                'connected_at' => $group->connected_at?->toIso8601String(),
                'is_owner' => $group->owner_user_id === $user->id,
                'members' => array_values(array_filter([$ownerStats, $partnerStats])),
                'activities' => $group->activities->take(15)->values()->all(),
                'messages' => $group->messages->take(15)->map(fn (CoupleMessage $m) => [
                    'id' => $m->id,
                    'user_id' => $m->user_id,
                    'sender_name' => $m->user?->name ?? 'Partner',
                    'message_type' => $m->message_type,
                    'body' => $m->body,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
        ];
    }

    private function memberWeeklySnapshot(User $member): array
    {
        $weekAgo = now()->subDays(7);
        $weeklySessions = LearningSession::where('user_id', $member->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', $weekAgo)
            ->count();

        $wins = GameMatch::where('winner_user_id', $member->id)->count();
        $losses = GameMatch::where('status', 'completed')
            ->whereNotNull('winner_user_id')
            ->where('winner_user_id', '!=', $member->id)
            ->whereHas('players', fn ($q) => $q->where('user_id', $member->id))
            ->count();

        return [
            'user_id' => $member->id,
            'name' => $member->name,
            'cefr_level' => $member->profile?->cefr_level ?? 'A2',
            'xp' => (int) $member->xp,
            'daily_streak' => (int) $member->daily_streak,
            'weekly_lessons' => $weeklySessions,
            'lessons_completed' => (int) ($member->statistic?->lessons_completed ?? 0),
            'wins' => $wins,
            'losses' => $losses,
        ];
    }

    private function requireActiveGroup(User $user): CoupleGroup
    {
        $group = $this->getGroupForUser($user);
        if (! $group || $group->status !== 'active') {
            throw ValidationException::withMessages([
                'couple' => ['Pasangan belum terhubung dalam grup Couple Learning yang aktif.'],
            ]);
        }

        return $group;
    }

    private function seedStarterActivities(CoupleGroup $group): void
    {
        if ($group->activities()->exists()) {
            return;
        }
        foreach (['daily_quest', 'vocab_duel', 'conversation_challenge', 'speaking_together'] as $type) {
            $payload = $this->buildActivityPayload($type);
            CoupleActivity::create([
                'couple_group_id' => $group->id,
                'activity_type' => $type,
                'title_id' => $payload['title_id'],
                'prompt_payload_json' => $payload,
                'created_by_user_id' => $group->owner_user_id,
                'status' => 'active',
            ]);
        }
    }

    private function buildActivityPayload(string $type): array
    {
        if ($type === 'vocab_duel') {
            $q = Question::whereIn('mode', ['vocabulary', 'multiple_choice'])->where('is_approved', true)->inRandomOrder()->first();
            if ($q && is_array($q->options_json) && count($q->options_json) >= 2) {
                return [
                    'title_id' => 'Duel Kosakata Berdua',
                    'prompt' => $q->prompt,
                    'indonesian_hint' => $q->indonesian_translation ?: 'Pilih kosakata yang paling alami!',
                    'options' => $q->options_json,
                    'correct_index' => (int) ($q->correct_answer_json['index'] ?? 0),
                    'explanation_id' => $q->indonesian_explanation ?: $q->explanation,
                ];
            }

            return [
                'title_id' => 'Duel Kosakata Berdua',
                'prompt' => 'Which British word corresponds to American "vacation"?',
                'indonesian_hint' => 'Bandingkan kata untuk "liburan".',
                'options' => ['holiday', 'lorry', 'flat', 'biscuit'],
                'correct_index' => 0,
                'explanation_id' => '"Vacation" (US) setara dengan "holiday" (UK) untuk liburan pribadi.',
            ];
        }

        if ($type === 'grammar_battle') {
            return [
                'title_id' => 'Tantangan Grammar Berdua',
                'prompt' => 'Pick the natural past sentence: "Yesterday evening, my partner and I ___ English together."',
                'indonesian_hint' => 'Perhatikan penanda waktu "Yesterday evening".',
                'options' => ['practice', 'practiced', 'practices', 'practicing'],
                'correct_index' => 1,
                'explanation_id' => 'Kejadian lampau ("Yesterday evening") memakai Verb 2: "practiced" (US) / "practised" (UK).',
            ];
        }

        if ($type === 'conversation_challenge') {
            return [
                'title_id' => 'Tantangan Percakapan Pasangan',
                'prompt' => 'Balas ajakan ini dalam Bahasa Inggris alami: "Hey! How was your day? What should we cook or eat together tonight?"',
                'indonesian_hint' => 'Tulis minimal 1 kalimat lengkap yang hangat dan alami.',
            ];
        }

        if ($type === 'speaking_together') {
            return [
                'title_id' => 'Latihan Speaking Bersama',
                'prompt' => 'Ucapkan lalu ketik kalimat ini bergantian: "I’m really proud of how consistent we’ve been with our English practice!"',
                'indonesian_hint' => 'Bisa ucapkan bersama lalu salin hasil ucapan/ketikan untuk mencatat penyelesaian.',
            ];
        }

        return [
            'title_id' => 'Misi Harian Pasangan (Daily Couple Quest)',
            'prompt' => 'Pilih terjemahan paling alami untuk menyemangati pasangan: "Semangat ya hari ini, nanti malam kita latihan ngobrol Bahasa Inggris!"',
            'indonesian_hint' => 'Pilih kalimat bahasa Inggris yang paling hangat dan alami.',
            'options' => [
                'Spirit yes today, later night we exercise talk English!',
                'Have a great day today — let’s practice speaking English together tonight!',
                'Do spirit today because night we must English.',
                'You must spirit for night English lesson.',
            ],
            'correct_index' => 1,
            'explanation_id' => 'Hindari terjemahan langsung kata "semangat" -> "spirit". Penutur asli mengucapkan "Have a great day / You’ve got this!".',
        ];
    }
}
