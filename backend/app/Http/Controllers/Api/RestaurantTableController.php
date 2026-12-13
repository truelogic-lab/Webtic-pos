<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RestaurantTableController extends Controller
{
    public function index()
    {
        $tables = RestaurantTable::orderBy('name')->get();

        foreach ($tables as $table) {
            // Check for any active order (held OR completed but not yet cleared from kitchen)
            $activeOrder = Order::where('table_number', $table->name)
                ->where(function($q) {
                    $q->where('status', 'held')
                      ->orWhere(function($q2) {
                          $q2->where('status', 'completed')->where('kitchen_status', '!=', 'completed');
                      });
                })
                ->latest()
                ->first();

            $table->active_order = $activeOrder;
            $table->status = $activeOrder ? 'occupied' : 'available';
        }

        return response()->json($tables);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:restaurant_tables,name',
            'capacity' => 'required|integer|min:1',
        ]);

        $table = RestaurantTable::create([
            'name' => $validated['name'],
            'capacity' => $validated['capacity'],
            'status' => 'available',
        ]);

        return response()->json($table, 201);
    }

    public function update(Request $request, RestaurantTable $table)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|unique:restaurant_tables,name,' . $table->id,
            'capacity' => 'sometimes|integer|min:1',
        ]);

        $table->update($validated);
        return response()->json($table);
    }

    public function destroy(RestaurantTable $table)
    {
        $table->delete();
        return response()->json(['message' => 'Table deleted']);
    }

    // Clear Table (Forcefully free it)
    public function clear(RestaurantTable $table)
    {
        // Mark all active orders for this table as finished
        Order::where('table_number', $table->name)
            ->whereIn('status', ['held', 'completed'])
            ->update([
                'status' => 'completed',
                'kitchen_status' => 'completed'
            ]);

        $table->update(['status' => 'available']);
        
        return response()->json(['message' => 'Table cleared successfully']);
    }

    public function qr(RestaurantTable $table)
    {
        if (!$table->order_token) {
            $table->update([
                'order_token' => Str::random(64),
            ]);
        }

        return response()->json([
            'table' => $table->name,
            'token' => $table->order_token,
            'url' => url('/order/' . $table->order_token),
        ]);
    }

}
