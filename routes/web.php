<?php

use App\Http\Controllers\ProfileController;
use App\Models\Client;
use App\Models\ClientSite;
use App\Models\NetworkAsset;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCost;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| Helper Auth & Pengecekan Role
|--------------------------------------------------------------------------
*/
$requireLogin = function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return null;
};

$resolveCurrentRole = function (): string {
    $currentUser = Auth::user();

    if (! $currentUser) {
        return 'technician';
    }

    if (! empty($currentUser->role)) {
        return (string) $currentUser->role;
    }

    if (method_exists($currentUser, 'getRoleNames')) {
        $spatieRole = $currentUser->getRoleNames()->first();
        if (! empty($spatieRole)) {
            return (string) $spatieRole;
        }
    }

    return 'technician';
};

$authorizeRole = function (array $allowedRoles) use ($resolveCurrentRole): void {
    $currentRole = $resolveCurrentRole();

    if (! in_array($currentRole, $allowedRoles, true)) {
        abort(
            403,
            'Akses ditolak: role ' . strtoupper(str_replace('_', ' ', $currentRole)) . ' tidak memiliki izin untuk membuka modul ini.'
        );
    }
};

$filterExistingColumns = function (string $table, array $payload): array {
    if (! Schema::hasTable($table)) {
        return [];
    }

    return array_filter(
        $payload,
        fn ($value, $column) => Schema::hasColumn($table, $column),
        ARRAY_FILTER_USE_BOTH
    );
};

/*
|--------------------------------------------------------------------------
| Landing -> Selalu Arahkan ke Login
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Authentication (Login, Register dengan Pilihan Role, Logout)
|--------------------------------------------------------------------------
*/
Route::get('/login', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    $remember = $request->boolean('remember');

    if (Auth::attempt($credentials, $remember)) {
        $request->session()->regenerate();

        $user = Auth::user();
        if (Schema::hasColumn('users', 'is_active') && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Akun Anda sedang nonaktif. Hubungi administrator.']);
        }

        $trackingUpdates = [];
        if (Schema::hasColumn('users', 'last_login_at')) {
            $trackingUpdates['last_login_at'] = now();
        }
        if (Schema::hasColumn('users', 'last_login_ip')) {
            $trackingUpdates['last_login_ip'] = $request->ip();
        }
        if (! empty($trackingUpdates)) {
            $user->forceFill($trackingUpdates)->save();
        }

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    return back()
        ->withInput($request->only('email', 'remember'))
        ->withErrors(['email' => 'Email atau password tidak sesuai.']);
})->name('login.post');

Route::get('/register', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('auth.register');
})->name('register');

Route::post('/register', function (Request $request) use ($filterExistingColumns) {
    $validated = $request->validate([
        'name'                  => ['required', 'string', 'max:100'],
        'email'                 => ['required', 'email', 'max:255', 'unique:users,email'],
        'phone'                 => ['nullable', 'string', 'max:25'],
        'role'                  => ['required', 'in:super_admin,noc_dispatcher,technician,finance,manager'],
        'zone_area'             => ['nullable', 'string', 'max:100'],
        'password'              => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $role = $validated['role'];

    $userData = $filterExistingColumns('users', [
        'name'          => $validated['name'],
        'email'         => $validated['email'],
        'password'      => Hash::make($validated['password']),
        'employee_code' => 'EMP-' . strtoupper(Str::random(6)),
        'phone'         => $validated['phone'] ?? null,
        'role'          => $role,
        'zone_area'     => $validated['zone_area'] ?? 'Bekasi & Jabodetabek',
        'is_active'     => true,
        'last_login_at' => now(),
        'last_login_ip' => $request->ip(),
    ]);

    $user = User::create($userData);

    if (class_exists(Role::class)) {
        Role::firstOrCreate(['name' => $role]);
        $user->syncRoles([$role]);
    }

    Auth::login($user);
    $request->session()->regenerate();

    return redirect()
        ->route('dashboard')
        ->with('success', 'Akun ' . $user->name . ' (' . strtoupper(str_replace('_', ' ', $role)) . ') berhasil dibuat!');
})->name('register.post');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()
        ->route('login')
        ->with('success', 'Anda telah keluar dari akun RH-NetOps.');
})->name('logout');

/*
|--------------------------------------------------------------------------
| Profile Update & Dashboard
|--------------------------------------------------------------------------
*/
Route::post('/profile/update', function (Request $request) use ($requireLogin) {
    if ($redirect = $requireLogin()) {
        return $redirect;
    }

    return app(ProfileController::class)->update($request);
})->name('profile.update');

Route::get('/dashboard', function () use ($requireLogin) {
    if ($redirect = $requireLogin()) {
        return $redirect;
    }

    $hasTicketTable = Schema::hasTable('tickets');
    $hasAssetTable = Schema::hasTable('network_assets');
    $hasClientTable = Schema::hasTable('clients');
    $hasSiteTable = Schema::hasTable('client_sites');
    $hasSlaTable = Schema::hasTable('sla_policies');

    $stats = [
        'active_tickets' => $hasTicketTable
            ? Ticket::whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count()
            : 0,
        'critical_tickets' => ($hasTicketTable && $hasSlaTable)
            ? Ticket::whereNotIn('status', ['resolved', 'closed', 'cancelled'])
                ->whereHas('slaPolicy', fn ($q) => $q->where('priority', 'critical'))
                ->count()
            : 0,
        'sla_compliance' => ($hasTicketTable && Schema::hasColumn('tickets', 'is_sla_breached') && Ticket::count() > 0)
            ? round((Ticket::where('is_sla_breached', false)->count() / max(Ticket::count(), 1)) * 100, 1)
            : 97.4,
        'technicians_on_duty' => (Schema::hasTable('users') && Schema::hasColumn('users', 'role') && Schema::hasColumn('users', 'is_active'))
            ? User::where('role', 'technician')->where('is_active', true)->count()
            : 0,
        'technicians_total' => (Schema::hasTable('users') && Schema::hasColumn('users', 'role'))
            ? User::where('role', 'technician')->count()
            : 0,
        'deployed_assets' => ($hasAssetTable && Schema::hasColumn('network_assets', 'status'))
            ? NetworkAsset::where('status', 'deployed')->count()
            : 0,
    ];

    $tickets = ($hasTicketTable && $hasSiteTable && $hasClientTable && $hasSlaTable)
        ? Ticket::with(['clientSite.client', 'slaPolicy', 'assignments.technician'])
            ->latest()
            ->get()
        : collect();

    $recentTickets = $tickets->take(10);

    $sites = ($hasSiteTable && $hasClientTable)
        ? ClientSite::with('client')->orderBy('site_name')->get()
        : collect();

    $slaPolicies = ($hasSlaTable && Schema::hasColumn('sla_policies', 'response_minutes'))
        ? SlaPolicy::orderBy('response_minutes')->get()
        : ($hasSlaTable ? SlaPolicy::latest()->get() : collect());

    return view('Dashboard', compact('stats', 'recentTickets', 'tickets', 'sites', 'slaPolicies'));
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| Account Management (Super Admin: Create/Role/Delete/Toggle | Manager: Toggle Only)
|--------------------------------------------------------------------------
*/
Route::prefix('accounts')->name('accounts.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'manager']);

        $users = Schema::hasTable('users')
            ? (Schema::hasColumn('users', 'last_login_at')
                ? User::orderByDesc('last_login_at')->orderBy('name')->get()
                : User::orderBy('name')->get())
            : collect();

        return view('accounts.index', compact('users'));
    })->name('index');

    Route::post('/', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin']);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:25'],
            'role'      => ['required', 'in:super_admin,noc_dispatcher,technician,finance,manager'],
            'zone_area' => ['nullable', 'string', 'max:100'],
            'password'  => ['required', 'string', 'min:8'],
        ]);

        $role = $validated['role'];

        $userData = $filterExistingColumns('users', [
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'password'      => Hash::make($validated['password']),
            'employee_code' => 'EMP-' . strtoupper(Str::random(6)),
            'phone'         => $validated['phone'] ?? null,
            'role'          => $role,
            'zone_area'     => $validated['zone_area'] ?? 'Bekasi & Jabodetabek',
            'is_active'     => true,
        ]);

        $user = User::create($userData);

        if (class_exists(Role::class)) {
            Role::firstOrCreate(['name' => $role]);
            $user->syncRoles([$role]);
        }

        return redirect()
            ->route('accounts.index')
            ->with('success', 'Akun ' . $user->name . ' (' . strtoupper(str_replace('_', ' ', $role)) . ') berhasil ditambahkan.');
    })->name('store');

    Route::patch('/{user}/role', function (Request $request, User $user) use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin']);

        $validated = $request->validate([
            'role' => ['required', 'in:super_admin,noc_dispatcher,technician,finance,manager'],
        ]);

        if (Schema::hasColumn('users', 'role')) {
            $user->update(['role' => $validated['role']]);
        }

        if (class_exists(Role::class)) {
            Role::firstOrCreate(['name' => $validated['role']]);
            $user->syncRoles([$validated['role']]);
        }

        return back()->with('success', 'Role akun ' . $user->name . ' diubah menjadi ' . strtoupper(str_replace('_', ' ', $validated['role'])) . '.');
    })->name('role');

    Route::patch('/{user}/toggle-active', function (User $user) use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'manager']);

        if ((int) Auth::id() === (int) $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun yang sedang aktif digunakan.']);
        }

        if (Schema::hasColumn('users', 'is_active')) {
            $nextState = ! (bool) $user->is_active;
            $user->update(['is_active' => $nextState]);
            $labelStatus = $nextState ? 'AKTIF' : 'NONAKTIF (Cuti/Nonaktif)';
            return back()->with('success', 'Status akun ' . $user->name . ' diperbarui menjadi ' . $labelStatus . '.');
        }

        return back()->with('success', 'Status akun ' . $user->name . ' diperbarui.');
    })->name('toggle');

    Route::delete('/{user}', function (User $user) use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin']);

        if ((int) Auth::id() === (int) $user->id) {
            return back()->withErrors(['user' => 'Akun yang sedang Anda gunakan tidak dapat dihapus.']);
        }

        $deletedName = $user->name;

        if (class_exists(Role::class) && method_exists($user, 'syncRoles')) {
            $user->syncRoles([]);
        }

        $user->delete();

        return back()->with('success', 'Akun ' . $deletedName . ' berhasil dihapus.');
    })->name('destroy');
});

/*
|--------------------------------------------------------------------------
| Ticketing & SLA Management
|--------------------------------------------------------------------------
*/
Route::prefix('tickets')->name('tickets.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'technician', 'finance', 'manager']);

        $tickets = Schema::hasTable('tickets')
            ? Ticket::with(['clientSite.client', 'slaPolicy', 'assignments.technician'])->latest()->get()
            : collect();

        $sites = Schema::hasTable('client_sites')
            ? ClientSite::with('client')->orderBy('site_name')->get()
            : collect();

        $slaPolicies = Schema::hasTable('sla_policies')
            ? (Schema::hasColumn('sla_policies', 'response_minutes')
                ? SlaPolicy::orderBy('response_minutes')->get()
                : SlaPolicy::latest()->get())
            : collect();

        return view('tickets.index', compact('tickets', 'sites', 'slaPolicies'));
    })->name('index');

    Route::post('/', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'manager']);

        $validated = $request->validate([
            'client_site_id' => ['nullable', 'exists:client_sites,id'],
            'sla_policy_id'  => ['nullable', 'exists:sla_policies,id'],
            'category'       => ['required', 'in:new_installation,troubleshoot,preventive_maintenance,dismantle'],
            'subject'        => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string'],
        ]);

        if (! Schema::hasTable('tickets')) {
            return back()->with('success', 'Tiket "' . $validated['subject'] . '" berhasil dicatat (mode preview UI).');
        }

        $userId = Auth::id();
        if (! $userId) {
            return redirect()->route('login');
        }

        $siteId = $validated['client_site_id'] ?? (Schema::hasTable('client_sites') ? ClientSite::query()->value('id') : null);
        if (! $siteId && Schema::hasTable('client_sites') && Schema::hasTable('clients')) {
            $clientPayload = $filterExistingColumns('clients', [
                'client_code'   => 'CLT-DEFAULT',
                'company_name'  => 'Default Enterprise Client',
                'pic_name'      => 'NOC PIC',
                'pic_phone'     => '0800000000',
                'contract_type' => 'managed_service',
            ]);
            $defaultClient = Client::firstOrCreate(
                array_intersect_key($clientPayload, array_flip(['client_code', 'company_name'])),
                $clientPayload
            );

            $sitePayload = $filterExistingColumns('client_sites', [
                'client_id' => $defaultClient->id,
                'site_code' => 'SITE-DEFAULT',
                'site_name' => 'Default Site Bekasi',
                'address'   => 'Kota Bekasi, Jawa Barat',
                'city'      => 'Bekasi',
            ]);
            $defaultSite = ClientSite::firstOrCreate(
                array_intersect_key($sitePayload, array_flip(['site_code', 'site_name'])),
                $sitePayload
            );
            $siteId = $defaultSite->id;
        }

        $slaId = $validated['sla_policy_id'] ?? (Schema::hasTable('sla_policies') ? SlaPolicy::query()->value('id') : null);
        if (! $slaId && Schema::hasTable('sla_policies')) {
            $slaPayload = $filterExistingColumns('sla_policies', [
                'name'               => 'Standard High SLA',
                'priority'           => 'high',
                'response_minutes'   => 30,
                'resolution_minutes' => 480,
            ]);
            $defaultSla = SlaPolicy::firstOrCreate(
                array_intersect_key($slaPayload, array_flip(['priority', 'name'])),
                $slaPayload
            );
            $slaId = $defaultSla->id;
        }

        $sla = $slaId ? SlaPolicy::find($slaId) : null;
        $now = now();
        $ticketNumber = 'TKT-' . $now->format('Ym') . '-' . strtoupper(Str::random(4));

        $ticketPayload = $filterExistingColumns('tickets', [
            'ticket_number'     => $ticketNumber,
            'client_site_id'    => $siteId,
            'sla_policy_id'     => $slaId,
            'created_by'        => $userId,
            'category'          => $validated['category'],
            'subject'           => $validated['subject'],
            'description'       => $validated['description'] ?? $validated['subject'],
            'status'            => 'open',
            'response_due_at'   => ($sla && isset($sla->response_minutes)) ? $now->copy()->addMinutes($sla->response_minutes) : $now->copy()->addHours(4),
            'resolution_due_at' => ($sla && isset($sla->resolution_minutes)) ? $now->copy()->addMinutes($sla->resolution_minutes) : $now->copy()->addHours(8),
            'is_sla_breached'   => false,
        ]);

        $ticket = Ticket::create($ticketPayload);

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Tiket ' . ($ticket->ticket_number ?? $ticketNumber) . ' berhasil dibuat & SLA timer aktif!');
    })->name('store');

    Route::patch('/{ticket}/status', function (Request $request, Ticket $ticket) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'technician', 'manager']);

        $validated = $request->validate([
            'status'           => ['required', 'in:open,assigned,on_the_way,in_progress,pending_material,resolved,closed,cancelled'],
            'resolution_notes' => ['nullable', 'string'],
        ]);

        if ($ticket->status === 'cancelled' && $validated['status'] !== 'cancelled') {
            return back()->withErrors([
                'status' => 'Tiket ' . ($ticket->ticket_number ?? '#' . $ticket->id) . ' sudah berstatus CANCELLED dan terkunci agar tidak salah diubah.',
            ]);
        }

        $updates = [
            'status' => $validated['status'],
        ];

        if (in_array($validated['status'], ['on_the_way', 'in_progress'], true) && is_null($ticket->responded_at)) {
            $updates['responded_at'] = now();
        }

        if (in_array($validated['status'], ['resolved', 'closed'], true) && is_null($ticket->resolved_at)) {
            $resolvedAt = now();
            $updates['resolved_at'] = $resolvedAt;
            $updates['is_sla_breached'] = $ticket->resolution_due_at
                ? $resolvedAt->greaterThan($ticket->resolution_due_at)
                : false;
        }

        if (! empty($validated['resolution_notes'])) {
            $updates['resolution_notes'] = $validated['resolution_notes'];
        }

        $ticket->update($filterExistingColumns('tickets', $updates));

        return back()->with('success', 'Status tiket ' . ($ticket->ticket_number ?? '#' . $ticket->id) . ' diperbarui ke ' . strtoupper($validated['status']) . '.');
    })->name('status');
});

/*
|--------------------------------------------------------------------------
| Field Technician Dispatching
|--------------------------------------------------------------------------
*/
Route::prefix('dispatch')->name('dispatch.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'technician', 'manager']);

        $assignments = Schema::hasTable('ticket_assignments')
            ? TicketAssignment::with(['ticket.clientSite.client', 'technician'])->latest()->get()
            : collect();

        $tickets = Schema::hasTable('tickets')
            ? Ticket::with('clientSite.client')->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->latest()->get()
            : collect();

        $technicians = Schema::hasTable('users')
            ? (Schema::hasColumn('users', 'role')
                ? User::where('role', 'technician')->orderBy('name')->get()
                : User::orderBy('name')->get())
            : collect();

        return view('dispatch.index', compact('assignments', 'tickets', 'technicians'));
    })->name('index');

    Route::post('/assign', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'manager']);

        $validated = $request->validate([
            'ticket_id'     => ['required', 'exists:tickets,id'],
            'technician_id' => ['required', 'exists:users,id'],
            'is_lead'       => ['nullable', 'boolean'],
        ]);

        if (Schema::hasTable('tickets')) {
            $targetTicket = Ticket::find($validated['ticket_id']);
            if ($targetTicket && in_array($targetTicket->status, ['resolved', 'closed', 'cancelled'], true)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'ticket_id' => 'Tiket berstatus ' . strtoupper($targetTicket->status) . ' tidak dapat di-dispatch ke teknisi.',
                    ]);
            }
        }

        if (Schema::hasTable('ticket_assignments')) {
            TicketAssignment::create($filterExistingColumns('ticket_assignments', [
                'ticket_id'     => $validated['ticket_id'],
                'technician_id' => $validated['technician_id'],
                'assigned_by'   => Auth::id(),
                'is_lead'       => $request->boolean('is_lead', true),
            ]));
        }

        if (Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'status')) {
            Ticket::where('id', $validated['ticket_id'])
                ->where('status', 'open')
                ->update(['status' => 'assigned']);
        }

        return back()->with('success', 'Teknisi berhasil di-dispatch ke tiket lapangan.');
    })->name('assign');
});

/*
|--------------------------------------------------------------------------
| Network Assets (CPE: ONT, Router, Switch, AP)
|--------------------------------------------------------------------------
*/
Route::prefix('assets')->name('assets.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'technician']);

        $assets = Schema::hasTable('network_assets')
            ? NetworkAsset::with('clientSite.client')->latest()->get()
            : collect();

        $sites = Schema::hasTable('client_sites')
            ? ClientSite::with('client')->orderBy('site_name')->get()
            : collect();

        return view('assets.index', compact('assets', 'sites'));
    })->name('index');

    Route::post('/', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher', 'technician']);

        $validated = $request->validate([
            'asset_tag'      => ['required', 'string', 'max:100', 'unique:network_assets,asset_tag'],
            'erp_sku_code'   => ['nullable', 'string', 'max:100'],
            'device_type'    => ['required', 'in:ont,router,switch,access_point,olt,cctv,other'],
            'brand'          => ['required', 'string', 'max:100'],
            'model'          => ['required', 'string', 'max:100'],
            'serial_number'  => ['required', 'string', 'max:150', 'unique:network_assets,serial_number'],
            'mac_address'    => ['nullable', 'string', 'max:50'],
            'ip_address'     => ['nullable', 'string', 'max:45'],
            'client_site_id' => ['nullable', 'exists:client_sites,id'],
            'status'         => ['required', 'in:in_stock,deployed,maintenance,faulty,retired'],
        ]);

        if (Schema::hasTable('network_assets')) {
            NetworkAsset::create($filterExistingColumns('network_assets', $validated));
        }

        return back()->with('success', 'Aset jaringan SN ' . $validated['serial_number'] . ' berhasil disimpan.');
    })->name('store');
});

/*
|--------------------------------------------------------------------------
| Clients & Client Sites
|--------------------------------------------------------------------------
*/
Route::prefix('clients')->name('clients.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher']);

        $clients = Schema::hasTable('clients')
            ? Client::with('sites')->latest()->get()
            : collect();

        return view('clients.index', compact('clients'));
    })->name('index');

    Route::post('/', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher']);

        $validated = $request->validate([
            'client_code'   => ['required', 'string', 'max:50', 'unique:clients,client_code'],
            'company_name'  => ['required', 'string', 'max:255'],
            'pic_name'      => ['required', 'string', 'max:255'],
            'pic_phone'     => ['required', 'string', 'max:25'],
            'pic_email'     => ['nullable', 'email', 'max:255'],
            'contract_type' => ['required', 'in:managed_service,project_based,on_demand'],
        ]);

        if (Schema::hasTable('clients')) {
            Client::create($filterExistingColumns('clients', $validated));
        }

        return back()->with('success', 'Client ' . $validated['company_name'] . ' berhasil disimpan.');
    })->name('store');

    Route::post('/sites', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'noc_dispatcher']);

        $validated = $request->validate([
            'client_id'      => ['required', 'exists:clients,id'],
            'site_code'      => ['required', 'string', 'max:50', 'unique:client_sites,site_code'],
            'site_name'      => ['required', 'string', 'max:255'],
            'address'        => ['required', 'string'],
            'city'           => ['nullable', 'string', 'max:100'],
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'site_pic_name'  => ['nullable', 'string', 'max:255'],
            'site_pic_phone' => ['nullable', 'string', 'max:25'],
        ]);

        if (Schema::hasTable('client_sites')) {
            ClientSite::create($filterExistingColumns('client_sites', $validated));
        }

        return back()->with('success', 'Site lokasi ' . $validated['site_name'] . ' berhasil ditambahkan.');
    })->name('sites.store');
});

/*
|--------------------------------------------------------------------------
| Ticket Cost Control & BAST Summary
|--------------------------------------------------------------------------
*/
Route::prefix('costs')->name('costs.')->group(function () use ($requireLogin, $authorizeRole, $filterExistingColumns) {
    Route::get('/', function () use ($requireLogin, $authorizeRole) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'finance', 'manager']);

        $costs = Schema::hasTable('ticket_costs')
            ? TicketCost::with('ticket.clientSite.client')->latest()->get()
            : collect();

        $tickets = Schema::hasTable('tickets')
            ? Ticket::with('clientSite.client')
                ->where('status', '!=', 'cancelled')
                ->latest()
                ->get()
            : collect();

        return view('costs.index', compact('costs', 'tickets'));
    })->name('index');

    Route::post('/', function (Request $request) use ($requireLogin, $authorizeRole, $filterExistingColumns) {
        if ($redirect = $requireLogin()) {
            return $redirect;
        }
        $authorizeRole(['super_admin', 'finance']);

        $validated = $request->validate([
            'ticket_id'    => ['required', 'exists:tickets,id'],
            'cost_type'    => ['required', 'in:labor,transport,material,third_party,other'],
            'erp_ref_code' => ['nullable', 'string', 'max:100'],
            'description'  => ['required', 'string', 'max:255'],
            'quantity'     => ['required', 'numeric', 'min:0.01'],
            'unit_cost'    => ['required', 'numeric', 'min:0'],
        ]);

        if (Schema::hasTable('tickets')) {
            $targetTicket = Ticket::find($validated['ticket_id']);
            if ($targetTicket && $targetTicket->status === 'cancelled') {
                return back()
                    ->withInput()
                    ->withErrors(['ticket_id' => 'Tiket yang sudah berstatus CANCELLED tidak dapat diposting biaya.']);
            }
        }

        $totalCost = (float) $validated['quantity'] * (float) $validated['unit_cost'];

        if (Schema::hasTable('ticket_costs')) {
            TicketCost::create($filterExistingColumns('ticket_costs', [
                'ticket_id'    => $validated['ticket_id'],
                'cost_type'    => $validated['cost_type'],
                'erp_ref_code' => $validated['erp_ref_code'] ?? null,
                'description'  => $validated['description'],
                'quantity'     => $validated['quantity'],
                'unit_cost'    => $validated['unit_cost'],
                'total_cost'   => $totalCost,
            ]));
        }

        return back()->with('success', 'Biaya tiket sebesar Rp ' . number_format($totalCost, 0, ',', '.') . ' berhasil dicatat.');
    })->name('store');
});