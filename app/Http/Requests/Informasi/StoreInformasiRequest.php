<?php

namespace App\Http\Requests\Informasi;

use App\Models\Informasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInformasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, \Illuminate\Contracts\Validation\ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:500', Rule::unique('informasis', 'slug')],
            'content' => ['required', 'string'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Gambar sampul wajib diunggah.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Informasi::generateSlug($this->string('title')->toString()),
        ]);
    }
}
