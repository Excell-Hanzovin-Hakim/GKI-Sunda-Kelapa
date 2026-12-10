<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Peminjaman Ruangan</title>
</head>
<body style="font-family: Arial, sans-serif; background:#FAF8F4; color:#2D2D2D; padding:24px;">
    <div style="max-width:560px; margin:0 auto; background:#FFFFFF; border:1px solid #E2DDD4; border-radius:12px; padding:28px;">
        <p style="margin:0 0 8px; font-size:12px; letter-spacing:1px; text-transform:uppercase; color:#967030; font-weight:bold;">
            Notifikasi Admin — GKI Sunda Kelapa
        </p>
        <h1 style="margin:0 0 14px; font-size:20px; color:#2D2D2D;">
            Peminjaman Ruangan Baru
        </h1>
        <p style="margin:0 0 18px; line-height:1.6;">
            Ada pengajuan peminjaman ruangan baru melalui website gereja dengan rincian berikut:
        </p>

        <table style="width:100%; border-collapse:collapse; font-size:14px; margin-bottom:20px;">
            <tr>
                <td style="padding:8px 0; color:#68645E; width:160px;">Ruangan</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $booking->room?->name }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Hari, Tanggal</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $booking->formatted_date }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Jam</td>
                <td style="padding:8px 0; font-weight:bold;">{{ $booking->start_time }} - {{ $booking->end_time }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Peminjam</td>
                <td style="padding:8px 0;">{{ $booking->borrower_name }} ({{ $booking->borrower_phone }})</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Badan Pelayanan</td>
                <td style="padding:8px 0;">{{ $booking->service_unit }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Kegiatan</td>
                <td style="padding:8px 0;">{{ $booking->purpose }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Alat Musik</td>
                <td style="padding:8px 0;">
                    {{ $booking->needs_music ? 'Ya — ' . $booking->music_equipment : 'Tidak' }}
                </td>
            </tr>
            <tr>
                <td style="padding:8px 0; color:#68645E;">Multimedia / Studio</td>
                <td style="padding:8px 0;">
                    {{ $booking->needs_multimedia ? 'Ya — ' . $booking->multimedia_equipment : 'Tidak' }}
                </td>
            </tr>
        </table>

        <a
            href="{{ route('admin.bookings.index') }}"
            style="display:inline-block; padding:10px 18px; background:#B2873F; color:#FFFFFF; text-decoration:none; border-radius:8px; font-weight:bold; font-size:14px;"
        >
            Kelola di Dashboard Admin
        </a>
    </div>
</body>
</html>
