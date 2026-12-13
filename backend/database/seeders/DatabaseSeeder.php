<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users
        // Create a development admin only when credentials are supplied.
        $adminEmail = env('SEED_ADMIN_EMAIL');
        $adminPassword = env('SEED_ADMIN_PASSWORD');

        $admin = null;

        if ($adminEmail && $adminPassword) {
            $admin = User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'Development Admin',
                    'password' => bcrypt($adminPassword),
                    'role' => 'admin',
                ]
            );
        }

        // Never seed fixed or publicly known staff passwords.

        // 2. Categories
        $categories = [
            'Main Course', 'Fast Food', 'Drinks', 'Desserts'
        ];
        foreach ($categories as $cat) {
            Category::create(['name' => $cat, 'slug' => Str::slug($cat)]);
        }

        // 3. Menu Items
        $menu = [
            ['category_id' => 1, 'name' => 'Grilled Chicken', 'price' => 850, 'icon' => 'ri-restaurant-line'],
            ['category_id' => 1, 'name' => 'Beef Steak', 'price' => 1200, 'icon' => 'ri-restaurant-2-line'],
            ['category_id' => 1, 'name' => 'Fish & Chips', 'price' => 950, 'icon' => 'ri-restaurant-line'],
            ['category_id' => 2, 'name' => 'Classic Burger', 'price' => 650, 'icon' => 'ri-hamburger-line'],
            ['category_id' => 2, 'name' => 'Pizza Slice', 'price' => 450, 'icon' => 'ri-pizza-line'],
            ['category_id' => 2, 'name' => 'French Fries', 'price' => 250, 'icon' => 'ri-bowl-line'],
            ['category_id' => 3, 'name' => 'Fresh Juice', 'price' => 200, 'icon' => 'ri-goblet-line'],
            ['category_id' => 3, 'name' => 'Soda', 'price' => 100, 'icon' => 'ri-cup-line'],
            ['category_id' => 3, 'name' => 'Coffee', 'price' => 180, 'icon' => 'ri-cup-line'],
            ['category_id' => 4, 'name' => 'Ice Cream', 'price' => 300, 'icon' => 'ri-cake-line'],
            ['category_id' => 4, 'name' => 'Chocolate Cake', 'price' => 350, 'icon' => 'ri-cake-3-line'],
        ];
        foreach ($menu as $item) {
            MenuItem::create($item);
        }

        // 4. Sample Orders
        if ($admin) {
            $order = Order::create([
                'reference' => 'ORD-1004',
                'user_id' => $admin->id,
                'table_number' => 'Table 02',
                'subtotal' => 1336,
                'tax' => 214,
                'total' => 1550,
                'cash_received' => 2000,
                'change_amount' => 450,
                'status' => 'completed',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => 1,
                'quantity' => 1,
                'price' => 850,
            ]);
            OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => 6,
                'quantity' => 2,
                'price' => 250,
            ]);

        }

        // 5. Expenses
        $expenses = [
            ['title' => 'Fresh Vegetables & Meat', 'category' => 'Ingredients', 'amount' => 12500, 'date' => now(), 'icon' => 'ri-shopping-basket-line'],
            ['title' => 'Electricity Bill', 'category' => 'Utilities', 'amount' => 8500, 'date' => now(), 'icon' => 'ri-flashlight-line'],
            ['title' => 'Staff Salaries - May', 'category' => 'Salaries', 'amount' => 45000, 'date' => now(), 'icon' => 'ri-group-line'],
        ];
        foreach ($expenses as $exp) {
            Expense::create($exp);
        }
    }
}
