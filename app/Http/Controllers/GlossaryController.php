<?php

namespace App\Http\Controllers;

use App\Http\Requests\Glossary\SaveGlossaryRequest;
use App\Models\Glossary;
use App\Support\ApiJsonCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GlossaryController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $glossaries = Glossary::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('title')->paginate(20)->withQueryString();

        return view('glosarium.index', compact('glossaries'));
    }

    public function create(): View
    {
        return view('glosarium.form', ['glossary' => null]);
    }

    public function store(SaveGlossaryRequest $request): RedirectResponse
    {
        Glossary::query()->create($request->validated());
        $this->apiJsonCacheService->refreshGlossary();

        return redirect()->route('glosarium.index')->with('status', 'Glosarium berhasil ditambahkan.');
    }

    public function edit(Glossary $glossary): View
    {
        return view('glosarium.form', compact('glossary'));
    }

    public function update(SaveGlossaryRequest $request, Glossary $glossary): RedirectResponse
    {
        $glossary->update($request->validated());
        $this->apiJsonCacheService->refreshGlossary();

        return redirect()->route('glosarium.index')->with('status', 'Glosarium berhasil diperbarui.');
    }

    public function destroy(Glossary $glossary): RedirectResponse
    {
        $glossary->delete();
        $this->apiJsonCacheService->refreshGlossary();

        return redirect()->route('glosarium.index')->with('status', 'Glosarium berhasil dihapus.');
    }
}
