<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Movement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrdersController extends Controller
{
    /**
     * Получить список заказов с фильтрами и пагинацией
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['orderItems.product', 'warehouse']);

        // Фильтры
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('customer')) {
            $query->where('customer', 'like', '%' . $request->customer . '%');
        }

        if ($request->has('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        // Пагинация
        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json($orders);
    }

    /**
     * Создать новый заказ
     */
    public function store(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $order = Order::create([
                'customer' => $request->customer,
                'status' => 'active',
                'warehouse_id' => $request->warehouse_id,
            ]);

            foreach ($request->orders as $orderItem) {
                            // Добавляем новые позиции
            foreach ($request->orders as $orderItem) {
                $stock = Stock::where('product_id', $orderItem['product_id'])
                    ->where('warehouse_id', $request->warehouse_id)
                    ->first();

                if (!$stock || $stock->stock < $orderItem['quantity']) {
                    throw new \Exception("Недостаточно товара на складе для продукта ID: {$orderItem['product_id']}");
                }

                $order->orderItems()->create([
                    'product_id' => $orderItem['product_id'],
                    'count' => $orderItem['quantity'],
                ]);

                $stock->decrement('stock', $orderItem['quantity']);

                // Записываем движение списания товара
                Movement::createMovement(
                    $orderItem['product_id'],
                    $request->warehouse_id,
                    -$orderItem['quantity'], 
                    'order_update',
                    $order->id,
                    "Обновление заказа #{$order->id} - списание товара"
                );
            }

                // Записываем движение товара
                Movement::createMovement(
                    $orderItem['product_id'],
                    $request->warehouse_id,
                    -$orderItem['quantity'],
                    'order_create',
                    $order->id,
                    "Создание заказа #{$order->id}"
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Заказ успешно создан',
                'order' => $order->load(['orderItems.product', 'warehouse'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Обновить заказ (данные покупателя и список позиций, но не статус)
     */
    public function update(OrderRequest $request, Order $order): JsonResponse
    {
        if ($order->status !== 'active') {
            return response()->json(['error' => 'Можно обновлять только активные заказы'], 400);
        }

        try {
            DB::beginTransaction();

            // Возвращаем товары на склад (старые позиции)
            foreach ($order->orderItems as $orderItem) {
                $stock = Stock::where('product_id', $orderItem->product_id)
                    ->where('warehouse_id', $order->warehouse_id)
                    ->first();
                
                if ($stock) {
                    $stock->increment('stock', $orderItem->count);
                    
                    // Записываем движение возврата товара
                    Movement::createMovement(
                        $orderItem->product_id,
                        $order->warehouse_id,
                        $orderItem->count,
                        'order_update',
                        $order->id,
                        "Обновление заказа #{$order->id} - возврат товара"
                    );
                }
            }

            $order->orderItems()->delete();

            $order->update([
                'customer' => $request->customer,
                'warehouse_id' => $request->warehouse_id,
            ]);

            foreach ($request->orders as $orderItem) {
                $stock = Stock::where('product_id', $orderItem['product_id'])
                    ->where('warehouse_id', $request->warehouse_id)
                    ->first();

                if (!$stock || $stock->stock < $orderItem['quantity']) {
                    throw new \Exception("Недостаточно товара на складе для продукта ID: {$orderItem['product_id']}");
                }

                $order->orderItems()->create([
                    'product_id' => $orderItem['product_id'],
                    'count' => $orderItem['quantity'],
                ]);

                $stock->decrement('stock', $orderItem['quantity']);
            }

            DB::commit();

            return response()->json([
                'message' => 'Заказ успешно обновлен',
                'order' => $order->load(['orderItems.product', 'warehouse'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Завершить заказ
     */
    public function complete(Order $order): JsonResponse
    {
        if ($order->status !== 'active') {
            return response()->json(['error' => 'Можно завершать только активные заказы'], 400);
        }

        $order->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        return response()->json([
            'message' => 'Заказ успешно завершен',
            'order' => $order
        ]);
    }

    /**
     * Отменить заказ
     */
    public function cancel(Order $order): JsonResponse
    {
        if (!in_array($order->status, ['active', 'completed'])) {
            return response()->json(['error' => 'Заказ уже отменен'], 400);
        }

        try {
            DB::beginTransaction();

            if ($order->status === 'active') {
                foreach ($order->orderItems as $orderItem) {
                    $stock = Stock::where('product_id', $orderItem->product_id)
                        ->where('warehouse_id', $order->warehouse_id)
                        ->first();
                    
                    if ($stock) {
                        $stock->increment('stock', $orderItem->count);
                        
                        // Записываем движение возврата товара
                        Movement::createMovement(
                            $orderItem->product_id,
                            $order->warehouse_id,
                            $orderItem->count,
                            'order_cancel',
                            $order->id,
                            "Отмена заказа #{$order->id}"
                        );
                    }
                }
            }

            $order->update(['status' => 'canceled']);

            DB::commit();

            return response()->json([
                'message' => 'Заказ успешно отменен',
                'order' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Возобновить заказ (перевод из отмены в работу)
     */
    public function resume(Order $order): JsonResponse
    {
        if ($order->status !== 'canceled') {
            return response()->json(['error' => 'Можно возобновить только отмененные заказы'], 400);
        }

        try {
            DB::beginTransaction();

            // Проверяем наличие товаров на складе
            foreach ($order->orderItems as $orderItem) {
                $stock = Stock::where('product_id', $orderItem->product_id)
                    ->where('warehouse_id', $order->warehouse_id)
                    ->first();

                if (!$stock || $stock->stock < $orderItem->count) {
                    throw new \Exception("Недостаточно товара на складе для возобновления заказа. Продукт ID: {$orderItem->product_id}");
                }
            }

            // Списываем товары со склада
            foreach ($order->orderItems as $orderItem) {
                $stock = Stock::where('product_id', $orderItem->product_id)
                    ->where('warehouse_id', $order->warehouse_id)
                    ->first();
                
                $stock->decrement('stock', $orderItem->count);
                
                // Записываем движение списания товара
                Movement::createMovement(
                    $orderItem->product_id,
                    $order->warehouse_id,
                    -$orderItem->count,
                    'order_resume',
                    $order->id,
                    "Возобновление заказа #{$order->id}"
                );
            }

            $order->update(['status' => 'active']);

            DB::commit();

            return response()->json([
                'message' => 'Заказ успешно возобновлен',
                'order' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
