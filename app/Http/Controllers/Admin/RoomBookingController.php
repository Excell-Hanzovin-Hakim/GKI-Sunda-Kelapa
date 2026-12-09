<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomBookingController extends Controller
{
    public function index(Request $request): View
    {
        $roomId = $request->query('room_id');
        $date = $request->query('date');
        $status = $request->query('status');

        $bookings = RoomBooking::query()
            ->with('room')
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($date, fn ($q) => $q->whereDate('booking_date', $date))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('booking_date')
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        $rooms = Room::query()->orderBy('id')->get();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'rooms' => $rooms,
            'filters' => [
                'room_id' => $roomId,
                'date' => $date,
                'status' => $status,
            ],
        ]);
    }

    public function cancel(RoomBooking $booking): RedirectResponse
    {
        $booking->update([
            'status' => RoomBooking::STATUS_CANCELLED,
        ]);

        return back()->with('status', 'Peminjaman dibatalkan. Slot jam kini tersedia kembali.');
    }

    public function destroy(RoomBooking $booking): RedirectResponse
    {
        $booking->delete();

        return back()->with('status', 'Data peminjaman berhasil dihapus.');
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama ruangan wajib diisi.',
            'capacity.required' => 'Kapasitas ruangan wajib diisi.',
        ]);

        Room::create([
            'name' => trim($data['name']),
            'capacity' => (int) $data['capacity'],
            'location' => $data['location'] ? trim($data['location']) : null,
            'description' => $data['description'] ? trim($data['description']) : null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Ruangan baru berhasil ditambahkan.');
    }

    public function toggleRoom(Room $room): RedirectResponse
    {
        $room->update([
            'is_active' => ! $room->is_active,
        ]);

        return back()->with('status', 'Status ruangan berhasil diperbarui.');
    }
}
