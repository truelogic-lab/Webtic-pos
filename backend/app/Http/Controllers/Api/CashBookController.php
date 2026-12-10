<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashBookEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CashBookController extends Controller
{
    public function index()
    {
        $entries = CashBookEntry::with(['items', 'user:id,name'])
            ->latest('entry_date')
            ->latest('id')
            ->get();

        $totalIn = (float) CashBookEntry::where('type', 'in')->sum('amount');
        $totalOut = (float) CashBookEntry::where('type', 'out')->sum('amount');

        return response()->json([
            'entries' => $entries,
            'totals' => [
                'cash_in' => round($totalIn, 2),
                'cash_out' => round($totalOut, 2),
                'balance' => round($totalIn - $totalOut, 2),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01|max:9999999999',
            'note' => 'nullable|string|max:2000',
            'entry_date' => 'required|date',
            'receipt' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'items' => 'required|array|min:1|max:100',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|gt:0|max:999999',
            'items.*.unit' => 'required|string|max:50',
            'items.*.rate' => 'required|numeric|min:0|max:999999999',
        ]);

        $calculatedTotal = 0;

        foreach ($validated['items'] as $item) {
            $calculatedTotal += round(
                (float) $item['quantity'] * (float) $item['rate'],
                2
            );
        }

        $calculatedTotal = round($calculatedTotal, 2);

        if (abs($calculatedTotal - (float) $validated['amount']) > 0.01) {
            throw ValidationException::withMessages([
                'amount' => ['Amount must match the total of the item rows.'],
            ]);
        }

        $receiptPath = null;

        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')
                ->store('cashbook-receipts', 'public');
        }

        try {
            $entry = DB::transaction(function () use (
                $validated,
                $request,
                $calculatedTotal,
                $receiptPath
            ) {
                $entry = CashBookEntry::create([
                    'user_id' => $request->user()->id,
                    'type' => $validated['type'],
                    'amount' => $calculatedTotal,
                    'note' => $validated['note'] ?? null,
                    'receipt_path' => $receiptPath,
                    'entry_date' => $validated['entry_date'],
                ]);

                foreach ($validated['items'] as $item) {
                    $quantity = (float) $item['quantity'];
                    $rate = (float) $item['rate'];

                    $entry->items()->create([
                        'item_name' => $item['item_name'],
                        'quantity' => $quantity,
                        'unit' => $item['unit'],
                        'rate' => $rate,
                        'line_total' => round($quantity * $rate, 2),
                    ]);
                }

                return $entry->load(['items', 'user:id,name']);
            });

            return response()->json([
                'message' => 'Cashbook entry saved successfully.',
                'entry' => $entry,
            ], 201);
        } catch (\Throwable $e) {
            if ($receiptPath) {
                Storage::disk('public')->delete($receiptPath);
            }

            throw $e;
        }
    }
}
