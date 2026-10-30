@extends('layouts.guest')
@section('title','Reset kata sandi')
@section('content')
<h1>Lupa kata sandi?</h1><p class="hint my-5">Masukkan email akun Anda untuk menerima tautan pemulihan.</p><x-feedback/><form class="mt-5 space-y-4" method="POST" action="{{ route('password.email') }}">@csrf<label class="block">Email<input class="field" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><button class="btn w-full">Kirim tautan reset</button></form><a class="mt-6 block text-sm text-brand-800 underline" href="{{ route('login') }}">Kembali masuk</a>
@endsection
