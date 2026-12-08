<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar_url')->nullable()->after('google_id');
            $table->string('role', 30)->default('learner')->after('password');
            $table->unsignedInteger('xp')->default(0)->after('role');
            $table->unsignedInteger('level')->default(1)->after('xp');
            $table->foreignId('current_tier_id')->nullable()->after('level')->constrained('tiers')->nullOnDelete();
            $table->unsignedInteger('daily_streak')->default(0)->after('current_tier_id');
            $table->unsignedInteger('longest_streak')->default(0)->after('daily_streak');
            $table->date('last_activity_date')->nullable()->after('longest_streak');
            $table->unsignedInteger('gems')->default(50)->after('last_activity_date');
            $table->string('preferred_difficulty', 20)->default('medium')->after('gems');
            $table->boolean('is_banned')->default(false)->after('preferred_difficulty');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_tier_id');
            $table->dropColumn([
                'google_id',
                'avatar_url',
                'role',
                'xp',
                'level',
                'daily_streak',
                'longest_streak',
                'last_activity_date',
                'gems',
                'preferred_difficulty',
                'is_banned',
            ]);
        });
    }
};
