<?php

namespace App\Http\Requests\Sales;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-brochure') ?? false;
    }

    /**
     * Slug sengaja tidak diterima dari form: dibuat otomatis oleh Sales::generateSlug().
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'whatsapp_number' => ['required', 'string', 'regex:/\A62[0-9]{8,13}\z/'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $number = $this->input('whatsapp_number');

        $this->merge([
            // Pemisah yang biasa ikut ter-copy dibuang; awalan tetap wajib 62.
            'whatsapp_number' => is_string($number) ? preg_replace('/[\s\-+]/', '', $number) : $number,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp_number.regex' => 'Nomor WhatsApp harus diawali 62 dan terdiri dari 10 sampai 15 digit. Contoh: 6281234567890.',
        ];
    }
}
