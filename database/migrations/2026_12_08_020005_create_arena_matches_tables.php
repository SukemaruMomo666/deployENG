<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arena_matches', function (Blueprint $table) {
            $table->id();
            $table->string('invite_code', 16)->unique();
            $table->foreignId('player1_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('player2_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_ai_opponent')->default(false);
            $table->string('ai_opponent_name', 60)->nullable();
            $table->string('status', 30)->default('waiting')->index();
            $table->unsignedInteger('current_round')->default(1);
            $table->unsignedInteger('total_rounds')->default(5);
            $table->unsignedInteger('player1_hp')->default(100);
            $table->unsignedInteger('player2_hp')->default(100);
            $table->unsignedInteger('player1_score')->default(0);
            $table->unsignedInteger('player2_score')->default(0);
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('friendly_bet_note', 180)->nullable();
            $table->json('rules_snapshot_json');
            $table->json('question_ids_json');
            $table->timestamp('round_started_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_heartbeat_p1')->nullable();
            $table->timestamp('last_heartbeat_p2')->nullable();
            $table->timestamps();
        });

        Schema::create('arena_match_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arena_match_id')->constrained('arena_matches')->cascadeOnDelete();
            $table->unsignedInteger('round_number');
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('p1_answer_json')->nullable();
            $table->boolean('p1_correct')->nullable();
            $table->unsignedInteger('p1_time_ms')->nullable();
            $table->json('p2_answer_json')->nullable();
            $table->boolean('p2_correct')->nullable();
            $table->unsignedInteger('p2_time_ms')->nullable();
            $table->unsignedInteger('p1_hp_after')->default(100);
            $table->unsignedInteger('p2_hp_after')->default(100);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['arena_match_id', 'round_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arena_match_rounds');
        Schema::dropIfExists('arena_matches');
    }
};
