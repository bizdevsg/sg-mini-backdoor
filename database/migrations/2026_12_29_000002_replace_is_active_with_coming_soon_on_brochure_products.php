<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brochure_products', function (Blueprint $table) {
            $table->boolean('coming_soon')->default(false);
            $table->dropColumn('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('brochure_products', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->dropColumn('coming_soon');
        });
    }
};
