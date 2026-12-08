<?php

namespace Database\Seeders;

use App\Models\GameRule;
use Illuminate\Database\Seeder;

class GameRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['key' => 'arena_max_hp', 'value_json' => ['value' => 100], 'description' => 'Starting HP for each player in 1v1 Arena matches'],
            ['key' => 'arena_wrong_damage', 'value_json' => ['value' => 25], 'description' => 'HP lost on an incorrect answer in 1v1 Arena'],
            ['key' => 'arena_timeout_damage', 'value_json' => ['value' => 20], 'description' => 'HP lost when a player times out on a round'],
            ['key' => 'arena_total_rounds', 'value_json' => ['value' => 5], 'description' => 'Default number of rounds per 1v1 Arena match'],
            ['key' => 'arena_round_seconds', 'value_json' => ['value' => 22], 'description' => 'Time limit per round in seconds'],
            ['key' => 'arena_disconnect_grace_seconds', 'value_json' => ['value' => 45], 'description' => 'Seconds before disconnected player forfeits active match'],
            ['key' => 'xp_per_correct', 'value_json' => ['value' => 20], 'description' => 'Base XP awarded per correct answer in learning sessions'],
            ['key' => 'xp_arena_win_bonus', 'value_json' => ['value' => 60], 'description' => 'Bonus XP awarded to the winner of a 1v1 Arena match'],
            ['key' => 'xp_boss_base', 'value_json' => ['value' => 80], 'description' => 'Base XP earned upon completing a Weekend Boss Fight'],
        ];

        foreach ($rules as $rule) {
            GameRule::updateOrCreate(['key' => $rule['key']], $rule);
        }
    }
}
