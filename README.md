# Laravel API Project

## Установка и запуск

1. Клонируйте репозиторий:
   ```bash
   git clone <URL_репозитория>
   cd maxmoll
   ```

2. Установите зависимости:
   ```bash
   composer install
   ```

3. Сгенерируйте ключ приложения:
   ```bash
   php artisan key:generate
   ```

4. Запустите Docker контейнеры:
   ```bash
   docker compose up -d
   ```

5. Выполните миграции и заполните базу данных:
   ```bash
   php artisan migrate --seed
   ```

Получить список складов
GET `/api/warehouses`

Возвращает список всех складов.

Товары

Получить список товаров с остатками по складам - GET /api/products

Заказы

Получить список заказов - GET /api/orders

Поддерживает фильтры и пагинацию.

Создать заказ - POST /api/orders

Тело запроса:
```json
{
  "customer": "Имя покупателя",
  "warehouse_id": 1,
  "orders": [
    {
      "product_id": 1,
      "quantity": 2
    }
  ]
}
```

Обновить заказ - PUT /api/orders/{order_id}

Завершить заказ - PATCH /api/orders/{order_id}/complete

Переводит активный заказ в статус "completed".

Отменить заказ - PATCH /api/orders/{order_id}/cancel

Отменяет активный или завершенный заказ. При отмене активного заказа товары возвращаются на склад.

Возобновить заказ - PATCH /api/orders/{order_id}/resume

Переводит отмененный заказ обратно в активный статус, если на складе достаточно товара.


Получить список движений - GET /api/movements

Получить движения по товару и складу
GET /api/movements/product/{product_id}/warehouse/{warehouse_id}

Возвращает историю движений конкретного товара на конкретном складе.