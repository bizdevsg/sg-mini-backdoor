<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Pewarnaan teks log untuk halaman System Logs.
 *
 * Teks log bisa berisi input pengguna, jadi setiap potongan di-escape dulu;
 * satu-satunya HTML yang ditambahkan adalah <span> pewarna dari kelas di bawah.
 */
class LogTextHighlighter
{
    private const METHOD_CLASSES = [
        'GET' => 'font-semibold text-sky-700',
        'POST' => 'font-semibold text-emerald-700',
        'PUT' => 'font-semibold text-amber-700',
        'PATCH' => 'font-semibold text-amber-700',
        'DELETE' => 'font-semibold text-red-700',
    ];

    private const GOOD_WORDS = 'berhasil|sukses|diaktifkan|aktif|valid|masuk|keluar|diizinkan|selesai';

    private const BAD_WORDS = 'gagal|dihapus|menghapus|hapus|diblokir|blokir|ditolak|error|nonaktif|dinonaktifkan|tidak valid|kedaluwarsa';

    private const CHANGE_WORDS = 'diubah|diperbarui|mengubah|ubah|update';

    private const ADD_WORDS = 'ditambahkan|dibuat|membuat|tambah|dikirim|diakses|diunduh';

    /** Warnai satu baris deskripsi log. */
    public static function text(?string $text): HtmlString
    {
        $text = (string) $text;

        $token = '"[^"]*"|\'[^\']*\'|(?<![\w\/])\/[\w\-.\/{}:]+|\b\d{1,3}(?:\.\d{1,3}){3}\b'
            .'|\b(?:GET|POST|PUT|PATCH|DELETE)\b'
            .'|\b(?:'.self::GOOD_WORDS.'|'.self::BAD_WORDS.'|'.self::CHANGE_WORDS.'|'.self::ADD_WORDS.')\b'
            .'|\b\d+(?:[.,]\d+)?\b';

        $pieces = preg_split('/('.$token.')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($pieces === false) {
            return new HtmlString(e($text));
        }

        $html = '';

        foreach ($pieces as $piece) {
            $class = self::textClass($piece);
            $html .= $class === null ? e($piece) : '<span class="'.$class.'">'.e($piece).'</span>';
        }

        return new HtmlString($html);
    }

    /**
     * Warnai JSON pretty-print: key, string, angka, boolean, null.
     *
     * @param  array<mixed>  $data
     */
    public static function json(array $data): HtmlString
    {
        $json = (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $pieces = preg_split(
            '/("(?:\\\\.|[^"\\\\])*"(?:\s*:)?|\b(?:true|false|null)\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/u',
            $json,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        $html = '';

        foreach ($pieces ?: [] as $piece) {
            $class = match (true) {
                (bool) preg_match('/^".*"\s*:$/su', $piece) => 'text-sky-700',
                str_starts_with($piece, '"') => 'text-emerald-700',
                $piece === 'true', $piece === 'false' => 'font-semibold text-violet-700',
                $piece === 'null' => 'italic text-smoke/50',
                (bool) preg_match('/^-?\d/', $piece) => 'text-amber-700',
                default => null,
            };

            $html .= $class === null ? e($piece) : '<span class="'.$class.'">'.e($piece).'</span>';
        }

        return new HtmlString($html);
    }

    private static function textClass(string $piece): ?string
    {
        return match (true) {
            str_starts_with($piece, '"'), str_starts_with($piece, "'") => 'text-amber-700',
            str_starts_with($piece, '/') => 'font-mono text-[0.92em] text-teal-700',
            (bool) preg_match('/^\d{1,3}(\.\d{1,3}){3}$/', $piece) => 'font-mono text-[0.92em] text-teal-700',
            isset(self::METHOD_CLASSES[$piece]) => self::METHOD_CLASSES[$piece],
            (bool) preg_match('/^\d+([.,]\d+)?$/', $piece) => 'font-semibold text-violet-700',
            self::isWord($piece, self::GOOD_WORDS) => 'font-semibold text-emerald-700',
            self::isWord($piece, self::BAD_WORDS) => 'font-semibold text-red-700',
            self::isWord($piece, self::CHANGE_WORDS) => 'font-semibold text-amber-700',
            self::isWord($piece, self::ADD_WORDS) => 'font-semibold text-sky-700',
            default => null,
        };
    }

    private static function isWord(string $piece, string $alternatives): bool
    {
        return (bool) preg_match('/^(?:'.$alternatives.')$/iu', $piece);
    }
}
