<?php

namespace App\Console\Commands;

use App\Enums\PushNotificationTopic;
use App\Models\JadwalLive;
use App\Models\PushNotification;
use App\Support\MiniMicroNotificationClient;
use App\Support\PushNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class SendJadwalLiveNotifications extends Command
{
    /** Notifikasi dikirim sekian menit sebelum jam live. */
    public const LEAD_MINUTES = 5;

    protected $signature = 'jadwal-live:notify';

    protected $description = 'Kirim push notification untuk jadwal live yang segera dimulai';

    public function handle(PushNotificationService $service): int
    {
        $now = CarbonImmutable::now();

        JadwalLive::query()
            ->where('notify_enabled', true)
            ->orderBy('start_time')
            ->get()
            ->each(function (JadwalLive $jadwal) use ($service, $now): void {
                $startsAt = $this->dueStart($jadwal, $now);

                if ($startsAt === null || ! $this->claim($jadwal, $startsAt)) {
                    return;
                }

                // Satu jadwal yang gagal tidak boleh menahan jadwal lainnya.
                try {
                    $service->dispatchBroadcast(null, [
                        'topic' => PushNotificationTopic::Announcement->value,
                        'title' => 'Segera Live!',
                        'description' => PushNotificationService::truncate($jadwal->title, MiniMicroNotificationClient::DESCRIPTION_MAX),
                        'source_type' => PushNotification::SOURCE_JADWAL_LIVE,
                        'source_id' => $jadwal->id,
                    ], synchronous: true);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

        return self::SUCCESS;
    }

    /**
     * Jam live yang notifikasinya jatuh tempo sekarang: dari LEAD_MINUTES sebelum
     * mulai sampai jam mulai. Lewat dari itu tidak dikirim karena sudah basi.
     * Besok ikut dicek untuk jadwal yang mulai tepat setelah tengah malam.
     */
    private function dueStart(JadwalLive $jadwal, CarbonImmutable $now): ?CarbonImmutable
    {
        foreach ([$now, $now->addDay()] as $day) {
            $startsAt = $day->setTimeFromTimeString((string) $jadwal->start_time);

            if ($startsAt->isWeekday() && $now->betweenIncluded($startsAt->subMinutes(self::LEAD_MINUTES), $startsAt)) {
                return $startsAt;
            }
        }

        return null;
    }

    /**
     * Tandai dulu sebelum mengirim agar satu jadwal hanya terkirim sekali per hari.
     * Lewat query dasar supaya updated_at (dan ETag API) tidak ikut berubah.
     */
    private function claim(JadwalLive $jadwal, CarbonImmutable $startsAt): bool
    {
        $date = $startsAt->toDateString();

        return JadwalLive::query()
            ->whereKey($jadwal->id)
            ->where(fn ($query) => $query->whereNull('last_notified_on')->orWhereDate('last_notified_on', '!=', $date))
            ->toBase()
            ->update(['last_notified_on' => $date]) === 1;
    }
}
