<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use App\Models\Permission;
use App\Models\Position;
use App\Models\User;

class SystemAccess extends Component
{
    public static array $menuTranslations = [
        'performance_outlet' => ['name' => 'Performance Outlet', 'type' => 'halaman', 'desc' => 'Melihat total omzet harian/bulanan, laba rugi kotor, grafik penjualan, serta pencapaian target toko. Contoh: Memantau apakah Outlet Surabaya mencapai target bulanan 100 juta.'],
        'my_profile' => ['name' => 'Profil Saya', 'type' => 'halaman', 'desc' => 'Melihat data pribadi karyawan seperti Nama, NIK, Jabatan, serta mengubah password akun login sendiri. Contoh: Karyawan ingin mengubah password demi keamanan.'],
        'finance_overview' => ['name' => 'Dasbor Analisis', 'type' => 'halaman', 'desc' => 'Memantau ringkasan arus kas masuk-keluar, saldo kas, laba rugi bersih, serta total pengeluaran operasional perusahaan secara real-time. Contoh: Owner memeriksa sisa kas utama.'],
        'manager_finance' => ['name' => 'Keuangan (Manager)', 'type' => 'halaman', 'desc' => 'Tampilan dasbor keuangan khusus untuk manajer cabang/toko.'],
        'finance_ledger' => ['name' => 'Buku Besar', 'type' => 'halaman', 'desc' => 'Melihat riwayat transaksi jurnal akuntansi, keluar-masuk dana pada akun spesifik secara mendetail. Contoh: Memeriksa riwayat arus dana masuk ke rekening BCA.'],
        'finance_profit_loss' => ['name' => 'Laba Rugi (P&L)', 'type' => 'halaman', 'desc' => 'Memantau ringkasan laporan laba rugi perusahaan, membandingkan pendapatan dan beban.'],
        'finance_report' => ['name' => 'Mutasi Kas & Beban', 'type' => 'halaman', 'desc' => 'Mengunduh berkas laporan laba-rugi terperinci, laporan neraca keuangan, dan arus kas dalam format Excel/PDF untuk kebutuhan audit. Contoh: Mendownload Laporan Neraca Juni 2026.'],
        'mgmt_expense_master' => ['name' => 'Merek & Jenis Beban', 'type' => 'halaman', 'desc' => 'Mengelola master data jenis-jenis beban biaya operasional toko. Contoh: Menambahkan kategori beban baru seperti \'Biaya Servis AC\' agar kasir cabang bisa memilihnya saat pengajuan.'],
        'mgmt_expense_limits' => ['name' => 'Limit Anggaran Beban', 'type' => 'halaman', 'desc' => 'Menentukan plafon batas maksimal anggaran biaya operasional per bulan untuk masing-masing outlet. Contoh: Membatasi anggaran operasional Outlet Malang maksimal Rp 5.000.000 per bulan.'],
        'kpi_analytics' => ['name' => 'KPI & Analytics', 'type' => 'halaman', 'desc' => 'Menganalisa statistik pencapaian Key Performance Indicator (KPI) outlet berdasarkan target omzet dan efisiensi. Contoh: Menilai skor performa toko A apakah mendapatkan rapor hijau atau merah.'],
        'approvals_expense' => ['name' => 'Approval Biaya', 'type' => 'modul', 'desc' => 'Memproses persetujuan (Approve/Reject) atas klaim nota pengeluaran operasional atau bon kasbon yang diajukan oleh cabang. Contoh: Owner menyetujui pengembalian uang (reimbursement) pembelian ATK sebesar Rp 150.000.', 'danger' => true],
        'approvals_attendance' => ['name' => 'Persetujuan Absen', 'type' => 'modul', 'desc' => 'Memvalidasi pengajuan perubahan absensi staf seperti persetujuan izin sakit, cuti, surat dokter, atau pengajuan lupa absen. Contoh: Menyetujui form cuti menikah yang diajukan oleh Supervisor.', 'danger' => true],
        'mgmt_attendance_recap' => ['name' => 'Rekap Absensi', 'type' => 'halaman', 'desc' => 'Menampilkan data rekap absen bulanan seluruh karyawan (total jam kerja, keterlambatan, hari absen). Contoh: Menghitung total hari terlambat staf toko sebelum rekap gaji bulanan.'],
        'payroll' => ['name' => 'Payroll', 'type' => 'halaman', 'desc' => 'Menghitung otomatis slip gaji bulanan karyawan termasuk gaji pokok, bonus insentif, potongan keterlambatan, dan cetak slip gaji. Contoh: Menghitung gaji bersih staf kasir bulan Juni.', 'danger' => true],
        'mgmt_employees' => ['name' => 'Employees', 'type' => 'halaman', 'desc' => 'Mengelola data induk profil karyawan, tanggal masuk, nomor kontak, serta status aktif/non-aktif karyawan. Contoh: Memperbarui data alamat tinggal staf baru atau me-nonaktifkan staf yang resign.'],
        'mgmt_employee_mutations' => ['name' => 'Mutasi Cabang', 'type' => 'halaman', 'desc' => 'Mengajukan perpindahan tugas kerja karyawan antar outlet/cabang atau kenaikan jabatan. Contoh: Memutasikan seorang barista dari Outlet Malang ke Outlet Surabaya.'],
        'approvals_mutation' => ['name' => 'Persetujuan Mutasi', 'type' => 'modul', 'desc' => 'Menyetujui atau menolak draf mutasi staf antar cabang yang diajukan oleh Manager Area. Contoh: Owner memberikan lampu hijau untuk mutasi staf logistik.', 'danger' => true],
        'mgmt_mutation_flow' => ['name' => 'Alur Approval Mutasi', 'type' => 'halaman', 'desc' => 'Mengatur hierarki alur persetujuan mutasi (siapa saja yang harus menyetujui di level 1, level 2, dll). Contoh: Menentukan bahwa mutasi wajib disetujui HRD dahulu sebelum ke Owner.'],
        'mgmt_users' => ['name' => 'Kelola User', 'type' => 'halaman', 'desc' => 'Mengelola kredensial akun login sistem (Username, Email, Reset Password) untuk seluruh pengguna aplikasi. Contoh: Membuat akun login baru untuk Manager Area.', 'danger' => true],
        'mgmt_positions' => ['name' => 'Jabatan dan Gaji', 'type' => 'halaman', 'desc' => 'Menambah, mengubah, atau menghapus jenis tingkat jabatan di perusahaan. Contoh: Menambahkan nama jabatan baru seperti \'Helper Gudang\' atau \'Lead Barista\'.'],
        'mgmt_departments' => ['name' => 'Departemen', 'type' => 'halaman', 'desc' => 'Mengelola klasifikasi departemen operasional. Contoh: Mendaftarkan divisi/departemen baru seperti \'DEP KITCHEN\' atau \'DEP LOGISTIC\'.'],
        'mgmt_shifts' => ['name' => 'Kelola Shift dan Lembur', 'type' => 'halaman', 'desc' => 'Menentukan jam masuk, jam pulang, dan toleransi waktu pada masing-masing shift kerja toko. Contoh: Mengatur Shift 1 masuk jam 08:00 pulang jam 16:00.'],
        'owner_attendance_settings' => ['name' => 'Pengaturan Absensi', 'type' => 'halaman', 'desc' => 'Mengatur konfigurasi toleransi keterlambatan menit, denda potong gaji terlambat, dan pengaturan radius lokasi GPS toko. Contoh: Mengatur denda terlambat Rp 500 per menit.'],
        'mgmt_outlets' => ['name' => 'Outlets', 'type' => 'halaman', 'desc' => 'Mengelola data identitas outlet fisik, alamat, dan nomor telepon outlet. Contoh: Menambahkan cabang baru \'CyberNova Dev Outlet Cirebon\'.'],
        'owner_outlet_targets' => ['name' => 'Pengaturan Target', 'type' => 'halaman', 'desc' => 'Menentukan target nominal penjualan (omzet) harian atau bulanan untuk tiap-tiap outlet. Contoh: Mengatur target omzet Outlet Bandung sebesar Rp 5.000.000 per hari.'],
        'target_product_settings' => ['name' => 'Pengaturan Target Produk', 'type' => 'halaman', 'desc' => 'Mengatur target penjualan per kata kunci produk IPOS, target qty/nominal, dan cashback.'],
        'target_brand_settings' => ['name' => 'Target Jenis & Merek', 'type' => 'halaman', 'desc' => 'Mengatur target penjualan berbasis jenis dan merek barang (Otomax, IPOS, Tarik Tunai).'],
        'mgmt_system_access' => ['name' => 'Akses Sistem', 'type' => 'halaman', 'desc' => 'Mengatur izin menu (Lihat, Edit, Full) per departemen atau memberikan hak override khusus per user. Contoh: Memberi izin DEP SALES hanya boleh \'Lihat\' menu Kinerja Outlet.', 'danger' => true],
        'owner_complaints' => ['name' => 'Manajemen Pesan', 'type' => 'halaman', 'desc' => 'Membaca semua pesan karyawan, meninjau jawaban HRD/Admin, serta menyetujui penutupan tiket atau melakukan rollback (revisi). Contoh: Owner mengembalikan tiket keluhan AC rusak karena belum diperbaiki.'],
        'sales_reports_laba' => ['name' => 'Report IPOS (Laba)', 'type' => 'halaman', 'desc' => 'Mengunggah file rekapitulasi laba kotor harian yang diekspor dari aplikasi IPOS cabang. Contoh: Kasir mengunggah Excel laba harian IPOS tanggal 7 Juli.'],
        'sales_reports_detail' => ['name' => 'Report IPOS Detail (Produk)', 'type' => 'halaman', 'desc' => 'Mengunggah laporan detail transaksi item barang terjual dari IPOS untuk analisis produk. Contoh: Mengunggah Excel transaksi detail barang untuk melihat item apa saja yang laku.'],
        'upload_otomax' => ['name' => 'Report Otomax', 'type' => 'halaman', 'desc' => 'Mengunggah laporan transaksi server pulsa Otomax untuk pencatatan omzet pulsa. Contoh: Mengupload rekap penjualan pulsa harian.'],
        'upload_tarik_tunai' => ['name' => 'Report Tarik Tunai', 'type' => 'halaman', 'desc' => 'Mengunggah laporan transaksi fee jasa tarik tunai / gesek kartu di toko. Contoh: Kasir mengunggah Excel transaksi gesek debit/kredit bulanan.'],
        'upload_other_income' => ['name' => 'Report Laba Lain Lain', 'type' => 'halaman', 'desc' => 'Mengunggah laporan pemasukan lain di luar penjualan barang utama (misal sewa lapak teras). Contoh: Mencatat uang masuk dari sewa tenant luar.'],
        'performance_sales' => ['name' => 'Performance Sales', 'type' => 'halaman', 'desc' => 'Memantau peringkat pencapaian target penjualan masing-masing staf sales. Contoh: Melihat sales dengan omzet tertinggi bulan ini untuk bonus.'],
        'performance_product' => ['name' => 'Performance Product', 'type' => 'halaman', 'desc' => 'Menganalisa statistik produk paling laku (Fast Moving) atau produk mati yang tidak laku (Slow Moving). Contoh: Mengecek stok barang mati yang harus didiskon.'],
        'my_payslip' => ['name' => 'Slip Gaji Digital', 'type' => 'halaman', 'desc' => 'Mengakses dan mengunduh slip rincian gaji pribadi karyawan per bulan. Contoh: Staf logistik mendownload slip gajinya sendiri.'],
        'my_expense_request' => ['name' => 'Permohonan Beban', 'type' => 'halaman', 'desc' => 'Form bagi staf/kasir untuk mengajukan permohonan dana operasional atau kasbon ke sistem. Contoh: Kasir mengajukan dana beli bensin motor dinas Rp 50.000.'],
        'my_attendance_daily' => ['name' => 'Absensi Harian', 'type' => 'halaman', 'desc' => 'Menu bagi staf untuk melakukan perekaman absen masuk/pulang harian menggunakan deteksi lokasi GPS dan foto kamera. Contoh: Staf melakukan selfie masuk kerja.'],
        'my_attendance_history' => ['name' => 'Riwayat Absensi', 'type' => 'halaman', 'desc' => 'Melihat daftar riwayat log jam masuk, jam pulang, dan status kehadiran pribadi sehari-hari. Contoh: Karyawan mengecek apakah tanggal 5 kemarin terhitung terlambat.'],
        'my_attendance_forgot' => ['name' => 'Permohonan Lupa Absen & Libur', 'type' => 'halaman', 'desc' => 'Mengirim permohonan koreksi absensi jika karyawan lupa melakukan scan absen saat masuk/pulang. Contoh: Mengajukan surat lupa absen masuk karena buru-buru.'],
        'my_attendance_sick' => ['name' => 'Izin Sakit', 'type' => 'halaman', 'desc' => 'Mengirim permohonan izin tidak masuk kerja karena sakit dengan menyertakan foto surat dokter. Contoh: Staf mengupload surat sakit dari puskesmas.'],
        'my_attendance_leave' => ['name' => 'Izin / Cuti', 'type' => 'halaman', 'desc' => 'Mengajukan permohonan cuti tahunan, izin duka, atau keperluan penting lainnya. Contoh: Mengajukan cuti melahirkan atau cuti tahunan.'],
        'my_complaints' => ['name' => 'Buat Pesan', 'type' => 'halaman', 'desc' => 'Mengajukan keluhan/masalah (kerusakan barang, kendala kerja) langsung ke HRD/Gudang. Contoh: Melaporkan printer kasir rusak beserta foto bukti.'],
        'complaints_inbox' => ['name' => 'Kotak Masuk Pesan', 'type' => 'halaman', 'desc' => 'Dashboard bagi Admin/HRD untuk menjawab, merespon, dan menyelesaikan tiket keluhan karyawan. Contoh: HRD membalas keluhan printer rusak dengan info unit pengganti sedang dikirim.'],
        'mgmt_asset_management' => ['name' => 'Manajemen Aset', 'type' => 'halaman', 'desc' => 'Mengelola inventaris aset perusahaan, status, lokasi, penanggung jawab, serta tanggal kedaluwarsa dokumen aset.'],
        'mgmt_brand_expense_limits' => ['name' => 'Limit Anggaran Merek', 'type' => 'halaman', 'desc' => 'Mengatur limit anggaran pengeluaran beban berdasarkan merek produk/cabang.'],
        'my_stock_opname' => ['name' => 'Stock Opname Saya', 'type' => 'halaman', 'desc' => 'Halaman bagi staf/kasir untuk melakukan stock opname barang harian.'],
        'mgmt_stock_opname' => ['name' => 'Rekap Stock Opname', 'type' => 'halaman', 'desc' => 'Melihat rekapitulasi data hasil stock opname harian yang disubmit oleh masing-masing outlet.'],
        'my_sales_visit' => ['name' => 'Kunjungan Sales (Input)', 'type' => 'halaman', 'desc' => 'Formulir input kunjungan toko cabang oleh sales area beserta setoran saldo.'],
        'cs_sales_visit' => ['name' => 'Kunjungan Sales (Verifikasi CS)', 'type' => 'halaman', 'desc' => 'Inbox verifikasi dan approval bukti setoran/foto kunjungan sales oleh Customer Service (CS).'],
        'mgmt_sales_visit' => ['name' => 'Kunjungan Sales (Persetujuan Owner)', 'type' => 'halaman', 'desc' => 'Halaman persetujuan final laporan kunjungan sales area oleh Owner/Direktur.'],
        'owner_approval_flows' => ['name' => 'Pusat Alur Approval', 'type' => 'halaman', 'desc' => 'Pusat pengaturan alur persetujuan berjenjang untuk Beban, Pembelian, Karyawan, Stok Opname, dan Sales Visit.'],
        'my_purchase_request' => ['name' => 'Pengajuan Pembelian', 'type' => 'halaman', 'desc' => 'Form permohonan pengadaan barang/peralatan operasional cabang.'],
        'approvals_purchase' => ['name' => 'Persetujuan Pembelian', 'type' => 'modul', 'desc' => 'Memproses persetujuan atas pengajuan pembelian barang cabang.'],
        'my_recruitment_request' => ['name' => 'Pengajuan Karyawan', 'type' => 'halaman', 'desc' => 'Form permohonan rekrutmen SDM / staf baru cabang.'],
        'approvals_recruitment' => ['name' => 'Persetujuan Karyawan Baru', 'type' => 'modul', 'desc' => 'Memproses persetujuan atas pengajuan rekrutmen staf baru cabang.'],
        'approvals_stock_opname' => ['name' => 'Persetujuan Stok Opname', 'type' => 'modul', 'desc' => 'Memproses persetujuan atas laporan stok opname harian cabang.'],
        'approvals_sales_visit' => ['name' => 'Persetujuan Kunjungan Sales', 'type' => 'modul', 'desc' => 'Memproses persetujuan atas laporan kunjungan sales area.']
    ];

    // State Split-Panel
    public $targetType = 'position'; // 'position', 'user'
    public $targetId = null;           // ID jabatan (int) ATAU ID user (int)

    // State Copy Permissions
    public $showCopyModal = false;
    public $copySourceId = '';

    // Search and filters
    public $permissionsGrouped = [];
    public $search = '';
    public $userSearch = '';
    public $userSearchResults = [];

    // Master lists
    public $positionsList = [];
    public $departmentsList = [];

    public function mount()
    {
        $this->positionsList = Position::select('id', 'title')->orderBy('title')->get()->toArray();

        if (!empty($this->positionsList)) {
            $this->targetId = $this->positionsList[0]['id'];
        }

        $this->syncDynamicPermissions();
        $this->loadPermissions();
    }

    public function updatedSearch()
    {
        $this->loadPermissions();
    }

    public function setTargetType(string $type)
    {
        $this->targetType = $type;
        $this->userSearch = '';
        $this->userSearchResults = [];

        if ($type === 'position') {
            $this->targetId = !empty($this->positionsList) ? $this->positionsList[0]['id'] : null;
        } elseif ($type === 'user') {
            // Coba cari user pertama yang memiliki override, atau null
            $firstWithException = Permission::whereNotNull('allowed_users')
                ->where('allowed_users', '!=', '[]')
                ->first();
            if ($firstWithException && !empty($firstWithException->allowed_users)) {
                $userIds = array_keys($firstWithException->allowed_users);
                $this->targetId = intval($userIds[0]);
            } else {
                $this->targetId = null;
            }
        }
        $this->loadPermissions();
    }

    public function selectTarget($id)
    {
        $this->targetId = $id;
        $this->loadPermissions();
    }

    public function updatedUserSearch()
    {
        if (strlen($this->userSearch) < 2) {
            $this->userSearchResults = [];
            return;
        }

        $this->userSearchResults = User::where('role', '!=', 'owner')
            ->where(function ($query) {
                $query->where('name', 'like', '%' . $this->userSearch . '%')
                      ->orWhere('email', 'like', '%' . $this->userSearch . '%');
            })
            ->limit(5)
            ->get()
            ->toArray();
    }

    public function selectUserOverride($userId)
    {
        $this->targetId = intval($userId);
        $this->userSearch = '';
        $this->userSearchResults = [];
        $this->loadPermissions();
    }

    public function loadPermissions()
    {
        $query = Permission::orderBy('category')->orderBy('menu_name');
        if (!empty($this->search)) {
            $query->where(function($q) {
                $q->where('menu_name', 'like', '%' . $this->search . '%')
                  ->orWhere('menu_key', 'like', '%' . $this->search . '%');
            });
        }
        $allPermissions = $query->get();
        
        $this->permissionsGrouped = [];
        foreach ($allPermissions as $perm) {
            $roles = array_filter($perm->allowed_roles ?: [], function($val) { return !empty($val); });
            $positions = array_filter($perm->allowed_positions ?: [], function($val) { return !empty($val); });
            $users = array_filter($perm->allowed_users ?: [], function($val) { return !empty($val); });

            $translation = self::$menuTranslations[$perm->menu_key] ?? null;
            $displayName = $translation ? $translation['name'] : $perm->menu_name;
            $description = $translation ? $translation['desc'] : 'Akses ke halaman ' . $perm->menu_name;
            $danger = $translation ? ($translation['danger'] ?? false) : false;

            // Dapatkan level akses saat ini untuk target aktif
            $currentLevel = 'none';
            if ($this->targetId) {
                if ($this->targetType === 'department') {
                    $currentLevel = $roles[$this->targetId] ?? 'none';
                } elseif ($this->targetType === 'position') {
                    $currentLevel = $positions[$this->targetId] ?? 'none';
                } elseif ($this->targetType === 'user') {
                    $currentLevel = $users[$this->targetId] ?? 'none';
                }
            }

            $this->permissionsGrouped[$perm->category][] = [
                'menu_key' => $perm->menu_key,
                'menu_name' => $displayName,
                'description' => $description,
                'danger' => $danger,
                'type' => $translation ? ($translation['type'] ?? 'halaman') : 'halaman',
                'category' => $perm->category,
                'current_level' => $currentLevel,
                'roles_count' => count($roles),
                'positions_count' => count($positions),
                'users_count' => count($users),
            ];
        }
    }

    public function setAccessLevel(string $menuKey, string $level)
    {
        if (!$this->targetId) {
            return;
        }

        $perm = Permission::where('menu_key', $menuKey)->first();
        if (!$perm) {
            return;
        }

        if ($this->targetType === 'department') {
            $roles = $perm->allowed_roles ?: [];
            if ($level === 'none') {
                unset($roles[$this->targetId]);
            } else {
                $roles[$this->targetId] = $level;
            }
            $perm->update(['allowed_roles' => $roles]);

            // Sinkronisasi balik ke page_settings dinamis khusus untuk Manajemen Departemen
            if ($menuKey === 'mgmt_departments') {
                $actions = [];
                if ($level === 'full') {
                    $actions = ['view', 'create', 'edit', 'delete'];
                } elseif ($level === 'edit') {
                    $actions = ['view', 'create', 'edit'];
                } elseif ($level === 'view') {
                    $actions = ['view'];
                }

                \App\Models\PageSetting::updateOrCreate(
                    ['page_key' => 'department_mgmt', 'role' => $this->targetId],
                    ['allowed_actions' => $actions]
                );
            }
        } elseif ($this->targetType === 'position') {
            $positions = $perm->allowed_positions ?: [];
            $positions[$this->targetId] = $level;
            $perm->update(['allowed_positions' => $positions]);
        } elseif ($this->targetType === 'user') {
            $users = $perm->allowed_users ?: [];
            $users[$this->targetId] = $level;
            $perm->update(['allowed_users' => $users]);
        }

        $this->loadPermissions();
        $this->dispatch('notify', message: 'Akses berhasil diperbarui!', type: 'success');
    }

    public function openCopyModal()
    {
        $this->copySourceId = '';
        $this->showCopyModal = true;
    }

    public function executeCopyPermissions()
    {
        if (empty($this->copySourceId)) {
            $this->dispatch('notify', message: 'Pilih sumber salin akses terlebih dahulu!', type: 'error');
            return;
        }

        if ($this->copySourceId == $this->targetId) {
            $this->dispatch('notify', message: 'Sumber dan tujuan salin akses tidak boleh sama!', type: 'error');
            return;
        }

        $permissions = Permission::all();
        foreach ($permissions as $perm) {
            if ($this->targetType === 'position') {
                $positions = $perm->allowed_positions ?: [];
                $sourceLevel = $positions[$this->copySourceId] ?? 'none';
                if ($sourceLevel === 'none') {
                    unset($positions[$this->targetId]);
                } else {
                    $positions[$this->targetId] = $sourceLevel;
                }
                $perm->update(['allowed_positions' => $positions]);
            }
        }

        $this->showCopyModal = false;
        $this->loadPermissions();
        $this->dispatch('notify', message: 'Akses berhasil disalin!', type: 'success');
    }

    private function syncDynamicPermissions()
    {
        $routes = \Route::getRoutes()->getRoutesByMethod()['GET'] ?? [];
        $syncedKeys = [];

        foreach ($routes as $route) {
            $uri = trim($route->uri(), '/');
            
            // We only care about owner, manager, employee, cs, assets, dashboard, and profile routes
            $isTargetRoute = str_starts_with($uri, 'owner/') || 
                             str_starts_with($uri, 'manager/') || 
                             str_starts_with($uri, 'employee/') || 
                             str_starts_with($uri, 'cs/') || 
                             $uri === 'assets' ||
                             $uri === 'dashboard' ||
                             $uri === 'profile' ||
                             $uri === 'complaints/inbox';

            if (!$isTargetRoute) {
                continue;
            }

            // Exclude parameters/wildcards in routes (like profile or custom dynamic endpoints)
            if (str_contains($uri, '{')) {
                continue;
            }

            // Determine menu key dynamically using middleware helper
            $menuKey = \App\Http\Middleware\SystemAccessMiddleware::getMenuKeyFromPath($uri);
            if (!$menuKey) {
                $menuKey = str_replace(['/', '-'], '_', $uri);
            }

            $syncedKeys[] = $menuKey;

            // Determine category
            $category = 'management';
            if ($uri === 'dashboard' || str_starts_with($uri, 'owner/performance-') || $uri === 'owner/kpi') {
                $category = 'overview';
            } elseif (str_starts_with($uri, 'owner/finance/report') || str_starts_with($uri, 'owner/finance/ledger') || str_starts_with($uri, 'owner/finance/profit-loss') || $uri === 'owner/finance' || $uri === 'owner/approvals' || $uri === 'owner/payroll' || $uri === 'manager/finance' || $uri === 'manager/approvals') {
                $category = 'financial';
            } elseif (str_starts_with($uri, 'owner/attendance-approvals') || str_starts_with($uri, 'owner/mutation-approvals') || str_starts_with($uri, 'manager/attendance-approvals') || str_starts_with($uri, 'manager/mutation-approvals')) {
                $category = 'approval';
            } elseif (str_starts_with($uri, 'owner/upload-report/')) {
                $category = 'upload_report';
            } elseif (str_starts_with($uri, 'employee/attendance') || str_starts_with($uri, 'employee/forgot') || str_starts_with($uri, 'employee/sick') || str_starts_with($uri, 'employee/leave')) {
                $category = 'my_attendance';
            } elseif (str_starts_with($uri, 'employee/stock-opname') || str_starts_with($uri, 'owner/stock-opname')) {
                $category = 'stock_opname';
            } elseif (str_starts_with($uri, 'employee/complaints') || $uri === 'complaints/inbox' || str_starts_with($uri, 'owner/complaints')) {
                $category = 'keluh_kesah';
            } elseif ($uri === 'assets') {
                $category = 'asset_management';
            } elseif (str_starts_with($uri, 'employee/sales-visit') || str_starts_with($uri, 'cs/sales-visit') || str_starts_with($uri, 'owner/sales-visit')) {
                $category = 'sales_visit';
            } elseif (str_starts_with($uri, 'employee/') || $uri === 'profile') {
                $category = 'self_service';
            }

            // Determine menu name
            $menuName = $route->getName() ?: '';
            if ($menuName) {
                $menuName = ucwords(str_replace(['.', '-'], ' ', $menuName));
            } else {
                $lastSegment = basename($uri);
                $menuName = ucwords(str_replace(['-', '_'], ' ', $lastSegment));
            }

            // Ensure name is clean
            if (empty($menuName)) {
                $menuName = ucwords(str_replace(['/', '-', '_'], ' ', $uri));
            }

            // Update or create permission to ensure category is always synced
            $perm = Permission::where('menu_key', $menuKey)->first();
            if ($perm) {
                if ($perm->category !== $category) {
                    $perm->update(['category' => $category]);
                }
            } else {
                Permission::create([
                    'menu_key' => $menuKey,
                    'menu_name' => $menuName,
                    'category' => $category,
                    'allowed_roles' => [],
                    'allowed_positions' => [],
                    'allowed_users' => []
                ]);
            }
        }

        // Hapus all orphan/trash permission records
        if (!empty($syncedKeys)) {
            Permission::whereNotIn('menu_key', $syncedKeys)->delete();
        }
    }

    public function render()
    {
        $targetName = '';
        if ($this->targetId) {
            if ($this->targetType === 'department') {
                $targetName = $this->targetId;
            } elseif ($this->targetType === 'position') {
                $pos = Position::find($this->targetId);
                $targetName = $pos ? $pos->title : 'Unknown';
            } elseif ($this->targetType === 'user') {
                $u = User::find($this->targetId);
                $targetName = $u ? $u->name : 'Unknown';
            }
        }

        // Cari user yang memiliki override permission untuk didaftarkan di panel kiri
        $allWithOverrides = Permission::whereNotNull('allowed_users')
            ->where('allowed_users', '!=', '[]')
            ->get();
        $overrideUserIds = [];
        foreach ($allWithOverrides as $p) {
            if (!empty($p->allowed_users)) {
                foreach (array_keys($p->allowed_users) as $uid) {
                    $overrideUserIds[] = intval($uid);
                }
            }
        }
        $overrideUserIds = array_unique($overrideUserIds);
        
        $usersList = [];
        if (!empty($overrideUserIds)) {
            $usersList = User::whereIn('id', $overrideUserIds)->get()->toArray();
        }

        // Tambahkan user aktif terpilih jika belum masuk di list override
        if ($this->targetType === 'user' && $this->targetId && !in_array($this->targetId, $overrideUserIds)) {
            $activeUser = User::find($this->targetId);
            if ($activeUser) {
                $usersList[] = $activeUser->toArray();
            }
        }

        return view('livewire.owner.system-access', [
            'usersList' => $usersList,
            'targetName' => $targetName
        ]);
    }
}
