<?php

namespace App\Support;

use App\Http\Resources\BannerResource;
use App\Http\Resources\BeritaCategoryResource;
use App\Http\Resources\BeritaResource;
use App\Http\Resources\BrochureVideoResource;
use App\Http\Resources\ClientAreaTiktokVideoResource;
use App\Http\Resources\CompanyProfileResource;
use App\Http\Resources\EbookCategoryResource;
use App\Http\Resources\EbookResource;
use App\Http\Resources\GlossaryResource;
use App\Http\Resources\JadwalLiveResource;
use App\Http\Resources\InformasiResource;
use App\Http\Resources\LegalitasResource;
use App\Http\Resources\PenghargaanResource;
use App\Http\Resources\PrivacyPolicyResource;
use App\Http\Resources\ProdukResource;
use App\Http\Resources\SalesResource;
use App\Http\Resources\SignalCategoryResource;
use App\Http\Resources\SignalResource;
use App\Http\Resources\TermsAndConditionResource;
use App\Http\Resources\TradingviewSymbolResource;
use App\Http\Resources\TutorialVideoResource;
use App\Http\Resources\WakilPialangCategoryResource;
use App\Http\Resources\WakilPialangResource;
use App\Models\Banner;
use App\Models\Berita;
use App\Models\BeritaCategory;
use App\Models\BrochureVideo;
use App\Models\ClientAreaTiktokVideo;
use App\Models\CompanyProfile;
use App\Models\Ebook;
use App\Models\EbookCategory;
use App\Models\Glossary;
use App\Models\JadwalLive;
use App\Models\Informasi;
use App\Models\Legalitas;
use App\Models\Penghargaan;
use App\Models\PrivacyPolicy;
use App\Models\Produk;
use App\Models\Sales;
use App\Models\Signal;
use App\Models\SignalCategory;
use App\Models\TermsAndCondition;
use App\Models\TradingviewSymbol;
use App\Models\TutorialVideo;
use App\Models\WakilPialang;
use App\Models\WakilPialangCategory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class ApiJsonCacheService
{
    public function ensureClientAreaTiktokVideoCache(): void
    {
        if ($this->cacheExists('client-area-tiktok-videos-v3')) {
            return;
        }

        $this->refreshClientAreaTiktokVideo();
    }

    public function ensureClientAreaVideoCache(): void
    {
        if (! $this->cacheExists('client-area-videos')) {
            $this->refreshClientAreaVideo();
        }
    }

    public function refreshClientAreaVideo(): void
    {
        $items = \App\Models\ClientAreaVideo::query()
            ->where('is_active', true)
            ->latest()
            ->get()
            ->map(fn (\App\Models\ClientAreaVideo $video) => (new \App\Http\Resources\ClientAreaVideoResource($video))->resolve())
            ->all();

        $this->write('client-area-videos', $items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function clientAreaVideoItems(): array
    {
        return $this->readItems('client-area-videos');
    }

    public function ensureBannerCache(): void
    {
        if ($this->cacheExists('banner-v2')) {
            $items = $this->readItems('banner-v2');

            if ($items === [] || collect($items)->every(
                fn (array $item): bool => array_key_exists('is_notification', $item) && array_key_exists('type', $item)
            )) {
                return;
            }
        }

        $this->refreshBanner();
    }

    public function ensureProdukCache(): void
    {
        if ($this->cacheExists('produk-spa')
            && $this->cacheExists('produk-jfx')
            && $this->cacheExists('produk-prime')) {
            return;
        }

        $this->refreshProduk();
    }

    public function ensurePengumumanCache(): void
    {
        if ($this->cacheExists('pengumuman')) {
            return;
        }

        $this->refreshPengumuman();
    }

    public function ensureEbookCache(): void
    {
        if ($this->cacheExists('ebook')) {
            return;
        }

        $this->refreshEbook();
    }

    public function ensureEbookCategoryCache(): void
    {
        if ($this->cacheExists('ebook-categories')) {
            return;
        }

        $this->refreshEbookCategories();
    }

    public function ensureSignalCache(): void
    {
        if ($this->cacheExists('signal')) {
            $items = $this->readItems('signal');

            if ($items === [] || collect($items)->every(
                fn (array $item): bool => array_key_exists('uuid', $item)
            )) {
                return;
            }
        }

        $this->refreshSignal();
    }

    public function ensureSignalCategoryCache(): void
    {
        if ($this->cacheExists('signal-categories')) {
            return;
        }

        $this->refreshSignalCategories();
    }

    public function ensureBeritaCache(): void
    {
        if ($this->cacheExists('berita')) {
            $items = $this->readItems('berita');

            if ($items === [] || collect($items)->every(
                fn (array $item): bool => array_key_exists('is_notification', $item)
                    && array_key_exists('breaking_news_expires_at', $item)
                    && array_key_exists('link', $item)
            )) {
                return;
            }
        }

        $this->refreshBerita();
    }

    public function ensureBeritaCategoryCache(): void
    {
        if ($this->cacheExists('berita-categories')) {
            return;
        }

        $this->refreshBeritaCategories();
    }

    public function ensurePenghargaanCache(): void
    {
        if ($this->cacheExists('penghargaan')) {
            return;
        }

        $this->refreshPenghargaan();
    }

    public function ensureLegalitasCache(): void
    {
        if ($this->cacheExists('legalitas')) {
            return;
        }

        $this->refreshLegalitas();
    }

    public function ensureCompanyProfileCache(): void
    {
        if ($this->cacheExists('company-profile')) {
            return;
        }

        $this->refreshCompanyProfile();
    }

    public function ensureTermsAndConditionsCache(): void
    {
        if ($this->cacheExists('terms-and-conditions')) {
            return;
        }

        $this->refreshTermsAndConditions();
    }

    public function ensurePrivacyPolicyCache(): void
    {
        if ($this->cacheExists('privacy-policy')) {
            return;
        }

        $this->refreshPrivacyPolicy();
    }

    public function ensureTradingviewSymbolCache(): void
    {
        if ($this->cacheExists('tradingview-symbol')) {
            return;
        }

        $this->refreshTradingviewSymbol();
    }

    public function ensureWakilPialangCache(): void
    {
        if ($this->cacheExists('wakil-pialang')) {
            return;
        }

        $this->refreshWakilPialang();
    }

    public function ensureWakilPialangCategoryCache(): void
    {
        if ($this->cacheExists('wakil-pialang-categories')) {
            return;
        }

        $this->refreshWakilPialangCategories();
    }

    public function ensureClientAreaCache(): void
    {
        if ($this->cacheExists('client-area')) {
            return;
        }

        $this->refreshClientArea();
    }

    public function ensureSalesCache(): void
    {
        if ($this->cacheExists('sales')) {
            return;
        }

        $this->refreshSales();
    }

    public function ensureBrochureVideoCache(): void
    {
        if ($this->cacheExists('brochure-videos')) {
            return;
        }

        $this->refreshBrochureVideo();
    }

    public function ensureJadwalLiveCache(): void
    {
        if ($this->cacheExists('jadwal-live')) {
            return;
        }

        $this->refreshJadwalLive();
    }

    public function ensureGlossaryCache(): void
    {
        if ($this->cacheExists('glossary')) {
            return;
        }

        $this->refreshGlossary();
    }

    public function ensureTutorialVideoCache(): void
    {
        if ($this->cacheExists('tutorial-videos')) {
            return;
        }

        $this->refreshTutorialVideo();
    }

    public function refreshProduk(): void
    {
        $spaItems = Produk::query()
            ->where('kategori', 'SPA')
            ->latest()
            ->get()
            ->map(fn (Produk $produk) => (new ProdukResource($produk))->resolve())
            ->all();

        $jfxItems = Produk::query()
            ->where('kategori', 'JFX')
            ->latest()
            ->get()
            ->map(fn (Produk $produk) => (new ProdukResource($produk))->resolve())
            ->all();

        $primeItems = Produk::query()
            ->where('kategori', 'PRIME')
            ->latest()
            ->get()
            ->map(fn (Produk $produk) => (new ProdukResource($produk))->resolve())
            ->all();

        $this->write('produk-spa', $spaItems);
        $this->write('produk-jfx', $jfxItems);
        $this->write('produk-prime', $primeItems);
    }

    public function refreshBanner(): void
    {
        $items = Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->latest('id')
            ->get()
            ->map(fn (Banner $banner) => (new BannerResource($banner))->resolve())
            ->all();

        $this->write('banner-v2', $items);
    }

    public function refreshClientAreaTiktokVideo(): void
    {
        $items = ClientAreaTiktokVideo::query()
            ->where('is_active', true)
            ->latest()
            ->get()
            ->map(fn (ClientAreaTiktokVideo $video) => (new ClientAreaTiktokVideoResource($video))->resolve())
            ->all();

        $this->write('client-area-tiktok-videos-v3', $items);
    }

    public function refreshPengumuman(): void
    {
        $items = Informasi::query()
            ->latest()
            ->get()
            ->map(fn (Informasi $informasi) => (new InformasiResource($informasi))->resolve())
            ->all();

        $this->write('pengumuman', $items);
    }

    public function refreshEbook(): void
    {
        $items = Ebook::query()
            ->with('category')
            ->latest()
            ->get()
            ->map(fn (Ebook $ebook) => (new EbookResource($ebook))->resolve())
            ->all();

        $this->write('ebook', $items);
    }

    public function refreshEbookCategories(): void
    {
        $items = EbookCategory::query()
            ->withCount('ebooks')
            ->orderBy('name')
            ->get()
            ->map(fn (EbookCategory $category) => (new EbookCategoryResource($category))->resolve())
            ->all();

        $this->write('ebook-categories', $items);
    }

    public function refreshSignal(): void
    {
        $items = Signal::query()
            ->with('category')
            ->orderForListing()
            ->get()
            ->map(fn (Signal $signal) => (new SignalResource($signal))->resolve())
            ->all();

        $this->write('signal', $items);
    }

    public function refreshSignalCategories(): void
    {
        $items = SignalCategory::query()
            ->withCount('signals')
            ->orderBy('name')
            ->get()
            ->map(fn (SignalCategory $category) => (new SignalCategoryResource($category))->resolve())
            ->all();

        $this->write('signal-categories', $items);
    }

    public function refreshBerita(): void
    {
        $items = Berita::query()
            ->with('category')
            ->orderForListing()
            ->get()
            ->map(fn (Berita $berita) => (new BeritaResource($berita))->resolve())
            ->all();

        $this->write('berita', $items);
    }

    public function refreshBeritaCategories(): void
    {
        $items = BeritaCategory::query()
            ->withCount('beritas')
            ->orderBy('name')
            ->get()
            ->map(fn (BeritaCategory $category) => (new BeritaCategoryResource($category))->resolve())
            ->all();

        $this->write('berita-categories', $items);
    }

    public function refreshPenghargaan(): void
    {
        $items = Penghargaan::query()
            ->latest()
            ->get()
            ->map(fn (Penghargaan $penghargaan) => (new PenghargaanResource($penghargaan))->resolve())
            ->all();

        $this->write('penghargaan', $items);
    }

    public function refreshLegalitas(): void
    {
        $items = Legalitas::query()
            ->latest()
            ->get()
            ->map(fn (Legalitas $legalitas) => (new LegalitasResource($legalitas))->resolve())
            ->all();

        $this->write('legalitas', $items);
    }

    public function refreshCompanyProfile(): void
    {
        $profile = CompanyProfile::query()->latest('id')->first();

        $items = $profile
            ? [(new CompanyProfileResource($profile))->resolve()]
            : [];

        $this->write('company-profile', $items);
    }

    public function refreshTermsAndConditions(): void
    {
        $terms = TermsAndCondition::query()->latest('id')->first();

        $items = $terms
            ? [(new TermsAndConditionResource($terms))->resolve()]
            : [];

        $this->write('terms-and-conditions', $items);
    }

    public function refreshPrivacyPolicy(): void
    {
        $policy = PrivacyPolicy::query()->latest('id')->first();

        $items = $policy
            ? [(new PrivacyPolicyResource($policy))->resolve()]
            : [];

        $this->write('privacy-policy', $items);
    }

    public function refreshTradingviewSymbol(): void
    {
        $items = TradingviewSymbol::query()
            ->latest()
            ->get()
            ->map(fn (TradingviewSymbol $symbol) => (new TradingviewSymbolResource($symbol))->resolve())
            ->all();

        $this->write('tradingview-symbol', $items);
    }

    public function refreshWakilPialang(): void
    {
        $items = WakilPialang::query()
            ->with('category')
            ->orderBy('nama')
            ->get()
            ->map(fn (WakilPialang $item) => (new WakilPialangResource($item))->resolve())
            ->all();

        $this->write('wakil-pialang', $items);
    }

    public function refreshWakilPialangCategories(): void
    {
        $items = WakilPialangCategory::query()
            ->withCount('wakilPialangs')
            ->orderBy('nama_kategori')
            ->get()
            ->map(fn (WakilPialangCategory $category) => (new WakilPialangCategoryResource($category))->resolve())
            ->all();

        $this->write('wakil-pialang-categories', $items);
    }

    public function refreshClientArea(): void
    {
        // Hanya enam field publik yang disimpan; pengaturan keamanan API tidak ikut.
        $settings = app(ClientAreaSettingStore::class)->get();

        $this->write('client-area', [[
            'dev' => $settings['client_area_dev'],
            'prod' => $settings['client_area_prod'],
            'tawk_to_dev' => $settings['tawk_to_dev'],
            'tawk_to_prod' => $settings['tawk_to_prod'],
            'trade_pilot_dev' => $settings['trade_pilot_dev'],
            'trade_pilot_prod' => $settings['trade_pilot_prod'],
        ]]);
    }

    public function refreshSales(): void
    {
        // Hanya sales aktif; sales nonaktif sengaja tidak ada di cache supaya dijawab 404.
        $items = Sales::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Sales $sales) => (new SalesResource($sales))->resolve())
            ->all();

        $this->write('sales', $items);
    }

    public function refreshBrochureVideo(): void
    {
        // Data mentah saja. URL file dihitung saat dibaca karena mengikuti domain request.
        $items = BrochureVideo::query()
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(fn (BrochureVideo $video): array => $video->only(['key', 'title', 'summary', 'file_path', 'external_url']))
            ->all();

        $this->write('brochure-videos', $items);
    }

    public function refreshJadwalLive(): void
    {
        $items = JadwalLive::query()
            ->orderBy('start_time')
            ->orderBy('title')
            ->orderBy('id')
            ->get()
            ->map(fn (JadwalLive $jadwalLive) => (new JadwalLiveResource($jadwalLive))->resolve())
            ->all();

        $this->write('jadwal-live', $items);
    }

    public function refreshGlossary(): void
    {
        $items = Glossary::query()
            ->orderBy('title')
            ->orderBy('id')
            ->get()
            ->map(fn (Glossary $glossary) => (new GlossaryResource($glossary))->resolve())
            ->all();

        $this->write('glossary', $items);
    }

    public function refreshTutorialVideo(): void
    {
        $items = TutorialVideo::query()
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (TutorialVideo $video) => (new TutorialVideoResource($video))->resolve())
            ->all();

        $this->write('tutorial-videos', $items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function produkItems(string $section): array
    {
        return array_map(
            fn (array $item) => $this->normalizeProdukItem($item),
            $this->readItems('produk-'.$section)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bannerItems(): array
    {
        return $this->readItems('banner-v2');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function clientAreaTiktokVideoItems(): array
    {
        return $this->readItems('client-area-tiktok-videos-v3');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pengumumanItems(): array
    {
        return array_map(
            fn (array $item) => $this->normalizeInformasiItem($item),
            $this->readItems('pengumuman')
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ebookItems(): array
    {
        return $this->readItems('ebook');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ebookCategoryItems(): array
    {
        return $this->readItems('ebook-categories');
    }

    public function signalItems(): array
    {
        return array_map(
            fn (array $item) => $this->normalizeSignalItem($item),
            $this->readItems('signal')
        );
    }

    public function signalCategoryItems(): array
    {
        return $this->readItems('signal-categories');
    }

    public function beritaItems(): array
    {
        return array_map(
            fn (array $item) => $this->normalizeInformasiItem($item),
            $this->readItems('berita')
        );
    }

    public function beritaCategoryItems(): array
    {
        return $this->readItems('berita-categories');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function penghargaanItems(): array
    {
        return $this->readItems('penghargaan');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function legalitasItems(): array
    {
        return $this->readItems('legalitas');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function companyProfileItem(): ?array
    {
        $items = $this->readItems('company-profile');

        if ($items === []) {
            return null;
        }

        return is_array($items[0] ?? null) ? $items[0] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function termsAndConditionsItem(): ?array
    {
        $items = $this->readItems('terms-and-conditions');

        if ($items === []) {
            return null;
        }

        return is_array($items[0] ?? null) ? $items[0] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function privacyPolicyItem(): ?array
    {
        $items = $this->readItems('privacy-policy');

        if ($items === []) {
            return null;
        }

        return is_array($items[0] ?? null) ? $items[0] : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tradingviewSymbolItems(): array
    {
        return $this->readItems('tradingview-symbol');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function wakilPialangItems(): array
    {
        return $this->readItems('wakil-pialang');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function wakilPialangCategoryItems(): array
    {
        return $this->readItems('wakil-pialang-categories');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function jadwalLiveItems(): array
    {
        return $this->readItems('jadwal-live');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function glossaryItems(): array
    {
        return $this->readItems('glossary');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function tutorialVideoItems(): array
    {
        return $this->readItems('tutorial-videos');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function clientAreaItem(): ?array
    {
        $items = $this->readItems('client-area');

        return is_array($items[0] ?? null) ? $items[0] : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function salesItems(): array
    {
        return $this->readItems('sales');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function brochureVideoItems(): array
    {
        return $this->readItems('brochure-videos');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, string>  $fields
     * @return array<int, array<string, mixed>>
     */
    public function search(array $items, string $search, array $fields): array
    {
        $search = mb_strtolower(trim($search));

        if ($search === '') {
            return $items;
        }

        return array_values(array_filter($items, function (array $item) use ($search, $fields): bool {
            foreach ($fields as $field) {
                $value = mb_strtolower((string) data_get($item, $field, ''));

                if ($value !== '' && str_contains($value, $search)) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function paginate(array $items, int $perPage, int $page, string $path, array $query = []): array
    {
        $total = count($items);
        $perPage = max(1, min($perPage, 100));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));
        $offset = ($page - 1) * $perPage;

        return [
            'data' => array_slice($items, $offset, $perPage),
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : null,
                'to' => $total > 0 ? min($offset + $perPage, $total) : null,
            ],
            'links' => [
                'path' => $path,
                'query' => $query,
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public function findBySlug(array $items, string $slug): ?array
    {
        foreach ($items as $item) {
            if (($item['slug'] ?? null) === $slug) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public function findByUuid(array $items, string $uuid): ?array
    {
        foreach ($items as $item) {
            if (($item['uuid'] ?? null) === $uuid) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public function findById(array $items, int $id): ?array
    {
        foreach ($items as $item) {
            if (($item['id'] ?? null) === $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    public function findBySymbolWs(array $items, string $symbolWs): ?array
    {
        foreach ($items as $item) {
            if (($item['symbol_ws'] ?? null) === $symbolWs) {
                return $item;
            }
        }

        return null;
    }

    private function cacheExists(string $key): bool
    {
        return File::exists($this->path($key));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readItems(string $key): array
    {
        $path = $this->path($key);

        if (! File::exists($path)) {
            return [];
        }

        $payload = json_decode((string) File::get($path), true);

        if (! is_array($payload)) {
            return [];
        }

        return is_array($payload['items'] ?? null) ? $payload['items'] : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function write(string $key, array $items): void
    {
        File::ensureDirectoryExists($this->directory());

        File::put(
            $this->path($key),
            json_encode([
                'generated_at' => now()->toIso8601String(),
                'items' => $items,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private function directory(): string
    {
        // Test memakai folder sendiri supaya tidak menimpa cache server dev.
        return app()->runningUnitTests()
            ? storage_path('framework/testing/api-json-cache')
            : storage_path('app/api-json-cache');
    }

    private function path(string $key): string
    {
        return $this->directory().DIRECTORY_SEPARATOR.$key.'.json';
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeProdukItem(array $item): array
    {
        if (array_key_exists('specs_html', $item)) {
            $item['specs'] = $item['specs_html'] ?: ($item['specs'] ?? '');
            unset($item['specs_html']);
        }

        $item['deskripsi_produk_id'] ??= $item['deskripsi_produk'] ?? null;
        $item['deskripsi_produk_en'] ??= $item['deskripsi_produk_id'];

        return $item;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeInformasiItem(array $item): array
    {
        if (array_key_exists('content_html', $item)) {
            $item['content'] = $item['content_html'] ?: ($item['content'] ?? '');
            unset($item['content_html']);
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeSignalItem(array $item): array
    {
        $item = $this->normalizeInformasiItem($item);

        $timeframe = (string) ($item['timeframe'] ?? '');
        $createdAt = $item['created_at'] ?? null;
        $expirationMinutes = Signal::TIMEFRAME_EXPIRATION_MINUTES[$timeframe] ?? null;

        if (! is_string($createdAt) || $createdAt === '' || $expirationMinutes === null) {
            $item['expires_at'] = null;
            $item['remaining_seconds'] = null;
            $item['is_expired'] = false;

            return $item;
        }

        $reference = now();
        $expiresAt = Carbon::parse($createdAt)->addMinutes($expirationMinutes);

        $item['expires_at'] = $expiresAt->toIso8601String();
        $item['remaining_seconds'] = max(0, $reference->diffInSeconds($expiresAt, false));
        $item['is_expired'] = $reference->greaterThanOrEqualTo($expiresAt);

        return $item;
    }
}
