<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Unit;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            // Weight
            ['name' => 'Kilogram', 'abbreviation' => 'kg', 'category' => 'Weight'],
            ['name' => 'Gram', 'abbreviation' => 'g', 'category' => 'Weight'],
            ['name' => 'Milligram', 'abbreviation' => 'mg', 'category' => 'Weight'],
            ['name' => 'Pound', 'abbreviation' => 'lb', 'category' => 'Weight'],
            ['name' => 'Ounce', 'abbreviation' => 'oz', 'category' => 'Weight'],
            ['name' => 'Tonne', 'abbreviation' => 't', 'category' => 'Weight'],
            // Volume
            ['name' => 'Litre', 'abbreviation' => 'L', 'category' => 'Volume'],
            ['name' => 'Millilitre', 'abbreviation' => 'ml', 'category' => 'Volume'],
            ['name' => 'Centilitre', 'abbreviation' => 'cl', 'category' => 'Volume'],
            ['name' => 'Gallon', 'abbreviation' => 'gal', 'category' => 'Volume'],
            ['name' => 'Fluid Ounce', 'abbreviation' => 'fl oz', 'category' => 'Volume'],
            ['name' => 'Cup', 'abbreviation' => 'cup', 'category' => 'Volume'],
            ['name' => 'Tablespoon', 'abbreviation' => 'tbsp', 'category' => 'Volume'],
            ['name' => 'Teaspoon', 'abbreviation' => 'tsp', 'category' => 'Volume'],
            // Count
            ['name' => 'Piece', 'abbreviation' => 'pc', 'category' => 'Count'],
            ['name' => 'Each', 'abbreviation' => 'ea', 'category' => 'Count'],
            ['name' => 'Unit', 'abbreviation' => 'unit', 'category' => 'Count'],
            ['name' => 'Pair', 'abbreviation' => 'pair', 'category' => 'Count'],
            ['name' => 'Dozen', 'abbreviation' => 'dz', 'category' => 'Count'],
            ['name' => 'Set', 'abbreviation' => 'set', 'category' => 'Count'],
            ['name' => 'Portion', 'abbreviation' => 'portion', 'category' => 'Count'],
            ['name' => 'Serving', 'abbreviation' => 'serving', 'category' => 'Count'],
            // Packaging
            ['name' => 'Packet', 'abbreviation' => 'pkt', 'category' => 'Packaging'],
            ['name' => 'Pack', 'abbreviation' => 'pack', 'category' => 'Packaging'],
            ['name' => 'Carton', 'abbreviation' => 'ctn', 'category' => 'Packaging'],
            ['name' => 'Box', 'abbreviation' => 'box', 'category' => 'Packaging'],
            ['name' => 'Crate', 'abbreviation' => 'crate', 'category' => 'Packaging'],
            ['name' => 'Bag', 'abbreviation' => 'bag', 'category' => 'Packaging'],
            ['name' => 'Sack', 'abbreviation' => 'sack', 'category' => 'Packaging'],
            ['name' => 'Bottle', 'abbreviation' => 'btl', 'category' => 'Packaging'],
            ['name' => 'Can', 'abbreviation' => 'can', 'category' => 'Packaging'],
            ['name' => 'Jar', 'abbreviation' => 'jar', 'category' => 'Packaging'],
            // Restaurant Specific
            ['name' => 'Plate', 'abbreviation' => 'plate', 'category' => 'Restaurant'],
            ['name' => 'Glass', 'abbreviation' => 'glass', 'category' => 'Restaurant'],
            ['name' => 'Bowl', 'abbreviation' => 'bowl', 'category' => 'Restaurant'],
            ['name' => 'Mug', 'abbreviation' => 'mug', 'category' => 'Restaurant'],
            ['name' => 'Slice', 'abbreviation' => 'slice', 'category' => 'Restaurant'],
            ['name' => 'Loaf', 'abbreviation' => 'loaf', 'category' => 'Restaurant'],
            ['name' => 'Skewer', 'abbreviation' => 'skewer', 'category' => 'Restaurant'],
            ['name' => 'Bunch', 'abbreviation' => 'bunch', 'category' => 'Restaurant'],
            ['name' => 'Pinch', 'abbreviation' => 'pinch', 'category' => 'Restaurant'],
            ['name' => 'Scoop', 'abbreviation' => 'scoop', 'category' => 'Restaurant'],
        ];
        foreach ($units as $u) { Unit::firstOrCreate(['abbreviation' => $u['abbreviation']], $u); }
    }
}
