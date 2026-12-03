<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_area_settings', function (Blueprint $table): void {
            $table->boolean('notification_dry_run_prod')->nullable();
            $table->boolean('notification_dry_run_uat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('client_area_settings', function (Blueprint $table): void {
            $table->dropColumn(['notification_dry_run_prod', 'notification_dry_run_uat']);
        });
    }
};
