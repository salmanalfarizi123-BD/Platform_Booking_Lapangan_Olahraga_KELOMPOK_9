<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">
    <table role="presentation" width="480" cellspacing="0" cellpadding="0" style="max-width:480px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px">
      <tr><td>
        <p style="margin:0 0 24px;font-size:20px;font-weight:800;color:#059669">PlayField</p>
        <p style="margin:0 0 8px;font-size:16px">{{ match ($purpose) { 'login' => 'Gunakan kode berikut untuk masuk ke akun Anda:', 'password_reset' => 'Gunakan kode berikut untuk mengatur ulang kata sandi Anda:', default => 'Gunakan kode berikut untuk memverifikasi email Anda:' } }}</p>
        <p style="margin:16px 0;font-size:36px;font-weight:800;letter-spacing:10px;color:#0f172a">{{ $code }}</p>
        <p style="margin:0 0 16px;font-size:14px;color:#475569">Kode berlaku {{ \App\Services\OtpService::TTL_MINUTES }} menit dan hanya bisa dipakai sekali. Jangan berikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari PlayField.</p>
        <p style="margin:0;font-size:13px;color:#94a3b8">Jika Anda tidak merasa memintanya, abaikan email ini.</p>
      </td></tr>
    </table>
  </td></tr></table>
</body>
</html>
