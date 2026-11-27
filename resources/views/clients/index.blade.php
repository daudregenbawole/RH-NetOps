@extends('layout.App')

@section('title', 'Clients & Sites')
@section('breadcrumb', 'Clients & Sites')
@section('page_title', 'Clients & Site Locations')

@section('content')
<div class="space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Form Tambah Client -->
        <div class="glass-bubble rounded-[26px] p-5">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3">Tambah Client Baru</h3>

            <form method="POST" action="{{ route('clients.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Client</label>
                    <input type="text" name="client_code" value="{{ old('client_code') }}" required placeholder="CLT-002"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Kontrak</label>
                    <select name="contract_type" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="managed_service">Managed Service</option>
                        <option value="project_based">Project Based</option>
                        <option value="on_demand">On Demand</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Klien</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" required placeholder="PT Nusantara Fiber Bekasi"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC</label>
                    <input type="text" name="pic_name" value="{{ old('pic_name') }}" required placeholder="Rina Wijaya"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WA PIC</label>
                    <input type="text" name="pic_phone" value="{{ old('pic_phone') }}" required placeholder="08123456789"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="sm:col-span-2 flex justify-end pt-1">
                    <button type="submit" class="btn-blue-bubble px-5 py-2 rounded-2xl text-white font-bold text-xs flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="building-2" class="w-4 h-4"></i>
                        <span>Simpan Client</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Form Tambah Site -->
        <div class="glass-bubble rounded-[26px] p-5">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3">Tambah Lokasi Site</h3>

            <form method="POST" action="{{ route('clients.sites.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Client</label>
                    <select name="client_id" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        <option value="">-- Pilih Client --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company_name }} ({{ $client->client_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Site</label>
                    <input type="text" name="site_code" value="{{ old('site_code') }}" required placeholder="SITE-CKR-01"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Site</label>
                    <input type="text" name="site_name" value="{{ old('site_name') }}" required placeholder="POP Cikarang Barat"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Area</label>
                    <input type="text" name="city" value="{{ old('city') }}" placeholder="Kab. Bekasi"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap</label>
                    <input type="text" name="address" value="{{ old('address') }}" required placeholder="Jl. Industri Utama, Cikarang"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="sm:col-span-2 flex justify-end pt-1">
                    <button type="submit" class="btn-blue-bubble px-5 py-2 rounded-2xl text-white font-bold text-xs flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="map-pin" class="w-4 h-4"></i>
                        <span>Simpan Site</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Client & Site -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <h3 class="text-sm font-extrabold text-slate-900 mb-3">Daftar Client & Site Terdaftar ({{ $clients->count() }} Client)</h3>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[11px] font-extrabold uppercase tracking-wider text-sky-800/80">
                    <th class="py-3 px-3">Kode & Perusahaan</th>
                    <th class="py-3 px-3">PIC & Kontak</th>
                    <th class="py-3 px-3">Kontrak</th>
                    <th class="py-3 px-3">Daftar Site</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($clients as $client)
                    <tr class="hover:bg-white/40 transition align-top">
                        <td class="py-3 px-3">
                            <p class="font-extrabold text-sky-900">{{ $client->client_code }}</p>
                            <p class="font-bold text-slate-800">{{ $client->company_name }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-800">{{ $client->pic_name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $client->pic_phone }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-500/15 text-sky-800 font-extrabold text-[11px]">
                                {{ str_replace('_', ' ', strtoupper($client->contract_type)) }}
                            </span>
                        </td>
                        <td class="py-3 px-3">
                            @if($client->sites && $client->sites->count())
                                <div class="space-y-1">
                                    @foreach($client->sites as $s)
                                        <div class="text-[11px] bg-white/70 rounded-xl px-2.5 py-1 border border-white">
                                            <span class="font-extrabold text-slate-800">{{ $s->site_name }}</span>
                                            <span class="text-slate-500">({{ $s->site_code }}) — {{ $s->address }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-400">Belum ada site</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada data client.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection