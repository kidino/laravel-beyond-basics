<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('discord_user_id')->nullable()->unique()->after('email');
            $table->string('discord_username')->nullable()->after('discord_user_id');
            $table->string('discord_avatar')->nullable()->after('discord_username');
            $table->string('discord_private_channel_id')->nullable()->after('discord_avatar');
            $table->timestamp('discord_linked_at')->nullable()->after('discord_private_channel_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'discord_user_id',
                'discord_username', 
                'discord_avatar',
                'discord_private_channel_id',
                'discord_linked_at'
            ]);
        });
    }
};
