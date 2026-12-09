<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Mencatat SEMUA error dan akses ditolak (403, 404, 419, 429, 5xx, dst.) ke System Logs
 * kategori "error", baik dari admin panel maupun API, termasuk request ke route yang
 * tidak ada. Dipasang sebagai callback render pertama di bootstrap/app.php.
 *
 * Yang tidak dicatat: validasi form (ValidationException) dan redirect ke login
 * (AuthenticationException), karena itu alur normal pengguna, bukan error.
 *
 * Pengecualian: endpoint publik pengunjung (/api/v1/brochure*, /api/v1/sales*) tidak dicatat
 * demi privasi pengunjung (IP tidak boleh tersimpan).
 *
 * Tidak pernah menyimpan payload, query string, atau pesan exception internal
 * (pesan QueryException memuat nilai SQL); untuk error non-HTTP hanya kelas dan lokasi.
 */
class ErrorActivityLogger
{
    /**
     * API publik pengunjung (brosur dan sales) tidak boleh menyimpan data pengunjung, termasuk IP,
     * jadi errornya (404, 429, dst.) juga tidak dicatat.
     */
    private const PRIVACY_EXEMPT_PATHS = ['api/v1/brochure', 'api/v1/brochure/*', 'api/v1/sales', 'api/v1/sales/*'];

    private const LABELS = [
        400 => ['bad_request', 'Permintaan tidak valid'],
        401 => ['unauthorized', 'Tidak terautentikasi'],
        403 => ['forbidden', 'Akses ditolak'],
        404 => ['not_found', 'Halaman/data tidak ditemukan'],
        405 => ['method_not_allowed', 'Metode tidak diizinkan'],
        413 => ['payload_too_large', 'Ukuran data terlalu besar'],
        419 => ['csrf_expired', 'Sesi atau token CSRF kedaluwarsa'],
        429 => ['too_many_requests', 'Terlalu banyak permintaan'],
    ];

    public static function record(Throwable $e, Request $request): void
    {
        try {
            if ($request->is(self::PRIVACY_EXEMPT_PATHS)) {
                return;
            }

            $status = self::statusFor($e);

            if ($status === null || $status < 400) {
                return;
            }

            [$event, $label] = self::LABELS[$status] ?? ($status >= 500
                ? ['server_error', 'Error server']
                : ['client_error', 'Error klien']);

            $isServerError = $status >= 500;
            $source = $request->is('api/*') ? 'api' : 'admin';
            $path = '/'.ltrim($request->path(), '/');

            $context = [
                'status_code' => $status,
                'method' => strtoupper($request->method()),
                'path' => $path,
                'route_name' => (string) $request->route()?->getName(),
                'request_id' => $request->attributes->get('request_id'),
                'source' => $source,
            ];

            if ($e instanceof HttpExceptionInterface || $e instanceof AuthorizationException) {
                $message = trim($e->getMessage());

                if ($message !== '') {
                    $context['message'] = mb_substr($message, 0, 200);
                }
            }

            if ($isServerError) {
                $context['exception'] = $e::class;
                $context['location'] = basename($e->getFile()).':'.$e->getLine();
            }

            app(SystemActivityLogger::class)->log(
                category: 'error',
                event: $event,
                description: "{$status} {$label}".($isServerError ? ' ('.class_basename($e).')' : '')." pada {$context['method']} {$path}",
                subject: $source,
                user: self::userOf($request),
                request: $request,
                context: array_filter($context, fn ($value) => $value !== null && $value !== ''),
            );
        } catch (Throwable) {
            // Mencatat error tidak boleh menimbulkan error baru saat merender error.
        }
    }

    /**
     * Status HTTP yang akan dihasilkan handler Laravel, atau null kalau bukan error
     * yang perlu dicatat.
     */
    private static function statusFor(Throwable $e): ?int
    {
        return match (true) {
            $e instanceof ValidationException, $e instanceof AuthenticationException => null,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            $e instanceof AuthorizationException => 403,
            $e instanceof ModelNotFoundException, $e instanceof RecordsNotFoundException => 404,
            $e instanceof TokenMismatchException => 419,
            $e instanceof SuspiciousOperationException => 400,
            default => 500,
        };
    }

    private static function userOf(Request $request): ?User
    {
        try {
            $user = $request->user();

            return $user instanceof User ? $user : null;
        } catch (Throwable) {
            return null;
        }
    }
}
