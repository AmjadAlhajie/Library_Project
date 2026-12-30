<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $name = text('Admin name', required: true);
        $phone = text('Unique admin phone', required: true);
        $adminPassword = password('Admin password', required: true);

        if (Admin::query()->where('phone', $phone)->exists()) {
            throw new \RuntimeException('An admin already uses this phone number. No account was changed.');
        }

        Admin::create([
            'name' => $name,
            'phone' => $phone,
            'password' => Hash::make($adminPassword),
        ]);
    }
}
