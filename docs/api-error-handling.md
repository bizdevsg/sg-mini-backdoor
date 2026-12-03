# API Error Handling

Semua error di `/api/*` memakai satu format, dibentuk di satu tempat: `App\Support\ApiErrorRenderer`
(didaftarkan di `bootstrap/app.php`). Endpoint baru tidak perlu menulis format error sendiri.

```json
{
  "success": false,
  "error": { "code": "NOT_FOUND", "message": "Glosarium tidak ditemukan.", "details": null },
  "meta": { "timestamp": "2026-12-03T05:00:00.000Z", "path": "/api/v1/glosarium/x", "requestId": "req_ab12cd34ef56gh78" }
}
```

- Frontend menangani error lewat `error.code`, bukan teks `message`.
- `details` berisi pesan per field untuk `VALIDATION_ERROR` (`{ "field": ["pesan"] }`), selain itu `null`.
- `requestId` juga dikirim di header `X-Request-Id` dan dicatat di log. Klien boleh mengirim `X-Request-Id` sendiri (8-64 karakter `A-Za-z0-9_-`).
- Stack trace, query, dan pesan exception internal tidak pernah dikirim, termasuk saat `APP_DEBUG=true`. Cari detailnya di log lewat `requestId`.
- Response sukses tidak berubah.

## Daftar code

| HTTP | Code | Kapan |
|---|---|---|
| 400 | `BAD_REQUEST` | Request tidak valid |
| 401 | `UNAUTHORIZED` | Belum login / sesi tidak valid |
| 403 | `FORBIDDEN` | API key salah, origin tidak diizinkan, tanpa hak akses |
| 404 | `NOT_FOUND` | Data atau route tidak ada |
| 405 | `METHOD_NOT_ALLOWED` | Method tidak didukung route |
| 409 | `RESOURCE_CONFLICT` | Bentrok dengan data yang ada |
| 413 | `PAYLOAD_TOO_LARGE` | Body terlalu besar |
| 415 | `UNSUPPORTED_MEDIA_TYPE` | Content-Type tidak didukung |
| 422 | `VALIDATION_ERROR` | Validasi gagal |
| 429 | `TOO_MANY_REQUESTS` | Kena rate limit (header `Retry-After` dipertahankan) |
| 500 | `INTERNAL_SERVER_ERROR` | Error tak terduga |
| 502 | `EXTERNAL_SERVICE_ERROR` | Layanan eksternal bermasalah |
| 503 | `SERVICE_UNAVAILABLE` | Public API dinonaktifkan / layanan tidak tersedia |
| 504 | `GATEWAY_TIMEOUT` | Timeout gateway |

## Dari kode

- Data tidak ketemu: `abort_if($x === null, 404, 'Pesan untuk pengguna.')`. Pesan `abort()` hanya dipakai untuk status 400, 404, 409, 413, 415; selain itu dipakai pesan default.
- Error dengan code sendiri (`UPPERCASE_SNAKE_CASE`): `throw new App\Exceptions\ApiException(422, 'INSUFFICIENT_BALANCE', 'Saldo tidak cukup.')`.
- Jangan pakai `firstOrFail()` / `findOrFail()` untuk menampilkan pesan; cukup biarkan, hasilnya tetap `NOT_FOUND` dengan pesan default, tanpa nama model.
- Jangan mengembalikan HTTP 200 untuk request yang gagal.

Catatan: API key salah/tidak ada tetap `403 FORBIDDEN` (bukan 401) supaya klien yang sudah ada tidak rusak.
