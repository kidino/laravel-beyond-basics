# Data Migration: From `legacy_roles` and `role_user` to Spatie’s Tables

After completing the step of renaming your `roles` table to `legacy_roles`, you can create a migration to transfer the data.

## 1. Create a migration

```bash
php artisan make:migration migrate_legacy_roles_to_spatie
```

Inside the migration file, add something like this:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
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

    public function down()
    {
        DB::table('roles')->truncate();
        DB::table('model_has_roles')->truncate();
    }
};
```

---

## 2. Adjust model namespace if necessary

In the insert to `model_has_roles`, update `model_type` if your User model lives in a different namespace, for example:

```php
'App\\User'
```

instead of:

```php
'App\\Models\\User'
```

---

## 3. Run the migration

```bash
php artisan migrate
```

This will populate Spatie’s `roles` and `model_has_roles` tables with your existing data. Your users will keep their assigned roles seamlessly.

---

## Notes

* This assumes your old `roles` table had at least `id` and `name`. If it had extra columns, you may need to decide whether to drop them or move them into Spatie’s `roles` as custom attributes.
* The `guard_name` column is required by Spatie. Most of the time you can set it to `'web'`.
* If your old `role_user` pivot used different column names (e.g., `user_id` vs `model_id`), adjust accordingly.

---
