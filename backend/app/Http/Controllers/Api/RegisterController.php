<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Register;
use App\Models\Order;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    /**
     * Get the current open shift for a device.
     * If no device_id is passed, fall back to a default device.
     */
    public function current(Request $request)
    {
        $deviceId = $request->query('device_id', 'device-01');
        
        $register = Register::where('device_id', $deviceId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
        
        if (!$register) {
            return response()->json(null, 200, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
            ]);
        }

        return response()->json($this->buildRegisterPayload($register));
    }

    public function open(Request $request)
    {
        $validated = $request->validate([
            'opening_float' => 'required|numeric|min:1',
            'device_id' => 'nullable|string',
        ]);

        $deviceId = $validated['device_id'] ?? 'device-01';

        try {
            return DB::transaction(function () use ($validated, $deviceId) {
                // Only check if THIS DEVICE has an open shift
                $existing = Register::where('device_id', $deviceId)
                    ->where('status', 'open')
                    ->lockForUpdate()
                    ->first();
                
                if ($existing) {
                    return response()->json([
                        'message' => "This device already has an open shift. Close it first.",
                    ], 422);
                }

                $register = Register::create([
                    'user_id' => auth()->id(),
                    'device_id' => $deviceId,
                    'opening_float' => $validated['opening_float'],
                    'opened_at' => now(),
                    'status' => 'open',
                ]);

                return response()->json($register, 201);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'unique_open_shift_per_device')) {
                return response()->json(['message' => 'This device already has an open shift.'], 422);
            }
            throw $e;
        }
    }

    public function close(Request $request, $id)
    {
        $register = Register::find($id);
        if (!$register) return response()->json(['message' => 'Register not found.'], 404);
        
        if ($register->status !== 'open') {
            return response()->json(['message' => 'This shift is already closed.'], 422);
        }

        if (false) { // Allow anyone on the device to close
            return response()->json(['message' => 'Only the cashier who opened this shift or a Manager can close it.'], 403);
        }

        $validated = $request->validate(['closing_cash' => 'required|numeric|min:0']);

        return DB::transaction(function () use ($register, $validated) {
            $cashReceived = (float)(Order::where('register_id', $register->id)->sum('cash_received') ?? 0);
            $changeGiven = (float)(Order::where('register_id', $register->id)->sum('change_amount') ?? 0);
            $cashExpenses = (float)(Expense::where('created_at', '>=', $register->opened_at)->sum('amount') ?? 0);

            $expected = (float)$register->opening_float + $cashReceived - $changeGiven - $cashExpenses;

            $register->update([
                'closing_cash' => $validated['closing_cash'],
                'expected_cash' => round($expected, 2),
                'difference' => round($validated['closing_cash'] - $expected, 2),
                'closed_at' => now(),
                'status' => 'closed',
            ]);

            return response()->json($register);
        });
    }

    public function history(Request $request)
    {
        $deviceId = $request->query('device_id');
        
        $query = Register::with('user')->where('status', 'closed');
        
        if ($deviceId) {
            $query->where('device_id', $deviceId);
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
            'user_id' => $register->user_id,
            'device_id' => $register->device_id,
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
