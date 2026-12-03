<?php

namespace App\Http\Requests\TutorialVideo;

use App\Models\ClientAreaTiktokVideo;
use Illuminate\Foundation\Http\FormRequest;

class SaveTutorialVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-user-management') ?? false;
    }

    public function rules(): array
    {
        // Saat edit, video lama boleh dipertahankan dengan mengosongkan link.
        return [
            'title_id' => ['required', 'string', 'max:150'],
            'title_en' => ['required', 'string', 'max:150'],
            'desc_id' => ['required', 'string'],
            'desc_en' => ['required', 'string'],
            'video_url' => [$this->isMethod('POST') ? 'required' : 'nullable', 'string', 'max:500', 'regex:~^https://www\.youtube\.com/embed/[A-Za-z0-9_-]{11}$~'],
        ];
    }

    /** Link watch/youtu.be/shorts atau kode <iframe> diubah ke URL embed. */
    protected function prepareForValidation(): void
    {
        $detected = ClientAreaTiktokVideo::detect((string) $this->input('video_url'));

        if ($detected !== null && $detected['platform'] === ClientAreaTiktokVideo::PLATFORM_YOUTUBE) {
            $this->merge(['video_url' => $detected['video_url']]);
        }
    }

    public function messages(): array
    {
        return [
            'video_url.required' => 'Link video YouTube wajib diisi.',
            'video_url.regex' => 'Link tidak valid. Tempel URL atau kode embed YouTube.',
        ];
    }
}
