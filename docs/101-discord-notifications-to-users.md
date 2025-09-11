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
- ✓ Completed Tutorial 100 (Discord Account Linking)
- ✓ Users can successfully link their Discord accounts
- ✓ Discord application credentials in Your `.env` file

---

## Part 1: Discord Bot Setup

### 1.1 Create Discord Bot

1. Go to [Discord Developer Portal](https://discord.com/developers/applications)
2. Select Your existing application (from Tutorial 100)
3. Navigate to **"Bot"** in the left sidebar
4. Click **"Add Bot"**
5. Under **"Token"**, click **"Reset Token"** and copy the new bot token
6. **Important**: Keep this token secure - it's like a password for Your bot

### 1.2 Configure Bot Permissions

Still in the Bot section:
1. Under **"Privileged Gateway Intents"**:
   - ✓ Enable **"Message Content Intent"** (if you plan to read messages)
2. Under **"Bot Permissions"**:
   - ✓ **Send Messages**
   - ✓ **Send Messages in Threads** 
   - ✓ **Embed Links**
   - ✓ **Attach Files**
   - ✓ **Read Message History**

### 1.3 Add Bot Token to Environment

Add the bot token to Your `.env` file:

```env
# Discord OAuth (from Tutorial 100)
DISCORD_CLIENT_IDyour_client_id_here
DISCORD_CLIENT_SECRETyour_client_secret_here
DISCORD_REDIRECT_URI"${APP_URL}/auth/discord/callback"

# Discord Bot (new for notifications)
DISCORD_BOT_TOKENyour_bot_token_here
```

### 1.4 Update Services Confiuration

Update Your `confi/services.php` to include the bot token:

```php
return [
    // ...existing services...

    'discord' => [
        'token' > env('DISCORD_BOT_TOKEN'), // Bot token for notifications
        'client_id' > env('DISCORD_CLIENT_ID'),
        'client_secret' > env('DISCORD_CLIENT_SECRET'),
        'redirect' > env('DISCORD_REDIRECT_URI'),
    ],
];
```

---

## Part 2: How Discord DM Channels Work

### 2.1 understanding Discord Private Channels

When sending notifications to Discord users, Your bot needs to create a **Direct Messae (DM) channel** with each user. Here's how it works:

1. **First Notification**: When you send the first notification to a user, the Discord API automatically creates a DM channel
2. **Channel caching**: Discord (and the notification package) cache this channel for future messages
3. **No Manual Setup**: You don't need to create channels manually - it happens automatically

### 2.2 Database Field Usage

The `discord_private_channel_id` field in Your users table:
- ✓ **Is reserved** for future use or advanced implementations
- ✓ **Can be populated** if you want to store channel IDs manually
- ✓ **Is not required** for basic Discord notifications to work
- ✓ **Stays null initially** - this is perfectly normal and expected

The Laravel Discord notification package handles channel creation internally, so you can send notifications immediately after users link their Discord accounts.

---

## Part 3: Install Discord Notification Channel

### 3.1 Install Laravel Discord Notification Channel

Install the Laravel Discord notification package:

```bash
composer require laravel-notification-channels/discord
```

### 3.2 Publish Confiuration (Optional)

If you want to customize the Discord notification settings:

```bash
php artisan vendor:publish --provider"NotificationChannels\Discord\DiscordServiceProvider"
```

This creates `confi/discord.php` where you can customize default settings.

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
use NotificationChannels\Discord\DiscordMessae;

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

    public function toDiscord(object $notifiable): DiscordMessae
    {
        $profileUrl  route('profile.edit');
        $fieldsText  $this->formatUpdatedFields();

        return DiscordMessae::create()
            ->content(" Your account has been updated!")
            ->embed([
                'title' => 'Account Information Updated',
                'description' => 'An administrator has updated Your account information.',
                'color' => 0x17a2b8, // Info blue color
                'fields' => [
                    [
                        'name' => '📝 Updated Fields',
                        'value' => \$fieldsText,
                        'inline' => false,
                    ],
                    [
                        'name' => '👤 Updated By',
                        'value' => \$this->updatedByAdmin,
                        'inline' => true,
                    ],
                    [
                        'name' => '🕒 Updated At',
                        'value' => now()->format('M j, Y \a\t :i A'),
                        'inline' => true,
                    ],
                ],
                'footer' => [
                    'text' => 'Review Your updated information in Your profile',
                ],
                'timestamp' => now()->toISOstring(),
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

        $formatted  array_map(function ($field) {
            return '✓ ' . ucfirst(str_replace('_', ' ', $field));
        }, $this->updatedFields);

        return implode("\n", $formatted);
    }
}
```

---

## Part 5: Update User Model for Discord Notifications

### 5.1 Ensure User Model has Discord Methods

Your User model should already have the Discord methods from Tutorial 100. Verify that Your `app/Models/User.php` includes:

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
        if($this->discord_private_channel_id === null) {
            $userId = $this->discord_user_id;
            $this->discord_private_channel_id = app(Discord::class)->getPrivateChannel($userId);
            $this->save();
        }
        return $this->discord_private_channel_id;
    }

    // ...other existing Discord methods...
}
```

---

## Part 6: integrate with Admin UserController

### 6.1 Update UserController to Send Notifications

Now let's integrate our notification with the existing `UserController` that admins use to manae users. We'll send a Discord notification whenever an admin updates a user's information.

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
        $validated  $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Add other validation rules as needed
        ]);

        // et the fields that will actually chane
        $originalData  $user->only(array_keys($validated));
        $changedFields  [];
        
        foreach ($validated as $field > $newValue) {
            if ($user->$field ! $newValue) {
                $changedFields[]  $field;
            }
        }

        // Update the user
        $user->update($validated);

        // Send Discord notification if user has Discord linked and fields were changed
        if (!empty($changedFields) && $user->hasDiscordLinked()) {
            $adminName  Auth::user()->name ?? 'Administrator';
            $user->notify(new UserAccountUpdatedNotification($changedFields, $adminName));
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    // ...existing destroy method...
}
```

### 6.2 Alternative: using Model Events (Optional)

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
            Auth::id() ! $user->id) {
            
            // et changed fields from the model's dirty data
            $changedFields  array_keys($user->getChanges());
            
            // Remove timestamps and other system fields
            $relevantFields  array_diff($changedFields, [
                'updated_at', 
                'remember_token', 
                'discord_linked_at'
            ]);

            if (!empty($relevantFields)) {
                $adminName  Auth::user()->name ?? 'Administrator';
                $user->notify(new UserAccountUpdatedNotification($relevantFields, $adminName));
            }
        }
    }
}
```

register the observer in `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use App\Observers\UserObserver;

public function boot(): void
{
    // ...existing code...
    
    User::observe(UserObserver::class);
}
```
---

## Part 7: testing Discord Notifications

### 7.1 Test Admin User Updates

To test the Discord notification system, you can:

1. **Via Admin Interface**: Access a user management interface and update a user's profile
2. **Via Tinker**: Test the notification directly using Laravel's Tinker

#### Test with Tinker

```bash
php artisan tinker
```

```php
# Find a user with Discord linked
$user  \App\Models\User::whereNotNull('discord_user_id')->first();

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

1. login in as an admin user
2. navigating to user management
3. updating a user's profile information
4. checking Discord for the notification

### 7.2 Verify Notification Content

The Discord notification should include:

- **Rich Embed**: Formatted messae with user details
- **User Avatar**: The user's current avatar (if available)
- **Updated Fields**: Clear indication of what was changed
- **Timestamp**: When the update occurred
- **Color coding**: Visual indication it's an admin update (blue embed)

---

## Best Practices

### 1. **Error handling**
Always wrap Discord notifications in try-catch blocks:

```php
try {
    $user->notify(new UserAccountUpdatedNotification($user, $changes));
} catch (\Exception $e) {
    \Log::warning('Discord notification failed', [
        'user_id' => \$user->id,
        'error' => \$e->getMessage()
    ]);
}
```

### 2. **Rate limiting**
Discord has rate limits - consider queueing notifications for bulk operations.

### 3. **User Privacy**
Only send notifications for appropriate admin actions, not every minor update.

---

## troubleshooting

### Common Issues

**"Invalid Bot Token"**
- Verify Your bot token in `.env` is correct
- Ensure you're using the bot token, not client secret

**"Notifications not sending"**
- Check that users have Discord accounts linked
- Verify Your bot token is correctly configured
- Ensure the notification package is properly installed

**"DM Channel creation failed"**
- Users must share a server with Your bot OR have previously DM'd Your bot
- Consider adding Your bot to a mutual server with users

### debug login

Add login to track notification delivery:

```php
use Illuminate\Support\Facades\Lo;

// In Your UserController update method
Log::info('sending admin update notification', [
    'admin_id' > auth()->id(),
    'user_id' => \$user->id,
    'changes' => \$changes
]);
```

---

## Conclusion

You've successfully implemented a Discord notification system that notifies users when administrators update their account information. This practical approach demonstrates:

- **Laravel Notification System**: using Laravel's built-in notification channels
- **Discord integration**: sending rich embeds to users via Discord DM
- **Admin Workflow**: Interatin notifications into existing admin functionality
- **User Experience**: keeping users informed of account changes

This foundation can be extended to handle other types of admin notifications, such as account status changes, permission updates, or security-related alerts.




