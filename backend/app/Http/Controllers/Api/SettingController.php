<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function show()
    {
        $settings = Setting::firstOrCreate([], []);
        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $settings = Setting::firstOrCreate([], []);
        
        $validated = $request->validate([
            'company_name' => 'sometimes|string',
            'phone' => 'sometimes|string',
            'address' => 'sometimes|string',
            'receipt_footer' => 'sometimes|string',
            'tax_rate' => 'sometimes|numeric',
            'mpesa_enabled' => 'sometimes|boolean',
            'cash_enabled' => 'sometimes|boolean',
            'show_tax' => 'sometimes|boolean',
            'show_discount' => 'sometimes|boolean',
            'default_discount' => 'sometimes|numeric',
            'logo' => 'nullable|image|max:2048',
        ]);

        unset($validated['logo']);

        if ($request->hasFile('logo')) {
            if ($settings->logo_path) Storage::disk('public')->delete($settings->logo_path);
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        foreach (['mpesa_enabled', 'cash_enabled', 'show_tax', 'show_discount'] as $bool) {
            if ($request->has($bool)) {
                $validated[$bool] = filter_var($request->$bool, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $settings->update($validated);
        return response()->json($settings);
    }
}
