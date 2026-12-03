<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('glossaries', 'title_id') && ! Schema::hasColumn('glossaries', 'title')) {
            Schema::table('glossaries', function (Blueprint $table): void {
                $table->renameColumn('title_id', 'title');
            });
        }

        if (Schema::hasColumn('glossaries', 'title_en')) {
            Schema::table('glossaries', function (Blueprint $table): void {
                $table->dropColumn('title_en');
            });
        }
    }

    public function down(): void
    {
        // The removed English titles cannot be reconstructed.
    }
};
