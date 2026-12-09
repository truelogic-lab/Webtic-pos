<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'nullable|email',
            'password' => 'nullable|string',
            'passcode' => 'nullable|string',
        ]);

        $key = $request->input('passcode')
            ? 'passcode:' . $request->input('passcode') . '|' . $request->ip()
            : 'email:' . $request->input('email') . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            AuditLog::record('auth.rate_limited', 'Rate limit hit on login');
            throw ValidationException::withMessages([
                'credentials' => "Too many attempts. Try again in {$seconds} seconds.",
            ]);
        }

        $user = null;

        if ($request->filled('passcode')) {
            $candidates = User::whereNotNull('passcode')->get();
            foreach ($candidates as $candidate) {
                if (Hash::check($request->passcode, $candidate->passcode)) {
                    $user = $candidate;
                    break;
                }
            }
            if (!$user) {
                RateLimiter::hit($key, 60);
                AuditLog::record('auth.passcode_failed', 'Failed passcode login attempt');
                return response()->json(['message' => 'Invalid passcode.'], 401);
            }
        } elseif ($request->filled('email') && $request->filled('password')) {
            $user = User::where('email', $request->email)->first();
            if (!$user || !Hash::check($request->password, $user->password)) {
                RateLimiter::hit($key, 60);
                AuditLog::record('auth.email_failed', 'Failed email login attempt: ' . $request->email);
                return response()->json(['message' => 'Invalid credentials.'], 401);
            }
        } else {
            return response()->json(['message' => 'Provide credentials or passcode.'], 400);
        }

        RateLimiter::clear($key);
        $user->tokens()->delete();
        $token = $user->createToken('auth_token', ['*'], now()->addHours(12))->plainTextToken;

        AuditLog::record('auth.login', "User {$user->name} ({$user->role}) logged in", $user);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => now()->addHours(12)->toIso8601String(),
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        AuditLog::record('auth.logout', "User logged out");
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
