<div class="space-y-6">
    <x-feedback/>
    <div class="page-head"><div><p class="mb-2 text-xs font-semibold uppercase tracking-widest text-brand-600">Keuangan budidaya</p><h1>Penjualan & biaya</h1><p class="hint mt-2">Catat penjualan dari hasil panen, pembayaran yang diterima, dan biaya yang dikeluarkan.</p></div>
        @if($ready)<label>Periode (WIB)<input class="field" type="month" wire:model.live="month" required></label>@endif
    </div>
    @if(!$ready)
        <section class="card"><p>Fitur keuangan belum diaktifkan. Hubungi pengelola aplikasi untuk aktivasi.</p></section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach(['sales'=>['Penjualan periode ini','Nilai transaksi, termasuk yang belum dibayar'],'paid'=>['Pembayaran diterima','Uang masuk pada bulan terpilih'],'expenses'=>['Biaya periode ini','Biaya yang dicatat pada bulan terpilih'],'profit'=>['Laba berdasarkan biaya tercatat','Nilai penjualan dikurangi biaya pada bulan terpilih'],'cash'=>['Selisih kas periode ini','Pembayaran diterima dikurangi biaya'],'receivables'=>['Piutang saat ini','Sisa tagihan seluruh periode, bukan hanya bulan terpilih']] as $key=>[$label,$note])
                <x-kpi-card :label="$label" :value="'Rp '.\App\Support\Decimal::format($summary[$key],2)" icon="coins" :note="$note"/>
            @endforeach
        </div>
        <p class="hint">Estimasi nilai panen di dashboard tidak dihitung sebagai penjualan. Laba di sini mengikuti semua biaya yang Anda catat; biaya yang belum dicatat belum diperhitungkan.</p>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Jenis catatan keuangan">
            @foreach(['sale'=>'Penjualan','payment'=>'Pembayaran','expense'=>'Biaya'] as $key=>$label)<button type="button" class="{{ $tab===$key?'btn':'btn-light' }}" wire:click="$set('tab','{{ $key }}')">{{ $label }}</button>@endforeach
            <a class="btn-light" href="{{ route('finance.report',['month'=>$month]) }}">Unduh laporan CSV</a>
        </div>
        @if($tab==='sale')
            <form class="card space-y-4" wire:submit="save('sale')">
                <h2>Catat penjualan</h2><p class="hint">Satu transaksi untuk satu produk dari satu catatan panen. Pembayaran dicatat terpisah, termasuk pembayaran tunai/lunas.</p>
                <div class="form-grid">
                    <label>Waktu penjualan (WIB)<input class="field" type="datetime-local" wire:model="sale.occurred_at" required></label>
                    <label>Asal panen<select class="field" wire:model="sale.harvest_log_id" required><option value="">Pilih hasil panen</option>
                        @foreach($harvests as $harvest)
                            @php($maggotLeft=bcsub($harvest->maggot_kg,(string)($harvest->sold_maggot_kg??0),3))
                            @php($kasgotLeft=bcsub($harvest->kasgot_kg,(string)($harvest->sold_kasgot_kg??0),3))
                            @if(bccomp($maggotLeft,'0',3)>0 || bccomp($kasgotLeft,'0',3)>0)<option value="{{ $harvest->id }}">#{{ $harvest->id }} · {{ $harvest->batch->code }} · sisa maggot {{ $maggotLeft }} kg / kasgot {{ $kasgotLeft }} kg</option>@endif
                        @endforeach
                    </select></label>
                    <label>Produk<select class="field" wire:model="sale.product"><option value="maggot">Maggot</option><option value="kasgot">Kasgot</option></select></label>
                    <label>Nama pembeli<input class="field" wire:model="sale.buyer_name" maxlength="160" required></label>
                    <label>Kontak pembeli (opsional)<input class="field" wire:model="sale.buyer_contact" maxlength="160"></label>
                    <label>Jumlah terjual (kg)<input class="field" inputmode="decimal" wire:model.live.debounce.400ms="sale.quantity_kg" placeholder="0,000" required></label>
                    <label>Harga transaksi (Rp/kg)<input class="field" inputmode="decimal" wire:model.live.debounce.400ms="sale.unit_price" required></label>
                    <label>Keterangan (opsional)<input class="field" wire:model="sale.description" maxlength="1000"></label>
                </div>
                <p class="rounded-xl bg-emerald-50 p-4 font-semibold">Total penjualan: Rp {{ \App\Support\Decimal::format($preview,2) }}</p>
                <button class="btn" wire:loading.attr="disabled" wire:target="save">Simpan penjualan</button>
            </form>
        @elseif($tab==='payment')
            <form class="card space-y-4" wire:submit="save('payment')"><h2>Catat pembayaran</h2><p class="hint">Boleh dicicil. Total pembayaran tidak boleh melebihi tagihan.</p><div class="form-grid">
                <label>Penjualan belum lunas<select class="field" wire:model="payment.sale_id" required><option value="">Pilih tagihan</option>@foreach($unpaidSales as $item)<option value="{{ $item->id }}">{{ $item->reference() }} · {{ $item->buyer_name }} · sisa Rp {{ \App\Support\Decimal::format(bcsub($item->total,(string)($item->payments_sum_amount??0),2),2) }}</option>@endforeach</select></label>
                <label>Waktu pembayaran (WIB)<input class="field" type="datetime-local" wire:model="payment.occurred_at" required></label>
                <label>Jumlah diterima (Rp)<input class="field" inputmode="decimal" wire:model="payment.amount" required></label>
                <label>Metode<select class="field" wire:model="payment.method"><option value="cash">Tunai</option><option value="transfer">Transfer</option><option value="other">Lainnya</option></select></label>
                <label>Keterangan (opsional)<input class="field" wire:model="payment.description" maxlength="1000"></label>
            </div><button class="btn" wire:loading.attr="disabled" wire:target="save">Simpan pembayaran</button></form>
        @else
            <form class="card space-y-4" wire:submit="save('expense')"><h2>Catat biaya yang dikeluarkan</h2><div class="form-grid">
                <label>Waktu biaya (WIB)<input class="field" type="datetime-local" wire:model="expense.occurred_at" required></label>
                <label>Kategori<select class="field" wire:model="expense.category">@foreach(\App\Services\FinanceService::CATEGORIES as $category)<option value="{{ $category }}">{{ ucfirst($category) }}</option>@endforeach</select></label>
                <label>Batch (opsional)<select class="field" wire:model="expense.batch_id"><option value="">Biaya umum</option>@foreach($batches as $batch)<option value="{{ $batch->id }}">{{ $batch->code }}</option>@endforeach</select></label>
                <label>Jumlah biaya (Rp)<input class="field" inputmode="decimal" wire:model="expense.amount" required></label>
                <label class="sm:col-span-2">Keterangan<textarea class="field" wire:model="expense.description" maxlength="1000" required></textarea></label>
            </div><button class="btn" wire:loading.attr="disabled" wire:target="save">Simpan biaya</button></form>
        @endif
        <section class="card"><h2 class="mb-4">Riwayat penjualan · {{ $month }}</h2><x-data-table :headings="['Referensi / waktu WIB','Pembeli / batch','Produk / jumlah','Nilai / pembayaran']">
            @forelse($sales as $item)<tr wire:key="sale-{{ $item->id }}"><td><strong>{{ $item->reference() }}</strong><p class="hint">{{ \App\Support\Clock::display($item->occurred_at) }}</p></td><td>{{ $item->buyer_name }}<p class="hint">{{ $item->buyer_contact }} · {{ $item->harvest->batch->code }}</p></td><td>{{ ucfirst($item->product) }} · {{ $item->quantity_kg }} kg<p class="hint">Rp {{ \App\Support\Decimal::format($item->unit_price,2) }}/kg</p></td><td>Rp {{ \App\Support\Decimal::format($item->total,2) }}<p class="hint">Dibayar Rp {{ \App\Support\Decimal::format($item->payments_sum_amount,2) }}</p><strong>{{ bccomp($item->total,(string)($item->payments_sum_amount??0),2)<=0?'Lunas':'Belum lunas' }}</strong><p class="hint">Sisa Rp {{ \App\Support\Decimal::format(bcsub($item->total,(string)($item->payments_sum_amount??0),2),2) }}</p></td></tr>@empty<tr><td colspan="4" class="empty">Belum ada penjualan pada periode ini.</td></tr>@endforelse
        </x-data-table><div class="mt-4">{{ $sales->links() }}</div></section>
        <section class="card"><h2 class="mb-4">Pembayaran diterima · {{ $month }}</h2><x-data-table :headings="['Waktu WIB','Penjualan / pembeli','Metode','Jumlah']">
            @forelse($payments as $item)<tr wire:key="payment-{{ $item->id }}"><td>{{ \App\Support\Clock::display($item->occurred_at) }}</td><td>{{ $item->sale->reference() }} · {{ $item->sale->buyer_name }}</td><td>{{ ['cash'=>'Tunai','transfer'=>'Transfer','other'=>'Lainnya'][$item->method] }}</td><td>Rp {{ \App\Support\Decimal::format($item->amount,2) }}</td></tr>@empty<tr><td colspan="4" class="empty">Belum ada pembayaran pada periode ini.</td></tr>@endforelse
        </x-data-table><div class="mt-4">{{ $payments->links() }}</div></section>
        <section class="card"><h2 class="mb-4">Riwayat biaya · {{ $month }}</h2><x-data-table :headings="['Waktu WIB','Kategori / batch','Keterangan','Jumlah']">
            @forelse($expenses as $item)<tr wire:key="expense-{{ $item->id }}"><td>{{ \App\Support\Clock::display($item->occurred_at) }}</td><td>{{ ucfirst($item->category) }}<p class="hint">{{ $item->batch?->code??'Biaya umum' }}</p></td><td class="max-w-xs break-words">{{ $item->description }}</td><td>Rp {{ \App\Support\Decimal::format($item->amount,2) }}</td></tr>@empty<tr><td colspan="4" class="empty">Belum ada biaya pada periode ini.</td></tr>@endforelse
        </x-data-table><div class="mt-4">{{ $expenses->links() }}</div></section>
    @endif
</div>
