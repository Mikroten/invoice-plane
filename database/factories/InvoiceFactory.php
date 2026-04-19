<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 120, 4800);
        $tax = round($subtotal * 0.20, 2);
        $issueDate = fake()->dateTimeBetween('-4 months', 'now');
        $dueDate = (clone $issueDate)->modify('+14 days');

        return [
            'user_id' => User::factory(),
            'client_id' => Client::factory(),
            'number' => 'INV-'.fake()->unique()->numerify('######'),
            'status' => fake()->randomElement(['draft', 'sent', 'paid', 'overdue']),
            'currency' => 'EUR',
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => round($subtotal + $tax, 2),
            'notes' => fake()->optional(0.4)->randomElement([
                'Nie sme platiteľmi DPH.',
                'Ďakujeme za spoluprácu.',
                'Úhradu realizujte na uvedený účet.',
            ]),
            'internal_note' => fake()->optional(0.3)->randomElement([
                'Pozor — klient platí vždy na poslednú chvíľu.',
                'Overiť stav úhrady do konca mesiaca.',
                'Doručené osobne.',
            ]),
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }
}
