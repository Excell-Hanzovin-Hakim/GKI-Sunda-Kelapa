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
                'name' => 'Ruang DP',
                'capacity' => 6,
                'location' => 'Lantai 1',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Konsistori',
                'capacity' => 8,
                'location' => 'Lantai 1',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Kebaktian',
                'capacity' => 120,
                'location' => 'Lantai 1',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Ruang 1',
                'capacity' => 6,
                'location' => 'Lantai 2',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Ruang 2',
                'capacity' => 6,
                'location' => 'Lantai 2',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Ruang 3',
                'capacity' => 6,
                'location' => 'Lantai 2',
                'description' => null,
                'is_active' => true,
            ],
            [
                'name' => 'R. Serbaguna',
                'capacity' => 80,
                'location' => 'Lantai 2',
                'description' => null,
                'is_active' => true,
            ],
        ];

        $officialNames = array_column($officialRooms, 'name');

        // Hapus ruangan lama yang belum memiliki peminjaman; nonaktifkan jika sudah pernah dipakai.
        Room::query()
            ->whereNotIn('name', $officialNames)
            ->doesntHave('bookings')
            ->delete();

        Room::query()
            ->whereNotIn('name', $officialNames)
            ->update(['is_active' => false]);

        foreach ($officialRooms as $room) {
            Room::updateOrCreate(
                ['name' => $room['name']],
                $room
            );
        }
    }
}
