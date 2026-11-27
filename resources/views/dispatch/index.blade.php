@extends('layout.App')

@section('title', 'Field Dispatch')
@section('breadcrumb', 'Field Dispatch')
@section('page_title', 'Field Technician Dispatching')

@section('content')
@php
    $roleKey = auth()->user()->role ?? 'technician';
    $canAssign = in_array($roleKey, ['super_admin', 'noc_dispatcher', 'manager'], true);
@endphp

<div class="space-y-4">
    <!-- Ringkasan Dispatch -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-sky-700/80 uppercase tracking-wider">Total Penugasan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $assignments->count() }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Riwayat dispatch teknisi</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Tiket Menunggu / Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $tickets->count() }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Dapat di-assign ke teknisi</p>
        </div>

        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Teknisi Terdaftar</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $technicians->count() }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Akun role Field Technician</p>
        </div>
    </div>

    <!-- Form Assign Teknisi -->
    @if($canAssign)
        <div class="glass-bubble rounded-[26px] p-5">
            <h3 class="text-sm font-extrabold text-slate-900 mb-1">Assign Teknisi ke Tiket Lapangan</h3>
            <p class="text-xs text-slate-600 mb-4">Status tiket yang masih <strong>Open</strong> akan otomatis berubah menjadi <strong>Assigned</strong>.</p>

            <form method="POST" action="{{ route('dispatch.assign') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3.5 items-end">
                @csrf

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Tiket Aktif</label>
                    <select name="ticket_id" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Pilih Tiket --</option>
                        @foreach($tickets as $ticket)
                            <option value="{{ $ticket->id }}">
                                {{ $ticket->ticket_number ?? '#' . $ticket->id }} — {{ $ticket->subject }} ({{ $ticket->clientSite->site_name ?? 'Site' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Teknisi</label>
                    <select name="technician_id" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Pilih Teknisi --</option>
                        @foreach($technicians as $tech)
                            <option value="{{ $tech->id }}">
                                {{ $tech->name }} {{ $tech->zone_area ? '(' . $tech->zone_area . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer shrink-0">
                        <input type="checkbox" name="is_lead" value="1" checked class="rounded text-sky-600 focus:ring-sky-400">
                        <span>Lead</span>
                    </label>
                    <button type="submit" class="btn-blue-bubble w-full py-2.5 px-4 rounded-2xl text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
                        <span>Dispatch</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Tabel Riwayat Penugasan -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <h3 class="text-sm font-extrabold text-slate-900 mb-3">Daftar Dispatch Teknisi</h3>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[11px] font-extrabold uppercase tracking-wider text-sky-800/80">
                    <th class="py-3 px-3">Tiket</th>
                    <th class="py-3 px-3">Site & Client</th>
                    <th class="py-3 px-3">Teknisi</th>
                    <th class="py-3 px-3">Peran</th>
                    <th class="py-3 px-3">Waktu Assign</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($assignments as $item)
                    <tr class="hover:bg-white/40 transition">
                        <td class="py-3 px-3">
                            <p class="font-extrabold text-sky-900">{{ $item->ticket->ticket_number ?? '#' . $item->ticket_id }}</p>
                            <p class="font-semibold text-slate-700">{{ $item->ticket->subject ?? '-' }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-800">{{ $item->ticket->clientSite->site_name ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500">{{ $item->ticket->clientSite->client->company_name ?? '-' }}</p>
                        </td>
                        <td class="py-3 px-3 font-bold text-slate-800">
                            {{ $item->technician->name ?? 'Teknisi #' . $item->technician_id }}
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-500/15 text-sky-800 font-extrabold text-[11px]">
                                {{ !empty($item->is_lead) ? 'Lead Tech' : 'Support' }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-slate-600 font-semibold">
                            {{ $item->created_at ? \Illuminate\Support\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada penugasan teknisi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection