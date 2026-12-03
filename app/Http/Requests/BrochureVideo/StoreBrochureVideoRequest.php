<?php

namespace App\Http\Requests\BrochureVideo;

use App\Models\ClientAreaTiktokVideo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBrochureVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-brochure') ?? false;
    }

    /**
     * ID video sengaja tidak diterima dari form: dibuat otomatis oleh BrochureVideo::generateKey().
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['required', 'string', 'max:1000'],
            'external_url' => ['nullable', 'string', 'max:500', 'regex:~^https://www\.youtube\.com/embed/[A-Za-z0-9_-]{11}$~'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Saat edit, video lama boleh dipertahankan dengan mengosongkan link.
                $keepsExisting = $this->route('brochureVideo')?->external_url !== null
                    || $this->route('brochureVideo')?->file_path !== null;

                if (! $this->filled('external_url') && ! $keepsExisting) {
                    $validator->errors()->add('external_url', 'Link video YouTube wajib diisi.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);

        // Link watch/youtu.be/shorts atau kode <iframe> diubah ke URL embed.
        $detected = ClientAreaTiktokVideo::detect((string) $this->input('external_url'));

        if ($detected !== null && $detected['platform'] === ClientAreaTiktokVideo::PLATFORM_YOUTUBE) {
            $this->merge(['external_url' => $detected['video_url']]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'external_url.regex' => 'Link tidak valid. Tempel URL atau kode embed YouTube.',
        ];
    }
}
