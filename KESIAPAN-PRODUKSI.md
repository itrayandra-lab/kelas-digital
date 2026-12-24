# Kesiapan produksi RayAcademy

Catatan ini menjelaskan pengamanan dan penanganan beban yang sudah terpasang di rayacademy.id, letaknya di kode, dan alasan beberapa hal sengaja tidak dipakai. Perbarui setiap kali ada yang berubah.

Gambaran situsnya: satu aplikasi Laravel 12 di satu server aaPanel (Nginx, PHP 8.3, MySQL), di belakang Cloudflare. Pembayaran lewat Midtrans, penilaian essay dan chat Raya lewat API AI.

## Cek cepat di server

```bash
cd /www/wwwroot/rayacademy.id
/www/server/php/83/bin/php artisan app:cek-produksi
```

Perintah ini hanya membaca pengaturan, tidak mengubah apa pun, dan tidak menampilkan password atau API key. Kalau ada tanda ✗, bagian "Pengaturan .env di server" di bawah menjelaskan cara membenahinya. Jalankan setiap selesai deploy.

## Yang sudah terpasang di kode

| Hal | Letak | Kenapa |
|---|---|---|
| Rate limiting / throttling | `routes/web.php` (`throttle:`), batas login, daftar, dan Raya di `AppServiceProvider` | Membatasi percobaan login, pendaftaran, checkout, voucher, chat AI, daftar event, serta jawaban (120) dan laporan pelanggaran (30) di layar ujian assessment per menit. Menahan tebak password dan spam. |
| IP pengunjung asli | `bootstrap/app.php` (`trustProxies`) | Hanya IP Cloudflare yang dipercaya. Orang tidak bisa memalsukan IP untuk lolos dari batas di atas. |
| Health check | `/up`, ditambah cek database di `AppServiceProvider` | Menjawab 200 kalau aplikasi dan database hidup, dan error kalau database mati. Alamat ini yang dipantau layanan uptime. |
| Header keamanan | `app/Http/Middleware/SecurityHeaders.php` | Situs tidak bisa ditampilkan di dalam iframe situs lain (clickjacking), browser tidak menebak jenis file, alamat halaman tidak bocor ke situs lain, kamera hanya boleh dipakai situs ini (scan tiket), dan HSTS aktif di produksi. |
| HTTPS dipaksa | `AppServiceProvider` (`URL::forceScheme`) | Semua tautan dan redirect di produksi memakai https, walaupun pengaturan Cloudflare berubah. |
| Cookie login aman | `config/session.php` | Di produksi cookie hanya dikirim lewat https dan tidak bisa dibaca JavaScript (`http_only`). |
| SQL injection | Semua query lewat Eloquent atau query builder | Input pengunjung selalu dikirim sebagai parameter, tidak pernah ditempel langsung ke SQL. |
| XSS | `app/Support/SafeHtml.php`, Blade `{{ }}` | Isi artikel dan materi dibersihkan sebelum tampil. Teks lain di-escape otomatis oleh Blade. |
| CSRF | Bawaan Laravel | Semua form dilindungi token. Yang dikecualikan hanya `payment/notification` dari Midtrans. |
| Notifikasi pembayaran aman dan idempotent | `PaymentController@notification` | Isi notifikasi tidak dipercaya mentah-mentah: status ditanyakan ulang ke Midtrans. Notifikasi yang datang dua kali tidak membuka kelas dua kali. |
| Race condition kursi event | `EventController@register` (`lockForUpdate` dalam transaksi) | Dua orang yang mendaftar pada detik yang sama tidak bisa membuat kursi melebihi kuota. |
| Timeout panggilan luar | `EssayGrader` (20 detik), `Raya\ChatService`, `IndexNow` (5 detik) | Halaman tidak ikut menggantung kalau layanan AI lambat. |
| Queue dan retry dengan jeda | `app/Jobs/GradeEssayAnswers.php`, cron di `routes/console.php` | Penilaian essay dan email tiket jalan di belakang, jadi peserta tidak menunggu. Kalau AI gagal, job mencoba lagi setelah 5 menit, dan setelah 3 kali jawabannya menunggu dinilai admin. |
| Upload file | Validasi `mimes`/`extensions` dan `max` di setiap controller upload | Hanya gambar, PDF, DOCX, atau XLSX/CSV (import soal, data karyawan, dan form profil karyawan, maks. 2 MB dan 10 unggahan per menit) dengan batas ukuran. File impor dibaca lalu dibuang, tidak disimpan. Impor form profil mengganti seluruh form dalam satu transaksi: kalau ada baris yang salah, tidak ada yang berubah. Nama file dibuat ulang oleh Laravel, jadi file `.php` tidak bisa diunggah lalu dijalankan. Gambar slide beranda (`Admin/HomepageController`): JPG/PNG/WEBP, maks. 5 MB, lebar minimal 1000 px, lalu digambar ulang dengan GD menjadi dua WEBP (1920 px dan 1000 px untuk HP) di `storage/app/public/hero`, jadi isi file asli tidak pernah disajikan. Butuh link `public/storage` (`php artisan storage:link`) dan ekstensi PHP GD dengan dukungan WEBP di server. Impor FAQ: XLSX/CSV maks. 2 MB, 10 per menit, baris salah membatalkan seluruh impor. |
| Login karyawan lewat SSO Raycorp (`/karyawan`) | `SsoController`, `config/services.php` (`ssoraycorp`) | Karyawan login di sso.rayandra.com (OpenID Connect dengan PKCE), jadi password mereka tidak disimpan di sini. Kode `state` dan PKCE dicek supaya tautan login tidak bisa dipalsukan (`nonce` ikut dicek kalau SSO mengirimnya; SSO Raycorp tidak mengirim `nonce`), alasan penolakan token dicatat di log tanpa isi tokennya, dan tanda tangan `id_token` dicek dengan kunci publik dari SSO kalau dikirim. SSO Raycorp (dicoba 16 Desember 2026) tidak mengirim `id_token`, jadi identitas diambil dari `/oauth/userinfo` memakai access token yang didapat langsung dari server SSO dengan client secret dan PKCE. Email dari SSO harus ada di data karyawan HR; orang lain ditolak. Baris karyawan dikunci (`lockForUpdate`) saat akun dibuat. Kalau email itu sudah dipakai akun peserta biasa, password lamanya diganti acak dan sesi lain keluar (`AuthenticateSession` di `bootstrap/app.php`), supaya orang yang mendaftar duluan dengan email kantor orang lain tidak ikut memegang akunnya. Akun yang disambungkan admin lewat Data Karyawan (Hubungkan atau Tambah manual) hanya dibuka SSO kalau emailnya sama dengan email SSO atau akunnya cuma Peserta; akun staf dengan email lain ditolak dan dicatat di log, dan Super-Admin tidak bisa disambungkan sama sekali. Tujuannya supaya salah sambung atau sambungan sengaja tidak membuka akses admin orang lain tanpa password. Setiap panggilan ke SSO punya timeout 8 detik, kunci publik SSO di-cache 1 jam, dan redirect/callback dibatasi 300 per menit (satu kantor bisa keluar dari satu IP). |
| Kode akses assessment (`/assessment`) | `AssessmentJoinController`, `Course::newAccessCode`, index unik `courses.access_code` | Assessment tidak tampil di katalog; peserta ikut hanya dengan kode. Kode otomatis 5 karakter acak (sekitar 33 juta kemungkinan), unik di database, dan halaman kode dibatasi 60 kirim per menit supaya tidak bisa ditebak beruntun. Assessment karyawan tetap menolak akun non-karyawan walaupun kodenya benar. |
| Data karyawan dari HR | `Admin\EmployeeController@import`, `app/Support/EmployeeSheet.php` | Hanya file xlsx atau csv sampai 2 MB. Nomor HP di file sengaja dibuang dan tidak disimpan. Server butuh ekstensi PHP `zip` untuk membaca xlsx. |
| Mass assignment | `$fillable` di setiap model | Tidak ada `$request->all()` yang langsung disimpan. |
| Hak akses | Middleware `admin` dan `can:` per halaman | Setiap menu admin dicek izinnya, bukan hanya disembunyikan dari tampilan. |
| Beberapa peran per akun | Peran dipilih lewat centang di Kelola Pengguna (`roles[]`, `UserController::roleRules`); mengubah peran butuh izin `assign roles`, tidak bisa mengubah peran sendiri, Super Admin tidak bisa diberikan lewat form; halaman kelas admin memakai izin `edit courses` | Karyawan bisa sekaligus Penulis, Pengelola Artikel, dan Peserta tanpa akun kedua. Izin peserta (`view courses`, untuk katalog) tidak membuka pengelolaan kelas di panel admin. |
| Rahasia | `.env` tidak masuk git | Tidak ada password atau API key di kode. |
| N+1, index, cache | Dicek setiap ada perubahan tabel atau halaman | Daftar memakai `with()` dan `paginate`, kolom yang dipakai mencari atau berelasi diberi index saat tabelnya dibuat, dan daftar sekolah di beranda serta sitemap di-cache. |
| Log harian | `config/logging.php` (`daily`, 14 hari) | File log lama dihapus otomatis, jadi disk tidak penuh oleh satu file log raksasa. |
| Tes otomatis | `tests/` (lebih dari 120 tes) | Alur penting (pembayaran, voucher, akses kelas, tes, event) dicek sebelum dipush. |

## Pengaturan .env di server

Baris-baris ini harus ada di `.env` server. Setelah mengubahnya, jalankan `php artisan optimize:clear`.

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://rayacademy.id
LOG_STACK=daily
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database

# Login karyawan (SSO Raycorp). Secret diisi langsung di server, jangan di-commit.
SSO_ISSUER=https://sso.rayandra.com
SSO_CLIENT_ID=
SSO_CLIENT_SECRET=
SSO_REDIRECT_URI=https://rayacademy.id/auth/sso/callback
```

Cron scheduler juga harus jalan setiap menit (di aaPanel, menu Cron):

```bash
* * * * * cd /www/wwwroot/rayacademy.id && /www/server/php/83/bin/php artisan schedule:run >> /dev/null 2>&1
```

## Yang diurus di luar kode

| Hal | Di mana | Status |
|---|---|---|
| Perlindungan DDoS | Cloudflare (proxy oranye menyala di DNS) | Kode sudah disiapkan untuk Cloudflare. Pastikan proxy aktif, dan saat diserang nyalakan "Under Attack Mode". |
| SSL/TLS | Cloudflare (mode Full strict) dan sertifikat di aaPanel | Pastikan "Always Use HTTPS" menyala. |
| Backup database dan file upload | aaPanel → Cron → Backup Database dan Backup Site, tiap malam, simpan juga ke penyimpanan di luar server | **Belum dipastikan.** Ini yang paling penting: data pembayaran, nilai, dan peserta hanya ada di satu server. |
| Pantauan uptime | UptimeRobot atau Better Stack (gratis), pantau `https://rayacademy.id/up` | Belum dipasang. Kalau situs atau database mati, notifikasi masuk ke email atau WhatsApp. |
| Pantauan error | Opsional: Sentry (gratis untuk skala kecil) | Belum dipasang. Untuk sekarang, error tercatat di `storage/logs`. |

## Yang sengaja tidak dipakai, dan alasannya

Situs ini satu aplikasi di satu server. Banyak istilah di daftar "wajib" yang beredar ditujukan untuk sistem dengan banyak server, atau untuk bahasa pemrograman lain.

- Load balancer, Kubernetes, Docker, API gateway, reverse proxy sendiri. Semuanya untuk membagi beban ke banyak server. Satu server dengan Cloudflare di depannya cukup untuk lalu lintas sekarang.
- Microservice, gRPC, distributed transaction, message broker terpisah. Tidak ada layanan yang saling memanggil. Antrean memakai tabel database, dan itu cukup untuk email dan penilaian essay.
- WebSocket. Tidak ada fitur yang perlu update seketika (live chat antarpengguna, notifikasi real-time).
- JWT. Login memakai session Laravel. JWT baru berguna kalau ada aplikasi HP atau API untuk pihak lain.
- CORS. Tidak ada API yang dipanggil dari domain lain.
- Connection pool, leaked connection, memory leak, OOM, TCP port exhausted. PHP membuka dan menutup semuanya di setiap request, jadi masalah server yang hidup terus seperti di Node.js atau Go praktis tidak muncul.
- Concurrent map writes, unchecked type assertions. Ini istilah khusus bahasa Go.
- Content-Security-Policy. Belum dipasang karena Midtrans, YouTube, dan script di halaman harus diizinkan satu per satu, dan aturan yang salah bisa diam-diam merusak checkout. Bisa ditambahkan nanti dengan mode report-only dulu.
- CI/CD otomatis. Deploy masih `git pull` manual, dan tes dijalankan sebelum push. Kalau tim bertambah, GitHub Actions bisa ditambahkan untuk menjalankan tes di setiap push.
