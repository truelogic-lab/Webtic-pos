<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\Register;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index() { return Order::with('items.menuItem', 'user')->latest()->get(); }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric',
            'cash_received' => 'required|numeric|min:0',
        ]);

        // Ensure cashier has an open register
        $deviceId = $request->input("device_id", "device-01");
        $register = Register::where("device_id", $deviceId)->where("status", "open")->first();
        if (!$register) {
            return response()->json(['message' => 'You must open a register before selling.'], 422);
        }

        $settings = Setting::first();
        $taxRate = $settings ? $settings->tax_rate : 16;

        return DB::transaction(function () use ($validated, $taxRate, $register) {
            $subtotal = collect($validated['items'])->sum(fn($i) => $i['price'] * $i['quantity']);
            $tax = round($subtotal * ($taxRate / 100));
            $total = $subtotal + $tax;
            
            if ($validated['cash_received'] < $total) {
                return response()->json(['message' => 'Insufficient cash. Total is KSh ' . $total], 422);
            }

            foreach ($validated['items'] as $item) {
                $product = MenuItem::find($item['menu_item_id']);
                if ($product->quantity < $item['quantity']) {
                    return response()->json(['message' => "Out of stock: {$product->name}."], 422);
                }
            }

            $order = Order::create([
                'reference' => 'ORD-' . strtoupper(uniqid()),
                'user_id' => auth()->id(),
                'register_id' => $register->id, // Link order to register
                'table_number' => $validated['table_number'] ?? 'Takeaway',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'cash_received' => $validated['cash_received'],
                'change_amount' => $validated['cash_received'] - $total,
                'status' => 'completed',
            ]);

            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
                MenuItem::find($item['menu_item_id'])->decrement('quantity', $item['quantity']);
            }

            return response()->json($order->load('items.menuItem'), 201);
        });
    }
}
