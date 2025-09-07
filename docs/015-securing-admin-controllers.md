# 015 Securing Admin Controllers with Permissions

In this tutorial, you will learn how to properly secure the Role and Permission controllers using Spatie Permission. We'll implement consistent authorization across all admin functions and create a secure, granular permission system.

---

## What We Are Building

We will transform our currently unprotected admin controllers into a secure system with:

1. **Granular Permissions**: Specific permissions for each admin action
2. **Controller Authorization**: Consistent `$this->authorize()` calls
3. **Policy Classes**: Clean authorization logic for Role and Permission models
4. **Protected Navigation**: Menu items that respect permissions
5. **Comprehensive Security**: No unprotected admin functions

---

## Understanding the Security Requirements

### Current Problems
- **RoleController**: No authorization checks
- **PermissionController**: No authorization checks  
- **Navigation**: Shows links to everyone
- **Risk**: Any authenticated user can modify roles/permissions

### Target Permissions Structure
```
users.index      - View users list
users.create     - Create new users
users.edit       - Edit existing users
users.delete     - Delete users

roles.index      - View roles list
roles.create     - Create new roles
roles.edit       - Edit existing roles
roles.delete     - Delete roles

permissions.index    - View permissions list
permissions.create   - Create new permissions
permissions.edit     - Edit existing permissions
permissions.delete   - Delete permissions
```

---

## Implementation Steps

### Step 1: Create Required Permissions via UI

Instead of using a seeder, we'll create the permissions through the Permission management UI we built earlier. This gives students hands-on experience with the system they've created.

**Navigate to the Permission Management page** and create the following permissions one by one:

| Permission Name | Description |
|----------------|-------------|
| `users.index` | View users list |
| `users.create` | Create new users |
| `users.edit` | Edit existing users |
| `users.delete` | Delete users |
| `roles.index` | View roles list |
| `roles.create` | Create new roles |
| `roles.edit` | Edit existing roles |
| `roles.delete` | Delete roles |
| `permissions.index` | View permissions list |
| `permissions.create` | Create new permissions |
| `permissions.edit` | Edit existing permissions |
| `permissions.delete` | Delete permissions |

**Steps to create permissions:**
1. Go to `/admin/permissions`
2. Click "Add Permission"
3. Enter each permission name exactly as shown above
4. Save each permission

### Step 2: Assign Permissions to Roles

After creating all permissions, assign them to the appropriate roles using the Role management UI:

| Role | Permissions |
|------|------------|
| **Admin** | All permissions:<br>• `users.index`, `users.create`, `users.edit`, `users.delete`<br>• `roles.index`, `roles.create`, `roles.edit`, `roles.delete`<br>• `permissions.index`, `permissions.create`, `permissions.edit`, `permissions.delete` |
| **Manager** | Limited permissions:<br>• `users.index`, `users.create`, `users.edit`<br>• `roles.index`<br>• `permissions.index` |

**Steps to assign permissions:**
1. Go to `/admin/roles`
2. Click "Edit" on the Admin role
3. Check all permission checkboxes
4. Save the role
5. Click "Edit" on the Manager role
6. Check only the permissions listed for Manager above
7. Save the role

### Step 3: Create Role Policy

Create `app/Policies/RolePolicy.php`:

```php
<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('admin.roles.index');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('admin.roles.index');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('admin.roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('admin.roles.edit');
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('admin.roles.delete');
    }
}
```

### Step 3: Create Permission Policy

Create `app/Policies/PermissionPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('permissions.index');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('permissions.index');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('permissions.create');
    }

    public function update(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('permissions.edit');
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('permissions.delete');
    }
}
```

**Note:** In Laravel 11, policies are automatically discovered when they follow the naming convention (`ModelPolicy` in the `app/Policies` directory), so we don't need to manually register them in `AppServiceProvider`.

### Step 5: Update UserPolicy for New Permission Names

Since we're changing from role-based to permission-based authorization, update `app/Policies/UserPolicy.php`:

```php
<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->hasPermissionTo('users.index');
    }

    public function view(User $authUser, User $user): bool
    {
        return $authUser->hasPermissionTo('users.index');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasPermissionTo('users.create');
    }

    public function update(User $authUser, User $user): bool
    {
        // Admins can edit anyone
        if ($authUser->hasPermissionTo('users.edit')) {
            return true;
        }

        // Users can edit themselves if they have basic user permissions
        return $authUser->id === $user->id;
    }

    public function delete(User $authUser, User $user): bool
    {
        return $authUser->hasPermissionTo('users.delete');
    }
}
```

### Step 6: Update RoleController with Authorization

Update `app/Http/Controllers/Admin/RoleController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        // NEW: Add authorization check
        $this->authorize('viewAny', Role::class);
        
        $roles = Role::with('permissions')->orderBy('id')->paginate(10);
        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        // NEW: Add authorization check
        $this->authorize('create', Role::class);
        
        $permissions = Permission::orderBy('name')->get();
        
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return $parts[0] ?? 'Other';
        });
        
        return view('admin.roles.create', compact('groupedPermissions'));
    }

    public function store(Request $request)
    {
        // NEW: Add authorization check
        $this->authorize('create', Role::class);
        
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit($id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('update', $role);
        
        $permissions = Permission::orderBy('name')->get();
        
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return $parts[0] ?? 'Other';
        });
        
        return view('admin.roles.edit', compact('role', 'groupedPermissions'));
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('update', $role);
        
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array',
        ]);

        $role->update([
            'name' => $request->name,
        ]);

        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('delete', $role);
        
        $role->revokePermissionTo($role->permissions);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }

    private function getGroupedPermissions()
    {
        $permissions = Permission::all();
        $grouped = [];

        foreach ($permissions as $permission) {
            $parts = explode('.', $permission->name);
            $resource = $parts[0] ?? 'other';
            $grouped[$resource][] = $permission;
        }

        return $grouped;
    }
}
```

### Step 6: Update PermissionController with Authorization

Update `app/Http/Controllers/Admin/PermissionController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index()
    {
        // NEW: Add authorization check
        $this->authorize('viewAny', Permission::class);
        
        $permissions = Permission::orderBy('name')->paginate(10);
        return view('admin.permissions.index', compact('permissions'));
    }

    public function create()
    {
        // NEW: Add authorization check
        $this->authorize('create', Permission::class);
        
        return view('admin.permissions.create');
    }

    public function store(Request $request)
    {
        // NEW: Add authorization check
        $this->authorize('create', Permission::class);
        
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
        ]);

        Permission::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        return redirect()->route('admin.permissions.index')->with('success', 'Permission created successfully.');
    }

    public function edit($id)
    {
        $permission = Permission::findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('update', $permission);
        
        return view('admin.permissions.edit', compact('permission'));
    }

    public function update(Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('update', $permission);
        
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name,' . $permission->id,
        ]);

        $permission->update([
            'name' => $request->name,
        ]);

        return redirect()->route('admin.permissions.index')->with('success', 'Permission updated successfully.');
    }

    public function destroy($id)
    {
        $permission = Permission::findOrFail($id);
        
        // NEW: Add authorization check with model instance
        $this->authorize('delete', $permission);
        
        $permission->delete();

        return redirect()->route('admin.permissions.index')->with('success', 'Permission deleted successfully.');
    }
}
```

---

## Testing the Implementation

### 1. Verify Permissions Are Created

Check that all required permissions exist:
- Go to `/admin/permissions`
- Verify all 12 permissions are created as listed in Step 1

### 2. Verify Role Assignments

Check that roles have the correct permissions:
- Go to `/admin/roles`
- Verify Admin role shows all 12 permissions
- Verify Manager role shows only the 6 permissions specified

### 3. Test Authorization

Try accessing admin functions with different user types:

**With Admin User:**
- Should have access to all admin functions
- All CRUD operations should work

**With Manager User:**
- Can view users, roles, and permissions
- Can create and edit users
- Cannot delete users or modify roles/permissions

**With Regular User:**
- Should receive 403 Forbidden errors
- Cannot access any admin functions

### 4. Verify Permission Checking

Check that each controller method properly validates permissions:

```bash
# Test role management
GET /admin/roles           # Requires: roles.index
GET /admin/roles/create    # Requires: roles.create
POST /admin/roles          # Requires: roles.create
GET /admin/roles/1/edit    # Requires: roles.edit
PUT /admin/roles/1         # Requires: roles.edit
DELETE /admin/roles/1      # Requires: roles.delete

# Test permission management
GET /admin/permissions     # Requires: permissions.index
GET /admin/permissions/create  # Requires: permissions.create
POST /admin/permissions    # Requires: permissions.create

# Test user management
GET /admin/users           # Requires: users.index
GET /admin/users/create    # Requires: users.create
POST /admin/users          # Requires: users.create
```

---

## Key Benefits Achieved

1. **Granular Control**: Specific permissions for each action
2. **Consistent Security**: All admin controllers use the same authorization pattern
3. **Flexible Assignment**: Permissions can be assigned to any role
4. **Clear Separation**: Authorization logic isolated in policies
5. **Automatic Protection**: Laravel handles 403 responses automatically

---

## Next Steps

With this implementation:

1. **Admin functions are secured** with granular permissions
2. **Authorization is consistent** across all controllers
3. **Permissions are flexible** and can be assigned to different roles
4. **Security gaps are closed** in the admin interface

In future tutorials, we can:
- Add middleware-based protection for route groups
- Implement conditional navigation based on permissions
- Extend authorization to business data (Albums, Artists, etc.)
- Add more sophisticated permission hierarchies

The foundation for secure, permission-based authorization is now in place!
