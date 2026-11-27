@extends('layout.App')

@section('title', 'Network Assets')
@section('breadcrumb', 'Network Assets')
@section('page_title', 'Network Assets & CPE Inventory')

@section('content')
<div class="space-y-4">
    <!-- Ringkasan Aset -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-sky-700/80 uppercase tracking-wider">Total Perangkat</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $assets->count() }}</p>
        </div>
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Deployed</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $assets->where('status', 'deployed')->count() }}</p>
        </div>
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-sky-700 uppercase tracking-wider">In Stock</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $assets->where('status', 'in_stock')->count() }}</p>
        </div>
        <div class="glass-bubble rounded-[24px] p-4">
            <p class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Maintenance / Faulty</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $assets->whereIn('status', ['maintenance', 'faulty'])->count() }}</p>
        </div>
    </div>

    <!-- Form Input Aset Jaringan -->
    <div class="glass-bubble rounded-[26px] p-5">
        <h3 class="text-sm font-extrabold text-slate-900 mb-3">Registrasi Perangkat Jaringan (CPE)</h3>

        <form method="POST" action="{{ route('assets.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Asset Tag</label>
                <input type="text" name="asset_tag" value="{{ old('asset_tag') }}" required placeholder="AST-ONT-001"
                       class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Perangkat</label>
                <select name="device_type" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                    <option value="ont">ONT</option>
                    <option value="router">Router</option>
                    <option value="switch">Switch</option>
                    <option value="access_point">Access Point</option>
                    <option value="olt">OLT</option>
                    <option value="cctv">CCTV</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Brand</label>
                <input type="text" name="brand" value="{{ old('brand') }}" required placeholder="Huawei / MikroTik / Cisco"
                       class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Model</label>
                <input type="text" name="model" value="{{ old('model') }}" required placeholder="HG8245H / RB4011"
                       class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Serial Number (SN)</label>
                <input type="text" name="serial_number" value="{{ old('serial_number') }}" required placeholder="SN-987654321"
                       class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">IP / MAC Address</label>
                <input type="text" name="ip_address" value="{{ old('ip_address') }}" placeholder="10.10.10.1"
                       class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Site</label>
                <select name="client_site_id" class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                    <option value="">-- Belum Terpasang / Warehouse --</option>
                    @foreach($sites as $site)
                        <option value="{{ $site->id }}">{{ $site->site_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                <select name="status" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                    <option value="in_stock">In Stock</option>
                    <option value="deployed">Deployed</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="faulty">Faulty</option>
                    <option value="retired">Retired</option>
                </select>
            </div>

            <div class="md:col-span-2 lg:col-span-4 flex justify-end pt-1">
                <button type="submit" class="btn-blue-bubble px-5 py-2.5 rounded-2xl text-white font-bold text-xs flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="hard-drive-plus" class="w-4 h-4"></i>
                    <span>Simpan Perangkat</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Aset -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <h3 class="text-sm font-extrabold text-slate-900 mb-3">Daftar Network Assets</h3>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[11px] font-extrabold uppercase tracking-wider text-sky-800/80">
                    <th class="py-3 px-3">Asset Tag & SN</th>
                    <th class="py-3 px-3">Perangkat</th>
                    <th class="py-3 px-3">IP / MAC</th>
                    <th class="py-3 px-3">Site</th>
                    <th class="py-3 px-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($assets as $asset)
                    <tr class="hover:bg-white/40 transition">
                        <td class="py-3 px-3">
                            <p class="font-extrabold text-sky-900">{{ $asset->asset_tag }}</p>
                            <p class="text-[11px] text-slate-600 font-semibold">SN: {{ $asset->serial_number }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-800">{{ strtoupper(str_replace('_', ' ', $asset->device_type)) }}</p>
                            <p class="text-[11px] text-slate-500">{{ $asset->brand }} {{ $asset->model }}</p>
                        </td>
                        <td class="py-3 px-3 font-semibold text-slate-700">
                            {{ $asset->ip_address ?? '-' }}
                        </td>
                        <td class="py-3 px-3 font-semibold text-slate-700">
                            {{ $asset->clientSite->site_name ?? 'Warehouse / Stock' }}
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-1 rounded-full bg-white/80 border border-sky-200 font-extrabold text-[11px] text-slate-800">
                                {{ strtoupper(str_replace('_', ' ', $asset->status)) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada data aset jaringan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection