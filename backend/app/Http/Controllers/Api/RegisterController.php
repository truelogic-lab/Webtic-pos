<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Register;
use App\Models\Order;
use App\Models\Expense;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class RegisterController extends Controller
{
    public function current(Request $request)
    {
        $deviceId = $request->header('X-Device-ID', 'device-01');

        $register = Register::where('device_id', $deviceId)
            ->where('status', 'open')
            ->latest()
            ->first();

        if (!$register) return response()->json(null);

        return response()->json($this->buildRegisterPayload($register));
    }
    public function open(Request $request)
    {
        $validated = $request->validate([
            'opening_float' => 'required|numeric|min:1',
        ]);

        $deviceId = $request->header('X-Device-ID', 'device-01');

        $existing = Register::where('device_id', $deviceId)
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'You already have an open register.',
            ], 422);
        }

        try {
            $register = Register::create([
            'user_id' => auth()->id(),
            'device_id' => $deviceId,
            'opening_float' => $validated['opening_float'],
            'opened_at' => now(),
            'status' => 'open',
        ]);
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $databaseMessage = $e->errorInfo[2] ?? '';

            if ($sqlState === '23505' && str_contains($databaseMessage, 'unique_open_shift_per_device')) {
                return response()->json([
                    'message' => 'This device already has an open cash register. Please use the existing register.',
                    'error_code' => 'REGISTER_ALREADY_OPEN_ON_DEVICE',
                ], 409);
            }

            throw $e;
        }

        AuditLog::record(
            'register.opened',
            "Shift opened with float KSh {$validated['opening_float']}",
            $register
        );

        return response()->json($register, 201);
    }

    public function close(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $register = Register::whereKey($id)
                ->lockForUpdate()
                ->first();

            if (!$register) {
                return response()->json([
                    'message' => 'Register not found.',
                ], 404);
            }

            if (
                $register->user_id !== auth()->id()
                && auth()->user()->role !== 'admin'
            ) {
                return response()->json([
                    'message' => 'You cannot close someone else\'s shift.',
                ], 403);
            }

            if ($register->status !== 'open') {
                return response()->json([
                    'message' => 'Already closed.',
                ], 422);
            }

            $validated = $request->validate([
                'closing_cash' => 'required|numeric|min:0',
            ]);

            $closedAt = now();

            $cashReceived = (float) Order::where('register_id', $register->id)
                ->where('status', 'completed')
                ->where('payment_method', 'cash')
                ->sum('cash_received');

            $changeGiven = (float) Order::where('register_id', $register->id)
                ->where('status', 'completed')
                ->where('payment_method', 'cash')
                ->sum('change_amount');

            $cashExpenses = (float) Expense::where('register_id', $register->id)
                ->sum('amount');

            $expected = (float) $register->opening_float
                + $cashReceived
                - $changeGiven
                - $cashExpenses;

            $difference = (float) $validated['closing_cash'] - $expected;

            $register->update([
                'closing_cash' => $validated['closing_cash'],
                'expected_cash' => round($expected, 2),
                'difference' => round($difference, 2),
                'closed_at' => $closedAt,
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
        });
    }

    public function history()
    {
        $query = Register::with('user')
            ->where('status', 'closed');

        if (auth()->user()->role !== 'admin') {
            $query->where('user_id', auth()->id());
        }

        return $query->latest('closed_at')
            ->take(50)
            ->get();
    }

    private function buildRegisterPayload(Register $register): array
    {
        $cashReceived = (float) Order::where('register_id', $register->id)
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->sum('cash_received');

        $changeGiven = (float) Order::where('register_id', $register->id)
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->sum('change_amount');

        $cashExpenses = (float) Expense::where('register_id', $register->id)
            ->sum('amount');

        $netCashSales = $cashReceived - $changeGiven;

        $expected = (float) $register->opening_float
            + $netCashSales
            - $cashExpenses;

        return [
            'id' => $register->id,
            'opening_float' => (float) $register->opening_float,
            'opened_at' => $register->opened_at,
            'status' => $register->status,
            'expected_cash' => round($expected, 2),
            'cash_sales' => round($netCashSales, 2),
            'cash_expenses' => round($cashExpenses, 2),
            'total_orders' => (int) Order::where('register_id', $register->id)
                ->where('status', 'completed')
                ->whereNotNull('paid_at')
                ->count(),
        ];
    }
}
