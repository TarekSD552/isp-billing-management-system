<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image_path');
            $table->string('link_url', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed banner permissions if permissions table exists
        if (Schema::hasTable('permissions')) {
            $permissions = [
                [
                    'name' => 'View Banners',
                    'slug' => 'banners.view',
                    'group' => 'settings',
                    'description' => 'Can view promotional banners',
                ],
                [
                    'name' => 'Manage Banners',
                    'slug' => 'banners.manage',
                    'group' => 'settings',
                    'description' => 'Can create, edit, activate and delete promotional banners',
                ],
            ];

            foreach ($permissions as $permData) {
                $permission = Permission::firstOrCreate(['slug' => $permData['slug']], $permData);

                // Attach to Super Admin
                $superAdmin = Role::where('slug', 'super-admin')->first();
                if ($superAdmin && ! $superAdmin->permissions()->where('permissions.id', $permission->id)->exists()) {
                    $superAdmin->permissions()->attach($permission->id);
                }

                // Attach to Admin
                $admin = Role::where('slug', 'admin')->first();
                if ($admin && ! $admin->permissions()->where('permissions.id', $permission->id)->exists()) {
                    $admin->permissions()->attach($permission->id);
                }

                // Attach view to Staff
                if ($permData['slug'] === 'banners.view') {
                    $staff = Role::where('slug', 'staff')->first();
                    if ($staff && ! $staff->permissions()->where('permissions.id', $permission->id)->exists()) {
                        $staff->permissions()->attach($permission->id);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');

        if (Schema::hasTable('permissions')) {
            Permission::whereIn('slug', ['banners.view', 'banners.manage'])->delete();
        }
    }
};
