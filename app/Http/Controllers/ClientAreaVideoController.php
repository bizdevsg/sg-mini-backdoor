<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientAreaVideo\SaveClientAreaVideoRequest;
use App\Models\ClientAreaVideo;
use App\Support\ApiJsonCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ClientAreaVideoController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        return view('client-area-videos.index', [
            'videos' => ClientAreaVideo::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($builder) => $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('video_id', 'like', "%{$search}%")
                    ->orWhere('video_url', 'like', "%{$search}%")))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'activeCount' => ClientAreaVideo::query()->where('is_active', true)->count('*'),
            'inactiveCount' => ClientAreaVideo::query()->where('is_active', false)->count('*'),
        ]);
    }

    public function create(): View
    {
        return view('client-area-videos.form', ['video' => null]);
    }

    public function store(SaveClientAreaVideoRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('video_file');
        if ($request->hasFile('video_file')) {
            $data['file_path'] = $this->storeVideoFile($request);
        }
        ClientAreaVideo::query()->create($data);

        return $this->done('Video berhasil ditambahkan.');
    }

    public function edit(ClientAreaVideo $clientAreaVideo): View
    {
        return view('client-area-videos.form', ['video' => $clientAreaVideo]);
    }

    public function update(SaveClientAreaVideoRequest $request, ClientAreaVideo $clientAreaVideo): RedirectResponse
    {
        $data = $request->safe()->except('video_file');
        $oldFile = $clientAreaVideo->file_path;
        if ($request->hasFile('video_file')) {
            $data['file_path'] = $this->storeVideoFile($request);
        }
        $clientAreaVideo->update($data);
        if (isset($data['file_path']) && $oldFile) {
            Storage::disk('public')->delete($oldFile);
        }

        return $this->done('Video berhasil diperbarui.');
    }

    public function destroy(ClientAreaVideo $clientAreaVideo): RedirectResponse
    {
        $filePath = $clientAreaVideo->file_path;
        $clientAreaVideo->delete();
        if ($filePath) {
            Storage::disk('public')->delete($filePath);
        }

        return $this->done('Video berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        $this->apiJsonCacheService->refreshClientAreaVideo();

        return redirect()
            ->route('client-area-videos.index')
            ->with('status', $message);
    }

    private function storeVideoFile(Request $request): string
    {
        $path = $request->file('video_file')->store('videos', 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['video_file' => 'File video gagal disimpan.']);
        }

        return $path;
    }
}
