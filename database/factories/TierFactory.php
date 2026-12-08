<?php

namespace Database\Factories;

use App\Models\Tier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tier>
 */
class TierFactory extends Factory
{
    protected $model = Tier::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word());

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'sort_order' => fake()->numberBetween(1, 10),
            'min_xp' => fake()->numberBetween(0, 5000),
            'max_xp' => fake()->numberBetween(5001, 10000),
            'badge_color' => '#58CC02',
            'soft_color' => '#DFF7C8',
            'icon' => 'shield',
        ];
    }
}
