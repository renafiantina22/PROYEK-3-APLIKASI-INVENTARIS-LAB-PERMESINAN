@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
  @php
    $roleLabel = $user->peran?->nama ?? match ($user->tipe_akun) {
        'admin' => 'Admin',
        'plp_teknisi' => 'PLP / Teknisi',
        'kalab' => 'Kalab',
        'peminjam' => 'Peminjam',
        default => 'Staf Lab',
    };
  @endphp

  <div class="stack-16">
    <div class="mumtaz-greeting-row">
      <div>
        <h2 class="mumtaz-greeting-title">Halo, {{ explode(',', $user->name)[0] }}!</h2>
        <p class="mumtaz-greeting-sub">Selamat datang di sistem Inventaris Lab Permesinan sebagai {{ $roleLabel }}.</p>
      </div>
      <span class="mumtaz-lab-pill">
        <span>Lab Permesinan</span>
      </span>
    </div>

    <section class="card">
      <h2 class="card-title">Status Autentikasi &amp; Peran</h2>
      <div class="approval-meta-grid">
        <div><span>Nama Akun</span><strong>{{ $user->name }}</strong></div>
        <div><span>Username</span><strong>{{ $user->username }}</strong></div>
        <div><span>Peran Aktif</span><strong>{{ $roleLabel }}</strong></div>
        <div><span>Status Akun</span><strong>{{ $user->status }}</strong></div>
        @if ($user->peminjam)
          <div><span>Identitas Terminal</span><strong>{{ $user->peminjam->identitas_terminal }}</strong></div>
          <div><span>Keterangan Terminal</span><strong>{{ $user->peminjam->keterangan_terminal ?? '-' }}</strong></div>
        @endif
      </div>
    </section>
  </div>
@endsection
