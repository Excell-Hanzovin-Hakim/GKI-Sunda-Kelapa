<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_jemaat_can_register_and_login_with_indonesian_phone(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $registerResponse->assertRedirect(route('jemaat.account'));
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'phone' => '081234567890',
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
            'phone' => '081299998888',
            'password' => 'Admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }
}
