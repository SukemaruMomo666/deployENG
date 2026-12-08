<?php

namespace Database\Factories;

use App\Models\LeaderboardSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaderboardSeason>
 */
class LeaderboardSeasonFactory extends Factory
{
    protected $model = LeaderboardSeason::class;

    public function definition(): array
    {
        return [
            'slug' => 'season-'.fake()->unique()->numberBetween(1, 9999),
            'name' => 'Emerald Wing Season #'.fake()->numberBetween(1, 50),
            'starts_at' => now()->startOfWeek(),
            'ends_at' => now()->endOfWeek(),
            'is_active' => true,
        ];
    }
}
