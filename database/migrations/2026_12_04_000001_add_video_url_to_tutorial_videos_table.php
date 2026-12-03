<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutorial_videos', function (Blueprint $table): void {
            $table->string('video_url', 500)->nullable()->after('desc_en');
            // Video lama yang masih berupa file tetap tersimpan sampai diganti link YouTube.
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tutorial_videos', function (Blueprint $table): void {
            $table->dropColumn('video_url');
        });
    }
};
