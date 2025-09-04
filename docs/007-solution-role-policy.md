# 007 Solution: Applying Policies to the Role Module

This document provides a step-by-step solution to the exercise in 006, demonstrating how to implement and enforce policies for the Role module.

---

## 1. Create the RolePolicy

Generate the policy:

```bash
php artisan make:policy RolePolicy --model=Role
```

---

## 2. Implement Policy Rules

Edit `app/Policies/RolePolicy.php` as follows:

```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Admin') || $user->hasRole('Manager');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasRole('Admin') || $user->hasRole('Manager');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Admin');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->hasRole('Admin');
    }

    public function delete(User $user, Role $role): bool
    {
        // Bonus: Prevent deleting the default "Admin" role
        if ($role->name === 'Admin') {
            return false;
        }
        return $user->hasRole('Admin');
    }
}
```

---

## 3. Apply Policy in RoleController

In `app/Http/Controllers/Admin/RoleController.php`, add authorization checks:

```php
public function index()
{
    $this->authorize('viewAny', Role::class);
    // ...existing code...
}

public function create()
{
    $this->authorize('create', Role::class);
    // ...existing code...
}

public function store(Request $request)
{
    $this->authorize('create', Role::class);
    // ...existing code...
}

public function edit($id)
{
    $role = Role::findOrFail($id);
    $this->authorize('update', $role);
    // ...existing code...
}

public function update(Request $request, $id)
{
    $role = Role::findOrFail($id);
    $this->authorize('update', $role);
    // ...existing code...
}

public function destroy($id)
{
    $role = Role::findOrFail($id);
    $this->authorize('delete', $role);
    // ...existing code...
}
```

---

## 4. Update the UI

In your navigation and views, use the `@can` directive:

```blade
@can('viewAny', App\Models\Role::class)
    <li>
        <a href="{{ route('admin.roles.index') }}">Roles</a>
    </li>
@endcan
```

---

## 5. Test the Policy

- Log in as different users and verify permissions.
- Confirm that only Admins can create, update, or delete roles, and that Managers can only view.
- Ensure the "Admin" role cannot be deleted by anyone.

---

By following these steps, you have implemented robust, role-based access control for the Role module using Laravel policies.
