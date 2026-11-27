@extends('layout.App')

@section('title', 'Account Access')
@section('breadcrumb', 'Account Access')
@section('page_title', 'User & Login Monitoring (Super Admin)')

@section('content')
@php
    $currentRole = auth()->user()->role ?? 'technician';
    $isSuperAdmin = ($currentRole === 'super_admin');
    $canToggleActive = in_array($currentRole, ['super_admin', 'manager'], true);

    $roleLabels = [
        'super_admin'    => 'Super Admin',
        'noc_dispatcher' => 'NOC Dispatcher',
        'technician'     => 'Technician',
        'finance'        => 'Finance',
        'manager'        => 'Manager',
    ];

    $openCreatePanel = $errors->has('name')
        || $errors->has('email')
        || $errors->has('password')
        || $errors->has('role')
        || $errors->has('phone')
        || $errors->has('zone_area');
@endphp

<div x-data="{ showCreate: {{ $openCreatePanel ? 'true' : 'false' }} }" class="space-y-4">
    @unless($isSuperAdmin)
        <div class="glass-bubble rounded-[22px] px-4 py-3 border border-amber-200/80 bg-amber-50/50">
            <p class="text-xs font-bold text-amber-900">
                Mode Manager: Anda dapat mengaktifkan atau menonaktifkan akun (misalnya untuk staf/teknisi cuti). Buat akun baru, ubah role, dan hapus akun hanya untuk Super Admin.
            </p>
        </div>
    @endunless

    <!-- Panel Buat Akun Baru (Khusus Super Admin, Toggle via Tombol + Buat Akun Baru) -->
    @if($isSuperAdmin)
        <div x-show="showCreate"
             x-transition
             style="{{ $openCreatePanel ? '' : 'display: none;' }}"
             class="glass-bubble rounded-[26px] p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Buat Akun Pengguna Baru</h3>
                    <p class="text-xs text-slate-500">Tambah akun baru tanpa mengganti sesi login aktif.</p>
                </div>
                <button type="button"
                        @click="showCreate = false"
                        class="px-3 py-1 rounded-full bg-white/80 hover:bg-white border border-sky-200 text-xs font-bold text-slate-700 cursor-pointer">
                    Tutup
                </button>
            </div>

            <form method="POST" action="{{ route('accounts.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="Nama staf / teknisi"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email Login</label>
                    <input type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="nama@rh-netops.local"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Role Akses</label>
                    <select name="role" required class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        @foreach($roleLabels as $rKey => $rLabel)
                            <option value="{{ $rKey }}" {{ old('role') === $rKey ? 'selected' : '' }}>
                                {{ $rLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp</label>
                    <input type="text"
                           name="phone"
                           value="{{ old('phone') }}"
                           placeholder="08xxxxxxxxxx"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Zona Area</label>
                    <input type="text"
                           name="zone_area"
                           value="{{ old('zone_area', 'Bekasi & Jabodetabek') }}"
                           placeholder="Bekasi & Jabodetabek"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="md:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Awal (Min. 8 Karakter)</label>
                    <input type="password"
                           name="password"
                           required
                           minlength="8"
                           placeholder="Minimal 8 karakter"
                           class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div class="flex items-end">
                    <button type="submit"
                            class="btn-blue-bubble w-full py-2.5 px-4 rounded-2xl text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                        <span>Simpan Akun</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Card Utama Daftar Akun & Aktivitas Login -->
    <div class="glass-bubble rounded-[26px] p-5 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Daftar Akun & Aktivitas Login</h3>
                <p class="text-xs text-slate-500">Kelola role pengguna, status aktif akun, dan tambah akun baru tanpa mengganti sesi login aktif.</p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3.5 py-1.5 rounded-full bg-white/85 border border-sky-200 text-xs font-extrabold text-sky-900 tabular-nums">
                    Total: {{ $users->count() }} Akun
                </span>

                @if($isSuperAdmin)
                    <button type="button"
                            @click="showCreate = !showCreate"
                            class="btn-blue-bubble px-4 py-1.5 rounded-full text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                        <span>Buat Akun Baru</span>
                    </button>
                @endif
            </div>
        </div>

        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-sky-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                    <th class="py-3 px-3">User</th>
                    <th class="py-3 px-3">Email & Zona</th>
                    <th class="py-3 px-3">Role</th>
                    <th class="py-3 px-3">Login Terakhir</th>
                    <th class="py-3 px-3">Status</th>
                    <th class="py-3 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sky-100/80">
                @forelse($users as $u)
                    @php
                        $isSelf = ((int) auth()->id() === (int) $u->id);
                        $isActive = (bool) ($u->is_active ?? true);
                        $uRole = $u->role ?? 'technician';

                        $words = preg_split('/\s+/', trim((string) ($u->name ?? 'U')));
                        $initials = strtoupper(
                            substr($words[0] ?? 'U', 0, 1) .
                            (isset($words[1]) ? substr($words[1], 0, 1) : '')
                        );
                    @endphp
                    <tr class="hover:bg-white/45 transition {{ ! $isActive ? 'bg-slate-100/60 opacity-75' : '' }}">
                        <td class="py-3 px-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-full bg-sky-500/15 text-sky-900 font-extrabold text-[11px] flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </span>
                                <div>
                                    <p class="font-extrabold text-slate-900">{{ $u->name }}</p>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tabular-nums">
                                        {{ $u->employee_code ?? 'EMP-USER' }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <td class="py-3 px-3">
                            <p class="font-bold text-slate-700">{{ $u->email }}</p>
                            <p class="text-[11px] text-slate-500">{{ $u->zone_area ?? 'Bekasi & Jabodetabek' }}</p>
                        </td>

                        <td class="py-3 px-3">
                            @if($isSuperAdmin && ! $isSelf)
                                <form method="POST" action="{{ route('accounts.role', $u->id) }}" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role"
                                            onchange="this.form.submit()"
                                            class="rounded-xl bg-white/90 border border-sky-200 px-3 py-1.5 text-[11px] font-bold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400 cursor-pointer">
                                        @foreach($roleLabels as $rKey => $rLabel)
                                            <option value="{{ $rKey }}" {{ $uRole === $rKey ? 'selected' : '' }}>
                                                {{ $rLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <span class="px-3 py-1 rounded-xl bg-white/80 border border-sky-200 text-[11px] font-bold text-slate-800 inline-block">
                                    {{ $roleLabels[$uRole] ?? ucfirst(str_replace('_', ' ', $uRole)) }}
                                </span>
                            @endif
                        </td>

                        <td class="py-3 px-3 text-[11px] text-slate-500 tabular-nums whitespace-nowrap">
                            @if(!empty($u->last_login_at))
                                {{ \Illuminate\Support\Carbon::parse($u->last_login_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                            @else
                                Belum pernah login
                            @endif
                        </td>

                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($isActive)
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-700 text-[11px] font-extrabold">
                                    Aktif
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-800 text-[11px] font-extrabold">
                                    Nonaktif
                                </span>
                            @endif
                        </td>

                        <td class="py-3 px-3 text-right whitespace-nowrap">
                            @if($isSelf)
                                <span class="px-3 py-1 rounded-xl bg-sky-500/10 text-sky-700 text-[11px] font-bold">
                                    Sesi Aktif
                                </span>
                            @else
                                <div class="inline-flex items-center gap-1.5">
                                    @if($canToggleActive)
                                        <form method="POST" action="{{ route('accounts.toggle', $u->id) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-3 py-1 rounded-xl bg-white/85 hover:bg-white border border-sky-200 text-slate-800 text-[11px] font-bold cursor-pointer">
                                                {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($isSuperAdmin)
                                        <form method="POST"
                                              action="{{ route('accounts.destroy', $u->id) }}"
                                              onsubmit="return confirm('Yakin ingin menghapus akun {{ addslashes($u->name) }} ({{ $u->email }})?');"
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-800 border border-rose-200 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500 font-semibold">
                            Belum ada data akun pengguna.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection