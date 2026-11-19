@extends('layouts.guest')
@section('title','Menunggu persetujuan')
@section('content')
<x-feedback/>
<span class="badge">Menunggu persetujuan</span><h1 class="mt-5">Pendaftaran diterima</h1><p class="hint my-5">Halo {{ auth()->user()->name }}, hubungi Owner untuk mengaktifkan akun Operator Anda.</p><a class="btn" href="{{ route('dashboard') }}">Periksa status akun</a><form class="mt-4" action="{{ route('logout') }}" method="POST">@csrf<button class="btn-light">Keluar</button></form>
@endsection
