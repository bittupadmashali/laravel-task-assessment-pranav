<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Pranav',
            'email' => 'pranav@example.com',
            'password' => 'password123',
        ]);

        $this->call(TaskSeeder::class);
    }
}
