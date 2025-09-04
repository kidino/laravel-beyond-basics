
# 003 Building User Management UI

> **Note on User-Role Relationship:**
>
> This project establishes a many-to-many relationship between the `User` and `Role` models using a pivot table named `role_user`.
>
> **User model:**
> ```php
> public function roles()
> {
>     return $this->belongsToMany(Role::class);
> }
> ```
>
> **Role model:**
> ```php
> public function users()
> {
>     return $this->belongsToMany(User::class);
> }
> ```
>
> The `role_user` pivot table links users and roles, allowing each user to have multiple roles and each role to be assigned to multiple users. You can access a user's roles with `$user->roles` and a role's users with `$role->users`.

In this tutorial, you will learn how to build a full CRUD (Create, Read, Update, Delete) interface for managing users in Laravel. The UI will use DaisyUI components and follow the design/layout style used in the artists and roles modules.

> **Prerequisites:**
> - The `users` table and `User` model already exist in the project.
> - You have completed the project setup as described in the previous tutorials.

---

## 1. Make the Files

We will use the namespace `App\Http\Controllers\Admin\UserController` for the User management controller and store the views in `resources/views/admin/users/`.

Generate the controller and views:

```bash
php artisan make:controller Admin/UserController --resource
```

Create the following Blade files:

- `resources/views/admin/users/index.blade.php` — List all users
- `resources/views/admin/users/create.blade.php` — Form to create a new user
- `resources/views/admin/users/edit.blade.php` — Form to edit an existing user

Add resourceful routes for User management in `routes/web.php`:

```php
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
});
```

---


## 2. Listing View

### Controller Method

```php
public function index()
{
    $users = User::with('roles')->orderBy('id')->paginate(10);
    return view('admin.users.index', compact('users'));
}
```

### Blade View (`resources/views/admin/users/index.blade.php`)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ {{ __('Users') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 flex justify-end">
                        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                            {{ __('Add User') }}
                        </a>
                    </div>
                    <table class="table w-full border">
                        <thead>
                            <tr class="bg-gray-200">
                                <th>{{ __('ID') }}</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Roles') }}</th>
                                <th>{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td>{{ $user->id }}</td>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @foreach ($user->roles as $role)
                                            <span class="badge badge-outline mr-1">{{ $role->name }}</span>
                                        @endforeach
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                                        <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-error" onclick="return confirm('Delete this user?')">{{ __('Delete') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---


## 3. Edit

### Controller Method

```php
public function edit($id)
{
    $user = User::with('roles')->findOrFail($id);
    $roles = Role::orderBy('name')->get();
    return view('admin.users.edit', compact('user', 'roles'));
}

public function update(Request $request, $id)
{
    $user = User::findOrFail($id);
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $user->id,
        'password' => 'nullable|string|min:6|confirmed',
        'roles' => 'array',
    ]);
    $user->name = $request->name;
    $user->email = $request->email;
    if ($request->filled('password')) {
        $user->password = Hash::make($request->password);
    }
    $user->save();
    $user->roles()->sync($request->roles ?? []);
    return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
}
```

### Blade View (`resources/views/admin/users/edit.blade.php`)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.users.index') }}">{{ __('Users') }}</a> ⟫ {{ __('Edit User') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="email">{{ __('Email') }}</label>
                            <input type="email" name="email" id="email" class="input input-bordered w-full" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="password">{{ __('Password') }}</label>
                            <input type="password" name="password" id="password" class="input input-bordered w-full">
                            <span class="text-sm text-gray-500">{{ __('Leave blank to keep current password') }}</span>
                            @error('password')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1">{{ __('Assign Roles') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($roles as $role)
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="checkbox checkbox-sm mr-2" {{ $user->roles->contains($role->id) ? 'checked' : '' }}>
                                        <span>{{ $role->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('roles')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Update User') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---


## 4. Add

### Controller Method

```php
public function create()
{
    $roles = Role::orderBy('name')->get();
    return view('admin.users.create', compact('roles'));
}

public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:6|confirmed',
        'roles' => 'array',
    ]);
    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
    ]);
    $user->roles()->sync($request->roles ?? []);
    return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
}
```

### Blade View (`resources/views/admin/users/create.blade.php`)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.users.index') }}">{{ __('Users') }}</a> ⟫ {{ __('Add User') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="email">{{ __('Email') }}</label>
                            <input type="email" name="email" id="email" class="input input-bordered w-full" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="password">{{ __('Password') }}</label>
                            <input type="password" name="password" id="password" class="input input-bordered w-full" required>
                            @error('password')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="password_confirmation">{{ __('Confirm Password') }}</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="input input-bordered w-full" required>
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1">{{ __('Assign Roles') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($roles as $role)
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="checkbox checkbox-sm mr-2">
                                        <span>{{ $role->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('roles')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Add User') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---


## 5. Delete

### Controller Method

```php
public function destroy($id)
{
    $user = User::findOrFail($id);
    $user->roles()->detach();
    $user->delete();
    return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
}
```

The delete action is triggered from the listing view using a form with the `DELETE` method:

```blade
<form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-error" onclick="return confirm('Delete this user?')">{{ __('Delete') }}</button>
</form>
```

---

## 6. Add User to Navigation Menu (Final Step)

To make the User management UI accessible, add a link to the User listing page in your navigation menu. Open `resources/views/layouts/navigation.blade.php` and add a new menu item:

```blade
<x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
    {{ __('Users') }}
</x-nav-link>
```

For the responsive (mobile) navigation menu, add a similar link:

```blade
<x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
    {{ __('Users') }}
</x-responsive-nav-link>
```

Place these links where you want them to appear in the navigation.
