<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brochure_products', function (Blueprint $table) {
            // Tidak semua produk punya batas lot maksimal.
            $table->string('max_lot', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('brochure_products')->whereNull('max_lot')->update(['max_lot' => '-']);

        Schema::table('brochure_products', function (Blueprint $table) {
            $table->string('max_lot', 100)->nullable(false)->change();
        });
    }
};
