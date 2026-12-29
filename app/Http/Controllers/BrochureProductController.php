<?php

namespace App\Http\Controllers;

use App\Http\Requests\Brochure\BrochureProductRequest;
use App\Models\BrochureProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrochureProductController extends Controller
{
    public function index(): View
    {
        return view('brochure-products.index', [
            'products' => BrochureProduct::query()->ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return view('brochure-products.form', ['product' => null]);
    }

    public function store(BrochureProductRequest $request): RedirectResponse
    {
        BrochureProduct::query()->create($request->validated());

        return redirect()->route('brochure-products.index')->with('status', 'Specs produk berhasil ditambahkan.');
    }

    public function edit(BrochureProduct $product): View
    {
        return view('brochure-products.form', ['product' => $product]);
    }

    public function update(BrochureProductRequest $request, BrochureProduct $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('brochure-products.index')->with('status', 'Specs produk berhasil diperbarui.');
    }

    public function destroy(BrochureProduct $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('brochure-products.index')->with('status', 'Specs produk berhasil dihapus.');
    }

    public function updateStatus(Request $request, BrochureProduct $product): RedirectResponse
    {
        $product->update($request->validate(['coming_soon' => ['required', 'boolean']]));

        return back()->with('status', 'Status produk berhasil diperbarui.');
    }
}
