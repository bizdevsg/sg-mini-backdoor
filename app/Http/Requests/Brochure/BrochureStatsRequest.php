<?php

namespace App\Http\Requests\Brochure;

use Illuminate\Foundation\Http\FormRequest;

class BrochureStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-brochure') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Dibatasi agar jumlah titik pada grafik tetap wajar.
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2026-01-01', 'before_or_equal:+1 year'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'after_or_equal:2026-01-01', 'before_or_equal:+1 year'],
            // 'all', 'none' (tanpa sales), atau ID sales.
            'sales' => ['nullable', 'string', 'regex:/\A(all|none|[0-9]+)\z/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
