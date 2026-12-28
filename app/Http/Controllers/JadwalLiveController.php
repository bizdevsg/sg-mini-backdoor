<?php

namespace App\Http\Controllers;

use App\Enums\PushNotificationStatus;
use App\Enums\PushNotificationTopic;
use App\Http\Requests\JadwalLive\JadwalLiveRequest;
use App\Models\JadwalLive;
use App\Support\ApiJsonCacheService;
use App\Support\MiniMicroNotificationClient;
use App\Support\PushNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JadwalLiveController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): View
    {
        $jadwalLives = JadwalLive::query()
            ->when(
                $request->string('search')->isNotEmpty(),
                fn ($query) => $query->where('title', 'like', '%'.$request->string('search')->toString().'%')
            )
            ->orderBy('start_time')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('jadwal-live.index', [
            'jadwalLives' => $jadwalLives,
            'isDryRun' => MiniMicroNotificationClient::isDryRun(),
        ]);
    }

    public function create(): View
    {
        return view('jadwal-live.create');
    }

    public function store(JadwalLiveRequest $request): RedirectResponse
    {
        JadwalLive::create($request->validated());
        $this->apiJsonCacheService->refreshJadwalLive();

        return redirect()
            ->route('jadwal-live.index')
            ->with('status', 'Jadwal live berhasil ditambahkan.');
    }

    public function edit(JadwalLive $jadwalLive): View
    {
        return view('jadwal-live.edit', [
            'jadwalLive' => $jadwalLive,
        ]);
    }

    public function update(JadwalLiveRequest $request, JadwalLive $jadwalLive): RedirectResponse
    {
        $jadwalLive->update($request->validated());
        $this->apiJsonCacheService->refreshJadwalLive();

        return redirect()
            ->route('jadwal-live.index')
            ->with('status', 'Jadwal live berhasil diperbarui.');
    }

    /**
     * Kirim notifikasi manual dari daftar jadwal; konfirmasinya lewat modal.
     */
    public function notify(Request $request, JadwalLive $jadwalLive, PushNotificationService $pushNotificationService): RedirectResponse
    {
        $remaining = $pushNotificationService->cooldownRemainingSeconds();

        if ($remaining > 0) {
            return back()
                ->with('status', 'Tunggu '.max(1, (int) ceil($remaining / 60)).' menit lagi sebelum broadcast berikutnya.')
                ->with('status_type', 'error');
        }

        // Tanpa source_type supaya dihitung sebagai broadcast manual dan memicu jeda.
        $notification = $pushNotificationService->dispatchBroadcast($request->user(), [
            'topic' => PushNotificationTopic::Announcement->value,
            ...PushNotificationService::jadwalLiveMessage($jadwalLive),
        ], synchronous: true)->refresh();

        $failed = $notification->status === PushNotificationStatus::Failed;

        return back()
            ->with('status', match (true) {
                $failed => 'Notifikasi gagal dikirim: '.$notification->error_message,
                $notification->status === PushNotificationStatus::DryRun => 'Dry run berhasil; notifikasi tidak dikirim ke pengguna.',
                default => 'Notifikasi berhasil dikirim.',
            })
            ->with('status_type', $failed ? 'error' : null);
    }

    public function destroy(JadwalLive $jadwalLive): RedirectResponse
    {
        $jadwalLive->delete();
        $this->apiJsonCacheService->refreshJadwalLive();

        return redirect()
            ->route('jadwal-live.index')
            ->with('status', 'Jadwal live berhasil dihapus.');
    }
}
