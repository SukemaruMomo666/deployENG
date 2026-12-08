<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('description');
            $table->string('type', 40);
            $table->unsignedInteger('target_count')->default(1);
            $table->unsignedInteger('xp_reward')->default(40);
            $table->unsignedInteger('gems_reward')->default(15);
            $table->boolean('is_daily')->default(true);
            $table->timestamps();
        });

        Schema::create('user_quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('quest_id')->constrained('quests')->cascadeOnDelete();
            $table->date('quest_date');
            $table->unsignedInteger('progress')->default(0);
            $table->boolean('completed')->default(false);
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'quest_id', 'quest_date']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('description');
            $table->string('icon', 40)->default('award');
            $table->string('accent_hex', 20)->default('#FFC800');
            $table->unsignedInteger('xp_reward')->default(50);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained('achievements')->cascadeOnDelete();
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique(['user_id', 'achievement_id']);
        });

        Schema::create('collectibles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category', 40);
            $table->text('description');
            $table->string('unlock_hint');
            $table->string('visual_type', 40)->default('trophy');
            $table->string('accent_hex', 20)->default('#FFC800');
            $table->string('soft_hex', 20)->default('#FFF6CC');
            $table->timestamps();
        });

        Schema::create('user_collectibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('collectible_id')->constrained('collectibles')->cascadeOnDelete();
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique(['user_id', 'collectible_id']);
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('week_number');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('season_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained('seasons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('season_xp')->default(0)->index();
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('losses')->default(0);
            $table->timestamps();

            $table->unique(['season_id', 'user_id']);
        });

        Schema::create('content_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('reason', 120);
            $table->text('details')->nullable();
            $table->string('status', 30)->default('open')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->default('gemini');
            $table->string('model', 80)->default('gemini-2.0-flash');
            $table->decimal('temperature', 3, 2)->default(0.45);
            $table->boolean('enabled')->default(true);
            $table->text('system_prompt_prefix')->nullable();
            $table->unsignedInteger('daily_generation_limit')->default(50);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('title');
            $table->integer('xp_delta')->default(0);
            $table->json('metadata_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('ai_settings');
        Schema::dropIfExists('content_reports');
        Schema::dropIfExists('season_rankings');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('user_collectibles');
        Schema::dropIfExists('collectibles');
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('user_quests');
        Schema::dropIfExists('quests');
    }
};
