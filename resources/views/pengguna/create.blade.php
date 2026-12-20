@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('page_title', 'Tambah Pengguna')

@section('header_actions')
  <a href="{{ route('pengguna.index') }}" class="btn btn-back btn-sm">← Kembali ke Daftar</a>
@endsection

@section('content')
  <section class="card">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" style="margin-bottom:16px;" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <form method="POST" action="{{ route('pengguna.store') }}" class="stack-16">
      @csrf

      <div class="grid-3">
        <div class="field-group">
          <label for="pg-name">Nama Lengkap <span class="req-star">*</span></label>
          <input id="pg-name" name="name" class="input" value="{{ old('name') }}" placeholder="Contoh: Hendra Wijaya, S.T." required />
        </div>
        <div class="field-group">
          <label for="pg-username">Username <span class="req-star">*</span></label>
          <input id="pg-username" name="username" class="input" value="{{ old('username') }}" placeholder="Contoh: plp3" required />
        </div>
        <div class="field-group">
          <label for="pg-email">Email</label>
          <input id="pg-email" type="email" name="email" class="input" value="{{ old('email') }}" placeholder="Opsional" />
        </div>
      </div>

      <div class="grid-3">
        <div class="field-group">
          <label for="pg-role">Peran / Tipe Akun <span class="req-star">*</span></label>
          <select id="pg-role" name="tipe_akun" class="select" required>
            @foreach ($roleOptions as $kode => $label)
              <option value="{{ $kode }}" {{ old('tipe_akun', 'plp_teknisi') === $kode ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="pg-status">Status <span class="req-star">*</span></label>
          <select id="pg-status" name="status" class="select" required>
            <option value="Aktif" {{ old('status', 'Aktif') === 'Aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="Nonaktif" {{ old('status') === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
          </select>
        </div>
        <div class="field-group">
          <label>Laboratorium</label>
          <input class="input input-readonly" value="Lab Permesinan" readonly />
        </div>
      </div>

      <div id="pg-terminal-fields" class="grid-2 {{ old('tipe_akun') === 'peminjam' ? '' : 'hidden' }}">
        <div class="field-group">
          <label for="pg-terminal-id">Identitas Terminal <span class="req-star">*</span></label>
          <input id="pg-terminal-id" name="identitas_terminal" class="input" value="{{ old('identitas_terminal') }}" placeholder="Contoh: komputer5" />
        </div>
        <div class="field-group">
          <label for="pg-terminal-ket">Keterangan Terminal</label>
          <input id="pg-terminal-ket" name="keterangan_terminal" class="input" value="{{ old('keterangan_terminal') }}" placeholder="Contoh: Terminal Peminjaman 5" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label for="pg-password">Password <span class="req-star">*</span></label>
          <input id="pg-password" type="password" name="password" class="input" minlength="6" required />
        </div>
        <div class="field-group">
          <label for="pg-password-conf">Konfirmasi Password <span class="req-star">*</span></label>
          <input id="pg-password-conf" type="password" name="password_confirmation" class="input" minlength="6" required />
        </div>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm">Simpan Pengguna</button>
        <a href="{{ route('pengguna.index') }}" class="btn btn-back btn-sm">Batal</a>
      </div>
    </form>
  </section>
@endsection

@push('scripts')
  @include('partials.pengguna-role-script')
@endpush
