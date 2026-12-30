<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminAccount extends Command
{
    protected $signature = 'library:create-admin
        {--name=Library Administrator : Administrator display name}
        {--phone= : Administrator phone number}
        {--email= : Optional administrator email}
        {--password= : Administrator password}';

    protected $description = 'Create or update a LibraryHub administrator safely.';

    public function handle(): int
    {
        $phone = (string) ($this->option('phone') ?: $this->ask('Phone number'));
        $password = (string) ($this->option('password') ?: $this->secret('Password'));

        if ($phone === '' || $password === '') {
            $this->error('Phone and password are required.');
            return self::FAILURE;
        }

        $admin = Admin::updateOrCreate(
            ['phone' => $phone],
            [
                'name' => (string) $this->option('name'),
                'email' => $this->option('email') ?: null,
                'password' => Hash::make($password),
            ]
        );

        $this->info("Administrator '{$admin->name}' is ready.");
        $this->warn('The password was not stored in repository files.');
        return self::SUCCESS;
    }
}
