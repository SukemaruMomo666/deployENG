<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->unique();
            $table->unsignedInteger('min_xp');
            $table->unsignedInteger('max_xp')->nullable();
            $table->string('badge_color', 20)->default('#58CC02');
            $table->string('soft_color', 20)->default('#DFF7C8');
            $table->string('icon', 50)->default('sprout');
            $table->timestamps();
        });

        Schema::create('game_rules', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value_json');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_rules');
        Schema::dropIfExists('tiers');
    }
};
