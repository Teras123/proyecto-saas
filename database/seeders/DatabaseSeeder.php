<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Central\Tenant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Tenant::factory(10)->create();

        // Tenant::factory()->withDomain('test')->create([ // Tenant app at test.<central domain>, log in with the email below and "password"
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        // Create an admin manually using `php artisan app:create-admin`
    }
}
