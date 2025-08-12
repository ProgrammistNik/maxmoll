<?php

use App\Http\Controllers\MovementController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WarehouseController;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//список складов
Route::get('/warehouses', [WarehouseController::class, 'index'])->name('warehouses');

//список товаров с остатками по складам
Route::get('/products',  [ProductController::class, 'index'])->name('products');

//заказы
Route::get('/orders', [OrdersController::class, 'index'])->name('orders.index'); // список заказов с фильтрами и пагинацией
Route::post('/orders', [OrdersController::class, 'store'])->name('orders.store'); // создать заказ
Route::put('/orders/{order}', [OrdersController::class, 'update'])->name('orders.update'); // обновить заказ
Route::patch('/orders/{order}/complete', [OrdersController::class, 'complete'])->name('orders.complete'); // завершить заказ
Route::patch('/orders/{order}/cancel', [OrdersController::class, 'cancel'])->name('orders.cancel'); // отменить заказ
Route::patch('/orders/{order}/resume', [OrdersController::class, 'resume'])->name('orders.resume'); // возобновить заказ

//история движений товаров
Route::get('/movements', [MovementController::class, 'index'])->name('movements.index'); // список движений с фильтрами
Route::get('/movements/product/{product}/warehouse/{warehouse}', [MovementController::class, 'getByProductAndWarehouse'])->name('movements.by_product_warehouse'); // движения по товару и складу