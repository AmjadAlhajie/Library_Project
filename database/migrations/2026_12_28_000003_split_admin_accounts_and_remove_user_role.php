<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usersExist = Schema::hasTable('users');
        if (!$usersExist) {
            throw new RuntimeException('The users table must exist before splitting admin accounts.');
        }

        if (!Schema::hasColumn('users', 'phone') && DB::table('users')->exists()) {
            throw new RuntimeException('Cannot add users.phone while users exist; resolve legacy phone numbers first.');
        }

        $this->assertLocationColumnsCanBeRemoved();
        $this->assertRolesCanBeMigrated();

        if (!Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->unique();
                $table->string('email')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admin_device_tokens')) {
            Schema::create('admin_device_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
                $table->string('token', 512)->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone')->nullable();
            });
        }

        if (!Schema::hasIndex('users', ['phone'], 'unique')) {
            $hasDuplicatePhones = DB::table('users')
                ->select('phone')
                ->whereNotNull('phone')
                ->groupBy('phone')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($hasDuplicatePhones) {
                throw new RuntimeException('Duplicate non-null users.phone values prevent the unique index.');
            }

            Schema::table('users', function (Blueprint $table) {
                $table->unique('phone', 'users_phone_unique');
            });
        }

        if (Schema::hasColumn('users', 'role')) {
            $adminIds = DB::table('users')
                ->where('role', 'admin')
                ->pluck('id');

            foreach ($adminIds as $adminId) {
                $row = DB::table('users')->where('id', $adminId)->first();
                $admin = [
                    'id' => $row->id,
                    'name' => $row->name,
                    'phone' => $row->phone,
                    'password' => $row->password,
                    'remember_token' => $row->remember_token,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ];

                if (Schema::hasColumn('users', 'email')) {
                    $admin['email'] = $row->email;
                }

                if (Schema::hasColumn('users', 'email_verified_at')) {
                    $admin['email_verified_at'] = $row->email_verified_at;
                }

                DB::table('admins')->insert($admin);
            }

            $this->moveAdminTokens($adminIds);
            $this->moveAdminNotifications($adminIds);
            $this->moveAdminDeviceTokens($adminIds);

            if ($adminIds->isNotEmpty()) {
                DB::table('users')->whereIn('id', $adminIds)->delete();
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }

        if (Schema::hasColumn('users', 'location')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }

        if (Schema::hasColumn('orders', 'location')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'This migration transfers admin identities and removes user location data; restore from a verified backup to roll back.'
        );
    }

    private function assertLocationColumnsCanBeRemoved(): void
    {
        foreach ([
            ['users', 'location'],
            ['orders', 'location'],
        ] as [$table, $column]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }

            $hasValues = DB::table($table)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->exists();

            if ($hasValues) {
                throw new RuntimeException(
                    "Cannot remove {$table}.{$column}: existing values require explicit preservation approval."
                );
            }
        }
    }

    private function assertRolesCanBeMigrated(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            return;
        }

        $hasUnknownRole = DB::table('users')
            ->whereNull('role')
            ->orWhereNotIn('role', ['admin', 'customer'])
            ->exists();

        if ($hasUnknownRole) {
            throw new RuntimeException('Unknown or null users.role values prevent safe admin migration.');
        }

        $adminIds = DB::table('users')->where('role', 'admin')->pluck('id');
        if ($adminIds->isEmpty()) {
            return;
        }

        if (!Schema::hasColumn('users', 'phone')) {
            throw new RuntimeException('Admin accounts cannot be moved without their phone numbers.');
        }

        foreach (['orders', 'profiles', 'carts', 'wallets', 'favorites'] as $table) {
            if (Schema::hasTable($table)
                && Schema::hasColumn($table, 'user_id')
                && DB::table($table)->whereIn('user_id', $adminIds)->exists()) {
                throw new RuntimeException(
                    "Admin accounts have related rows in {$table}; migration stopped to preserve those records."
                );
            }
        }
    }

    private function moveAdminTokens($adminIds): void
    {
        if ($adminIds->isEmpty() || !Schema::hasTable('personal_access_tokens')) {
            return;
        }

        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $adminIds)
            ->update(['tokenable_type' => Admin::class]);
    }

    private function moveAdminNotifications($adminIds): void
    {
        if ($adminIds->isEmpty() || !Schema::hasTable('notifications')) {
            return;
        }

        DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $adminIds)
            ->update(['notifiable_type' => Admin::class]);
    }

    private function moveAdminDeviceTokens($adminIds): void
    {
        if ($adminIds->isEmpty() || !Schema::hasTable('device_tokens')) {
            return;
        }

        $tokens = DB::table('device_tokens')->whereIn('user_id', $adminIds)->get();

        foreach ($tokens as $token) {
            DB::table('admin_device_tokens')->insert([
                'id' => $token->id,
                'admin_id' => $token->user_id,
                'token' => $token->token,
                'created_at' => $token->created_at,
                'updated_at' => $token->updated_at,
            ]);
        }

        DB::table('device_tokens')->whereIn('user_id', $adminIds)->delete();
    }
};
