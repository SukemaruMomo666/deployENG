<?php

namespace Database\Factories;

use App\Models\BossScenario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BossScenario>
 */
class BossScenarioFactory extends Factory
{
    protected $model = BossScenario::class;

    public function definition(): array
    {
        $title = ucwords(fake()->words(3, true));

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 9999),
            'title' => $title,
            'setting_label' => 'City Cafe',
            'boss_name' => fake()->name(),
            'boss_role' => 'Senior Interviewer',
            'description' => fake()->sentence(),
            'opening_line' => 'Good morning! Tell me about yourself clearly.',
            'objectives_json' => ['Use polite greetings', 'Respond in full sentences'],
            'fallback_turns_json' => ['Great answer! What else can you share?'],
            'accent_hex' => '#FF9600',
            'soft_hex' => '#FFEED6',
            'is_active' => true,
        ];
    }
}
