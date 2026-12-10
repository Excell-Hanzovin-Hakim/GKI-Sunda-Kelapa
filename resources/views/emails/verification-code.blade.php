<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi Email</title>
</head>
<body style="font-family: Arial, sans-serif; background:#FAF8F4; color:#2D2D2D; padding:24px;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:1px solid #E2DDD4; border-radius:12px; padding:28px;">
        <p style="margin:0 0 8px; font-size:12px; letter-spacing:1px; text-transform:uppercase; color:#967030; font-weight:bold;">
            GKI Sunda Kelapa
        </p>
        <h1 style="margin:0 0 14px; font-size:22px; color:#2D2D2D;">
            Verifikasi Email Akun Jemaat
        </h1>
        <p style="margin:0 0 16px; line-height:1.6;">
            Shalom <strong>{{ $userName }}</strong>,<br>
            Gunakan kode verifikasi berikut untuk mengaktifkan akun Anda di website GKI Sunda Kelapa:
        </p>

        <div style="text-align:center; margin:24px 0; padding:16px; background:#EFECE6; border-radius:10px;">
            <span style="font-size:32px; font-weight:bold; letter-spacing:8px; color:#2D2D2D;">
                {{ $code }}
            </span>
        </div>

        <p style="margin:0 0 12px; font-size:14px; color:#68645E; line-height:1.6;">
            Kode ini berlaku selama <strong>15 menit</strong>. Jangan bagikan kode ini kepada siapa pun.
        </p>
        <p style="margin:0; font-size:13px; color:#68645E;">
            Jika Anda tidak merasa mendaftar di website GKI Sunda Kelapa, abaikan email ini.
        </p>
    </div>
</body>
</html>
