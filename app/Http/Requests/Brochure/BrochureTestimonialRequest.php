<?php

namespace App\Http\Requests\Brochure;

use Illuminate\Foundation\Http\FormRequest;

class BrochureTestimonialRequest extends FormRequest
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
        // Saat edit, foto boleh dikosongkan supaya foto lama dipertahankan.
        $presence = $this->route('testimonial') === null ? 'required' : 'nullable';

        return [
            'photo' => [$presence, 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'name' => ['required', 'string', 'max:150'],
            'occupation' => ['required', 'string', 'max:150'],
            'testimonial' => ['required', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
