<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\ForgotPasswordRequest;
use App\Http\Requests\V1\LoginRequest;
use App\Http\Requests\V1\RegisterRequest;
use App\Http\Requests\V1\ResetPasswordRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\OauthAccount;
use App\Models\Tier;
use App\Models\User;
use App\Services\XpLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function __construct(private XpLedgerService $xpLedger) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $starterTier = Tier::orderBy('sort_order')->first();

        $user = DB::transaction(function () use ($data, $starterTier) {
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

            $this->xpLedger->ensureUserDomainRecords($user);

            if (isset($data['english_level']) || isset($data['native_language'])) {
                $user->profile()->update([
                    'english_level' => $data['english_level'] ?? 'beginner',
                    'native_language' => $data['native_language'] ?? null,
                ]);
            }

            return $user->fresh(['tier', 'profile', 'statistic', 'preference']);
        });

        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'user' => new UserResource($user),
            'auth_mode' => 'sanctum_cookie',
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::with(['tier', 'profile', 'statistic', 'preference'])
            ->where('email', strtolower($data['email']))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if ($user->is_banned) {
            return response()->json(['message' => 'Your account has been suspended.'], 403);
        }

        $this->xpLedger->ensureUserDomainRecords($user);

        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'user' => new UserResource($user->fresh(['tier', 'profile', 'statistic', 'preference'])),
            'auth_mode' => 'sanctum_cookie',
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
        $user = $request->user();
        $this->xpLedger->ensureUserDomainRecords($user);

        return response()->json([
            'user' => new UserResource($user->fresh(['tier', 'profile', 'statistic', 'preference'])),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = strtolower($request->validated()['email']);
        $user = User::where('email', $email)->first();

        $token = null;
        if ($user) {
            $token = Password::broker()->createToken($user);
        }

        $payload = [
            'message' => 'If an account matches that email, password recovery instructions have been prepared.',
        ];
        if (app()->environment('testing') && $token !== null) {
            $payload['testing_reset_token'] = $token;
        }

        return response()->json($payload);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = Password::broker()->reset(
            [
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)], 422);
        }

        return response()->json(['message' => 'Password has been reset cleanly.']);
    }

    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;

        $dbSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'ip_address' => $s->ip_address,
                'user_agent' => $s->user_agent,
                'last_activity' => date('c', (int) $s->last_activity),
                'is_current' => $currentSessionId !== null && $s->id === $currentSessionId,
            ]);

        $tokens = $user->tokens()->latest()->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'last_used_at' => $t->last_used_at?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'sessions' => $dbSessions,
            'tokens' => $tokens,
        ]);
    }

    public function revokeSession(Request $request, string $sessionId): JsonResponse
    {
        DB::table('sessions')
            ->where('id', $sessionId)
            ->where('user_id', $request->user()->id)
            ->delete();

        if (is_numeric($sessionId)) {
            $request->user()->tokens()->where('id', (int) $sessionId)->delete();
        }

        return response()->json(['message' => 'Session revoked.']);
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
                'message' => 'Google OAuth credentials are not configured on this server yet.',
            ], 503);
        }

        return Socialite::driver('google')->stateless()->redirect();
    }

    public function googleCallback(Request $request): JsonResponse|RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return response()->json(['message' => 'Google OAuth is not configured.'], 503);
        }

        $googleUser = Socialite::driver('google')->stateless()->user();
        $providerId = (string) $googleUser->getId();
        $email = strtolower((string) $googleUser->getEmail());
        $starterTier = Tier::orderBy('sort_order')->first();

        $user = DB::transaction(function () use ($googleUser, $providerId, $email, $starterTier, $request) {
            $oauth = OauthAccount::where('provider', 'google')
                ->where('provider_user_id', $providerId)
                ->first();

            $user = $oauth?->user ?? $request->user();

            if (! $user && $email !== '') {
                $user = User::where('email', $email)->first();
            }

            if (! $user) {
                $user = User::create([
                    'name' => $googleUser->getName() ?: 'English Explorer',
                    'email' => $email,
                    'google_id' => $providerId,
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
                    'google_id' => $user->google_id ?? $providerId,
                    'avatar_url' => $user->avatar_url ?: $googleUser->getAvatar(),
                ]);
            }

            $this->xpLedger->ensureUserDomainRecords($user);

            OauthAccount::updateOrCreate(
                ['provider' => 'google', 'provider_user_id' => $providerId],
                [
                    'user_id' => $user->id,
                    'provider_email' => $email ?: null,
                    'avatar_url' => $googleUser->getAvatar(),
                    'access_token_encrypted' => filled($googleUser->token ?? null)
                        ? Crypt::encryptString((string) $googleUser->token)
                        : null,
                    'refresh_token_encrypted' => filled($googleUser->refreshToken ?? null)
                        ? Crypt::encryptString((string) $googleUser->refreshToken)
                        : null,
                    'token_expires_at' => isset($googleUser->expiresIn)
                        ? now()->addSeconds((int) $googleUser->expiresIn)
                        : null,
                ]
            );

            return $user;
        });

        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');

        return redirect()->away("{$frontendUrl}/auth/callback?oauth=success&provider=google");
    }

    public function oauthAccounts(Request $request): JsonResponse
    {
        $accounts = $request->user()->oauthAccounts()
            ->get(['id', 'provider', 'provider_email', 'avatar_url', 'created_at']);

        return response()->json(['accounts' => $accounts]);
    }

    public function unlinkOauthAccount(Request $request, string $provider): JsonResponse
    {
        $deleted = $request->user()->oauthAccounts()
            ->where('provider', $provider)
            ->delete();

        if (! $deleted) {
            return response()->json(['message' => 'OAuth account not linked.'], 404);
        }

        return response()->json(['message' => ucfirst($provider).' account unlinked.']);
    }
}
