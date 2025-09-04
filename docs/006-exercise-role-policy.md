# 006 Exercise: Applying Policies to the Role Module

In this exercise, you will practice creating and applying Laravel policies to the Role management module. This will help reinforce your understanding of how policies control access to resources based on user roles and actions.

---

## Exercise Objective

- Create a policy for the `Role` model.
- Restrict actions on roles based on user roles (Admin, Manager, Editor, User, Guest).
- Apply the policy in the `RoleController` and update the UI to respect these permissions.

---

## Step 1: Create the RolePolicy

Generate a policy for the Role model:

```bash
php artisan make:policy RolePolicy --model=Role
```

---

## Step 2: Define Policy Rules

Implement the following rules in `app/Policies/RolePolicy.php`:

- **Admin**: Can perform any action on roles (full CRUD)
- **Manager**: Can view roles but cannot create, update, or delete
- **Editor/User/Guest**: Cannot perform any actions on roles

Use the `hasRole` method on the User model for these checks.

---

## Step 3: Apply Policy in RoleController

Update the `RoleController` to use the policy for all actions (index, create, store, edit, update, destroy). Use the `$this->authorize()` method as shown in previous tutorials.

---

## Step 4: Update the UI

In your navigation and views, use the `@can` directive to show or hide Role management options based on the policy.

Example:

```blade
@can('viewAny', App\Models\Role::class)
    <li>
        <a href="{{ route('admin.roles.index') }}">Roles</a>
    </li>
@endcan
```

---

## Step 5: Test Your Policy

- Log in as different users (Admin, Manager, etc.) and verify that permissions are enforced as expected.
- Try to access restricted actions and confirm that unauthorized users are blocked.

---

## Bonus Challenge

- Add a custom policy method to prevent deleting the default "Admin" role, even for Admin users.

---

By completing this exercise, you will gain hands-on experience with Laravel policies and reinforce your understanding of secure, role-based access control.
