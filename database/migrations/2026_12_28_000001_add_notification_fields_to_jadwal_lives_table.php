<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_lives', function (Blueprint $table): void {
            // Mati secara default supaya jadwal lama tidak tiba-tiba mem-broadcast.
            $table->boolean('notify_enabled')->default(false)->after('live_url');
            $table->date('last_notified_on')->nullable()->after('notify_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_lives', function (Blueprint $table): void {
            $table->dropColumn(['notify_enabled', 'last_notified_on']);
        });
    }
};
