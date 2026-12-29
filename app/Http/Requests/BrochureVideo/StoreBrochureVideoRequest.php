<?php

namespace App\Http\Requests\BrochureVideo;

use App\Models\BrochureVideo;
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
            'video_file' => ['nullable', 'file', 'mimetypes:video/webm', 'extensions:webm', 'max:'.BrochureVideo::MAX_FILE_KILOBYTES],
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
                $hasFile = $this->file('video_file') !== null;
                $hasUrl = $this->filled('external_url');

                if ($hasFile && $hasUrl) {
                    $validator->errors()->add('external_url', 'Pilih salah satu: upload file WebM atau isi link YouTube.');
                }

                // Saat edit, video lama boleh dipertahankan dengan mengosongkan keduanya.
                if (! $hasFile && ! $hasUrl && $this->route('brochureVideo') === null) {
                    $validator->errors()->add('video_file', 'Upload file video WebM atau isi link YouTube.');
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

        // Form edit mengisi ulang link lama; kalau ada file baru, link lama itu bukan pilihan user.
        if ($this->file('video_file') !== null
            && $this->input('external_url') === $this->route('brochureVideo')?->external_url) {
            $this->merge(['external_url' => null]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_file.mimetypes' => 'File harus video WebM.',
            'video_file.extensions' => 'File harus berekstensi .webm.',
            'video_file.max' => 'Ukuran video maksimal 50 MB.',
            'video_file.uploaded' => 'Video gagal diunggah. Ukurannya mungkin melebihi batas upload server.',
            'external_url.regex' => 'Link tidak valid. Tempel URL atau kode embed YouTube.',
        ];
    }
}
