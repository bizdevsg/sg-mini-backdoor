<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_area_videos', function (Blueprint $table) {
            $table->id();
            $table->string('video_id', 30)->index();
            $table->string('video_url', 500);
            $table->string('file_path')->nullable();
            $table->string('title', 150);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        // Salin video TikTok. Data asal sengaja dibiarkan sampai ada keputusan soal API lama.
        DB::table('client_area_tiktok_videos')
            ->where('platform', 'tiktok')
            ->orderBy('id')
            ->each(function (object $row): void {
                DB::table('client_area_videos')->insert([
                    'video_id' => $row->video_id,
                    'video_url' => $row->video_url,
                    'file_path' => $row->file_path,
                    'title' => $row->title,
                    'is_active' => $row->is_active,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_area_videos');
    }
};
