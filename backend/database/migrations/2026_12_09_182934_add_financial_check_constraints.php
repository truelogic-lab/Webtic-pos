<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Order items cannot have negative or zero quantity/price
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT check_quantity_positive CHECK (quantity > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT check_price_positive CHECK (price >= 0)');

        // Orders cannot have negative totals
        DB::statement('ALTER TABLE orders ADD CONSTRAINT check_subtotal_positive CHECK (subtotal >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT check_tax_positive CHECK (tax >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT check_total_positive CHECK (total >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT check_discount_positive CHECK (discount >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT check_cash_received CHECK (cash_received >= 0)');

        // Stock cannot go negative
        DB::statement('ALTER TABLE menu_items ADD CONSTRAINT check_stock_positive CHECK (quantity >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE order_items DROP CONSTRAINT IF EXISTS check_quantity_positive');
        DB::statement('ALTER TABLE order_items DROP CONSTRAINT IF EXISTS check_price_positive');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS check_subtotal_positive');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS check_tax_positive');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS check_total_positive');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS check_discount_positive');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS check_cash_received');
        DB::statement('ALTER TABLE menu_items DROP CONSTRAINT IF EXISTS check_stock_positive');
    }
};
