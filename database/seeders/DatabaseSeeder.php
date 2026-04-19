<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $clients = Client::factory()
            ->count(6)
            ->for($user)
            ->create();

        $clients->each(function (Client $client) use ($user): void {
            Invoice::factory()
                ->count(random_int(1, 4))
                ->for($user)
                ->for($client)
                ->create();
        });
    }
}
