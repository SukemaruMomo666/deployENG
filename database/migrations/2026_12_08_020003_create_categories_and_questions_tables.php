<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->string('color_hex', 20)->default('#58CC02');
            $table->string('soft_hex', 20)->default('#DFF7C8');
            $table->string('icon', 40)->default('book');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('mode', 40)->index();
            $table->string('difficulty', 20)->default('medium')->index();
            $table->text('prompt');
            $table->text('context_sentence')->nullable();
            $table->json('options_json')->nullable();
            $table->json('correct_answer_json');
            $table->text('explanation');
            $table->text('audio_text')->nullable();
            $table->string('source', 30)->default('seed');
            $table->boolean('is_approved')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
        Schema::dropIfExists('categories');
    }
};
