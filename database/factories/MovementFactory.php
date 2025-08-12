<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class MovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stockBefore = $this->faker->numberBetween(0, 100);
        $quantity = $this->faker->numberBetween(-20, 20);
        $stockAfter = $stockBefore + $quantity;

        return [
            'product_id' => \App\Models\Product::factory(),
            'warehouse_id' => \App\Models\Warehouse::factory(),
            'order_id' => null, // по умолчанию null, может быть переопределено
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => max(0, $stockAfter), // не может быть отрицательным
            'type' => $this->faker->randomElement(['initial', 'manual', 'order_create', 'order_cancel']),
            'description' => $this->faker->sentence(),
        ];
    }
}
