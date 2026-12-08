<?php

namespace Database\Factories;

use App\Models\LearningCategory;
use App\Models\LearningLesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearningLesson>
 */
class LearningLessonFactory extends Factory
{
    protected $model = LearningLesson::class;

    public function definition(): array
    {
        $title = ucwords(fake()->words(3, true));

        return [
            'learning_category_id' => LearningCategory::factory(),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'title' => $title,
            'description' => fake()->sentence(),
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'estimated_minutes' => fake()->numberBetween(3, 12),
            'xp_reward' => fake()->randomElement([40, 60, 80]),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_published' => true,
        ];
    }
}
