<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function show()
    {
        $settings = Setting::firstOrCreate([], []);
        return response()->json($settings);
    }


    public function destroyLogo()
    {
        $settings = Setting::firstOrCreate([], []);
        $logoPath = $settings->logo_path;

        if ($logoPath) {
            $storage = Storage::disk('public');

            if ($storage->exists($logoPath) && !$storage->delete($logoPath)) {
                return response()->json([
                    'message' => 'Could not permanently delete the logo file.',
                ], 500);
            }

            $settings->update(['logo_path' => null]);
        }

        return response()->json([
            'message' => 'Logo permanently deleted.',
            'logo_path' => null,
        ]);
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
            'tax_inclusive' => 'sometimes|boolean',
            'default_discount' => 'sometimes|numeric',
            'logo' => 'nullable|image|max:2048',
            'receipt_header' => 'nullable|string|max:500',
            'receipt_show_logo' => 'sometimes|boolean',
            'receipt_show_business_info' => 'sometimes|boolean',
            'receipt_show_qr' => 'sometimes|boolean',
            'receipt_qr_content' => 'nullable|string|max:1000',
        ]);

        unset($validated['logo']);

        $oldLogoPath = $settings->logo_path;
        $newLogoUploaded = false;

        if ($request->hasFile('logo')) {
            $newLogoPath = $request->file('logo')->store('logos', 'public');

            if (!$newLogoPath) {
                throw new \RuntimeException('Failed to upload the new logo.');
            }

            $validated['logo_path'] = $newLogoPath;
            $newLogoUploaded = true;
        }

        foreach ([
            'mpesa_enabled', 'cash_enabled', 'show_tax', 'show_discount',
            'tax_inclusive', 'receipt_show_logo', 'receipt_show_business_info',
            'receipt_show_qr'
        ] as $bool) {
            if ($request->has($bool)) {
                $validated[$bool] = filter_var($request->$bool, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $settings->update($validated);

        if ($newLogoUploaded && $oldLogoPath && $oldLogoPath !== $settings->logo_path) {
            try {
                Storage::disk('public')->delete($oldLogoPath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $settings->refresh();

        return response()->json($settings);
    }

    public function publicOrderQr()
    {
        $settings = Setting::firstOrCreate([], []);

        if (!$settings->public_order_token) {
            $settings->update([
                'public_order_token' => Str::random(64),
            ]);
        }

        return response()->json([
            'token' => $settings->public_order_token,
            'url' => url('/order/' . $settings->public_order_token),
        ]);
    }

}
