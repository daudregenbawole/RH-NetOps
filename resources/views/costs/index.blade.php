@extends('layout.App')

@section('title', 'Cost & BAST')
@section('breadcrumb', 'Cost & BAST')
@section('page_title', 'Ticket Cost Control & BAST Summary')

@section('content')
@php
    $roleKey = auth()->user()->role ?? 'technician';
    $canAddCost = in_array($roleKey, ['super_admin', 'finance'], true);
    $totalAllCost = (float) $costs->sum('total_cost');

    $formatAccountingIdr = function (float $amount): string {
        if ($amount < 0) {
            return '(Rp ' . number_format(abs($amount), 0, ',', '.') . ')';
        }
        return 'Rp ' . number_format($amount, 0, ',', '.');
    };

    $coaAccounts = [
        'transport'   => ['code' => '5101', 'name' => 'Beban Transportasi & Akomodasi'],
        'material'    => ['code' => '5102', 'name' => 'Beban Material & Perangkat CPE'],
        'labor'       => ['code' => '5103', 'name' => 'Beban Jasa & Tenaga Lapangan'],
        'third_party' => ['code' => '5104', 'name' => 'Beban Subkontraktor / Pihak Ketiga'],
        'other'       => ['code' => '5109', 'name' => 'Beban Operasional Lapangan Lainnya'],
    ];
@endphp

<div class="space-y-4">
    <!-- Ringkasan Saldo Akuntansi -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-sky-700/80 uppercase tracking-wider">Jumlah Pos Jurnal</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums">{{ $costs->count() }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Entri biaya tiket & BAST tercatat</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4 sm:col-span-2">
            <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Total Saldo Beban Operasional (Debit)</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1 tabular-nums text-right sm:text-left">
                {{ $formatAccountingIdr($totalAllCost) }}
            </p>
            <p class="text-[11px] text-slate-500 mt-0.5">Akumulasi biaya langsung berbasis tiket aktif & BAST</p>
        </div>
    </div>

    <!-- Form Posting Jurnal Biaya -->
    @if($canAddCost)
        <div class="glass-bubble rounded-[26px] p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Input Jurnal Biaya Operasional / BAST</h3>
                    <p class="text-xs text-slate-600">Pilih tiket aktif, akun beban (COA), kuantitas, dan harga satuan.</p>
                </div>
                <div class="px-3.5 py-1.5 rounded-2xl bg-sky-500/10 border border-sky-200/80 text-right">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-sky-800 block">Estimasi Nilai Jurnal</span>
                    <span id="subtotalPreview" class="text-sm font-extrabold text-sky-950 tabular-nums">Rp 0</span>
                </div>
            </div>

            <form id="costForm" method="POST" action="{{ route('costs.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3">
                @csrf

                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tiket Referensi (Non-Cancelled)</label>
                    <select name="ticket_id" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Pilih Tiket --</option>
                        @foreach($tickets as $ticket)
                            <option value="{{ $ticket->id }}" {{ old('ticket_id') == $ticket->id ? 'selected' : '' }}>
                                {{ $ticket->ticket_number ?? '#' . $ticket->id }} — {{ $ticket->subject }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Akun Beban (COA)</label>
                    <select name="cost_type" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        @foreach($coaAccounts as $typeKey => $coa)
                            <option value="{{ $typeKey }}" {{ old('cost_type') === $typeKey ? 'selected' : '' }}>
                                {{ $coa['code'] }} — {{ $coa['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kuantitas (Qty)</label>
                    <input type="number"
                           step="0.01"
                           min="0.01"
                           id="qtyInput"
                           name="quantity"
                           value="{{ old('quantity', 1) }}"
                           required
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 text-right tabular-nums outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan (Rp)</label>
                    <input type="text"
                           inputmode="numeric"
                           id="unitCostDisplay"
                           value="{{ old('unit_cost') !== null ? number_format((float) old('unit_cost'), 0, ',', '.') : '' }}"
                           placeholder="75.000"
                           required
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 text-right tabular-nums outline-none focus:ring-2 focus:ring-sky-400">
                    <input type="hidden" name="unit_cost" id="unitCostRaw" value="{{ old('unit_cost', 0) }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">No. Ref / BAST / PO</label>
                    <input type="text" name="erp_ref_code" value="{{ old('erp_ref_code') }}" placeholder="BAST-001 / PO-001"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="md:col-span-2 lg:col-span-5">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Transaksi / BAST</label>
                    <input type="text" name="description" value="{{ old('description') }}" required placeholder="Contoh: BBM & tol kunjungan site / Kabel dropcore 100m serah terima site"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="flex items-end">
                    <button type="submit" class="btn-blue-bubble w-full py-2.5 px-4 rounded-2xl text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Posting Biaya</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Tabel Buku Besar Biaya & Ringkasan BAST -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Buku Besar Biaya Tiket & Ringkasan BAST</h3>
                <p class="text-xs text-slate-500">Daftar jurnal beban operasional per tiket dengan kode akun COA dan format akuntansi.</p>
            </div>
            <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-full bg-white/80 hover:bg-white border border-sky-200 text-xs font-bold text-sky-800 inline-flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                <span>Cetak Ringkasan BAST</span>
            </button>
        </div>

        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[11px] font-extrabold uppercase tracking-wider text-sky-800/80">
                    <th class="py-3 px-3">Tanggal & Ref</th>
                    <th class="py-3 px-3">No. Tiket & Klien</th>
                    <th class="py-3 px-3">Akun COA & Uraian BAST</th>
                    <th class="py-3 px-3 text-right">Qty × Harga Satuan</th>
                    <th class="py-3 px-3 text-right">Debit (Rp)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($costs as $cost)
                    @php
                        $qtyFormatted = rtrim(rtrim(number_format((float) $cost->quantity, 2, ',', '.'), '0'), ',');
                        $unitFormatted = $formatAccountingIdr((float) $cost->unit_cost);
                        $totalFormatted = $formatAccountingIdr((float) $cost->total_cost);
                        $coa = $coaAccounts[$cost->cost_type] ?? ['code' => '5199', 'name' => strtoupper(str_replace('_', ' ', $cost->cost_type))];
                    @endphp
                    <tr class="hover:bg-white/40 transition">
                        <td class="py-3 px-3 whitespace-nowrap">
                            <p class="font-bold text-slate-700">
                                {{ $cost->created_at ? $cost->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '-' }}
                            </p>
                            <p class="text-[10px] font-bold text-sky-700 mt-0.5">
                                {{ !empty($cost->erp_ref_code) ? $cost->erp_ref_code : 'Non-Ref' }}
                            </p>
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-extrabold text-sky-900">{{ $cost->ticket->ticket_number ?? '#' . $cost->ticket_id }}</p>
                            <p class="text-[11px] text-slate-600 font-semibold">{{ $cost->ticket->clientSite->client->company_name ?? '-' }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-0.5 rounded-lg bg-sky-500/10 text-sky-900 font-extrabold text-[10px] tabular-nums">
                                {{ $coa['code'] }} • {{ $coa['name'] }}
                            </span>
                            <p class="font-bold text-slate-800 mt-1">{{ $cost->description }}</p>
                        </td>
                        <td class="py-3 px-3 font-semibold text-slate-700 text-right tabular-nums whitespace-nowrap">
                            {{ $qtyFormatted }} × {{ $unitFormatted }}
                        </td>
                        <td class="py-3 px-3 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap">
                            {{ $totalFormatted }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada transaksi biaya tiket maupun BAST.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($costs->count() > 0)
                <tfoot>
                    <tr class="border-t-2 border-sky-200 bg-white/40 font-extrabold text-slate-900">
                        <td colspan="4" class="py-3 px-3 text-right uppercase text-[11px] tracking-wider text-sky-900">
                            Total Saldo Beban Operasional (Debit)
                        </td>
                        <td class="py-3 px-3 text-right tabular-nums whitespace-nowrap text-sky-950">
                            {{ $formatAccountingIdr($totalAllCost) }}
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<script>
(function () {
    var qtyInput = document.getElementById('qtyInput');
    var displayInput = document.getElementById('unitCostDisplay');
    var rawInput = document.getElementById('unitCostRaw');
    var subtotalPreview = document.getElementById('subtotalPreview');
    var form = document.getElementById('costForm');

    if (!displayInput || !rawInput) return;

    function formatDot(num) {
        if (!num || Number.isNaN(num)) return '';
        return Math.round(num).toLocaleString('id-ID');
    }

    function updateSubtotal() {
        var qty = parseFloat(qtyInput ? qtyInput.value : '1') || 0;
        var unit = parseFloat(rawInput.value || '0') || 0;
        var total = qty * unit;
        if (subtotalPreview) {
            subtotalPreview.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
        }
    }

    displayInput.addEventListener('input', function () {
        var digits = this.value.replace(/\D/g, '');
        rawInput.value = digits ? digits : '0';
        this.value = digits ? formatDot(Number(digits)) : '';
        updateSubtotal();
    });

    if (qtyInput) {
        qtyInput.addEventListener('input', updateSubtotal);
    }

    if (form) {
        form.addEventListener('submit', function () {
            var digits = displayInput.value.replace(/\D/g, '');
            rawInput.value = digits ? digits : '0';
        });
    }

    updateSubtotal();
})();
</script>
@endsection