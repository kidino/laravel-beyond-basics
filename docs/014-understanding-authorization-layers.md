# 014 Understanding Authorization Layers in Laravel

In this tutorial, you will learn about the different authorization approaches available in Laravel and understand when to use each one. We'll analyze the current state of our application and identify areas that need better security implementation.

---

## What We Are Learning

Authorization in Laravel can be implemented at multiple layers, each serving different purposes:

1. **Route Middleware**: Protecting entire route groups
2. **Controller Authorization**: Using `$this->authorize()` in controllers
3. **Policies**: Defining authorization logic for specific models
4. **Gates**: Simple closures for authorization logic
5. **Manual Permission Checks**: Direct permission/role checking in code

Understanding when and how to use each approach is crucial for building secure applications.

---

## Current State Analysis

Let's examine our current application's authorization implementation:

### ✅ Good Examples (UserController)

Our `UserController` demonstrates proper authorization:

```php
public function index()
{
    $this->authorize('viewAny', User::class);  // Using policy
    $users = User::with('roles')->orderBy('id')->paginate(10);
    return view('admin.users.index', compact('users'));
}

public function create()
{
    $this->authorize('create', User::class);   // Using policy
    $roles = Role::orderBy('name')->get();
    return view('admin.users.create', compact('roles'));
}
```

**Why this is good:**
- Uses Laravel's built-in authorization system
- Leverages policies for model-specific logic
- Consistent approach across all methods
- Easy to test and maintain

### ❌ Security Gaps (RoleController & PermissionController)

Our admin controllers for roles and permissions have **no authorization**:

```php
public function index()
{
    // PROBLEM: Anyone authenticated can view roles
    $roles = Role::with('permissions')->orderBy('id')->paginate(10);
    return view('admin.roles.index', compact('roles'));
}

public function create()
{
    // PROBLEM: Anyone authenticated can create roles
    $groupedPermissions = $this->getGroupedPermissions();
    return view('admin.roles.create', compact('groupedPermissions'));
}
```

**Problems with this:**
- Any authenticated user can manage roles and permissions
- No granular control over who can perform admin functions
- Security risk: users could grant themselves admin privileges

---

## Authorization Methods Comparison

### 1. Route Middleware

**Best for:** Protecting entire route groups or sections

```php
// Protect all admin routes
Route::prefix('admin')->middleware(['auth', 'permission:admin.access'])->group(function () {
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
});
```

**Pros:**
- Simple and effective for broad protection
- Applied automatically to all routes in group
- Easy to understand and maintain

**Cons:**
- Less granular control
- Same permission for all actions in the group

### 2. Controller Authorization (What UserController uses)

**Best for:** Action-specific authorization with model context

```php
public function edit($id)
{
    $user = User::findOrFail($id);
    $this->authorize('update', $user);  // Pass the specific model instance
    // ... rest of method
}
```

**Pros:**
- Very granular control per action
- Can pass model instances for context-aware authorization
- Integrates seamlessly with policies
- Laravel handles HTTP 403 responses automatically

**Cons:**
- Must remember to add to each method
- More verbose than middleware

### 3. Policies (What UserPolicy demonstrates)

**Best for:** Complex, model-specific authorization logic

```php
class UserPolicy
{
    public function update(User $authUser, User $user): bool
    {
        // Admins can edit anyone
        if ($authUser->hasRole('Admin')) {
            return true;
        }
        
        // Users can edit themselves
        return $authUser->id === $user->id;
    }
}
```

**Pros:**
- Clean separation of authorization logic
- Easy to test in isolation
- Supports complex business rules
- Automatic model binding

**Cons:**
- Requires separate policy classes
- Can become complex for simple checks

### 4. Gates

**Best for:** Simple, application-wide authorization checks

```php
Gate::define('admin.access', function (User $user) {
    return $user->hasRole('Admin');
});

// Usage
if (Gate::allows('admin.access')) {
    // Show admin menu
}
```

**Pros:**
- Simple for basic checks
- Easy to define inline
- Good for application-wide permissions

**Cons:**
- Not model-specific
- Can become cluttered if overused

### 5. Manual Permission Checks

**Best for:** Custom logic or view-level checks

```php
// In controller
if (!auth()->user()->hasPermissionTo('users.create')) {
    abort(403);
}

// In Blade template
@can('users.create')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">Add User</a>
@endcan
```

**Pros:**
- Maximum flexibility
- Can be used anywhere in application
- Good for conditional UI elements

**Cons:**
- Easy to forget or implement inconsistently
- More manual work
- Harder to test comprehensively

---

## Recommended Authorization Strategy

Based on our application's needs, here's the recommended approach:

### 1. Route-Level Protection
```php
// Broad protection for admin section
Route::prefix('admin')->middleware(['auth', 'role:Admin|Manager'])->group(function () {
    // All admin routes
});
```

### 2. Controller-Level Authorization
```php
// Granular permissions for specific actions
public function store(Request $request)
{
    $this->authorize('users.create');  // Specific permission
    // ... rest of method
}
```

### 3. Policy-Based Logic
```php
// Complex business rules in policies
public function update(User $authUser, User $targetUser): bool
{
    return $authUser->hasPermissionTo('users.edit') || 
           ($authUser->hasPermissionTo('users.edit.own') && $authUser->id === $targetUser->id);
}
```

### 4. View-Level Checks
```php
// Conditional UI elements
@can('users.create')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">Add User</a>
@endcan
```

---

## Current Security Issues

### Critical Issues to Address

1. **Unprotected Admin Functions**
   - Anyone can create/edit/delete roles
   - Anyone can create/edit/delete permissions
   - Users could grant themselves admin access

2. **Inconsistent Authorization**
   - Users module uses policies
   - Roles/Permissions modules have no protection
   - Mixed security approaches

3. **Missing Permission Checks**
   - No granular permissions for admin functions
   - No way to limit what admins can do

### Impact Assessment

**High Risk:**
- Role/Permission management (could lead to privilege escalation)
- User management (partially protected but inconsistent)

**Medium Risk:**
- Admin navigation (shows links users can't use)
- Inconsistent user experience

---

## Next Steps

In the next tutorial (015), we will:

1. **Create authorization policies** for Role and Permission models
2. **Add controller authorization** to Role and Permission controllers
3. **Implement granular permissions** for admin functions
4. **Update navigation** to respect permissions
5. **Test the authorization** to ensure it works correctly

This will create a consistent, secure authorization system throughout the admin interface.

---

## Key Takeaways

1. **Multiple authorization layers** serve different purposes
2. **Consistency is crucial** - choose an approach and stick to it
3. **Defense in depth** - use multiple layers for critical functions
4. **User experience matters** - hide UI elements users can't use
5. **Security gaps** in admin functions are high-risk vulnerabilities

Understanding these concepts is essential before implementing specific authorization rules in the next tutorial.
