<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->string('icon', 40)->nullable()->default('book');
            $table->string('color_hex', 20)->default('#58CC02');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('learning_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_category_id')->constrained('learning_categories')->cascadeOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('difficulty', 20)->default('medium')->index();
            $table->unsignedSmallInteger('estimated_minutes')->default(5);
            $table->unsignedInteger('xp_reward')->default(50);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['learning_category_id', 'sort_order']);
        });

        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'learning_category_id')) {
                $table->foreignId('learning_category_id')->nullable()->after('category_id')
                    ->constrained('learning_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('questions', 'learning_lesson_id')) {
                $table->foreignId('learning_lesson_id')->nullable()->after('learning_category_id')
                    ->constrained('learning_lessons')->nullOnDelete();
            }
            if (! Schema::hasColumn('questions', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('option_key', 32);
            $table->string('label', 255);
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['question_id', 'option_key']);
            $table->index(['question_id', 'sort_order']);
        });

        Schema::create('question_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('tag', 60)->index();
            $table->timestamps();

            $table->unique(['question_id', 'tag']);
        });

        Schema::table('learning_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('learning_sessions', 'learning_lesson_id')) {
                $table->foreignId('learning_lesson_id')->nullable()->after('category_id')
                    ->constrained('learning_lessons')->nullOnDelete();
            }
            if (! Schema::hasColumn('learning_sessions', 'idempotency_key')) {
                $table->string('idempotency_key', 120)->nullable()->unique()->after('status');
            }
        });

        Schema::create('learning_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_session_id')->nullable()->constrained('learning_sessions')->nullOnDelete();
            $table->foreignId('learning_lesson_id')->nullable()->constrained('learning_lessons')->nullOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('submitted_answer_json');
            $table->boolean('is_correct');
            $table->unsignedInteger('points_awarded')->default(0);
            $table->unsignedInteger('response_time_ms')->default(0);
            $table->timestamp('attempted_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'attempted_at']);
            $table->index(['learning_session_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_attempts');

        Schema::table('learning_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('learning_sessions', 'idempotency_key')) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            }
            if (Schema::hasColumn('learning_sessions', 'learning_lesson_id')) {
                $table->dropConstrainedForeignId('learning_lesson_id');
            }
        });

        Schema::dropIfExists('question_tags');
        Schema::dropIfExists('question_options');

        Schema::table('questions', function (Blueprint $table) {
            if (Schema::hasColumn('questions', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('questions', 'learning_lesson_id')) {
                $table->dropConstrainedForeignId('learning_lesson_id');
            }
            if (Schema::hasColumn('questions', 'learning_category_id')) {
                $table->dropConstrainedForeignId('learning_category_id');
            }
        });

        Schema::dropIfExists('learning_lessons');
        Schema::dropIfExists('learning_categories');
    }
};
