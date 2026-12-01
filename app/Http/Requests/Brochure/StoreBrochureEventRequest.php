<?php

namespace App\Http\Requests\Brochure;

use App\Models\BrochureEvent;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class StoreBrochureEventRequest extends FormRequest
{
    private const MAX_BODY_BYTES = 4096;

    private const MAX_DATA_KEYS = 10;

    private const MAX_TEXT_LENGTH = 100;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Wajib JSON: browser dari origin lain jadi harus lolos preflight CORS dulu.
        abort_unless($this->isJson(), 415, 'Content-Type harus application/json.');
        abort_if(strlen($this->getContent()) > self::MAX_BODY_BYTES, 413, 'Data event terlalu besar.');
    }

    /**
     * @return array<string, array<int, Closure|ValidationRule|In|string>>
     */
    public function rules(): array
    {
        return [
            'event' => ['required', 'string', Rule::in(BrochureEvent::EVENTS)],
            'slug' => ['nullable', 'string', 'max:100'],
            'data' => ['nullable', 'array', $this->flatCodeData(...)],
        ];
    }

    /**
     * Hanya objek datar berisi kode pendek. Pola teks menolak email dan kalimat
     * bebas supaya data pribadi pengunjung tidak mudah ikut tersimpan.
     */
    private function flatCodeData(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        if ($value !== [] && array_is_list($value)) {
            $fail('data harus berupa objek, bukan daftar.');

            return;
        }

        if (count($value) > self::MAX_DATA_KEYS) {
            $fail('data maksimal berisi '.self::MAX_DATA_KEYS.' key.');

            return;
        }

        foreach ($value as $key => $item) {
            if (preg_match('/\A[A-Za-z0-9_]{1,40}\z/', (string) $key) !== 1) {
                $fail('Nama key di data hanya boleh huruf, angka, dan underscore (maksimal 40 karakter).');

                return;
            }

            $isCode = is_string($item)
                && preg_match('/\A[A-Za-z0-9._-]{1,'.self::MAX_TEXT_LENGTH.'}\z/', $item) === 1;

            if (! $isCode && ! is_int($item) && ! is_float($item) && ! is_bool($item)) {
                $fail("Nilai data.{$key} harus angka, true/false, atau kode tanpa spasi (huruf, angka, titik, strip, underscore; maksimal ".self::MAX_TEXT_LENGTH.' karakter).');

                return;
            }
        }
    }
}
