<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSalesStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-brochure') ?? false;
    }

    /**
     * Status tujuan dikirim eksplisit (bukan dibalik) supaya klik ganda tidak
     * mengembalikan status ke semula.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
