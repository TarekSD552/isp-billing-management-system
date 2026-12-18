<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add username column to users table if not exists
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 50)->nullable()->after('name');
            });
        }

        // Make email nullable on users table
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->string('email')->nullable()->change();
            });
        } catch (Throwable $e) {
            // In SQLite, if column alteration is constrained, nullable string will be respected in validation
        }

        // 2. Add username column to platform_users table if not exists
        if (! Schema::hasColumn('platform_users', 'username')) {
            Schema::table('platform_users', function (Blueprint $table) {
                $table->string('username', 50)->nullable()->after('name');
            });
        }

        // Make email nullable on platform_users table
        try {
            Schema::table('platform_users', function (Blueprint $table) {
                $table->string('email')->nullable()->change();
            });
        } catch (Throwable $e) {
            // Catch for DB engines where change() requires doctrine/dbal
        }

        // 3. Deterministic safe backfill for platform_users
        $platformUsers = DB::table('platform_users')->get();
        $usedPlatformUsernames = [];

        foreach ($platformUsers as $pu) {
            if (! empty($pu->username)) {
                $usedPlatformUsernames[] = strtolower($pu->username);

                continue;
            }

            if ($pu->id == 1 || $pu->email === 'owner@platform.rongdhonu.net') {
                $username = 'owner';
            } else {
                $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $pu->email ?? $pu->name)[0]));
                if (strlen($base) < 3) {
                    $base = 'owner_'.$base;
                }
                $username = $base;
                $suffix = 2;
                while (in_array($username, $usedPlatformUsernames)) {
                    $username = $base.$suffix;
                    $suffix++;
                }
            }
            $usedPlatformUsernames[] = $username;
            DB::table('platform_users')->where('id', $pu->id)->update(['username' => $username]);
        }

        // 4. Deterministic safe backfill for users table
        $users = DB::table('users')->orderBy('id')->get();
        $usedUsernames = [];

        foreach ($users as $u) {
            if (! empty($u->username)) {
                $usedUsernames[] = strtolower($u->username);

                continue;
            }

            if ($u->id == 1 || $u->email === 'admin@rongdhonu.net') {
                $username = 'tarek';
            } elseif ($u->id == 13 || $u->user_type === 'isp_owner') {
                $username = 'test_owner';
            } else {
                // Check if linked to customer
                $customer = DB::table('customers')->where('user_id', $u->id)->first();
                if ($customer && ! empty($customer->customer_code)) {
                    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $customer->customer_code));
                } elseif ($customer && ! empty($customer->pppoe_username)) {
                    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $customer->pppoe_username));
                } else {
                    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $u->email ?? $u->name)[0]));
                }

                if (strlen($base) < 3) {
                    $base = 'user_'.$base;
                }

                $username = $base;
                $suffix = 2;
                while (in_array($username, $usedUsernames)) {
                    $username = $base.$suffix;
                    $suffix++;
                }
            }

            $usedUsernames[] = $username;
            DB::table('users')->where('id', $u->id)->update(['username' => $username]);
        }

        // 5. Add unique index to username on users and platform_users
        try {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('username');
            });
        } catch (Throwable $e) {
            // Index might already exist
        }

        try {
            Schema::table('platform_users', function (Blueprint $table) {
                $table->unique('username');
            });
        } catch (Throwable $e) {
            // Index might already exist
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }

        if (Schema::hasColumn('platform_users', 'username')) {
            Schema::table('platform_users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }
    }
};
