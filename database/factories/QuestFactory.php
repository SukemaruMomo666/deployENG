<?php

namespace Database\Factories;

use App\Models\Quest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quest>
 */
class QuestFactory extends Factory
{
    protected $model = Quest::class;

    public function definition(): array
    {
        return [
            'code' => 'quest_'.fake()->unique()->lexify('??????'),
            'title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->sentence(),
            'type' => fake()->randomElement(['complete_session', 'correct_answer', 'arena_match']),
            'target_count' => fake()->numberBetween(1, 5),
            'xp_reward' => fake()->randomElement([40, 60, 80]),
            'gems_reward' => fake()->randomElement([10, 15, 25]),
            'is_daily' => true,
        ];
    }
}
