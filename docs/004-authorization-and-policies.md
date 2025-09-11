
# 004 Authorization and Policies in Laravel

Policies in Laravel are about identifying who the user is and what operations they are allowed to perform on specific data. A policy class centralizes the logic that determines whether a user can perform a given action (such as view, create, update, or delete) on a particular model or resource.

In this tutorial, you will learn how to implement authorization in your Laravel application using policies. Authorization ensures that users can only perform actions they are permitted to do, such as editing or deleting resources based on their roles or ownership.

---

## 1. What is Authorization?

Authorization is the process of determining if a user has permission to perform a given action. In Laravel, this is typically handled using Gates and Policies. Policies are classes that organize authorization logic around a particular model or resource.

---


## 2. Creating a Policy

A policy is typically created for a specific Eloquent model. When any operation is performed using that model—whether it targets a specific record (such as update, delete, or view) or the model in general (such as viewAny or create)—the user executing the action can be checked against the policy. This ensures that only authorized users can perform sensitive actions on your application's data.

You can generate a policy for a model using Artisan:

```bash
php artisan make:policy UserPolicy --model=User
```

This command creates a `UserPolicy` class in `app/Policies/` with methods for common actions (view, create, update, delete, etc.).

---


## 3. Registering the Policy

**No Manual Registration Needed (Laravel 11/12+)**

If you follow the standard naming conventions and directory structure, Laravel will automatically discover your policies. For example, if your model is `User` (in `app/Models/User.php`) and your policy is `UserPolicy` (in `app/Policies/UserPolicy.php`), no manual registration is required.

> **Note:**
> Only register policies manually in `AuthServiceProvider` if you use custom names or locations. For most applications, you can skip this step.

If you do need to register a policy manually, add it to the `$policies` array in `app/Providers/AuthServiceProvider.php`:

```php
protected $policies = [
    \App\Models\User::class => \App\Policies\UserPolicy::class,
];
```

---

## 4. Writing Policy Methods

Open `app/Policies/UserPolicy.php` and define your authorization logic. For example, to allow only admins to delete users:

```php
public function delete(User $authUser, User $user)
{
    return $authUser->hasRole('admin');
}
```

You can use your existing role relationship and helper methods here.

---

## 5. Using Policies in Controllers and Views


You can authorize actions in controllers using the `$request->user()->can()` or `$request->user()->cannot()` methods (Laravel 12+):

```php
// In a controller method
if ($request->user()->cannot('delete', $user)) {
    abort(403);
}

// In a Blade view, you can use the @can and @cannot directives directly:
@can('delete', $user)
    <button>Delete</button>
@endcan

@cannot('delete', $user)
    <span>You do not have permission to delete this user.</span>
@endcannot
```

---

## 6. Applying Policies in Routes

You can enforce policies directly in your route definitions using the `can` middleware. This is useful for protecting routes at the HTTP layer, ensuring only authorized users can access certain endpoints.

### Example: Protecting a Resource Route

```php
Route::resource('users', UserController::class)->middleware('can:viewAny,App\\Models\\User');
```

This will ensure that only users who pass the `viewAny` policy for the `User` model can access any of the resource routes.

### Example: Protecting a Single Route

```php
Route::get('users/{user}/edit', [UserController::class, 'edit'])
    ->middleware('can:update,user');
```

This will call the `update` policy method for the given user before allowing access to the route.

You can use the `can` middleware for any policy method, passing the model or resource as the second argument.

---

## 7. Example: Restricting User Deletion to Admins


Update your `UserPolicy` and UserController to restrict deletion:

- In `UserPolicy`, ensure only admins can delete users.
- In the UserController's `destroy` method, use:

```php
if ($request->user()->cannot('delete', $user)) {
    abort(403);
}
```

Now, only users with the admin role can delete other users.

---

## 8. Summary

- Policies centralize authorization logic for models.
- Use policies to restrict actions based on roles or ownership.
- Always check authorization in controllers and views for sensitive actions.

---

Continue to the next tutorial to learn about advanced policy features and custom gates.
