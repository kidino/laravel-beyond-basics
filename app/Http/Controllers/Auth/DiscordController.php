<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class DiscordController extends Controller
{
    /**
     * Redirect to Discord OAuth
     */
    public function redirect(): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'You must be logged in to link your Discord account.');
        }

        return Socialite::driver('discord')->redirect();
    }

    /**
     * Handle Discord OAuth callback
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login')
                    ->with('error', 'Authentication session expired. Please log in again.');
            }

            $discordUser = Socialite::driver('discord')->user();
            
            // Check if Discord account is already linked to another user
            $existingUser = \App\Models\User::where('discord_user_id', $discordUser->getId())->first();
            
            if ($existingUser && $existingUser->id !== Auth::id()) {
                return redirect()->route('profile.edit')
                    ->with('error', 'This Discord account is already linked to another user.');
            }

            // Link Discord account to current user
            $user = Auth::user();
            $user->linkDiscord(
                $discordUser->getId(),
                $discordUser->getNickname() ?? $discordUser->getName(),
                $discordUser->getAvatar()
            );

            return redirect()->route('profile.edit')
                ->with('status', 'Discord account linked successfully!');

        } catch (Exception $e) {
            return redirect()->route('profile.edit')
                ->with('error', 'Failed to link Discord account: ' . $e->getMessage());
        }
    }

    /**
     * Unlink Discord account
     */
    public function unlink(): RedirectResponse
    {
        $user = Auth::user();
        
        if (!$user->hasDiscordLinked()) {
            return redirect()->route('profile.edit')
                ->with('error', 'No Discord account is currently linked.');
        }

        $user->unlinkDiscord();

        return redirect()->route('profile.edit')
            ->with('status', 'Discord account unlinked successfully.');
    }
}
