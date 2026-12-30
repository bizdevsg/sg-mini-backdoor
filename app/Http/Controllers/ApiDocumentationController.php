<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApiDocumentation\DownloadApiDocumentationRequest;
use App\Support\SystemActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ApiDocumentationController extends Controller
{
    public function __construct(
        private readonly SystemActivityLogger $systemActivityLogger,
    ) {}

    public function show(): RedirectResponse
    {
        return redirect()->route('api-documentation.section', [
            'section' => 'getting-started',
        ]);
    }

    public function section(string $section): View
    {
        return view('api-documentation.show', $this->sectionDocumentationData($section));
    }

    public function pdf(DownloadApiDocumentationRequest $request): View
    {
        $validated = $request->validated();
        $requestedAt = now('Asia/Jakarta');

        $this->systemActivityLogger->log(
            category: 'data',
            event: 'data_download',
            description: "Download dokumentasi API (PDF) untuk keperluan \"{$validated['purpose']}\", diberikan kepada {$validated['recipient']}.",
            subject: 'api-documentation',
            user: $request->user(),
            request: $request,
            context: [
                'purpose' => $validated['purpose'],
                'recipient' => $validated['recipient'],
            ],
        );

        return view('api-documentation.pdf', [
            ...$this->allDocumentationData(),
            'requestedPurpose' => $validated['purpose'],
            'requestedRecipient' => $validated['recipient'],
            'requestedByName' => $request->user()?->name ?? 'Unknown',
            'requestedAt' => $requestedAt,
        ]);
    }

    /**
     * @return array<string, array{key: string, label: string, short_label: string, partial: string, dot_class: string}>
     */
    private function sections(): array
    {
        return [
            'getting-started' => [
                'key' => 'getting-started',
                'label' => 'Getting Started',
                'short_label' => 'Getting Started',
                'partial' => 'api-documentation.partials.getting-started',
                'dot_class' => 'bg-emerald-400',
            ],
            'authentication' => [
                'key' => 'authentication',
                'label' => 'Authentication',
                'short_label' => 'Authentication',
                'partial' => 'api-documentation.partials.authentication',
                'dot_class' => 'bg-gold',
            ],
            'endpoints' => [
                'key' => 'endpoints',
                'label' => 'Endpoints',
                'short_label' => 'Endpoints',
                'partial' => 'api-documentation.partials.endpoints',
                'dot_class' => 'bg-blue-400',
            ],
            'query-params' => [
                'key' => 'query-params',
                'label' => 'Query Params',
                'short_label' => 'Query Params',
                'partial' => 'api-documentation.partials.query-params',
                'dot_class' => 'bg-purple-400',
            ],
            'examples' => [
                'key' => 'examples',
                'label' => 'cURL Examples',
                'short_label' => 'cURL Examples',
                'partial' => 'api-documentation.partials.examples',
                'dot_class' => 'bg-orange-400',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionDocumentationData(string $section): array
    {
        $sections = $this->sections();
        abort_unless(array_key_exists($section, $sections), 404);

        return [
            ...$this->sharedDocumentationData(),
            'docSections' => array_values($sections),
            'currentDocSection' => $sections[$section],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function allDocumentationData(): array
    {
        $sections = $this->sections();

        return [
            ...$this->sharedDocumentationData(),
            'docSections' => array_values($sections),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sharedDocumentationData(): array
    {
        $sections = $this->sections();

        $apiBaseUrl = url('/api/v1');
        $apiKeyHeader = (string) config('api-auth.header', 'X-API-Key');
        $apiKeyHash = (string) config('api-auth.key_hash', '');
        $apiKeyConfigured = preg_match('/\A[a-f0-9]{64}\z/iD', $apiKeyHash) === 1;
        $apiKeyPlaceholder = 'your-api-key';
        $mobileClientHeader = 'X-Client-Type';
        $mobileClientValue = 'mobile-app';
        $webOriginExample = 'https://frontend-prod.test';

        $endpointGroups = [
            [
                'title' => 'System Settings',
                'description' => 'List API System Settings',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/client-area', 'notes' => 'Status client area, Tawk.to, dan Trade Pilot Development/Production. Web wajib kirim Origin yang terdaftar. Mobile app wajib kirim X-Client-Type: mobile-app.'],
                ],
            ],
            [
                'title' => 'Banner',
                'description' => 'List API Banner',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/banner', 'notes' => 'List banner Mini Micro aktif (endpoint lama).'],
                    ['method' => 'GET', 'path' => '/banner/{slug}', 'notes' => 'Detail banner Mini Micro (endpoint lama).'],
                    ['method' => 'GET', 'path' => '/banner-reguler', 'notes' => 'List banner reguler aktif.'],
                    ['method' => 'GET', 'path' => '/banner-reguler/{slug}', 'notes' => 'Detail banner reguler.'],
                ],
            ],
            [
                'title' => 'Produk',
                'description' => 'List API Produk',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/produk/spa', 'notes' => 'List produk bilateral SPA.'],
                    ['method' => 'GET', 'path' => '/produk/spa/{slug}', 'notes' => 'Detail produk SPA.'],
                    ['method' => 'GET', 'path' => '/produk/jfx', 'notes' => 'List produk multilateral JFX.'],
                    ['method' => 'GET', 'path' => '/produk/jfx/{slug}', 'notes' => 'Detail produk JFX.'],
                    ['method' => 'GET', 'path' => '/produk/prime', 'notes' => 'List produk Akun Prime.'],
                    ['method' => 'GET', 'path' => '/produk/prime/{slug}', 'notes' => 'Detail produk Akun Prime.'],
                ],
            ],
            [
                'title' => 'Pengumuman',
                'description' => 'List API Pengumuman',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/pengumuman', 'notes' => 'List pengumuman.'],
                    ['method' => 'GET', 'path' => '/pengumuman/{slug}', 'notes' => 'Detail pengumuman.'],
                ],
            ],
            [
                'title' => 'Ebook',
                'description' => 'List API Ebook',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/ebook', 'notes' => 'List ebook, dukung `search`, `category`, dan pagination.'],
                    ['method' => 'GET', 'path' => '/ebook/{slug}', 'notes' => 'Detail ebook.'],
                    ['method' => 'GET', 'path' => '/ebook/categories', 'notes' => 'List kategori ebook.'],
                    ['method' => 'GET', 'path' => '/ebook/categories/{slug}', 'notes' => 'Ebook berdasarkan kategori.'],
                    ['method' => 'GET', 'path' => '/ebook/categories/{slug}/detail', 'notes' => 'Detail kategori ebook.'],
                ],
            ],
            [
                'title' => 'Signal',
                'description' => 'List API Signal',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/signal', 'notes' => 'List signal, dukung `search` dan pagination.'],
                    ['method' => 'GET', 'path' => '/signal/{uuid}', 'notes' => 'Detail signal berdasarkan UUID.'],
                    ['method' => 'GET', 'path' => '/signal/categories', 'notes' => 'List kategori signal.'],
                    ['method' => 'GET', 'path' => '/signal/categories/{slug}', 'notes' => 'Signal berdasarkan kategori.'],
                    ['method' => 'GET', 'path' => '/signal/categories/{slug}/detail', 'notes' => 'Detail kategori signal.'],
                ],
            ],
            [
                'title' => 'Wakil Pialang Berjangka',
                'description' => 'List API Wakil Pialang Berjangka',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/wakil-pialang-berjangka', 'notes' => 'List wakil pialang, dukung `search`, `category` (slug kategori), `status` (aktif/tidak_aktif), dan pagination.'],
                    ['method' => 'GET', 'path' => '/wakil-pialang-berjangka/{slug}', 'notes' => 'Detail wakil pialang.'],
                    ['method' => 'GET', 'path' => '/wakil-pialang-berjangka/categories', 'notes' => 'List kategori beserta alamat, telp, dan link Google Maps; dukung `search` dan pagination.'],
                    ['method' => 'GET', 'path' => '/wakil-pialang-berjangka/categories/{slug}', 'notes' => 'Wakil pialang berdasarkan kategori, dukung `search`, `status`, dan pagination.'],
                    ['method' => 'GET', 'path' => '/wakil-pialang-berjangka/categories/{slug}/detail', 'notes' => 'Detail kategori beserta seluruh wakil pialangnya.'],
                ],
            ],
            [
                'title' => 'Berita',
                'description' => 'List API Berita',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/berita', 'notes' => 'List berita, dukung `search` dan pagination.'],
                    ['method' => 'GET', 'path' => '/berita/{slug}', 'notes' => 'Detail berita.'],
                    ['method' => 'GET', 'path' => '/berita/categories', 'notes' => 'List kategori berita.'],
                    ['method' => 'GET', 'path' => '/berita/categories/{slug}', 'notes' => 'Berita berdasarkan kategori.'],
                    ['method' => 'GET', 'path' => '/berita/categories/{slug}/detail', 'notes' => 'Detail kategori berita.'],
                ],
            ],
            [
                'title' => 'Penghargaan',
                'description' => 'List API Penghargaan',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/penghargaan', 'notes' => 'List penghargaan.'],
                    ['method' => 'GET', 'path' => '/penghargaan/{slug}', 'notes' => 'Detail penghargaan.'],
                ],
            ],
            [
                'title' => 'Legalitas',
                'description' => 'List API Legalitas',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/legalitas', 'notes' => 'Daftar legalitas.'],
                    ['method' => 'GET', 'path' => '/legalitas/{slug}', 'notes' => 'Detail legalitas.'],
                ],
            ],
            [
                'title' => 'Kode TradingView',
                'description' => 'List API Kode TradingView',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/tradingview-symbol', 'notes' => 'List pemetaan simbol, dukung `search` dan pagination.'],
                    ['method' => 'GET', 'path' => '/tradingview-symbol/{symbol_ws}', 'notes' => 'Detail pemetaan simbol berdasarkan symbol_ws.'],
                ],
            ],
            [
                'title' => 'Video',
                'description' => 'List API Video (Video Edukasi & TikTok)',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/video-client-area', 'notes' => 'Daftar video client area (TikTok) aktif, dukung `search` dan pagination.'],
                    ['method' => 'GET', 'path' => '/video-tiktok', 'notes' => 'Masih aktif tetapi selalu mengembalikan data kosong. Gunakan `/video-client-area`.'],
                    ['method' => 'GET', 'path' => '/video-youtube', 'notes' => 'API Video Edukasi: daftar video YouTube aktif, dukung `search` dan pagination.'],
                ],
            ],
            [
                'title' => 'Jadwal Live',
                'description' => 'Tampilkan jadwal sesi live beserta link untuk menontonnya di website atau aplikasi Anda',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/jadwal-live', 'notes' => 'Ambil daftar jadwal live, tersusun dari jam mulai paling pagi. Tambahkan search untuk mencari judul, page untuk memilih halaman, dan per_page untuk jumlah item (default 20, maksimal 100). Kolom start_time berformat HH:MM dalam zona waktu Asia/Jakarta (WIB).'],
                    ['method' => 'GET', 'path' => '/jadwal-live/{id}', 'notes' => 'Ganti {id} dengan nilai id dari daftar. Tampilkan data.title dan data.start_time, lalu arahkan pengguna ke data.live_url untuk menonton. Jika menerima 404, muat ulang daftar untuk mendapatkan data terbaru.'],
                ],
            ],
            [
                'title' => 'Glosarium',
                'description' => 'Tampilkan istilah dan deskripsinya di website atau aplikasi Anda',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/glosarium', 'notes' => 'Ambil daftar istilah dari data, tersusun A–Z. Tambahkan search untuk mencari istilah atau slug, page untuk memilih halaman, dan per_page untuk jumlah item (default 20, maksimal 100).'],
                    ['method' => 'GET', 'path' => '/glosarium/{slug}', 'notes' => 'Ganti {slug} dengan nilai slug dari daftar. Tampilkan data.title, lalu pilih data.desc_id untuk bahasa Indonesia atau data.desc_en untuk Inggris. Jika menerima 404, muat ulang daftar untuk mendapatkan tautan terbaru.'],
                ],
            ],
            [
                'title' => 'Video Tutorial',
                'description' => 'Tampilkan daftar tutorial dan putar video di aplikasi Anda',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/video-tutorial', 'notes' => 'Ambil daftar tutorial dari data, mulai dari yang terbaru. Gunakan search untuk mencari judul Indonesia/Inggris atau slug. Atur page dan per_page untuk berpindah halaman (default 20 item, maksimal 100).'],
                    ['method' => 'GET', 'path' => '/video-tutorial/{slug}', 'notes' => 'Ganti {slug} dengan nilai dari daftar. Pilih title_id/desc_id atau title_en/desc_en sesuai bahasa pengguna. Putar embed_url melalui iframe; jika kosong, gunakan file_url pada pemutar video. Untuk autoplay, gunakan autoplay_embed_url jika tersedia.'],
                ],
            ],
            [
                'title' => 'Profil Perusahaan',
                'description' => 'List API Profil Perusahaan',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/company-profile', 'notes' => 'Profil perusahaan lengkap.'],
                ],
            ],
            [
                'title' => 'Syarat dan Ketentuan',
                'description' => 'List API Syarat dan Ketentuan',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/terms-and-conditions', 'notes' => 'Syarat dan ketentuan.'],
                ],
            ],
            [
                'title' => 'Kebijakan Privasi',
                'description' => 'List API Kebijakan Privasi',
                'endpoints' => [
                    ['method' => 'GET', 'path' => '/privacy-policy', 'notes' => 'Kebijakan privasi.'],
                ],
            ],
        ];

        $requestExamples = [
            [
                'label' => 'Jadwal Live List - Web Client',
                'command' => "curl --get \"{$apiBaseUrl}/jadwal-live\" --data-urlencode \"page=1\" --data-urlencode \"per_page=20\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"Origin: {$webOriginExample}\"",
            ],
            [
                'label' => 'Jadwal Live Detail - Web Client',
                'command' => "curl \"{$apiBaseUrl}/jadwal-live/1\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"Origin: {$webOriginExample}\"",
            ],
            [
                'label' => 'Glosarium List - Web Client',
                'command' => "curl --get \"{$apiBaseUrl}/glosarium\" --data-urlencode \"search=margin\" --data-urlencode \"page=1\" --data-urlencode \"per_page=20\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"Origin: {$webOriginExample}\"",
            ],
            [
                'label' => 'Glosarium Detail - Web Client',
                'command' => "curl \"{$apiBaseUrl}/glosarium/margin\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"Origin: {$webOriginExample}\"",
            ],
            [
                'label' => 'Video Tutorial List - Mobile App',
                'command' => "curl --get \"{$apiBaseUrl}/video-tutorial\" --data-urlencode \"search=transaksi\" --data-urlencode \"page=1\" --data-urlencode \"per_page=20\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"{$mobileClientHeader}: {$mobileClientValue}\"",
            ],
            [
                'label' => 'Video Tutorial Detail - Mobile App',
                'command' => "curl \"{$apiBaseUrl}/video-tutorial/cara-transaksi\" --header \"Accept: application/json\" --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" --header \"{$mobileClientHeader}: {$mobileClientValue}\"",
            ],
            [
                'label' => 'Banner List - Web Client',
                'command' => "curl --request GET \"{$apiBaseUrl}/banner\" \\\n  --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" \\\n  --header \"Origin: {$webOriginExample}\"",
            ],
            [
                'label' => 'System Settings - Mobile App',
                'command' => "curl --request GET \"{$apiBaseUrl}/client-area\" \\\n  --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" \\\n  --header \"X-Client-Type: mobile-app\"",
            ],
            [
                'label' => 'Privacy Policy',
                'command' => "curl --request GET \"{$apiBaseUrl}/privacy-policy\" \\\n  --header \"{$apiKeyHeader}: {$apiKeyPlaceholder}\" \\\n  --header \"Origin: {$webOriginExample}\"",
            ],
        ];

        return [
            'apiBaseUrl' => $apiBaseUrl,
            'apiKeyHeader' => $apiKeyHeader,
            'apiKeyConfigured' => $apiKeyConfigured,
            'apiKeyPlaceholder' => $apiKeyPlaceholder,
            'mobileClientHeader' => $mobileClientHeader,
            'mobileClientValue' => $mobileClientValue,
            'webOriginExample' => $webOriginExample,
            'endpointGroups' => $endpointGroups,
            'requestExamples' => $requestExamples,
            'docSections' => array_values($sections),
        ];
    }
}
