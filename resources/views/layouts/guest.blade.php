<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','Masuk') · Maggot Monitoring</title>@vite(['resources/css/app.css','resources/js/app.js']) @livewireStyles</head>
<body class="min-h-screen">
<div class="grid min-h-screen lg:grid-cols-2">
 <aside class="relative flex flex-col justify-between overflow-hidden bg-brand-950 px-8 py-10 text-white lg:p-16"><div class="absolute -right-28 top-20 h-96 w-96 rounded-full border-[50px] border-emerald-200/5"></div><a href="{{ route('login') }}" class="relative text-xl font-bold">Maggot<span class="text-emerald-300">.</span></a><div class="relative my-10 max-w-lg"><p class="mb-5 text-xs uppercase tracking-[.3em] text-emerald-300">Budidaya yang terukur</p><h1 class="text-4xl leading-tight lg:text-5xl">Dari limbah,<br>tumbuh nilai baru.</h1><p class="mt-6 leading-relaxed text-emerald-100/80">Pantau lingkungan, kelola batch, dan catat operasional budidaya maggot dalam satu ruang kerja.</p></div><p class="relative text-xs text-emerald-200/70">Monitoring • Pencatatan • Kolaborasi</p></aside>
 <main class="flex items-center justify-center p-6 py-12"><div class="w-full max-w-md">@yield('content')</div></main>
</div>@livewireScriptConfig</body></html>
