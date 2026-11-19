@props(['owner'])
@php
$links=$owner?[
 ['owner.dashboard','Ringkasan','dashboard'],
 ['batches','Batch budidaya','batch'],
 ['finance','Penjualan & biaya','coins'],
 ['tasks','Jadwal & tugas','clipboard'],
 ['operators','Operator','users'],
 ['settings','Pengaturan','settings'],
]:[
 ['operator.dashboard','Tugas harian','dashboard'],
 ['operator.operations','Catat operasional','plus'],
];
@endphp
<aside id="workspace-sidebar" class="workspace-sidebar" :data-open="navOpen" :inert="!desktop && !navOpen" data-testid="sidebar">
 <div class="sidebar-brand"><a href="{{ route($owner ? 'owner.dashboard' : 'operator.dashboard') }}" class="flex items-center gap-3"><span class="brand-symbol"><x-icon name="leaf"/></span><span><strong class="block text-2xl tracking-tight">maggot<span class="text-emerald-300">.</span></strong><span class="text-xs text-emerald-100/60">Monitoring budidaya</span></span></a><button class="drawer-close" type="button" aria-label="Tutup navigasi" @click="navOpen=false; $refs.menu.focus()"><x-icon name="close"/></button></div>
 <p class="sidebar-caption">Ruang kerja {{ $owner?'Owner':'Operator' }}</p>
 <nav aria-label="Navigasi utama" class="space-y-1 px-4">
 @foreach($links as [$route,$label,$icon])
 <a class="sidebar-link {{ request()->routeIs($route)?'is-active':'' }}" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $label }}</span>@if(request()->routeIs($route))<span class="active-dot"></span>@endif</a>
 @endforeach
 </nav>
 <div class="sidebar-bottom"><div class="rounded-xl border border-white/10 p-4"><div class="mb-2 flex items-center gap-2 text-emerald-200"><x-icon name="leaf" class="h-4 w-4"/><span class="text-xs font-semibold">Satu unit budidaya</span></div><p class="text-xs leading-relaxed text-emerald-50/65">Dari limbah, tumbuh nilai baru. Catat setiap prosesnya.</p></div><a href="{{ route($owner ? 'owner.profile' : 'operator.profile') }}" class="sidebar-link mt-3 {{ request()->routeIs('*.profile')?'is-active':'' }}"><x-icon name="user"/><span>Profil saya</span></a></div>
</aside>
