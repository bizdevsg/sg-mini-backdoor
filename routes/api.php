<?php

use App\Http\Controllers\Api\BannerApiController;
use App\Http\Controllers\Api\BannerPromoApiController;
use App\Http\Controllers\Api\BeritaApiController;
use App\Http\Controllers\Api\BeritaCategoryApiController;
use App\Http\Controllers\Api\BrochureEventApiController;
use App\Http\Controllers\Api\BrochureVideoApiController;
use App\Http\Controllers\Api\ClientAreaApiController;
use App\Http\Controllers\Api\ClientAreaTiktokVideoApiController;
use App\Http\Controllers\Api\CompanyProfileController;
use App\Http\Controllers\Api\EbookApiController;
use App\Http\Controllers\Api\EbookCategoryApiController;
use App\Http\Controllers\Api\GlossaryApiController;
use App\Http\Controllers\Api\InformasiApiController;
use App\Http\Controllers\Api\JadwalLiveApiController;
use App\Http\Controllers\Api\LegalitasApiController;
use App\Http\Controllers\Api\MassageApiController;
use App\Http\Controllers\Api\PenghargaanApiController;
use App\Http\Controllers\Api\PrivacyPolicyApiController;
use App\Http\Controllers\Api\ProdukApiController;
use App\Http\Controllers\Api\SalesApiController;
use App\Http\Controllers\Api\SignalApiController;
use App\Http\Controllers\Api\SignalCategoryApiController;
use App\Http\Controllers\Api\TermsAndConditionsApiController;
use App\Http\Controllers\Api\TradingviewSymbolApiController;
use App\Http\Controllers\Api\TutorialVideoApiController;
use App\Http\Controllers\Api\WakilPialangApiController;
use App\Http\Controllers\Api\V2\BeritaV2Controller;
use App\Http\Controllers\Api\V2\JadwalLiveV2Controller;
use App\Http\Controllers\Api\V2\PengumumanV2Controller;
use App\Http\Controllers\Api\WakilPialangCategoryApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.activity.log', 'api.blacklist', 'api.settings', 'api.key'])->group(function () {
    Route::prefix('client-area')->group(function () {
        Route::get('/', [ClientAreaApiController::class, 'show']);
    });

    Route::prefix('video-tiktok')->group(function () {
        Route::get('/', [ClientAreaTiktokVideoApiController::class, 'index'])->defaults('platform', 'tiktok');
    });

    Route::get('video-client-area', [\App\Http\Controllers\Api\ClientAreaVideoApiController::class, 'index']);

    Route::prefix('video-youtube')->group(function () {
        Route::get('/', [ClientAreaTiktokVideoApiController::class, 'index'])->defaults('platform', 'youtube');
    });

    Route::prefix('video-tutorial')->group(function () {
        Route::get('/', [TutorialVideoApiController::class, 'index']);
        Route::get('/{slug}', [TutorialVideoApiController::class, 'show']);
    });

    Route::prefix('banner')->group(function () {
        Route::get('/', [BannerApiController::class, 'index'])->defaults('bannerType', 'mini_micro');
        Route::get('/{slug}', [BannerApiController::class, 'show'])->defaults('bannerType', 'mini_micro');
    });

    Route::prefix('banner-promo')->group(function () {
        Route::get('/', [BannerPromoApiController::class, 'index']);
    });

    Route::prefix('banner-reguler')->group(function () {
        Route::get('/', [BannerApiController::class, 'index'])->defaults('bannerType', 'regular');
        Route::get('/{slug}', [BannerApiController::class, 'show'])->defaults('bannerType', 'regular');
    });

    Route::prefix('produk/{section}')
        ->whereIn('section', ['spa', 'jfx', 'prime'])
        ->group(function () {
            Route::get('/', [ProdukApiController::class, 'index']);
            Route::get('/{slug}', [ProdukApiController::class, 'show']);
        });

    Route::prefix('pengumuman')->group(function () {
        Route::get('/', [InformasiApiController::class, 'index']);
        Route::get('/{slug}', [InformasiApiController::class, 'show']);
    });

    Route::prefix('ebook')->group(function () {
        Route::get('/categories', [EbookCategoryApiController::class, 'index']);
        Route::get('/categories/{slug}', [EbookCategoryApiController::class, 'show']);
        Route::get('/categories/{slug}/detail', [EbookCategoryApiController::class, 'detail']);
        Route::get('/', [EbookApiController::class, 'index']);
        Route::get('/{slug}', [EbookApiController::class, 'show']);
    });

    Route::prefix('signal')->group(function () {
        Route::get('/categories', [SignalCategoryApiController::class, 'index']);
        Route::get('/categories/{slug}', [SignalCategoryApiController::class, 'show']);
        Route::get('/categories/{slug}/detail', [SignalCategoryApiController::class, 'detail']);
        Route::get('/', [SignalApiController::class, 'index']);
        Route::get('/{uuid}', [SignalApiController::class, 'show'])->whereUuid('uuid');
    });

    Route::prefix('berita')->group(function () {
        Route::get('/categories', [BeritaCategoryApiController::class, 'index']);
        Route::get('/categories/{slug}', [BeritaCategoryApiController::class, 'show']);
        Route::get('/categories/{slug}/detail', [BeritaCategoryApiController::class, 'detail']);
        Route::get('/', [BeritaApiController::class, 'index']);
        Route::get('/{slug}', [BeritaApiController::class, 'show']);
    });

    Route::prefix('penghargaan')->group(function () {
        Route::get('/', [PenghargaanApiController::class, 'index']);
        Route::get('/{slug}', [PenghargaanApiController::class, 'show']);
    });

    Route::prefix('legalitas')->group(function () {
        Route::get('/', [LegalitasApiController::class, 'index']);
        Route::get('/{slug}', [LegalitasApiController::class, 'show']);
    });

    Route::prefix('company-profile')->group(function () {
        Route::get('/', [CompanyProfileController::class, 'show']);
    });

    Route::prefix('terms-and-conditions')->group(function () {
        Route::get('/', [TermsAndConditionsApiController::class, 'show']);
    });

    Route::prefix('privacy-policy')->group(function () {
        Route::get('/', [PrivacyPolicyApiController::class, 'show']);
    });

    Route::prefix('tradingview-symbol')->group(function () {
        Route::get('/', [TradingviewSymbolApiController::class, 'index']);
        Route::get('/{symbolWs}', [TradingviewSymbolApiController::class, 'show']);
    });

    Route::prefix('wakil-pialang-berjangka')->group(function () {
        Route::get('/categories', [WakilPialangCategoryApiController::class, 'index']);
        Route::get('/categories/{slug}', [WakilPialangCategoryApiController::class, 'show']);
        Route::get('/categories/{slug}/detail', [WakilPialangCategoryApiController::class, 'detail']);
        Route::get('/', [WakilPialangApiController::class, 'index']);
        Route::get('/{slug}', [WakilPialangApiController::class, 'show']);
    });

    Route::prefix('jadwal-live')->group(function () {
        Route::get('/', [JadwalLiveApiController::class, 'index']);
        Route::get('/{id}', [JadwalLiveApiController::class, 'show'])->whereNumber('id');
    });

    Route::prefix('glosarium')->group(function () {
        Route::get('/', [GlossaryApiController::class, 'index']);
        Route::get('/{slug}', [GlossaryApiController::class, 'show']);
    });

    Route::prefix('massages')->group(function () {
        Route::post('/', [MassageApiController::class, 'store'])
            ->middleware('throttle:contact-form');
    });
});

// API v2: berjalan berdampingan dengan v1 (v1 tidak berubah). Memakai cache JSON dan API key yang sama,
// tetapi dengan envelope seragam, ETag/304, rate limit dengan header, ?lang, ?fields, ?sort, dan validasi query.
// Dokumentasi: docs/api-v2.md
Route::prefix('v2')
    ->middleware(['api.activity.log', 'api.blacklist', 'api.settings', 'api.key', 'throttle:api-v2', 'api.v2'])
    ->group(function () {
        Route::prefix('berita')->group(function () {
            Route::get('/', [BeritaV2Controller::class, 'index']);
            Route::get('/{slug}', [BeritaV2Controller::class, 'show']);
        });

        Route::prefix('pengumuman')->group(function () {
            Route::get('/', [PengumumanV2Controller::class, 'index']);
            Route::get('/{slug}', [PengumumanV2Controller::class, 'show']);
        });

        Route::prefix('jadwal-live')->group(function () {
            Route::get('/', [JadwalLiveV2Controller::class, 'index']);
            Route::get('/{id}', [JadwalLiveV2Controller::class, 'show'])->whereNumber('id');
        });

        // Brosur interaktif. Tidak ada route daftar sales.
        Route::get('/sales/{slug}', [SalesApiController::class, 'show'])
            ->middleware('throttle:brochure-sales');

        Route::prefix('brochure')->group(function () {
            Route::post('/events', [BrochureEventApiController::class, 'store'])
                ->middleware('throttle:brochure-events');
            Route::get('/videos', [BrochureVideoApiController::class, 'index'])
                ->middleware('throttle:brochure-videos');
            Route::get('/testimonials', [\App\Http\Controllers\Api\BrochureContentApiController::class, 'testimonials'])
                ->middleware('throttle:brochure-content');
            Route::get('/products', [\App\Http\Controllers\Api\BrochureContentApiController::class, 'products'])
                ->middleware('throttle:brochure-content');
        });
    });
