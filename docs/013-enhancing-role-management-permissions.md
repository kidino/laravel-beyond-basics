# 013 Enhancing Role Management: Assigning Permissions to Roles 

In this tutorial, you will learn how to enhance your existing Role management UI to include permission assignment. This will allow administrators to define what permissions each role has, creating a flexible and dynamic authorization system.

---

## What We Are Building

We will enhance the existing Role management module to include permission assignment functionality:

1. **Enhanced Role Creation Form**: When creating a new role, administrators can select which permissions to assign to that role.
2. **Enhanced Role Edit Form**: When editing an existing role, administrators can see currently assigned permissions and modify them.
3. **Permission Display**: Both forms will display available permissions grouped by their prefix (e.g., user permissions, post permissions) for better organization.
4. **Dynamic Permission Sync**: The system will properly sync permissions when roles are created or updated.

This enhancement bridges the gap between roles and permissions, allowing you to define what each role can do in your application through the UI rather than in code.

---

## Understanding the Role-Permission Relationship

With Spatie Laravel Permission, roles and permissions have a many-to-many relationship:
- A role can have multiple permissions
- A permission can be assigned to multiple roles
- Users inherit permissions from their assigned roles

By enhancing the Role UI to manage permissions, administrators can:
- Create new roles with specific permission sets
- Modify existing roles to add or remove permissions
- Easily see what each role is allowed to do

---

## Prerequisites

- You have completed the Permission UI tutorial (document 012)
- Your existing Role management module is working
- You have permissions created in your system to assign to roles

---

## Implementation Overview

We will modify the existing Role controller and views to:

1. **Update RoleController**: Modify the `create`, `edit`, `store`, and `update` methods to handle permission assignment
2. **Enhance Role Forms**: Add permission selection to both create and edit forms
3. **Group Permissions**: Display permissions grouped by prefix for better organization
4. **Sync Permissions**: Properly sync role permissions when forms are submitted

---

In the following sections, we'll implement each enhancement step by step, ensuring your Role management system becomes a complete tool for managing both roles and their associated permissions.

---

## 1. Update the RoleController

First, we need to modify the existing `RoleController` to handle permissions. Update `app/Http/Controllers/Admin/RoleController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role; // CHANGED: Now using Spatie's Role model instead of App\Models\Role

class RoleController extends Controller
{
    public function index()
    {
        // ENHANCED: Added ->with('permissions') to load related permissions in one query
        $roles = Role::with('permissions')->orderBy('id')->paginate(10);
        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        // NEW: Load all permissions to display in the form
        $permissions = Permission::orderBy('name')->get();
        
        // NEW: Group permissions by prefix (before the dot) for better organization
        // e.g., "users.create" and "users.edit" will be grouped under "users"
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return $parts[0] ?? 'Other';
        });
        
        // CHANGED: Now passing $groupedPermissions instead of no data
        return view('admin.roles.create', compact('groupedPermissions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array', // NEW: Validate permissions array
        ]);

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web', // NEW: Spatie requires guard_name
        ]);

        // NEW: Sync permissions to the role using Spatie's syncPermissions method
        // This method will remove old permissions and add new ones
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function edit($id)
    {
        // ENHANCED: Load role with its current permissions
        $role = Role::with('permissions')->findOrFail($id);
        
        // NEW: Load all permissions to display in the form
        $permissions = Permission::orderBy('name')->get();
        
        // NEW: Group permissions by prefix for organized display
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return $parts[0] ?? 'Other';
        });
        
        // CHANGED: Now passing both $role and $groupedPermissions
        return view('admin.roles.edit', compact('role', 'groupedPermissions'));
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array', // NEW: Validate permissions array
        ]);

        $role->update([
            'name' => $request->name,
        ]);

        // NEW: Sync permissions using Spatie's syncPermissions method
        // Using ?? [] ensures we pass an empty array if no permissions selected
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        
        // NEW: Remove all permissions from the role before deleting
        // This ensures clean deletion and prevents orphaned relationships
        $role->revokePermissionTo($role->permissions);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
```

**Key Changes from Original Role Controller:**

1. **Import Change**: `App\Models\Role` → `Spatie\Permission\Models\Role`
2. **Permission Loading**: All methods now load and handle permissions
3. **Permission Grouping**: Permissions are grouped by resource type for better UX
4. **Spatie Methods**: Using `syncPermissions()` and `revokePermissionTo()` 
5. **Eager Loading**: Using `with('permissions')` to prevent N+1 queries
6. **Guard Name**: Added required `guard_name` field for Spatie compatibility

**What Was Removed:**
- Simple role creation without permission consideration
- Basic views that didn't handle permission assignment
- Custom role-user relationship handling (now handled by Spatie)

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        
        // Remove all permissions from the role before deleting
        $role->revokePermissionTo($role->permissions);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
```

---

## 2. Update the Role Index View

Modify `resources/views/admin/roles/index.blade.php` to display assigned permissions:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ {{ __('Roles') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 flex justify-end">
                        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                            {{ __('Add Role') }}
                        </a>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success mb-4">{{ session('success') }}</div>
                    @endif

                    <table class="table w-full border">
                        <thead>
                            <tr class="bg-gray-200">
                                <th>{{ __('ID') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Permissions') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td>{{ $role->id }}</td>
                                    <td>{{ $role->name }}</td>
                                    <td>
                                        @if($role->permissions->count() > 0)
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($role->permissions as $permission)
                                                    <span class="badge badge-outline badge-sm">{{ $permission->name }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-400">No permissions</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                                        <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-error" onclick="return confirm('Delete this role?')">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4">
                        {{ $roles->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 3. Update the Role Create View

Modify `resources/views/admin/roles/create.blade.php` to include permission selection:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.roles.index') }}">{{ __('Roles') }}</a> ⟫ {{ __('Add Role') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.roles.store') }}">
                        @csrf
                        <div class="mb-6">
                            <label class="block font-medium mb-1" for="name">{{ __('Role Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-6">
                            <label class="block font-medium mb-3">{{ __('Assign Permissions') }}</label>
                            
                            @foreach($groupedPermissions as $group => $permissions)
                                <div class="mb-4">
                                    <h4 class="font-semibold text-lg mb-2 capitalize">{{ $group }} Permissions</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                        @foreach($permissions as $permission)
                                            <label class="inline-flex items-center">
                                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="checkbox checkbox-sm mr-2">
                                                <span class="text-sm">{{ $permission->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            
                            @error('permissions')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Add Role') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 4. Update the Role Edit View

Modify `resources/views/admin/roles/edit.blade.php` to include permission editing:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.roles.index') }}">{{ __('Roles') }}</a> ⟫ {{ __('Edit Role') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.roles.update', $role->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-6">
                            <label class="block font-medium mb-1" for="name">{{ __('Role Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name', $role->name) }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-6">
                            <label class="block font-medium mb-3">{{ __('Assign Permissions') }}</label>
                            
                            @foreach($groupedPermissions as $group => $permissions)
                                <div class="mb-4">
                                    <h4 class="font-semibold text-lg mb-2 capitalize">{{ $group }} Permissions</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                        @foreach($permissions as $permission)
                                            <label class="inline-flex items-center">
                                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="checkbox checkbox-sm mr-2" {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }}>
                                                <span class="text-sm">{{ $permission->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            
                            @error('permissions')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Update Role') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 5. Testing Your Enhanced Role Management

After implementing these changes, you'll be able to:

1. **Create roles with permissions**: When adding a new role, select which permissions it should have.
2. **View role permissions**: The roles index page will show which permissions each role has.
3. **Edit role permissions**: Modify existing roles to add or remove permissions.
4. **Organized permission selection**: Permissions are grouped by prefix for easier management.

Your Role management system now provides complete control over what each role can do in your application, making your authorization system fully dynamic and manageable through the UI.
