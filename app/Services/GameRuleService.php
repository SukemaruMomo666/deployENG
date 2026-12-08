<?php

namespace App\Services;

use App\Models\GameRule;
use Illuminate\Support\Facades\Cache;

class GameRuleService
{
    public const DEFAULTS = [
        'arena_max_hp' => 100,
        'arena_wrong_damage' => 25,
        'arena_timeout_damage' => 20,
        'arena_total_rounds' => 5,
        'arena_round_seconds' => 22,
        'arena_disconnect_grace_seconds' => 45,
        'xp_per_correct' => 20,
        'xp_arena_win_bonus' => 60,
        'xp_boss_base' => 80,
    ];

    public function getInt(string $key, ?int $fallback = null): int
    {
        $all = $this->all();
        if (array_key_exists($key, $all)) {
            return (int) $all[$key];
        }
        return $fallback ?? (int) (self::DEFAULTS[$key] ?? 0);
    }

    public function all(): array
    {
        return Cache::remember('game_rules_map', 60, function () {
            $map = self::DEFAULTS;
            foreach (GameRule::all() as $rule) {
                $val = $rule->value_json;
                $map[$rule->key] = is_array($val) && array_key_exists('value', $val) ? $val['value'] : $val;
            }
            return $map;
        });
    }

    public function clearCache(): void
    {
        Cache::forget('game_rules_map');
    }
}
