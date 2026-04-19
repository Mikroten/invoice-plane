<?php

namespace Database\Factories;

use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        $quantity = fake()->randomElement([1, 1, 1, 2, 4, 8, 10]);
        $unitPrice = fake()->randomFloat(2, 25, 600);

        return [
            'name' => fake()->randomElement([
                'Programátorské práce',
                'Vývoj webstránky',
                'Konzultácie',
                'Dizajn UI',
                'Správa servera',
                'Implementácia API',
            ]),
            'description' => fake()->optional(0.3)->sentence(),
            'quantity' => $quantity,
            'unit' => fake()->randomElement(['ks', 'hod']),
            'unit_price' => $unitPrice,
            'line_total' => round($quantity * $unitPrice, 2),
            'sort_order' => 0,
        ];
    }
}
