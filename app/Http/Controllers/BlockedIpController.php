<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockedIp\StoreBlockedIpRequest;
use App\Models\BlockedIp;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlockedIpController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());

        $blockedIps = BlockedIp::query()
            ->with('creator:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '\\%_').'%';

                $query->where(fn ($builder) => $builder
                    ->where('ip_address', 'like', $like)
                    ->orWhere('reason', 'like', $like));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('blacklist-ip.index', [
            'blockedIps' => $blockedIps,
            'activeCount' => BlockedIp::query()->active()->count(),
            'autoCount' => BlockedIp::query()->active()->where('source', BlockedIp::SOURCE_AUTO)->count(),
        ]);
    }

    public function store(StoreBlockedIpRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $days = $validated['expires_in_days'] ?? null;

        BlockedIp::block(
            $validated['ip_address'],
            $validated['reason'] ?? null,
            BlockedIp::SOURCE_MANUAL,
            $days !== null ? now()->addDays((int) $days) : null,
            $request->user()?->id,
        );

        return redirect()
            ->route('blacklist-ip.index')
            ->with('status', 'IP berhasil ditambahkan ke blacklist.');
    }

    public function destroy(BlockedIp $blockedIp): RedirectResponse
    {
        $blockedIp->delete();

        return redirect()
            ->route('blacklist-ip.index')
            ->with('status', 'IP berhasil dihapus dari blacklist.');
    }
}
