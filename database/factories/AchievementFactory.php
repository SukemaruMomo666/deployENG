<?php

namespace Database\Factories;

use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
{
    protected $model = Achievement::class;

    public function definition(): array
    {
        return [
            'code' => 'ach_'.fake()->unique()->lexify('??????'),
            'title' => ucwords(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'icon' => 'award',
            'accent_hex' => '#FFC800',
            'xp_reward' => 50,
        ];
    }
}
