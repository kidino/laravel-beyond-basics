# 016 Events & Notifications: Welcome Email System

In this tutorial, you will learn about Laravel's event system and how to send notifications to users. We'll build a welcome email system that automatically sends a notification when users verify their email address, using Laravel's built-in authentication events.

---

## What We Are Building

We will create a welcome email system that:

1. **Leverages Laravel's Built-in Events**: Use the existing `Verified` event from Laravel Breeze
2. **Sends Welcome Notifications**: Create a notification that sends a welcome email
3. **Uses Event Listeners**: Automatically respond to email verification events
4. **Sets up Email Testing**: Configure Mailpit for local email development

By the end of this tutorial, users will receive a welcome email immediately after verifying their email address.

---

## Understanding Laravel's Built-in Events

Laravel Breeze (which our authentication system uses) already fires several events during the authentication process. Let's explore what events are available:

### Authentication Events in Laravel

Laravel automatically fires these events during authentication:

| Event | When It Fires | Use Case |
|-------|---------------|----------|
| `Illuminate\Auth\Events\Registered` | User registers an account | Send verification email, log new registrations |
| `Illuminate\Auth\Events\Attempting` | Before login attempt | Rate limiting, logging attempts |
| `Illuminate\Auth\Events\Authenticated` | User successfully authenticates | Update last login, log activity |
| `Illuminate\Auth\Events\Login` | User logs in | Track login sessions, update statistics |
| `Illuminate\Auth\Events\Logout` | User logs out | Clean up sessions, log activity |
| `Illuminate\Auth\Events\Verified` | Email address is verified | **Our target: Send welcome email** |
| `Illuminate\Auth\Events\Failed` | Login attempt fails | Log failed attempts, security alerts |

### Why Use the Verified Event?

The `Verified` event is perfect for our welcome email because:
- It fires **after** the user has verified their email
- It confirms the email address is valid and deliverable
- It represents the completion of the registration process
- It's a natural point to welcome the user to the application

---

## Notifications vs Mailables

Laravel provides two main ways to send emails, and it's important to understand the difference:

### Mailables
- **Purpose**: General-purpose email sending
- **Use Case**: Marketing emails, reports, one-off communications
- **Template**: Completely custom design and structure
- **Recipients**: Can send to any email address
- **Example**: Newsletter, invoice email, password reset

### Notifications
- **Purpose**: Notify users about events in your application
- **Use Case**: Alerts, updates, confirmations related to user actions
- **Template**: Laravel's standardized notification template (customizable)
- **Recipients**: Primarily sent to users in your database
- **Example**: Welcome email, order confirmation, friend request

**For our welcome email, we'll use Notifications** because:
- We're notifying a user about an event (email verification)
- We're sending to a user in our database
- We want the consistent Laravel notification styling
- It integrates seamlessly with Laravel's notification channels

---

## Part 1: Setting Up Mailpit for Email Testing

Before we build our notification system, we need a way to test emails locally. Mailpit is a fantastic tool for this.

### What is Mailpit?

Mailpit is a local email server that:
- Captures all emails sent from your application
- Provides a web interface to view emails
- Works without needing real email credentials
- Perfect for development and testing

### Installing Mailpit

**Option 1: Using Scoop (Recommended for Windows)**
```bash
# Install Scoop if you haven't already
Set-ExecutionPolicy RemoteSigned -Scope CurrentUser
irm get.scoop.sh | iex

# Install Mailpit
scoop install mailpit
```

**Option 2: Direct Download**
1. Go to https://github.com/axllent/mailpit/releases
2. Download the Windows binary
3. Extract and add to your PATH

**Option 3: Using Go (if you have Go installed)**
```bash
go install github.com/axllent/mailpit@latest
```

### Starting Mailpit

Open a new terminal and run:
```bash
mailpit
```

You should see output like:
```
[INFO] POP3 server listening on [::]:1110
[INFO] SMTP server listening on [::]:1025  
[INFO] HTTP server listening on [::]:8025
```

**Keep this terminal open** - Mailpit needs to stay running to capture emails.

### Accessing Mailpit Web Interface

Open your browser and go to: **http://localhost:8025**

You should see the Mailpit interface with an empty inbox. This is where all your test emails will appear.

### Configuring Laravel to Use Mailpit

Update your `.env` file to use Mailpit for email sending:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@chinook.test"
MAIL_FROM_NAME="${APP_NAME}"
```

**Important Notes:**
- Port `1025` is for SMTP (sending emails)
- Port `8025` is for the web interface (viewing emails)
- No username/password needed for local development
- Use a `.test` domain for the from address

---

## Part 2: Enabling Email Verification

Our application needs email verification enabled to trigger the `Verified` event. Let's ensure this is properly configured.

### Check User Model

Verify that your `User` model implements email verification:

```php
<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasRoles;

    // ... rest of your User model
}
```

**Key Point**: The `implements MustVerifyEmail` is crucial for email verification to work.

### Check Routes

Verify that email verification routes are included. In `routes/auth.php`, you should see:

```php
require __DIR__.'/auth.php';
```

And in `routes/auth.php`, verification routes should be present (Laravel Breeze includes these automatically).

### Test Email Verification

1. **Register a new user** through your application
2. **Check Mailpit** (http://localhost:8025) - you should see a verification email
3. **Click the verification link** in the email
4. **Verify the user can access the application**

If this works, you're ready to build the welcome notification system!

---

## Part 3: Creating the Welcome Notification

Now let's create a notification that will send a welcome email to newly verified users.

### Generate the Notification

Run the Artisan command to create a new notification:

```bash
php artisan make:notification WelcomeNotification
```

This creates `app/Notifications/WelcomeNotification.php`.

### Implement the Welcome Notification

Update the generated notification with our welcome email content:

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\User;

class WelcomeNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to ' . config('app.name') . '!')
            ->greeting('Welcome, ' . $notifiable->name . '!')
            ->line('Thank you for verifying your email address. Your account is now fully activated.')
            ->line('You now have access to all the features of our application.')
            ->action('Go to Dashboard', url('/dashboard'))
            ->line('If you have any questions, feel free to contact our support team.')
            ->salutation('Best regards, The ' . config('app.name') . ' Team');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
```

### Understanding the Notification Structure

Let's break down the key parts:

**Delivery Channels (`via` method):**
- `['mail']` - Send this notification via email
- Could also include `['mail', 'database']` for in-app notifications

**Mail Message (`toMail` method):**
- `subject()` - Email subject line
- `greeting()` - Personalized greeting using the user's name
- `line()` - Add content lines to the email body
- `action()` - Add a button that links to your dashboard
- `salutation()` - Email closing signature

**Customization Options:**
- The notification uses Laravel's default email template
- You can customize colors, logos, and styling
- Content is automatically responsive and accessible

---

## Part 4: Creating the Event Listener

Now we need to create a listener that will send our welcome notification when the `Verified` event is fired.

### Generate the Listener

Create a listener for the verified event:

```bash
php artisan make:listener SendWelcomeNotification --event="Illuminate\Auth\Events\Verified"
```

This creates `app/Listeners/SendWelcomeNotification.php` and automatically sets up the event binding.

### Implement the Listener

Update the generated listener to send our welcome notification:

```php
<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Verified;
use App\Notifications\WelcomeNotification;

class SendWelcomeNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Verified $event): void
    {
        // The verified user is available as $event->user
        $user = $event->user;
        
        // Send the welcome notification
        $user->notify(new WelcomeNotification());
    }
}
```

### Understanding the Listener

**Event Parameter:**
- The `Verified` event contains the user who just verified their email
- Access the user via `$event->user`

**Sending Notification:**
- `$user->notify()` sends a notification to that specific user
- Laravel automatically determines the user's email address
- The notification will be sent using the channels defined in the `via()` method

### Register the Listener

**Great news!** In Laravel 11, listeners are automatically discovered and registered. Laravel will scan your `app/Listeners` directory and automatically register any listeners it finds based on the event type-hinted in the `handle()` method.

Since our `SendWelcomeNotification` listener has this method signature:
```php
public function handle(Verified $event): void
```

Laravel automatically knows this listener should respond to the `Verified` event. **No manual registration required!**

### Verify Automatic Registration

You can verify your listener is registered by running:
```bash
php artisan event:list
```

You should see your `SendWelcomeNotification` listener listed under the `Illuminate\Auth\Events\Verified` event.

**Note:** The `--event` flag we used when generating the listener was just for convenience - it doesn't actually register anything in Laravel 11. The registration happens automatically based on the type hint in your `handle()` method.

---

## Part 5: Testing the Welcome Email System

Now let's test our complete welcome email system!

### Testing Steps

1. **Ensure Mailpit is Running**
   - Open terminal: `mailpit`
   - Verify web interface: http://localhost:8025

2. **Clear Application Cache**
   ```bash
   php artisan config:clear
   php artisan event:clear
   ```

3. **Register a New User**
   - Go to your registration page
   - Register with a new email address
   - Check Mailpit - you should see the verification email

4. **Verify Email Address**
   - Click the verification link in Mailpit
   - You should be redirected to your application
   - **Check Mailpit again** - you should now see the welcome email!

### What Should Happen

1. **User registers** → Verification email sent
2. **User clicks verification link** → `Verified` event fires
3. **`SendWelcomeNotification` listener responds** → Welcome email sent
4. **User receives welcome email** → Visible in Mailpit

### Troubleshooting

**No verification email appearing:**
- Check your `.env` mail configuration
- Ensure Mailpit is running on port 1025
- Verify `MAIL_MAILER=smtp` in `.env`

**No welcome email after verification:**
- Run `php artisan event:list` to verify your listener is automatically registered
- Check that your listener is in `app/Listeners/SendWelcomeNotification.php`
- Verify the `handle(Verified $event)` method signature is correct
- Run `php artisan config:clear` to clear configuration cache

**Emails look wrong:**
- Check the notification's `toMail()` method
- Verify `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` in `.env`

---

## Understanding What We've Built

### The Complete Flow

1. **Event System**: Laravel fires `Verified` event automatically
2. **Listener Pattern**: Our listener responds to this event
3. **Notification System**: Sends formatted emails to users
4. **Email Testing**: Mailpit captures and displays emails locally

### Key Benefits

1. **Decoupled Architecture**: Events and listeners separate concerns
2. **Automatic Triggering**: No manual intervention needed
3. **Reusable Notifications**: Welcome notification can be used elsewhere
4. **Easy Testing**: Mailpit provides immediate feedback

### Laravel Features Used

- **Events & Listeners**: Automatic response to application events
- **Notifications**: Standardized way to send user communications
- **Email Configuration**: Environment-based email setup
- **Artisan Commands**: Code generation and cache clearing

---

## Next Steps

In the next tutorial, we'll enhance this system by:

1. **Making notifications asynchronous** using Laravel's queue system
2. **Understanding why queues matter** for performance
3. **Configuring queue drivers** for background processing

For now, you have a working welcome email system that responds automatically to user email verification. Test it thoroughly and notice how the emails are sent immediately (synchronously) - we'll address this in the next tutorial!

---

## Key Takeaways

1. **Laravel has built-in events** for common application actions
2. **Notifications are perfect** for user-focused communications
3. **Event listeners** create clean, automatic responses to events
4. **Mailpit is essential** for local email development
5. **The system works synchronously** (for now) - emails send immediately

This foundation sets us up perfectly for learning about queues and asynchronous processing in the next tutorial!
