<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Central\Admin;

class CreateAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-admin
                            {--name= : Admin user name}
                            {--email= : Admin user email}
                            {--password= : Admin user password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates the admin user for the central app.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = $this->option('name') ?: $this->ask('Name');
        while (! $name) {
            $this->error('Name cannot be empty.');
            $name = $this->ask('Name');
        }

        $email = $this->option('email') ?: $this->ask('Email Address');
        while (! $email || ! str_contains($email, '@')) {
            $this->error('Please provide a valid email address.');
            $email = $this->ask('Email Address');
        }

        $password = $this->option('password') ?: $this->secret('Password');
        while (! $password) {
            $this->error('Password cannot be empty.');
            $password = $this->secret('Password');
        }

        if (Admin::firstWhere('email', $email)) {
            $this->alert("Admin user '{$email}' already exists.");

            return;
        }

        Admin::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $this->info("Admin user '{$email}' created successfully.");
    }
}
