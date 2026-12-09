<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index() { return User::latest()->get(); }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'role' => 'required|in:admin,cashier',
            'passcode' => ['nullable', 'string', 'min:4', 'max:6', Rule::unique('users', 'passcode')],
            'password' => 'nullable|string|min:8',
        ]);

        if ($validated['role'] === 'admin' && empty($validated['password'])) {
            return response()->json(['message' => 'Admins must have a password.'], 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password'] ?? bin2hex(random_bytes(16))),
            'passcode' => $validated['passcode'] ?? null,
        ]);

        AuditLog::record('user.created', "Created {$user->role} account: {$user->name}", $user);

        return response()->json($user->makeHidden(['password', 'passcode']), 201);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'sometimes|in:admin,cashier',
            'passcode' => ['nullable', 'string', 'min:4', 'max:6', Rule::unique('users', 'passcode')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
        ]);

        if (auth()->id() === $user->id && isset($validated['role']) && $validated['role'] !== 'admin') {
            return response()->json(['message' => 'You cannot change your own role.'], 403);
        }

        $old = $user->only(['name', 'email', 'role']);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        AuditLog::record('user.updated', "Updated account: {$user->name}", $user, $old, $user->only(['name', 'email', 'role']));

        return response()->json($user->makeHidden(['password', 'passcode']));
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }
        AuditLog::record('user.deleted', "Deleted account: {$user->name} ({$user->role})", $user);
        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }
}
