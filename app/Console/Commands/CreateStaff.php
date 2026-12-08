<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateStaff extends Command
{
    protected $signature = 'staff:create';

    protected $description = 'Create a staff login interactively';

    public function handle(): int
    {
        $name = $this->ask('Name');
        $email = $this->ask('Email');
        $password = $this->secret('Password');
        if (! $name || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password ?? '') < 12) {
            $this->error('Enter a name, valid email, and password of at least 12 characters.');

            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Email already exists.');

            return self::FAILURE;
        }
        $role = $this->choice('Role', ['kitchen', 'cashier', 'manager', 'owner'], 0);
        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => $role]);
        $this->info('Staff account created.');

        return self::SUCCESS;
    }
}
