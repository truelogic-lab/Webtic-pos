<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'nullable|email',
            'password' => 'nullable|string',
            'passcode' => 'nullable|string',
        ]);

        $user = null;

        // 1. Try Passcode Login (Cashier)
        if ($request->has('passcode') && !empty($request->passcode)) {
            $user = User::where('passcode', $request->passcode)->first();
            if (!$user) {
                return response()->json(['message' => 'Invalid passcode'], 401);
            }
        } 
        // 2. Try Email Login (Admin)
        elseif ($request->has('email') && $request->has('password')) {
            $user = User::where('email', $request->email)->first();
            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json(['message' => 'Invalid credentials'], 401);
            }
        } else {
            return response()->json(['message' => 'Provide credentials or passcode'], 400);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}
