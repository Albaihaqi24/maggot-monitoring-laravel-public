@props(['name'=>'leaf'])
@php
$paths=[
 'leaf'=>'M20 4c-8-1-15 2-15 9a6 6 0 0 0 6 6c7 0 10-7 9-15ZM4 21l11-11',
 'dashboard'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
 'menu'=>'M4 6h16M4 12h16M4 18h16','close'=>'m6 6 12 12M6 18 18 6',
 'batch'=>'m3 7 9-4 9 4-9 4-9-4Zm0 5 9 4 9-4M3 17l9 4 9-4',
 'clipboard'=>'M9 5H5v16h14V5h-4M9 3h6v4H9zM8 12h8M8 16h5',
 'users'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
 'settings'=>'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2',
 'user'=>'M20 21v-2a6 6 0 0 0-6-6h-4a6 6 0 0 0-6 6v2M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8',
 'logout'=>'M9 4H4v16h5M13 8l4 4-4 4M8 12h13',
 'plus'=>'M12 5v14M5 12h14','alert'=>'m12 3 10 18H2L12 3Zm0 5v6M12 17h.01',
 'scale'=>'M4 5h16v15H4zM8 9a5 5 0 0 1 8 0M12 9l2-2',
 'coins'=>'M12 3c5 0 9 2 9 5s-4 5-9 5-9-2-9-5 4-5 9-5Zm-9 5v8c0 3 4 5 9 5s9-2 9-5V8M3 12c0 3 4 5 9 5s9-2 9-5',
 'ratio'=>'M5 19 19 5M6 5a2 2 0 1 0 0 4 2 2 0 0 0 0-4M18 15a2 2 0 1 0 0 4 2 2 0 0 0 0-4',
 'drop'=>'M12 3C9 8 5 11 5 15a7 7 0 0 0 14 0c0-4-4-7-7-12Z',
 'calendar'=>'M5 5h14v16H5zM8 2v6M16 2v6M5 10h14M8 14h3M14 14h2',
 'arrow'=>'M5 12h14m-5-5 5 5-5 5','refresh'=>'M20 7v5h-5M4 17v-5h5M5 8a8 8 0 0 1 13-3l2 2M4 17l2 2a8 8 0 0 0 13-3',
];
@endphp
<svg {{ $attributes->class(['icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name]??$paths['leaf'] }}"/></svg>
