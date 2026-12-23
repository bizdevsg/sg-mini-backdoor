<?php

namespace App\Http\Controllers;

use App\Http\Requests\JadwalLive\JadwalLiveRequest;
use App\Models\JadwalLive;
use App\Support\ApiJsonCacheService;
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

    public function destroy(JadwalLive $jadwalLive): RedirectResponse
    {
        $jadwalLive->delete();
        $this->apiJsonCacheService->refreshJadwalLive();

        return redirect()
            ->route('jadwal-live.index')
            ->with('status', 'Jadwal live berhasil dihapus.');
    }
}
