<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Models\Transaction;
use App\Models\Queue;
use App\Models\Machine;
use App\Models\SystemSetting;
use App\Http\Controllers\Customer\TransactionController as CustomerTransactionController;
use App\Http\Controllers\Customer\RewardController as CustomerRewardController;
use App\Http\Controllers\Owner\ServiceController;
use App\Http\Controllers\Owner\MachineController;
use App\Http\Controllers\Owner\QueueController;
use App\Http\Controllers\Owner\TransactionController as OwnerTransactionController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\Owner\ActivityController as OwnerActivityController;
use App\Http\Controllers\Owner\SettingController as OwnerSettingController;
use App\Http\Controllers\Cashier\TransactionController as CashierTransactionController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Http\Controllers\Cashier\QueueController as CashierQueueController;
use App\Http\Controllers\Cashier\MachineController as CashierMachineController;
use App\Http\Controllers\Customer\QueueController as CustomerQueueController;
use App\Http\Controllers\Cashier\DashboardTransactionController;
use App\Http\Controllers\Cashier\TransactionHistoryController;
use App\Http\Controllers\Customer\HistoryController as CustomerHistoryController;
use App\Http\Controllers\Customer\PriceListController as CustomerPriceListController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;

// ==========================================
// HALAMAN UTAMA
// ==========================================

Route::get('/', function () {
    $user = Auth::user();

    if (!$user) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'owner' => redirect()->route('owner.dashboard'),
        'cashier' => redirect()->route('cashier.dashboard'),
        'customer' => redirect()->route('customer.dashboard'),
        default => redirect()->route('login'),
    };
});


// ==========================================
// LOGIN & REGISTER
// ==========================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.store');
});

// ==========================================
// LOGOUT
// ==========================================

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


// ==========================================
// NOTIFIKASI
// ==========================================

Route::middleware('auth')
    ->prefix('notifikasi')
    ->name('notifications.')
    ->group(function () {

        // Riwayat seluruh notifikasi
        Route::get('/', [
            \App\Http\Controllers\NotificationController::class,
            'index'
        ])->name('index');

        // Membuka dan menandai notifikasi sudah dibaca
        Route::post('/{notification}/buka', [
            \App\Http\Controllers\NotificationController::class,
            'open'
        ])->whereNumber('notification')
            ->name('open');

        // Menandai seluruh notifikasi sudah dibaca
        Route::patch('/tandai-semua-dibaca', [
            \App\Http\Controllers\NotificationController::class,
            'markAllRead'
        ])->name('read-all');

        // Langganan browser untuk push notification.
        Route::post('/push-subscription', [
            PushSubscriptionController::class,
            'store'
        ])->name('push.subscribe');

        Route::delete('/push-subscription', [
            PushSubscriptionController::class,
            'destroy'
        ])->name('push.unsubscribe');
    });

// ==========================================
// OWNER
// ==========================================

Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {


        Route::get('/dashboard', function () {

            $today = now()->startOfDay();
            $monthStart = now()->copy()->startOfMonth();
            $monthEnd = now()->copy()->endOfMonth();

            // TRANSAKSI
            $totalTransactions = \App\Models\Transaction::count();

            $todayTransactions = \App\Models\Transaction::whereDate(
                'created_at',
                today()
            )->count();

            $completedTransactions = \App\Models\Transaction::where(function ($q) {
                $q->whereNotNull('completed_at')
                    ->orWhereIn('status', ['completed', 'complete', 'selesai']);
            })->count();

            $pendingTransactions = \App\Models\Transaction::whereNull('completed_at')
                ->whereNotIn('status', [
                    'completed',
                    'complete',
                    'selesai',
                    'cancelled',
                    'canceled',
                    'dibatalkan'
                ])->count();

            // PENDAPATAN BULAN INI
            $monthlyRevenue = \App\Models\Transaction::where(
                'payment_status',
                'paid'
            )->whereBetween('paid_at', [
                $monthStart,
                $monthEnd
            ])->sum('total_amount');

            // PELANGGAN
            $activeCustomers = \App\Models\User::where(
                'role',
                'customer'
            )->where('is_active', true)->count();

            // MESIN
            $machines = \App\Models\Machine::all();

            $isAvailable = fn($machine) =>
            in_array(strtolower(trim($machine->status)), [
                'tersedia',
                'available',
                'ready'
            ]);

            $isMaintenance = fn($machine) =>
            in_array(strtolower(trim($machine->status)), [
                'perawatan',
                'maintenance',
                'rusak',
                'broken'
            ]);

            $availableMachines = $machines->filter($isAvailable)->count();
            $maintenanceMachines = $machines->filter($isMaintenance)->count();

            $washerMachines = $machines->filter(
                fn($machine) =>
                in_array(strtolower(trim($machine->type)), ['cuci', 'washer'])
            );

            $dryerMachines = $machines->filter(
                fn($machine) =>
                in_array(strtolower(trim($machine->type)), ['pengering', 'dryer'])
            );

            $machineSummary = [
                [
                    'name' => 'Mesin Cuci',
                    'icon' => 'fa-soap',
                    'total' => $washerMachines->count(),
                    'available' => $washerMachines->filter($isAvailable)->count(),
                ],
                [
                    'name' => 'Mesin Pengering',
                    'icon' => 'fa-wind',
                    'total' => $dryerMachines->count(),
                    'available' => $dryerMachines->filter($isAvailable)->count(),
                ],
            ];

            // ANTREAN
            $activeQueues = \App\Models\Queue::whereDate(
                'queue_date',
                today()
            )->whereNull('completed_at')
                ->whereNull('skipped_at')
                ->count();

            $runningMachines = \App\Models\Queue::whereNotNull('started_at')
                ->whereNull('completed_at')
                ->whereNull('skipped_at')
                ->whereNotNull('machine_id')
                ->distinct('machine_id')
                ->count('machine_id');

            // GRAFIK PENDAPATAN 7 HARI
            $weeklyRevenue = collect(range(6, 0))->map(function ($day) {

                $date = now()->subDays($day);

                $transactions = \App\Models\Transaction::with('service')
                    ->where('payment_status', 'paid')
                    ->whereDate('paid_at', $date->toDateString())
                    ->get();

                $regular = $transactions->filter(
                    fn($transaction) => $transaction->service?->type === 'regular'
                )->sum('total_amount');

                $coin = $transactions->filter(
                    fn($transaction) => $transaction->service?->type === 'coin'
                )->sum('total_amount');

                return [
                    'label' => $date->translatedFormat('D'),
                    'regular' => (float) $regular,
                    'coin' => (float) $coin,
                    'total' => (float) ($regular + $coin),
                ];
            });

            $weeklyTotal = $weeklyRevenue->sum('total');
            $weeklyMax = max($weeklyRevenue->max('total'), 1);

            // DISTRIBUSI LAYANAN BULAN INI
            $serviceDistribution = \App\Models\Service::where(
                'is_active',
                true
            )->withCount([
                'transactions' => function ($query) use ($monthStart, $monthEnd) {
                    $query->whereBetween('created_at', [
                        $monthStart,
                        $monthEnd
                    ]);
                }
            ])->orderByDesc('transactions_count')
                ->take(5)
                ->get();

            $serviceDistributionTotal = $serviceDistribution->sum(
                'transactions_count'
            );

            // TRANSAKSI TERBARU
            $recentTransactions = \App\Models\Transaction::with([
                'user',
                'service'
            ])->latest()->take(5)->get();

            return view('owner.dashboard', compact(
                'totalTransactions',
                'todayTransactions',
                'completedTransactions',
                'pendingTransactions',
                'monthlyRevenue',
                'activeCustomers',
                'availableMachines',
                'maintenanceMachines',
                'runningMachines',
                'activeQueues',
                'machineSummary',
                'weeklyRevenue',
                'weeklyTotal',
                'weeklyMax',
                'serviceDistribution',
                'serviceDistributionTotal',
                'recentTransactions'
            ));
        })->name('dashboard');


        // ==========================================
        // MANAJEMEN PELANGGAN
        // ==========================================

        Route::get('/pelanggan', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'customers'
        ])->name('customers.index');

        Route::post('/pelanggan', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'storeCustomer'
        ])->name('customers.store');

        Route::put('/pelanggan/{user}', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'updateCustomer'
        ])->name('customers.update');

        Route::patch('/pelanggan/{user}/status', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'customerStatus'
        ])->name('customers.status');


        // ==========================================
        // MANAJEMEN KARYAWAN
        // ==========================================

        Route::get('/karyawan', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'employees'
        ])->name('employees.index');

        Route::post('/karyawan', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'storeEmployee'
        ])->name('employees.store');

        Route::put('/karyawan/{user}', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'updateEmployee'
        ])->name('employees.update');

        Route::patch('/karyawan/{user}/status', [
            \App\Http\Controllers\Owner\UserManagementController::class,
            'employeeStatus'
        ])->name('employees.status');


        // ==========================================
        // MANAJEMEN LAYANAN
        // ==========================================

        Route::get('/layanan', [
            \App\Http\Controllers\Owner\ServiceController::class,
            'index'
        ])->name('services.index');

        Route::post('/layanan', [
            \App\Http\Controllers\Owner\ServiceController::class,
            'store'
        ])->name('services.store');

        Route::put('/layanan/{service}', [
            \App\Http\Controllers\Owner\ServiceController::class,
            'update'
        ])->name('services.update');

        Route::patch('/layanan/{service}/status', [
            \App\Http\Controllers\Owner\ServiceController::class,
            'status'
        ])->name('services.status');

        Route::delete('/layanan/{service}', [
            \App\Http\Controllers\Owner\ServiceController::class,
            'destroy'
        ])->name('services.destroy');

        // ==========================================
        // MANAJEMEN MESIN
        // ==========================================

        Route::get('/mesin', [
            \App\Http\Controllers\Owner\MachineController::class,
            'index'
        ])->name('machines.index');

        Route::post('/mesin', [
            \App\Http\Controllers\Owner\MachineController::class,
            'store'
        ])->name('machines.store');

        Route::put('/mesin/{machine}', [
            \App\Http\Controllers\Owner\MachineController::class,
            'update'
        ])->name('machines.update');

        Route::patch('/mesin/{machine}/status', [
            \App\Http\Controllers\Owner\MachineController::class,
            'status'
        ])->name('machines.status');

        Route::delete('/mesin/{machine}', [
            \App\Http\Controllers\Owner\MachineController::class,
            'destroy'
        ])->name('machines.destroy');

        Route::patch('/mesin/kendala/{maintenance}/selesai', [
            \App\Http\Controllers\Owner\MachineController::class,
            'completeMaintenance'
        ])->name('machines.maintenance.complete');

        // ========================================
        // MANAJEMEN ANTREAN
        // ========================================
        Route::get('/queues', [
            QueueController::class,
            'index'
        ])->name('queues.index');

        // MANAJEMEN TRANSAKSI
        Route::get('/transactions', [OwnerTransactionController::class, 'index'])
            ->name('transactions.index');

        // LAPORAN TRANSAKSI
        Route::get('/reports', [OwnerReportController::class, 'index'])
            ->name('reports.index');
        Route::get('/reports/export/excel', [OwnerReportController::class, 'excel'])
            ->name('reports.excel');
        Route::get('/reports/export/pdf', [OwnerReportController::class, 'pdf'])
            ->name('reports.pdf');

        // LOG AKTIVITAS
        Route::get('/activities', [OwnerActivityController::class, 'index'])
            ->name('activities.index');

        // PENGATURAN SISTEM
        Route::get('/settings', [OwnerSettingController::class, 'index'])
            ->name('settings.index');
        Route::put('/settings', [OwnerSettingController::class, 'update'])
            ->name('settings.update');

        // ==========================================
        // NOTIFIKASI OWNER
        // ==========================================

        Route::get('/notifikasi', [
            NotificationController::class,
            'index'
        ])->name('notifications.index');

        Route::post('/notifikasi/{notification}/buka', [
            NotificationController::class,
            'open'
        ])->whereNumber('notification')
            ->name('notifications.open');

        Route::patch('/notifikasi/tandai-semua-dibaca', [
            NotificationController::class,
            'markAllRead'
        ])->name('notifications.read-all');
    });


// ==========================================
// PEGAWAI / KASIR
// ==========================================

Route::middleware(['auth', 'role:cashier'])
    ->prefix('cashier')
    ->name('cashier.')
    ->group(function () {

        Route::get('/dashboard', [
            CashierDashboardController::class,
            'index'
        ])->name('dashboard');

        // ==========================================
        // TRANSAKSI KASIR
        // ==========================================

        // TRANSAKSI REGULER / DROP OFF
        Route::get('/transaksi/reguler', [
            CashierTransactionController::class,
            'regular'
        ])->name('transactions.regular');

        // TRANSAKSI SELF SERVICE / COIN
        Route::get('/transaksi/self-service', [
            CashierTransactionController::class,
            'coin'
        ])->name('transactions.coin');

        // RIWAYAT TRANSAKSI GABUNGAN
        // Diletakkan sebelum route dinamis /transaksi/{transaction}.
        Route::get('/transaksi/riwayat', [
            TransactionHistoryController::class,
            'index'
        ])->name('transactions.history');

        // DETAIL TRANSAKSI
        Route::get('/transaksi/{transaction}', [
            CashierTransactionController::class,
            'show'
        ])->name('transactions.show');

        // KONFIRMASI COIN
        Route::post('/transaksi/{transaction}/konfirmasi-coin', [
            CashierTransactionController::class,
            'confirmCoin'
        ])->name('transactions.confirm-coin');

        // KONFIRMASI REGULER
        Route::post('/transaksi/{transaction}/konfirmasi-reguler', [
            CashierTransactionController::class,
            'confirmRegular'
        ])->name('transactions.confirm-regular');

        // MULAI PROSES TRANSAKSI REGULER
        Route::patch('/transaksi/{transaction}/reguler/mulai-proses', [
            CashierTransactionController::class,
            'startRegularProcessing'
        ])->name('transactions.regular.start');

        // SELESAIKAN TRANSAKSI REGULER
        Route::patch('/transaksi/{transaction}/reguler/selesai', [
            CashierTransactionController::class,
            'completeRegular'
        ])->name('transactions.regular.complete');

        // ==========================================
        // ANTREAN PEGAWAI
        // ==========================================

        Route::get('/antrean', [
            CashierQueueController::class,
            'index'
        ])->name('queues.index');

        // ==========================================
        // MESIN PEGAWAI
        // ==========================================

        Route::get('/mesin', [
            \App\Http\Controllers\Cashier\MachineController::class,
            'index'
        ])->name('machines.index');

        Route::post('/mesin/{machine}/kendala', [
            \App\Http\Controllers\Cashier\MachineController::class,
            'storeMaintenance'
        ])->name('machines.maintenance.store');

        Route::patch('/mesin/kendala/{maintenance}/selesai', [
            \App\Http\Controllers\Cashier\MachineController::class,
            'completeMaintenance'
        ])->name('machines.maintenance.complete');

        Route::post(
            '/queues/{transaction}/confirm',
            [CashierTransactionController::class, 'confirmCoin']
        )->name('queues.confirm');

        Route::post('/dashboard/transaksi', [
            \App\Http\Controllers\Cashier\DashboardTransactionController::class,
            'store'
        ])->name('dashboard.transactions.store');

        Route::get('/dashboard/pelanggan/search', [
            \App\Http\Controllers\Cashier\DashboardTransactionController::class,
            'searchCustomers'
        ])->name('dashboard.customers.search');

        // ==========================================
        // NOTIFIKASI PEGAWAI
        // ==========================================

        Route::get('/notifikasi', [
            NotificationController::class,
            'index'
        ])->name('notifications.index');

        Route::post('/notifikasi/{notification}/buka', [
            NotificationController::class,
            'open'
        ])->whereNumber('notification')
            ->name('notifications.open');

        Route::patch('/notifikasi/tandai-semua-dibaca', [
            NotificationController::class,
            'markAllRead'
        ])->name('notifications.read-all');
    });


// ==========================================
// CUSTOMER
// ==========================================

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        // --------------------------------------
        // DASHBOARD CUSTOMER
        // --------------------------------------

        Route::get('/dashboard', [
            CustomerDashboardController::class,
            'index'
        ])->name('dashboard');

        // --------------------------------------
        // STAMP DAN PENUKARAN REWARD
        // --------------------------------------

        Route::post('/reward/tukar', [
            CustomerRewardController::class,
            'redeem'
        ])->name('rewards.redeem');


        // --------------------------------------
        // TRANSAKSI CUSTOMER
        // --------------------------------------

        Route::get('/transaksi', [
            CustomerTransactionController::class,
            'create'
        ])->name('transactions.create');

        Route::post('/transaksi', [
            CustomerTransactionController::class,
            'store'
        ])->name('transactions.store');

        // --------------------------------------
        // ANTREAN DIGITAL
        // --------------------------------------

        Route::get('/antrean', [
            CustomerQueueController::class,
            'index'
        ])->name('queues.index');

        // --------------------------------------
        // RIWAYAT TRANSAKSI
        // --------------------------------------
        Route::get('/riwayat', [
            CustomerHistoryController::class,
            'index'
        ])->name('history.index');

        Route::get('/daftar-harga', [
            CustomerPriceListController::class,
            'index'
        ])->name('prices.index');

        // --------------------------------------
        // PROFIL DAN AKUN CUSTOMER
        // --------------------------------------

        Route::get('/profil', [
            CustomerProfileController::class,
            'index'
        ])->name('profile.index');

        Route::put('/profil', [
            CustomerProfileController::class,
            'update'
        ])->name('profile.update');

        Route::put('/profil/password', [
            CustomerProfileController::class,
            'updatePassword'
        ])->name('profile.password');

        // ==========================================
        // NOTIFIKASI CUSTOMER
        // ==========================================

        Route::get('/notifikasi', [
            NotificationController::class,
            'index'
        ])->name('notifications.index');

        Route::post('/notifikasi/{notification}/buka', [
            NotificationController::class,
            'open'
        ])->whereNumber('notification')
            ->name('notifications.open');

        Route::patch('/notifikasi/tandai-semua-dibaca', [
            NotificationController::class,
            'markAllRead'
        ])->name('notifications.read-all');
    });

require __DIR__ . '/auth_verification.php';
