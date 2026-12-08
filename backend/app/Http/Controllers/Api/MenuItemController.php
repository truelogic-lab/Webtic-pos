<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuItemController extends Controller
{
    public function index()
    {
        return MenuItem::with('category')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string',
            'price' => 'required|numeric',
            'buying_price' => 'nullable|numeric',
            'quantity' => 'nullable|integer',
            'unit' => 'nullable|string',
            'barcode' => 'nullable|string|unique:menu_items,barcode',
            'details' => 'nullable|string',
            'icon' => 'nullable|string',
            'is_available' => 'sometimes|boolean',
            'image' => 'nullable|image|max:2048',
        ]);

        unset($validated['image']);

        if ($request->has('is_available')) {
            $validated['is_available'] = filter_var($request->is_available, FILTER_VALIDATE_BOOLEAN);
        }

        // AUTO-GENERATE BARCODE IF NOT PROVIDED
        if (empty($validated['barcode'])) {
            // Format: PRD-XXXXXX (Random 6 digits)
            $validated['barcode'] = 'PRD-' . strtoupper(str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT));
            // Ensure it's unique
            while (MenuItem::where('barcode', $validated['barcode'])->exists()) {
                $validated['barcode'] = 'PRD-' . strtoupper(str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT));
            }
        }

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }

        $item = MenuItem::create($validated);
        return response()->json($item, 201);
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'name' => 'sometimes|string',
            'price' => 'sometimes|numeric',
            'buying_price' => 'nullable|numeric',
            'quantity' => 'nullable|integer',
            'unit' => 'nullable|string',
            'barcode' => 'nullable|string|unique:menu_items,barcode,' . $menuItem->id,
            'details' => 'nullable|string',
            'icon' => 'nullable|string',
            'is_available' => 'sometimes|boolean',
            'image' => 'nullable|image|max:2048',
        ]);

        unset($validated['image']);

        if ($request->has('is_available')) {
            $validated['is_available'] = filter_var($request->is_available, FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->hasFile('image')) {
            if ($menuItem->image_path) {
                Storage::disk('public')->delete($menuItem->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }

        $menuItem->update($validated);
        return response()->json($menuItem);
    }

    public function destroy(MenuItem $menuItem)
    {
        if ($menuItem->image_path) {
            Storage::disk('public')->delete($menuItem->image_path);
        }
        $menuItem->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
