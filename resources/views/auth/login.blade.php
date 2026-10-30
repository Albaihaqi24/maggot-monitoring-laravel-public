@extends('layouts.guest')
@section('title','Masuk')
@section('content')
<p class="mb-2 text-sm font-semibold text-brand-600">Selamat datang kembali</p><h1>Masuk ke ruang kerja</h1><p class="hint mt-3 mb-6">Gunakan akun yang sudah disetujui Owner.</p>
<x-feedback/>
<form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">@csrf
<label class="block">Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" maxlength="255"></label>
<label class="block">Kata sandi<input class="field" type="password" name="password" required autocomplete="current-password"></label>
<div class="text-right"><a class="text-sm text-brand-800 underline" href="{{ route('password.request') }}">Lupa kata sandi?</a></div><button class="btn w-full">Masuk</button></form>
<p class="hint mt-6 text-center">Belum memiliki akun? <a class="font-semibold text-brand-800 underline" href="{{ route('register') }}">Daftar sebagai Operator</a></p>
@endsection
