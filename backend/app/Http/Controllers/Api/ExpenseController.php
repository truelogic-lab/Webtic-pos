<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Register;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index()
    {
        return Expense::latest()->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'icon' => 'nullable|string|max:100',
        ]);

        $register = Register::where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest()
            ->first();

        $expense = Expense::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'date' => $validated['date'],
            'icon' => $validated['icon'] ?? 'ri-wallet-line',
            'register_id' => $register?->id,
        ]);

        return response()->json($expense, 201);
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return response()->json([
            'message' => 'Deleted',
        ]);
    }
}
