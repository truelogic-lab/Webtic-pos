<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $constraints = [
            ['order_items', 'check_quantity_positive', 'quantity > 0'],
            ['order_items', 'check_price_positive', 'price >= 0'],
            ['orders', 'check_subtotal_positive', 'subtotal >= 0'],
            ['orders', 'check_tax_positive', 'tax >= 0'],
            ['orders', 'check_total_positive', 'total >= 0'],
            ['orders', 'check_discount_positive', 'discount >= 0'],
            ['orders', 'check_cash_received', 'cash_received >= 0'],
            ['menu_items', 'check_stock_positive', 'quantity >= 0'],
        ];

        foreach ($constraints as [$table, $name, $condition]) {
            try {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$condition})");
            } catch (\Exception $e) {
                // Constraint already exists, skip
            }
        }
    }

    public function down(): void
    {
        $constraints = [
            ['order_items', 'check_quantity_positive'],
            ['order_items', 'check_price_positive'],
            ['orders', 'check_subtotal_positive'],
            ['orders', 'check_tax_positive'],
            ['orders', 'check_total_positive'],
            ['orders', 'check_discount_positive'],
            ['orders', 'check_cash_received'],
            ['menu_items', 'check_stock_positive'],
        ];

        foreach ($constraints as [$table, $name]) {
            try {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            } catch (\Exception $e) {
                // Ignore
            }
        }
    }
};
