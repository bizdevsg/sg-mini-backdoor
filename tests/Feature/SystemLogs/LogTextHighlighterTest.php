<?php

use App\Support\LogTextHighlighter;

it('colors methods, paths, ips, numbers and status words in a description', function () {
    $html = (string) LogTextHighlighter::text('GET /api/v1/banner dari 203.0.113.7 gagal 3 kali, banner dihapus');

    expect($html)
        ->toContain('<span class="font-semibold text-sky-700">GET</span>')
        ->toContain('<span class="font-mono text-[0.92em] text-teal-700">/api/v1/banner</span>')
        ->toContain('<span class="font-mono text-[0.92em] text-teal-700">203.0.113.7</span>')
        ->toContain('<span class="font-semibold text-red-700">gagal</span>')
        ->toContain('<span class="font-semibold text-violet-700">3</span>')
        ->toContain('<span class="font-semibold text-red-700">dihapus</span>');
});

it('escapes html coming from user input', function () {
    $html = (string) LogTextHighlighter::text('Banner "<script>alert(1)</script>" diubah <b>x</b>');

    expect($html)
        ->not->toContain('<script>')
        ->not->toContain('<b>')
        ->toContain('&lt;script&gt;')
        ->toContain('<span class="font-semibold text-amber-700">diubah</span>');
});

it('keeps the original text intact once the markup is stripped', function () {
    $text = 'Client Area Development diaktifkan oleh "Budi" pada /client-area (200 OK).';

    expect(strip_tags((string) LogTextHighlighter::text($text)))->toBe(e($text));
});

it('colors json keys, strings, numbers, booleans and null', function () {
    $html = (string) LogTextHighlighter::json(['method' => 'GET', 'status_code' => 200, 'ok' => true, 'note' => null, 'x' => '<i>']);

    expect($html)
        ->toContain('<span class="text-sky-700">&quot;method&quot;:</span>')
        ->toContain('<span class="text-emerald-700">&quot;GET&quot;</span>')
        ->toContain('<span class="text-amber-700">200</span>')
        ->toContain('<span class="font-semibold text-violet-700">true</span>')
        ->toContain('<span class="italic text-smoke/50">null</span>')
        ->not->toContain('<i>');
});
