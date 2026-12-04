<?php

namespace App\Http\Controllers;

use App\Http\Requests\TutorialVideo\SaveTutorialVideoRequest;
use App\Models\TutorialVideo;
use App\Support\ApiJsonCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TutorialVideoController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $videos = TutorialVideo::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title_id', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('video-tutorial.index', compact('videos'));
    }

    public function create(): View
    {
        return view('video-tutorial.form', ['video' => null]);
    }

    public function store(SaveTutorialVideoRequest $request): RedirectResponse
    {
        $data = $request->validated();

        TutorialVideo::query()->create([...$data, 'slug' => TutorialVideo::generateSlug($data['title_id'])]);
        $this->apiJsonCacheService->refreshTutorialVideo();

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil ditambahkan.');
    }

    public function edit(TutorialVideo $tutorialVideo): View
    {
        return view('video-tutorial.form', ['video' => $tutorialVideo]);
    }

    public function update(SaveTutorialVideoRequest $request, TutorialVideo $tutorialVideo): RedirectResponse
    {
        $data = $request->validated();
        $oldPath = $tutorialVideo->file_path;

        if (empty($data['video_url'])) {
            unset($data['video_url']);
        } else {
            $data['file_path'] = null;
        }

        $tutorialVideo->update($data);
        $this->apiJsonCacheService->refreshTutorialVideo();

        // File upload lama dihapus setelah diganti link YouTube.
        if ($oldPath !== null && $tutorialVideo->file_path === null) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil diperbarui.');
    }

    public function destroy(TutorialVideo $tutorialVideo): RedirectResponse
    {
        $path = $tutorialVideo->file_path;
        $tutorialVideo->delete();
        $this->apiJsonCacheService->refreshTutorialVideo();

        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil dihapus.');
    }
}
