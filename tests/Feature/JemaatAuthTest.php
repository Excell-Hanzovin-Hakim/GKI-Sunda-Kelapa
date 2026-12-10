<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JemaatAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_over_vercel_proxy(): void
    {
        $response = $this->get('/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'gki-sunda-kelapa.vercel.app',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Masuk');
    }

    public function test_jemaat_can_register_verify_email_otp_and_login(): void
    {
        Mail::fake();

        $registerResponse = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@yahoo.com',
            'phone' => '081234567890',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $registerResponse->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();

        $sentCode = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->code;

            return $mail->hasTo('budi.santoso@yahoo.com');
        });

        $this->assertNotNull($sentCode);
        $this->assertSame(6, strlen($sentCode));

        // Kode salah ditolak
        $this->post(route('verification.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        // Kode benar memverifikasi email
        $this->post(route('verification.verify'), ['code' => $sentCode])
            ->assertRedirect(route('bookings.index'));

        $this->assertNotNull(User::first()->email_verified_at);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Login menggunakan email
        $loginResponse = $this->post('/login', [
            'login' => 'budi.santoso@yahoo.com',
            'password' => 'Password123',
        ]);

        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_admin_is_redirected_to_admin_dashboard_on_login(): void
    {
        $admin = User::factory()->create([
            'phone' => '6281299998888',
            'password' => 'Admin123',
        ]);
        $admin->role = 'admin';
        $admin->save();

        $response = $this->post('/login', [
            'login' => '081299998888',
            'password' => 'Admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }
}
