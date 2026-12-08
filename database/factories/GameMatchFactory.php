<?php

namespace Database\Factories;

use App\Models\GameMatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GameMatch>
 */
class GameMatchFactory extends Factory
{
    protected $model = GameMatch::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'invite_code' => strtoupper(Str::random(6)),
            'mode' => 'multiple_choice',
            'status' => 'waiting',
            'is_ai_opponent' => false,
            'max_hp' => 100,
            'total_rounds' => 5,
            'current_round' => 1,
            'round_seconds' => 22,
            'rules_snapshot_json' => [
                'max_hp' => 100,
                'wrong_damage' => 25,
                'timeout_damage' => 20,
                'round_seconds' => 22,
            ],
        ];
    }
}
