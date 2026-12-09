<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RoomBooking extends Model
{
    use HasFactory;

    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Daftar slot jam operasional gereja (masing-masing 1 jam).
     *
     * @return list<array{start: string, end: string, label: string}>
     */
    public static function timeSlots(): array
    {
        $slots = [];

        for ($hour = 7; $hour < 21; $hour++) {
            $start = sprintf('%02d:00', $hour);
            $end = sprintf('%02d:00', $hour + 1);

            $slots[] = [
                'start' => $start,
                'end' => $end,
                'label' => "{$start} - {$end}",
            ];
        }

        return $slots;
    }

    /**
     * Daftar Badan Pelayanan GKI Sunda Kelapa.
     *
     * @return list<string>
     */
    public static function serviceUnits(): array
    {
        return [
            'Majelis Jemaat',
            'Kebaktian dan Koinonia',
            'Media Kreatif',
            'Perlawatan dan Kedukaan',
            'Pengajaran, Pemuridan, dan Pengembangan (P3)',
            'Anak',
            'Remaja & Pemuda',
            'Dewasa',
            'Pendidikan',
            'Diakonia dan Pelayanan Masyarakat',
            'Bidang Sarana Penunjang',
        ];
    }

    protected $fillable = [
        'room_id',
        'user_id',
        'borrower_name',
        'borrower_phone',
        'purpose',
        'service_unit',
        'needs_music',
        'music_equipment',
        'needs_multimedia',
        'multimedia_equipment',
        'booking_date',
        'start_time',
        'end_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'needs_music' => 'boolean',
            'needs_multimedia' => 'boolean',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cek apakah ada peminjaman aktif yang bentrok pada ruangan, tanggal, dan jam tertentu.
     */
    public static function hasOverlap(
        int $roomId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null
    ): bool {
        return static::query()
            ->where('room_id', $roomId)
            ->whereDate('booking_date', $date)
            ->where('status', self::STATUS_CONFIRMED)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }

    public function getIndonesianDayAttribute(): string
    {
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $date = $this->booking_date instanceof Carbon
            ? $this->booking_date
            : Carbon::parse($this->booking_date);

        return $days[$date->dayOfWeek] ?? '';
    }

    public function getFormattedDateAttribute(): string
    {
        $date = $this->booking_date instanceof Carbon
            ? $this->booking_date
            : Carbon::parse($this->booking_date);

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

        $dayName = $this->indonesian_day;
        $monthName = $months[$date->month] ?? '';

        return "{$dayName}, {$date->day} {$monthName} {$date->year}";
    }
}
