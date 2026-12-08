<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matchmaking_queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('mode', 40)->default('multiple_choice');
            $table->string('language_level', 32)->default('intermediate');
            $table->string('status', 24)->default('searching');
            $table->timestamp('queued_at')->useCurrent();
            $table->foreignId('matched_game_match_id')->nullable()->constrained('game_matches')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'mode', 'queued_at']);
        });

        Schema::create('match_invitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('inviter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('invitee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('invite_code', 12)->unique();
            $table->string('mode', 40)->default('multiple_choice');
            $table->string('status', 24)->default('pending');
            $table->foreignId('game_match_id')->nullable()->constrained('game_matches')->nullOnDelete();
            $table->string('friendly_bet_note', 180)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['invitee_id', 'status']);
            $table->index(['inviter_id', 'status']);
        });

        Schema::table('game_matches', function (Blueprint $table) {
            if (! Schema::hasColumn('game_matches', 'countdown_ends_at')) {
                $table->timestamp('countdown_ends_at')->nullable()->after('started_at');
            }
            if (! Schema::hasColumn('game_matches', 'round_started_at')) {
                $table->timestamp('round_started_at')->nullable()->after('countdown_ends_at');
            }
            if (! Schema::hasColumn('game_matches', 'abandoned_by_user_id')) {
                $table->foreignId('abandoned_by_user_id')->nullable()->after('winner_user_id')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('game_matches', 'grace_period_seconds')) {
                $table->unsignedSmallInteger('grace_period_seconds')->default(30)->after('round_seconds');
            }
        });

        Schema::table('match_players', function (Blueprint $table) {
            if (! Schema::hasColumn('match_players', 'connection_status')) {
                $table->string('connection_status', 24)->default('connected')->after('xp_earned');
            }
            if (! Schema::hasColumn('match_players', 'disconnected_at')) {
                $table->timestamp('disconnected_at')->nullable()->after('connection_status');
            }
            if (! Schema::hasColumn('match_players', 'connection_token')) {
                $table->string('connection_token', 64)->nullable()->after('disconnected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('match_players', function (Blueprint $table) {
            foreach (['connection_token', 'disconnected_at', 'connection_status'] as $col) {
                if (Schema::hasColumn('match_players', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('game_matches', function (Blueprint $table) {
            if (Schema::hasColumn('game_matches', 'abandoned_by_user_id')) {
                $table->dropConstrainedForeignId('abandoned_by_user_id');
            }
            foreach (['grace_period_seconds', 'round_started_at', 'countdown_ends_at'] as $col) {
                if (Schema::hasColumn('game_matches', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('match_invitations');
        Schema::dropIfExists('matchmaking_queues');
    }
};
