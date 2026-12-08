<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\ArenaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BossFightController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GamificationController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LearningController;
use App\Http\Controllers\Api\V1\AchievementController as V1AchievementController;
use App\Http\Controllers\Api\V1\AdminController as V1AdminController;
use App\Http\Controllers\Api\V1\AiController as V1AiController;
use App\Http\Controllers\Api\V1\AuthController as V1AuthController;
use App\Http\Controllers\Api\V1\BossController as V1BossController;
use App\Http\Controllers\Api\V1\ConversationSimulatorController as V1ConversationSimulatorController;
use App\Http\Controllers\Api\V1\CoupleLearningController as V1CoupleLearningController;
use App\Http\Controllers\Api\V1\CurriculumController as V1CurriculumController;
use App\Http\Controllers\Api\V1\LeaderboardController as V1LeaderboardController;
use App\Http\Controllers\Api\V1\LearningController as V1LearningController;
use App\Http\Controllers\Api\V1\MatchController as V1MatchController;
use App\Http\Controllers\Api\V1\ProgressionController as V1ProgressionController;
use App\Http\Controllers\Api\V1\QuestController as V1QuestController;
use App\Http\Controllers\Api\V1\QuestionController as V1QuestionController;
use App\Http\Controllers\Api\V1\UserProfileController as V1UserProfileController;
use Illuminate\Support\Facades\Route;

// Public health & config endpoints
Route::get('/health', HealthController::class);
Route::get('/tiers', [GamificationController::class, 'tiers']);
Route::get('/auth/oauth-status', [AuthController::class, 'oauthStatus']);

// Public Auth endpoints (rate-limited)
Route::middleware('throttle:auth')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect']);
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);
});

// Authenticated Learner & Arena APIs
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Learning Modes
    Route::get('/learn/modes', [LearningController::class, 'modes']);
    Route::post('/learn/sessions', [LearningController::class, 'startSession']);
    Route::post('/learn/sessions/{session}/answer', [LearningController::class, 'submitAnswer']);
    Route::post('/learn/sessions/{session}/complete', [LearningController::class, 'completeSession']);

    // 1v1 Competitive Arena
    Route::get('/arena/lobby', [ArenaController::class, 'lobby']);
    Route::post('/arena/matchmake', [ArenaController::class, 'matchmake']);
    Route::post('/arena/join', [ArenaController::class, 'joinByCode']);
    Route::get('/arena/matches/{match}', [ArenaController::class, 'show']);
    Route::post('/arena/matches/{match}/round', [ArenaController::class, 'submitRound']);
    Route::post('/arena/matches/{match}/heartbeat', [ArenaController::class, 'heartbeat']);
    Route::post('/arena/matches/{match}/rematch', [ArenaController::class, 'rematch']);

    // AI Learning Lab
    Route::middleware('throttle:ai')->prefix('/ai')->group(function () {
        Route::get('/status', [AiController::class, 'status']);
        Route::post('/generate-questions', [AiController::class, 'generateQuestions']);
        Route::post('/explain-grammar', [AiController::class, 'explainGrammar']);
    });

    // Weekend Boss Fights
    Route::get('/boss-fights/scenarios', [BossFightController::class, 'scenarios']);
    Route::post('/boss-fights/start', [BossFightController::class, 'start']);
    Route::get('/boss-fights/{session}', [BossFightController::class, 'show']);
    Route::post('/boss-fights/{session}/turn', [BossFightController::class, 'sendTurn']);

    // Gamification & Reporting
    Route::get('/quests', [GamificationController::class, 'quests']);
    Route::post('/quests/{userQuest}/claim', [GamificationController::class, 'claimQuest']);
    Route::get('/leaderboard', [GamificationController::class, 'leaderboard']);
    Route::get('/collectibles', [GamificationController::class, 'collectibles']);
    Route::post('/collectibles/{collectible}/favorite', [GamificationController::class, 'toggleFavoriteCollectible']);
    Route::post('/reports', [GamificationController::class, 'reportQuestion']);
});

// Admin APIs
Route::middleware(['auth:sanctum', 'admin', 'throttle:api'])->prefix('/admin')->group(function () {
    Route::get('/overview', [AdminController::class, 'overview']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
    Route::get('/questions', [AdminController::class, 'questions']);
    Route::post('/questions', [AdminController::class, 'storeQuestion']);
    Route::patch('/questions/{question}', [AdminController::class, 'updateQuestion']);
    Route::delete('/questions/{question}', [AdminController::class, 'deleteQuestion']);
    Route::get('/categories', [AdminController::class, 'categories']);
    Route::post('/categories', [AdminController::class, 'storeCategory']);
    Route::get('/rules', [AdminController::class, 'rules']);
    Route::patch('/rules/{rule}', [AdminController::class, 'updateRule']);
    Route::get('/ai-settings', [AdminController::class, 'aiSettings']);
    Route::patch('/ai-settings', [AdminController::class, 'updateAiSettings']);
    Route::get('/matches', [AdminController::class, 'matches']);
    Route::get('/reports', [AdminController::class, 'reports']);
    Route::patch('/reports/{report}', [AdminController::class, 'resolveReport']);
});

// ====================================================================
// Phase 4 Versioned API (/api/v1)
// ====================================================================
Route::prefix('v1')->group(function () {
    // Public auth & OAuth endpoints
    Route::prefix('auth')->group(function () {
        Route::get('/oauth-status', [V1AuthController::class, 'oauthStatus']);
        Route::middleware('throttle:auth')->group(function () {
            Route::post('/register', [V1AuthController::class, 'register']);
            Route::post('/login', [V1AuthController::class, 'login']);
            Route::post('/forgot-password', [V1AuthController::class, 'forgotPassword']);
            Route::post('/reset-password', [V1AuthController::class, 'resetPassword']);
            Route::get('/google/redirect', [V1AuthController::class, 'googleRedirect']);
            Route::get('/google/callback', [V1AuthController::class, 'googleCallback']);
        });

        Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
            Route::get('/me', [V1AuthController::class, 'me']);
            Route::post('/logout', [V1AuthController::class, 'logout']);
            Route::get('/sessions', [V1AuthController::class, 'sessions']);
            Route::delete('/sessions/{sessionId}', [V1AuthController::class, 'revokeSession']);
            Route::get('/oauth-accounts', [V1AuthController::class, 'oauthAccounts']);
            Route::delete('/oauth-accounts/{provider}', [V1AuthController::class, 'unlinkOauthAccount']);
        });
    });

    // Authenticated v1 application endpoints
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        // User profile, avatar, stats, tiers, history, notifications
        Route::prefix('users')->group(function () {
            Route::get('/me/profile', [V1UserProfileController::class, 'showProfile']);
            Route::patch('/me/profile', [V1UserProfileController::class, 'updateProfile']);
            Route::post('/me/avatar', [V1UserProfileController::class, 'updateAvatar']);
            Route::get('/me/statistics', [V1UserProfileController::class, 'statistics']);
            Route::get('/me/tier', [V1UserProfileController::class, 'tier']);
            Route::get('/me/history', [V1UserProfileController::class, 'history']);
            Route::get('/me/notifications', [V1UserProfileController::class, 'notifications']);
            Route::post('/me/notifications/read-all', [V1UserProfileController::class, 'markAllNotificationsRead']);
            Route::post('/me/notifications/{notification}/read', [V1UserProfileController::class, 'markNotificationRead']);

            // Ownership / admin authorized user lookups
            Route::get('/{user}/profile', [V1UserProfileController::class, 'showProfile']);
            Route::patch('/{user}/profile', [V1UserProfileController::class, 'updateProfile']);
            Route::get('/{user}/statistics', [V1UserProfileController::class, 'statistics']);
            Route::get('/{user}/history', [V1UserProfileController::class, 'history']);
        });

        // Learning engine
        Route::prefix('learning')->group(function () {
            Route::get('/modes', [V1LearningController::class, 'modes']);
            Route::get('/recommendations', [V1LearningController::class, 'recommendations']);
            Route::get('/history', [V1LearningController::class, 'history']);
            Route::get('/categories', [V1LearningController::class, 'categories']);
            Route::get('/lessons', [V1LearningController::class, 'lessons']);
            Route::post('/sessions', [V1LearningController::class, 'startSession'])->middleware('throttle:mutations');
            Route::post('/sessions/{session}/attempts', [V1LearningController::class, 'submitAttempt'])->middleware('throttle:mutations');
            Route::post('/sessions/{session}/complete', [V1LearningController::class, 'completeSession'])->middleware('throttle:mutations');
        });

        // Question bank
        Route::prefix('questions')->group(function () {
            Route::get('/', [V1QuestionController::class, 'index']);
            Route::get('/{question}', [V1QuestionController::class, 'show']);
        });

        // Competitive 1v1 matches & real-time matchmaking
        Route::prefix('matches')->group(function () {
            Route::get('/', [V1MatchController::class, 'index']);
            Route::post('/queue', [V1MatchController::class, 'queue'])->middleware('throttle:mutations');
            Route::delete('/queue', [V1MatchController::class, 'cancelQueue'])->middleware('throttle:mutations');
            Route::post('/invitations', [V1MatchController::class, 'createInvitation'])->middleware('throttle:mutations');
            Route::post('/invitations/{code}/accept', [V1MatchController::class, 'acceptInvitation'])->middleware('throttle:mutations');
            Route::post('/', [V1MatchController::class, 'store'])->middleware('throttle:mutations');
            Route::post('/join', [V1MatchController::class, 'join'])->middleware('throttle:mutations');
            Route::post('/{match}/join', [V1MatchController::class, 'join'])->middleware('throttle:mutations');
            Route::post('/{match}/start', [V1MatchController::class, 'start'])->middleware('throttle:mutations');
            Route::get('/{match}', [V1MatchController::class, 'show']);
            Route::post('/{match}/answers', [V1MatchController::class, 'submitAnswer'])->middleware('throttle:mutations');
            Route::post('/{match}/heartbeat', [V1MatchController::class, 'heartbeat']);
            Route::post('/{match}/disconnect', [V1MatchController::class, 'disconnect']);
            Route::post('/{match}/cancel', [V1MatchController::class, 'cancel'])->middleware('throttle:mutations');
            Route::post('/{match}/complete', [V1MatchController::class, 'complete'])->middleware('throttle:mutations');
        });

        // Leaderboards
        Route::prefix('leaderboards')->group(function () {
            Route::get('/', [V1LeaderboardController::class, 'index']);
            Route::get('/seasons', [V1LeaderboardController::class, 'seasons']);
            Route::get('/seasons/{season}', [V1LeaderboardController::class, 'index']);
        });

        // Quests & Achievements
        Route::prefix('quests')->group(function () {
            Route::get('/', [V1QuestController::class, 'index']);
            Route::post('/{userQuest}/claim', [V1QuestController::class, 'claim'])->middleware('throttle:mutations');
        });

        Route::prefix('achievements')->group(function () {
            Route::get('/', [V1AchievementController::class, 'index']);
            Route::post('/{achievement}/claim', [V1AchievementController::class, 'claim'])->middleware('throttle:mutations');
        });

        // Progression, Streaks, Collectibles & Friends
        Route::prefix('progression')->group(function () {
            Route::get('/summary', [V1ProgressionController::class, 'summary']);
            Route::get('/ledger', [V1ProgressionController::class, 'ledger']);
            Route::post('/streak/recover', [V1ProgressionController::class, 'recoverStreak'])->middleware('throttle:mutations');
            Route::patch('/timezone', [V1ProgressionController::class, 'updateTimezone'])->middleware('throttle:mutations');
            Route::get('/collectibles', [V1ProgressionController::class, 'collectibles']);
            Route::post('/collectibles/{collectible}/favorite', [V1ProgressionController::class, 'toggleFavoriteCollectible'])->middleware('throttle:mutations');
            Route::get('/friends', [V1ProgressionController::class, 'friends']);
            Route::post('/friends', [V1ProgressionController::class, 'addFriend'])->middleware('throttle:mutations');
        });

        // Boss roleplay
        Route::prefix('boss')->group(function () {
            Route::get('/scenarios', [V1BossController::class, 'scenarios']);
            Route::get('/sessions', [V1BossController::class, 'sessions']);
            Route::post('/sessions', [V1BossController::class, 'startSession'])->middleware('throttle:ai');
            Route::get('/sessions/{session}', [V1BossController::class, 'showSession']);
            Route::post('/sessions/{session}/messages', [V1BossController::class, 'sendMessage'])->middleware('throttle:ai');
            Route::post('/sessions/{session}/complete', [V1BossController::class, 'completeSession'])->middleware('throttle:mutations');
        });

        // AI Gemini / Fallback Services
        Route::prefix('ai')->group(function () {
            Route::get('/status', [V1AiController::class, 'status']);
            Route::get('/adaptive-plan', [V1AiController::class, 'adaptivePlan']);
            Route::get('/jobs/{jobId}', [V1AiController::class, 'jobStatus']);
            Route::middleware('throttle:ai')->group(function () {
                Route::post('/questions/generate', [V1AiController::class, 'generateQuestions']);
                Route::post('/feedback', [V1AiController::class, 'feedback']);
                Route::post('/tutor', [V1AiController::class, 'tutor']);
            });
        });

        // Personal Bilingual Profile & Indonesian-First Curriculum
        Route::get('/profile/learning-summary', [V1CurriculumController::class, 'learningSummary']);
        Route::prefix('curriculum')->group(function () {
            Route::get('/cefr', [V1CurriculumController::class, 'cefrModules']);
            Route::post('/cefr/{module}/complete', [V1CurriculumController::class, 'completeCefrModule'])->middleware('throttle:mutations');
            Route::get('/us-uk', [V1CurriculumController::class, 'usUkComparisons']);
            Route::get('/registers', [V1CurriculumController::class, 'registerExpressions']);
            Route::get('/indonesian-challenges', [V1CurriculumController::class, 'indonesianChallenges']);
            Route::post('/indonesian-challenges/{challenge}/practice', [V1CurriculumController::class, 'submitIndonesianChallenge'])->middleware('throttle:mutations');
        });

        // 17-Scenario Real-Life Conversation Simulator
        Route::prefix('conversations')->group(function () {
            Route::get('/scenarios', [V1ConversationSimulatorController::class, 'scenarios']);
            Route::post('/sessions', [V1ConversationSimulatorController::class, 'startSession'])->middleware('throttle:mutations');
            Route::get('/sessions/{session}', [V1ConversationSimulatorController::class, 'showSession']);
            Route::post('/sessions/{session}/messages', [V1ConversationSimulatorController::class, 'sendMessage'])->middleware('throttle:ai');
            Route::post('/sessions/{session}/complete', [V1ConversationSimulatorController::class, 'completeSession'])->middleware('throttle:mutations');
        });

        // Private Two-User Couple Learning Mode
        Route::prefix('couple')->group(function () {
            Route::get('/', [V1CoupleLearningController::class, 'dashboard']);
            Route::post('/create', [V1CoupleLearningController::class, 'create'])->middleware('throttle:mutations');
            Route::post('/join', [V1CoupleLearningController::class, 'join'])->middleware('throttle:mutations');
            Route::post('/leave', [V1CoupleLearningController::class, 'leave'])->middleware('throttle:mutations');
            Route::post('/activities', [V1CoupleLearningController::class, 'createActivity'])->middleware('throttle:mutations');
            Route::post('/activities/{activity}/submit', [V1CoupleLearningController::class, 'submitActivity'])->middleware('throttle:mutations');
            Route::post('/messages', [V1CoupleLearningController::class, 'postMessage'])->middleware('throttle:mutations');
        });

        // Versioned Admin endpoints
        Route::middleware('admin')->prefix('admin')->group(function () {
            Route::get('/overview', [V1AdminController::class, 'overview']);
            Route::get('/users', [V1AdminController::class, 'users']);
            Route::get('/users/{user}', [V1AdminController::class, 'showUser']);
            Route::patch('/users/{user}', [V1AdminController::class, 'updateUser']);
            Route::get('/categories', [V1AdminController::class, 'categories']);
            Route::post('/categories', [V1AdminController::class, 'storeCategory']);
            Route::patch('/categories/{category}', [V1AdminController::class, 'updateCategory']);
            Route::delete('/categories/{category}', [V1AdminController::class, 'deleteCategory']);
            Route::get('/lessons', [V1AdminController::class, 'lessons']);
            Route::post('/lessons', [V1AdminController::class, 'storeLesson']);
            Route::patch('/lessons/{lesson}', [V1AdminController::class, 'updateLesson']);
            Route::delete('/lessons/{lesson}', [V1AdminController::class, 'deleteLesson']);
            Route::get('/content/summary', [V1AdminController::class, 'contentSummary']);
            Route::get('/questions', [V1AdminController::class, 'questions']);
            Route::post('/questions/preview', [V1AdminController::class, 'previewQuestion']);
            Route::post('/questions/import', [V1AdminController::class, 'importQuestions']);
            Route::post('/questions', [V1AdminController::class, 'storeQuestion']);
            Route::patch('/questions/{question}', [V1AdminController::class, 'updateQuestion']);
            Route::delete('/questions/{question}', [V1AdminController::class, 'deleteQuestion']);
            Route::get('/matches', [V1AdminController::class, 'matches']);
            Route::get('/matches/{match}', [V1AdminController::class, 'showMatch']);
            Route::patch('/rules/{rule}', [V1AdminController::class, 'updateRule']);
            Route::get('/ai-settings', [V1AdminController::class, 'aiSettings']);
            Route::patch('/ai-settings', [V1AdminController::class, 'updateAiSettings']);
            Route::post('/ai-settings/test', [V1AdminController::class, 'testAiConnection']);
            Route::get('/ai-logs', [V1AdminController::class, 'aiLogs']);
            Route::get('/ai-prompts', [V1AiController::class, 'prompts']);
            Route::get('/reports', [V1AdminController::class, 'reports']);
            Route::patch('/reports/{report}', [V1AdminController::class, 'resolveReport']);
            Route::get('/analytics', [V1AdminController::class, 'analytics']);
            Route::get('/analytics/export', [V1AdminController::class, 'exportAnalytics']);
            Route::get('/audit-logs', [V1AdminController::class, 'auditLogs']);
        });
    });
});
