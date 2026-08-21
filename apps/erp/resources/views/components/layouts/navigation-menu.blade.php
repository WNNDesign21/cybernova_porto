@php
    // Debug comment for access tracking
    $debugUser = Auth::user();
    $debugLedger = $debugUser ? ($debugUser->hasAccess('finance_ledger') ? 'YES' : 'NO') : 'N/A';
    $debugPL = $debugUser ? ($debugUser->hasAccess('finance_profit_loss') ? 'YES' : 'NO') : 'N/A';
@endphp
<!-- DEBUG ACCESS: User={{ $debugUser ? $debugUser->id : 'Guest' }} Role={{ $debugUser ? $debugUser->role : 'None' }} Pos={{ $debugUser ? $debugUser->position_id : 'None' }} Ledger={{ $debugLedger }} PL={{ $debugPL }} -->
@php
    $categories = [
        'overview' => [
            'label' => 'Overview',
            'icon' => 'compass',
            'items' => [
                ['key' => 'security_monitoring', 'label' => '🛡️ Pusat Pemantauan Server', 'icon' => 'activity', 'url' => '/owner/security-monitoring'],
                ['key' => 'performance_outlet', 'label' => 'Performance Outlet', 'icon' => 'layout-dashboard', 'url' => '/dashboard'],
                ['key' => 'performance_sales', 'label' => 'Performance Sales', 'icon' => 'users-round', 'url' => '/owner/performance-sales'],
                ['key' => 'performance_product', 'label' => 'Performance Product', 'icon' => 'package', 'url' => '/owner/performance-product'],
                ['key' => 'kpi_analytics', 'label' => 'KPI & Analytics', 'icon' => 'bar-chart-2', 'url' => '/owner/kpi'],
                ['key' => 'owner_outlet_targets', 'label' => 'Pengaturan Target', 'icon' => 'target', 'url' => '/owner/outlet-targets'],
            ]
        ],
        'financial' => [
            'label' => 'Financial',
            'icon' => 'wallet',
            'items' => [
                ['key' => 'finance_overview', 'label' => 'Dasbor Analisis', 'icon' => 'layout-dashboard', 'url' => '/owner/finance'],
                ['key' => 'manager_finance', 'label' => 'Keuangan', 'icon' => 'trending-up', 'url' => '/manager/finance'],
                ['key' => 'finance_ledger', 'label' => 'Buku Besar', 'icon' => 'book-open', 'url' => '/owner/finance/ledger'],
                ['key' => 'finance_profit_loss', 'label' => 'Laba Rugi (P&L)', 'icon' => 'file-text', 'url' => '/owner/finance/profit-loss'],
                ['key' => 'finance_report', 'label' => 'Mutasi Kas & Beban', 'icon' => 'file-spreadsheet', 'url' => '/owner/finance/report'],
                ['key' => 'payroll', 'label' => 'Payroll', 'icon' => 'receipt', 'url' => '/owner/payroll'],
            ]
        ],
        'approval' => [
            'label' => 'Approval',
            'icon' => 'check-square',
            'items' => [
                ['key' => 'approvals_expense', 'label' => 'Approval Biaya', 'icon' => 'check-circle', 'url' => '/approvals/expense', 'badge' => \App\Services\UniversalApprovalService::getPendingCountForUser(Auth::user(), 'expense')],
                ['key' => 'approvals_purchase', 'label' => 'Persetujuan Pembelian', 'icon' => 'shopping-cart', 'url' => '/approvals/purchase', 'badge' => \App\Services\UniversalApprovalService::getPendingCountForUser(Auth::user(), 'purchase')],
                ['key' => 'approvals_recruitment', 'label' => 'Persetujuan Karyawan Baru', 'icon' => 'user-plus', 'url' => '/approvals/recruitment', 'badge' => \App\Services\UniversalApprovalService::getPendingCountForUser(Auth::user(), 'recruitment')],
                ['key' => 'approvals_stock_opname', 'label' => 'Persetujuan Stok Opname', 'icon' => 'clipboard-check', 'url' => '/approvals/stock-opname', 'badge' => \App\Services\UniversalApprovalService::getPendingCountForUser(Auth::user(), 'stock_opname')],
                ['key' => 'approvals_sales_visit', 'label' => 'Persetujuan Kunjungan Sales', 'icon' => 'compass', 'url' => '/approvals/sales-visit', 'badge' => \App\Services\UniversalApprovalService::getPendingCountForUser(Auth::user(), 'sales_visit')],
                ['key' => 'approvals_attendance', 'label' => 'Persetujuan Absen', 'icon' => 'calendar-check', 'url' => (Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') ? '/owner/attendance-approvals' : '/manager/attendance-approvals'],
                ['key' => 'manager_leave_approve', 'label' => 'Persetujuan Cuti', 'icon' => 'plane-takeoff', 'url' => (Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') ? '/owner/leave' : '/manager/leave'],
                ['key' => 'approvals_mutation', 'label' => 'Persetujuan Mutasi', 'icon' => 'arrow-left-right', 'url' => (Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') ? '/owner/mutation-approvals' : '/manager/mutation-approvals'],
            ]
        ],
        'upload_report' => [
            'label' => 'Upload Report',
            'icon' => 'upload-cloud',
            'items' => [
                ['key' => 'sales_reports_laba', 'label' => 'Report IPOS (Laba)', 'icon' => 'file-spreadsheet', 'url' => '/owner/upload-report/ipos-laba'],
                ['key' => 'sales_reports_detail', 'label' => 'Report IPOS Detail (Produk)', 'icon' => 'file-spreadsheet', 'url' => '/owner/upload-report/ipos-detail'],
                ['key' => 'upload_otomax', 'label' => 'Report Otomax', 'icon' => 'file-spreadsheet', 'url' => '/owner/upload-report/otomax'],
                ['key' => 'upload_tarik_tunai', 'label' => 'Report Tarik Tunai', 'icon' => 'file-spreadsheet', 'url' => '/owner/upload-report/tarik-tunai'],
                ['key' => 'upload_other_income', 'label' => 'Report Laba Lain Lain', 'icon' => 'file-spreadsheet', 'url' => '/owner/upload-report/other-income'],
            ]
        ],
        'management' => [
            'label' => 'Management',
            'icon' => 'settings',
            'items' => [
                ['key' => 'mgmt_employees', 'label' => 'Employees', 'icon' => 'users', 'url' => '/owner/employees'],
                ['key' => 'my_recruitment_request', 'label' => 'Pengajuan Karyawan Baru', 'icon' => 'user-plus', 'url' => '/employee/recruitment-requests'],
                ['key' => 'mgmt_leave_overview', 'label' => 'Manajemen Cuti', 'icon' => 'plane', 'url' => '/owner/leave'],
                ['key' => 'mgmt_employee_mutations', 'label' => 'Mutasi Cabang', 'icon' => 'arrow-left-right', 'url' => '/owner/employee-mutations'],
                ['key' => 'mgmt_users', 'label' => 'Kelola User', 'icon' => 'key-round', 'url' => '/owner/users'],
                ['key' => 'product_catalogs', 'label' => 'Katalog Produk', 'icon' => 'package-search', 'url' => '/owner/product-catalogs'],
                ['key' => 'mgmt_attendance_recap', 'label' => 'Rekap Absensi', 'icon' => 'clipboard-list', 'url' => '/owner/attendance-recap'],
            ]
        ],
        'setting' => [
            'label' => 'Setting',
            'icon' => 'sliders',
            'items' => [
                ['key' => 'owner_approval_flows', 'label' => 'Pusat Alur Approval', 'icon' => 'git-merge', 'url' => '/owner/approval-flows'],
                ['key' => 'mgmt_positions', 'label' => 'Jabatan dan Gaji', 'icon' => 'shield', 'url' => '/owner/positions'],
                ['key' => 'mgmt_departments', 'label' => 'Departemen', 'icon' => 'layers', 'url' => '/owner/departments'],
                ['key' => 'mgmt_shifts', 'label' => 'Kelola Shift dan Lembur', 'icon' => 'clock', 'url' => '/owner/shifts'],
                ['key' => 'owner_attendance_settings', 'label' => 'Pengaturan Absensi', 'icon' => 'sliders', 'url' => '/owner/attendance-settings'],
                ['key' => 'mgmt_leave_settings', 'label' => 'Pengaturan Kebijakan Cuti', 'icon' => 'calendar-cog', 'url' => '/owner/leave/settings'],
                ['key' => 'mgmt_outlets', 'label' => 'Outlets', 'icon' => 'store', 'url' => '/owner/outlets'],
                ['key' => 'mgmt_expense_master', 'label' => 'Merek & Jenis Beban', 'icon' => 'tags', 'url' => '/owner/finance/expense-master'],
                ['key' => 'mgmt_expense_limits', 'label' => 'Limit Anggaran Beban', 'icon' => 'sliders-horizontal', 'url' => '/owner/finance/expense-limits'],
                ['key' => 'mgmt_brand_expense_limits', 'label' => 'Limit Anggaran Merek', 'icon' => 'sliders-horizontal', 'url' => '/owner/finance/brand-expense-limits'],
                ['key' => 'mgmt_asset_management', 'label' => 'Manajemen Aset', 'icon' => 'package', 'url' => '/assets'],
                ['key' => 'mgmt_system_access', 'label' => 'Akses Sistem', 'icon' => 'lock', 'url' => '/owner/system-access'],
                ['key' => 'mgmt_mutation_flow', 'label' => 'Alur Approval Mutasi', 'icon' => 'git-branch', 'url' => '/owner/mutation-flow-config'],
            ]
        ],
        'my_attendance' => [
            'label' => 'Absensi Saya',
            'icon' => 'calendar-check',
            'items' => [
                ['key' => 'my_attendance_daily', 'label' => 'Absensi Harian', 'icon' => 'clock', 'url' => '/employee/attendance'],
                ['key' => 'my_attendance_history', 'label' => 'Riwayat Absensi', 'icon' => 'calendar-check', 'url' => '/employee/attendance-history'],
                ['key' => 'my_attendance_forgot', 'label' => 'Permohonan Lupa Absen & Libur', 'icon' => 'calendar-days', 'url' => '/employee/forgot-attendance'],
                ['key' => 'my_attendance_sick', 'label' => 'Izin Sakit', 'icon' => 'activity', 'url' => '/employee/sick-attendance'],
                ['key' => 'employee_leave_view', 'label' => 'Saldo & Pengajuan Cuti', 'icon' => 'plane', 'url' => '/employee/leave'],
            ]
        ],

        'self_service' => [
            'label' => 'Keuangan & Pengajuan',
            'icon' => 'user-cog',
            'items' => [
                ['key' => 'my_payslip', 'label' => 'Slip Gaji Digital', 'icon' => 'file-text', 'url' => '/employee/payslip'],
                ['key' => 'my_expense_request', 'label' => 'Permohonan Beban', 'icon' => 'landmark', 'url' => '/employee/expense-request'],
                ['key' => 'my_purchase_request', 'label' => 'Pengajuan Pembelian', 'icon' => 'shopping-bag', 'url' => '/employee/purchase-requests'],
            ]
        ],
        'stock_opname' => [
            'label' => 'Stock Opname',
            'icon'  => 'clipboard-check',
            'items' => [
                ['key' => 'my_stock_opname', 'label' => 'Isi Stock Opname Harian', 'icon' => 'edit-3', 'url' => '/employee/stock-opname'],
                ['key' => 'mgmt_stock_opname', 'label' => 'Manajemen Stock Opname', 'icon' => 'clipboard-list', 'url' => '/owner/stock-opname'],
            ]
        ],
        'sales_visit' => [
            'label' => 'Kunjungan Sales',
            'icon' => 'compass',
            'items' => [
                ['key' => 'my_sales_visit', 'label' => 'Laporan Kunjungan', 'icon' => 'edit-3', 'url' => '/employee/sales-visit'],
                [
                    'key'   => 'cs_sales_visit',
                    'label' => 'Inbox Validasi CS',
                    'icon'  => 'inbox',
                    'url'   => '/cs/sales-visit',
                    'badge' => \App\Models\SalesVisit::where('status', 'pending_cs')->count(),
                ],
                [
                    'key'   => 'mgmt_sales_visit',
                    'label' => 'Persetujuan Owner',
                    'icon'  => 'check-square',
                    'url'   => '/owner/sales-visit',
                    'badge' => \App\Models\SalesVisit::where('status', 'pending_owner')->count(),
                ],
            ]
        ],
    ];

    $filteredCategories = [];
    foreach ($categories as $catKey => $cat) {
        $filteredItems = [];
        foreach ($cat['items'] as $item) {
            if (Auth::user()->hasAccess($item['key'])) {
                $filteredItems[] = $item;
            }
        }
        if (count($filteredItems) > 0) {
            $filteredCategories[$catKey] = [
                'label' => $cat['label'],
                'icon' => $cat['icon'],
                'items' => $filteredItems,
            ];
        }
    }

    $openStates = [];
    foreach ($filteredCategories as $catKey => $cat) {
        $isOpen = false;
        foreach ($cat['items'] as $item) {
            $cleanedUrl = ltrim($item['url'], '/');
            if (request()->is($cleanedUrl) || request()->is($cleanedUrl . '/*')) {
                $isOpen = true;
                break;
            }
        }
        $openStates[$catKey] = $isOpen ? 'true' : 'false';
    }
@endphp

<style>
    @keyframes sidebar-pulse-red {
        0% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
        }
        70% {
            box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
        }
    }
    .pulsing-badge-red {
        animation: sidebar-pulse-red 1.8s infinite;
        background-color: #ef4444 !important;
        color: white !important;
    }
</style>

<div x-data="{ 
    openCategories: {
        @foreach($filteredCategories as $catKey => $cat)
            {{ $catKey }}: {{ $openStates[$catKey] }},
        @endforeach
    }
}" class="space-y-4">

@foreach($filteredCategories as $catKey => $cat)
    <!-- {{ $cat['label'] }} Category -->
    @php
        // Cek apakah kategori menu memiliki item dengan badge > 0
        $categoryBadgeCount = 0;
        foreach($cat['items'] as $item) {
            if(!empty($item['badge']) && $item['badge'] > 0) {
                $categoryBadgeCount += $item['badge'];
            }
        }
    @endphp
    <div class="space-y-1">
        <button @click="openCategories.{{ $catKey }} = !openCategories.{{ $catKey }}" 
                class="w-full flex items-center justify-between text-left px-4 py-2.5 text-slate-400 hover:text-slate-700 transition-colors font-extrabold text-[10px] uppercase tracking-widest outline-none cursor-pointer">
            <div class="flex items-center gap-2 text-left justify-start">
                <div class="relative shrink-0">
                    <i data-lucide="{{ $cat['icon'] }}" class="w-4 h-4 stroke-[2.5] {{ $categoryBadgeCount > 0 ? 'text-red-500' : 'text-slate-400' }}"></i>
                    @if($categoryBadgeCount > 0)
                        <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full pulsing-badge-red" style="display:inline-block; border: 1.5px solid white;"></span>
                    @endif
                </div>
                <span class="text-left leading-normal {{ $categoryBadgeCount > 0 ? 'text-red-600 font-black' : '' }}">{{ $cat['label'] }}</span>
            </div>
            <i data-lucide="chevron-down" class="w-3.5 h-3.5 shrink-0 transform transition-transform duration-200" :class="openCategories.{{ $catKey }} ? 'rotate-180 text-blue-600' : ''"></i>
        </button>
        <div x-show="openCategories.{{ $catKey }}" 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-1"
             class="space-y-1 mt-1 pl-2 border-l border-slate-100 ml-4">
            @foreach($cat['items'] as $item)
                @php
                    $cleanedUrl = ltrim($item['url'], '/');
                    $isActive = request()->is($cleanedUrl) || request()->is($cleanedUrl . '/*');
                @endphp
                <a href="{{ $item['url'] }}" wire:navigate class="flex items-center gap-3 px-4 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 {{ $isActive ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50 hover:translate-x-1' }}">
                    <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px] stroke-[2.5]"></i>
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if(!empty($item['badge']) && $item['badge'] > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-[1.25rem] px-1 text-[10px] font-black rounded-full pulsing-badge-red shadow-md">
                        {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                    </span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endforeach

</div>
