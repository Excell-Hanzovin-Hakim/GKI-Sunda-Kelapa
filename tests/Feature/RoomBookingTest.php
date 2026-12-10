<?php

namespace Tests\Feature;

use App\Mail\NewRoomBookingAdminMail;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoomBookingTest extends TestCase
{
    use RefreshDatabase;

    private function createRoom(string $name = 'Ruang Kebaktian Lt. 1'): Room
    {
        return Room::create([
            'name' => $name,
            'capacity' => 250,
            'location' => 'Lantai 1',
            'description' => 'Ruang kebaktian utama.',
            'is_active' => true,
        ]);
    }

    private function createJemaat(string $phone = '6281234567890'): User
    {
        return User::factory()->create([
            'phone' => $phone,
            'role' => 'jemaat',
        ]);
    }

    public function test_booking_page_is_publicly_visible_and_prompts_login_for_guests(): void
    {
        $room = $this->createRoom();

        $response = $this->get(route('bookings.index'));

        $response->assertStatus(200);
        $response->assertSee($room->name);
        $response->assertSee('07:00 - 08:00');
        $response->assertSee('Login untuk Mengajukan Peminjaman');
    }

    public function test_guest_cannot_submit_room_booking_and_is_redirected_to_login(): void
    {
        $room = $this->createRoom();

        $response = $this->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'borrower_name' => 'Tamu',
            'borrower_phone' => '081234567890',
            'service_unit' => 'Remaja & Pemuda',
            'purpose' => 'Latihan',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertSame(0, RoomBooking::count());
    }

    public function test_unverified_jemaat_is_redirected_to_email_verification_when_booking(): void
    {
        $room = $this->createRoom();
        $unverifiedUser = User::factory()->unverified()->create([
            'phone' => '6281333333333',
            'role' => 'jemaat',
        ]);

        $response = $this->actingAs($unverifiedUser)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'borrower_name' => 'Belum Verif',
            'borrower_phone' => '081333333333',
            'service_unit' => 'Remaja & Pemuda',
            'purpose' => 'Latihan',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertSame(0, RoomBooking::count());
    }

    public function test_authenticated_user_can_book_room_and_slot_becomes_locked_for_others(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'email' => 'admin.gereja@gmail.com',
            'phone' => '6281999999999',
        ]);
        $admin->role = 'admin';
        $admin->save();

        $room = $this->createRoom();
        $userA = $this->createJemaat('6281111111111');
        $userB = $this->createJemaat('6282222222222');
        $targetDate = Carbon::tomorrow()->toDateString();

        // Peminjaman pertama oleh userA berhasil
        $firstResponse = $this->actingAs($userA)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => $targetDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'borrower_name' => 'Bpk. Andreas',
            'borrower_phone' => '081234567890',
            'service_unit' => 'Kebaktian dan Koinonia',
            'purpose' => 'Latihan Paduan Suara',
            'needs_music' => '1',
            'music_equipment' => 'Piano & Keyboard',
            'needs_multimedia' => '0',
        ]);

        $firstResponse->assertRedirect();
        $firstResponse->assertSessionHas('status');

        Mail::assertSent(NewRoomBookingAdminMail::class, function (NewRoomBookingAdminMail $mail) {
            return $mail->hasTo('admin.gereja@gmail.com');
        });

        $this->assertDatabaseHas('room_bookings', [
            'room_id' => $room->id,
            'user_id' => $userA->id,
            'booking_date' => $targetDate . ' 00:00:00',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'service_unit' => 'Kebaktian dan Koinonia',
            'needs_music' => true,
            'music_equipment' => 'Piano & Keyboard',
            'status' => 'confirmed',
        ]);

        // Endpoint ketersediaan menandai 09:00-10:00 dan 10:00-11:00 sebagai is_booked = true
        $availability = $this->getJson(route('bookings.availability', [
            'room_id' => $room->id,
            'date' => $targetDate,
        ]));

        $availability->assertOk();
        $slots = collect($availability->json('slots'));

        $this->assertTrue($slots->firstWhere('start', '09:00')['is_booked']);
        $this->assertTrue($slots->firstWhere('start', '10:00')['is_booked']);
        $this->assertFalse($slots->firstWhere('start', '11:00')['is_booked']);

        // userB mencoba memilih jam yang sama/bertabrakan (10:00 - 12:00) -> DITOLAK
        $conflictResponse = $this->actingAs($userB)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => $targetDate,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'borrower_name' => 'Ibu Maria',
            'borrower_phone' => '081298765432',
            'service_unit' => 'Anak',
            'purpose' => 'Rapat Komisi Anak',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ]);

        $conflictResponse->assertSessionHasErrors('start_time');
        $this->assertSame(1, RoomBooking::count());

        // userB memilih jam berbeda yang masih tersedia (11:00 - 13:00) -> BERHASIL
        $validResponse = $this->actingAs($userB)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => $targetDate,
            'start_time' => '11:00',
            'end_time' => '13:00',
            'borrower_name' => 'Ibu Maria',
            'borrower_phone' => '081298765432',
            'service_unit' => 'Anak',
            'purpose' => 'Rapat Komisi Anak',
            'needs_music' => '0',
            'needs_multimedia' => '1',
            'multimedia_equipment' => 'Proyektor & Mic',
        ]);

        $validResponse->assertRedirect();
        $this->assertSame(2, RoomBooking::count());
    }

    public function test_same_time_on_different_room_is_allowed(): void
    {
        $roomA = $this->createRoom('Ruang Kebaktian Lt. 1');
        $roomB = $this->createRoom('Ruang Serbaguna Lt. 2');
        $user = $this->createJemaat();
        $targetDate = Carbon::tomorrow()->toDateString();

        $this->actingAs($user)->post(route('bookings.store'), [
            'room_id' => $roomA->id,
            'booking_date' => $targetDate,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'borrower_name' => 'Komisi Pemuda',
            'borrower_phone' => '081234567890',
            'service_unit' => 'Remaja & Pemuda',
            'purpose' => 'Persekutuan',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('bookings.store'), [
            'room_id' => $roomB->id,
            'booking_date' => $targetDate,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'borrower_name' => 'Komisi Dewasa',
            'borrower_phone' => '081234567891',
            'service_unit' => 'Dewasa',
            'purpose' => 'Pendalaman Alkitab',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ])->assertRedirect();

        $this->assertSame(2, RoomBooking::count());
    }

    public function test_cancelled_booking_frees_slot_for_others(): void
    {
        $room = $this->createRoom();
        $userA = $this->createJemaat('6281111111111');
        $userB = $this->createJemaat('6282222222222');
        $targetDate = Carbon::tomorrow()->toDateString();

        $this->actingAs($userA)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => $targetDate,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'borrower_name' => $userA->name,
            'borrower_phone' => $userA->phone,
            'service_unit' => 'Majelis Jemaat',
            'purpose' => 'Doa Pagi',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ])->assertRedirect();

        $booking = RoomBooking::firstOrFail();

        $this->actingAs($userA)
            ->patch(route('bookings.cancel', $booking))
            ->assertRedirect();

        $this->assertDatabaseHas('room_bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);

        // Slot 08:00 - 09:00 kini bisa dipesan kembali oleh userB
        $this->actingAs($userB)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'booking_date' => $targetDate,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'borrower_name' => 'Orang Lain',
            'borrower_phone' => '081200001111',
            'service_unit' => 'Perlawatan dan Kedukaan',
            'purpose' => 'Konseling',
            'needs_music' => '0',
            'needs_multimedia' => '0',
        ])->assertRedirect();

        $this->assertSame(
            1,
            RoomBooking::where('status', 'confirmed')->count()
        );
    }
}
