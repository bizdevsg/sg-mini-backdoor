<?php

use App\Support\SystemActivityLogStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pindahkan System Logs dari tabel database ke file harian
 * (storage/logs/activity/{kategori}/YYYY-MM-DD.log), lalu hapus tabelnya.
 *
 * Hanya baris dalam masa retensi (default 90 hari) yang disalin; yang lebih lama
 * ikut hilang bersama tabelnya. Tabel baru dihapus setelah SEMUA baris berhasil ditulis; kalau impor gagal,
 * migration berhenti dengan error dan tabel tetap utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_activity_logs')) {
            return;
        }

        $store = app(SystemActivityLogStore::class);
        $cutoff = now()->subDays((int) config('logging.activity_retention_days', 90))->startOfDay();

        DB::table('system_activity_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.*', 'u.name as user_name', 'u.email as user_email')
            ->where('l.created_at', '>=', $cutoff)
            ->chunkById(2000, function ($rows) use ($store) {
                $records = [];

                foreach ($rows as $row) {
                    $records[] = [
                        'id' => 'db-'.$row->id,
                        'user_id' => $row->user_id,
                        'user_name' => $row->user_name,
                        'user_email' => $row->user_email,
                        'category' => $row->category,
                        'subject' => $row->subject ?? null,
                        'event' => $row->event,
                        'description' => $row->description,
                        'context' => json_decode((string) $row->context, true) ?: [],
                        'ip_address' => $row->ip_address,
                        'user_agent' => $row->user_agent,
                        'created_at' => Carbon::parse($row->created_at)->toIso8601String(),
                    ];
                }

                $store->appendMany($records);
            }, 'l.id', 'id');

        Schema::drop('system_activity_logs');
    }

    /**
     * Rollback hanya membuat ulang tabel kosong; isi file log tidak dikembalikan ke database.
     */
    public function down(): void
    {
        if (Schema::hasTable('system_activity_logs')) {
            return;
        }

        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 20)->index();
            $table->string('subject', 60)->nullable();
            $table->string('event', 80);
            $table->string('description', 255);
            $table->json('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
            $table->index(['category', 'created_at']);
            $table->index(['category', 'subject', 'created_at'], 'system_activity_logs_category_subject_created_at_index');
        });
    }
};
