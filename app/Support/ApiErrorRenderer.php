<?php

namespace App\Support;

use App\Exceptions\ApiException;
use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Satu-satunya tempat yang membentuk response error API (lihat docs/api-error-handling.md).
 * Tidak pernah mengirim stack trace, query, atau pesan exception internal ke klien.
 */
class ApiErrorRenderer
{
    /** @var array<int, array{0: string, 1: string}> status => [code, pesan default] */
    private const STATUSES = [
        400 => ['BAD_REQUEST', 'Permintaan tidak valid.'],
        401 => ['UNAUTHORIZED', 'Sesi tidak valid. Silakan login kembali.'],
        403 => ['FORBIDDEN', 'Anda tidak memiliki akses.'],
        404 => ['NOT_FOUND', 'Data tidak ditemukan.'],
        405 => ['METHOD_NOT_ALLOWED', 'Metode request tidak diizinkan.'],
        409 => ['RESOURCE_CONFLICT', 'Data bertentangan dengan data yang sudah ada.'],
        413 => ['PAYLOAD_TOO_LARGE', 'Ukuran data terlalu besar.'],
        415 => ['UNSUPPORTED_MEDIA_TYPE', 'Format data tidak didukung.'],
        422 => ['VALIDATION_ERROR', 'Periksa kembali data yang Anda masukkan.'],
        429 => ['TOO_MANY_REQUESTS', 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat.'],
        500 => ['INTERNAL_SERVER_ERROR', 'Terjadi kesalahan pada server. Silakan coba lagi.'],
        502 => ['EXTERNAL_SERVICE_ERROR', 'Layanan eksternal sedang bermasalah. Silakan coba lagi.'],
        503 => ['SERVICE_UNAVAILABLE', 'Layanan sedang tidak tersedia. Silakan coba lagi nanti.'],
        504 => ['GATEWAY_TIMEOUT', 'Server terlalu lama merespons. Silakan coba lagi.'],
    ];

    /** Status 4xx yang pesan abort()-nya memang ditulis untuk pengguna. */
    private const TRUSTED_MESSAGE_STATUSES = [400, 404, 409, 413, 415];

    public static function shouldRender(Request $request): bool
    {
        return $request->is('api/*');
    }

    public static function render(Throwable $e, Request $request): JsonResponse
    {
        $headers = [];
        $details = null;

        if ($e instanceof ValidationException) {
            $status = 422;
            $code = 'VALIDATION_ERROR';
            $message = self::STATUSES[422][1];
            $details = $e->errors();
        } elseif ($e instanceof AuthenticationException) {
            $status = 401;
            [$code, $message] = self::STATUSES[401];
        } elseif ($e instanceof ApiException) {
            $status = $e->getStatusCode();
            $code = $e->errorCode;
            $message = $e->getMessage();
            $details = $e->details;
            $headers = $e->getHeaders();
        } elseif ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$code, $default] = self::STATUSES[$status] ?? self::fallback($status);
            $message = self::userMessage($e, $status) ?? $default;
            $headers = $e->getHeaders();
        } else {
            $status = 500;
            [$code, $message] = self::STATUSES[500];
        }

        $requestId = (string) $request->attributes->get('request_id', AssignRequestId::generate());

        return response()->json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
            'meta' => [
                'timestamp' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                'path' => '/'.ltrim($request->path(), '/'),
                'requestId' => $requestId,
            ],
        ], $status, [...$headers, 'X-Request-Id' => $requestId]);
    }

    /** Pesan abort() hanya dipakai bila ditulis sengaja, bukan pesan bawaan framework. */
    private static function userMessage(HttpExceptionInterface $e, int $status): ?string
    {
        $message = trim($e->getMessage());

        if ($message === ''
            || ! in_array($status, self::TRUSTED_MESSAGE_STATUSES, true)
            || $e->getPrevious() !== null
            || str_starts_with($message, 'The route ')) {
            return null;
        }

        return $message;
    }

    /** @return array{0: string, 1: string} */
    private static function fallback(int $status): array
    {
        return $status >= 500 ? self::STATUSES[500] : self::STATUSES[400];
    }
}
