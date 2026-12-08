<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index() { return User::latest()->get(); }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'nullable|email|unique:users,email',
            'role' => 'required|in:admin,cashier',
            'passcode' => 'nullable|string|min:4|max:6|unique:users,passcode',
            'password' => 'nullable|string|min:6',
        ]);

        if ($validated['role'] === 'admin' && empty($validated['password'])) {
            return response()->json(['message' => 'Admins must have a password'], 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password'] ?? 'password123'),
            'passcode' => $validated['passcode'] ?? null,
        ]);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'role' => 'sometimes|in:admin,cashier',
            'passcode' => 'nullable|string|min:4|max:6|unique:users,passcode,' . $user->id,
            'password' => 'nullable|string|min:6',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);
        return response()->json($user);
    }

    public function destroy(User $user)
    {
        // Prevent admin from deleting themselves
        if (auth()->id() === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account'], 403);
        }
        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }
}
