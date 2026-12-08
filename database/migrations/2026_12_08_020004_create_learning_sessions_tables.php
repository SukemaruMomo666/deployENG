<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('mode', 40);
            $table->string('difficulty', 20)->default('medium');
            $table->json('question_ids_json');
            $table->unsignedInteger('total_questions');
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->string('status', 30)->default('active');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_session_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_session_id')->constrained('learning_sessions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('submitted_answer_json');
            $table->boolean('is_correct');
            $table->unsignedInteger('points_awarded')->default(0);
            $table->unsignedInteger('response_time_ms')->default(0);
            $table->timestamps();

            $table->unique(['learning_session_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_session_answers');
        Schema::dropIfExists('learning_sessions');
    }
};
