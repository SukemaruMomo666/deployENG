<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'schema_version')) {
                $table->string('schema_version', 16)->default('1.0')->after('learning_lesson_id');
            }
            if (! Schema::hasColumn('questions', 'media_url')) {
                $table->string('media_url', 255)->nullable()->after('audio_text');
            }
            if (! Schema::hasColumn('questions', 'media_type')) {
                $table->string('media_type', 32)->nullable()->after('media_url');
            }
            if (! Schema::hasColumn('questions', 'learning_objective')) {
                $table->string('learning_objective', 255)->nullable()->after('explanation');
            }
            if (! Schema::hasColumn('questions', 'time_limit_seconds')) {
                $table->unsignedSmallInteger('time_limit_seconds')->default(30)->after('learning_objective');
            }
            if (! Schema::hasColumn('questions', 'xp_reward')) {
                $table->unsignedSmallInteger('xp_reward')->default(20)->after('time_limit_seconds');
            }
            if (! Schema::hasColumn('questions', 'language_level')) {
                $table->string('language_level', 32)->default('intermediate')->index()->after('difficulty');
            }
        });

        Schema::table('learning_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_attempts', 'timed_out')) {
                $table->boolean('timed_out')->default(false)->after('response_time_ms');
            }
            if (! Schema::hasColumn('learning_attempts', 'evaluation_meta_json')) {
                $table->json('evaluation_meta_json')->nullable()->after('timed_out');
            }
        });
    }

    public function down(): void
    {
        Schema::table('learning_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('learning_attempts', 'evaluation_meta_json')) {
                $table->dropColumn('evaluation_meta_json');
            }
            if (Schema::hasColumn('learning_attempts', 'timed_out')) {
                $table->dropColumn('timed_out');
            }
        });

        Schema::table('questions', function (Blueprint $table) {
            foreach (['language_level', 'xp_reward', 'time_limit_seconds', 'learning_objective', 'media_type', 'media_url', 'schema_version'] as $col) {
                if (Schema::hasColumn('questions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
