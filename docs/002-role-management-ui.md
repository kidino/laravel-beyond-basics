
# 002 Building Role Management UI

In this tutorial, you will learn how to build a simple Role management interface in Laravel. This will allow you to view, create, edit, and delete roles in the system. We will use DaisyUI components for the UI and follow the design/layout style used in the `resources/views/chinook/artists` views.

> **Prerequisites:**
> - The `roles` table and `Role` model already exist in the project.
> - You have completed the project setup as described in the previous tutorial.

---

## 1. Make the Files

We will use the namespace `App\Http\Controllers\Admin\RoleController` for the Role management controller and store the views in `resources/views/admin/roles/`.

Generate the controller and views:

```bash
php artisan make:controller Admin/RoleController --resource
```

Create the following Blade files:

- `resources/views/admin/roles/index.blade.php` — List all roles
- `resources/views/admin/roles/create.blade.php` — Form to create a new role
- `resources/views/admin/roles/edit.blade.php` — Form to edit an existing role

Add resourceful routes for Role management in `routes/web.php`:

```php
// Role management routes
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('roles', App\Http\Controllers\Admin\RoleController::class);
});
```

---

## 2. Listing View

### View File: `resources/views/admin/roles/index.blade.php`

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
                        <a href="{{ route('roles.create') }}" class="btn btn-primary">
                            {{ __('Add Role') }}
                        </a>
                    </div>
                    <table class="table w-full border">
                        <thead>
                            <tr class="bg-gray-200">
                                <th>{{ __('ID') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td>{{ $role->id }}</td>
                                    <td>{{ $role->name }}</td>
                                    <td>
                                        <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-sm btn-primary">
                                            {{ __('Edit') }}
                                        </a>
                                        <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="inline">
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

### Controller Update: `index()`

```php
use App\Models\Role;

public function index()
{
    $roles = Role::orderBy('id')->paginate(10); // Paginate for table links
    return view('admin.roles.index', compact('roles'));
}
```

This method retrieves all roles from the database (paginated) and passes them to the view for display.

---

## 3. Edit

### Controller Update: `edit()` and `update()`

### View File: `resources/views/admin/roles/edit.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('roles.index') }}">{{ __('Roles') }}</a> ⟫ {{ __('Edit Role') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('roles.update', $role->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Role Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name', $role->name) }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('roles.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Update Role') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### Controller Update: `edit()` and `update()`

Add or update the following methods in your `RoleController`:

```php
use App\Models\Role;
use Illuminate\Http\Request;

public function edit($id)
{
    $role = Role::findOrFail($id);
    return view('admin.roles.edit', compact('role'));
}

public function update(Request $request, $id)
{
    $role = Role::findOrFail($id);
    $request->validate([
        'name' => 'required|string|max:255',
    ]);
    $role->name = $request->name;
    $role->save();
    return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
}
```

These methods allow you to display the edit form and update the role in the database.

---

## 4. Add

### View File: `resources/views/admin/roles/create.blade.php`

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('roles.index') }}">{{ __('Roles') }}</a> ⟫ {{ __('Add Role') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('roles.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Role Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('roles.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Add Role') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

### Controller Update: `create()` and `store()`

Add or update the following methods in your `RoleController`:

```php
use App\Models\Role;
use Illuminate\Http\Request;

public function create()
{
    return view('admin.roles.create');
}

public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:roles,name',
    ]);
    Role::create([
        'name' => $request->name,
    ]);
    return redirect()->route('roles.index')->with('success', 'Role created successfully.');
}
```


---

## 5. Delete

The delete action is handled via a form button in the listing view. Here is the controller method to handle deletion:

### Controller Update: `destroy()`

Add or update the following method in your `RoleController`:

```php
use App\Models\Role;

public function destroy($id)
{
    $role = Role::findOrFail($id);
    $role->delete();
    return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
}
```

This method deletes the specified role from the database and redirects back to the listing page with a success message.

---

## 6. Navigation Menu 

To make the Role management UI accessible, add a link to the Role listing page in your navigation menu. Open `resources/views/layouts/navigation.blade.php` and add a new menu item:

```blade
<x-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
    {{ __('Roles') }}
</x-nav-link>
```

Place this link where you want it to appear in the navigation, such as after other admin or management links.

For the responsive (mobile) navigation menu, add a similar link inside the responsive menu section:

```blade
<x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
    {{ __('Roles') }}
</x-responsive-nav-link>
```

Add this after the other responsive navigation links in the `<div class="pt-2 pb-3 space-y-1">` section of `navigation.blade.php`.