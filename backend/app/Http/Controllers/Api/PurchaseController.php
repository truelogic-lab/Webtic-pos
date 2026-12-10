<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index()
    {
        return Purchase::with('items.menuItem')->latest()->get();
    }

    public function store(Request $request)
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

        return DB::transaction(function () use ($validated) {
            $total = collect($validated['items'])->sum(
                fn ($item) => $item['quantity'] * $item['unit_cost']
            );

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

            return response()->json(
                $purchase->load('items.menuItem'),
                201
            );
        });
    }
}
