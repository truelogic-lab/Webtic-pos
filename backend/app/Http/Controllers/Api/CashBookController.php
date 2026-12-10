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

    private function validateEntry(Request $request): array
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

        $validated['calculated_total'] = $calculatedTotal;

        return $validated;
    }

    private function saveItems(CashBookEntry $entry, array $items): void
    {
        foreach ($items as $item) {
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
    }

    public function store(Request $request)
    {
        $validated = $this->validateEntry($request);
        $receiptPath = null;

        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')
                ->store('cashbook-receipts', 'public');
        }

        try {
            $entry = DB::transaction(function () use (
                $validated,
                $request,
                $receiptPath
            ) {
                $entry = CashBookEntry::create([
                    'user_id' => $request->user()->id,
                    'type' => $validated['type'],
                    'amount' => $validated['calculated_total'],
                    'note' => $validated['note'] ?? null,
                    'receipt_path' => $receiptPath,
                    'entry_date' => $validated['entry_date'],
                ]);

                $this->saveItems($entry, $validated['items']);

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

    public function update(Request $request, CashBookEntry $entry)
    {
        $validated = $this->validateEntry($request);
        $oldReceiptPath = $entry->receipt_path;
        $newReceiptPath = null;

        if ($request->hasFile('receipt')) {
            $newReceiptPath = $request->file('receipt')
                ->store('cashbook-receipts', 'public');
        }

        try {
            $updatedEntry = DB::transaction(function () use (
                $entry,
                $validated,
                $newReceiptPath
            ) {
                $entry->update([
                    'type' => $validated['type'],
                    'amount' => $validated['calculated_total'],
                    'note' => $validated['note'] ?? null,
                    'entry_date' => $validated['entry_date'],
                    'receipt_path' => $newReceiptPath ?: $entry->receipt_path,
                ]);

                $entry->items()->delete();
                $this->saveItems($entry, $validated['items']);

                return $entry->fresh()->load(['items', 'user:id,name']);
            });

            if ($newReceiptPath && $oldReceiptPath) {
                Storage::disk('public')->delete($oldReceiptPath);
            }

            return response()->json([
                'message' => 'Cashbook entry updated successfully.',
                'entry' => $updatedEntry,
            ]);
        } catch (\Throwable $e) {
            if ($newReceiptPath) {
                Storage::disk('public')->delete($newReceiptPath);
            }

            throw $e;
        }
    }

    public function downloadReceipt(CashBookEntry $entry)
    {
        if (!$entry->receipt_path ||
            !Storage::disk('public')->exists($entry->receipt_path)) {
            return response()->json([
                'message' => 'Receipt file not found.',
            ], 404);
        }

        return Storage::disk('public')->download(
            $entry->receipt_path,
            basename($entry->receipt_path)
        );
    }
}
