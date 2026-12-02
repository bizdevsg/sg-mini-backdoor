<?php

namespace App\Http\Requests\Berita;

use App\Models\Berita;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'author' => ['required', 'string', 'max:100'],
            'source' => ['required', 'string', 'max:150'],
            'title_id' => ['required', 'string', 'max:150'],
            'title_en' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:160',
                Rule::unique('beritas', 'slug')->ignore($this->route('berita')),
            ],
            'content_id' => ['required', 'string'],
            'content_en' => ['required', 'string'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
            'is_notification' => ['nullable', 'boolean'],
            'is_breaking_news' => ['nullable', 'boolean'],
            'breaking_news_uat' => ['nullable', 'boolean', function ($attribute, $value, $fail): void {
                if (! $value) {
                    return;
                }

                if (! $this->user()->can('send-push-notification')) {
                    $fail('Hanya superadmin yang dapat mengirim notifikasi ke UAT.');
                } elseif (! \App\Support\MiniMicroNotificationClient::targetsUat()) {
                    $fail('URL UAT belum dikonfigurasi dengan benar.');
                } elseif (! $this->boolean('is_breaking_news')) {
                    $fail('Centang Tandai sebagai Breaking News untuk mengirim notifikasi breaking news ke UAT.');
                }
            }],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Berita::generateSlug(
                $this->string('title_id')->toString(),
                $this->route('berita')
            ),
            'is_notification' => $this->boolean('is_notification'),
            'is_breaking_news' => $this->boolean('is_breaking_news') || $this->boolean('breaking_news_uat'),
        ]);
    }
}
