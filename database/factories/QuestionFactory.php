<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\LearningCategory;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        $catId = Category::query()->value('id') ?? Category::create([
            'name' => 'Grammar',
            'slug' => 'grammar-'.fake()->unique()->numberBetween(1, 99999),
            'description' => 'Core grammar rules',
            'color_hex' => '#58CC02',
            'soft_hex' => '#DFF7C8',
            'icon' => 'book',
            'sort_order' => 1,
            'is_active' => true,
        ])->id;

        return [
            'category_id' => $catId,
            'learning_category_id' => LearningCategory::factory(),
            'mode' => 'multiple_choice',
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'prompt' => fake()->sentence().'?',
            'context_sentence' => fake()->sentence(),
            'options_json' => ['Option A', 'Option B', 'Option C', 'Option D'],
            'correct_answer_json' => ['answer' => 'Option A'],
            'explanation' => 'Option A matches standard English grammar.',
            'audio_text' => null,
            'source' => 'factory',
            'is_approved' => true,
        ];
    }
}
