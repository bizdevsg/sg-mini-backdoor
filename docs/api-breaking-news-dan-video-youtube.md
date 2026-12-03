# Dokumentasi API: Breaking News & Video YouTube

Dokumen ini menjelaskan dua fitur public API SG Admin:

1. **Breaking News** — penanda berita penting di endpoint `/berita`, aktif 1 jam dan otomatis dikirim sebagai push notifikasi.
2. **Video YouTube** — endpoint `/video-youtube` untuk menampilkan video YouTube yang aktif, lengkap dengan URL embed autoplay.

Acuan: `routes/api.php`, `BeritaApiController`, `ClientAreaTiktokVideoApiController`, `BeritaResource`, `ClientAreaTiktokVideoResource`, dan koleksi Bruno di `bruno/sg-admin-api/` (folder `07 Berita` dan `16 Video`).

---

## Informasi umum

### Base URL (Production)

```
https://sg-admin.sg-berjangka.com/api/v1
```

Semua path endpoint di dokumen ini relatif terhadap base URL di atas, misalnya `GET /video-youtube` = `https://sg-admin.sg-berjangka.com/api/v1/video-youtube`.

### Header wajib

| Header | Nilai | Keterangan |
|---|---|---|
| `Accept` | `application/json` | |
| `X-API-Key` | `<api key>` | Wajib di semua endpoint. Tanpa key yang valid, respons `403`. |
| `Origin` | domain frontend | Wajib untuk request dari browser dan harus terdaftar di *Allowed Origin Frontend* (pengaturan admin). |
| `X-Client-Type` | `mobile-app` | Untuk aplikasi mobile yang tidak mengirim `Origin`. |

### Format pagination

Semua endpoint list memakai format yang sama:

```json
{
  "data": [ ... ],
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 25,
    "last_page": 3,
    "from": 1,
    "to": 10
  },
  "links": {
    "path": "https://sg-admin.sg-berjangka.com/api/v1/berita",
    "query": { "is_breaking_news": "1" }
  }
}
```

- `per_page` dibatasi 1–100.
- Jika `page` melebihi `last_page`, yang dikembalikan halaman terakhir.
- Jika hasil kosong, `data` berisi `[]`, `from` dan `to` bernilai `null`.

### Respons error

Semua error berbentuk `{ "message": "..." }`.

| Status | Penyebab |
|---|---|
| `403` | API key salah/kosong, `Origin` tidak diizinkan, atau header `Origin` wajib tapi tidak dikirim |
| `404` | Data tidak ditemukan (mis. slug berita tidak ada) |
| `503` | Public API sedang dinonaktifkan dari admin (`"Public API sedang dinonaktifkan."`) |

---

## 1. Breaking News

Breaking news bukan endpoint terpisah, melainkan field dan filter di endpoint **Berita**.

### Aturan bisnis

- **Hanya satu** breaking news yang aktif dalam satu waktu. Mengaktifkan breaking news baru otomatis menonaktifkan yang lama.
- Breaking news **aktif selama 1 jam** sejak diaktifkan (`Berita::BREAKING_NEWS_TTL_MINUTES = 60`). Setelah lewat, `is_breaking_news` otomatis menjadi `false` di respons API, tanpa perlu diubah manual.
- Status aktif dihitung ulang setiap request (data API di-cache sebagai JSON statis), jadi masa berlaku selalu akurat.
- Saat breaking news diaktifkan dari admin (berita baru atau berita lama yang dicentang breaking news), **push notifikasi selalu dikirim**, meski checkbox "notifikasi" tidak dicentang. Lihat [Push notifikasi](#push-notifikasi-breaking-news).
- Menyimpan ulang berita yang breaking news-nya masih aktif **tidak** memperpanjang masa berlaku dan tidak mengirim notifikasi ulang.
- Menghapus centang breaking news langsung menonaktifkannya (`breaking_news_expires_at` jadi `null`).

### Field breaking news di objek berita

| Field | Tipe | Keterangan |
|---|---|---|
| `is_breaking_news` | boolean | `true` hanya jika ditandai breaking news **dan** belum kedaluwarsa. |
| `breaking_news_expires_at` | string (ISO 8601) \| null | Waktu kedaluwarsa breaking news. `null` jika bukan breaking news. Catatan: setelah kedaluwarsa nilainya tetap terisi, tapi `is_breaking_news` sudah `false`. Selalu pakai `is_breaking_news` sebagai acuan. |
| `is_notification` | boolean | Status checkbox notifikasi di admin. |

### 1.1 List breaking news aktif

```
GET /berita?is_breaking_news=1
```

Query parameter:

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `is_breaking_news` | boolean | – | `1`/`true` = hanya breaking news aktif, `0`/`false` = selain breaking news aktif. Tanpa parameter = semua berita. |
| `search` | string | – | Cari di judul (ID/EN), konten (ID/EN), author, source, slug, dan nama kategori. Tidak case-sensitive. |
| `page` | integer | `1` | |
| `per_page` | integer | `10` | Maks 100. |

Karena hanya ada satu breaking news aktif, `data` berisi **0 atau 1 item**. `data: []` berarti tidak ada breaking news yang sedang aktif.

Contoh request:

```bash
curl "https://sg-admin.sg-berjangka.com/api/v1/berita?is_breaking_news=1" \
  -H "Accept: application/json" \
  -H "X-API-Key: <api key>" \
  -H "X-Client-Type: mobile-app"
```

Contoh respons `200`:

```json
{
  "data": [
    {
      "id": 128,
      "title": "Trump Redakan Kekhawatiran Konflik Iran",
      "title_id": "Trump Redakan Kekhawatiran Konflik Iran",
      "title_en": "Trump Eases Concerns over Iran Conflict",
      "author": "Redaksi",
      "source": "Reuters",
      "kategori": "Market Update",
      "category": { "id": 3, "name": "Market Update", "slug": "market-update" },
      "slug": "trump-redakan-kekhawatiran-konflik-iran",
      "content": "<p>...</p>",
      "content_id": "<p>...</p>",
      "content_en": "<p>...</p>",
      "image": "berita/abc123.jpg",
      "image_url": "https://sg-admin.sg-berjangka.com/storage/berita/abc123.jpg",
      "is_notification": false,
      "is_breaking_news": true,
      "breaking_news_expires_at": "2026-11-24T15:30:00+07:00",
      "created_at": "2026-11-24T14:30:00+07:00",
      "updated_at": "2026-11-24T14:30:00+07:00"
    }
  ],
  "meta": { "current_page": 1, "per_page": 10, "total": 1, "last_page": 1, "from": 1, "to": 1 },
  "links": { "path": "https://sg-admin.sg-berjangka.com/api/v1/berita", "query": { "is_breaking_news": "1" } }
}
```

> Nilai contoh di atas ilustrasi; isi sebenarnya mengikuti data di admin.

### 1.2 List semua berita

```
GET /berita
```

Parameter sama seperti di atas. Setiap item tetap menyertakan `is_breaking_news` dan `breaking_news_expires_at`, jadi frontend bisa menampilkan badge "Breaking News" di daftar biasa. Urutan: berita terbaru dulu.

### 1.3 Detail berita

```
GET /berita/{slug}
```

Respons `200`:

```json
{
  "data": {
    "id": 128,
    "slug": "trump-redakan-kekhawatiran-konflik-iran",
    "is_breaking_news": true,
    "breaking_news_expires_at": "2026-11-24T15:30:00+07:00",
    "...": "field lain sama dengan item list"
  }
}
```

Respons `404` jika slug tidak ditemukan.

### Push notifikasi breaking news

Saat breaking news diaktifkan, sistem mengirim broadcast push notifikasi melalui layanan Mini Micro (`PushNotificationService`) dengan isi:

| Field | Nilai |
|---|---|
| `topic` | `Announcement` |
| `title` | `Breaking News!` |
| `description` | Judul berita (`title_id`), maks 150 karakter (dipotong dengan `…`) |
| `news_id` | `id` berita, dipakai aplikasi untuk membuka detail berita |
| `broadcast` | `true` |

Contoh payload:

```json
{
  "topic": "Announcement",
  "title": "Breaking News!",
  "description": "Trump Redakan Kekhawatiran Konflik Iran",
  "broadcast": true,
  "news_id": 128
}
```

Bandingkan dengan berita biasa yang dikirim notifikasi: `title` = judul berita (maks 40 karakter), `description` = isi berita (maks 150 karakter).

Catatan:

- Notifikasi dikirim langsung (sinkron) saat berita disimpan. Hasilnya (berhasil, dry run, atau gagal) tampil di pesan admin dan tercatat di riwayat notifikasi.
- Jika mode dry run aktif, notifikasi hanya disimulasikan dan tidak sampai ke pengguna.

### Rekomendasi integrasi frontend / mobile

- Polling `GET /berita?is_breaking_news=1` (mis. tiap 1–5 menit) untuk menampilkan banner/ticker breaking news. Sembunyikan banner jika `data` kosong.
- Bisa juga sembunyikan banner di sisi klien saat waktu sekarang melewati `breaking_news_expires_at`, tanpa menunggu polling berikutnya.
- Saat pengguna membuka push notifikasi, ambil detail berita berdasarkan `news_id`.

---

## 2. Video YouTube

```
GET /video-youtube
```

Mengembalikan daftar video YouTube yang **aktif** (`is_active = true`) dari menu Video di admin, terbaru dulu. Video TikTok punya endpoint sendiri (`GET /video-tiktok`) dengan format respons yang sama.

### Query parameter

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `search` | string | – | Cari di `title`, `video_id`, dan `video_url`. Tidak case-sensitive. |
| `page` | integer | `1` | |
| `per_page` | integer | `20` | Dibatasi 1–100. |

### Field item video

| Field | Tipe | Keterangan |
|---|---|---|
| `id` | integer | ID video |
| `platform` | string | Selalu `youtube` di endpoint ini (`tiktok` di `/video-tiktok`) |
| `video_id` | string | ID video YouTube (11 karakter) |
| `video_url` | string | URL embed yang tersimpan, `https://www.youtube.com/embed/{video_id}` |
| `embed_url` | string | URL untuk `<iframe>` biasa: `https://www.youtube.com/embed/{video_id}` |
| `autoplay_embed_url` | string | URL `<iframe>` yang langsung autoplay: `https://www.youtube.com/embed/{video_id}?autoplay=1&mute=1&playsinline=1&rel=0` |
| `file_url` | string \| null | URL file MP4 yang diunggah lewat admin, `null` jika tidak ada |
| `title` | string \| null | Judul video |
| `is_active` | boolean | Selalu `true` di respons API |
| `created_at` / `updated_at` | string (ISO 8601) | |

Tentang `autoplay_embed_url`:

- `autoplay=1` — video langsung diputar.
- `mute=1` — tanpa suara. Browser hanya mengizinkan autoplay jika video di-mute, jadi parameter ini wajib agar autoplay jalan.
- `playsinline=1` — di iOS video diputar di dalam halaman, tidak langsung fullscreen.
- `rel=0` — video rekomendasi di akhir hanya dari channel yang sama.

Untuk TikTok, `autoplay_embed_url` berbentuk `https://www.tiktok.com/player/v1/{video_id}?autoplay=1&muted=1`.

### Contoh request

```bash
curl "https://sg-admin.sg-berjangka.com/api/v1/video-youtube?per_page=5" \
  -H "Accept: application/json" \
  -H "X-API-Key: <api key>" \
  -H "X-Client-Type: mobile-app"
```

### Contoh respons `200`

```json
{
  "data": [
    {
      "id": 7,
      "platform": "youtube",
      "video_id": "dQw4w9WgXcQ",
      "video_url": "https://www.youtube.com/embed/dQw4w9WgXcQ",
      "embed_url": "https://www.youtube.com/embed/dQw4w9WgXcQ",
      "autoplay_embed_url": "https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&mute=1&playsinline=1&rel=0",
      "file_url": null,
      "title": "Market Outlook Mingguan",
      "is_active": true,
      "created_at": "2026-11-20T10:00:00+07:00",
      "updated_at": "2026-11-20T10:00:00+07:00"
    }
  ],
  "meta": { "current_page": 1, "per_page": 5, "total": 1, "last_page": 1, "from": 1, "to": 1 },
  "links": { "path": "https://sg-admin.sg-berjangka.com/api/v1/video-youtube", "query": { "per_page": "5" } }
}
```

> Nilai contoh di atas ilustrasi.

### Contoh pemakaian di frontend

```html
<iframe
  src="AUTOPLAY_EMBED_URL"
  title="VIDEO_TITLE"
  allow="autoplay; encrypted-media; picture-in-picture"
  allowfullscreen
  loading="lazy"
  style="aspect-ratio: 16 / 9; width: 100%; border: 0;">
</iframe>
```

- Pakai `autoplay_embed_url` untuk video yang langsung jalan (mis. hero/banner), `embed_url` jika video baru diputar saat diklik.
- Atribut `allow="autoplay"` wajib di iframe agar autoplay tidak diblokir.
- Jika `file_url` terisi, bisa dipakai di tag `<video>` sebagai alternatif tanpa iframe.

### Input video di admin

Admin bisa memasukkan salah satu format berikut; sistem otomatis mendeteksi platform dan `video_id`:

- `https://www.youtube.com/watch?v=VIDEO_ID`
- `https://youtu.be/VIDEO_ID`
- `https://www.youtube.com/shorts/VIDEO_ID`
- `https://www.youtube.com/live/VIDEO_ID`
- `https://www.youtube.com/embed/VIDEO_ID` (termasuk `youtube-nocookie.com`)
- Kode embed `<iframe src="...">` dari YouTube

---

## Ringkasan endpoint (Production)

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `https://sg-admin.sg-berjangka.com/api/v1/berita?is_breaking_news=1` | Breaking news yang sedang aktif (0 atau 1 item) |
| GET | `https://sg-admin.sg-berjangka.com/api/v1/berita` | Semua berita, tiap item menyertakan status breaking news |
| GET | `https://sg-admin.sg-berjangka.com/api/v1/berita/{slug}` | Detail berita, termasuk status breaking news |
| GET | `https://sg-admin.sg-berjangka.com/api/v1/video-youtube` | Daftar video YouTube aktif |
| GET | `https://sg-admin.sg-berjangka.com/api/v1/video-tiktok` | Daftar video TikTok aktif (format sama) |
