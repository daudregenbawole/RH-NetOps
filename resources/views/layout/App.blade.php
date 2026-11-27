<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — RH-NetOps</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        ocean: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background:
                radial-gradient(circle at 0% 0%, rgba(56, 189, 248, 0.24) 0%, transparent 45%),
                radial-gradient(circle at 95% 15%, rgba(37, 99, 235, 0.16) 0%, transparent 40%),
                radial-gradient(circle at 50% 100%, rgba(125, 211, 252, 0.25) 0%, transparent 50%),
                #eef6ff;
            min-height: 100vh;
        }

        .glass-bubble {
            background: linear-gradient(155deg, rgba(255, 255, 255, 0.66) 0%, rgba(224, 242, 254, 0.48) 100%);
            backdrop-filter: blur(20px) saturate(160%);
            -webkit-backdrop-filter: blur(20px) saturate(160%);
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow:
                0 14px 34px -10px rgba(2, 132, 199, 0.16),
                inset 0 1px 1px rgba(255, 255, 255, 0.95);
        }

        .sidebar-bubble {
            background: linear-gradient(165deg, rgba(255, 255, 255, 0.65) 0%, rgba(224, 242, 254, 0.48) 100%);
            backdrop-filter: blur(24px) saturate(165%);
            -webkit-backdrop-filter: blur(24px) saturate(165%);
            border: 1px solid rgba(255, 255, 255, 0.88);
            box-shadow:
                0 18px 40px -12px rgba(3, 105, 161, 0.16),
                inset 0 1px 2px rgba(255, 255, 255, 0.95);
        }

        .gemini-toggle-btn {
            transition: all 0.18s ease;
        }
        .gemini-toggle-btn:hover {
            background: rgba(14, 165, 233, 0.14);
            color: #0369a1;
        }
        .gemini-toggle-btn:active {
            transform: scale(0.94);
        }

        .bubble-nav {
            position: relative;
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
            border: 1px solid transparent;
        }
        .bubble-nav:hover {
            background: rgba(255, 255, 255, 0.72);
            border-color: rgba(186, 230, 253, 0.85);
            box-shadow: 0 6px 18px -6px rgba(14, 165, 233, 0.22);
            transform: translateX(2px);
        }
        .bubble-nav:active {
            transform: scale(0.96);
        }

        .bubble-nav-active {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.24) 0%, rgba(56, 189, 248, 0.14) 100%);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(125, 211, 252, 0.9);
            box-shadow:
                0 8px 22px -6px rgba(2, 132, 199, 0.28),
                inset 0 1px 1px rgba(255, 255, 255, 0.9);
            color: #0369a1;
        }

        .btn-blue-bubble {
            background: linear-gradient(135deg, #38bdf8 0%, #0284c7 55%, #1d4ed8 100%);
            box-shadow:
                0 10px 24px -6px rgba(2, 132, 199, 0.45),
                inset 0 1px 1px rgba(255, 255, 255, 0.55);
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .btn-blue-bubble:hover {
            transform: translateY(-1.5px);
            box-shadow:
                0 14px 28px -6px rgba(29, 78, 216, 0.5),
                inset 0 1px 1px rgba(255, 255, 255, 0.7);
        }
        .btn-blue-bubble:active {
            transform: scale(0.96);
        }
    </style>
</head>
@php
    $activeUser = auth()->user();
    $userName = $activeUser->name ?? 'Daud Regen Bawole';
    $userRoleKey = $activeUser->role
        ?? (($activeUser && method_exists($activeUser, 'getRoleNames')) ? ($activeUser->getRoleNames()->first() ?? 'technician') : 'technician');
    $userZone = $activeUser->zone_area ?? 'Bekasi & Jabodetabek';

    $roleLabels = [
        'super_admin'    => 'Super Admin',
        'noc_dispatcher' => 'NOC Dispatcher',
        'technician'     => 'Field Technician',
        'finance'        => 'Finance & Cost',
        'manager'        => 'Operations Manager',
    ];
    $userRoleLabel = $roleLabels[$userRoleKey] ?? ucfirst(str_replace('_', ' ', $userRoleKey));

    $avatarUrl = ($activeUser && isset($activeUser->avatar_url))
        ? $activeUser->avatar_url
        : 'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=0284c7&color=ffffff&bold=true';
@endphp
<body class="text-slate-800 antialiased selection:bg-sky-200 selection:text-sky-900"
      x-data="{
          sidebarOpen: true,
          profileModalOpen: false,
          previewAvatar: @js($avatarUrl),
          selectedPreset: '',
          pressedNav: null,
          toastShow: {{ session('success') || $errors->any() ? 'true' : 'false' }},
          toastType: '{{ $errors->any() ? 'error' : 'success' }}',
          toastTitle: @js($errors->any() ? 'Periksa Input' : 'Berhasil'),
          toastMessage: @js($errors->any() ? $errors->first() : (session('success') ?? '')),
          init() {
              if (this.toastShow) {
                  setTimeout(() => { this.toastShow = false }, 4000);
              }
          },
          handleFileChange(event) {
              const file = event.target.files[0];
              if (file) {
                  this.selectedPreset = '';
                  this.previewAvatar = URL.createObjectURL(file);
              }
          },
          choosePreset(url) {
              this.selectedPreset = url;
              this.previewAvatar = url;
              if (this.$refs.avatarInput) {
                  this.$refs.avatarInput.value = '';
              }
          }
      }">

    <!-- Dekorasi Cahaya Biru di Background -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="absolute -top-28 -left-24 w-[440px] h-[440px] rounded-full bg-sky-400/30 blur-3xl"></div>
        <div class="absolute top-1/4 -right-24 w-[420px] h-[420px] rounded-full bg-blue-500/25 blur-3xl"></div>
        <div class="absolute -bottom-28 left-1/3 w-[480px] h-[480px] rounded-full bg-cyan-300/30 blur-3xl"></div>
    </div>

    <!-- Floating Glass Toast Notification -->
    <div x-show="toastShow"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
         style="display: none;"
         class="fixed bottom-6 right-6 z-50 glass-bubble rounded-full px-5 py-3.5 flex items-center gap-3 max-w-sm border-sky-200">
        <div :class="toastType === 'error' ? 'from-rose-500 to-red-600' : 'from-sky-400 to-blue-600'"
             class="w-9 h-9 rounded-full bg-gradient-to-br flex items-center justify-center text-white shadow-md shrink-0">
            <i :data-lucide="toastType === 'error' ? 'alert-circle' : 'check'" class="w-4 h-4"></i>
        </div>
        <div class="pr-2">
            <p class="text-xs font-extrabold text-slate-900" x-text="toastTitle"></p>
            <p class="text-[11px] text-slate-600 leading-snug" x-text="toastMessage"></p>
        </div>
    </div>

    <div class="flex min-h-screen p-3 md:p-4 gap-4">

        <!-- SIDEBAR ALA GEMINI -->
        <aside x-show="sidebarOpen"
               x-transition:enter="transition ease-out duration-250"
               x-transition:enter-start="opacity-0 -translate-x-4"
               x-transition:enter-end="opacity-100 translate-x-0"
               x-transition:leave="transition ease-in duration-200"
               x-transition:leave-start="opacity-100 translate-x-0"
               x-transition:leave-end="opacity-0 -translate-x-4"
               class="sidebar-bubble w-64 rounded-[28px] p-3.5 flex flex-col justify-between shrink-0 sticky top-4 h-[calc(100vh-2rem)]">

            <div class="space-y-4">
                <!-- Baris Atas: Tombol Menu (Tutup sidebar) + Brand RH-NetOps -->
                <div class="flex items-center justify-between px-1 pt-0.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="relative group">
                            <button type="button"
                                    @click="sidebarOpen = false"
                                    aria-label="Tutup sidebar"
                                    class="gemini-toggle-btn w-9 h-9 rounded-full text-slate-700 flex items-center justify-center cursor-pointer">
                                <i data-lucide="menu" class="w-5 h-5"></i>
                            </button>
                            <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute left-1/2 -translate-x-1/2 -bottom-9 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-white shadow-md z-30">
                                Tutup sidebar
                            </span>
                        </div>

                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-xl btn-blue-bubble flex items-center justify-center text-white font-extrabold text-[11px] shrink-0">
                                RH
                            </div>
                            <span class="font-extrabold text-sm text-slate-900 tracking-tight truncate">RH-NetOps</span>
                        </a>
                    </div>
                </div>

                <!-- Daftar Menu Bubble (Disembunyikan Otomatis Jika Bukan Hak Role) -->
                <nav class="space-y-1.5">
                    <div class="px-2.5 pb-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-sky-700/65">Workspace</span>
                    </div>

                    @php
                        $allRoles = ['super_admin', 'noc_dispatcher', 'technician', 'finance', 'manager'];

                        $menus = [
                            [
                                'route'  => 'dashboard',
                                'key'    => 'dashboard',
                                'active' => request()->routeIs('dashboard'),
                                'label'  => 'Dashboard',
                                'icon'   => 'layout-grid',
                                'badge'  => null,
                                'roles'  => $allRoles,
                            ],
                            [
                                'route'  => 'tickets.index',
                                'key'    => 'tickets',
                                'active' => request()->routeIs('tickets.*'),
                                'label'  => 'Tickets & SLA',
                                'icon'   => 'life-buoy',
                                'badge'  => $stats['active_tickets'] ?? null,
                                'roles'  => $allRoles,
                            ],
                            [
                                'route'  => 'dispatch.index',
                                'key'    => 'dispatch',
                                'active' => request()->routeIs('dispatch.*'),
                                'label'  => 'Field Dispatch',
                                'icon'   => 'navigation',
                                'badge'  => null,
                                'roles'  => ['super_admin', 'noc_dispatcher', 'technician', 'manager'],
                            ],
                            [
                                'route'  => 'assets.index',
                                'key'    => 'assets',
                                'active' => request()->routeIs('assets.*'),
                                'label'  => 'Network Assets',
                                'icon'   => 'server',
                                'badge'  => null,
                                'roles'  => ['super_admin', 'noc_dispatcher', 'technician'],
                            ],
                            [
                                'route'  => 'clients.index',
                                'key'    => 'clients',
                                'active' => request()->routeIs('clients.*'),
                                'label'  => 'Clients & Sites',
                                'icon'   => 'building-2',
                                'badge'  => null,
                                'roles'  => ['super_admin', 'noc_dispatcher'],
                            ],
                            [
                                'route'  => 'costs.index',
                                'key'    => 'costs',
                                'active' => request()->routeIs('costs.*'),
                                'label'  => 'Cost & BAST',
                                'icon'   => 'wallet',
                                'badge'  => null,
                                'roles'  => ['super_admin', 'finance', 'manager'],
                            ],
                            [
                                'route'  => 'accounts.index',
                                'key'    => 'accounts',
                                'active' => request()->routeIs('accounts.*'),
                                'label'  => 'Account Access',
                                'icon'   => 'shield-check',
                                'badge'  => null,
                                'roles'  => ['super_admin'],
                            ],
                        ];
                    @endphp

                    @foreach($menus as $menu)
                        @if(in_array($userRoleKey, $menu['roles']))
                            <a href="{{ route($menu['route']) }}"
                               @mousedown="pressedNav = '{{ $menu['key'] }}'"
                               @mouseup="setTimeout(() => pressedNav = null, 250)"
                               @mouseleave="pressedNav = null"
                               class="bubble-nav px-2.5 py-2 justify-between rounded-2xl flex items-center text-[13px] {{ $menu['active'] ? 'bubble-nav-active font-bold' : 'text-slate-600 font-semibold' }}"
                               :style="pressedNav === '{{ $menu['key'] }}' ? 'background: rgba(56, 189, 248, 0.28); border-color: rgba(255,255,255,0.95); transform: scale(0.96);' : ''">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-all {{ $menu['active'] ? 'bg-sky-500 text-white shadow-sm shadow-sky-500/40' : 'bg-sky-500/10 text-sky-700 border border-sky-200/70' }}">
                                        <i data-lucide="{{ $menu['icon'] }}" class="w-4 h-4"></i>
                                    </span>
                                    <span class="truncate">{{ $menu['label'] }}</span>
                                </div>

                                @if($menu['badge'])
                                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 border border-sky-300/60">
                                        {{ $menu['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>

            <!-- Profil User -->
            <div class="pt-2.5 border-t border-sky-200/70">
                <button type="button"
                        @click="profileModalOpen = true"
                        title="Klik untuk edit nama, foto profil & lihat role"
                        class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-2xl bg-sky-500/10 hover:bg-sky-500/20 border border-sky-200/80 transition active:scale-95 cursor-pointer text-left group">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $userName }}"
                             class="w-9 h-9 rounded-full shrink-0 object-cover ring-2 ring-sky-400/70">
                        <div class="min-w-0 leading-tight">
                            <p class="text-xs font-extrabold text-slate-900 truncate">{{ $userName }}</p>
                            <p class="text-[10px] font-bold text-sky-700 truncate">{{ $userRoleLabel }}</p>
                        </div>
                    </div>
                    <span class="w-7 h-7 rounded-full bg-white/70 text-sky-700 flex items-center justify-center shrink-0 group-hover:bg-sky-500 group-hover:text-white transition">
                        <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
                    </span>
                </button>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="flex-1 flex flex-col gap-4 min-w-0">

            <!-- Topbar Glass Bubble -->
            <header class="glass-bubble rounded-[24px] px-4 md:px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Tombol Buka Sidebar Saat Tertutup -->
                    <div x-show="!sidebarOpen" x-transition.opacity class="relative group shrink-0">
                        <button type="button"
                                @click="sidebarOpen = true"
                                aria-label="Buka sidebar"
                                class="gemini-toggle-btn w-9 h-9 rounded-full bg-sky-500/15 hover:bg-sky-500/25 text-sky-700 border border-sky-300/75 flex items-center justify-center cursor-pointer">
                            <i data-lucide="menu" class="w-5 h-5"></i>
                        </button>
                        <span class="pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-150 absolute left-1/2 -translate-x-1/2 -bottom-9 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-white shadow-md z-30">
                            Buka sidebar
                        </span>
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-sky-600">
                            <span>RH-NetOps</span>
                            <span>/</span>
                            <span>@yield('breadcrumb', 'Dashboard')</span>
                        </div>
                        <h2 class="text-base md:text-lg font-extrabold text-slate-900 tracking-tight truncate">
                            @yield('page_title', 'Network Operations Overview')
                        </h2>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="hidden md:flex items-center gap-2 bg-sky-500/10 border border-sky-200/80 rounded-full px-3.5 py-1.5 text-xs text-slate-600 focus-within:ring-2 focus-within:ring-sky-400/50 transition">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-sky-700"></i>
                        <input type="text" placeholder="Cari tiket, SN, klien..." class="bg-transparent outline-none text-slate-800 placeholder-slate-500 w-44 lg:w-56 font-medium">
                    </div>

                    @yield('header_actions')

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rose-500/10 hover:bg-rose-500/20 text-rose-700 border border-rose-200/80 text-xs font-bold transition active:scale-95 cursor-pointer">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Konten Utama -->
            <main class="flex-1 min-w-0">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- MODAL CUSTOMIZE PROFILE & AVATAR (ROLE TERKUNCI) -->
    <div x-show="profileModalOpen"
         x-transition.opacity
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/30 backdrop-blur-sm">

        <div @click.away="profileModalOpen = false"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-90 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="glass-bubble w-full max-w-md rounded-[28px] p-6 shadow-2xl border-white">

            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl btn-blue-bubble text-white flex items-center justify-center">
                        <i data-lucide="user-cog" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-slate-900">Profile & Avatar</h3>
                        <p class="text-xs text-slate-500">Ubah nama, zona & foto profil Anda</p>
                    </div>
                </div>
                <button type="button" @click="profileModalOpen = false" class="w-8 h-8 rounded-full bg-white/75 hover:bg-white text-slate-500 flex items-center justify-center cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="preset_avatar" :value="selectedPreset">

                <!-- Preview Foto + Upload File -->
                <div class="flex items-center gap-4 p-3.5 rounded-2xl bg-white/65 border border-white">
                    <img :src="previewAvatar"
                         alt="Preview Avatar"
                         class="w-16 h-16 rounded-full object-cover ring-4 ring-sky-400/30 shrink-0">

                    <div class="space-y-1.5 min-w-0 flex-1">
                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-500/15 hover:bg-sky-500/25 text-sky-700 font-bold text-xs cursor-pointer transition">
                            <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                            <span>Upload Foto Baru</span>
                            <input type="file"
                                   x-ref="avatarInput"
                                   name="avatar"
                                   accept="image/png,image/jpeg,image/webp"
                                   @change="handleFileChange($event)"
                                   class="hidden">
                        </label>
                        <p class="text-[11px] text-slate-500">JPG, PNG, WEBP maks. 2MB atau pilih preset:</p>

                        @php
                            $presets = [
                                'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=0284c7&color=fff&bold=true',
                                'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=2563eb&color=fff&bold=true',
                                'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=0891b2&color=fff&bold=true',
                                'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=4f46e5&color=fff&bold=true',
                                'https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=0f172a&color=38bdf8&bold=true',
                            ];
                        @endphp
                        <div class="flex items-center gap-1.5 pt-0.5">
                            @foreach($presets as $presetUrl)
                                <button type="button"
                                        @click="choosePreset('{{ $presetUrl }}')"
                                        class="w-6 h-6 rounded-full overflow-hidden ring-2 ring-white hover:ring-sky-400 transition cursor-pointer">
                                    <img src="{{ $presetUrl }}" alt="Preset" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Input Nama -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Tampilan</label>
                    <input type="text"
                           name="name"
                           value="{{ $userName }}"
                           required
                           placeholder="Masukkan nama Anda..."
                           class="w-full rounded-2xl bg-white/80 border border-white px-4 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                </div>

                <!-- Role Terkunci & Zona -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Role Akun (Terkunci)</label>
                        <div class="w-full rounded-2xl bg-slate-200/75 border border-white/80 px-3.5 py-2.5 text-xs font-bold text-slate-600 flex items-center justify-between select-none">
                            <span class="truncate">{{ $userRoleLabel }}</span>
                            <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Zona / Area</label>
                        <input type="text"
                               name="zone_area"
                               value="{{ $userZone }}"
                               placeholder="Contoh: Bekasi & Jabodetabek"
                               class="w-full rounded-2xl bg-white/80 border border-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 outline-none focus:ring-2 focus:ring-sky-400">
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 cursor-pointer">
                        <input type="checkbox" name="remove_avatar" value="1" class="rounded text-sky-600 focus:ring-sky-400">
                        <span>Reset ke inisial</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="profileModalOpen = false"
                                class="px-4 py-2 rounded-2xl bg-white/75 hover:bg-white text-slate-600 font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="btn-blue-bubble px-5 py-2 rounded-2xl text-white font-bold text-xs flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Simpan Profil</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>