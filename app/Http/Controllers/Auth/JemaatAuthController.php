<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationCodeMail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JemaatAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normalizePhone($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', 'unique:users,email'],
            'phone' => [
                'required',
                'regex:/^628[0-9]{8,11}$/',
                'unique:users,phone',
            ],
            'password' => [
                'required',
                'string',
                'min:6',
                'max:72',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'confirmed',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid (contoh: nama@gmail.com atau @yahoo.com).',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'phone.regex' => 'Masukkan nomor Indonesia yang valid, misalnya 081234567890.',
            'phone.unique' => 'Nomor ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.max' => 'Password terlalu panjang.',
            'password.regex' => 'Password harus mengandung minimal 1 huruf besar dan 1 angka',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Bcrypt memiliki batas input 72 byte.
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages([
                'password' => 'Password terlalu panjang. Gunakan maksimal 72 byte.',
            ]);
        }

        try {
            $user = new User();

            $user->name = trim($data['name']);
            $user->email = strtolower(trim($data['email']));
            $user->phone = $data['phone'];
            $user->password = $data['password'];

            // Ditetapkan server, bukan dari pilihan pengguna.
            $user->role = 'jemaat';
            $user->email_verified_at = null;
            $user->phone_verified_at = null;

            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'email' => 'Email atau nomor WhatsApp ini sudah terdaftar. Silakan masuk.',
            ]);
        }

        $mailSent = $this->sendVerificationCode($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with(
                'status',
                $mailSent
                    ? "Kode verifikasi 6 digit telah dikirim ke {$user->email}."
                    : 'Akun dibuat, namun email verifikasi gagal dikirim. Pastikan konfigurasi SMTP sudah aktif lalu klik Kirim Ulang.'
            );
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('jemaat.account');
        }

        return view('auth.verify-email', [
            'user' => $user,
        ]);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('bookings.index');
        }

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 digit kode verifikasi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
        ]);

        if (
            ! $user->email_verification_code
            || ! $user->email_verification_expires_at
            || $user->email_verification_expires_at->isPast()
        ) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi sudah kedaluwarsa. Silakan klik Kirim Ulang Kode.',
            ]);
        }

        if (! Hash::check($data['code'], $user->email_verification_code)) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi tidak cocok. Periksa kembali email Anda.',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_code' => null,
            'email_verification_expires_at' => null,
        ])->save();

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Email berhasil diverifikasi! Sekarang Anda dapat mengajukan peminjaman ruangan.');
    }

    public function resendVerificationCode(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('jemaat.account');
        }

        if (! $user->email) {
            return back()->withErrors([
                'code' => 'Akun ini belum memiliki alamat email.',
            ]);
        }

        $mailSent = $this->sendVerificationCode($user);

        return back()->with(
            'status',
            $mailSent
                ? "Kode verifikasi baru telah dikirim ke {$user->email}."
                : 'Gagal mengirim email verifikasi. Periksa pengaturan SMTP di server.'
        );
    }

    public function login(Request $request): RedirectResponse
    {
        $rawLogin = trim((string) ($request->input('login') ?? $request->input('phone') ?? ''));

        $request->validate([
            'password' => ['required', 'string', 'max:72'],
        ], [
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($rawLogin === '') {
            throw ValidationException::withMessages([
                'login' => 'Email atau nomor WhatsApp wajib diisi.',
            ]);
        }

        $isEmail = str_contains($rawLogin, '@');
        $identifier = $isEmail
            ? strtolower($rawLogin)
            : $this->formatIndonesianPhone($rawLogin);

        if (! $isEmail && ! preg_match('/^628[0-9]{8,11}$/', $identifier)) {
            throw ValidationException::withMessages([
                'login' => 'Masukkan email atau nomor WhatsApp yang valid.',
            ]);
        }

        // Membatasi percobaan gagal untuk akun yang sama.
        $key = 'jemaat-login:' . hash('sha256', $identifier);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $field = $isEmail ? 'email' : 'phone';

        $success = Auth::attempt([
            $field => $identifier,
            'password' => $request->input('password'),
        ]);

        if (! $success) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'login' => 'Email/nomor WhatsApp atau password tidak cocok.',
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        $user = $request->user();

        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        if (! $user->email_verified_at && $user->email) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('home'));
    }

    public function account(Request $request): View
    {
        abort_unless($request->user()->role === 'jemaat', 403);

        return view('jemaat.account', [
            'user' => $request->user(),
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Kamu berhasil keluar.');
    }

    private function sendVerificationCode(User $user): bool
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'email_verification_code' => Hash::make($code),
            'email_verification_expires_at' => now()->addMinutes(15),
        ])->save();

        try {
            Mail::to($user->email)->send(
                new EmailVerificationCodeMail($user->name, $code)
            );

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function normalizePhone(Request $request): void
    {
        $request->validate([
            'phone' => ['required', 'string', 'max:40'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.max' => 'Nomor WhatsApp terlalu panjang.',
        ]);

        $request->merge([
            'phone' => $this->formatIndonesianPhone((string) $request->input('phone')),
        ]);
    }

    private function formatIndonesianPhone(string $raw): string
    {
        $phone = trim($raw);
        $phone = preg_replace('/[\s()\-]+/', '', $phone) ?? '';

        if (str_starts_with($phone, '+')) {
            $phone = substr($phone, 1);
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }
}
