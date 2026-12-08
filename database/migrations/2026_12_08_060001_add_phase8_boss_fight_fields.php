<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boss_scenarios', function (Blueprint $table) {
            $table->string('difficulty', 24)->default('medium')->after('boss_role');
            $table->string('personality')->nullable()->after('difficulty');
            $table->string('conversation_style')->nullable()->after('personality');
            $table->json('character_visual_json')->nullable()->after('conversation_style');
            $table->unsignedSmallInteger('time_limit_seconds')->default(240)->after('soft_hex');
            $table->unsignedTinyInteger('max_turns')->default(3)->after('time_limit_seconds');
            $table->string('badge_code', 64)->nullable()->after('max_turns');
            $table->string('badge_title', 120)->nullable()->after('badge_code');
        });

        Schema::table('boss_sessions', function (Blueprint $table) {
            $table->json('objectives_progress_json')->nullable()->after('rubric_scores_json');
            $table->json('evaluation_summary_json')->nullable()->after('objectives_progress_json');
            $table->json('badge_awarded_json')->nullable()->after('evaluation_summary_json');
            $table->unsignedSmallInteger('time_limit_seconds')->default(240)->after('xp_earned');
            $table->timestamp('started_at')->nullable()->after('time_limit_seconds');
            $table->timestamp('expires_at')->nullable()->after('started_at');
            $table->boolean('timed_out')->default(false)->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('boss_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'objectives_progress_json',
                'evaluation_summary_json',
                'badge_awarded_json',
                'time_limit_seconds',
                'started_at',
                'expires_at',
                'timed_out',
            ]);
        });

        Schema::table('boss_scenarios', function (Blueprint $table) {
            $table->dropColumn([
                'difficulty',
                'personality',
                'conversation_style',
                'character_visual_json',
                'time_limit_seconds',
                'max_turns',
                'badge_code',
                'badge_title',
            ]);
        });
    }
};
