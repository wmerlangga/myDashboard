<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0; padding:32px 16px; background:#f3f4f6; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" align="center" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:24px 32px; border-bottom:3px solid #2563eb; font-size:20px; font-weight:bold; color:#111827;">{{ config('app.name') }}</td></tr>
        <tr><td style="padding:32px; font-size:15px; line-height:1.6; color:#374151;">
            <p>Halo <strong>{{ $name }}</strong>,</p>
            <p>Kami menerima permintaan untuk mengatur ulang password akun Anda.</p>
            <p style="text-align:center; margin:24px 0;"><a href="{{ $url }}" style="display:inline-block; padding:12px 28px; background:#2563eb; border-radius:6px; color:#ffffff; font-weight:bold; text-decoration:none;">Buat Password Baru</a></p>
            <p>Link ini berlaku selama <strong>{{ config('auth.passwords.users.expire') }} menit</strong>. Jika Anda tidak memintanya, abaikan email ini.</p>
            <p style="font-size:12px; color:#6b7280;">Tombol tidak berfungsi? Salin link ini:<br><a href="{{ $url }}" style="word-break:break-all;">{{ $url }}</a></p>
        </td></tr>
        <tr><td align="center" style="padding:16px; background:#f9fafb; font-size:12px; color:#9ca3af;">Email otomatis, mohon tidak dibalas.</td></tr>
    </table>
</body>
</html>
