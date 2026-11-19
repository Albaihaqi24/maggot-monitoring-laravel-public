<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Maggot Monitoring</title>@vite(['resources/css/app.css','resources/js/app.js']) @livewireStyles</head>
<body data-session-recovery-url="{{ route('session.recover') }}" data-account-context="{{ auth()->id().':'.auth()->user()->role }}">
@php($owner=auth()->user()->isOwner())
<div x-data="{navOpen:false,desktop:window.innerWidth>=1100}" @resize.window.debounce.100ms="desktop=window.innerWidth>=1100; if(desktop)navOpen=false" @keydown.escape.window="if(navOpen){navOpen=false; $refs.menu.focus()}" x-effect="document.body.style.overflow=navOpen&&!desktop?'hidden':''" class="workspace-shell">
 <div x-cloak x-show="navOpen&&!desktop" class="drawer-overlay" @click="navOpen=false; $refs.menu.focus()" aria-hidden="true"></div>
 <x-sidebar :owner="$owner"/>
 <div class="workspace-content"><x-header :owner="$owner"/>
 <main class="workspace-main" id="main-content"><div x-data="{online:navigator.onLine}" @online.window="online=true" @offline.window="online=false" x-show="!online" x-cloak class="warning mb-4" role="status">Koneksi terputus. Isian formulir tetap tersedia; periksa koneksi sebelum mencoba menyimpan kembali.</div>{{ $slot }}</main>
 <footer class="workspace-footer">Maggot Monitoring · Waktu operasional WIB · Data berdasarkan pencatatan operasional</footer>
 </div>
 <x-modal id="logout-confirm" title="Keluar dari ruang kerja?"><p class="hint">Anda dapat masuk kembali menggunakan akun yang sama.</p><div class="mt-6 flex justify-end gap-3"><button class="btn-light" @click="$refs.dialog.close()">Batal</button><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn">Ya, keluar</button></form></div></x-modal>
</div>@livewireScriptConfig
</body></html>
