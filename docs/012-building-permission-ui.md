# 012 Building Permission Management UI

In this tutorial, you will learn how to build a Permission management interface that allows administrators to create and view permissions in your Laravel application using Spatie Laravel Permission. This UI will help you manage the fine-grained access control that powers your application's authorization system.

---

## What We Are Building

We will create a Permission management module that includes:

1. **Permission Listing**: A view that displays all permissions grouped by their prefix (e.g., "user.create" and "user.edit" will be grouped under "user").
2. **Permission Creation**: A form to create new permissions with a simple name field.
3. **Navigation Integration**: Add the Permission menu to your existing admin navigation.
4. **Route Structure**: Follow the same pattern as Users and Roles with `admin.permissions.*` routes.

This will give you a complete interface to manage permissions dynamically, making it easy to add new permissions without touching code or database seeders.

---

## Understanding Permission Organization

In this tutorial, permissions will be organized by their prefix. For example:
- `user.create`, `user.edit`, `user.delete` will be grouped under "User"
- `role.create`, `role.edit` will be grouped under "Role"
- `post.publish`, `post.archive` will be grouped under "Post"

This grouping makes it easier to understand and manage related permissions in your UI.

---

## Prerequisites

- You have completed the Spatie Laravel Permission installation and setup.
- Your User model is using the `HasRoles` trait.
- You have existing User and Role management modules for reference.

---

## 1. Create the Controller and Routes

First, we'll create the controller for managing permissions:

```bash
php artisan make:controller Admin/PermissionController --resource
```

Add the routes to `routes/web.php`:

```php
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // ...existing routes...
    Route::resource('permissions', App\Http\Controllers\Admin\PermissionController::class)->only(['index', 'create', 'store']);
});
```

---

## 2. Implement the Controller Methods

In `app/Http/Controllers/Admin/PermissionController.php`, implement the methods for listing and creating permissions:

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
        $permissions = Permission::orderBy('name')->get();
        
        // Group permissions by prefix (before the dot)
        $groupedPermissions = $permissions->groupBy(function ($permission) {
            $parts = explode('.', $permission->name);
            return $parts[0] ?? 'Other';
        });
        
        return view('admin.permissions.index', compact('groupedPermissions'));
    }

    public function create()
    {
        return view('admin.permissions.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
        ]);

        Permission::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        return redirect()->route('admin.permissions.index')->with('success', 'Permission created successfully.');
    }
}
```

---

## 3. Create the Views

Create the following Blade templates:

### Index View (`resources/views/admin/permissions/index.blade.php`)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ {{ __('Permissions') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 flex justify-end">
                        <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary">
                            {{ __('Add Permission') }}
                        </a>
                    </div>

                    @foreach($groupedPermissions as $group => $permissions)
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-3 capitalize">{{ $group }} Permissions</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($permissions as $permission)
                                    <div class="card card-compact bg-base-100 shadow">
                                        <div class="card-body">
                                            <h4 class="card-title text-sm">{{ $permission->name }}</h4>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if($groupedPermissions->isEmpty())
                        <div class="text-center py-8">
                            <p class="text-gray-500">No permissions found.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### Create View (`resources/views/admin/permissions/create.blade.php`)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.permissions.index') }}">{{ __('Permissions') }}</a> ⟫ {{ __('Add Permission') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.permissions.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Permission Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name') }}" placeholder="e.g., user.create, post.edit" required>
                            <div class="text-sm text-gray-500 mt-1">
                                Use dot notation (e.g., user.create, role.edit) for better organization.
                            </div>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Add Permission') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## 4. Update Navigation

Add the Permission menu item to your navigation in `resources/views/layouts/navigation.blade.php`:

```blade
<!-- Add this alongside your existing Users and Roles menu items in the desktop navigation -->
<x-nav-link :href="route('admin.permissions.index')" :active="request()->routeIs('admin.permissions.*')">
    {{ __('Permissions') }}
</x-nav-link>

<!-- For responsive navigation (mobile menu), add: -->
<x-responsive-nav-link :href="route('admin.permissions.index')" :active="request()->routeIs('admin.permissions.*')">
    {{ __('Permissions') }}
</x-responsive-nav-link>
```

---

## 5. Testing Your Permission UI

After implementing the Permission UI, you'll be able to:
- View all permissions organized by their functionality
- Create new permissions with descriptive names
- Navigate seamlessly between Users, Roles, and Permissions management

---

In the next sections, we'll implement each component step by step, ensuring your Permission management interface integrates smoothly with your existing admin tools.
