@extends('layout.App')

@section('title', 'Tickets & SLA')
@section('breadcrumb', 'Tickets & SLA')
@section('page_title', 'Ticketing & SLA Management')

@section('header_actions')
    <button type="button"
            onclick="document.getElementById('ticketSubjectInput')?.focus(); document.getElementById('createTicketCard')?.scrollIntoView({ behavior: 'smooth' });"
            class="btn-blue-bubble px-4 py-1.5 rounded-full text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
        <span>Buat Tiket</span>
    </button>
@endsection

@section('content')
@php
    $roleKey = auth()->user()->role ?? 'technician';
    $canCreateOrDispatch = in_array($roleKey, ['super_admin', 'noc_dispatcher', 'manager'], true);
    $canUpdateStatus = in_array($roleKey, ['super_admin', 'noc_dispatcher', 'technician', 'manager'], true);

    $totalTickets = $tickets->count();
    $openCount = $tickets->whereIn('status', ['open', 'assigned', 'on_the_way', 'in_progress', 'pending_material'])->count();
    $resolvedCount = $tickets->whereIn('status', ['resolved', 'closed'])->count();
    $breachedCount = $tickets->where('is_sla_breached', true)->count();

    $statusLabels = [
        'open'             => 'Open',
        'assigned'         => 'Assigned',
        'on_the_way'       => 'On The Way',
        'in_progress'      => 'In Progress',
        'pending_material' => 'Pending Material',
        'resolved'         => 'Resolved',
        'closed'           => 'Closed',
        'cancelled'        => 'Cancelled',
    ];
@endphp

<div class="space-y-4">
    <!-- Ringkasan KPI Tiket -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-sky-700/80 uppercase tracking-wider">Total Tiket</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalTickets }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Seluruh riwayat tiket</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Tiket Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $openCount }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Dalam penanganan / antrean</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Selesai (Resolved/Closed)</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $resolvedCount }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Terselesaikan</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">SLA Breached</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $breachedCount }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Melewati batas resolusi</p>
        </div>
    </div>

    <!-- Form Buat Tiket Baru -->
    @if($canCreateOrDispatch)
        <div id="createTicketCard" class="glass-bubble rounded-[26px] p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Buat Tiket Gangguan / Instalasi Baru</h3>
                    <p class="text-xs text-slate-600">Target response & resolution SLA dihitung otomatis berdasarkan SLA Policy.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('tickets.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Client Site</label>
                    <select name="client_site_id" class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Otomatis / Site Default --</option>
                        @foreach($sites as $site)
                            <option value="{{ $site->id }}" {{ old('client_site_id') == $site->id ? 'selected' : '' }}>
                                {{ $site->site_name }} {{ $site->client ? '(' . $site->client->company_name . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SLA Policy</label>
                    <select name="sla_policy_id" class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Otomatis / SLA Default --</option>
                        @foreach($slaPolicies as $sla)
                            <option value="{{ $sla->id }}" {{ old('sla_policy_id') == $sla->id ? 'selected' : '' }}>
                                {{ strtoupper($sla->priority) }} ({{ $sla->response_minutes }}m / {{ $sla->resolution_minutes }}m)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Tiket</label>
                    <select name="category" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="troubleshoot" {{ old('category') === 'troubleshoot' ? 'selected' : '' }}>Troubleshoot</option>
                        <option value="new_installation" {{ old('category') === 'new_installation' ? 'selected' : '' }}>New Installation</option>
                        <option value="preventive_maintenance" {{ old('category') === 'preventive_maintenance' ? 'selected' : '' }}>Preventive Maintenance</option>
                        <option value="dismantle" {{ old('category') === 'dismantle' ? 'selected' : '' }}>Dismantle</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Subject / Judul Kendala</label>
                    <input id="ticketSubjectInput"
                           type="text"
                           name="subject"
                           value="{{ old('subject') }}"
                           required
                           placeholder="Contoh: Link FO down di Site Bekasi"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Detail</label>
                    <input type="text"
                           name="description"
                           value="{{ old('description') }}"
                           placeholder="Detail indikasi gangguan, redaman optik, atau catatan instalasi..."
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="btn-blue-bubble w-full py-2.5 px-4 rounded-2xl text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span>Simpan Tiket</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Tabel Daftar Tiket -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Daftar Tiket & Target SLA</h3>
                <p class="text-xs text-slate-600">Pantau status penanganan dan perbarui progres tiket secara langsung.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-800 border border-sky-300/70 text-xs font-extrabold">
                {{ $totalTickets }} Tiket
            </span>
        </div>

        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[11px] font-extrabold uppercase tracking-wider text-sky-800/80">
                    <th class="py-3 px-3">No. Tiket & Subject</th>
                    <th class="py-3 px-3">Client & Site</th>
                    <th class="py-3 px-3">Kategori & SLA</th>
                    <th class="py-3 px-3">Due Resolution</th>
                    <th class="py-3 px-3">Status</th>
                    @if($canUpdateStatus)
                        <th class="py-3 px-3 text-right">Update Status</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($tickets as $t)
                    @php
                        $dueIso = $t->resolution_due_at
                            ? \Illuminate\Support\Carbon::parse($t->resolution_due_at)->timezone('Asia/Jakarta')->toIso8601String()
                            : '';
                    @endphp
                    <tr class="hover:bg-white/40 transition">
                        <td class="py-3 px-3">
                            <p class="font-extrabold text-sky-900">{{ $t->ticket_number }}</p>
                            <p class="font-bold text-slate-800">{{ $t->subject }}</p>
                            @if($t->description)
                                <p class="text-[11px] text-slate-500 line-clamp-1">{{ $t->description }}</p>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-800">{{ $t->clientSite->site_name ?? 'Site Umum' }}</p>
                            <p class="text-[11px] text-slate-500">{{ $t->clientSite->client->company_name ?? '-' }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-0.5 rounded-lg bg-sky-500/10 text-sky-800 font-bold text-[11px]">
                                {{ str_replace('_', ' ', strtoupper($t->category)) }}
                            </span>
                            @if($t->slaPolicy)
                                <p class="text-[11px] text-slate-500 mt-1">Priority: {{ strtoupper($t->slaPolicy->priority) }}</p>
                            @endif
                        </td>
                        <td class="py-3 px-3 font-semibold text-slate-700">
                            @if($t->resolution_due_at)
                                <p class="text-[11px] text-slate-500">
                                    {{ \Illuminate\Support\Carbon::parse($t->resolution_due_at)->timezone('Asia/Jakarta')->format('d M H:i') }}
                                </p>
                                <p class="js-sla-timer font-extrabold text-xs {{ !empty($t->is_sla_breached) ? 'text-rose-700' : 'text-sky-800' }}"
                                   data-due="{{ $dueIso }}"
                                   data-breached="{{ !empty($t->is_sla_breached) ? '1' : '0' }}">
                                    --:--:--
                                </p>
                            @else
                                <span>-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-1 rounded-full bg-white/80 border border-sky-200 font-extrabold text-[11px] text-slate-800">
                                {{ $statusLabels[$t->status] ?? strtoupper($t->status) }}
                            </span>
                        </td>
                        @if($canUpdateStatus)
                            <td class="py-3 px-3 text-right">
                                <form method="POST" action="{{ route('tickets.status', $t->id) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status"
                                            onchange="this.form.submit()"
                                            class="rounded-xl bg-white/85 border border-sky-200 px-2.5 py-1 text-[11px] font-bold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400 cursor-pointer">
                                        @foreach($statusLabels as $sKey => $sLabel)
                                            <option value="{{ $sKey }}" {{ $t->status === $sKey ? 'selected' : '' }}>
                                                {{ $sLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canUpdateStatus ? 6 : 5 }}" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada tiket. Gunakan form di atas untuk membuat tiket pertama.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    function pad(n) {
        return String(n).padStart(2, '0');
    }

    function updateSlaTimers() {
        var nowMs = Date.now();
        document.querySelectorAll('.js-sla-timer').forEach(function (el) {
            var dueStr = el.getAttribute('data-due');
            if (!dueStr) return;

            var dueMs = new Date(dueStr).getTime();
            if (Number.isNaN(dueMs)) return;

            var diffMs = dueMs - nowMs;
            var isOverdue = diffMs < 0 || el.getAttribute('data-breached') === '1';
            var absSec = Math.floor(Math.abs(diffMs) / 1000);
            var h = Math.floor(absSec / 3600);
            var m = Math.floor((absSec % 3600) / 60);
            var s = absSec % 60;

            el.textContent = (diffMs < 0 ? '-' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
            el.classList.toggle('text-rose-700', isOverdue);
            el.classList.toggle('text-sky-800', !isOverdue);
        });
    }

    updateSlaTimers();
    setInterval(updateSlaTimers, 1000);
})();
</script>
@endsection