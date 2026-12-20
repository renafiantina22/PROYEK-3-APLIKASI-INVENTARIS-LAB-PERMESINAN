@extends('layouts.app')

@section('title', 'Ubah Pengguna: ' . $pengguna->name)
@section('page_title', 'Ubah Pengguna: ' . $pengguna->name)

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

    @if ($isSelf)
      <p class="meta-note" style="margin-bottom:16px;">Ini adalah akun yang sedang kamu gunakan saat ini. Peran dan status aktif tidak dapat dinonaktifkan sendiri.</p>
    @endif

    <form method="POST" action="{{ route('pengguna.update', $pengguna) }}" class="stack-16">
      @csrf
      @method('PUT')

      <div class="grid-3">
        <div class="field-group">
          <label for="pg-name">Nama Lengkap <span class="req-star">*</span></label>
          <input id="pg-name" name="name" class="input" value="{{ old('name', $pengguna->name) }}" required />
        </div>
        <div class="field-group">
          <label for="pg-username">Username <span class="req-star">*</span></label>
          <input id="pg-username" name="username" class="input" value="{{ old('username', $pengguna->username) }}" required />
        </div>
        <div class="field-group">
          <label for="pg-email">Email</label>
          <input id="pg-email" type="email" name="email" class="input" value="{{ old('email', $pengguna->email) }}" placeholder="Opsional" />
        </div>
      </div>

      <div class="grid-3">
        <div class="field-group">
          <label for="pg-role">Peran / Tipe Akun <span class="req-star">*</span></label>
          <select id="pg-role" name="tipe_akun" class="select" required>
            @foreach ($roleOptions as $kode => $label)
              <option value="{{ $kode }}" {{ old('tipe_akun', $pengguna->tipe_akun) === $kode ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="pg-status">Status <span class="req-star">*</span></label>
          <select id="pg-status" name="status" class="select" required>
            <option value="Aktif" {{ old('status', $pengguna->status) === 'Aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="Nonaktif" {{ old('status', $pengguna->status) === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
          </select>
        </div>
        <div class="field-group">
          <label>Laboratorium</label>
          <input class="input input-readonly" value="Lab Permesinan" readonly />
        </div>
      </div>

      <div id="pg-terminal-fields" class="grid-2 {{ old('tipe_akun', $pengguna->tipe_akun) === 'peminjam' ? '' : 'hidden' }}">
        <div class="field-group">
          <label for="pg-terminal-id">Identitas Terminal <span class="req-star">*</span></label>
          <input id="pg-terminal-id" name="identitas_terminal" class="input" value="{{ old('identitas_terminal', $pengguna->peminjam?->identitas_terminal) }}" placeholder="Contoh: komputer5" />
        </div>
        <div class="field-group">
          <label for="pg-terminal-ket">Keterangan Terminal</label>
          <input id="pg-terminal-ket" name="keterangan_terminal" class="input" value="{{ old('keterangan_terminal', $pengguna->peminjam?->keterangan_terminal) }}" placeholder="Contoh: Terminal Peminjaman 5" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label for="pg-password">Password Baru</label>
          <input id="pg-password" type="password" name="password" class="input" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti password" />
        </div>
        <div class="field-group">
          <label for="pg-password-conf">Konfirmasi Password Baru</label>
          <input id="pg-password-conf" type="password" name="password_confirmation" class="input" minlength="6" placeholder="Ulangi password baru" />
        </div>
      </div>

      <div style="display:flex; gap:8px; justify-content:space-between; flex-wrap:wrap;">
        <div style="display:flex; gap:8px;">
          <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
          <a href="{{ route('pengguna.index') }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        @if (! $isSelf)
          <button type="submit" form="delete-pengguna-form" class="btn btn-danger-outline btn-sm">Hapus Akun</button>
        @endif
      </div>
    </form>
    @if (! $isSelf)
      <form id="delete-pengguna-form" method="POST" action="{{ route('pengguna.destroy', $pengguna) }}" onsubmit="return confirm('Hapus akun pengguna ini?');">
        @csrf
        @method('DELETE')
      </form>
    @endif
  </section>
@endsection

@push('scripts')
  @include('partials.pengguna-role-script')
@endpush
