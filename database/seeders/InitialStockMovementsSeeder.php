<?php

namespace Database\Seeders;

use App\Models\Movement;
use App\Models\Stock;
use Illuminate\Database\Seeder;

class InitialStockMovementsSeeder extends Seeder
{
    // Создаем движения для всех существующих остатков товаров
    public function run(): void
    {
        Stock::all()->each(function ($stock) {
            if ($stock->stock > 0) {
                Movement::create([
                    'product_id' => $stock->product_id,
                    'warehouse_id' => $stock->warehouse_id,
                    'order_id' => null,
                    'quantity' => $stock->stock,
                    'stock_before' => 0,
                    'stock_after' => $stock->stock,
                    'type' => 'initial',
                    'description' => 'Начальный остаток товара на складе',
                ]);
            }
        });
    }
}
