<?php

namespace App\Http\Requests\TutorialVideo;

use App\Models\TutorialVideo;
use Illuminate\Foundation\Http\FormRequest;

class SaveTutorialVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-user-management') ?? false;
    }

    public function rules(): array
    {
        return [
            'title_id' => ['required', 'string', 'max:150'],
            'title_en' => ['required', 'string', 'max:150'],
            'desc_id' => ['required', 'string'],
            'desc_en' => ['required', 'string'],
            'video_file' => [$this->isMethod('POST') ? 'required' : 'nullable', 'file', 'mimes:mp4', 'extensions:mp4', 'max:'.TutorialVideo::MAX_FILE_KILOBYTES],
        ];
    }
}
