<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — RH-NetOps</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background:
                radial-gradient(circle at 10% 10%, rgba(56, 189, 248, 0.32) 0%, transparent 45%),
                radial-gradient(circle at 90% 20%, rgba(29, 78, 216, 0.22) 0%, transparent 45%),
                radial-gradient(circle at 50% 100%, rgba(125, 211, 252, 0.35) 0%, transparent 55%),
                #eef6ff;
            min-height: 100vh;
        }

        .glass-bubble {
            background: linear-gradient(155deg, rgba(255, 255, 255, 0.72) 0%, rgba(224, 242, 254, 0.54) 100%);
            backdrop-filter: blur(22px) saturate(165%);
            -webkit-backdrop-filter: blur(22px) saturate(165%);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow:
                0 20px 45px -12px rgba(2, 132, 199, 0.2),
                inset 0 1px 1px rgba(255, 255, 255, 0.95);
        }

        .btn-blue-bubble {
            background: linear-gradient(135deg, #38bdf8 0%, #0284c7 55%, #1d4ed8 100%);
            box-shadow:
                0 12px 26px -6px rgba(2, 132, 199, 0.45),
                inset 0 1px 1px rgba(255, 255, 255, 0.6);
            transition: all 0.2s ease;
        }
        .btn-blue-bubble:hover {
            transform: translateY(-1px);
        }
        .btn-blue-bubble:active {
            transform: scale(0.97);
        }
    </style>
</head>
<body class="text-slate-800 antialiased flex items-center justify-center p-4">

    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-sky-400/30 blur-3xl"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 rounded-full bg-blue-500/25 blur-3xl"></div>
    </div>

    @php
        $rolesMeta = [
            'super_admin'    => ['label' => 'Super Admin', 'desc' => 'Akses penuh seluruh modul & pengaturan'],
            'noc_dispatcher' => ['label' => 'NOC Dispatcher', 'desc' => 'Dashboard, Tickets & SLA, Field Dispatch, Clients & Sites'],
            'technician'     => ['label' => 'Field Technician', 'desc' => 'Dashboard, Tickets & SLA, Field Dispatch, Network Assets'],
            'finance'        => ['label' => 'Finance & Cost', 'desc' => 'Dashboard, Tickets & SLA, Cost & BAST'],
            'manager'        => ['label' => 'Operations Manager', 'desc' => 'Dashboard, Tickets & SLA, Field Dispatch, Cost & BAST'],
        ];
        $selectedRole = old('role', 'technician');
    @endphp

    <div class="glass-bubble w-full max-w-lg rounded-[30px] p-7">
        <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl btn-blue-bubble flex items-center justify-center text-white font-extrabold text-sm">
                    RH
                </div>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-900 tracking-tight">Buat Akun RH-NetOps</h1>
                    <p class="text-[11px] font-bold text-sky-700">Pilih role sesuai tugas & hak akses modul</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 border border-sky-300/70 text-[11px] font-extrabold">
                Register
            </span>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-2xl bg-rose-500/15 border border-rose-300/80 px-4 py-3 text-xs font-semibold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input type="text"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="Contoh: Daud Regen Bawole"
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email</label>
                    <input type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="nama@rh-netops.local"
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Role Akun</label>
                    <select id="roleSelect"
                            name="role"
                            required
                            onchange="updateRoleHint(this.value)"
                            class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                        @foreach($rolesMeta as $roleKey => $meta)
                            <option value="{{ $roleKey }}" {{ $selectedRole === $roleKey ? 'selected' : '' }}>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Zona / Area</label>
                    <input type="text"
                           name="zone_area"
                           value="{{ old('zone_area', 'Bekasi & Jabodetabek') }}"
                           placeholder="Contoh: Bekasi & Jabodetabek"
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>
            </div>

            <div class="rounded-2xl bg-sky-500/10 border border-sky-200/80 px-3.5 py-2.5 text-[11px] text-sky-900">
                <span class="font-extrabold">Modul Role:</span>
                <span id="roleDescText" class="font-semibold">{{ $rolesMeta[$selectedRole]['desc'] }}</span>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">No. HP / WhatsApp (Opsional)</label>
                <input type="text"
                       name="phone"
                       value="{{ old('phone') }}"
                       placeholder="08xxxxxxxxxx"
                       class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Password (min. 8 karakter)</label>
                    <input type="password"
                           name="password"
                           required
                           placeholder="Minimal 8 karakter"
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Password</label>
                    <input type="password"
                           name="password_confirmation"
                           required
                           placeholder="Ulangi password"
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>
            </div>

            <button type="submit"
                    class="btn-blue-bubble w-full py-2.5 rounded-2xl text-white font-extrabold text-xs flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Daftar & Masuk RH-NetOps</span>
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-sky-200/70 text-center text-xs text-slate-600 font-medium">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-extrabold text-sky-700 hover:underline ml-1">
                Login di sini
            </a>
        </div>
    </div>

    <script>
        const roleDescriptions = @json(collect($rolesMeta)->map(fn($r) => $r['desc']));

        function updateRoleHint(roleKey) {
            const el = document.getElementById('roleDescText');
            if (el && roleDescriptions[roleKey]) {
                el.textContent = roleDescriptions[roleKey];
            }
        }

        lucide.createIcons();
    </script>
</body>
</html>