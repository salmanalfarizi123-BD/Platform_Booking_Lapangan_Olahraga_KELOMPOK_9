# Panduan Revisi PlayField

Salin isi folder ini ke folder project (timpa file yang sama), lalu ikuti langkah di bawah.

## Daftar perubahan
1. **Kota Surabaya saja**: validasi venue (`VenueRequest`, panel Mitra dan Admin), `config/booking.php`, seeder, dan `venues:import` (default Surabaya).
2. **Lupa kata sandi via OTP**: `PasswordResetController`, view `forgot-password` dan `reset-password`, route `password.*`.
3. **Invoice lewat email**: invoice PDF otomatis dilampirkan di email "Pembayaran diterima" (`BookingNotification`).
4. **Rekap bulanan**: filter Bulan, Tempat (venue), dan Lapangan di dashboard; ekspor CSV/PDF mengikuti filter; PDF memuat rekap per lapangan.
5. **Email asli**: contoh pengaturan SMTP Gmail di `.env.example`.

## Langkah setelah menyalin file
1. Buka `.env` lalu ubah (lihat `.env.example`):
   - `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_SCHEME=null`
   - `MAIL_USERNAME` dan `MAIL_FROM_ADDRESS` diisi email Gmail
   - `MAIL_PASSWORD` diisi **App Password** Gmail (16 karakter, bukan password login)
   - `QUEUE_CONNECTION=sync` (supaya email langsung terkirim tanpa `queue:work`)
2. Jalankan `php artisan config:clear`.
3. Jika mau memakai data contoh baru (semua venue di Surabaya): `php artisan migrate:fresh --seed`.
4. Jika data venue lama masih ada kota lain, ubah kolom `city` menjadi `Surabaya` atau hapus venue tersebut.

## Cara uji cepat
- **OTP ke email**: Daftar atau login OTP lalu cek inbox.
- **Lupa password**: Login, klik "Lupa kata sandi?", isi email, masukkan kode dan kata sandi baru.
- **Invoice email**: Booking lalu bayar (mode fake juga bisa), cek email "Pembayaran diterima" dengan lampiran PDF.
- **Rekap**: Login mitra, buka dashboard, pilih Bulan, Tempat, dan Lapangan, lalu coba ekspor.
