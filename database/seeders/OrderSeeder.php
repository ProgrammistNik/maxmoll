<?php

namespace Database\Seeders;

use App\Models\Movement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Создаем тестовые заказы с различными статусами
     */
    public function run(): void
    {
        $warehouses = Warehouse::take(5)->get();
        $products = Product::take(5)->get();

        // Создаем 10 активных заказов
        for ($i = 1; $i <= 10; $i++) {
            $warehouse = $warehouses->random();
            $this->createOrder(
                "Покупатель №{$i}",
                $warehouse->id,
                'active',
                $products->random(rand(1, 3))->pluck('id')->toArray()
            );
        }

        // Создаем 5 завершенных заказов
        for ($i = 11; $i <= 15; $i++) {
            $warehouse = $warehouses->random();
            $this->createOrder(
                "Покупатель №{$i}",
                $warehouse->id,
                'completed',
                $products->random(rand(1, 2))->pluck('id')->toArray()
            );
        }

        // Создаем 3 отмененных заказа
        for ($i = 16; $i <= 18; $i++) {
            $warehouse = $warehouses->random();
            $this->createOrder(
                "Покупатель №{$i}",
                $warehouse->id,
                'canceled',
                $products->random(rand(1, 2))->pluck('id')->toArray()
            );
        }
    }

    // Создать заказ с указанными параметрами
    private function createOrder(string $customer, int $warehouseId, string $status, array $productIds): void
    {
        $order = Order::create([
            'customer' => $customer,
            'status' => $status,
            'warehouse_id' => $warehouseId,
            'completed_at' => $status === 'completed' ? now() : null,
        ]);

        foreach ($productIds as $productId) {
            $quantity = rand(1, 5);
            
            // Создаем позицию заказа
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $productId,
                'count' => $quantity,
            ]);

            // Если заказ активный или завершенный, списываем товар и создаем движение
            if (in_array($status, ['active', 'completed'])) {
                $stock = Stock::where('product_id', $productId)
                    ->where('warehouse_id', $warehouseId)
                    ->first();

                if ($stock && $stock->stock >= $quantity) {
                    $stock->decrement('stock', $quantity);

                    // Создаем движение
                    Movement::create([
                        'product_id' => $productId,
                        'warehouse_id' => $warehouseId,
                        'order_id' => $order->id,
                        'quantity' => -$quantity, // отрицательное - списание
                        'stock_before' => $stock->stock + $quantity,
                        'stock_after' => $stock->stock,
                        'type' => 'order_create',
                        'description' => "Создание заказа #{$order->id} (статус: {$status})",
                    ]);
                }
            }
        }
    }
}
