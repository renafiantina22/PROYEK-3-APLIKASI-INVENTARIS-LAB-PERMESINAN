@extends('errors.layout')

@section('title', 'Akses Ditolak')
@section('code', '403')
@section('heading', 'Akses Tidak Diizinkan')
@section('message', ($exception ?? null)?->getMessage() ?: 'Peran akun Anda tidak memiliki hak akses ke halaman atau tindakan ini.')
