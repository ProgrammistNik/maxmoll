<?php

namespace App\Http\Controllers;

use App\Models\Movement;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MovementController extends Controller
{
    /**
     * История движения товаров
     */
    public function index(Request $request): JsonResponse
    {
        $query = Movement::with(['product', 'warehouse', 'order']);

        // Фильтр по складу
        if ($request->has('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        // Фильтр по товару
        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Фильтр по типу движения
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Фильтр по заказу
        if ($request->has('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        // Фильтр по датам
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Сортировка по дате
        $query->orderBy('created_at', 'desc');

        $perPage = $request->get('per_page', 15);
        $movements = $query->paginate($perPage);

        return response()->json($movements);
    }

    /**
     * Получить движения по конкретному товару на складе
     */
    public function getByProductAndWarehouse(Request $request, int $productId, int $warehouseId): JsonResponse
    {
        $query = Movement::with(['product', 'warehouse', 'order'])
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId);

        // Фильтр по датам
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $query->orderBy('created_at', 'desc');

        $perPage = $request->get('per_page', 15);
        $movements = $query->paginate($perPage);

        return response()->json($movements);
    }
}
