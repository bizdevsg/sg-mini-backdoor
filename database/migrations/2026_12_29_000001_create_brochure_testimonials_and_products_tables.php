<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brochure_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('occupation', 150);
            $table->text('testimonial');
            $table->string('photo_path');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('brochure_products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // Teks bebas karena formatnya beragam, misalnya "USD 10.000" atau "1:100".
            foreach (['minimal_deposit', 'contract_size', 'min_lot', 'max_lot', 'margin', 'commission', 'spread'] as $column) {
                $table->string($column, 100);
            }
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brochure_products');
        Schema::dropIfExists('brochure_testimonials');
    }
};
