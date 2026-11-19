@if(request()->boolean('operator_only') && auth()->user()?->isOwner())
<div role="status" class="warning mb-4">Pencatatan operasional dan penyelesaian tugas hanya untuk Petugas. Owner mengelola jadwal serta memantau hasil.</div>
@endif
@if(request()->boolean('session_changed'))
<div role="status" class="warning mb-4" data-testid="session-notice">
 <p>{{ \App\Exceptions\SessionChangedException::NOTICE }}</p>
 @auth<p class="mt-2 font-semibold">Akun aktif: {{ auth()->user()->name }} ({{ auth()->user()->isOwner() ? 'Owner' : 'Operator' }}).</p>
 @else<p class="mt-2 font-semibold">Silakan login kembali.</p>@endauth
</div>
@endif
@if(session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">{{ session('status') }}</div>@endif
@if($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900"><p class="font-semibold">Periksa kembali isian berikut.</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
