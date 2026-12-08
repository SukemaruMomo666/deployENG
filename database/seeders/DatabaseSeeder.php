<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TierSeeder::class,
            GameRuleSeeder::class,
            CategorySeeder::class,
            QuestionSeeder::class,
            BossScenarioSeeder::class,
            GamificationSeeder::class,
            Phase5LearningQuestionsSeeder::class,
            ExtendedQuestionBankSeeder::class,
            ComprehensiveQuestionBankSeeder::class,
            Phase4NormalizedSeeder::class,
            FinalPhaseBilingualSeeder::class,
        ]);
    }
}
