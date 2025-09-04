# 005 Authorization and Policy: Restricting Access to the User Module

In this tutorial, you will learn how to use Laravel Policies to control access to the User management module based on user roles. We will create a policy that enforces the following rules:

- **Admin**: Can perform any action on users (full CRUD)
- **Manager**: Can only view the user list and details (read-only)
- **User**: Can only edit their own record
- **Editor/Guest**: No access to user management

We will use the `hasRole` method on the `User` model to check roles.

---

## 1. Creating the User Policy

Generate a policy for the User model:

```bash
php artisan make:policy UserPolicy --model=User
```

This creates `app/Policies/UserPolicy.php` with stub methods for each action.

---

## 2. Writing Policy Methods

Open `app/Policies/UserPolicy.php` and implement the logic:

```php
public function viewAny(User $authUser)
{
    return $authUser->hasRole('Admin') || $authUser->hasRole('Manager');
}

public function view(User $authUser, User $user)
{
    return $authUser->hasRole('Admin') || $authUser->hasRole('Manager');
}

public function create(User $authUser)
{
    return $authUser->hasRole('Admin');
}

public function update(User $authUser, User $user)
{
    if ($authUser->hasRole('Admin')) {
        return true;
    }
    // User can edit their own record
    return $authUser->hasRole('user') && $authUser->id === $user->id;
}

public function delete(User $authUser, User $user)
{
    return $authUser->hasRole('Admin');
}
```

---

## 3. Using the Policy in UserController

In your `UserController`, authorize actions using the policy:

```php
public function index()
{
    $this->authorize('viewAny', User::class);
    // ...existing code...
}

public function show($id)
{
    $user = User::findOrFail($id);
    $this->authorize('view', $user);
    // ...existing code...
}

public function create()
{
    $this->authorize('create', User::class);
    // ...existing code...
}

public function store(Request $request)
{
    $this->authorize('create', User::class);
    // ...existing code...
}

public function edit($id)
{
    $user = User::findOrFail($id);
    $this->authorize('update', $user);
    // ...existing code...
}

public function update(Request $request, $id)
{
    $user = User::findOrFail($id);
    $this->authorize('update', $user);
    // ...existing code...
}

public function destroy($id)
{
    $user = User::findOrFail($id);
    $this->authorize('delete', $user);
    // ...existing code...
}
```

---

## 4. Hiding or Displaying the User Menu Based on Policy

In your navigation Blade view (e.g., `resources/views/layouts/navigation.blade.php`), use the `@can` directive to show the User menu only to users who are allowed to view users:

```blade
@can('viewAny', App\Models\User::class)
    <li>
        <a href="{{ route('admin.users.index') }}">Users</a>
    </li>
@endcan
```

This ensures that only Admins and Managers see the User menu.

---

## 5. Summary

- Use policies to centralize and enforce access rules for the User module.
- Admins have full access, Managers can only view, Users can edit their own record, others have no access.
- Always use the `hasRole` method for role checks.
- Use the `@can` directive in Blade to hide or show navigation items based on policy.

---

You now have a robust, role-based authorization system for your User management module!
