<?php

namespace App\Http\Requests\Brochure;

use App\Models\BrochureProduct;
use Illuminate\Foundation\Http\FormRequest;

class BrochureProductRequest extends FormRequest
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
            'long_name' => ['required', 'string', 'max:150'],
            'short_name' => ['required', 'string', 'max:50'],
            ...array_fill_keys(array_keys(BrochureProduct::SPECS), ['required', 'string', 'max:100']),
            // Tidak semua produk punya batas lot maksimal.
            'max_lot' => ['nullable', 'string', 'max:100'],
            'coming_soon' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['coming_soon' => $this->boolean('coming_soon')]);
    }
}
