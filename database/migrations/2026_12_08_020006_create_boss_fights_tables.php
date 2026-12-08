<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boss_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('setting_label');
            $table->string('boss_name');
            $table->string('boss_role');
            $table->text('description');
            $table->text('opening_line');
            $table->json('objectives_json');
            $table->json('fallback_turns_json');
            $table->string('accent_hex', 20)->default('#FF9600');
            $table->string('soft_hex', 20)->default('#FFEED6');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('boss_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('boss_scenario_id')->constrained('boss_scenarios')->cascadeOnDelete();
            $table->json('transcript_json');
            $table->json('rubric_scores_json');
            $table->unsignedInteger('turn_count')->default(0);
            $table->unsignedInteger('max_turns')->default(4);
            $table->unsignedInteger('total_score')->default(0);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boss_sessions');
        Schema::dropIfExists('boss_scenarios');
    }
};
