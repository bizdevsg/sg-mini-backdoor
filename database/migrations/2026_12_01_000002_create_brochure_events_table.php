<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sengaja tanpa IP, user agent, atau pengenal pengunjung apa pun.
        Schema::create('brochure_events', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40);
            $table->foreignId('sales_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->json('data')->nullable();
            // dateTime (bukan timestamp) agar nilainya tetap waktu aplikasi (WIB).
            $table->dateTime('created_at');

            $table->index(['created_at', 'event']);
            $table->index(['sales_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brochure_events');
    }
};
