# 011 Introduction to Using Spatie Laravel Permission

## Introduction

Spatie Laravel Permission is a powerful package that brings flexible, database-driven roles and permissions to your Laravel application. With Spatie, you can assign multiple roles and permissions to users, manage them dynamically, and check for access throughout your code and Blade views. This package is widely adopted in the Laravel ecosystem for its simplicity and extensibility.


## Best Practice: Assign Permissions to Roles, Assign Roles to Users, Check Permissions in Code

The recommended approach with Spatie Laravel Permission is:

- **Assign permissions to roles.**
- **Assign roles to users.**
- **In your code, always check for permissions** (e.g., `$user->can('edit articles')`).

This way, users inherit permissions from their roles, and your authorization logic remains simple and maintainable. If you need to make exceptions (e.g., a user needs extra permissions not covered by their roles), you can assign permissions directly to that user. The `$user->can()` method checks both direct and role-based permissions, so you do not need to change your code to support exceptions.

**Summary:**
- Manage most permissions through roles for easier updates and clarity.
- Use direct user permissions only for special cases.
- Always check permissions in your business logic and UI for the most flexible and secure access control.

## Getting Started After Installation

Once you have installed and migrated Spatie Laravel Permission, you can:

1. **Assign Roles and Permissions to Users**
   - Use methods like `$user->assignRole('Admin')` or `$user->givePermissionTo('edit articles')`.
2. **Check Roles and Permissions**
   - In controllers or policies: `$user->hasRole('Admin')`, `$user->can('edit articles')`.
   - In Blade: `@role('Admin') ... @endrole`, `@can('edit articles') ... @endcan`.
3. **Sync and Remove Roles/Permissions**
   - `$user->syncRoles(['Admin', 'Editor'])`
   - `$user->removeRole('Editor')`
   - `$user->revokePermissionTo('edit articles')`
4. **Assign Permissions to Roles**
   - `$role = Role::findByName('Editor');`
   - `$role->givePermissionTo('edit articles')`

---

## Example Usage

```php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

// Assign a role to a user
$user->assignRole('Admin');

// Give a permission to a user
$user->givePermissionTo('edit articles');

// Assign a permission to a role
$role = Role::findByName('Editor');
$role->givePermissionTo('edit articles');

// Check in code
if ($user->hasRole('Admin')) { /* ... */ }
if ($user->can('edit articles')) { /* ... */ }
```

---

## Blade Directives

```blade
@role('Admin')
    <p>You are an admin.</p>
@endrole

@can('edit articles')
    <p>You can edit articles.</p>
@endcan
```

---

With Spatie Laravel Permission, you can now build robust, dynamic access control for your application, going beyond static policies and gates.

## Permission Naming Conventions

It is recommended to use a clear, consistent naming convention for permissions. The most common approach is to use dot notation to describe the resource and the action, such as:

- user.create
- user.edit
- user.delete
- post.publish
- invoice.view

This makes permissions easy to group, filter, and manage in your UI. For larger applications, you can further prefix permissions by module or feature (e.g., admin.user.create). Consistent naming helps avoid collisions and keeps your permission system organized.

---

## When to Check for Roles vs. Permissions

**Roles** are best used for broad access control and grouping users by responsibility (e.g., Admin, Editor, Manager). Check for roles when you want to grant or restrict access to entire sections or features of your application:

- Example: Only users with the 'Admin' role can access the admin dashboard.
- Example: Show or hide menu items based on user roles.

**Permissions** are best for fine-grained, action-specific access control (e.g., 'edit articles', 'publish post'). Check for permissions when you want to control access to specific actions, regardless of the user's role:

- Example: Only users with the 'edit articles' permission can see the edit button or submit changes.
- Example: Allow both 'Admin' and 'Editor' roles to edit, but only 'Admin' can delete.

**Best Practice:**
- Use roles for high-level grouping and navigation.
- Use permissions for actual business logic and action checks.
- Assign permissions to roles, and assign roles to users. This way, you can change what a role can do without updating every user.

**In summary:**
- Check roles for "who is this user?"
- Check permissions for "can this user do this specific thing?"