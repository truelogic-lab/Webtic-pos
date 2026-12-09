<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Register;
use App\Models\Order;
use App\Models\Expense;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function current()
    {
        $register = Register::where('user_id', auth()->id())
            ->where('status', 'open')->latest()->first();
        if (!$register) return response()->json(null);
        return response()->json($this->buildRegisterPayload($register));
    }

    public function open(Request $request)
    {
        $validated = $request->validate(['opening_float' => 'required|numeric|min:1']);

        $existing = Register::where('user_id', auth()->id())->where('status', 'open')->first();
        if ($existing) return response()->json(['message' => 'You already have an open register.'], 422);

        $register = Register::create([
            'user_id' => auth()->id(),
            'opening_float' => $validated['opening_float'],
            'opened_at' => now(),
            'status' => 'open',
        ]);

        AuditLog::record('register.opened', "Shift opened with float KSh {$validated['opening_float']}", $register);

        return response()->json($register, 201);
    }

    public function close(Request $request, $id)
    {
        $register = Register::find($id);
        if (!$register) return response()->json(['message' => 'Register not found.'], 404);
        if ($register->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'You cannot close someone else\'s shift.'], 403);
        }
        if ($register->status !== 'open') return response()->json(['message' => 'Already closed.'], 422);

        $validated = $request->validate(['closing_cash' => 'required|numeric|min:0']);

        $cashReceived = (float)(Order::where('register_id', $register->id)->sum('cash_received') ?? 0);
        $changeGiven = (float)(Order::where('register_id', $register->id)->sum('change_amount') ?? 0);
        $cashExpenses = (float)(Expense::where('created_at', '>=', $register->opened_at)->sum('amount') ?? 0);

        $expected = (float)$register->opening_float + $cashReceived - $changeGiven - $cashExpenses;
        $difference = $validated['closing_cash'] - $expected;

        $register->update([
            'closing_cash' => $validated['closing_cash'],
            'expected_cash' => round($expected, 2),
            'difference' => round($difference, 2),
            'closed_at' => now(),
            'status' => 'closed',
        ]);

        AuditLog::record(
            'register.closed',
            "Shift closed. Expected: {$expected}, Actual: {$validated['closing_cash']}, Difference: {$difference}",
            $register,
            [],
            ['difference' => $difference]
        );

        return response()->json($register);
    }

    public function history()
    {
        $query = Register::with('user')->where('status', 'closed');
        if (auth()->user()->role !== 'admin') {
            $query->where('user_id', auth()->id());
        }
        return $query->latest('closed_at')->take(50)->get();
    }

    private function buildRegisterPayload(Register $register): array
    {
        $cashReceived = (float)(Order::where('register_id', $register->id)->sum('cash_received') ?? 0);
        $changeGiven = (float)(Order::where('register_id', $register->id)->sum('change_amount') ?? 0);
        $cashExpenses = (float)(Expense::where('created_at', '>=', $register->opened_at)->sum('amount') ?? 0);
        $netCashSales = $cashReceived - $changeGiven;
        $expected = (float)$register->opening_float + $netCashSales - $cashExpenses;

        return [
            'id' => $register->id,
            'opening_float' => (float)$register->opening_float,
            'opened_at' => $register->opened_at,
            'status' => $register->status,
            'expected_cash' => round($expected, 2),
            'cash_sales' => round($netCashSales, 2),
            'cash_expenses' => round($cashExpenses, 2),
            'total_orders' => (int)(Order::where('register_id', $register->id)->count() ?? 0),
        ];
    }
}
