<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_preferences', function (Blueprint $table) {
            if (! Schema::hasColumn('user_preferences', 'ui_language')) {
                $table->string('ui_language', 8)->default('id')->after('locale');
            }
            if (! Schema::hasColumn('user_preferences', 'english_variety')) {
                $table->string('english_variety', 12)->default('both')->after('ui_language');
            }
            if (! Schema::hasColumn('user_preferences', 'show_translations_default')) {
                $table->boolean('show_translations_default')->default(true)->after('english_variety');
            }
            if (! Schema::hasColumn('user_preferences', 'immersion_mode')) {
                $table->boolean('immersion_mode')->default(false)->after('show_translations_default');
            }
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('user_profiles', 'cefr_level')) {
                $table->string('cefr_level', 4)->default('A2')->after('english_level');
            }
            if (! Schema::hasColumn('user_profiles', 'learning_goals_json')) {
                $table->json('learning_goals_json')->nullable()->after('cefr_level');
            }
            if (! Schema::hasColumn('user_profiles', 'weak_topics_json')) {
                $table->json('weak_topics_json')->nullable()->after('learning_goals_json');
            }
            if (! Schema::hasColumn('user_profiles', 'vocabulary_mastered_count')) {
                $table->unsignedInteger('vocabulary_mastered_count')->default(0)->after('weak_topics_json');
            }
            if (! Schema::hasColumn('user_profiles', 'grammar_mastery_pct')) {
                $table->unsignedTinyInteger('grammar_mastery_pct')->default(0)->after('vocabulary_mastered_count');
            }
        });

        Schema::table('questions', function (Blueprint $table) {
            if (! Schema::hasColumn('questions', 'cefr_level')) {
                $table->string('cefr_level', 4)->nullable()->index()->after('language_level');
            }
            if (! Schema::hasColumn('questions', 'indonesian_translation')) {
                $table->text('indonesian_translation')->nullable()->after('explanation');
            }
            if (! Schema::hasColumn('questions', 'indonesian_explanation')) {
                $table->text('indonesian_explanation')->nullable()->after('indonesian_translation');
            }
            if (! Schema::hasColumn('questions', 'natural_alternatives_json')) {
                $table->json('natural_alternatives_json')->nullable()->after('indonesian_explanation');
            }
            if (! Schema::hasColumn('questions', 'english_variety')) {
                $table->string('english_variety', 12)->default('both')->after('natural_alternatives_json');
            }
            if (! Schema::hasColumn('questions', 'register_level')) {
                $table->string('register_level', 24)->nullable()->after('english_variety');
            }
        });

        Schema::create('cefr_modules', function (Blueprint $table) {
            $table->id();
            $table->string('cefr_level', 4)->index(); // A1, A2, B1, B2, C1, C2
            $table->string('skill_track', 40)->index(); // grammar, vocabulary, reading, writing, listening, speaking, pronunciation, conversation, idioms, phrasal_verbs, everyday_expressions, professional_communication, cultural_context
            $table->string('slug', 120)->unique();
            $table->string('title_id', 180);
            $table->string('title_en', 180);
            $table->text('objective_id');
            $table->text('objective_en');
            $table->json('lesson_content_json');
            $table->json('practice_questions_json');
            $table->json('review_exercises_json');
            $table->json('assessment_items_json');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['cefr_level', 'skill_track']);
        });

        Schema::create('user_cefr_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('cefr_module_id')->constrained('cefr_modules')->cascadeOnDelete();
            $table->boolean('lesson_completed')->default(false);
            $table->unsignedTinyInteger('practice_score_pct')->default(0);
            $table->unsignedTinyInteger('assessment_score_pct')->default(0);
            $table->unsignedInteger('attempts_count')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'cefr_module_id']);
        });

        Schema::create('variety_comparisons', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32)->index(); // vocabulary, spelling, pronunciation, expressions, cultural_context
            $table->string('slug', 100)->unique();
            $table->string('us_expression', 180);
            $table->string('uk_expression', 180);
            $table->string('us_ipa', 120)->nullable();
            $table->string('uk_ipa', 120)->nullable();
            $table->string('indonesian_meaning', 240);
            $table->text('example_us');
            $table->text('example_uk');
            $table->text('example_id');
            $table->text('usage_context_id');
            $table->text('pronunciation_guidance_id');
            $table->text('cultural_note_id')->nullable();
            $table->string('cefr_level', 4)->default('A2');
            $table->timestamps();
        });

        Schema::create('register_expressions', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 60)->index();
            $table->string('register_category', 32)->index(); // formal, informal, casual, slang, internet_slang, professional, academic, romantic_affectionate, everyday_native
            $table->string('expression', 255);
            $table->string('indonesian_meaning', 255);
            $table->string('formality_level', 40);
            $table->text('context_id');
            $table->string('audience_id', 180);
            $table->boolean('work_suitable')->default(false);
            $table->string('variety', 12)->default('both'); // us, uk, both
            $table->text('example_dialogue');
            $table->string('caution_label', 60)->nullable(); // slang_evolving, regional, caution_inappropriate, dated, casual_only
            $table->text('caution_note_id')->nullable();
            $table->string('cefr_level', 4)->default('B1');
            $table->timestamps();
        });

        Schema::create('indonesian_challenges', function (Blueprint $table) {
            $table->id();
            $table->string('topic_slug', 60)->unique();
            $table->string('title_id', 180);
            $table->string('title_en', 180);
            $table->text('common_mistake');
            $table->text('correct_expression');
            $table->text('why_it_happens_id');
            $table->text('indonesian_explanation');
            $table->json('natural_alternatives_json');
            $table->json('practice_question_json');
            $table->string('cefr_level', 4)->default('A2');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('conversation_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('title_id', 160);
            $table->string('title_en', 160);
            $table->string('partner_name', 80);
            $table->string('partner_role_id', 120);
            $table->text('description_id');
            $table->text('opening_line_us_casual');
            $table->text('opening_line_us_formal');
            $table->text('opening_line_uk_casual');
            $table->text('opening_line_uk_formal');
            $table->json('objectives_id_json');
            $table->json('useful_phrases_json');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('conversation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_scenario_id')->constrained('conversation_scenarios')->cascadeOnDelete();
            $table->string('difficulty', 20)->default('intermediate'); // beginner, intermediate, advanced
            $table->string('variety', 12)->default('us'); // us, uk
            $table->string('style', 20)->default('casual'); // formal, casual
            $table->string('status', 20)->default('active')->index();
            $table->unsignedTinyInteger('turn_count')->default(0);
            $table->json('messages_json');
            $table->json('evaluation_json')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('couple_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('partner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100)->default('Partner Belajar Inggris');
            $table->string('invite_code', 16)->unique();
            $table->string('status', 20)->default('pending')->index(); // pending, active, archived
            $table->unsignedInteger('shared_streak')->default(1);
            $table->unsignedInteger('shared_xp')->default(0);
            $table->timestamp('connected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('couple_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_group_id')->constrained('couple_groups')->cascadeOnDelete();
            $table->string('activity_type', 40)->index(); // daily_quest, vocab_duel, grammar_battle, conversation_challenge, speaking_together
            $table->string('title_id', 180);
            $table->json('prompt_payload_json');
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('active')->index(); // active, completed
            $table->json('owner_submission_json')->nullable();
            $table->json('partner_submission_json')->nullable();
            $table->foreignId('winner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('couple_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_group_id')->constrained('couple_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('message_type', 24)->default('note'); // note, celebration, reminder
            $table->string('body', 400);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couple_messages');
        Schema::dropIfExists('couple_activities');
        Schema::dropIfExists('couple_groups');
        Schema::dropIfExists('conversation_sessions');
        Schema::dropIfExists('conversation_scenarios');
        Schema::dropIfExists('indonesian_challenges');
        Schema::dropIfExists('register_expressions');
        Schema::dropIfExists('variety_comparisons');
        Schema::dropIfExists('user_cefr_progress');
        Schema::dropIfExists('cefr_modules');

        Schema::table('questions', function (Blueprint $table) {
            $cols = array_filter([
                'cefr_level',
                'indonesian_translation',
                'indonesian_explanation',
                'natural_alternatives_json',
                'english_variety',
                'register_level',
            ], fn ($c) => Schema::hasColumn('questions', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $cols = array_filter([
                'cefr_level',
                'learning_goals_json',
                'weak_topics_json',
                'vocabulary_mastered_count',
                'grammar_mastery_pct',
            ], fn ($c) => Schema::hasColumn('user_profiles', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('user_preferences', function (Blueprint $table) {
            $cols = array_filter([
                'ui_language',
                'english_variety',
                'show_translations_default',
                'immersion_mode',
            ], fn ($c) => Schema::hasColumn('user_preferences', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
