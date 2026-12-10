@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('content')
    <p class="auth-eyebrow">Verifikasi Akun</p>

    <h1 id="page-title">Masukkan Kode Verifikasi</h1>

    <p class="auth-description">
        Kami telah mengirimkan kode verifikasi 6 digit ke
        <strong>{{ $user->email }}</strong>. Periksa kotak masuk atau folder Spam/Promosi.
    </p>

    <form method="POST" action="{{ route('verification.verify') }}">
        @csrf

        <div class="auth-field">
            <label for="code">Kode Verifikasi (6 angka)</label>

            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                placeholder="123456"
                autocomplete="one-time-code"
                aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                required
            >
        </div>

        <button type="submit" class="auth-submit">
            Verifikasi Email
        </button>
    </form>

    <form method="POST" action="{{ route('verification.resend') }}" style="margin-top: 12px;">
        @csrf

        <button
            type="submit"
            class="auth-submit"
            style="background: transparent; color: #2D2D2D; border: 1px solid #D6D0C6;"
        >
            Kirim Ulang Kode Verifikasi
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" style="margin-top: 12px;">
        @csrf

        <button
            type="submit"
            style="background: none; border: none; color: #68645E; text-decoration: underline; cursor: pointer; font: inherit; font-size: 0.9rem;"
        >
            Keluar / Ganti Akun
        </button>
    </form>
@endsection
