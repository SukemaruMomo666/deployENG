<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionOption>
 */
class QuestionOptionFactory extends Factory
{
    protected $model = QuestionOption::class;

    public function definition(): array
    {
        $key = fake()->unique()->randomElement(['a', 'b', 'c', 'd']).'-'.fake()->numberBetween(1, 99999);

        return [
            'question_id' => Question::factory(),
            'option_key' => substr($key, 0, 32),
            'label' => fake()->words(3, true),
            'is_correct' => false,
            'sort_order' => fake()->numberBetween(0, 3),
        ];
    }
}
