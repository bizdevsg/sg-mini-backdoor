<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['long_name', 'short_name', 'minimal_deposit', 'contract_size', 'min_lot', 'max_lot', 'margin', 'commission', 'spread', 'coming_soon'])]
class BrochureProduct extends Model
{
    /** Kolom spesifikasi => label, dipakai form, daftar, validasi, dan API. */
    public const SPECS = [
        'minimal_deposit' => 'Minimal Deposit',
        'contract_size' => 'Contract Size',
        'min_lot' => 'Min. Lot',
        'max_lot' => 'Max. Lot',
        'margin' => 'Margin',
        'commission' => 'Komisi',
        'spread' => 'Spread',
    ];

    protected $attributes = ['coming_soon' => false];

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('id');
    }

    protected function casts(): array
    {
        return ['coming_soon' => 'boolean'];
    }
}
