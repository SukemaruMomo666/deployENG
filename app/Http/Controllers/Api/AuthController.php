<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collectible;
use App\Models\Tier;
use App\Models\User;
use App\Models\UserCollectible;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'preferred_difficulty' => ['nullable', 'in:easy,medium,hard'],
        ]);

        $starterTier = Tier::orderBy('sort_order')->first();

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => 'learner',
            'xp' => 0,
            'level' => 1,
            'current_tier_id' => $starterTier?->id,
            'daily_streak' => 0,
            'longest_streak' => 0,
            'last_activity_date' => null,
            'gems' => 50,
            'preferred_difficulty' => $data['preferred_difficulty'] ?? 'medium',
        ]);

        $starterCollectible = Collectible::where('code', 'owl_spectacles')->first();
        if ($starterCollectible) {
            UserCollectible::firstOrCreate(
                ['user_id' => $user->id, 'collectible_id' => $starterCollectible->id],
                ['unlocked_at' => now()]
            );
        }

        $token = $user->createToken('web-app')->plainTextToken;
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user->fresh('tier')),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('tier')->where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if ($user->is_banned) {
            return response()->json(['message' => 'Your account has been suspended.'], 403);
        }

        $token = $user->createToken('web-app')->plainTextToken;
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Signed out cleanly.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->fresh(['tier']) ?? $request->user()->load('tier');

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'preferred_difficulty' => ['sometimes', 'required', 'in:easy,medium,hard'],
        ]);

        $user = $request->user();
        $user->update($data);

        return response()->json([
            'user' => $this->formatUser($user->fresh('tier')),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', strtolower($data['email']))->first();
        if ($user) {
            // Generate standard Laravel Password broker token (logs/mails via configured mailer)
            Password::broker()->createToken($user);
        }

        return response()->json([
            'message' => 'If an account matches that email, password recovery instructions have been prepared.',
        ]);
    }

    public function oauthStatus(): JsonResponse
    {
        return response()->json([
            'google_configured' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret')),
        ]);
    }

    public function googleRedirect(): JsonResponse|RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return response()->json([
                'message' => 'Google OAuth credentials are not configured on this server yet. See docs/SETUP_CREDENTIALS.md.',
            ], 503);
        }

        return Socialite::driver('google')->stateless()->redirect();
    }

    public function googleCallback(): JsonResponse|RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return response()->json(['message' => 'Google OAuth is not configured.'], 503);
        }

        $googleUser = Socialite::driver('google')->stateless()->user();
        $starterTier = Tier::orderBy('sort_order')->first();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', strtolower($googleUser->getEmail()))
            ->first();

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: 'English Explorer',
                'email' => strtolower($googleUser->getEmail()),
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
                'password' => Hash::make(Str::random(32)),
                'role' => 'learner',
                'current_tier_id' => $starterTier?->id,
                'daily_streak' => 0,
                'longest_streak' => 0,
                'last_activity_date' => null,
                'gems' => 50,
            ]);
        } else {
            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
            ]);
        }

        $token = $user->createToken('google-oauth')->plainTextToken;
        $frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');

        return redirect()->away("{$frontendUrl}/auth/callback?token=".urlencode($token));
    }

    private function formatUser(User $user): array
    {
        $tier = $user->tier ?? Tier::orderBy('sort_order')->first();
        $today = app(\App\Services\StreakService::class)->localNow($user)->toDateString();
        $streakActiveToday = (int) $user->daily_streak > 0
            && $user->last_activity_date !== null
            && $user->last_activity_date->toDateString() === $today;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'role' => $user->role,
            'xp' => $user->xp,
            'level' => $user->level,
            'daily_streak' => $user->daily_streak,
            'longest_streak' => $user->longest_streak,
            'last_activity_date' => $user->last_activity_date?->toDateString(),
            'streak_active_today' => $streakActiveToday,
            'gems' => $user->gems,
            'preferred_difficulty' => $user->preferred_difficulty,
            'tier' => $tier ? [
                'id' => $tier->id,
                'name' => $tier->name,
                'slug' => $tier->slug,
                'sort_order' => $tier->sort_order,
                'min_xp' => $tier->min_xp,
                'max_xp' => $tier->max_xp,
                'badge_color' => $tier->badge_color,
                'soft_color' => $tier->soft_color,
            ] : null,
        ];
    }
}
