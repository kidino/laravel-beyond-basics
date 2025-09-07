<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migrate roles from legacy_roles → roles
        $legacyRoles = DB::table('legacy_roles')->get();

        foreach ($legacyRoles as $role) {
            DB::table('roles')->insert([
                'id' => $role->id, // Keep same ID if possible
                'name' => $role->name,
                'guard_name' => 'web', // Spatie requires this field
            ]);
        }

        // Migrate pivot role_user → model_has_roles
        $legacyRoleUsers = DB::table('role_user')->get();

        foreach ($legacyRoleUsers as $ru) {
            DB::table('model_has_roles')->insert([
                'role_id' => $ru->role_id,
                'model_type' => 'App\\Models\\User', // adjust namespace if needed
                'model_id' => $ru->user_id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('roles')->truncate();
        DB::table('model_has_roles')->truncate();
    }
};
