<?php

namespace App\Http\Controllers;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Builds QR codes in memory; nothing is written to storage or the database. */
class QrGeneratorController extends Controller
{
    private const SIZES = [256, 512, 1024];

    public function __invoke(Request $request): View
    {
        // Validated by hand: a redirect back on a GET form could loop on a bad bookmarked URL.
        $validator = Validator::make($request->query(), [
            // 500 characters stays within QR capacity even when every character takes 4 bytes.
            'content' => ['nullable', 'string', 'max:500'],
            'size' => ['nullable', 'integer', 'in:'.implode(',', self::SIZES)],
        ], [
            'content.max' => 'Teks atau link maksimal 500 karakter.',
            'size.in' => 'Pilih ukuran yang tersedia.',
        ]);

        $input = $validator->valid();
        $content = is_string($input['content'] ?? null) ? $input['content'] : '';
        $size = (int) ($input['size'] ?? 512);

        return view('tools.qr-generator', [
            'content' => $content,
            'size' => $size,
            'sizes' => self::SIZES,
            'qrDataUri' => $validator->passes() && $content !== '' ? $this->dataUri($content, $size) : null,
        ])->withErrors($validator);
    }

    private function dataUri(string $content, int $size): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 4), new SvgImageBackEnd()));
        $svg = $writer->writeString($content, 'UTF-8', ErrorCorrectionLevel::M());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
