# PlayField – Platform Booking Lapangan Futsal & Badminton

Laravel 13 · Filament 5 (panel admin & mitra) · Blade + Tailwind 4 + Alpine (situs pemain) · Midtrans Snap · DomPDF

Tiga peran: **Pemain** (situs publik), **Mitra/Owner** (panel `/mitra`), **Admin** (panel `/admin`).

## Persyaratan
PHP **8.3+** (syarat Laravel 13) dengan ekstensi `mbstring, intl, gd, pdo_mysql, zip, bcmath` · Composer · Node 20+ · MySQL 8 / MariaDB 10.6+ (atau SQLite untuk development).

## Instalasi

```bash
composer create-project laravel/laravel playfield      # Laravel 13
cd playfield
composer require filament/filament barryvdh/laravel-dompdf laravel/socialite

# Salin SELURUH isi folder overlay ini ke dalam project (timpa file yang sudah ada):
#   app/ bootstrap/ config/ database/ resources/ routes/ tests/
# JANGAN menjalankan `php artisan filament:install --panels`; panel sudah disediakan.

# Atur .env (lihat ENV-TAMBAHAN.txt), buat database bila memakai MySQL
php artisan storage:link
php artisan filament:assets
php artisan migrate:fresh --seed
npm install && npm run dev        # terminal 1
php artisan serve                 # terminal 2
php artisan test
```

Bila `composer require` menolak salah satu paket karena konflik versi dengan Laravel 13, catat pesan errornya (paket mana, constraint apa) lalu tangani sebelum lanjut.

### Akun demo (password: `password123`)
| Peran  | Email | Masuk lewat |
|--------|-------|-------------|
| Admin  | admin@playfield.test | `/login` → otomatis ke `/admin` |
| Mitra  | owner@playfield.test | `/login` → otomatis ke `/mitra` |
| Pemain | pemain@playfield.test | `/login` |

Panel Filament memakai sesi yang sama dengan situs, jadi cukup login sekali di `/login`.

## Fitur
**Pemain**: registrasi + **verifikasi email dengan kode OTP 6 digit**, masuk dengan **Google** atau **kode OTP email (tanpa kata sandi)**, cari & filter venue, detail venue (galeri, peta, tarif, ulasan), kalender slot real-time, booking multi-jam, voucher, bayar lunas atau DP 30%, hitung mundur, auto-expire, batal dengan kebijakan refund (≥24 jam 100%, ≥6 jam 50%), jadwalkan ulang (1x), e-ticket QR, invoice PDF, ulasan, favorit, notifikasi email + in-app.

**Panel Mitra (`/mitra`)**: dashboard + laporan dengan filter tanggal (statistik, grafik per hari & per lapangan, tabel transaksi), ekspor CSV/PDF, CRUD venue/lapangan/galeri/fasilitas, tarif reguler/weekend/jam ramai, blokir slot, daftar booking dengan filter, booking walk-in, **check-in** (ketik kode, pemindai barcode, atau kamera) + pelunasan DP, pembatalan oleh pengelola.

**Panel Admin (`/admin`)**: dashboard platform (GMV, pendapatan komisi, grafik, tabel transaksi), verifikasi/tolak venue (dengan alasan), semua booking (+batalkan), refund (tandai selesai), pengguna (buat/ubah/nonaktifkan), voucher, fasilitas, moderasi ulasan, log aktivitas, ekspor laporan.

## Keputusan teknis
| Topik | Pendekatan |
|---|---|
| Anti double booking | `lockForUpdate()` pada baris lapangan + cek ketersediaan di dalam lock + kolom `booking_items.active_slot` **UNIQUE** (di-NULL-kan saat batal/expired). |
| Slot kedaluwarsa | Scheduler `bookings:expire` tiap menit **dan** pelepasan lazy saat ada yang memesan / saat menampilkan jadwal. |
| Webhook Midtrans | Route dikecualikan dari `PreventRequestForgery` (Laravel 13 memeriksa `Sec-Fetch-Site`), diamankan signature SHA-512, idempotent, nominal divalidasi. Pembayaran yang masuk setelah booking expired otomatis membuat catatan refund. |
| Akses | Panel hanya untuk peran yang sesuai (`canAccessPanel`), data mitra dibatasi ke venue miliknya, Policy di setiap aksi sensitif, akun nonaktif tidak bisa masuk. |
| Email & OTP | Verifikasi dengan kode 6 digit (disimpan sebagai HMAC, berlaku 10 menit, maks. 5 percobaan, jeda kirim ulang 60 detik, sekali pakai). Wajib sebelum booking/pembayaran. Masuk via OTP tidak membocorkan apakah email terdaftar. Mengganti email di profil memicu verifikasi ulang. |
| Arsitektur | Controller/Resource tipis → `BookingService`, `PaymentService`, `AvailabilityService`, `PricingService`, `VoucherService`, `ReportService`. |

## Verifikasi email & masuk dengan OTP
Kode OTP dikirim lewat email. Saat development (`MAIL_MAILER=log`) email tidak benar-benar terkirim: kode tampil langsung di halaman (kotak kuning "Mode pengembangan") dan juga tertulis di `storage/logs/laravel.log`. Kotak itu **hanya muncul di `APP_ENV=local`**.
Untuk produksi **wajib isi SMTP asli** (Brevo, Resend, Mailgun, Amazon SES, atau Gmail dengan App Password), jika tidak, pengguna tidak akan menerima kode.

## Login dengan Google
Tombol "Lanjutkan dengan Google" otomatis muncul di halaman masuk dan daftar **begitu client id diisi di `.env`**.

**Google**: https://console.cloud.google.com → buat project → *APIs & Services* → *OAuth consent screen* (isi nama aplikasi, email) → *Credentials* → *Create credentials* → *OAuth client ID* → tipe *Web application* → *Authorized redirect URIs*: `http://127.0.0.1:8000/auth/google/callback` (ganti dengan `APP_URL` Anda; tambahkan versi https untuk produksi). Salin Client ID dan Client secret ke `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`.

Aturan keamanan yang dipakai: akun baru dibuat otomatis; bila email sudah terdaftar, akun hanya ditautkan jika penyedia menjamin email terverifikasi (Google); email yang tidak terjamin tidak pernah ditautkan otomatis, untuk mencegah pengambilalihan akun. Menambah penyedia lain (Facebook, Apple, GitHub) cukup menambah entri di `SocialAuthController::PROVIDERS`, `config/social.php`, dan route.

## Midtrans
1. Daftar di https://dashboard.sandbox.midtrans.com → Settings → Access Keys.
2. `.env`: `PAYMENT_DRIVER=midtrans`, isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY`.
3. Payment Notification URL: `https://domain-anda/payments/notification`. Di localhost, status tetap tersinkron saat pemain kembali dari Snap.
4. Untuk produksi: ajukan akun merchant ke Midtrans, ganti ke key production, `MIDTRANS_IS_PRODUCTION=true`.

## Checklist deploy produksi
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `APP_KEY` baru (`php artisan key:generate`)
- [ ] HTTPS aktif; `SESSION_SECURE_COOKIE=true`; bila di belakang proxy/Cloudflare, atur trusted proxies
- [ ] MySQL produksi + backup terjadwal; `php artisan migrate --force`
- [ ] **SMTP asli** (Mailtrap hanya untuk uji). Tanpa ini email verifikasi tidak sampai
- [ ] `QUEUE_CONNECTION=database` (atau redis) + worker di Supervisor: `php artisan queue:work --tries=3`
- [ ] Cron: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`
- [ ] `php artisan storage:link`, izin tulis `storage/` dan `bootstrap/cache/`
- [ ] Buat admin pertama: `php artisan playfield:make-admin` lalu **hapus/ubah** akun demo (jangan jalankan seeder di produksi; buat data lewat panel)
- [ ] Optimasi: `php artisan optimize && php artisan filament:optimize && npm run build`
- [ ] Midtrans: key production + Notification URL + uji pembayaran sungguhan nominal kecil
- [ ] Pantau error (mis. Sentry/Nightwatch) dan log

## Sebelum dipakai untuk usaha sungguhan
Aplikasi ini sudah mencatat komisi platform, tetapi **belum memiliki penyelesaian dana (payout) otomatis ke mitra**. Uang masuk ke akun Midtrans Anda dan pembagian ke mitra masih manual. Pertimbangkan juga: syarat & ketentuan serta kebijakan privasi, proses refund ke pemain (admin menandai selesai setelah mengembalikan dana lewat dashboard Midtrans), pajak/legalitas usaha, dan verifikasi identitas mitra.

## Testing
`php artisan test` (28 test): double booking, keberurutan jam, jam operasional, expire & pelepasan slot, harga, voucher & kuota, DP, kebijakan refund, reschedule, webhook (signature palsu, idempotensi, pembayaran telat), check-in, otorisasi, proteksi panel per peran, wajib verifikasi email, endpoint slot.
