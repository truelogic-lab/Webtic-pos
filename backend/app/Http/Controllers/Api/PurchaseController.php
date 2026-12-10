<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\MenuItem;
use App\Services\Accounting\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        return Purchase::with('items.menuItem')->latest()->get();
    }

    public function store(Request $request, JournalService $journalService)
    {
        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'supplier_name' => 'nullable|string|max:255',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($validated, $journalService) {
            $inventoryAccount = DB::table('chart_of_accounts')
                ->where('code', '1150')
                ->where('is_active', true)
                ->first();

            $payablesAccount = DB::table('chart_of_accounts')
                ->where('code', '2110')
                ->where('is_active', true)
                ->first();

            if (!$inventoryAccount || !$payablesAccount) {
                throw ValidationException::withMessages([
                    'accounting' => 'Inventory (1150) or Accounts Payable (2110) account is missing or inactive.',
                ]);
            }

            $total = round(collect($validated['items'])->sum(
                fn ($item) => $item['quantity'] * $item['unit_cost']
            ), 2);

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Purchase total must be greater than zero.',
                ]);
            }

            $purchase = Purchase::create([
                'reference' => 'PUR-' . strtoupper(uniqid()),
                'supplier_id' => $validated['supplier_id'] ?? null,
                'supplier_name' => $validated['supplier_name'] ?? null,
                'total_amount' => $total,
                'purchase_date' => $validated['purchase_date'],
            ]);

            foreach ($validated['items'] as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                ]);

                $product = MenuItem::whereKey($item['menu_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $product->increment('quantity', $item['quantity']);

                $product->update([
                    'buying_price' => $item['unit_cost'],
                ]);
            }

            if (!empty($validated['supplier_id'])) {
                DB::table('suppliers')
                    ->where('id', $validated['supplier_id'])
                    ->increment('balance', $total);
            }

            $journalService->post([
                'entry_date' => $validated['purchase_date'],
                'description' => 'Supplier purchase ' . $purchase->reference,
                'source_type' => 'purchase',
                'source_id' => $purchase->id,
                'lines' => [
                    [
                        'account_id' => $inventoryAccount->id,
                        'debit' => $total,
                        'credit' => 0,
                        'description' => 'Inventory purchased',
                    ],
                    [
                        'account_id' => $payablesAccount->id,
                        'debit' => 0,
                        'credit' => $total,
                        'description' => 'Supplier payable',
                    ],
                ],
            ], auth()->id());

            return response()->json(
                $purchase->load('items.menuItem'),
                201
            );
        });
    }
}
