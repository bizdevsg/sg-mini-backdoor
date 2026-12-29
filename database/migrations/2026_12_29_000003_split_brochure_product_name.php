<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brochure_products', function (Blueprint $table) {
            $table->renameColumn('name', 'long_name');
        });

        Schema::table('brochure_products', function (Blueprint $table) {
            // Default kosong hanya untuk baris lama; form mewajibkan diisi.
            $table->string('short_name', 50)->default('');
        });
    }

    public function down(): void
    {
        Schema::table('brochure_products', function (Blueprint $table) {
            $table->dropColumn('short_name');
        });

        Schema::table('brochure_products', function (Blueprint $table) {
            $table->renameColumn('long_name', 'name');
        });
    }
};
