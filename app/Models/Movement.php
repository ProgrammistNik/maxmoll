<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Stock;

/**
 * Модель движения товаров
 * 
 * Представляет любое изменение количества товара на остатке склада.
 * Используется для ведения истории всех операций с товарами.
 * 
 * @property int $id Уникальный идентификатор движения
 * @property int $product_id ID товара
 * @property int $warehouse_id ID склада
 * @property int|null $order_id ID заказа (если движение связано с заказом)
 * @property int $quantity Количество товара (положительное - приход, отрицательное - расход)
 * @property int $stock_before Остаток товара до операции
 * @property int $stock_after Остаток товара после операции
 * @property string $type Тип движения (initial, order_create, order_update, order_cancel, order_resume, manual)
 * @property string|null $description Описание операции
 * @property \Illuminate\Support\Carbon $created_at Дата и время создания
 * @property \Illuminate\Support\Carbon $updated_at Дата и время последнего обновления
 * 
 * @property-read \App\Models\Product $product Товар
 * @property-read \App\Models\Warehouse $warehouse Склад
 * @property-read \App\Models\Order|null $order Заказ
 */
class Movement extends Model
{
    use HasFactory;

    /**
     * Константы типов движений товаров
     */
    public const TYPE_INITIAL = 'initial';
    public const TYPE_ORDER_CREATE = 'order_create';
    public const TYPE_ORDER_UPDATE = 'order_update';
    public const TYPE_ORDER_CANCEL = 'order_cancel';
    public const TYPE_ORDER_RESUME = 'order_resume';
    public const TYPE_MANUAL = 'manual';

    /**
     * Все доступные типы движений
     * 
     * @var array<string>
     */
    public const TYPES = [
        self::TYPE_INITIAL,
        self::TYPE_ORDER_CREATE,
        self::TYPE_ORDER_UPDATE,
        self::TYPE_ORDER_CANCEL,
        self::TYPE_ORDER_RESUME,
        self::TYPE_MANUAL,
    ];

    /**
     * Поля, доступные для массового заполнения
     * 
     * @var array<string>
     */
    protected $fillable = [
        'product_id',
        'warehouse_id', 
        'order_id',
        'quantity',
        'stock_before',
        'stock_after',
        'type',
        'description'
    ];

    /**
     * Приведение атрибутов к нативным типам
     * 
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Связь с товаром
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Product, \App\Models\Movement>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Связь со складом
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Warehouse, \App\Models\Movement>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Связь с заказом
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\Order, \App\Models\Movement>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Создать движение товара
     * 
     * Автоматически рассчитывает остатки до и после операции
     * на основе текущего состояния склада.
     * 
     * @param int $productId ID товара
     * @param int $warehouseId ID склада
     * @param int $quantity Количество товара (может быть отрицательным для списания)
     * @param string $type Тип движения (initial, order_create, order_update, order_cancel, order_resume, manual)
     * @param int|null $orderId ID заказа (опционально)
     * @param string|null $description Описание операции (опционально)
     * 
     * @return self Созданная запись движения
     * 
     * @throws \Exception Если не удается найти или создать запись остатка
     */
    public static function createMovement(
        int $productId,
        int $warehouseId,
        int $quantity,
        string $type,
        ?int $orderId = null,
        ?string $description = null
    ): self {
        $stock = Stock::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        $stockBefore = $stock ? $stock->stock : 0;
        $stockAfter = $stockBefore + $quantity;

        return self::create([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'order_id' => $orderId,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'type' => $type,
            'description' => $description,
        ]);
    }

    /**
     * Проверить, является ли движение приходом товара
     * 
     * @return bool
     */
    public function isIncoming(): bool
    {
        return $this->quantity > 0;
    }

    /**
     * Проверить, является ли движение расходом товара
     * 
     * @return bool
     */
    public function isOutgoing(): bool
    {
        return $this->quantity < 0;
    }

    /**
     * Получить абсолютное значение количества
     * 
     * @return int
     */
    public function getAbsoluteQuantity(): int
    {
        return abs($this->quantity);
    }

    /**
     * Получить человекочитаемое описание типа движения
     * 
     * @return string
     */
    public function getTypeDescription(): string
    {
        return match ($this->type) {
            self::TYPE_INITIAL => 'Начальный остаток',
            self::TYPE_ORDER_CREATE => 'Создание заказа',
            self::TYPE_ORDER_UPDATE => 'Обновление заказа',
            self::TYPE_ORDER_CANCEL => 'Отмена заказа',
            self::TYPE_ORDER_RESUME => 'Возобновление заказа',
            self::TYPE_MANUAL => 'Ручная корректировка',
            default => 'Неизвестный тип',
        };
    }
}
