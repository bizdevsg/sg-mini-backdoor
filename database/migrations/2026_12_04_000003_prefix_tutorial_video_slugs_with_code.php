<?php

use App\Models\TutorialVideo;
use App\Support\ApiJsonCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Slug lama dibuat dari judul tanpa kode (cara-transaksi, cara-transaksi-2). Slug seperti itu
     * diberi kode unik di depan. Slug yang sudah berkode tidak disentuh, jadi aman dijalankan ulang.
     * Link lama ke slug tersebut tidak berlaku lagi.
     */
    public function up(): void
    {
        DB::table('tutorial_videos')->orderBy('id')->each(function (object $row): void {
            $base = Str::slug($row->title_id) ?: 'video-tutorial';

            if ($row->slug !== $base && ! preg_match('/^'.preg_quote($base, '/').'-\d+$/', $row->slug)) {
                return;
            }

            DB::table('tutorial_videos')
                ->where('id', $row->id)
                ->update(['slug' => TutorialVideo::generateSlug($row->title_id)]);
        });

        app(ApiJsonCacheService::class)->refreshTutorialVideo();
    }

    public function down(): void
    {
        // Slug lama tidak dapat dipulihkan karena kode unik menggantikan akhiran angka.
    }
};
