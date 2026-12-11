<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * The safe way to create the FIRST admin (or a new one): it needs access to the server, so nobody
 * can register an admin from the website.
 *
 *   php artisan servora:make-admin someone@example.com
 *   php artisan servora:make-admin someone@example.com --name="Lee Yu Zhe"
 */
class MakeAdmin extends Command
{
    protected $signature = 'servora:make-admin {email : Email of the new admin} {--name= : Name (only used when a new account is created)}';

    protected $description = 'Create an admin account, or promote an existing customer to admin';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->role === 'admin') {
                $this->info("{$email} is already an admin.");

                return self::SUCCESS;
            }

            if ($user->role === 'provider') {
                $this->error('This account is a service provider. Use a separate email for the admin account.');

                return self::FAILURE;
            }

            if (! $this->confirm("Promote {$user->name} ({$email}) from customer to ADMIN?", false)) {
                $this->warn('Cancelled. Nothing was changed.');

                return self::SUCCESS;
            }

            $user->update(['role' => 'admin']);
            Log::info('Admin role granted from the command line.', ['user_id' => $user->id, 'email' => $email]);
            $this->info("{$user->name} is now an admin.");

            return self::SUCCESS;
        }

        $name     = trim((string) $this->option('name')) ?: (string) $this->ask('Name of the new admin');
        $password = (string) $this->secret('Password (at least 8 characters)');
        $confirm  = (string) $this->secret('Type the password again');

        if (mb_strlen($password) < 8) {
            $this->error('The password must be at least 8 characters.');

            return self::FAILURE;
        }
        if ($password !== $confirm) {
            $this->error('The two passwords do not match.');

            return self::FAILURE;
        }

        $admin = User::create([
            'name'     => $name !== '' ? $name : 'Servora Admin',
            'email'    => $email,
            'password' => $password,          // hashed by the model cast
            'role'     => 'admin',
            'phone'    => null,
            'state'    => null,
        ]);

        Log::info('Admin account created from the command line.', ['user_id' => $admin->id, 'email' => $email]);
        $this->info("Admin account created for {$email}. They can log in now.");

        return self::SUCCESS;
    }
}
