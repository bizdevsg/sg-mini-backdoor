<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brochure_events', function (Blueprint $table) {
            // Untuk peta: kode negara ISO2 dan titik tengah kota (bukan posisi persis pengunjung).
            $table->string('country_code', 2)->nullable();
            $table->decimal('latitude', 6, 2)->nullable();
            $table->decimal('longitude', 6, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('brochure_events', function (Blueprint $table) {
            $table->dropColumn(['country_code', 'latitude', 'longitude']);
        });
    }
};
