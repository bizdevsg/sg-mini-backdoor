<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrochureVideo\MoveBrochureVideoRequest;
use App\Http\Requests\BrochureVideo\StoreBrochureVideoRequest;
use App\Http\Requests\BrochureVideo\UpdateBrochureVideoRequest;
use App\Http\Requests\BrochureVideo\UpdateBrochureVideoStatusRequest;
use App\Models\BrochureVideo;
use App\Support\ApiJsonCacheService;
use App\Support\DuplicateEntryGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BrochureVideoController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(): View
    {
        // Tanpa pagination: urutan diatur terhadap seluruh daftar.
        return view('brochure-videos.index', [
            'videos' => BrochureVideo::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('brochure-videos.create');
    }

    public function store(StoreBrochureVideoRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('video_file');
        $file = $request->file('video_file');
        $path = $file === null ? null : $this->storeFile($file);

        try {
            $video = BrochureVideo::query()->create([
                ...$data,
                'key' => BrochureVideo::generateKey($data['title']),
                'file_path' => $path,
                'sort_order' => (int) BrochureVideo::query()->max('sort_order') + 1,
            ]);
        } catch (QueryException $exception) {
            $this->deleteFile($path);

            throw DuplicateEntryGuard::translate($exception, 'title', 'ID video gagal dibuat. Silakan simpan sekali lagi.');
        }

        $this->apiJsonCacheService->refreshBrochureVideo();

        return redirect()
            ->route('brochure-videos.index')
            ->with('status', "Video brosur berhasil ditambahkan dengan ID {$video->key}.");
    }

    public function edit(BrochureVideo $brochureVideo): View
    {
        return view('brochure-videos.edit', [
            'video' => $brochureVideo,
        ]);
    }

    public function update(UpdateBrochureVideoRequest $request, BrochureVideo $brochureVideo): RedirectResponse
    {
        $data = $request->safe()->except(['video_file', 'external_url']);
        $oldPath = $brochureVideo->file_path;
        $file = $request->file('video_file');
        $url = $request->validated('external_url');
        $newPath = null;

        if ($file !== null) {
            $newPath = $this->storeFile($file);
            $data += ['file_path' => $newPath, 'external_url' => null];
        } elseif ($url !== null) {
            $data += ['file_path' => null, 'external_url' => $url];
        }

        try {
            $brochureVideo->update($data);
        } catch (QueryException $exception) {
            $this->deleteFile($newPath);

            throw $exception;
        }

        $this->apiJsonCacheService->refreshBrochureVideo();

        // File lama dihapus setelah data tersimpan.
        if ($oldPath !== $brochureVideo->file_path) {
            $this->deleteFile($oldPath);
        }

        return redirect()
            ->route('brochure-videos.index')
            ->with('status', 'Video brosur berhasil diperbarui.');
    }

    public function destroy(BrochureVideo $brochureVideo): RedirectResponse
    {
        $path = $brochureVideo->file_path;
        $brochureVideo->delete();
        $this->deleteFile($path);
        $this->apiJsonCacheService->refreshBrochureVideo();

        return redirect()->route('brochure-videos.index')->with('status', 'Video brosur berhasil dihapus.');
    }

    public function updateStatus(UpdateBrochureVideoStatusRequest $request, BrochureVideo $brochureVideo): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $brochureVideo->update(['is_active' => $isActive]);
        $this->apiJsonCacheService->refreshBrochureVideo();

        return back()->with(
            'status',
            "Video {$brochureVideo->key} berhasil ".($isActive ? 'diaktifkan.' : 'dinonaktifkan.'),
        );
    }

    public function move(MoveBrochureVideoRequest $request, BrochureVideo $brochureVideo): RedirectResponse
    {
        $offset = $request->validated('direction') === 'up' ? -1 : 1;

        DB::transaction(function () use ($brochureVideo, $offset): void {
            $ids = BrochureVideo::query()->ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($brochureVideo->id, $ids, true);
            $to = $from + $offset;

            if ($from === false || ! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            // Dinomori ulang 1..n supaya nomor kembar atau bolong ikut dirapikan.
            foreach ($ids as $position => $id) {
                BrochureVideo::query()->whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        $this->apiJsonCacheService->refreshBrochureVideo();

        return back()->with('status', 'Urutan video berhasil diperbarui.');
    }

    private function storeFile(UploadedFile $file): string
    {
        $path = $file->store(BrochureVideo::DIRECTORY, 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['video_file' => 'File video gagal disimpan.']);
        }

        return $path;
    }

    private function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
