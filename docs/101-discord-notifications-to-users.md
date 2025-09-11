# 101 Sending Discord Notifications to Users

In this tutorial, you will learn how to send notifications to users via Discord when their account data is updated by an administrator. This builds on Tutorial 100 (Discord Account Linking) and demonstrates a practical, real-world notification scenario.

---

## What We Are Building

We will implement a simple Discord notification system with:

1. **Discord Bot Setup**: Create and configure a Discord bot for sending messages
2. **Notification Channel**: Set up Laravel's Discord notification channel  
3. **User Update Notification**: Notify users when admins modify their account data
4. **Admin Integration**: Integrate with the existing UserController
5. **Rich Discord Messages**: Send professional-looking embedded messages

---

## Prerequisites

Before starting this tutorial, make sure you have:
- ✅ Completed Tutorial 100 (Discord Account Linking)
- ✅ Users can successfully link their Discord accounts
- ✅ Discord application credentials in your `.env` file

---

## Part 1: Discord Bot Setup

### 1.1 Create Discord Bot

1. Go to [Discord Developer Portal](https://discord.com/developers/applications)
2. Select your existing application (from Tutorial 100)
3. Navigate to **"Bot"** in the left sidebar
4. Click **"Add Bot"**
5. Under **"Token"**, click **"Reset Token"** and copy the new bot token
6. **Important**: Keep this token secure - it's like a password for your bot

### 1.2 Configure Bot Permissions

Still in the Bot section:
1. Under **"Privileged Gateway Intents"**:
   - ✅ Enable **"Message Content Intent"** (if you plan to read messages)
2. Under **"Bot Permissions"**:
   - ✅ **Send Messages**
   - ✅ **Send Messages in Threads** 
   - ✅ **Embed Links**
   - ✅ **Attach Files**
   - ✅ **Read Message History**

### 1.3 Add Bot Token to Environment

Add the bot token to your `.env` file:

```env
# Discord OAuth (from Tutorial 100)
DISCORD_CLIENT_ID=your_client_id_here
DISCORD_CLIENT_SECRET=your_client_secret_here
DISCORD_REDIRECT_URI="${APP_URL}/auth/discord/callback"

# Discord Bot (new for notifications)
DISCORD_BOT_TOKEN=your_bot_token_here
```

### 1.4 Update Services Configuration

Update your `config/services.php` to include the bot token:

```php
return [
    // ...existing services...

    'discord' => [
        'token' => env('DISCORD_BOT_TOKEN'), // Bot token for notifications
        'client_id' => env('DISCORD_CLIENT_ID'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI'),
    ],
];
```

---

## Part 2: How Discord DM Channels Work

### 2.1 Understanding Discord Private Channels

When sending notifications to Discord users, your bot needs to create a **Direct Message (DM) channel** with each user. Here's how it works:

1. **First Notification**: When you send the first notification to a user, the Discord API automatically creates a DM channel
2. **Channel Caching**: Discord (and the notification package) cache this channel for future messages
3. **No Manual Setup**: You don't need to create channels manually - it happens automatically

### 2.2 Database Field Usage

The `discord_private_channel_id` field in your users table:
- ✅ **Is reserved** for future use or advanced implementations
- ✅ **Can be populated** if you want to store channel IDs manually
- ✅ **Is not required** for basic Discord notifications to work
- ✅ **Stays null initially** - this is perfectly normal and expected

The Laravel Discord notification package handles channel creation internally, so you can send notifications immediately after users link their Discord accounts.

---

## Part 3: Install Discord Notification Channel

### 3.1 Install Laravel Discord Notification Channel

Install the Laravel Discord notification package:

```bash
composer require laravel-notification-channels/discord
```

### 3.2 Publish Configuration (Optional)

If you want to customize the Discord notification settings:

```bash
php artisan vendor:publish --provider="NotificationChannels\Discord\DiscordServiceProvider"
```

This creates `config/discord.php` where you can customize default settings.

---

## Part 4: Create User Update Notification

### 4.1 Create the Notification Class

Let's create a notification that's sent when an admin updates a user's account data:

```bash
php artisan make:notification UserAccountUpdatedNotification
```

Update `app/Notifications/UserAccountUpdatedNotification.php`:

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Discord\DiscordChannel;
use NotificationChannels\Discord\DiscordMessage;

class UserAccountUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public array $updatedFields,
        public string $updatedByAdmin
    ) {}

    public function via(object $notifiable): array
    {
        // Only send Discord notification if user has Discord linked
        if (!$notifiable->hasDiscordLinked()) {
            return [];
        }

        return [DiscordChannel::class];
    }

    public function toDiscord(object $notifiable): DiscordMessage
    {
        $profileUrl = route('profile.edit');
        $fieldsText = $this->formatUpdatedFields();

        return DiscordMessage::create()
            ->content("� Your account has been updated!")
            ->embed([
                'title' => 'Account Information Updated',
                'description' => 'An administrator has updated your account information.',
                'color' => 0x17a2b8, // Info blue color
                'fields' => [
                    [
                        'name' => '📝 Updated Fields',
                        'value' => $fieldsText,
                        'inline' => false,
                    ],
                    [
                        'name' => '👤 Updated By',
                        'value' => $this->updatedByAdmin,
                        'inline' => true,
                    ],
                    [
                        'name' => '🕐 Updated At',
                        'value' => now()->format('M j, Y \a\t g:i A'),
                        'inline' => true,
                    ],
                ],
                'footer' => [
                    'text' => 'Review your updated information in your profile',
                ],
                'timestamp' => now()->toISOString(),
            ]);
    }

    /**
     * Format the updated fields into a readable string
     */
    private function formatUpdatedFields(): string
    {
        if (empty($this->updatedFields)) {
            return 'General account information';
        }

        $formatted = array_map(function ($field) {
            return '• ' . ucfirst(str_replace('_', ' ', $field));
        }, $this->updatedFields);

        return implode("\n", $formatted);
    }
}
```

---

## Part 5: Update User Model for Discord Notifications

### 5.1 Ensure User Model has Discord Methods

Your User model should already have the Discord methods from Tutorial 100. Verify that your `app/Models/User.php` includes:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    // ...existing fillable, casts, etc...

    /**
     * Check if user has linked Discord account (from Tutorial 100)
     */
    public function hasDiscordLinked(): bool
    {
        return !is_null($this->discord_user_id);
    }

    /**
     * Route notifications for the Discord channel.
     * 
     * The Laravel Discord notification package will automatically:
     * 1. Use this Discord user ID to create a DM channel
     * 2. Send the notification to that channel
     * 3. Handle DM channel creation and caching internally
     */
    public function routeNotificationForDiscord(): ?string
    {
        return $this->discord_user_id;
    }

    // ...other existing Discord methods...
}
```

---

## Part 6: Integrate with Admin UserController

### 6.1 Update UserController to Send Notifications

Now let's integrate our notification with the existing `UserController` that admins use to manage users. We'll send a Discord notification whenever an admin updates a user's information.

First, let's look at the current UserController and add our notification:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UserAccountUpdatedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // ...existing methods (index, create, store, show)...

    public function update(Request $request, User $user)
    {
        // Validate the request
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Add other validation rules as needed
        ]);

        // Get the fields that will actually change
        $originalData = $user->only(array_keys($validated));
        $changedFields = [];
        
        foreach ($validated as $field => $newValue) {
            if ($user->$field !== $newValue) {
                $changedFields[] = $field;
            }
        }

        // Update the user
        $user->update($validated);

        // Send Discord notification if user has Discord linked and fields were changed
        if (!empty($changedFields) && $user->hasDiscordLinked()) {
            $adminName = Auth::user()->name ?? 'Administrator';
            $user->notify(new UserAccountUpdatedNotification($changedFields, $adminName));
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    // ...existing destroy method...
}
```

### 6.2 Alternative: Using Model Events (Optional)

If you prefer a more automated approach, you can use Laravel model events to send notifications whenever a user is updated, regardless of where the update occurs:

Create an observer for the User model:

```bash
php artisan make:observer UserObserver
```

Update `app/Observers/UserObserver.php`:

```php
<?php

namespace App\Observers;

use App\Models\User;
use App\Notifications\UserAccountUpdatedNotification;
use Illuminate\Support\Facades\Auth;

class UserObserver
{
    public function updated(User $user): void
    {
        // Only send notification if:
        // 1. User has Discord linked
        // 2. The update wasn't made by the user themselves
        // 3. There's an authenticated admin user
        if ($user->hasDiscordLinked() && 
            Auth::check() && 
            Auth::id() !== $user->id) {
            
            // Get changed fields from the model's dirty data
            $changedFields = array_keys($user->getChanges());
            
            // Remove timestamps and other system fields
            $relevantFields = array_diff($changedFields, [
                'updated_at', 
                'remember_token', 
                'discord_linked_at'
            ]);

            if (!empty($relevantFields)) {
                $adminName = Auth::user()->name ?? 'Administrator';
                $user->notify(new UserAccountUpdatedNotification($relevantFields, $adminName));
            }
        }
    }
}
```

Register the observer in `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use App\Observers\UserObserver;

public function boot(): void
{
    // ...existing code...
    
    User::observe(UserObserver::class);
}

---

## Part 7: Create Notification Preferences UI

### 7.1 Add Discord Notification Settings to Profile

Update your Discord integration component to include notification preferences:

Update `resources/views/components/discord-integration.blade.php`:

```blade
<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Discord Integration') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Link your Discord account and manage notification preferences.') }}
        </p>
    </header>

    @if (auth()->user()->hasDiscordLinked())
        <!-- Discord Account Linked -->
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    @if (auth()->user()->getDiscordAvatarUrl())
                        <img src="{{ auth()->user()->getDiscordAvatarUrl() }}" 
                             alt="Discord Avatar" 
                             class="h-10 w-10 rounded-full">
                    @else
                        <div class="h-10 w-10 rounded-full bg-indigo-500 flex items-center justify-center">
                            <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515a.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0a12.64 12.64 0 0 0-.617-1.25a.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057a19.9 19.9 0 0 0 5.993 3.03a.078.078 0 0 0 .084-.028a14.09 14.09 0 0 0 1.226-1.994a.076.076 0 0 0-.041-.106a13.107 13.107 0 0 1-1.872-.892a.077.077 0 0 1-.008-.128a10.2 10.2 0 0 0 .372-.292a.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127a12.299 12.299 0 0 1-1.873.892a.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028a19.839 19.839 0 0 0 6.002-3.03a.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03z"/>
                            </svg>
                        </div>
                    @endif
                    
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ auth()->user()->discord_username }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Linked {{ auth()->user()->discord_linked_at?->diffForHumans() }}
                        </p>
                    </div>
                </div>
                
                <form method="POST" action="{{ route('discord.unlink') }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" 
                            class="inline-flex items-center px-3 py-2 border border-red-300 dark:border-red-600 text-sm leading-4 font-medium rounded-md text-red-700 dark:text-red-400 bg-white dark:bg-gray-800 hover:bg-red-50 dark:hover:bg-red-900/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 dark:focus:ring-offset-gray-800"
                            onclick="return confirm('Are you sure you want to unlink your Discord account?')">
                        {{ __('Unlink Discord') }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Discord Notification Preferences -->
        <div class="bg-gray-50 dark:bg-gray-900/20 border border-gray-200 dark:border-gray-800 rounded-lg p-4">
            <h3 class="text-md font-medium text-gray-900 dark:text-gray-100 mb-3">
                {{ __('Discord Notification Preferences') }}
            </h3>
            
            <form method="POST" action="{{ route('discord.preferences') }}" class="space-y-3">
                @csrf
                @method('PATCH')
                
                <div class="flex items-center">
                    <input type="checkbox" 
                           id="discord_notifications_enabled" 
                           name="discord_notifications_enabled"
                           value="1"
                           {{ auth()->user()->discord_notifications_enabled ? 'checked' : '' }}
                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                    <label for="discord_notifications_enabled" class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                        {{ __('Enable Discord Notifications') }}
                    </label>
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" 
                           id="discord_invoice_notifications" 
                           name="discord_invoice_notifications"
                           value="1"
                           {{ auth()->user()->discord_invoice_notifications ? 'checked' : '' }}
                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                    <label for="discord_invoice_notifications" class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                        {{ __('Invoice Notifications') }}
                    </label>
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" 
                           id="discord_album_notifications" 
                           name="discord_album_notifications"
                           value="1"
                           {{ auth()->user()->discord_album_notifications ? 'checked' : '' }}
                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                    <label for="discord_album_notifications" class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                        {{ __('Album Release Notifications') }}
                    </label>
                </div>
                
                <div class="pt-2">
                    <button type="submit" 
                            class="inline-flex items-center px-3 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Save Preferences') }}
                    </button>
                </div>
            </form>
        </div>
    @else
        <!-- Discord Account Not Linked (same as before) -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="h-10 w-10 rounded-full bg-blue-500 flex items-center justify-center">
                        <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515a.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0a12.64 12.64 0 0 0-.617-1.25a.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057a19.9 19.9 0 0 0 5.993 3.03a.078.078 0 0 0 .084-.028a14.09 14.09 0 0 0 1.226-1.994a.076.076 0 0 0-.041-.106a13.107 13.107 0 0 1-1.872-.892a.077.077 0 0 1-.008-.128a10.2 10.2 0 0 0 .372-.292a.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127a12.299 12.299 0 0 1-1.873.892a.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028a19.839 19.839 0 0 0 6.002-3.03a.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.30z"/>
                        </svg>
                    </div>
                    
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Discord Not Connected') }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Connect your Discord account to enable notifications') }}
                        </p>
                    </div>
                </div>
                
                <a href="{{ route('discord.redirect') }}" 
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 dark:bg-indigo-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 dark:hover:bg-indigo-600 focus:bg-indigo-700 dark:focus:bg-indigo-600 active:bg-indigo-900 dark:active:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                    {{ __('Link Discord Account') }}
                </a>
            </div>
        </div>
    @endif
</section>
```

### 7.2 Add Preferences Route and Method

Add a route for updating Discord preferences in `routes/web.php`:

```php
Route::middleware('auth')->group(function () {
    // ...existing routes...
    
    // Discord Integration Routes
    Route::prefix('auth/discord')->name('discord.')->group(function () {
        Route::get('/', [DiscordController::class, 'redirect'])->name('redirect');
        Route::get('/callback', [DiscordController::class, 'callback'])->name('callback');
        Route::delete('/unlink', [DiscordController::class, 'unlink'])->name('unlink');
        Route::patch('/preferences', [DiscordController::class, 'updatePreferences'])->name('preferences');
    });
});
```

Add the method to your `DiscordController`:

```php
/**
 * Update Discord notification preferences
 */
public function updatePreferences(Request $request): RedirectResponse
{
    $user = Auth::user();
    
    $user->update([
        'discord_notifications_enabled' => $request->boolean('discord_notifications_enabled'),
        'discord_invoice_notifications' => $request->boolean('discord_invoice_notifications'),
        'discord_album_notifications' => $request->boolean('discord_album_notifications'),
    ]);

    return redirect()->route('profile.edit')
        ->with('status', 'Discord notification preferences updated successfully.');
}
```

---

## Part 8: Testing Discord Notifications

### 8.1 Test Welcome Notification

1. Unlink and re-link a Discord account
2. Check your Discord DMs for the welcome message
3. Verify the embedded content displays correctly

### 8.2 Test Notification Preferences

1. Go to your profile page
2. Toggle different notification preferences
3. Test that notifications are sent/not sent based on settings

### 8.3 Manual Testing in Tinker

```bash
php artisan tinker
```

```php
// Test sending a notification to a Discord-linked user
$user = App\Models\User::whereNotNull('discord_user_id')->first();
$user->notify(new App\Notifications\DiscordWelcomeNotification());

// Test with an invoice
$invoice = App\Models\Invoice::first();
$user->notify(new App\Notifications\DiscordInvoiceNotification($invoice));
exit;
```

---

## Security Considerations

1. **Bot Token Security**: Never expose your Discord bot token in client-side code
2. **User Consent**: Always check user preferences before sending notifications
# Find a user with Discord linked
$user = \App\Models\User::whereNotNull('discord_user_id')->first();

# Send a test notification
$user->notify(new \App\Notifications\UserAccountUpdatedNotification($user, [
    'name' => 'Updated by admin',
    'email' => 'newemail@example.com'
]));

# Check if notification was queued (if using queues)
\Illuminate\Support\Facades\Queue::size();
```

#### Manual Admin Update Test

If you have admin functionality, you can test by:

1. Logging in as an admin user
2. Navigating to user management
3. Updating a user's profile information
4. Checking Discord for the notification

### 7.2 Verify Notification Content

The Discord notification should include:

- **Rich Embed**: Formatted message with user details
- **User Avatar**: The user's current avatar (if available)
- **Updated Fields**: Clear indication of what was changed
- **Timestamp**: When the update occurred
- **Color Coding**: Visual indication it's an admin update (blue embed)

---

## Best Practices

### 1. **Error Handling**
Always wrap Discord notifications in try-catch blocks:

```php
try {
    $user->notify(new UserAccountUpdatedNotification($user, $changes));
} catch (\Exception $e) {
    \Log::warning('Discord notification failed', [
        'user_id' => $user->id,
        'error' => $e->getMessage()
    ]);
}
```

### 2. **Rate Limiting**
Discord has rate limits - consider queueing notifications for bulk operations.

### 3. **User Privacy**
Only send notifications for appropriate admin actions, not every minor update.

---

## Troubleshooting

### Common Issues

**"Invalid Bot Token"**
- Verify your bot token in `.env` is correct
- Ensure you're using the bot token, not client secret

**"Notifications not sending"**
- Check that users have Discord accounts linked
- Verify your bot token is correctly configured
- Ensure the notification package is properly installed

**"DM Channel creation failed"**
- Users must share a server with your bot OR have previously DM'd your bot
- Consider adding your bot to a mutual server with users

### Debug Logging

Add logging to track notification delivery:

```php
use Illuminate\Support\Facades\Log;

// In your UserController update method
Log::info('Sending admin update notification', [
    'admin_id' => auth()->id(),
    'user_id' => $user->id,
    'changes' => $changes
]);
```

---

## Conclusion

You've successfully implemented a Discord notification system that notifies users when administrators update their account information. This practical approach demonstrates:

- **Laravel Notification System**: Using Laravel's built-in notification channels
- **Discord Integration**: Sending rich embeds to users via Discord DM
- **Admin Workflow**: Integrating notifications into existing admin functionality
- **User Experience**: Keeping users informed of account changes

This foundation can be extended to handle other types of admin notifications, such as account status changes, permission updates, or security-related alerts.
