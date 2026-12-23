<?php

use App\Http\Middleware\ApiV2ResponseHeaders;
use App\Http\Middleware\ApplyBrochureCors;
use App\Http\Middleware\AssignRequestId;
use App\Support\ApiErrorRenderer;
use App\Support\ErrorActivityLogger;
use App\Http\Middleware\AuthenticateApiWithKey;
use App\Http\Middleware\ApplyPublicApiSecuritySettings;
use App\Http\Middleware\CaptureCrudUndo;
use App\Http\Middleware\CheckBlockedIp;
use App\Http\Middleware\EnsureAdminPanelAccess;
use App\Http\Middleware\LogAdminDataActivity;
use App\Http\Middleware\LogApiActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

require_once __DIR__.'/../app/Support/helpers.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di-prepend agar berjalan sebelum HandleCors global.
        $middleware->prepend(ApplyBrochureCors::class);
        $middleware->prepend(AssignRequestId::class);

        $middleware->alias([
            'admin.panel.access' => EnsureAdminPanelAccess::class,
            'admin.data.log' => LogAdminDataActivity::class,
            'crud.undo.capture' => CaptureCrudUndo::class,
            'api.activity.log' => LogApiActivity::class,
            'api.blacklist' => CheckBlockedIp::class,
            'api.settings' => ApplyPublicApiSecuritySettings::class,
            'api.key' => AuthenticateApiWithKey::class,
            'api.v2' => ApiV2ResponseHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // Catat semua error dan akses ditolak (403/404/419/429/5xx) ke System Logs kategori "error".
        // Harus callback pertama dan mengembalikan null agar renderer di bawah tetap berjalan.
        $exceptions->render(function (Throwable $e, Request $request) {
            ErrorActivityLogger::record($e, $request);

            return null;
        });

        // Semua error di /api/* dirender ke format standar (docs/api-error-handling.md).
        // Didaftarkan pertama supaya mendahului handler PostTooLargeException di bawah.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (ApiErrorRenderer::shouldRender($request)) {
                return ApiErrorRenderer::render($e, $request);
            }
        });

        // Request melebihi post_max_size PHP: tampilkan pesan yang jelas, bukan halaman 413.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran file terlalu besar. Kompres file Anda lalu coba unggah lagi (gambar maksimal 2 MB).';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return back()->with('status', $message)->with('status_type', 'error');
        });
    })->create();
