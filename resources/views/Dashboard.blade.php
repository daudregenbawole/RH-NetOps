@extends('layout.App')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')
@section('page_title', 'Network Operations Overview')

@section('content')
@php
    $roleKey = auth()->user()->role ?? 'technician';
    $canCreateTicket = in_array($roleKey, ['super_admin', 'noc_dispatcher', 'manager'], true);

    $activeTickets = (int) ($stats['active_tickets'] ?? 0);
    $criticalAlerts = (int) ($stats['critical_tickets'] ?? $stats['critical_alerts'] ?? 0);
    $slaCompliance = $stats['sla_compliance'] ?? 100;
    $techsOnDuty = (int) ($stats['technicians_on_duty'] ?? $stats['active_techs'] ?? 0);
    $techsTotal = (int) ($stats['technicians_total'] ?? max($techsOnDuty, 1));
    $deployedAssets = (int) ($stats['deployed_assets'] ?? 0);

    $queueTickets = isset($recentTickets) && $recentTickets->count() > 0
        ? $recentTickets->take(5)
        : (isset($tickets) ? $tickets->take(5) : collect());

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
    <!-- 4 Kartu KPI Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <div class="glass-bubble rounded-[24px] p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-600">Active Tickets</p>
                <span class="w-8 h-8 rounded-xl bg-sky-500/15 text-sky-700 flex items-center justify-center">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $activeTickets }}</span>
                <span class="text-xs font-bold text-rose-600 tabular-nums">{{ $criticalAlerts }} Critical</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Antrean tiket gangguan & instalasi aktif</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-600">SLA Compliance</p>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $slaCompliance }}%</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-800 text-[10px] font-extrabold">On Track</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Kepatuhan target respons & resolusi SLA</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-600">Field Technicians</p>
                <span class="w-8 h-8 rounded-xl bg-indigo-500/15 text-indigo-700 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $techsOnDuty }}/{{ $techsTotal }}</span>
                <span class="text-xs font-bold text-emerald-700">On Duty</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Teknisi lapangan aktif di zona layanan</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-slate-600">Deployed CPE Assets</p>
                <span class="w-8 h-8 rounded-xl bg-cyan-500/15 text-cyan-700 flex items-center justify-center">
                    <i data-lucide="cpu" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $deployedAssets }}</span>
                <span class="text-xs font-bold text-sky-700">Active CPE</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">ONT, Router, Switch & Access Point</p>
        </div>
    </div>

    <!-- Grid Utama: Live Dispatch & SLA Queue + Zone Coverage & Quick Dispatch -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Live Dispatch & SLA Queue -->
        <div class="glass-bubble rounded-[26px] p-5 lg:col-span-2 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Live Dispatch & SLA Queue</h3>
                        <p class="text-xs text-slate-500">Pantauan tiket real-time dari database RH-NetOps</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/80 border border-sky-200 text-xs font-extrabold text-sky-900 tabular-nums">
                        {{ $queueTickets->count() }} Tiket Terbaru
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-sky-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                                <th class="py-2.5 px-2.5">Ticket & Klien</th>
                                <th class="py-2.5 px-2.5">Kategori</th>
                                <th class="py-2.5 px-2.5">Teknisi</th>
                                <th class="py-2.5 px-2.5">Target SLA</th>
                                <th class="py-2.5 px-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-100/80">
                            @forelse($queueTickets as $item)
                                @php
                                    $isCancelled = ($item->status === 'cancelled');
                                    $leadTech = $item->assignments
                                        ? ($item->assignments->firstWhere('is_lead', true)?->technician?->name
                                            ?? $item->assignments->first()?->technician?->name)
                                        : null;
                                    $dueFormatted = ($item->resolution_due_at && ! $isCancelled)
                                        ? \Illuminate\Support\Carbon::parse($item->resolution_due_at)->timezone('Asia/Jakarta')->format('d M H:i')
                                        : '-';
                                @endphp
                                <tr class="transition {{ $isCancelled ? 'bg-slate-100/60 opacity-75' : 'hover:bg-white/45' }}">
                                    <td class="py-3 px-2.5">
                                        <p class="font-extrabold {{ $isCancelled ? 'text-slate-500 line-through' : 'text-slate-900' }}">
                                            {{ $item->ticket_number }}
                                        </p>
                                        <p class="text-[11px] font-semibold text-slate-600">
                                            {{ $item->clientSite->client->company_name ?? '-' }} — {{ $item->clientSite->site_name ?? 'Site Umum' }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 {{ $isCancelled ? 'line-through' : '' }}">{{ $item->subject }}</p>
                                    </td>
                                    <td class="py-3 px-2.5 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full bg-rose-500/10 text-rose-700 font-bold text-[10px]">
                                            {{ ucfirst(str_replace('_', ' ', $item->category ?? 'troubleshoot')) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-2.5 font-semibold text-slate-600 whitespace-nowrap">
                                        {{ $leadTech ?? 'Unassigned -' }}
                                    </td>
                                    <td class="py-3 px-2.5 font-bold text-slate-700 tabular-nums whitespace-nowrap">
                                        {{ $dueFormatted }}
                                    </td>
                                    <td class="py-3 px-2.5 text-right whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $isCancelled ? 'bg-amber-500/15 text-amber-800 border border-amber-200' : 'bg-emerald-500/15 text-emerald-800 border border-emerald-200' }}">
                                            {{ $statusLabels[$item->status] ?? ucfirst($item->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500 font-semibold">
                                        Belum ada tiket di antrean.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-3 mt-3 border-t border-sky-200/70 flex items-center justify-between text-xs">
                <span class="text-slate-500">Kelola penuh antrean & pembaruan status SLA.</span>
                <a href="{{ route('tickets.index') }}" class="font-extrabold text-sky-700 hover:text-sky-900 inline-flex items-center gap-1">
                    <span>Buka Tickets & SLA</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>

        <!-- Kolom Kanan: Zone Coverage & Quick Dispatch Mode -->
        <div class="space-y-4">
            <div class="glass-bubble rounded-[26px] p-5">
                <h3 class="text-sm font-extrabold text-slate-900">Zone Coverage & SLA</h3>
                <p class="text-xs text-slate-500 mb-4">Performa respons tim lapangan per area</p>

                <div class="space-y-3 text-xs">
                    <div>
                        <div class="flex justify-between font-bold text-slate-700 mb-1">
                            <span>Bekasi & Tambun</span>
                            <span class="text-sky-800 tabular-nums">98%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-sky-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-blue-600" style="width: 98%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between font-bold text-slate-700 mb-1">
                            <span>Cikarang Industrial</span>
                            <span class="text-sky-800 tabular-nums">95%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-sky-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-blue-600" style="width: 95%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between font-bold text-slate-700 mb-1">
                            <span>Jakarta Timur</span>
                            <span class="text-sky-800 tabular-nums">92%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-sky-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-blue-600" style="width: 92%"></div>
                        </div>
                    </div>
                </div>
            </div>

            @if($canCreateTicket)
                <div class="glass-bubble rounded-[26px] p-5">
                    <h3 class="text-sm font-extrabold text-slate-900">Quick Dispatch Mode</h3>
                    <p class="text-xs text-slate-500 mt-1 mb-3.5">
                        Buat tiket gangguan baru dan hitung target SLA otomatis ke database.
                    </p>
                    <a href="{{ route('tickets.index') }}"
                       class="btn-blue-bubble w-full py-2.5 px-4 rounded-2xl text-white font-bold text-xs flex items-center justify-center gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Input Tiket Cepat</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection