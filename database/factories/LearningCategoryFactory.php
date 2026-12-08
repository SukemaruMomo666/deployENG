<?php

namespace Database\Factories;

use App\Models\LearningCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearningCategory>
 */
class LearningCategoryFactory extends Factory
{
    protected $model = LearningCategory::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'name' => ucwords($name),
            'description' => fake()->sentence(),
            'icon' => 'book',
            'color_hex' => '#58CC02',
            'sort_order' => fake()->numberBetween(1, 20),
            'is_active' => true,
        ];
    }
}
