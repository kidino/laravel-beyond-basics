<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'discord_user_id',
        'discord_username',
        'discord_avatar',
        'discord_private_channel_id',
        'discord_linked_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'discord_linked_at' => 'datetime',
        ];
    }

    /**
     * Check if user has linked Discord account
     */
    public function hasDiscordLinked(): bool
    {
        return !is_null($this->discord_user_id);
    }

    /**
     * Get Discord avatar URL
     */
    public function getDiscordAvatarUrl(): ?string
    {
        if (!$this->discord_user_id || !$this->discord_avatar) {
            return null;
        }

        // Check if discord_avatar is already a full URL
        if (str_starts_with($this->discord_avatar, 'http')) {
            return $this->discord_avatar;
        }

        // If it's just a hash, construct the URL
        return "https://cdn.discordapp.com/avatars/{$this->discord_user_id}/{$this->discord_avatar}.png";
    }

    /**
     * Link Discord account
     */
    public function linkDiscord(string $discordUserId, string $username, ?string $avatar = null, ?string $privateChannelId = null): void
    {
        $this->update([
            'discord_user_id' => $discordUserId,
            'discord_username' => $username,
            'discord_avatar' => $avatar,
            'discord_private_channel_id' => $privateChannelId,
            'discord_linked_at' => now(),
        ]);
    }

    /**
     * Unlink Discord account
     */
    public function unlinkDiscord(): void
    {
        $this->update([
            'discord_user_id' => null,
            'discord_username' => null,
            'discord_avatar' => null,
            'discord_private_channel_id' => null,
            'discord_linked_at' => null,
        ]);
    }

    public function routeNotificationForDiscord()
    {
        return $this->discord_user_id;
    }
}
