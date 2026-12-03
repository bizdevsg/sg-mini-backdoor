<?php

namespace App\Http\Requests\BrochureVideo;

use App\Models\BrochureVideo;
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
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'extensions:mp4,webm', 'max:'.BrochureVideo::MAX_FILE_KILOBYTES],
            'external_url' => [
                'nullable',
                'string',
                'max:500',
                'url:https',
                // Brosur memutar src di tag <video>, jadi harus file video langsung.
                function (string $attribute, mixed $value, Closure $fail): void {
                    $path = strtolower((string) parse_url((string) $value, PHP_URL_PATH));

                    if (! str_ends_with($path, '.mp4') && ! str_ends_with($path, '.webm')) {
                        $fail('URL harus mengarah langsung ke file .mp4 atau .webm. Link YouTube atau TikTok tidak bisa dipakai.');
                    }
                },
            ],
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
                    $validator->errors()->add('external_url', 'Pilih salah satu: upload file atau isi URL.');
                }

                // Saat edit, file lama boleh dipertahankan dengan mengosongkan keduanya.
                $keepsExistingFile = $this->route('brochureVideo')?->file_path !== null;

                if (! $hasFile && ! $hasUrl && ! $keepsExistingFile) {
                    $validator->errors()->add('video_file', 'Upload file video atau isi URL video.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_file.mimetypes' => 'File harus video MP4 atau WebM.',
            'video_file.extensions' => 'File harus berekstensi .mp4 atau .webm.',
            'video_file.max' => 'Ukuran video maksimal 50 MB.',
            'video_file.uploaded' => 'Video gagal diunggah. Pastikan ukurannya tidak lebih dari 50 MB.',
            'external_url.url' => 'URL video harus diawali https://.',
        ];
    }
}
