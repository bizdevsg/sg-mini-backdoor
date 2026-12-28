<?php

namespace App\Http\Requests\JadwalLive;

use Illuminate\Foundation\Http\FormRequest;

class JadwalLiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Checkbox yang tidak dicentang tidak ikut terkirim.
        $this->merge(['notify_enabled' => $this->boolean('notify_enabled')]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'start_time' => ['required', 'date_format:H:i'],
            'live_url' => ['required', 'url', 'max:500'],
            'notify_enabled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul live wajib diisi.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid.',
            'live_url.url' => 'Link live harus berupa URL yang valid, contoh: https://youtube.com/live/xxxx',
        ];
    }
}
