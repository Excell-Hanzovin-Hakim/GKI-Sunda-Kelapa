@extends('layouts.main')

@section('title', 'Peminjaman Ruangan — GKI Sunda Kelapa')

@section('content')
    <section class="booking-hero" aria-labelledby="booking-page-title">
        <div class="section-container">
            <p class="section-eyebrow">Fasilitas Gereja</p>
            <h1 class="section-title" id="booking-page-title">Formulir Peminjaman Ruangan</h1>
            <p class="booking-subtitle">
                Formulir ini disediakan untuk membantu jemaat dan badan pelayanan mengajukan peminjaman ruangan gereja.
                Slot jam yang sudah dipinjam otomatis terkunci agar tidak terjadi bentrok jadwal.
            </p>
        </div>
    </section>

    <section class="section booking-section" aria-label="Formulir dan jadwal peminjaman ruangan">
        <div class="section-container">
            @if (session('status'))
                <div class="booking-alert booking-alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="booking-alert booking-alert-error" role="alert">
                    <strong>Peminjaman belum dapat diproses:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($rooms->isEmpty())
                <div class="booking-card">
                    <p>Belum ada ruangan yang tersedia untuk dipinjam saat ini. Silakan hubungi sekretariat gereja.</p>
                </div>
            @else
                <div class="booking-layout">
                    <!-- FORMULIR PEMINJAMAN -->
                    <div class="booking-card">
                        <h2 class="booking-card-title">Ajukan Peminjaman Ruangan</h2>

                        @guest
                            <div class="booking-login-notice" role="region" aria-label="Informasi login peminjam">
                                <p>
                                    <strong>Login Jemaat Diperlukan:</strong> Anda dapat mengecek ketersediaan ruangan dan jam di bawah ini,
                                    namun untuk mengajukan peminjaman silakan login terlebih dahulu.
                                </p>
                                <div class="booking-login-actions">
                                    <a href="{{ route('login') }}" class="booking-login-btn">Login Jemaat</a>
                                    <a href="{{ route('register') }}" class="booking-register-link">Belum punya akun? Daftar</a>
                                </div>
                            </div>
                        @elseif (auth()->user()->role !== 'admin' && ! auth()->user()->email_verified_at)
                            <div class="booking-login-notice" role="region" aria-label="Informasi verifikasi email">
                                <p>
                                    <strong>Verifikasi Email Diperlukan:</strong> Masukkan kode verifikasi 6 digit yang dikirim ke
                                    <strong>{{ auth()->user()->email }}</strong> sebelum mengajukan peminjaman ruangan.
                                </p>
                                <div class="booking-login-actions">
                                    <a href="{{ route('verification.notice') }}" class="booking-login-btn">Verifikasi Email Sekarang</a>
                                </div>
                            </div>
                        @endguest

                        <form
                            method="POST"
                            action="{{ route('bookings.store') }}"
                            id="room-booking-form"
                            class="booking-form"
                        >
                            @csrf

                            <!-- 1. PILIH LANTAI & RUANGAN -->
                            @php
                                $activeRoom = $rooms->firstWhere('id', (int) old('room_id', $selectedRoomId)) ?? $rooms->first();
                                $floors = $rooms->pluck('location')->filter()->unique()->values();
                                $activeFloor = $activeRoom?->location ?? $floors->first();
                            @endphp
                            <div class="booking-field">
                                <div class="booking-form-row">
                                    <div class="booking-field">
                                        <label for="room_floor">1a. Pilih Area / Lantai</label>
                                        <select id="room_floor">
                                            @foreach ($floors as $floor)
                                                <option value="{{ $floor }}" @selected($activeFloor === $floor)>
                                                    {{ $floor }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="booking-field">
                                        <label for="room_id">1b. Pilih Ruangan</label>
                                        <select id="room_id" name="room_id" required>
                                            @foreach ($rooms as $room)
                                                <option
                                                    value="{{ $room->id }}"
                                                    data-capacity="{{ $room->capacity }}"
                                                    data-location="{{ $room->location ?? '-' }}"
                                                    data-description="{{ $room->description ?? '' }}"
                                                    @selected((int) old('room_id', $selectedRoomId) === $room->id)
                                                >
                                                    {{ $room->name }} (Kapasitas {{ $room->capacity }} orang)
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="room-info-box" id="room-info-box">
                                    <div class="room-info-meta" style="margin-bottom:0;">
                                        <span><strong>Area:</strong> <span id="room-info-location">{{ $activeRoom->location ?? '-' }}</span></span>
                                        <span><strong>Kapasitas:</strong> <span id="room-info-capacity">{{ $activeRoom->capacity }}</span> orang</span>
                                    </div>
                                    <p id="room-info-description" @if (! $activeRoom->description) hidden @endif>{{ $activeRoom->description }}</p>
                                </div>
                            </div>

                            <!-- 2. PILIH TANGGAL & HARI -->
                            <div class="booking-field">
                                <label for="booking_date">2. Hari &amp; Tanggal Peminjaman</label>
                                <div class="date-day-row">
                                    <input
                                        type="date"
                                        id="booking_date"
                                        name="booking_date"
                                        value="{{ old('booking_date', $selectedDate) }}"
                                        min="{{ now()->toDateString() }}"
                                        required
                                    >
                                    <div class="day-badge" id="selected-day-display" aria-live="polite">
                                        {{ $formattedDate }}
                                    </div>
                                </div>
                            </div>

                            <!-- 3. PILIH JAM -->
                            <div class="booking-field">
                                <div class="slot-header">
                                    <label>3. Jam Mulai &amp; Jam Selesai (Klik 1 slot atau klik jam mulai lalu jam selesai)</label>
                                    <button type="button" class="slot-reset-btn" id="reset-slots-btn" hidden>
                                        Reset Jam
                                    </button>
                                </div>

                                <div class="slot-legend">
                                    <span><i class="legend-dot available"></i> Tersedia</span>
                                    <span><i class="legend-dot selected"></i> Dipilih</span>
                                    <span><i class="legend-dot booked"></i> Sudah Dipinjam (Terkunci)</span>
                                </div>

                                <div class="time-slots-grid" id="time-slots-grid" role="group" aria-label="Pilihan jam peminjaman">
                                    @foreach ($slots as $index => $slot)
                                        <button
                                            type="button"
                                            class="time-slot-btn {{ $slot['is_booked'] ? 'is-booked' : '' }}"
                                            data-index="{{ $index }}"
                                            data-start="{{ $slot['start'] }}"
                                            data-end="{{ $slot['end'] }}"
                                            @disabled($slot['is_booked'])
                                        >
                                            <span class="slot-time">{{ $slot['label'] }}</span>
                                            <span class="slot-status">
                                                @if ($slot['is_booked'])
                                                    Sudah Dipinjam{{ $slot['purpose'] ? ' — ' . \Illuminate\Support\Str::limit($slot['purpose'], 24) : '' }}
                                                @else
                                                    Tersedia
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>

                                <input type="hidden" name="start_time" id="start_time" value="{{ old('start_time') }}">
                                <input type="hidden" name="end_time" id="end_time" value="{{ old('end_time') }}">

                                <div class="selected-time-summary" id="selected-time-summary" aria-live="polite">
                                    @if (old('start_time') && old('end_time'))
                                        Jam dipilih: <strong>{{ old('start_time') }} - {{ old('end_time') }}</strong>
                                    @else
                                        Belum ada jam yang dipilih.
                                    @endif
                                </div>
                            </div>

                            @auth
                                <!-- 4. IDENTITAS PEMINJAM & BADAN PELAYANAN -->
                                <div class="booking-form-row">
                                    <div class="booking-field">
                                        <label for="borrower_name">Nama Lengkap Peminjam</label>
                                        <input
                                            type="text"
                                            id="borrower_name"
                                            name="borrower_name"
                                            value="{{ old('borrower_name', auth()->user()->name) }}"
                                            maxlength="120"
                                            required
                                        >
                                    </div>

                                    <div class="booking-field">
                                        <label for="borrower_phone">Nomor Telepon / WhatsApp</label>
                                        <input
                                            type="text"
                                            id="borrower_phone"
                                            name="borrower_phone"
                                            value="{{ old('borrower_phone', auth()->user()->phone) }}"
                                            placeholder="Contoh: 081234567890"
                                            maxlength="30"
                                            required
                                        >
                                    </div>
                                </div>

                                <div class="booking-field">
                                    <label for="service_unit">Badan Pelayanan</label>
                                    <select id="service_unit" name="service_unit" required>
                                        <option value="">-- Pilih Badan Pelayanan --</option>
                                        @foreach ($serviceUnits as $unit)
                                            <option value="{{ $unit }}" @selected(old('service_unit') === $unit)>
                                                {{ $unit }}
                                            </option>
                                        @endforeach
                                        <option value="Lainnya" @selected(old('service_unit') === 'Lainnya')>
                                            Lainnya
                                        </option>
                                    </select>
                                </div>

                                <div class="booking-field" id="service-unit-other-wrap" @if (old('service_unit') !== 'Lainnya') hidden @endif>
                                    <label for="service_unit_other">Sebutkan Badan Pelayanan / Pihak Lainnya</label>
                                    <input
                                        type="text"
                                        id="service_unit_other"
                                        name="service_unit_other"
                                        value="{{ old('service_unit_other') }}"
                                        placeholder="Contoh: Panitia Natal / Jemaat"
                                        maxlength="120"
                                    >
                                </div>

                                <div class="booking-field">
                                    <label for="purpose">Kebutuhan Peminjaman Ruangan untuk Kegiatan</label>
                                    <input
                                        type="text"
                                        id="purpose"
                                        name="purpose"
                                        value="{{ old('purpose') }}"
                                        placeholder="Contoh: Latihan Paduan Suara / Rapat Komisi"
                                        maxlength="255"
                                        required
                                    >
                                </div>

                                <!-- 5. PERLENGKAPAN ALAT MUSIK & MULTIMEDIA -->
                                <div class="booking-form-row">
                                    <div class="booking-field">
                                        <label>Apakah Membutuhkan Perlengkapan Alat Musik?</label>
                                        <div class="radio-pill-group">
                                            <label class="radio-pill">
                                                <input type="radio" name="needs_music" value="1" @checked(old('needs_music') === '1')>
                                                <span>Ya</span>
                                            </label>
                                            <label class="radio-pill">
                                                <input type="radio" name="needs_music" value="0" @checked(old('needs_music', '0') === '0')>
                                                <span>Tidak</span>
                                            </label>
                                        </div>
                                        <div id="music-equipment-wrap" @if (old('needs_music') !== '1') hidden @endif>
                                            <input
                                                type="text"
                                                id="music_equipment"
                                                name="music_equipment"
                                                value="{{ old('music_equipment') }}"
                                                placeholder="Alat musik apa saja yang akan digunakan?"
                                                maxlength="500"
                                            >
                                        </div>
                                    </div>

                                    <div class="booking-field">
                                        <label>Apakah Membutuhkan Perlengkapan Multimedia/Studio?</label>
                                        <div class="radio-pill-group">
                                            <label class="radio-pill">
                                                <input type="radio" name="needs_multimedia" value="1" @checked(old('needs_multimedia') === '1')>
                                                <span>Ya</span>
                                            </label>
                                            <label class="radio-pill">
                                                <input type="radio" name="needs_multimedia" value="0" @checked(old('needs_multimedia', '0') === '0')>
                                                <span>Tidak</span>
                                            </label>
                                        </div>
                                        <div id="multimedia-equipment-wrap" @if (old('needs_multimedia') !== '1') hidden @endif>
                                            <input
                                                type="text"
                                                id="multimedia_equipment"
                                                name="multimedia_equipment"
                                                value="{{ old('multimedia_equipment') }}"
                                                placeholder="Perlengkapan multimedia apa saja yang akan digunakan?"
                                                maxlength="500"
                                            >
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="booking-submit-btn" id="booking-submit-btn">
                                    Ajukan Peminjaman Ruangan
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="booking-submit-btn booking-submit-link">
                                    Login untuk Mengajukan Peminjaman
                                </a>
                            @endauth
                        </form>
                    </div>

                    <!-- DAFTAR JADWAL PEMINJAMAN MENDATANG -->
                    <aside class="booking-card booking-schedule-card" aria-labelledby="schedule-title">
                        <h2 class="booking-card-title" id="schedule-title">Jadwal Ruangan Terpakai</h2>
                        <p class="schedule-intro">
                            Daftar peminjaman aktif yang sudah terjadwal. Tanggal dan jam berikut tidak dapat dipilih lagi.
                        </p>

                        @if ($upcomingBookings->isEmpty())
                            <p class="empty-schedule">Belum ada peminjaman ruangan yang terjadwal.</p>
                        @else
                            <ul class="schedule-list">
                                @foreach ($upcomingBookings as $item)
                                    <li class="schedule-item">
                                        <div class="schedule-item-top">
                                            <span class="schedule-room">{{ $item->room?->name }}</span>
                                            <span class="schedule-time">{{ $item->start_time }} - {{ $item->end_time }}</span>
                                        </div>
                                        <div class="schedule-date">{{ $item->formatted_date }}</div>
                                        <div class="schedule-purpose">{{ $item->purpose }}</div>
                                        <div class="schedule-borrower">
                                            {{ $item->service_unit }} · {{ $item->borrower_name }}
                                        </div>

                                        @if ($item->needs_music || $item->needs_multimedia)
                                            <div class="schedule-equipment-tags">
                                                @if ($item->needs_music)
                                                    <span class="equipment-tag">Alat Musik: {{ $item->music_equipment }}</span>
                                                @endif
                                                @if ($item->needs_multimedia)
                                                    <span class="equipment-tag">Multimedia: {{ $item->multimedia_equipment }}</span>
                                                @endif
                                            </div>
                                        @endif

                                        @if (auth()->check() && ($item->user_id === auth()->id() || auth()->user()->role === 'admin'))
                                            <form
                                                method="POST"
                                                action="{{ route('bookings.cancel', $item) }}"
                                                class="schedule-cancel-form"
                                                onsubmit="return confirm('Batalkan peminjaman ini? Slot jam akan terbuka kembali.');"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="schedule-cancel-btn">
                                                    Batalkan Peminjaman
                                                </button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </aside>
                </div>
            @endif
        </div>
    </section>

    @if ($rooms->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const floorSelect = document.getElementById('room_floor');
                const roomSelect = document.getElementById('room_id');
                const dateInput = document.getElementById('booking_date');
                const dayDisplay = document.getElementById('selected-day-display');
                const slotsGrid = document.getElementById('time-slots-grid');
                const startInput = document.getElementById('start_time');
                const endInput = document.getElementById('end_time');
                const summaryEl = document.getElementById('selected-time-summary');
                const resetBtn = document.getElementById('reset-slots-btn');
                const form = document.getElementById('room-booking-form');

                const infoLocation = document.getElementById('room-info-location');
                const infoCapacity = document.getElementById('room-info-capacity');
                const infoDescription = document.getElementById('room-info-description');

                const serviceUnitSelect = document.getElementById('service_unit');
                const serviceUnitOtherWrap = document.getElementById('service-unit-other-wrap');
                const serviceUnitOtherInput = document.getElementById('service_unit_other');
                const musicWrap = document.getElementById('music-equipment-wrap');
                const musicInput = document.getElementById('music_equipment');
                const multimediaWrap = document.getElementById('multimedia-equipment-wrap');
                const multimediaInput = document.getElementById('multimedia_equipment');

                const availabilityUrl = @json(route('bookings.availability'));

                let slotsData = @json($slots);
                let anchorIndex = null;
                let rangeStart = null;
                let rangeEnd = null;

                if (startInput.value && endInput.value) {
                    const sIdx = slotsData.findIndex(s => s.start === startInput.value);
                    const eIdx = slotsData.findIndex(s => s.end === endInput.value);
                    if (sIdx !== -1 && eIdx !== -1 && sIdx <= eIdx) {
                        const anyBooked = slotsData.slice(sIdx, eIdx + 1).some(s => s.is_booked);
                        if (!anyBooked) {
                            rangeStart = sIdx;
                            rangeEnd = eIdx;
                            anchorIndex = sIdx;
                        } else {
                            startInput.value = '';
                            endInput.value = '';
                        }
                    }
                }

                const allRoomOptions = Array.from(roomSelect.options).map(opt => ({
                    value: opt.value,
                    text: opt.textContent.trim(),
                    capacity: opt.dataset.capacity || '-',
                    location: opt.dataset.location || '-',
                    description: opt.dataset.description || '',
                }));

                function filterRoomsByFloor(preserveSelection = false) {
                    if (!floorSelect) return;
                    const selectedFloor = floorSelect.value;
                    const currentValue = roomSelect.value;
                    const filtered = allRoomOptions.filter(o => o.location === selectedFloor);

                    roomSelect.innerHTML = '';
                    filtered.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = item.value;
                        opt.textContent = item.text;
                        opt.dataset.capacity = item.capacity;
                        opt.dataset.location = item.location;
                        opt.dataset.description = item.description;
                        roomSelect.appendChild(opt);
                    });

                    if (preserveSelection && filtered.some(o => o.value === currentValue)) {
                        roomSelect.value = currentValue;
                    } else if (filtered.length > 0) {
                        roomSelect.value = filtered[0].value;
                    }

                    updateRoomInfo();
                }

                function updateRoomInfo() {
                    const opt = roomSelect.options[roomSelect.selectedIndex];
                    if (!opt) return;
                    if (infoLocation) infoLocation.textContent = opt.dataset.location || '-';
                    if (infoCapacity) infoCapacity.textContent = opt.dataset.capacity || '-';
                    if (infoDescription) {
                        const desc = opt.dataset.description || '';
                        infoDescription.textContent = desc;
                        infoDescription.hidden = desc === '';
                    }
                }

                function clearSelection() {
                    anchorIndex = null;
                    rangeStart = null;
                    rangeEnd = null;
                    startInput.value = '';
                    endInput.value = '';
                    renderSlots();
                }

                function updateSummary() {
                    if (rangeStart === null || rangeEnd === null) {
                        summaryEl.innerHTML = 'Belum ada jam yang dipilih.';
                        resetBtn.hidden = true;
                        return;
                    }

                    const startTime = slotsData[rangeStart].start;
                    const endTime = slotsData[rangeEnd].end;
                    const hours = rangeEnd - rangeStart + 1;

                    startInput.value = startTime;
                    endInput.value = endTime;
                    summaryEl.innerHTML = `Jam dipilih: <strong>${startTime} - ${endTime}</strong> (${hours} jam)`;
                    resetBtn.hidden = false;
                }

                function renderSlots() {
                    slotsGrid.innerHTML = '';

                    slotsData.forEach((slot, index) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'time-slot-btn';

                        const isSelected = rangeStart !== null && rangeEnd !== null && index >= rangeStart && index <= rangeEnd;

                        if (slot.is_booked) {
                            btn.classList.add('is-booked');
                            btn.disabled = true;
                        } else if (isSelected) {
                            btn.classList.add('is-selected');
                        }

                        const timeSpan = document.createElement('span');
                        timeSpan.className = 'slot-time';
                        timeSpan.textContent = slot.label;

                        const statusSpan = document.createElement('span');
                        statusSpan.className = 'slot-status';
                        if (slot.is_booked) {
                            const purposeText = slot.purpose
                                ? ' — ' + (slot.purpose.length > 24 ? slot.purpose.slice(0, 24) + '…' : slot.purpose)
                                : '';
                            statusSpan.textContent = 'Sudah Dipinjam' + purposeText;
                        } else if (isSelected) {
                            statusSpan.textContent = 'Dipilih';
                        } else {
                            statusSpan.textContent = 'Tersedia';
                        }

                        btn.appendChild(timeSpan);
                        btn.appendChild(statusSpan);

                        if (!slot.is_booked) {
                            btn.addEventListener('click', () => handleSlotClick(index));
                        }

                        slotsGrid.appendChild(btn);
                    });

                    updateSummary();
                }

                function handleSlotClick(index) {
                    if (anchorIndex === null || (rangeStart !== null && rangeEnd !== null && rangeStart !== rangeEnd)) {
                        anchorIndex = index;
                        rangeStart = index;
                        rangeEnd = index;
                    } else if (index === anchorIndex) {
                        clearSelection();
                        return;
                    } else {
                        const low = Math.min(anchorIndex, index);
                        const high = Math.max(anchorIndex, index);
                        const hasBookedInBetween = slotsData.slice(low, high + 1).some(s => s.is_booked);

                        if (hasBookedInBetween) {
                            anchorIndex = index;
                            rangeStart = index;
                            rangeEnd = index;
                        } else {
                            rangeStart = low;
                            rangeEnd = high;
                        }
                    }

                    renderSlots();
                }

                async function fetchAvailability() {
                    const roomId = roomSelect.value;
                    const date = dateInput.value;
                    if (!roomId || !date) return;

                    slotsGrid.classList.add('is-loading');

                    try {
                        const url = `${availabilityUrl}?room_id=${encodeURIComponent(roomId)}&date=${encodeURIComponent(date)}`;
                        const response = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                        });

                        if (!response.ok) return;

                        const data = await response.json();
                        slotsData = data.slots || [];
                        dayDisplay.textContent = data.formatted_date || date;
                        clearSelection();
                    } finally {
                        slotsGrid.classList.remove('is-loading');
                    }
                }

                if (floorSelect) {
                    filterRoomsByFloor(true);
                    floorSelect.addEventListener('change', () => {
                        filterRoomsByFloor(false);
                        fetchAvailability();
                    });
                }

                roomSelect.addEventListener('change', () => {
                    updateRoomInfo();
                    fetchAvailability();
                });

                dateInput.addEventListener('change', fetchAvailability);
                resetBtn.addEventListener('click', clearSelection);

                if (serviceUnitSelect && serviceUnitOtherWrap) {
                    serviceUnitSelect.addEventListener('change', () => {
                        const isOther = serviceUnitSelect.value === 'Lainnya';
                        serviceUnitOtherWrap.hidden = !isOther;
                        if (serviceUnitOtherInput) {
                            serviceUnitOtherInput.required = isOther;
                        }
                    });
                }

                document.querySelectorAll('input[name="needs_music"]').forEach((radio) => {
                    radio.addEventListener('change', () => {
                        const yes = radio.value === '1' && radio.checked;
                        if (musicWrap) musicWrap.hidden = !yes;
                        if (musicInput) musicInput.required = yes;
                    });
                });

                document.querySelectorAll('input[name="needs_multimedia"]').forEach((radio) => {
                    radio.addEventListener('change', () => {
                        const yes = radio.value === '1' && radio.checked;
                        if (multimediaWrap) multimediaWrap.hidden = !yes;
                        if (multimediaInput) multimediaInput.required = yes;
                    });
                });

                form.addEventListener('submit', (e) => {
                    if (!startInput.value || !endInput.value) {
                        e.preventDefault();
                        summaryEl.innerHTML = '<span class="slot-error-text">Silakan pilih minimal satu slot jam yang tersedia terlebih dahulu.</span>';
                        slotsGrid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });

                renderSlots();
            });
        </script>
    @endif
@endsection
