<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_matches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('invite_code', 12)->unique();
            $table->string('mode', 40)->default('multiple_choice');
            $table->string('status', 32)->default('waiting');
            $table->boolean('is_ai_opponent')->default(false);
            $table->string('ai_opponent_name', 80)->nullable();
            $table->unsignedInteger('max_hp')->default(100);
            $table->unsignedTinyInteger('total_rounds')->default(5);
            $table->unsignedTinyInteger('current_round')->default(1);
            $table->unsignedSmallInteger('round_seconds')->default(22);
            $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('rules_snapshot_json');
            $table->string('friendly_bet_note', 180)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('reward_idempotency_key', 120)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });

        Schema::create('match_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('slot');
            $table->boolean('is_ai')->default(false);
            $table->string('display_name', 80);
            $table->unsignedInteger('hp')->default(100);
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->string('result', 24)->default('pending');
            $table->unsignedInteger('xp_earned')->default(0);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();

            $table->unique(['game_match_id', 'slot']);
            $table->index(['user_id', 'result']);
        });

        Schema::create('match_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedTinyInteger('round_number');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['game_match_id', 'round_number']);
        });

        Schema::create('match_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_match_id')->constrained('game_matches')->cascadeOnDelete();
            $table->foreignId('match_question_id')->constrained('match_questions')->cascadeOnDelete();
            $table->foreignId('match_player_id')->constrained('match_players')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('submitted_answer_json');
            $table->boolean('is_correct');
            $table->unsignedInteger('points_awarded')->default(0);
            $table->integer('hp_delta')->default(0);
            $table->unsignedInteger('response_time_ms')->default(0);
            $table->boolean('timed_out')->default(false);
            $table->timestamps();

            $table->unique(['match_question_id', 'match_player_id']);
            $table->index(['game_match_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_answers');
        Schema::dropIfExists('match_questions');
        Schema::dropIfExists('match_players');
        Schema::dropIfExists('game_matches');
    }
};
