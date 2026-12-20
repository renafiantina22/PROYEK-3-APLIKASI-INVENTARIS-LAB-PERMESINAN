@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
  <div id="login-spotlight-card" class="spotlight-card auth-card">
    <div class="help-heading-row">
      <h1 class="auth-title">Masuk Staf / Terminal Lab</h1>
      @include('partials.help-tip', [
        'label' => 'Bantuan cara masuk',
        'title' => 'Panduan Masuk Aplikasi',
        'text' => 'Masuk memakai akun staf atau akun terminal lab bersama. Setelah 5 kali gagal login, tunggu 60 detik.',
        'steps' => [
          'Staf (Admin, PLP/Teknisi, Kalab, Kajur) masuk ke dashboard operasional sesuai peran masing-masing.',
          'Mahasiswa peminjam menggunakan akun terminal lab (mis. komputer1) untuk membuka Portal Peminjaman.',
          'Jika muncul keterangan akun Nonaktif atau lupa password, hubungi Admin laboratorium.',
        ],
      ])
    </div>
    <p class="auth-desc">Gunakan username dan password akun Anda.</p>

    <div class="auth-card-body">
      <form method="POST" action="{{ route('login.submit') }}" class="auth-form" novalidate>
        @csrf

        @if ($errors->any())
          <div class="inline-alert inline-alert-danger" role="alert">
            <strong>Gagal masuk:</strong> <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <div class="field-group">
          <label for="staff-username">Username <span class="req-star" aria-hidden="true">*</span></label>
          <input
            type="text"
            id="staff-username"
            name="username"
            value="{{ old('username') }}"
            class="input"
            autocomplete="username"
            autocapitalize="none"
            spellcheck="false"
            placeholder="admin, plp, kalab, kajur, komputer1"
            aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
            required
          />
          @error('username')
            <span class="field-error">{{ $message }}</span>
          @enderror
        </div>

        <div class="field-group">
          <label for="staff-password">Password <span class="req-star" aria-hidden="true">*</span></label>
          <div class="pw-field-wrap">
            <input
              type="password"
              id="staff-password"
              name="password"
              class="input pw-input"
              autocomplete="current-password"
              aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
              required
            />
            <button type="button" id="toggle-pw-btn" class="pw-toggle-btn" aria-label="Tampilkan password" aria-pressed="false">
              <svg class="pw-eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="pw-eye-closed hidden" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
            </button>
          </div>
          @error('password')
            <span class="field-error">{{ $message }}</span>
          @enderror
        </div>

        <button type="submit" class="btn btn-primary auth-submit-btn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
          <span>Masuk</span>
        </button>
      </form>
    </div>
  </div>
@endsection
