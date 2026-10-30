@extends('layouts.guest')
@section('title','Kata sandi baru')
@section('content')
<h1>Atur kata sandi baru</h1><p class="hint my-5">Tautan pemulihan hanya dapat digunakan satu kali.</p><x-feedback/><form class="mt-5 space-y-4" method="POST" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label class="block">Email<input class="field" type="email" name="email" value="{{ old('email',$email) }}" required autocomplete="username"></label><label class="block">Kata sandi baru<input class="field" type="password" name="password" minlength="8" required autocomplete="new-password"></label><label class="block">Ulangi kata sandi<input class="field" type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="btn w-full">Simpan kata sandi</button></form>
@endsection
