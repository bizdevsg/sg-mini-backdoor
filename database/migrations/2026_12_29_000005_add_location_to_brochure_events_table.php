<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brochure_events', function (Blueprint $table) {
            // Hanya perkiraan lokasi; IP pengunjung sengaja tidak disimpan di statistik.
            $table->string('country', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('brochure_events', function (Blueprint $table) {
            $table->dropColumn(['country', 'region', 'city']);
        });
    }
};
