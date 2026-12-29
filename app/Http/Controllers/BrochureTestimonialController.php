<?php

namespace App\Http\Controllers;

use App\Http\Requests\Brochure\BrochureTestimonialRequest;
use App\Http\Requests\Sales\UpdateSalesStatusRequest;
use App\Models\BrochureTestimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BrochureTestimonialController extends Controller
{
    public function index(): View
    {
        return view('brochure-testimonials.index', [
            'testimonials' => BrochureTestimonial::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('brochure-testimonials.form', ['testimonial' => null]);
    }

    public function store(BrochureTestimonialRequest $request): RedirectResponse
    {
        BrochureTestimonial::query()->create([
            ...$request->safe()->except('photo'),
            'photo_path' => $this->storePhoto($request->file('photo')),
        ]);

        return redirect()->route('brochure-testimonials.index')->with('status', 'Testimoni berhasil ditambahkan.');
    }

    public function edit(BrochureTestimonial $testimonial): View
    {
        return view('brochure-testimonials.form', ['testimonial' => $testimonial]);
    }

    public function update(BrochureTestimonialRequest $request, BrochureTestimonial $testimonial): RedirectResponse
    {
        $data = $request->safe()->except('photo');
        $oldPath = $testimonial->photo_path;

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->storePhoto($request->file('photo'));
        }

        $testimonial->update($data);

        if ($oldPath !== $testimonial->photo_path) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('brochure-testimonials.index')->with('status', 'Testimoni berhasil diperbarui.');
    }

    public function destroy(BrochureTestimonial $testimonial): RedirectResponse
    {
        $path = $testimonial->photo_path;
        $testimonial->delete();
        Storage::disk('public')->delete($path);

        return redirect()->route('brochure-testimonials.index')->with('status', 'Testimoni berhasil dihapus.');
    }

    public function updateStatus(UpdateSalesStatusRequest $request, BrochureTestimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Status testimoni berhasil diperbarui.');
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $path = $photo->store(BrochureTestimonial::DIRECTORY, 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan.']);
        }

        return $path;
    }
}
