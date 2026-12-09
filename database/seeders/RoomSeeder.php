<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $officialRooms = [
            [
                'name' => 'Ruang Kebaktian Lt. 1',
                'capacity' => 250,
                'location' => 'Lantai 1',
                'description' => 'Ruang kebaktian utama di Lantai 1 untuk ibadah, persekutuan besar, atau latihan pelayanan.',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Serbaguna Lt. 2',
                'capacity' => 100,
                'location' => 'Lantai 2',
                'description' => 'Ruang serbaguna di Lantai 2 untuk kegiatan komisi, pembinaan, seminar, dan rapat besar.',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Konsistori',
                'capacity' => 25,
                'location' => 'Lantai 1',
                'description' => 'Ruang konsistori untuk rapat majelis, koordinasi pelayan ibadah, dan pertemuan kelompok kecil.',
                'is_active' => true,
            ],
        ];

        $officialNames = array_column($officialRooms, 'name');

        // Nonaktifkan ruangan placeholder lama jika belum ada peminjaman aktif.
        Room::query()
            ->whereNotIn('name', $officialNames)
            ->doesntHave('bookings')
            ->delete();

        foreach ($officialRooms as $room) {
            Room::updateOrCreate(
                ['name' => $room['name']],
                $room
            );
        }
    }
}
