<?php

namespace App\Http\Controllers;

use App\Http\Requests\TutorialVideo\SaveTutorialVideoRequest;
use App\Models\TutorialVideo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TutorialVideoController extends Controller
{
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
        $path = $this->storeFile($request);
        try {
            TutorialVideo::query()->create([...$request->safe()->except('video_file'), 'file_path' => $path]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil ditambahkan.');
    }

    public function edit(TutorialVideo $tutorialVideo): View
    {
        return view('video-tutorial.form', ['video' => $tutorialVideo]);
    }

    public function update(SaveTutorialVideoRequest $request, TutorialVideo $tutorialVideo): RedirectResponse
    {
        $data = $request->safe()->except('video_file');
        $oldPath = $tutorialVideo->file_path;
        $newPath = $request->hasFile('video_file') ? $this->storeFile($request) : null;
        if ($newPath !== null) {
            $data['file_path'] = $newPath;
        }
        try {
            $tutorialVideo->update($data);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil diperbarui.');
    }

    public function destroy(TutorialVideo $tutorialVideo): RedirectResponse
    {
        $path = $tutorialVideo->file_path;
        $tutorialVideo->delete();
        Storage::disk('public')->delete($path);

        return redirect()->route('video-tutorial.index')->with('status', 'Video tutorial berhasil dihapus.');
    }

    private function storeFile(SaveTutorialVideoRequest $request): string
    {
        $path = $request->file('video_file')->store('videos/tutorial', 'public');
        if ($path === false) {
            throw ValidationException::withMessages(['video_file' => 'File video gagal disimpan.']);
        }

        return $path;
    }
}
