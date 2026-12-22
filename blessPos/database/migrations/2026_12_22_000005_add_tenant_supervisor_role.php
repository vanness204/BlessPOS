<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('roles')
            || DB::table('roles')->where('slug', 'tenant-supervisor')->exists()
        ) {
            return;
        }

        DB::table('roles')->insert([
            'name' => 'Supervisor Tenant',
            'slug' => 'tenant-supervisor',
            'scope' => 'tenant',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $roleId = DB::table('roles')->where('slug', 'tenant-supervisor')->value('id');
        if (
            ! $roleId
            || (Schema::hasTable('users') && DB::table('users')->where('role_id', $roleId)->exists())
            || (Schema::hasTable('permission_role') && DB::table('permission_role')->where('role_id', $roleId)->exists())
        ) {
            return;
        }

        DB::table('roles')->where('id', $roleId)->delete();
    }
};
