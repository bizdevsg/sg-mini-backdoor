## [Unreleased]

### Added
- Menu **Tools** > **QR Generator** (`/tools/qr-generator`) untuk Admin dan Superadmin: membuat QR code dari link atau teks (maksimal 500 karakter) dan mengunduhnya sebagai PNG atau SVG. Tidak ada dependency atau migration baru.
- Menu **Video Client Area** (dropdown Video) dengan tabel baru `client_area_videos` dan API `GET /api/v1/video-client-area`; video TikTok yang ada disalin ke tabel ini. Perlu menjalankan migration.
- Dokumentasi khusus API Video YouTube di `docs/api-video-youtube.md` untuk developer frontend/mobile, dan contoh respons di Bruno "List Videos YouTube" yang sebelumnya kosong dilengkapi. Dokumentasi video juga menjelaskan bahwa video TikTok tidak dipakai di mobile apps, dan bahwa API Video YouTube dipakai untuk Video Edukasi. Endpoint `/video-youtube` kini disebut "API Video Edukasi" di dokumentasi, Bruno, dan halaman Dokumentasi API; URL-nya tidak berubah.
- 2FA opsional memakai aplikasi authenticator (TOTP): aktifkan dari Profil Saya, kode cadangan sekali pakai (bisa diunduh sebagai .txt), langkah verifikasi saat login, dan tombol reset oleh superadmin di User Management. Perlu package `pragmarx/google2fa` dan `bacon/bacon-qr-code` serta migration.
- Halaman Profil Saya (`/profil`, dibuka lewat kartu user di bawah sidebar) untuk semua role: info akun, ubah nama dan email (ganti email wajib password), riwayat login, dan ganti password. Ganti password wajib memasukkan password lama; setelah diganti, sesi lain dan "ingat saya" di perangkat lain dikeluarkan.
- Max. Lot pada Specs Produk boleh dikosongkan (API mengirim `null`).
- Specs Produk memakai penanda Coming Soon (menggantikan aktif/nonaktif); semua produk dikirim API dengan field `coming_soon`.
- Menu Testimoni (foto, nama, pekerjaan, testimoni) dan Specs Produk (long name, short name, minimal deposit, contract size, min/max lot, margin, komisi, spread) di Brosur Interaktif, beserta API publik `GET /api/v2/brochure/testimonials` dan `GET /api/v2/brochure/products`. Perlu menjalankan migration.
- Lokasi pengunjung brosur (peta dunia, peringkat negara, dan tabel kota) di halaman Statistik; peta memakai jsVectorMap dari CDN jsDelivr. Lokasi diperkirakan dari IP memakai database GeoLite2 lokal. Perlu package `geoip2/geoip2`, file `storage/app/geoip/GeoLite2-City.mmdb`, dan migration.
- Tombol Copy Link di menu Sales, memakai variabel baru `PRODUCT_SITE_URL` (alamat situs brosur). Isi variabel ini di `.env` server.
- Tombol Hapus di Sales, Video Brosur, Testimoni, dan Specs Produk, dengan konfirmasi dan undo.
- Halaman indeks Brosur Interaktif (`/brosur`) berisi menu Sales, Statistik, dan Video Brosur; menu di sidebar kini langsung membuka halaman ini.
- Video brosur bisa diupload sebagai file WebM (maksimal 50 MB). Link YouTube tetap bisa dipakai sebagai pilihan lain, dan video lama tetap tampil sampai diganti.

### Changed
- Tampilan menu sidebar tanpa dropdown (Beranda, Brosur Interaktif, Notifikasi Push, User Management) diseragamkan dengan menu dropdown: warna dan ukuran ikon serta teksnya sama.
- Menu **Brosur Interaktif** (Sales, Statistik, Video Brosur, Testimoni, Specs Produk) kini juga bisa diakses role Admin, termasuk tambah, ubah, dan hapus. Admin Host tetap tidak bisa.
- Daftar Perbandingan per Sales di halaman Statistik Brosur dibatasi tingginya dan bisa di-scroll, agar kartunya tidak terlalu panjang.
- `GET /api/v1/video-tiktok` tetap aktif tetapi selalu mengembalikan data kosong; klien harus pindah ke `/api/v1/video-client-area`. Data lama tidak dihapus.
- Menu Video lama kini khusus YouTube; link TikTok ditolak di sana.
- API brosur sekarang wajib API key, Origin yang terdaftar, dan ikut blacklist IP. Frontend brosur harus mengirim header `X-API-Key`.
- Endpoint brosur digabung ke grup API v2: ikut tercatat di log API (IP dan user agent pengunjung), batas 120 request per menit, dan header cache v2.
- Error dan akses ditolak pada endpoint brosur kini ikut dicatat di System Logs kategori Error (termasuk IP), sama seperti API lain; pengecualian privasi sebelumnya dicabut.
- API publik brosur (`/sales/{slug}`, `/brochure/events`, `/brochure/videos`) dipindah dari `/api/v1` ke `/api/v2`. Alamat v1 sudah tidak tersedia, jadi frontend brosur harus diperbarui bersamaan dengan deploy.

### Fixed
- Keterangan warna di bawah grafik Perbandingan per Sales (halaman Statistik Brosur) kini menampilkan nama metrik masing-masing, bukan "Brosur dibuka" di semua kotak.
- Mendaftarkan modul API Video YouTube, Video Tutorial, Banner Promo, Banner Reguler, dan Glosarium di katalog System Logs sehingga tidak lagi terbaca Unknown pada log API baru; log lama tetap tersimpan dengan subject Unknown.
- Memperjelas pesan validasi dan petunjuk pilihan notifikasi breaking news UAT agar penyebab error dan kebutuhan mencentang breaking news mudah diketahui.
- Memperbaiki error 500 pada API Video TikTok akibat import Storage ganda serta menghapus deklarasi duplikat terkait upload.
- Mengirim notifikasi manual dan kirim ulang secara langsung tanpa worker antrean, sehingga admin segera melihat hasil pengiriman di riwayat.
- Mengembalikan API banner lama untuk Mini Micro, menambahkan API khusus banner reguler, serta menyiapkan pemindahan banner yang sudah ada ke Mini Micro dan pembaruan cache.
- Memperbaiki pengiriman push notification agar error dalam `headers.statusCode` pada respons Mini Micro tidak ditandai berhasil meskipun HTTP 200, serta memperbaiki migration signals pada SQLite agar pengujian dapat dijalankan.
- Memperbaiki pesan respons 404 pengiriman notifikasi Mini Micro agar tidak langsung menyimpulkan device token hilang dan mengarahkan admin memeriksa alamat serta endpoint UAT, sambil mempertahankan pesan dari server.

### Changed
- Pengecekan notifikasi otomatis Jadwal Live sekarang berjalan tiap 30 menit (menit 00 dan 30), sehingga jam live harus tepat di :00 atau :30 agar notifikasinya terkirim.
- Menggabungkan menu Video dan Video Tutorial ke dalam dropdown Video di bagian Konten agar navigasi lebih ringkas.
- Memindahkan menu Video dari bagian Sistem ke Konten agar pengelolaan video berada bersama menu konten lainnya.
- Mengaktifkan penanda breaking news secara otomatis saat superadmin memilih notifikasi UAT agar tidak perlu mencentang dua pilihan secara manual.
- Memastikan opsi tes notifikasi breaking news UAT hanya tampil dan dapat dipakai superadmin, termasuk saat request dikirim langsung.
- Memisahkan URL tes notifikasi Mini Micro UAT dari URL broadcast agar superadmin dapat menguji UAT saat broadcast menggunakan server utama; kirim ulang tes tetap menuju UAT.
- Mengganti input upload gambar di seluruh form dengan dropzone yang mendukung drag & drop, pratinjau gambar sebelum disimpan, serta tombol ganti dan hapus pilihan.
- Melengkapi koleksi Bruno dengan request daftar dan detail Produk SPA, JFX, dan Prime serta daftar cakupan seluruh route API publik untuk memudahkan pengujian.
- Memperbarui dokumentasi request Bruno Video TikTok dengan contoh respons `file_url`, termasuk nilai null dan batas upload MP4 100 MB.
- Menukar urutan input judul dan konten pada form tambah dan edit berita, sehingga bahasa Inggris tampil sebelum bahasa Indonesia.
- Memindahkan akses riwayat pengiriman notifikasi ke Monitoring Log dan mengarahkan menu Notifikasi Push langsung ke formulir pengiriman; filter dan kirim ulang tetap tersedia di log.
- Mengirim notifikasi Berita dan Banner secara langsung saat konten baru ditandai atau penanda baru diaktifkan, tanpa worker antrean; semua admin yang dapat menyimpan konten dapat memicu pengiriman, dengan hasil dan mode dry run ditampilkan.
- Melengkapi koleksi Postman dengan request terpisah untuk setiap kategori Produk agar seluruh variasi API publik lebih mudah ditemukan.
- Memperbarui koleksi Postman dan menyediakan environment lokal serta production agar pengujian API dapat berpindah target tanpa menyertakan API key asli.
- Menghapus alias API `/banner-mini-micro` agar hanya `/banner` untuk Mini Micro dan `/banner-reguler` untuk banner reguler yang tersedia.
- Melengkapi koleksi Postman dengan seluruh endpoint HTTP API publik SG Admin, sehingga pengujian lintas modul tersedia dalam satu koleksi.
- Mengabaikan folder koleksi Bruno dan Postman yang belum dilacak Git agar koleksi lokal tidak ikut ditambahkan ke repository.

### Added
- Menambahkan instruksi untuk memperbarui koleksi Bruno saat API berubah agar dokumentasi dan request pengujian tetap sesuai dengan implementasi.
- Menambahkan instruksi keselamatan command, lokalisasi, dan pengelolaan changelog di `CLAUDE.md` agar panduan tersebut tersedia bagi pengembang dan asisten proyek.
- Log file Laravel sekarang harian (`laravel-YYYY-MM-DD.log`, default `LOG_STACK=daily`) dan otomatis dihapus setelah `LOG_DAILY_DAYS` hari (default 14).
- System Logs (menu Login/API/Data) sekarang disimpan sebagai file harian per kategori di `storage/logs/activity/{kategori}/YYYY-MM-DD.log` (satu baris JSON per aktivitas), bukan lagi di tabel database. Lokasi bisa diubah lewat `SYSTEM_LOG_PATH`; kegagalan menulis log tidak lagi menggagalkan request.
- Tampilan halaman System Logs diganti dari gaya terminal git menjadi log explorer: histogram volume log dan strip error di atas, lalu daftar log padat dengan kolom waktu dan field `key: value` berwarna (event, user, IP, method, path, status, durasi, context, message); log ditampilkan per hari (default hari ini) dengan navigasi tanggal, filter, dan rentang kustom. Teks deskripsi dan JSON context diwarnai dengan escape HTML penuh.
- Panel Top (Event, IP, Pengguna, Modul) di halaman System Logs kini menampilkan rincian hasil per item: jumlah sukses, 4xx, dan error (5xx / gagal / lockout) dengan bar bertumpuk berwarna dan persentase sukses; log tanpa pengguna dihitung sebagai `system`.
- Panel Top di System Logs kini menampilkan semua IP, event, pengguna, dan modul (bukan hanya 8 teratas) dalam daftar yang bisa di-scroll, dengan jumlah unik dan kolom cari (dibatasi 500 baris per tab).
- Semua error dan akses ditolak (403, 404, 405, 419, 429, 5xx, dst.) kini dicatat ke System Logs kategori baru **Error**, dari admin panel maupun API (termasuk request ke URL yang tidak ada), lewat pencatat terpusat di exception handler. Yang dicatat: status, method, path, route, request id, dan user; tidak pernah payload, query string, atau pesan exception internal. Validasi form, redirect ke login, dan endpoint publik brosur/sales (demi privasi pengunjung) tidak dicatat.
- Log `ip_lockout` kini ditulis setelah log request pemicunya, sehingga di daftar terbaru-dulu lockout tidak tampak terjadi satu request lebih awal.
- Command `system-logs:prune` (terjadwal harian 03:30) menghapus file System Logs yang lebih tua dari `SYSTEM_LOG_RETENTION_DAYS` hari (default 90).
- Migration `move_system_activity_logs_to_files` menyalin data System Logs lama (hanya yang masih dalam retensi 90 hari) dari tabel `system_activity_logs` ke file harian lalu menghapus tabelnya; tabel baru dihapus setelah semua baris berhasil ditulis.
- Menambahkan pembatasan percobaan API key salah per IP: setelah batas tercapai (default 10 kali), IP diblokir sementara selama 5 menit dengan respons `429 TOO_MANY_REQUESTS` dan header `Retry-After`; key yang benar pun ditolak selama blokir, dan batasnya dapat diatur lewat `API_KEY_MAX_FAILED_ATTEMPTS` dan `API_KEY_LOCKOUT_SECONDS`.
- Menambahkan sistem blacklist IP manual untuk API ber-key: IP yang terblokir ditolak `403` sebelum cek origin dan API key, dengan tabel `blocked_ips`, middleware `api.blacklist`, dan pembersihan cache otomatis saat data berubah.
- Menambahkan event log `ip_lockout` (modul Keamanan di System Logs) yang dicatat sekali saat IP kena blokir sementara karena API key salah berulang, berisi IP, jumlah percobaan, dan path.
- Menambahkan kartu peringatan keamanan di dashboard superadmin yang menampilkan jumlah IP yang kena lockout dalam 24 jam terakhir, 5 IP terbaru, tautan ke log dan Blacklist IP, serta tombol Blokir permanen langsung dari dashboard.
- Menambahkan menu superadmin Blacklist IP di grup Monitoring Log untuk melihat, mencari, menambah (dengan alasan dan durasi opsional), dan menghapus IP yang diblokir, lengkap dengan pengujian Pest.
- Menambahkan dokumentasi `docs/api-key-throttle-dan-blacklist.md` yang menjelaskan alur, konfigurasi, langkah deploy, dan cara pengujian throttle serta blacklist.
- Menambahkan pengujian yang memastikan setiap route API ber-log terdaftar di katalog modul System Logs agar tidak tampil sebagai Unknown.
- Menambahkan menu Video Tutorial untuk superadmin dengan upload MP4, judul dan deskripsi bahasa Indonesia dan Inggris, serta pengelolaan video.
- Menyiapkan migration lanjutan untuk mengubah title_id Glosarium lama menjadi title dan menghapus kolom title_en, agar database lama mengikuti form baru.
- Menambahkan menu Glosarium dengan satu judul, deskripsi bahasa Indonesia dan Inggris, serta slug otomatis dari judul.
- Menambahkan pengaturan dry run notifikasi terpisah untuk Production dan UAT di System Settings, termasuk pengiriman ulang, status tes, dan pencatatan perubahan oleh superadmin.
- Menambahkan pilihan superadmin untuk mengirim notifikasi breaking news sungguhan ke UAT saat berita diaktifkan, sementara status breaking news tetap memakai API berita bersama.
- Menambahkan tombol tes breaking news pada detail berita untuk mengirim payload dan news_id ke UAT tanpa mengubah status berita atau target broadcast production.
- Menambahkan upload MP4 opsional hingga 100 MB pada Video TikTok dan `file_url` di API, termasuk penggantian file, dukungan Undo, serta pembaruan cache untuk data lama.
- Menambahkan contoh konfigurasi Supervisor dan panduan Linux untuk menjalankan worker antrean secara otomatis, termasuk pemeriksaan job yang sudah menunggu sebelum worker dimulai.
- Menambahkan koleksi Postman untuk daftar dan detail API banner reguler serta Mini Micro, dengan variabel URL dan API key untuk pengujian.
- Memisahkan menu dan API banner reguler dan Mini Micro agar masing-masing kanal mengelola serta menampilkan banner sendiri; menu Banner memiliki submenu seperti Produk.
- Menambahkan dokumentasi tindak lanjut integrasi notifikasi Mini Micro UAT, termasuk implementasi SG Admin, hasil pengujian dan pertanyaan untuk tim API.
- Menambahkan override Compose untuk menggunakan database MySQL bersama `global-mysql` dan menjalankan aplikasi di port 8082, sehingga phpMyAdmin bersama tetap tersedia di port 8080.
- Menambahkan menu superadmin Notifikasi Push untuk broadcast Announcement/Promotion ke seluruh pengguna aplikasi melalui endpoint Mini Micro `POST /system/private/send-manual-notification`, termasuk form manual dengan penghitung karakter (judul 40, isi 150) dan preview tampilan HP, tombol broadcast dari detail Berita (`news_id`) dan kartu Banner (`promotion_id`) yang ditandai untuk notifikasi, konfirmasi ketik `KIRIM`, riwayat pengiriman pada tabel `push_notifications`, kirim ulang notifikasi gagal, activity log, serta pengujian Pest.
- Menambahkan pengaman broadcast notifikasi: mode dry run aktif secara default (`MINI_MICRO_DRY_RUN=true`, request dikirim dengan `?logOnly=true` sehingga FCM tidak dipanggil), jeda antar broadcast live (`MINI_MICRO_BROADCAST_COOLDOWN_MINUTES`), penolakan broadcast ulang konten yang sama tanpa centang Kirim ulang, pengiriman lewat queue dengan retry otomatis untuk error 5xx, dan API key yang hanya dibaca dari `.env`.
- Menambahkan field boolean `is_notification` pada berita dan banner sebagai penanda kebutuhan notifikasi, termasuk migration, input form admin, validasi dan cast model, serta output pada respons API dengan nilai awal `false`.
- Menambahkan environment Bruno `Local` dengan base URL `http://sg-admin.test/api/v1` serta memperjelas petunjuk pemilihan environment agar endpoint yang belum di-deploy dapat diuji terpisah dari Production.
- Menambahkan endpoint publik daftar Video TikTok aktif pada `/api/v1/video-tiktok`, cache JSON, dokumentasi API, pengujian Pest, serta request Bruno untuk pencarian dan pagination.
- Menambahkan tombol dan fungsi tampil/sembunyikan password yang aksesibel pada form login, dimuat langsung tanpa bergantung pada build Vite, lengkap dengan perubahan ikon, label bantuan, dan status tombol.
- Menambahkan menu superadmin Video TikTok untuk mengelola URL embed, judul, dan status tampil pada tabel `client_area_tiktok_videos`, termasuk ekstraksi otomatis video ID, preview, validasi URL TikTok, activity log, Undo edit/hapus, serta pengujian CRUD.
- Menambahkan service phpMyAdmin pada stack Docker di port lokal `8081` untuk mengelola database MySQL container melalui network internal Compose.
- Menambahkan container Docker berbasis Nginx dan PHP 8.4 FPM untuk local runtime Laravel beserta MySQL, queue worker, scheduler, migration otomatis, healthcheck, dukungan konversi gambar AVIF/WebP, asset Vite terkompilasi, serta volume persisten.
- Menambahkan toggle Trade Pilot Development dan Production pada System Settings, penyimpanan status per environment, activity log, serta field `trade_pilot_dev` dan `trade_pilot_prod` pada endpoint `/api/v1/client-area`.
- Menambahkan menu Produk Akun Prime beserta route CRUD admin dan endpoint public API list/detail pada `/api/v1/produk/prime`, termasuk cache JSON, dokumentasi API, dan validasi kategori `PRIME`.
- Menambahkan konfigurasi izin command lokal Claude untuk mendukung inspeksi dan workflow pengembangan project.
- Menambahkan Bruno collection `bruno/sg-admin-api` untuk seluruh endpoint public API v1, lengkap dengan environment production, autentikasi API key, parameter contoh, body form kontak, dan dokumentasi penggunaan.
- Menambahkan halaman Tambah Sekaligus pada Wakil Pialang Berjangka untuk menambahkan hingga 100 wakil pialang dalam satu kategori, lengkap dengan baris formulir dinamis dan validasi nomor identitas unik.
- Menambahkan metadata pagination JSON pada endpoint daftar kategori Wakil Pialang Berjangka agar client dapat membaca halaman aktif, jumlah item per halaman, total data, rentang data, dan halaman terakhir.
- Menambahkan toast pemberitahuan di pojok kanan bawah dengan aksi Undo selama 10 detik untuk perubahan edit dan hapus pada seluruh modul CRUD admin.
- Menambahkan snapshot Undo terenkripsi, token sekali pakai yang terikat ke user, pemeriksaan konflik perubahan, serta pencadangan privat untuk gambar dan file yang dihapus atau diganti.
- Menambahkan retensi snapshot Undo selama 24 jam dan command terjadwal `crud-undo:prune` untuk menghapus permanen snapshot serta backup file yang sudah melewati retensi.

### Changed
- Memperbarui keterangan penanda notifikasi pada form Berita dan Banner agar menjelaskan bahwa broadcast dilakukan oleh Superadmin dari tombol Notifikasi.
- Mengunci runtime Docker dari PHP 8.4 generik ke PHP 8.4.27 FPM untuk menutup dua celah remote code execution kritis CVE-2026-109618 dan CVE-2026-109619; seluruh service Laravel berbasis image aplikasi perlu dibangun dan dijalankan ulang agar memakai versi aman.
- Deskripsi Produk kini mendukung input Bahasa Indonesia dan English; respons API menambahkan `deskripsi_produk_id` dan `deskripsi_produk_en` sambil mempertahankan `deskripsi_produk` untuk kompatibilitas client lama.
- Menambahkan `deploy.sh` root project ke `.gitignore` agar skrip deployment lokal tidak ikut ter-commit ke repository.
- Endpoint detail publik Signal kini menggunakan UUID melalui `GET /api/v1/signal/{uuid}`; field/kolom slug Signal dihapus, data lama dibackfill melalui migration, dan cache lama tanpa UUID diperbarui otomatis.
- Autentikasi public API kini menyimpan hash SHA-256 melalui `API_KEY_HASH` dan membandingkan hash request secara constant-time; dokumentasi HTML/PDF tidak lagi menampilkan API key asli.
- Endpoint `GET /api/v1/wakil-pialang-berjangka/categories` kini mendukung parameter `page` dan `per_page` serta menyertakan informasi tautan request.
- Flash message admin kini tampil sebagai toast responsif dan dapat ditutup tanpa menggeser konten halaman.
- Scheduler cleanup Undo dijadwalkan setiap hari pukul 03:15 dan dilindungi `withoutOverlapping()`.

### Fixed
- Memperbaiki request Bruno Video TikTok dengan menjadikan environment `Local` sebagai default, mendefinisikan header autentikasi langsung pada request, memperbaiki deklarasi variabel API key lokal, dan mengabaikan file environment lokal yang menyimpan API key agar tidak ikut ter-commit.
- Memperbaiki tombol visibilitas password pada form login agar satu ikon berganti antara mata dan mata dicoret, serta menambahkan versi asset otomatis agar browser tidak memakai fungsi toggle lama dari cache.
- Memulihkan autentikasi akun superadmin pada database Docker lokal dengan memastikan password tersimpan menggunakan hash bcrypt yang didukung Laravel.
- Memperbaiki race condition `image already exists` saat `docker compose build` dengan menetapkan service `app` sebagai satu-satunya pemilik build image Laravel; queue, scheduler, dan migration memakai ulang image tersebut.
- Menyamakan field `confident` Signal sebagai input wajib pada form tambah/edit dan validasi backend agar nilai kosong ditolak sebelum mencapai kolom database yang tidak menerima `NULL`.
- Memperbaiki CRUD admin Signal dengan explicit UUID route binding untuk halaman detail, edit, update, dan hapus tanpa mengubah route key global model; URL numerik lama kini ditolak.
- Memperbaiki penyimpanan `retention_until` pada snapshot Undo agar tidak dibuang oleh mass assignment dan tidak menyebabkan error MySQL pada insert aksi Undo.

### Removed
- Menghapus service phpMyAdmin terpisah di port 8081; pengelolaan database bersama menggunakan phpMyAdmin yang tersedia di port 8080.
- Menghapus field gabungan `trade_pilot` dari respons API System Settings agar status Trade Pilot hanya dibaca secara eksplisit melalui `trade_pilot_dev` dan `trade_pilot_prod`.
- Menghapus alur tambah satuan Wakil Pialang Berjangka (tombol, halaman, route, controller, dan request) sehingga penambahan data baru dilakukan melalui Tambah Sekaligus.
