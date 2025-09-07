# 009 Moving to Spatie Laravel Permission

## 1. Create a migration to rename your current `roles` table

Before installing Spatie, make a backup of your current `roles` table by renaming it. This prevents migration conflicts and keeps your old data safe for reference or migration later.

```bash
php artisan make:migration rename_roles_table_to_legacy_roles
```

Inside the migration file:

```php
public function up()
{
    Schema::rename('roles', 'legacy_roles');
}

public function down()
{
    Schema::rename('legacy_roles', 'roles');
}
```

**Why this step is important:**
Spatie’s package creates its own `roles` table with a specific structure (`id`, `name`, `guard_name`). If you already have a `roles` table, the migration will fail due to a conflict. Renaming the old table ensures that Spatie can create its expected tables cleanly while still keeping your old data for reference or migration.

---

## 2. Install and publish Spatie package

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

This will create the following tables:

* `roles`
* `permissions`
* `model_has_roles`
* `model_has_permissions`
* `role_has_permissions`

---

## 3. Update your `User` model

Remove your old relationship and custom `hasRole` method:

```php
class User extends Authenticatable {
    public function roles() {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole($role) {
        return $this->roles->contains('name', $role);
    }
}
```

Replace with Spatie’s trait:

```php
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable {
    use HasRoles;
}
```

---

## 4. Migrate old data if needed

If you want to keep your old roles and assignments:

* Copy data from `legacy_roles` into Spatie’s `roles` table.
* Copy data from your old `role_user` pivot into Spatie’s `model_has_roles` table.

(You can write a one-time seeder or migration script for this step.)

---

## 5. Update your Policies

If you used:

```php
public function update(User $user, Post $post) {
    return $user->hasRole('admin');
}
```

No changes needed, as Spatie provides `hasRole()`.

If you checked via relationship queries:

```php
$user->roles()->where('name', 'admin')->exists();
```

Refactor to:

```php
$user->hasRole('admin');
```

---

## 6. Update role syncing in Controllers and User management

Replace:

```php
$user->roles()->sync($request->roles);
```

With:

```php
$user->syncRoles($request->roles);
```

Replace:

```php
$user->roles()->attach($roleId);
```

With:

```php
$user->assignRole($roleNameOrId);
```

---

## 7. Update Blade directives

Replace custom loops with Spatie’s helpers:

```blade
@role('admin')
   <p>You are an admin</p>
@endrole

@can('edit articles')
   <p>You can edit articles</p>
@endcan
```

---

## 8. Refactor middleware

Remove custom role-checking middleware. Use Spatie’s middleware instead:

```php
Route::group(['middleware' => ['role:admin']], function() {
    // admin routes
});
```

Or for permissions:

```php
Route::group(['middleware' => ['permission:edit articles']], function() {
    // routes requiring permission
});
```

---

## 9. Clean up old code

* Remove your old `Role` model if it only supported the pivot. Use `Spatie\Permission\Models\Role` instead.
* Delete the `role_user` pivot migration.
* Remove your custom `hasRole` method.
* Remove the `roles()` relationship in `User`.

---

## Summary of Changes

**New Step Added**:

* Rename `roles` table to `legacy_roles` before installing Spatie. This avoids conflicts and keeps old data safe.

**Remove**:

* Custom `roles()` relationship.
* Custom `hasRole()` function.
* `role_user` pivot migration/table.
* Custom role-checking middleware.

**Refactor**:

* `$user->roles()->sync(...)` → `$user->syncRoles(...)`
* `$user->roles()->attach(...)` → `$user->assignRole(...)`
* `$user->roles()->pluck('name')` → `$user->getRoleNames()`
* Blade checks to use `@role` and `@can`.

**Keep**:

* Policies that already use `$user->hasRole()` since the method name is the same in Spatie.

---
