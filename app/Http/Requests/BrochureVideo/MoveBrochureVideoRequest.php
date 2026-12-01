<?php

namespace App\Http\Requests\BrochureVideo;

use Illuminate\Foundation\Http\FormRequest;

class MoveBrochureVideoRequest extends FormRequest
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
            'direction' => ['required', 'string', 'in:up,down'],
        ];
    }
}
