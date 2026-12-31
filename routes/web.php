<?php

use App\Http\Controllers\ApiDocumentationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\BeritaCategoryController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\BlockedIpController;
use App\Http\Controllers\BrochureStatsController;
use App\Http\Controllers\BrochureVideoController;
use App\Http\Controllers\ClientAreaSettingController;
use App\Http\Controllers\ClientAreaTiktokVideoController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CrudUndoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EbookCategoryController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\InformasiController;
use App\Http\Controllers\JadwalLiveController;
use App\Http\Controllers\LegalitasController;
use App\Http\Controllers\PenghargaanController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SignalCategoryController;
use App\Http\Controllers\SignalController;
use App\Http\Controllers\SystemLogController;
use App\Http\Controllers\TermsAndConditionsController;
use App\Http\Controllers\TinyMceImageController;
use App\Http\Controllers\TradingviewSymbolController;
use App\Http\Controllers\TutorialVideoController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WakilPialangCategoryController;
use App\Http\Controllers\WakilPialangController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->user()?->adminLandingRouteName() ?? 'dashboard');
});

Route::middleware(['auth', 'admin.panel.access', 'admin.data.log', 'crud.undo.capture'])->group(function () {
    Route::resource('video-tutorial', TutorialVideoController::class)->parameters(['video-tutorial' => 'tutorialVideo'])->except('show')->middleware('can:manage-user-management');
    Route::resource('glosarium', GlossaryController::class)->parameters(['glosarium' => 'glossary'])->except('show');
    Route::resource('jadwal-live', JadwalLiveController::class)->parameters(['jadwal-live' => 'jadwalLive'])->except('show');
    Route::post('/jadwal-live/{jadwalLive}/notifikasi', [JadwalLiveController::class, 'notify'])
        ->middleware('can:send-push-notification')
        ->name('jadwal-live.notify');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/crud-undo', CrudUndoController::class)->name('crud-undo.perform');
    Route::get('/tools/qr-generator', \App\Http\Controllers\QrGeneratorController::class)->name('tools.qr-generator');
    Route::prefix('banner')
        ->name('banner.')
        ->group(function () {
            Route::get('/', [BannerController::class, 'index'])->name('index');
            Route::get('/create', [BannerController::class, 'create'])->name('create');
            Route::post('/', [BannerController::class, 'store'])->name('store');
            Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
            Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
            Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('banner-mini-micro')
        ->name('banner-mini-micro.')
        ->group(function () {
            Route::get('/', [BannerController::class, 'index'])->name('index');
            Route::get('/create', [BannerController::class, 'create'])->name('create');
            Route::post('/', [BannerController::class, 'store'])->name('store');
            Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
            Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
            Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('produk/{section}')
        ->whereIn('section', ['spa', 'jfx', 'prime'])
        ->name('produk.')
        ->group(function () {
            Route::get('/', [ProdukController::class, 'index'])->name('index');
            Route::get('/create', [ProdukController::class, 'create'])->name('create');
            Route::post('/', [ProdukController::class, 'store'])->name('store');
            Route::get('/{produk}', [ProdukController::class, 'show'])->name('show');
            Route::get('/{produk}/edit', [ProdukController::class, 'edit'])->name('edit');
            Route::put('/{produk}', [ProdukController::class, 'update'])->name('update');
            Route::delete('/{produk}', [ProdukController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('pengumuman')
        ->name('pengumuman.')
        ->group(function () {
            Route::get('/', [InformasiController::class, 'index'])->name('index');
            Route::get('/create', [InformasiController::class, 'create'])->name('create');
            Route::post('/', [InformasiController::class, 'store'])->name('store');
            Route::get('/{informasi}', [InformasiController::class, 'show'])->name('show');
            Route::get('/{informasi}/edit', [InformasiController::class, 'edit'])->name('edit');
            Route::put('/{informasi}', [InformasiController::class, 'update'])->name('update');
            Route::delete('/{informasi}', [InformasiController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('ebook')
        ->name('ebook.')
        ->group(function () {
            Route::get('/{ebookCategory}', [EbookController::class, 'index'])->name('index');
            Route::get('/{ebookCategory}/create', [EbookController::class, 'create'])->name('create');
            Route::post('/{ebookCategory}', [EbookController::class, 'store'])->name('store');
            Route::get('/{ebookCategory}/{ebook}', [EbookController::class, 'show'])->name('show');
            Route::get('/{ebookCategory}/{ebook}/edit', [EbookController::class, 'edit'])->name('edit');
            Route::put('/{ebookCategory}/{ebook}', [EbookController::class, 'update'])->name('update');
            Route::delete('/{ebookCategory}/{ebook}', [EbookController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('signal')
        ->name('signal.')
        ->group(function () {
            Route::get('/{signalCategory}', [SignalController::class, 'index'])->name('index');
            Route::get('/{signalCategory}/create', [SignalController::class, 'create'])->name('create');
            Route::post('/{signalCategory}', [SignalController::class, 'store'])->name('store');
            Route::get('/{signalCategory}/{signal:uuid}', [SignalController::class, 'show'])->whereUuid('signal')->name('show');
            Route::get('/{signalCategory}/{signal:uuid}/edit', [SignalController::class, 'edit'])->whereUuid('signal')->name('edit');
            Route::put('/{signalCategory}/{signal:uuid}', [SignalController::class, 'update'])->whereUuid('signal')->name('update');
            Route::delete('/{signalCategory}/{signal:uuid}', [SignalController::class, 'destroy'])->whereUuid('signal')->name('destroy');
        });
    Route::prefix('kategori-signal')
        ->name('signal-categories.')
        ->group(function () {
            Route::get('/', [SignalCategoryController::class, 'index'])->name('index');
            Route::get('/create', [SignalCategoryController::class, 'create'])->name('create');
            Route::post('/', [SignalCategoryController::class, 'store'])->name('store');
            Route::get('/{signalCategory}/edit', [SignalCategoryController::class, 'edit'])->name('edit');
            Route::put('/{signalCategory}', [SignalCategoryController::class, 'update'])->name('update');
            Route::delete('/{signalCategory}', [SignalCategoryController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('berita')
        ->name('berita.')
        ->group(function () {
            Route::get('/{beritaCategory}', [BeritaController::class, 'index'])->name('index');
            Route::get('/{beritaCategory}/create', [BeritaController::class, 'create'])->name('create');
            Route::post('/{beritaCategory}', [BeritaController::class, 'store'])->name('store');
            Route::get('/{beritaCategory}/{berita}', [BeritaController::class, 'show'])->name('show');
            Route::get('/{beritaCategory}/{berita}/edit', [BeritaController::class, 'edit'])->name('edit');
            Route::put('/{beritaCategory}/{berita}', [BeritaController::class, 'update'])->name('update');
            Route::delete('/{beritaCategory}/{berita}', [BeritaController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('kategori-berita')
        ->name('berita-categories.')
        ->group(function () {
            Route::get('/', [BeritaCategoryController::class, 'index'])->name('index');
            Route::get('/create', [BeritaCategoryController::class, 'create'])->name('create');
            Route::post('/', [BeritaCategoryController::class, 'store'])->name('store');
            Route::get('/{beritaCategory}/edit', [BeritaCategoryController::class, 'edit'])->name('edit');
            Route::put('/{beritaCategory}', [BeritaCategoryController::class, 'update'])->name('update');
            Route::delete('/{beritaCategory}', [BeritaCategoryController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('kategori-ebook')
        ->name('ebook-categories.')
        ->group(function () {
            Route::get('/', [EbookCategoryController::class, 'index'])->name('index');
            Route::get('/create', [EbookCategoryController::class, 'create'])->name('create');
            Route::post('/', [EbookCategoryController::class, 'store'])->name('store');
            Route::get('/{ebookCategory}/edit', [EbookCategoryController::class, 'edit'])->name('edit');
            Route::put('/{ebookCategory}', [EbookCategoryController::class, 'update'])->name('update');
            Route::delete('/{ebookCategory}', [EbookCategoryController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('wakil-pialang-berjangka')
        ->name('wakil-pialang.')
        ->group(function () {
            Route::get('/{wakilPialangCategory}', [WakilPialangController::class, 'index'])->name('index');
            Route::get('/{wakilPialangCategory}/batch/create', [WakilPialangController::class, 'createBatch'])->name('batch.create');
            Route::post('/{wakilPialangCategory}/batch', [WakilPialangController::class, 'storeBatch'])->name('batch.store');
            Route::get('/{wakilPialangCategory}/{wakilPialang}/edit', [WakilPialangController::class, 'edit'])->name('edit');
            Route::put('/{wakilPialangCategory}/{wakilPialang}', [WakilPialangController::class, 'update'])->name('update');
            Route::delete('/{wakilPialangCategory}/{wakilPialang}', [WakilPialangController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('kategori-wakil-pialang')
        ->name('wakil-pialang-categories.')
        ->group(function () {
            Route::get('/', [WakilPialangCategoryController::class, 'index'])->name('index');
            Route::get('/create', [WakilPialangCategoryController::class, 'create'])->name('create');
            Route::post('/', [WakilPialangCategoryController::class, 'store'])->name('store');
            Route::get('/{wakilPialangCategory}/edit', [WakilPialangCategoryController::class, 'edit'])->name('edit');
            Route::put('/{wakilPialangCategory}', [WakilPialangCategoryController::class, 'update'])->name('update');
            Route::delete('/{wakilPialangCategory}', [WakilPialangCategoryController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('penghargaan')
        ->name('penghargaan.')
        ->group(function () {
            Route::get('/', [PenghargaanController::class, 'index'])->name('index');
            Route::get('/create', [PenghargaanController::class, 'create'])->name('create');
            Route::post('/', [PenghargaanController::class, 'store'])->name('store');
            Route::get('/{penghargaan}/edit', [PenghargaanController::class, 'edit'])->name('edit');
            Route::put('/{penghargaan}', [PenghargaanController::class, 'update'])->name('update');
            Route::delete('/{penghargaan}', [PenghargaanController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('legalitas')
        ->name('legalitas.')
        ->group(function () {
            Route::get('/', [LegalitasController::class, 'index'])->name('index');
            Route::get('/create', [LegalitasController::class, 'create'])->name('create');
            Route::post('/', [LegalitasController::class, 'store'])->name('store');
            Route::get('/{legalitas}/edit', [LegalitasController::class, 'edit'])->name('edit');
            Route::put('/{legalitas}', [LegalitasController::class, 'update'])->name('update');
            Route::delete('/{legalitas}', [LegalitasController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('kode-tradingview')
        ->name('tradingview.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [TradingviewSymbolController::class, 'index'])->name('index');
            Route::get('/create', [TradingviewSymbolController::class, 'create'])->name('create');
            Route::post('/', [TradingviewSymbolController::class, 'store'])->name('store');
            Route::get('/{tradingviewSymbol}/edit', [TradingviewSymbolController::class, 'edit'])->name('edit');
            Route::put('/{tradingviewSymbol}', [TradingviewSymbolController::class, 'update'])->name('update');
            Route::delete('/{tradingviewSymbol}', [TradingviewSymbolController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('profil-perusahaan')
        ->name('company-profile.')
        ->group(function () {
            Route::get('/', [CompanyProfileController::class, 'show'])->name('show');
            Route::put('/', [CompanyProfileController::class, 'update'])->name('update');
        });
    Route::prefix('syarat-dan-ketentuan')
        ->name('terms-and-conditions.')
        ->group(function () {
            Route::get('/', [TermsAndConditionsController::class, 'show'])->name('show');
            Route::put('/', [TermsAndConditionsController::class, 'update'])->name('update');
        });
    Route::prefix('kebijakan-privasi')
        ->name('privacy-policy.')
        ->group(function () {
            Route::get('/', [PrivacyPolicyController::class, 'show'])->name('show');
            Route::put('/', [PrivacyPolicyController::class, 'update'])->name('update');
        });
    Route::prefix('user-management')
        ->name('user-management.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [UserManagementController::class, 'index'])->name('index');
            Route::get('/create', [UserManagementController::class, 'create'])->name('create');
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('dokumentasi-api')
        ->name('api-documentation.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [ApiDocumentationController::class, 'show'])->name('show');
            Route::post('/pdf', [ApiDocumentationController::class, 'pdf'])->name('pdf');
            Route::get('/{section}', [ApiDocumentationController::class, 'section'])->name('section');
        });
    Route::prefix('client-area')
        ->name('client-area.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [ClientAreaSettingController::class, 'show'])->name('show');
            Route::put('/', [ClientAreaSettingController::class, 'update'])->name('update');
            Route::put('/api-security', [ClientAreaSettingController::class, 'updateApiSecurity'])->name('update-api-security');
        });
    Route::prefix('video-tiktok')
        ->name('tiktok-videos.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [ClientAreaTiktokVideoController::class, 'index'])->name('index');
            Route::get('/create', [ClientAreaTiktokVideoController::class, 'create'])->name('create');
            Route::post('/', [ClientAreaTiktokVideoController::class, 'store'])->name('store');
            Route::get('/{clientAreaTiktokVideo}/edit', [ClientAreaTiktokVideoController::class, 'edit'])->name('edit');
            Route::put('/{clientAreaTiktokVideo}', [ClientAreaTiktokVideoController::class, 'update'])->name('update');
            Route::delete('/{clientAreaTiktokVideo}', [ClientAreaTiktokVideoController::class, 'destroy'])->name('destroy');
        });
    Route::resource('video-client-area', \App\Http\Controllers\ClientAreaVideoController::class)
        ->except('show')
        ->names('client-area-videos')
        ->parameters(['video-client-area' => 'clientAreaVideo'])
        ->middleware('can:manage-user-management');
    Route::prefix('notifikasi')
        ->name('push-notifications.')
        ->middleware('can:send-push-notification')
        ->group(function () {
            Route::get('/', [PushNotificationController::class, 'index'])->name('index');
            Route::get('/create', [PushNotificationController::class, 'create'])->name('create');
            Route::post('/', [PushNotificationController::class, 'store'])->name('store');
            Route::post('/tes', [PushNotificationController::class, 'test'])->name('test');
            Route::post('/{pushNotification}/retry', [PushNotificationController::class, 'retry'])->name('retry');
        });
    Route::prefix('blacklist-ip')
        ->name('blacklist-ip.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/', [BlockedIpController::class, 'index'])->name('index');
            Route::post('/', [BlockedIpController::class, 'store'])->name('store');
            Route::delete('/{blockedIp}', [BlockedIpController::class, 'destroy'])->name('destroy');
        });
    Route::prefix('system-logs')
        ->name('system-logs.')
        ->middleware('can:manage-user-management')
        ->group(function () {
            Route::get('/{category}', [SystemLogController::class, 'show'])
                ->whereIn('category', ['login', 'api', 'data', 'error'])
                ->name('show');
        });
    Route::view('/brosur', 'brochure.index')
        ->middleware('can:manage-brochure')
        ->name('brochure.index');
    Route::get('/brosur/statistik', [BrochureStatsController::class, 'index'])
        ->middleware('can:manage-brochure')
        ->name('brochure-stats.index');
    Route::prefix('brosur/video')
        ->name('brochure-videos.')
        ->middleware('can:manage-brochure')
        ->group(function () {
            Route::get('/', [BrochureVideoController::class, 'index'])->name('index');
            Route::get('/create', [BrochureVideoController::class, 'create'])->name('create');
            Route::post('/', [BrochureVideoController::class, 'store'])->name('store');
            Route::get('/{brochureVideo}/edit', [BrochureVideoController::class, 'edit'])->name('edit');
            Route::put('/{brochureVideo}', [BrochureVideoController::class, 'update'])->name('update');
            Route::patch('/{brochureVideo}/status', [BrochureVideoController::class, 'updateStatus'])->name('status');
            Route::patch('/{brochureVideo}/move', [BrochureVideoController::class, 'move'])->name('move');
            Route::delete('/{brochureVideo}', [BrochureVideoController::class, 'destroy'])->name('destroy');
        });
    foreach ([
        'testimoni' => ['brochure-testimonials', \App\Http\Controllers\BrochureTestimonialController::class, 'testimonial'],
        'specs-produk' => ['brochure-products', \App\Http\Controllers\BrochureProductController::class, 'product'],
    ] as $path => [$name, $controller, $parameter]) {
        Route::prefix("brosur/{$path}")
            ->name("{$name}.")
            ->middleware('can:manage-brochure')
            ->group(function () use ($controller, $parameter) {
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get("/{{$parameter}}/edit", [$controller, 'edit'])->name('edit');
                Route::put("/{{$parameter}}", [$controller, 'update'])->name('update');
                Route::patch("/{{$parameter}}/status", [$controller, 'updateStatus'])->name('status');
                Route::delete("/{{$parameter}}", [$controller, 'destroy'])->name('destroy');
            });
    }
    Route::prefix('brosur/sales')
        ->name('sales.')
        ->middleware('can:manage-brochure')
        ->group(function () {
            Route::get('/', [SalesController::class, 'index'])->name('index');
            Route::get('/create', [SalesController::class, 'create'])->name('create');
            Route::post('/', [SalesController::class, 'store'])->name('store');
            Route::get('/{sales}/edit', [SalesController::class, 'edit'])->name('edit');
            Route::put('/{sales}', [SalesController::class, 'update'])->name('update');
            Route::patch('/{sales}/status', [SalesController::class, 'updateStatus'])->name('status');
            Route::delete('/{sales}', [SalesController::class, 'destroy'])->name('destroy');
        });
    Route::post('/tinymce/images', TinyMceImageController::class)->name('tinymce.images.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

// Outside crud.undo.capture on purpose: account changes (incl. password) must never be undoable.
Route::middleware(['auth', 'admin.panel.access', 'admin.data.log'])->group(function () {
    Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [\App\Http\Controllers\ProfileController::class, 'update'])
        ->middleware('throttle:6,1,profile-info')
        ->name('profile.update');
    Route::put('/profil/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1,profile-password')
        ->name('profile.password');

    Route::controller(\App\Http\Controllers\TwoFactorController::class)->group(function () {
        Route::middleware('throttle:6,1,two-factor-settings')->group(function () {
            Route::post('/profil/2fa', 'store')->name('profile.2fa.enable');
            Route::post('/profil/2fa/konfirmasi', 'confirm')->name('profile.2fa.confirm');
            Route::post('/profil/2fa/kode-cadangan', 'recoveryCodes')->name('profile.2fa.recovery-codes');
            Route::post('/profil/2fa/matikan', 'disable')->name('profile.2fa.disable');
        });
        Route::post('/user-management/{user}/reset-2fa', 'reset')
            ->middleware('can:manage-user-management')
            ->name('user-management.two-factor.reset');
    });
});

require __DIR__.'/auth.php';
