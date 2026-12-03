<?php

namespace App\Http\Requests\Glossary;

use App\Models\Glossary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGlossaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'desc_id' => ['required', 'string'],
            'desc_en' => ['required', 'string'],
            'slug' => ['required', 'string', 'max:191', Rule::unique('glossaries', 'slug')->ignore($this->route('glossary'))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Glossary::generateSlug($this->string('title')->toString(), $this->route('glossary'))]);
    }
}
