<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index() { return Unit::orderBy('category')->get(); }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'abbreviation' => 'required|string|unique:units,abbreviation',
            'category' => 'required|string',
        ]);

        $unit = Unit::create([...$validated, 'is_custom' => true]);
        return response()->json($unit, 201);
    }
}
