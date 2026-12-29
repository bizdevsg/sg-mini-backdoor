<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sales\StoreSalesRequest;
use App\Http\Requests\Sales\UpdateSalesRequest;
use App\Http\Requests\Sales\UpdateSalesStatusRequest;
use App\Models\Sales;
use App\Support\ApiJsonCacheService;
use App\Support\DuplicateEntryGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): View
    {
        $sales = Sales::query()
            ->when(
                $request->string('search')->isNotEmpty(),
                fn ($query) => $query->where(function ($builder) use ($request): void {
                    $search = $request->string('search')->toString();

                    $builder
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('whatsapp_number', 'like', "%{$search}%");
                })
            )
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'salesList' => $sales,
            'activeCount' => Sales::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        return view('sales.create');
    }

    public function store(StoreSalesRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $sales = Sales::query()->create([...$data, 'slug' => Sales::generateSlug($data['name'])]);
        } catch (QueryException $exception) {
            throw DuplicateEntryGuard::translate($exception, 'name', 'Link gagal dibuat. Silakan simpan sekali lagi.');
        }

        $this->apiJsonCacheService->refreshSales();

        return redirect()
            ->route('sales.index')
            ->with('status', "Sales berhasil ditambahkan dengan link /{$sales->slug}/.");
    }

    public function edit(Sales $sales): View
    {
        return view('sales.edit', [
            'sales' => $sales,
        ]);
    }

    public function update(UpdateSalesRequest $request, Sales $sales): RedirectResponse
    {
        $sales->update($request->validated());
        $this->apiJsonCacheService->refreshSales();

        return redirect()
            ->route('sales.index')
            ->with('status', 'Sales berhasil diperbarui.');
    }

    public function destroy(Sales $sales): RedirectResponse
    {
        $sales->delete();
        $this->apiJsonCacheService->refreshSales();

        return redirect()->route('sales.index')->with('status', 'Sales berhasil dihapus.');
    }

    public function updateStatus(UpdateSalesStatusRequest $request, Sales $sales): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $sales->update(['is_active' => $isActive]);
        $this->apiJsonCacheService->refreshSales();

        return back()->with(
            'status',
            "Sales {$sales->name} berhasil ".($isActive ? 'diaktifkan.' : 'dinonaktifkan.'),
        );
    }
}
