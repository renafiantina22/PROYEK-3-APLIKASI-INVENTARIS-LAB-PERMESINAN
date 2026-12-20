@extends('layouts.guest')

@section('content')
  <div class="spotlight-card auth-card" style="text-align:center;">
    <p style="margin:0 0 0.5rem; font-size:0.8125rem; font-weight:700; letter-spacing:0.06em; color:var(--color-primary);">
      KODE @yield('code')
    </p>
    <h1 class="auth-title" style="margin-bottom:0.5rem;">@yield('heading')</h1>
    <p class="auth-desc" style="margin-bottom:1.25rem;">@yield('message')</p>

    <div class="auth-card-body" style="display:flex; flex-wrap:wrap; gap:0.625rem; justify-content:center;">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Kembali ke Dashboard</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-primary">Ke Halaman Masuk</a>
      @endauth
      <a href="{{ url()->current() }}" class="btn btn-secondary">Muat Ulang Halaman</a>
    </div>
  </div>
@endsection
