<?php

namespace App\Http\Controllers;

use App\Mail\NewRoomBookingAdminMail;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomBookingController extends Controller
{
    public function index(Request $request): View
    {
        $rooms = Room::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $selectedRoomId = (int) $request->query(
            'room_id',
            $rooms->first()?->id ?? 0
        );

        if ($rooms->isNotEmpty() && ! $rooms->contains('id', $selectedRoomId)) {
            $selectedRoomId = $rooms->first()->id;
        }

        $selectedDate = (string) $request->query('date', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $selectedDate = now()->toDateString();
        }

        $slots = $selectedRoomId > 0
            ? $this->buildSlots($selectedRoomId, $selectedDate)
            : [];

        $upcomingBookings = RoomBooking::query()
            ->with('room')
            ->where('status', RoomBooking::STATUS_CONFIRMED)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(20)
            ->get();

        return view('bookings.index', [
            'rooms' => $rooms,
            'serviceUnits' => RoomBooking::serviceUnits(),
            'selectedRoomId' => $selectedRoomId,
            'selectedDate' => $selectedDate,
            'formattedDate' => $this->formatIndonesianDate($selectedDate),
            'slots' => $slots,
            'upcomingBookings' => $upcomingBookings,
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id')->where('is_active', true),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $roomId = (int) $data['room_id'];
        $date = $data['date'];

        return response()->json([
            'room_id' => $roomId,
            'date' => $date,
            'formatted_date' => $this->formatIndonesianDate($date),
            'slots' => $this->buildSlots($roomId, $date),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin' && ! $user->email_verified_at) {
            return redirect()
                ->route('verification.notice')
                ->withErrors([
                    'code' => 'Silakan verifikasi email Anda terlebih dahulu sebelum meminjam ruangan.',
                ]);
        }

        $validStarts = array_column(RoomBooking::timeSlots(), 'start');
        $validEnds = array_column(RoomBooking::timeSlots(), 'end');

        $validUnits = array_merge(RoomBooking::serviceUnits(), ['Lainnya']);

        $data = $request->validate([
            'room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id')->where('is_active', true),
            ],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i', Rule::in($validStarts)],
            'end_time' => ['required', 'date_format:H:i', Rule::in($validEnds), 'after:start_time'],
            'borrower_name' => ['required', 'string', 'max:120'],
            'borrower_phone' => ['required', 'string', 'min:8', 'max:30'],
            'service_unit' => ['required', 'string', Rule::in($validUnits)],
            'service_unit_other' => ['required_if:service_unit,Lainnya', 'nullable', 'string', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
            'needs_music' => ['required', 'boolean'],
            'music_equipment' => ['required_if:needs_music,1', 'nullable', 'string', 'max:500'],
            'needs_multimedia' => ['required', 'boolean'],
            'multimedia_equipment' => ['required_if:needs_multimedia,1', 'nullable', 'string', 'max:500'],
        ], [
            'room_id.required' => 'Pilih ruangan yang ingin dipinjam.',
            'room_id.exists' => 'Ruangan tidak tersedia atau tidak aktif.',
            'booking_date.required' => 'Tanggal peminjaman wajib diisi.',
            'booking_date.date_format' => 'Format tanggal tidak valid.',
            'booking_date.after_or_equal' => 'Tanggal peminjaman tidak boleh di masa lalu.',
            'start_time.required' => 'Pilih jam mulai peminjaman.',
            'start_time.in' => 'Jam mulai harus sesuai slot operasional gereja.',
            'end_time.required' => 'Pilih jam selesai peminjaman.',
            'end_time.in' => 'Jam selesai harus sesuai slot operasional gereja.',
            'end_time.after' => 'Jam selesai harus lebih lambat dari jam mulai.',
            'borrower_name.required' => 'Nama lengkap peminjam wajib diisi.',
            'borrower_phone.required' => 'Nomor WhatsApp peminjam wajib diisi.',
            'borrower_phone.min' => 'Nomor WhatsApp minimal 8 karakter.',
            'service_unit.required' => 'Pilih Badan Pelayanan.',
            'service_unit_other.required_if' => 'Sebutkan nama Badan Pelayanan / pihak lainnya.',
            'purpose.required' => 'Kebutuhan peminjaman ruangan wajib diisi.',
            'music_equipment.required_if' => 'Isi alat musik apa saja yang akan digunakan.',
            'multimedia_equipment.required_if' => 'Isi perlengkapan multimedia/studio yang akan digunakan.',
        ]);

        $roomId = (int) $data['room_id'];
        $serviceUnit = $data['service_unit'] === 'Lainnya'
            ? trim((string) ($data['service_unit_other'] ?? 'Lainnya'))
            : $data['service_unit'];
        $needsMusic = (bool) $data['needs_music'];
        $needsMultimedia = (bool) $data['needs_multimedia'];

        $booking = DB::transaction(function () use ($data, $roomId, $serviceUnit, $needsMusic, $needsMultimedia, $request) {
            // Kunci baris ruangan untuk mencegah race condition pemesanan bersamaan.
            Room::query()->whereKey($roomId)->lockForUpdate()->first();

            if (RoomBooking::hasOverlap(
                $roomId,
                $data['booking_date'],
                $data['start_time'],
                $data['end_time']
            )) {
                throw ValidationException::withMessages([
                    'start_time' => 'Maaf, ruangan sudah dipinjam pada tanggal dan jam tersebut. Silakan pilih jam atau ruangan lain.',
                ]);
            }

            return RoomBooking::create([
                'room_id' => $roomId,
                'user_id' => $request->user()->id,
                'borrower_name' => trim($data['borrower_name']),
                'borrower_phone' => trim($data['borrower_phone']),
                'service_unit' => $serviceUnit,
                'purpose' => trim($data['purpose']),
                'needs_music' => $needsMusic,
                'music_equipment' => $needsMusic ? trim((string) $data['music_equipment']) : null,
                'needs_multimedia' => $needsMultimedia,
                'multimedia_equipment' => $needsMultimedia ? trim((string) $data['multimedia_equipment']) : null,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => RoomBooking::STATUS_CONFIRMED,
            ]);
        });

        $booking->load('room');
        $this->notifyAdmins($booking);

        return redirect()
            ->route('bookings.index', [
                'room_id' => $booking->room_id,
                'date' => $booking->booking_date->toDateString(),
            ])
            ->with(
                'status',
                "Peminjaman {$booking->room->name} pada {$booking->formatted_date} pukul {$booking->start_time} - {$booking->end_time} berhasil dicatat."
            );
    }

    private function notifyAdmins(RoomBooking $booking): void
    {
        $recipients = User::query()
            ->where('role', 'admin')
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        $extraAdminEmail = trim((string) env('ADMIN_NOTIFICATION_EMAIL', ''));
        if ($extraAdminEmail !== '' && filter_var($extraAdminEmail, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $extraAdminEmail;
        }

        $recipients = array_values(array_unique(array_filter($recipients)));

        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send(new NewRoomBookingAdminMail($booking));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function cancel(Request $request, RoomBooking $booking): RedirectResponse
    {
        $user = $request->user();

        if (! $user || ($booking->user_id !== $user->id && $user->role !== 'admin')) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan peminjaman ini.');
        }

        $booking->update([
            'status' => RoomBooking::STATUS_CANCELLED,
        ]);

        return back()->with('status', 'Peminjaman ruangan berhasil dibatalkan. Slot jam kini tersedia kembali.');
    }

    /**
     * @return list<array{start: string, end: string, label: string, is_booked: bool, borrower_name: ?string, purpose: ?string}>
     */
    private function buildSlots(int $roomId, string $date): array
    {
        $bookings = RoomBooking::query()
            ->where('room_id', $roomId)
            ->whereDate('booking_date', $date)
            ->where('status', RoomBooking::STATUS_CONFIRMED)
            ->orderBy('start_time')
            ->get();

        $slots = [];

        foreach (RoomBooking::timeSlots() as $slot) {
            $match = $bookings->first(function (RoomBooking $booking) use ($slot) {
                return $booking->start_time < $slot['end']
                    && $booking->end_time > $slot['start'];
            });

            $slots[] = [
                'start' => $slot['start'],
                'end' => $slot['end'],
                'label' => $slot['label'],
                'is_booked' => $match !== null,
                'borrower_name' => $match?->borrower_name,
                'purpose' => $match?->purpose,
            ];
        }

        return $slots;
    }

    private function formatIndonesianDate(string $dateString): string
    {
        $date = Carbon::parse($dateString);

        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return "{$days[$date->dayOfWeek]}, {$date->day} {$months[$date->month]} {$date->year}";
    }
}
