# Panduan Penggunaan API Glosarium dan Video Tutorial

Panduan ini menjelaskan cara menggunakan API SG-Admin untuk menampilkan istilah dan video tutorial pada website atau aplikasi Anda. Siapkan Base URL dan autentikasi terlebih dahulu, lalu ikuti bagian API yang ingin digunakan. Data dalam contoh respons merupakan ilustrasi.

## 1. Base URL dan Autentikasi

Base URL adalah alamat utama layanan API, sedangkan autentikasi digunakan untuk mengakses layanan dengan API key Anda. Base URL dan ketentuan akses berikut berlaku untuk API Glosarium maupun Video Tutorial.

### 1.1. Base URL

Gunakan alamat berikut sebagai awal URL setiap permintaan:

```text
https://sg-admin.sg-berjangka.com/api/v1
```

Untuk menyusun URL request, tambahkan path endpoint setelah Base URL:

| Kebutuhan | Path endpoint | URL request |
|---|---|---|
| Daftar istilah | `/glosarium` | `https://sg-admin.sg-berjangka.com/api/v1/glosarium` |
| Daftar tutorial | `/video-tutorial` | `https://sg-admin.sg-berjangka.com/api/v1/video-tutorial` |

Base URL sudah mencakup `/api/v1`, sehingga Anda cukup menambahkan path endpoint satu kali. Seluruh endpoint dalam panduan ini menggunakan method **GET** dan tidak memerlukan request body. Hasil request dikembalikan dalam format JSON.

### 1.2. Autentikasi dan header

Siapkan API key dari tim SG-Admin, lalu kirim nilainya melalui header `X-API-Key` pada setiap request. Masukkan key langsung sebagai nilai header, tanpa awalan `Bearer`. Untuk integrasi website, daftarkan origin website Anda terlebih dahulu, misalnya `https://frontend.example.com`.

Sertakan header berikut pada setiap permintaan:

| Header | Nilai | Ketentuan |
|---|---|---|
| `Accept` | `application/json` | Kirim untuk meminta respons JSON. |
| `X-API-Key` | `<API_KEY>` | Ganti `<API_KEY>` dengan API key yang Anda terima. |
| `Origin` | Contoh: `https://frontend.example.com` | Gunakan origin website yang sudah didaftarkan. Browser mengirim header ini otomatis pada permintaan lintas origin; saat mencoba melalui Postman/cURL, isi sendiri. |
| `X-Client-Type` | `mobile-app` | Untuk aplikasi mobile yang tidak mengirim `Origin`; API key tetap wajib. |
| `X-Request-Id` | Opsional, 8-64 karakter `A-Za-z0-9_-` | Isi jika Anda ingin memberi ID pelacakan pada permintaan. |

Untuk website, gunakan API key dan origin yang terdaftar. Untuk aplikasi mobile tanpa origin, gunakan API key dan `X-Client-Type: mobile-app`. Jika Anda menyertakan kedua header tersebut, pastikan origin tetap sesuai dengan yang didaftarkan.

Contoh header untuk website saat mencoba melalui Postman atau cURL:

```http
Accept: application/json
X-API-Key: <API_KEY>
Origin: https://frontend.example.com
```

Contoh header untuk aplikasi mobile tanpa origin:

```http
Accept: application/json
X-API-Key: <API_KEY>
X-Client-Type: mobile-app
```

Ganti `<API_KEY>` dengan key Anda dan origin contoh dengan origin website yang terdaftar. Jika menerima `403 FORBIDDEN`, periksa kembali key dan header akses yang dikirim.

### 1.3. Mencoba akses melalui Postman

1. Buat request baru dengan method **GET**.
2. Masukkan URL `https://sg-admin.sg-berjangka.com/api/v1/glosarium`.
3. Buka tab **Headers**, lalu isi `Accept: application/json`, `X-API-Key`, dan `Origin` untuk mencoba akses website, atau `X-Client-Type: mobile-app` untuk akses mobile.
4. Kosongkan **Body**, lalu klik **Send**.
5. Jika berhasil, Anda menerima status `200 OK`. Baca daftar istilah pada bagian `data`.
6. Salin salah satu nilai `slug` dari daftar, lalu gunakan untuk membuka detail seperti contoh pada bagian Glosarium.

## 2. API Glosarium

### 2.1. Endpoint

| Method | Path | Hasil |
|---|---|---|
| GET | `/glosarium` | Daftar istilah dengan pagination. |
| GET | `/glosarium/{slug}` | Detail istilah berdasarkan slug. |

### 2.2. Pencarian dan pagination

Parameter berikut tersedia pada endpoint daftar Glosarium.

| Parameter | Tipe | Default | Perilaku |
|---|---|---|---|
| `search` | string | Tidak ada | Isi kata kunci untuk mencari judul/istilah atau slug. Anda dapat memakai sebagian kata. |
| `page` | integer positif | `1` | Nomor halaman. Kirim nilai valid mulai dari 1. |
| `per_page` | integer | `20` | Jumlah item per halaman. Gunakan nilai 1-100. |

| Data | Pencarian | Urutan tampilan |
|---|---|---|
| Glosarium | Istilah (`title`) atau slug. | Berdasarkan judul, A-Z. |

Tambahkan parameter di akhir URL, misalnya `/glosarium?search=margin&page=1&per_page=10`. Di Postman, Anda dapat mengisinya melalui tab **Params**. Pencarian berlaku pada judul/istilah dan slug, bukan isi deskripsi.

Respons daftar memiliki tiga bagian:

| Bagian | Isi |
|---|---|
| `data` | Array item. |
| `meta.current_page` | Nomor halaman yang sedang dibuka. |
| `meta.per_page` | Jumlah maksimal item per halaman. |
| `meta.total` | Jumlah seluruh item yang sesuai pencarian. |
| `meta.last_page` | Nomor halaman terakhir. |
| `meta.from` / `meta.to` | Nomor urut item pertama/terakhir pada halaman ini; null jika halaman kosong. |
| `links.path` | URL endpoint tanpa query string. |
| `links.query` | Informasi parameter permintaan; dapat berupa `[]` jika tidak ada parameter. |

Untuk membuka halaman berikutnya, tambah nilai `page` satu angka selama `meta.current_page` lebih kecil daripada `meta.last_page`. Pertahankan kata kunci dan jumlah item, misalnya `/glosarium?search=margin&page=2&per_page=10`. Saat pengguna mengganti kata kunci, mulai kembali dari `page=1`.

Jika `data` berisi `[]`, tampilkan pesan "Data belum tersedia" atau "Pencarian tidak ditemukan". Status `200` dengan daftar kosong bukan kegagalan request. Halaman yang melewati `meta.last_page` juga menghasilkan daftar kosong, jadi batasi navigasi sampai halaman terakhir.

### 2.3. Field respons

| Field | Tipe JSON | Keterangan |
|---|---|---|
| `id` | number (integer) | ID data. |
| `title` | string | Istilah/judul bersama untuk kedua bahasa. |
| `slug` | string | Identifier untuk endpoint detail. |
| `desc_id` | string | Deskripsi bahasa Indonesia. |
| `desc_en` | string | Deskripsi bahasa Inggris. |
| `created_at` | string ISO 8601 atau null | Waktu dibuat. |
| `updated_at` | string ISO 8601 atau null | Waktu pembaruan terakhir. |

Untuk menampilkan daftar istilah, gunakan `title`. Pilih `desc_id` untuk deskripsi Indonesia atau `desc_en` untuk Inggris. Saat pengguna memilih istilah, salin nilai `slug` dari item tersebut untuk meminta detail. Slug diawali kode unik dan bagian judulnya ikut berubah ketika judul diedit. Selalu gunakan slug dari respons terbaru agar tautan detail tetap sesuai.

### 2.4. Mengambil daftar

`GET /glosarium`

Contoh cURL satu baris (pada PowerShell gunakan `curl.exe` bila `curl` merupakan alias):

```bash
curl --get "https://sg-admin.sg-berjangka.com/api/v1/glosarium" --data-urlencode "search=margin" --data-urlencode "page=1" --data-urlencode "per_page=20" -H "Accept: application/json" -H "X-API-Key: <API_KEY>" -H "Origin: https://frontend.example.com"
```

Ganti origin contoh dengan origin yang sudah diizinkan. Respons `200`:

```json
{
  "data": [
    {
      "id": 1,
      "title": "Margin",
      "slug": "k3f9a2-margin",
      "desc_id": "Dana jaminan untuk membuka dan mempertahankan posisi transaksi.",
      "desc_en": "Collateral required to open and maintain a trading position.",
      "created_at": "2026-12-03T09:00:00+07:00",
      "updated_at": "2026-12-03T09:00:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "path": "https://sg-admin.sg-berjangka.com/api/v1/glosarium",
    "query": { "search": "margin", "page": "1", "per_page": "20" }
  }
}
```

### 2.5. Mengambil detail

`GET /glosarium/{slug}`

```bash
curl "https://sg-admin.sg-berjangka.com/api/v1/glosarium/margin" -H "Accept: application/json" -H "X-API-Key: <API_KEY>" -H "X-Client-Type: mobile-app"
```

Pada respons detail, baca `data.title` dan deskripsi sesuai bahasa pengguna. `data` berisi satu objek, sehingga tidak perlu diulang seperti daftar:

```json
{
  "data": {
    "id": 1,
    "title": "Margin",
    "slug": "k3f9a2-margin",
    "desc_id": "Dana jaminan untuk membuka dan mempertahankan posisi transaksi.",
    "desc_en": "Collateral required to open and maintain a trading position.",
    "created_at": "2026-12-03T09:00:00+07:00",
    "updated_at": "2026-12-03T09:00:00+07:00"
  }
}
```

Jika slug tidak ditemukan: `404`, `error.code = NOT_FOUND`, pesan `Glosarium tidak ditemukan.`

### 2.6. Menangani error

Jika request gagal, baca `error.code` untuk menentukan tindakan aplikasi dan `error.message` untuk mengetahui keterangannya. Contoh respons saat istilah tidak ditemukan:

```json
{
  "success": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "Glosarium tidak ditemukan.",
    "details": null
  },
  "meta": {
    "timestamp": "2026-12-03T05:00:00.000Z",
    "path": "/api/v1/glosarium/tidak-ada",
    "requestId": "req_ab12cd34ef56gh78"
  }
}
```

| HTTP | `error.code` | Penyebab / penanganan |
|---|---|---|
| `403` | `FORBIDDEN` | Periksa API key dan header origin/mobile Anda. Jika masih ditolak, hubungi tim SG-Admin untuk memeriksa akses. |
| `404` | `NOT_FOUND` | Slug atau route tidak ditemukan. Untuk slug, ambil daftar terbaru. |
| `405` | `METHOD_NOT_ALLOWED` | Method tidak didukung; gunakan GET untuk resource ini. |
| `503` | `SERVICE_UNAVAILABLE` | Layanan sedang tidak tersedia. Coba kembali nanti; hubungi tim SG-Admin jika berlanjut. |
| `500` | `INTERNAL_SERVER_ERROR` | Coba kembali. Jika berulang, laporkan URL request dan `requestId` kepada tim SG-Admin. |

Gunakan status HTTP `200` sebagai tanda request berhasil, lalu baca `data`. Untuk kegagalan, gunakan `error.code` dalam penanganan aplikasi. Saat meminta bantuan, sertakan `meta.requestId` atau header respons `X-Request-Id` agar tim SG-Admin dapat menelusuri permintaan Anda.

### 2.7. Alur penggunaan di aplikasi

1. Saat halaman dibuka, ambil daftar melalui `/glosarium` dengan `page=1`.
2. Tampilkan `title` dari setiap item dalam array `data`, lalu pilih `desc_id` atau `desc_en` sesuai bahasa pengguna.
3. Saat pengguna mencari, kirim ulang request dengan `search` dan kembalikan `page` ke 1.
4. Saat pengguna berpindah halaman, ubah `page` dengan tetap mempertahankan `search` dan `per_page`.
5. Saat pengguna memilih item, ambil detail melalui `/glosarium/{slug}` menggunakan nilai slug dari item yang dipilih.
6. Jika data kosong atau request gagal, tampilkan pesan yang sesuai dengan panduan di atas.

## 3. API Video Tutorial

### 3.1. Endpoint

| Method | Path | Hasil |
|---|---|---|
| GET | `/video-tutorial` | Daftar tutorial dengan pagination. |
| GET | `/video-tutorial/{slug}` | Detail tutorial berdasarkan slug. |

### 3.2. Pencarian dan pagination

Parameter berikut tersedia pada endpoint daftar Video Tutorial.

| Parameter | Tipe | Default | Perilaku |
|---|---|---|---|
| `search` | string | Tidak ada | Isi kata kunci untuk mencari judul atau slug. Anda dapat memakai sebagian kata. |
| `page` | integer positif | `1` | Nomor halaman. Kirim nilai valid mulai dari 1. |
| `per_page` | integer | `20` | Jumlah item per halaman. Gunakan nilai 1-100. |

| Data | Pencarian | Urutan tampilan |
|---|---|---|
| Video Tutorial | Judul Indonesia (`title_id`), judul Inggris (`title_en`), atau slug. | Tutorial terbaru lebih dahulu. |

Tambahkan parameter di akhir URL, misalnya `/video-tutorial?search=transaksi&page=1&per_page=10`. Di Postman, Anda dapat mengisinya melalui tab **Params**. Pencarian berlaku pada judul dan slug, bukan isi deskripsi.

Respons daftar memiliki tiga bagian:

| Bagian | Isi |
|---|---|
| `data` | Array item. |
| `meta.current_page` | Nomor halaman yang sedang dibuka. |
| `meta.per_page` | Jumlah maksimal item per halaman. |
| `meta.total` | Jumlah seluruh item yang sesuai pencarian. |
| `meta.last_page` | Nomor halaman terakhir. |
| `meta.from` / `meta.to` | Nomor urut item pertama/terakhir pada halaman ini; null jika halaman kosong. |
| `links.path` | URL endpoint tanpa query string. |
| `links.query` | Informasi parameter permintaan; dapat berupa `[]` jika tidak ada parameter. |

Untuk membuka halaman berikutnya, tambah nilai `page` satu angka selama `meta.current_page` lebih kecil daripada `meta.last_page`. Pertahankan kata kunci dan jumlah item, misalnya `/video-tutorial?search=transaksi&page=2&per_page=10`. Saat pengguna mengganti kata kunci, mulai kembali dari `page=1`.

Jika `data` berisi `[]`, tampilkan pesan "Data belum tersedia" atau "Pencarian tidak ditemukan". Status `200` dengan daftar kosong bukan kegagalan request. Halaman yang melewati `meta.last_page` juga menghasilkan daftar kosong, jadi batasi navigasi sampai halaman terakhir.

### 3.3. Field respons

| Field | Tipe JSON | Keterangan |
|---|---|---|
| `id` | number (integer) | ID tutorial. |
| `slug` | string | Identifier untuk endpoint detail. |
| `title_id` | string | Judul bahasa Indonesia. |
| `title_en` | string | Judul bahasa Inggris. |
| `desc_id` | string | Deskripsi bahasa Indonesia. |
| `desc_en` | string | Deskripsi bahasa Inggris. |
| `embed_url` | string atau null | URL embed YouTube untuk iframe. |
| `autoplay_embed_url` | string atau null | URL embed dengan `?autoplay=1&mute=1&playsinline=1&rel=0`. |
| `file_url` | string atau null | URL file video yang dapat diputar langsung jika tersedia. |
| `created_at` | string ISO 8601 atau null | Waktu dibuat. |
| `updated_at` | string ISO 8601 atau null | Waktu pembaruan terakhir. |

Tampilkan `title_id` dan `desc_id` untuk bahasa Indonesia, atau `title_en` dan `desc_en` untuk bahasa Inggris. Anda menerima kedua bahasa dalam satu respons sehingga tidak perlu mengirim parameter bahasa. Saat pengguna memilih tutorial, gunakan `slug` dari item tersebut untuk membuka detail.

### 3.4. Mengambil daftar

`GET /video-tutorial`

Contoh cURL satu baris (pada PowerShell gunakan `curl.exe` bila `curl` merupakan alias):

```bash
curl --get "https://sg-admin.sg-berjangka.com/api/v1/video-tutorial" --data-urlencode "search=transaksi" --data-urlencode "page=1" --data-urlencode "per_page=20" -H "Accept: application/json" -H "X-API-Key: <API_KEY>" -H "X-Client-Type: mobile-app"
```

Respons `200`:

```json
{
  "data": [
    {
      "id": 7,
      "slug": "k3f9a2-cara-transaksi",
      "title_id": "Cara Transaksi",
      "title_en": "How to Trade",
      "desc_id": "Panduan penggunaan menu transaksi.",
      "desc_en": "A guide to using the trading menu.",
      "embed_url": "https://www.youtube.com/embed/AbCdEfGhIjK",
      "autoplay_embed_url": "https://www.youtube.com/embed/AbCdEfGhIjK?autoplay=1&mute=1&playsinline=1&rel=0",
      "file_url": null,
      "created_at": "2026-12-03T09:30:00+07:00",
      "updated_at": "2026-12-03T09:30:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  },
  "links": {
    "path": "https://sg-admin.sg-berjangka.com/api/v1/video-tutorial",
    "query": { "search": "transaksi", "page": "1", "per_page": "20" }
  }
}
```

### 3.5. Mengambil detail

`GET /video-tutorial/{slug}`

```bash
curl "https://sg-admin.sg-berjangka.com/api/v1/video-tutorial/cara-transaksi" -H "Accept: application/json" -H "X-API-Key: <API_KEY>" -H "X-Client-Type: mobile-app"
```

Respons `200`:

```json
{
  "data": {
    "id": 7,
    "slug": "k3f9a2-cara-transaksi",
    "title_id": "Cara Transaksi",
    "title_en": "How to Trade",
    "desc_id": "Panduan penggunaan menu transaksi.",
    "desc_en": "A guide to using the trading menu.",
    "embed_url": "https://www.youtube.com/embed/AbCdEfGhIjK",
    "autoplay_embed_url": "https://www.youtube.com/embed/AbCdEfGhIjK?autoplay=1&mute=1&playsinline=1&rel=0",
    "file_url": null,
    "created_at": "2026-12-03T09:30:00+07:00",
    "updated_at": "2026-12-03T09:30:00+07:00"
  }
}
```

Jika slug tidak ditemukan: `404`, `error.code = NOT_FOUND`, pesan `Video tutorial tidak ditemukan.`

### 3.6. Menampilkan video

| Kondisi | Tindakan klien |
|---|---|
| `embed_url` terisi | Tampilkan melalui iframe/player YouTube. |
| Membutuhkan autoplay dan `autoplay_embed_url` terisi | Gunakan URL autoplay; hasil pemutaran tetap bergantung pada kebijakan perangkat/player. |
| `embed_url` null, `file_url` terisi | Gunakan `file_url` pada pemutar video langsung. |
| Keduanya null | Tampilkan status video belum tersedia. |

Jika tutorial menyediakan file video langsung, bagian URL pada respons dapat terlihat seperti berikut:

```json
{
  "embed_url": null,
  "autoplay_embed_url": null,
  "file_url": "https://sg-admin.sg-berjangka.com/storage/videos/tutorial/panduan-lama.mp4"
}
```

Cuplikan tersebut hanya menunjukkan field sumber video. Gunakan URL yang diterima tanpa menambahkan domain atau mengubah path-nya.

Contoh elemen pemutar web (ganti placeholder dengan field respons melalui binding framework):

```html
<iframe
  src="EMBED_URL"
  title="JUDUL_TUTORIAL"
  allow="autoplay; encrypted-media; picture-in-picture"
  allowfullscreen
  loading="lazy"
  style="aspect-ratio: 16 / 9; width: 100%; border: 0;">
</iframe>
```

Jika memakai `file_url`, ganti `FILE_URL` pada contoh berikut dengan nilai dari respons:

```html
<video src="FILE_URL" controls preload="metadata" style="width: 100%;"></video>
```

Pasang `embed_url` pada iframe, atau pilih `autoplay_embed_url` jika ingin mencoba pemutaran otomatis tanpa suara. Autoplay tetap bergantung pada izin browser/perangkat. Gunakan `file_url` pada elemen video jika URL embed tidak tersedia.

Tampilkan deskripsi sebagai teks. Jika Anda menampilkan tanggal, baca `created_at` atau `updated_at` sebagai ISO 8601 lalu sesuaikan dengan zona waktu pengguna.

### 3.7. Menangani error

Jika request gagal, baca `error.code` untuk menentukan tindakan aplikasi dan `error.message` untuk mengetahui keterangannya. Contoh respons saat tutorial tidak ditemukan:

```json
{
  "success": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "Video tutorial tidak ditemukan.",
    "details": null
  },
  "meta": {
    "timestamp": "2026-12-03T05:00:00.000Z",
    "path": "/api/v1/video-tutorial/tidak-ada",
    "requestId": "req_ab12cd34ef56gh78"
  }
}
```

| HTTP | `error.code` | Penyebab / penanganan |
|---|---|---|
| `403` | `FORBIDDEN` | Periksa API key dan header origin/mobile Anda. Jika masih ditolak, hubungi tim SG-Admin untuk memeriksa akses. |
| `404` | `NOT_FOUND` | Slug atau route tidak ditemukan. Untuk slug, ambil daftar terbaru. |
| `405` | `METHOD_NOT_ALLOWED` | Method tidak didukung; gunakan GET untuk resource ini. |
| `503` | `SERVICE_UNAVAILABLE` | Layanan sedang tidak tersedia. Coba kembali nanti; hubungi tim SG-Admin jika berlanjut. |
| `500` | `INTERNAL_SERVER_ERROR` | Coba kembali. Jika berulang, laporkan URL request dan `requestId` kepada tim SG-Admin. |

Gunakan status HTTP `200` sebagai tanda request berhasil, lalu baca `data`. Untuk kegagalan, gunakan `error.code` dalam penanganan aplikasi. Saat meminta bantuan, sertakan `meta.requestId` atau header respons `X-Request-Id` agar tim SG-Admin dapat menelusuri permintaan Anda.

### 3.8. Alur penggunaan di aplikasi

1. Saat halaman dibuka, ambil daftar melalui `/video-tutorial` dengan `page=1`.
2. Tampilkan judul dan deskripsi dari setiap item dalam array `data`, menggunakan `title_id`/`desc_id` atau `title_en`/`desc_en` sesuai bahasa pengguna.
3. Saat pengguna mencari, kirim ulang request dengan `search` dan kembalikan `page` ke 1.
4. Saat pengguna berpindah halaman, ubah `page` dengan tetap mempertahankan `search` dan `per_page`.
5. Saat pengguna memilih item, ambil detail melalui `/video-tutorial/{slug}` menggunakan nilai slug dari item yang dipilih.
6. Tampilkan pemutar berdasarkan `embed_url` atau `file_url` yang tersedia.
7. Jika data kosong atau request gagal, tampilkan pesan yang sesuai dengan panduan di atas.
