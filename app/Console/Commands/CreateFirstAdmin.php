<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the first admin user on a fresh database.
 * The fresh dump has roles but no admin, so nobody can log in until this runs.
 *
 * php artisan erp:create-admin --name="..." --email="..." --username="..."
 */
class CreateFirstAdmin extends Command
{
    protected $signature = 'erp:create-admin
        {--name= : Full name}
        {--email= : Login email}
        {--username= : Login username}
        {--role=1 : Role id (1 = Admin)}
        {--force : Create even if an admin already exists}';

    protected $description = 'Create the first admin user (password is asked, never passed on the command line)';

    public function handle(): int
    {
        if (Admin::query()->exists() && ! $this->option('force')) {
            $this->error('An admin already exists. Use --force to add another one.');

            return self::FAILURE;
        }

        $roleId = (int) $this->option('role');
        if (! Role::query()->whereKey($roleId)->exists()) {
            $this->error("Role {$roleId} not found. Run the roles seeder first.");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('Email');
        $username = $this->option('username') ?: $this->ask('Username');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email is not valid.');

            return self::FAILURE;
        }
        if (mb_strlen($name) > 40 || mb_strlen($email) > 40 || mb_strlen($username) > 40) {
            $this->error('Name, email and username can be 40 characters at most.');

            return self::FAILURE;
        }
        if (Admin::query()->where('email', $email)->orWhere('username', $username)->exists()) {
            $this->error('This email or username is already used.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (min 8 characters)');
        if (mb_strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }
        if ($password !== $this->secret('Confirm password')) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $admin = new Admin();
        $admin->role_id = $roleId;
        $admin->name = $name;
        $admin->email = $email;
        $admin->username = $username;
        $admin->password = Hash::make($password);
        $admin->status = 1;
        $admin->save();

        $this->info("Admin #{$admin->id} ({$username}) created.");

        return self::SUCCESS;
    }
}
