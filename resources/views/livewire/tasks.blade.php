<div class="space-y-6">
<x-feedback/>
@php($requiresBatch = in_array($kind, ['feeding', 'harvest'], true))
<div><h1>Jadwal & tugas</h1><p class="hint mt-2">Owner menjadwalkan dan memantau. Pelaksanaan tugas serta pencatatan hasil hanya dilakukan Petugas.</p></div>
<form class="card space-y-4" wire:submit="save">
    <h2>Jadwalkan pekerjaan</h2>
    <div class="form-grid">
        <label>Judul tugas<input class="field" wire:model="title" maxlength="160" required></label>
        <div><label for="task-kind">Jenis</label><select id="task-kind" class="field" wire:model.live="kind">@foreach(['feeding','harvest','cleaning','general'] as $taskKind)<option value="{{ $taskKind }}">{{ __('maggot.'.$taskKind) }}</option>@endforeach</select></div>
        <div><label for="task-batch">Batch {{ $requiresBatch?'(wajib)':'(opsional)' }}</label>
            <select id="task-batch" class="field" wire:model="batch_id" aria-describedby="task-batch-help" @required($requiresBatch)>
                <option value="">{{ $requiresBatch?'Pilih batch aktif / siap panen':'Tanpa batch (tugas umum/kebersihan)' }}</option>
                @foreach($batches as $batch)<option value="{{ $batch->id }}">{{ $batch->code }}</option>@endforeach
            </select>
            <span id="task-batch-help" class="hint mt-1 block">Batch yang selesai atau diarsipkan tetap tersimpan, tetapi tidak dapat menerima tugas baru.</span>
        </div>
        <label>Petugas<select class="field" wire:model="assigned_to" required><option value="">Pilih petugas aktif</option>@foreach($staff as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></label>
        <label>Tenggat (WIB)<input class="field" type="datetime-local" wire:model="due_at" required></label>
    </div>
    @if($requiresBatch && $batches->isEmpty())
        <div class="warning" role="status">Belum ada batch aktif atau siap panen. <a class="font-semibold underline" href="{{ route('batches') }}">Buat batch baru</a> sebelum menjadwalkan pakan atau panen.</div>
    @endif
    <button class="btn" wire:loading.attr="disabled">Jadwalkan</button>
</form>
<section class="card"><div class="form-grid"><label>Cari tugas<input class="field" wire:model.live.debounce.300ms="search"></label><label>Status<select class="field" wire:model.live="filter"><option value="">Semua</option>@foreach(['pending','completed','cancelled'] as $status)<option value="{{ $status }}">{{ __('maggot.'.$status) }}</option>@endforeach</select></label></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Tugas</th><th>Petugas / batch</th><th>Tenggat WIB</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>@forelse($tasks as $task)<tr wire:key="task-{{ $task->id }}"><td><strong>{{ $task->title }}</strong><p class="hint">{{ __('maggot.'.$task->kind) }}</p></td><td>{{ $task->assignee->name }}<p class="hint">{{ $task->batch?->code??'Umum' }}</p></td><td class="whitespace-nowrap">{{ \App\Support\Clock::display($task->due_at) }}</td><td><span class="badge">{{ __('maggot.'.$task->status) }}</span>@if($task->cancellation_reason)<p class="hint">{{ $task->cancellation_reason }}</p>@endif</td><td>@if($task->status==='pending')<button class="btn-danger" wire:click="cancel({{ $task->id }})" wire:confirm="Batalkan tugas ini?" wire:loading.attr="disabled">Batalkan</button>@endif</td></tr>@empty<tr><td colspan="5" class="empty">Tidak ada tugas yang sesuai.</td></tr>@endforelse</tbody></table></div><div class="mt-4">{{ $tasks->links() }}</div></section></div>
