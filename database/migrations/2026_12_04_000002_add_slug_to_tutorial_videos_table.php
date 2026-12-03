<?php

use App\Models\TutorialVideo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutorial_videos', function (Blueprint $table): void {
            $table->string('slug', 191)->nullable()->after('title_en');
        });

        // Video yang sudah ada diberi slug dari title_id, berurutan supaya yang kembar dapat -2, -3, dst.
        foreach (DB::table('tutorial_videos')->orderBy('id')->get(['id', 'title_id']) as $row) {
            DB::table('tutorial_videos')->where('id', $row->id)
                ->update(['slug' => TutorialVideo::generateSlug($row->title_id)]);
        }

        Schema::table('tutorial_videos', function (Blueprint $table): void {
            $table->string('slug', 191)->nullable(false)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('tutorial_videos', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
