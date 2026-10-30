@extends('layouts.guest')
@section('title','Daftar Operator')
@section('content')
<h1>Daftar Operator</h1><p class="hint mt-3 mb-6">Akun baru menunggu persetujuan Owner sebelum dapat mengakses operasional.</p><x-feedback/>
<form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">@csrf
<label class="block">Nama lengkap<input class="field" name="name" value="{{ old('name') }}" maxlength="100" required autocomplete="name"></label>
<label class="block">Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
<label class="block">Kata sandi<input class="field" type="password" name="password" minlength="8" required autocomplete="new-password"></label>
<label class="block">Ulangi kata sandi<input class="field" type="password" name="password_confirmation" required autocomplete="new-password"></label>
<button class="btn w-full">Ajukan pendaftaran</button></form><p class="hint mt-6">Sudah terdaftar? <a class="text-brand-800 underline" href="{{ route('login') }}">Masuk</a></p>
@endsection
