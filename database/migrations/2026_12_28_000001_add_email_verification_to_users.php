<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('email')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('email_verified_at')->nullable();
            });
        }

        $verifiedAt = now();

        $profiles = DB::table('profiles')
            ->select('user_id', 'email')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->get();

        $usedEmails = [];

        foreach ($profiles as $profile) {
            $email = strtolower(trim((string) $profile->email));

            if ($email === '' || isset($usedEmails[$email])) {
                continue;
            }

            $usedEmails[$email] = true;
            DB::table('users')
                ->where('id', $profile->user_id)
                ->update([
                    'email' => $email,
                    'email_verified_at' => $verifiedAt,
                ]);
        }

        $duplicates = DB::table('users')
            ->select('email')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('email');

        foreach ($duplicates as $duplicateEmail) {
            $firstId = DB::table('users')
                ->where('email', $duplicateEmail)
                ->min('id');

            DB::table('users')
                ->where('email', $duplicateEmail)
                ->where('id', '!=', $firstId)
                ->update(['email' => null]);
        }

        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => $verifiedAt]);

        if (!Schema::hasIndex('users', 'users_email_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email', 'users_email_unique');
            });
        }
    }

    public function down(): void
    {
        // Email columns and the users_email_unique index are intentionally
        // preserved on rollback because this migration supports databases
        // where those fields existed before the migration.
    }
};
