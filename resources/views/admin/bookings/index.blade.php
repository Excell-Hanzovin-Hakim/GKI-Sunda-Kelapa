@extends('layouts.admin')

@section('title', 'Kelola Peminjaman Ruangan')

@section('content')
    <p class="admin-eyebrow">Fasilitas Gereja</p>

    <h1 class="admin-title">Peminjaman Ruangan</h1>

    <p class="admin-intro">
        Pantau jadwal peminjaman ruangan, batalkan jadwal jika diperlukan, dan kelola daftar ruangan gereja.
    </p>

    <!-- FILTER PEMINJAMAN -->
    <section class="admin-panel" aria-labelledby="filter-title">
        <h2 id="filter-title" class="admin-section-title">
            Daftar Peminjaman
        </h2>

        <form method="GET" action="{{ route('admin.bookings.index') }}" class="admin-form-grid" style="margin-bottom: 20px;">
            <div class="admin-field">
                <label for="filter_room">Ruangan</label>
                <select id="filter_room" name="room_id">
                    <option value="">Semua Ruangan</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected((string) $filters['room_id'] === (string) $room->id)>
                            {{ $room->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-field">
                <label for="filter_date">Tanggal</label>
                <input id="filter_date" name="date" type="date" value="{{ $filters['date'] }}">
            </div>

            <div class="admin-field">
                <label for="filter_status">Status</label>
                <select id="filter_status" name="status">
                    <option value="">Semua Status</option>
                    <option value="confirmed" @selected($filters['status'] === 'confirmed')>Aktif / Terjadwal</option>
                    <option value="cancelled" @selected($filters['status'] === 'cancelled')>Dibatalkan</option>
                </select>
            </div>

            <div class="admin-field" style="display:flex; align-items:flex-end; gap:10px;">
                <button type="submit" class="admin-button">Filter</button>
                <a href="{{ route('admin.bookings.index') }}" class="admin-site-link">Reset</a>
            </div>
        </form>

        @if ($bookings->isEmpty())
            <p>Belum ada data peminjaman ruangan yang sesuai filter.</p>
        @else
            <div style="overflow-x:auto;">
                <table class="admin-table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #DDD6CB;">
                            <th style="padding:10px 8px;">Tanggal &amp; Hari</th>
                            <th style="padding:10px 8px;">Jam</th>
                            <th style="padding:10px 8px;">Ruangan</th>
                            <th style="padding:10px 8px;">Peminjam &amp; Badan Pelayanan</th>
                            <th style="padding:10px 8px;">Keperluan &amp; Perlengkapan</th>
                            <th style="padding:10px 8px;">Status</th>
                            <th style="padding:10px 8px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            <tr style="border-bottom:1px solid #EFECE6;">
                                <td style="padding:10px 8px;">{{ $booking->formatted_date }}</td>
                                <td style="padding:10px 8px; white-space:nowrap;">
                                    {{ $booking->start_time }} - {{ $booking->end_time }}
                                </td>
                                <td style="padding:10px 8px;">{{ $booking->room?->name ?? '-' }}</td>
                                <td style="padding:10px 8px;">
                                    <strong>{{ $booking->borrower_name }}</strong><br>
                                    <small>{{ $booking->borrower_phone }}</small><br>
                                    <small style="color:#696158;">{{ $booking->service_unit }}</small>
                                </td>
                                <td style="padding:10px 8px;">
                                    {{ $booking->purpose }}
                                    @if ($booking->needs_music)
                                        <br><small style="color:#696158;">Alat Musik: {{ $booking->music_equipment }}</small>
                                    @endif
                                    @if ($booking->needs_multimedia)
                                        <br><small style="color:#696158;">Multimedia: {{ $booking->multimedia_equipment }}</small>
                                    @endif
                                </td>
                                <td style="padding:10px 8px;">
                                    @if ($booking->status === 'confirmed')
                                        <span class="admin-badge">Terjadwal</span>
                                    @else
                                        <span class="admin-badge" style="background:#EAE5DD; color:#696158;">Dibatalkan</span>
                                    @endif
                                </td>
                                <td style="padding:10px 8px; display:flex; gap:8px; flex-wrap:wrap;">
                                    @if ($booking->status === 'confirmed')
                                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="admin-button" style="padding:6px 12px; font-size:.82rem;">
                                                Batalkan
                                            </button>
                                        </form>
                                    @endif

                                    <form
                                        method="POST"
                                        action="{{ route('admin.bookings.destroy', $booking) }}"
                                        onsubmit="return confirm('Hapus permanen data peminjaman ini?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-button" style="padding:6px 12px; font-size:.82rem; background:#8B3A3A;">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;">
                {{ $bookings->links() }}
            </div>
        @endif
    </section>

    <!-- KELOLA DAFTAR RUANGAN -->
    <section class="admin-panel" aria-labelledby="rooms-title" style="margin-top:32px;">
        <h2 id="rooms-title" class="admin-section-title">
            Kelola Ruangan Gereja
        </h2>

        <form method="POST" action="{{ route('admin.rooms.store') }}" style="margin-bottom:24px;">
            @csrf

            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="room_name">Nama ruangan</label>
                    <input id="room_name" name="name" type="text" placeholder="Contoh: Ruang Koor" maxlength="120" required>
                </div>

                <div class="admin-field">
                    <label for="room_capacity">Kapasitas (orang)</label>
                    <input id="room_capacity" name="capacity" type="number" min="1" max="2000" value="30" required>
                </div>

                <div class="admin-field">
                    <label for="room_location">Lokasi (opsional)</label>
                    <input id="room_location" name="location" type="text" placeholder="Contoh: Lantai 2" maxlength="120">
                </div>
            </div>

            <div class="admin-field">
                <label for="room_description">Deskripsi / Fasilitas (opsional)</label>
                <textarea id="room_description" name="description" rows="2" maxlength="500" placeholder="Keterangan singkat fasilitas ruangan."></textarea>
            </div>

            <button type="submit" class="admin-button">Tambah Ruangan</button>
        </form>

        <div style="display:grid; gap:12px;">
            @foreach ($rooms as $room)
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; padding:14px 16px; background:#FAF8F4; border:1px solid #E2DDD4; border-radius:8px;">
                    <div>
                        <strong>{{ $room->name }}</strong>
                        <small style="color:#696158;">
                            — Kapasitas {{ $room->capacity }} orang
                            @if ($room->location) · {{ $room->location }} @endif
                        </small>
                        @if ($room->description)
                            <p style="margin:4px 0 0; font-size:.88rem; color:#696158;">{{ $room->description }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.rooms.toggle', $room) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="admin-button" style="padding:6px 14px; font-size:.82rem;">
                            {{ $room->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
@endsection
