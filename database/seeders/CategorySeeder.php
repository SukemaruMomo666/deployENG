<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Vocabulary', 'slug' => 'vocabulary', 'description' => 'Everyday fluency, vivid synonyms, and smart collocations.', 'color_hex' => '#58CC02', 'soft_hex' => '#DFF7C8', 'icon' => 'sparkles', 'sort_order' => 1],
            ['name' => 'Grammar', 'slug' => 'grammar', 'description' => 'Clean tenses, conditionals, prepositions, and sentence flow.', 'color_hex' => '#38BDF8', 'soft_hex' => '#E0F5FE', 'icon' => 'layers', 'sort_order' => 2],
            ['name' => 'Idioms & Phrases', 'slug' => 'idioms', 'description' => 'Natural expressions and upbeat phrasal verbs.', 'color_hex' => '#FFC800', 'soft_hex' => '#FFF6CC', 'icon' => 'message-circle', 'sort_order' => 3],
            ['name' => 'Real-World Listening & Speaking', 'slug' => 'real-world', 'description' => 'Practical travel, study, and workplace communication.', 'color_hex' => '#FF9600', 'soft_hex' => '#FFEED6', 'icon' => 'mic', 'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
