<?php

namespace App\Livewire\Employee;

use App\Models\SalesVisit;
use App\Models\Outlet;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class SalesVisitForm extends Component {
    use WithFileUploads;

    public $outlet_id;
    public $date;
    public $shop_attendant_1;
    public $shop_attendant_2;
    public $deposit_amount = 0;
    public $deposit_amount_display = '';
    public $deposit_proof_img;
    public $visit_photos = []; // Array path foto di database
    public $new_visit_photo; // Temporary upload holder

    public $is_order_sent = 'ya';
    public $is_voucher_suspicious = 'Tidak';
    public $is_expired_checked = 'YA';
    public $expired_card_found;
    public $shop_capital_amount = 0;
    public $shop_capital_amount_display = '';
    public $is_capital_safe = 'Aman';
    public $capital_remaining = 0;
    public $capital_remaining_display = '';
    public $is_goods_displayed = 'Aman';
    public $is_stock_safe = 'Ya';
    public $display_loss_notes;
    public $is_shop_clean = 'Aman';
    public $is_trash_clean = 'Aman';

    public $is_receivable_checked = 'Ya';
    public $receivable_notes;

    public $is_well_dressed = 'Ya! Memakai Seragam Kerja';
    public $is_offering_products = 'Ya';
    public $is_prime_service = 'Ya';
    public $is_product_knowledge_good = 'Ya';
    public $questioned_product;
    public $general_notes;

    public $server_dept_notes;
    public $warehouse_dept_notes;
    public $sales_manager_notes;
    public $trainer_notes;

    public array $deptNotes = []; // Menyimpan list catatan dinamis: [['department_id' => '', 'notes' => '']]

    public function addDeptNote(): void
    {
        $this->deptNotes[] = [
            'department_id' => '',
            'notes' => ''
        ];
    }

    public function removeDeptNote(int $index): void
    {
        unset($this->deptNotes[$index]);
        $this->deptNotes = array_values($this->deptNotes);
    }

    public $showForm = false;

    protected $rules = [
        'outlet_id' => 'required|exists:outlets,id',
        'date' => 'required|date|before_or_equal:today',
        'shop_attendant_1' => 'required|string|max:100',
        'shop_attendant_2' => 'nullable|string|max:100',
        'deposit_amount' => 'required|numeric|min:0',
        'deposit_proof_img' => 'nullable|image|max:12288',
        'shop_capital_amount' => 'required|numeric|min:0',
        'capital_remaining' => 'required|numeric|min:0',
    ];

    public function mount() {
        $this->date = now()->format('Y-m-d');
        // Set default outlet if employee belongs to one
        $employee = Auth::user()->employee;
        if ($employee) {
            $this->outlet_id = $employee->outlet_id;
        }
    }

    private function updateNumericField(string $fieldName, $value): void {
        $raw = preg_replace('/[^0-9]/', '', $value);
        if ($raw !== '') {
            $val = (float)$raw;
            $this->{$fieldName} = $val;
            $this->{$fieldName . '_display'} = number_format((int)$raw, 0, ',', '.');
        } else {
            $this->{$fieldName} = 0;
            $this->{$fieldName . '_display'} = '';
        }
    }

    public function updatedDepositAmountDisplay($val) { $this->updateNumericField('deposit_amount', $val); }
    public function updatedShopCapitalAmountDisplay($val) { $this->updateNumericField('shop_capital_amount', $val); }
    public function updatedCapitalRemainingDisplay($val) { $this->updateNumericField('capital_remaining', $val); }

    public function updatedOutletId()
    {
        $this->shop_attendant_1 = null;
        $this->shop_attendant_2 = null;
    }

    public $editingVisitId;

    public function editVisit($id) {
        $visit = SalesVisit::findOrFail($id);
        if ($visit->status !== 'rollback' && $visit->status !== 'rollback_sales') {
            session()->flash('error', 'Hanya laporan dengan status Rollback yang dapat diedit kembali.');
            return;
        }

        $this->editingVisitId = $visit->id;
        $this->outlet_id = $visit->outlet_id;
        $this->date = $visit->date->format('Y-m-d');
        $this->shop_attendant_1 = $visit->shop_attendant_1;
        $this->shop_attendant_2 = $visit->shop_attendant_2;
        
        $this->deposit_amount = $visit->deposit_amount;
        $this->deposit_amount_display = number_format((int)$visit->deposit_amount, 0, ',', '.');
        
        $this->is_order_sent = $visit->is_order_sent;
        $this->is_voucher_suspicious = $visit->is_voucher_suspicious;
        $this->is_expired_checked = $visit->is_expired_checked;
        $this->expired_card_found = $visit->expired_card_found;

        $this->shop_capital_amount = $visit->shop_capital_amount;
        $this->shop_capital_amount_display = number_format((int)$visit->shop_capital_amount, 0, ',', '.');
        
        $this->is_capital_safe = $visit->is_capital_safe;
        
        $this->capital_remaining = $visit->capital_remaining;
        $this->capital_remaining_display = number_format((int)$visit->capital_remaining, 0, ',', '.');

        $this->is_goods_displayed = $visit->is_goods_displayed;
        $this->is_stock_safe = $visit->is_stock_safe;
        $this->display_loss_notes = $visit->display_loss_notes;
        $this->is_shop_clean = $visit->is_shop_clean;
        $this->is_trash_clean = $visit->is_trash_clean;
        $this->is_receivable_checked = $visit->is_receivable_checked;
        $this->receivable_notes = $visit->receivable_notes;
        $this->is_well_dressed = $visit->is_well_dressed;
        $this->is_offering_products = $visit->is_offering_products;
        $this->is_prime_service = $visit->is_prime_service;
        $this->is_product_knowledge_good = $visit->is_product_knowledge_good;
        $this->questioned_product = $visit->questioned_product;
        $this->general_notes = $visit->general_notes;
        
        $this->server_dept_notes = $visit->server_dept_notes;
        $this->warehouse_dept_notes = $visit->warehouse_dept_notes;
        $this->sales_manager_notes = $visit->sales_manager_notes;
        $this->trainer_notes = $visit->trainer_notes;
        
        $this->visit_photos = is_array($visit->visit_photo_img) ? $visit->visit_photo_img : ($visit->visit_photo_img ? [$visit->visit_photo_img] : []);

        $this->showForm = true;
    }

    public function removePhoto($index) {
        if (isset($this->visit_photos[$index])) {
            unset($this->visit_photos[$index]);
            $this->visit_photos = array_values($this->visit_photos);
        }
    }

    public function addPhoto($path) {
        if ($this->new_visit_photo) {
            $permanentPath = $this->new_visit_photo->store('visit_photos', 'public');
            $this->visit_photos[] = $permanentPath;
            $this->new_visit_photo = null;
        }
    }

    public function submitVisit() {
        $rules = $this->rules;
        $this->validate($rules);

        $employee = Auth::user()->employee;
        if (!$employee) {
            session()->flash('error', 'Karyawan tidak terdaftar.');
            return;
        }

        // Validasi minimal ada 1 foto kunjungan etalase
        if (empty($this->visit_photos)) {
            $this->addError('new_visit_photo', 'Wajib mengambil minimal 1 foto kunjungan etalase.');
            return;
        }

        $proofPath = null;
        if ($this->deposit_proof_img) {
            $proofPath = $this->deposit_proof_img->store('visit_proofs', 'public');
        }

        if ($this->editingVisitId) {
            $visit = SalesVisit::findOrFail($this->editingVisitId);
            $targetStatus = $visit->status === 'rollback_sales' ? 'pending_cs' : 'pending_cs';
            $updateData = [
                'outlet_id' => $this->outlet_id,
                'date' => $this->date,
                'shop_attendant_1' => $this->shop_attendant_1,
                'shop_attendant_2' => $this->shop_attendant_2,
                'deposit_amount' => $this->deposit_amount,
                'is_order_sent' => $this->is_order_sent,
                'is_voucher_suspicious' => $this->is_voucher_suspicious,
                'is_expired_checked' => $this->is_expired_checked,
                'expired_card_found' => $this->expired_card_found,
                'shop_capital_amount' => $this->shop_capital_amount,
                'is_capital_safe' => $this->is_capital_safe,
                'capital_remaining' => $this->capital_remaining,
                'is_goods_displayed' => $this->is_goods_displayed,
                'is_stock_safe' => $this->is_stock_safe,
                'display_loss_notes' => $this->display_loss_notes,
                'is_shop_clean' => $this->is_shop_clean,
                'is_trash_clean' => $this->is_trash_clean,
                'is_receivable_checked' => $this->is_receivable_checked,
                'receivable_notes' => $this->receivable_notes,
                'is_well_dressed' => $this->is_well_dressed,
                'is_offering_products' => $this->is_offering_products,
                'is_prime_service' => $this->is_prime_service,
                'is_product_knowledge_good' => $this->is_product_knowledge_good,
                'questioned_product' => $this->questioned_product,
                'general_notes' => $this->general_notes,
                'server_dept_notes' => $this->server_dept_notes,
                'warehouse_dept_notes' => $this->warehouse_dept_notes,
                'sales_manager_notes' => $this->sales_manager_notes,
                'trainer_notes' => $this->trainer_notes,
                'status' => 'pending_cs', // Rollback tetap kembali ke CS untuk verifikasi
                'visit_photo_img' => $this->visit_photos,
            ];
            if ($proofPath) {
                $updateData['deposit_proof_img'] = $proofPath;
            }
            $visit->update($updateData);
            UniversalApprovalService::initApproval($visit, 'sales_visit');
            $this->editingVisitId = null;
        } else {
            $visit = SalesVisit::create([
                'employee_id' => $employee->id,
                'outlet_id' => $this->outlet_id,
                'date' => $this->date,
                'shop_attendant_1' => $this->shop_attendant_1,
                'shop_attendant_2' => $this->shop_attendant_2,
                'deposit_amount' => $this->deposit_amount,
                'deposit_proof_img' => $proofPath,
                'visit_photo_img' => $this->visit_photos,
                'is_order_sent' => $this->is_order_sent,
                'is_voucher_suspicious' => $this->is_voucher_suspicious,
                'is_expired_checked' => $this->is_expired_checked,
                'expired_card_found' => $this->expired_card_found,
                'shop_capital_amount' => $this->shop_capital_amount,
                'is_capital_safe' => $this->is_capital_safe,
                'capital_remaining' => $this->capital_remaining,
                'is_goods_displayed' => $this->is_goods_displayed,
                'is_stock_safe' => $this->is_stock_safe,
                'display_loss_notes' => $this->display_loss_notes,
                'is_shop_clean' => $this->is_shop_clean,
                'is_trash_clean' => $this->is_trash_clean,
                'is_receivable_checked' => $this->is_receivable_checked,
                'receivable_notes' => $this->receivable_notes,
                'is_well_dressed' => $this->is_well_dressed,
                'is_offering_products' => $this->is_offering_products,
                'is_prime_service' => $this->is_prime_service,
                'is_product_knowledge_good' => $this->is_product_knowledge_good,
                'questioned_product' => $this->questioned_product,
                'general_notes' => $this->general_notes,
                'server_dept_notes' => $this->server_dept_notes,
                'warehouse_dept_notes' => $this->warehouse_dept_notes,
                'sales_manager_notes' => $this->sales_manager_notes,
                'trainer_notes' => $this->trainer_notes,
                'status' => 'pending',
                'current_step_order' => 1,
            ]);
            UniversalApprovalService::initApproval($visit, 'sales_visit');
        }

        // AUTO-CREATE KELUH KESAH (COMPLAINT) SECARA DINAMIS & TEPAT SASARAN
        $complaintService = new \App\Services\ComplaintService();
        foreach ($this->deptNotes as $item) {
            if (!empty($item['department_id']) && !empty(trim($item['notes']))) {
                $targetDept = \App\Models\Department::find($item['department_id']);
                if ($targetDept) {
                    $complaintService->create($employee, [
                        'target_type' => 'department',
                        'target_id'   => $targetDept->id,
                        'urgency'     => 'medium',
                        'subject'     => "Catatan Kunjungan {$visit->visit_no} untuk " . $targetDept->name,
                        'body'        => $item['notes'],
                        'targets'     => [
                            ['type' => 'department', 'id' => $targetDept->id]
                        ]
                    ]);
                }
            }
        }

        $this->reset([
            'shop_attendant_1', 'shop_attendant_2', 'deposit_amount', 'deposit_amount_display', 'deposit_proof_img', 'visit_photos',
            'expired_card_found', 'shop_capital_amount', 'shop_capital_amount_display', 'capital_remaining', 'capital_remaining_display',
            'display_loss_notes', 'receivable_notes', 'questioned_product', 'server_dept_notes', 'warehouse_dept_notes',
            'sales_manager_notes', 'trainer_notes', 'deptNotes'
        ]);
        
        $this->showForm = false;
        session()->flash('success', 'Laporan kunjungan sales berhasil dikirim ke CS.');
    }

    public function getShopAttendantsProperty()
    {
        if (!$this->outlet_id) {
            return collect();
        }

        return \App\Models\Employee::where('outlet_id', $this->outlet_id)
            ->with('user')
            ->get()
            ->map(function ($emp) {
                return [
                    'id' => $emp->id,
                    'name' => $emp->user ? $emp->user->name : $emp->employee_code,
                ];
            })
            ->sortBy('name');
    }

    // Properti filter dinamis untuk list sales area
    public $filterDate;
    public $filterMonth;
    public $filterOutletId;
    public $activeTab = 'all';

    protected $queryString = [
        'filterDate' => ['except' => ''],
        'filterMonth' => ['except' => ''],
        'filterOutletId' => ['except' => ''],
        'activeTab' => ['except' => 'all'],
    ];

    public function exportExcel() {
        $employee = Auth::user()->employee;
        if (!$employee) {
            session()->flash('error', 'Data karyawan tidak ditemukan.');
            return;
        }

        $query = SalesVisit::where('employee_id', $employee->id)->with(['outlet', 'csVerifier', 'approvedByOwner']);

        if ($this->filterDate) {
            $query->whereDate('date', $this->filterDate);
        }
        if ($this->filterMonth) {
            $query->whereMonth('date', $this->filterMonth);
        }
        if ($this->filterOutletId) {
            $query->where('outlet_id', $this->filterOutletId);
        }

        $data = $query->orderBy('date', 'desc')->get();

        $periode = 'Semua Periode';
        if ($this->filterDate) {
            $periode = \Carbon\Carbon::parse($this->filterDate)->translatedFormat('d F Y');
        } elseif ($this->filterMonth) {
            $periode = 'Bulan ' . \Carbon\Carbon::create()->month($this->filterMonth)->translatedFormat('F') . ' ' . now()->year;
        }

        $outletName = 'Semua Cabang';
        if ($this->filterOutletId) {
            $outletName = optional(\App\Models\Outlet::find($this->filterOutletId))->name ?? 'Cabang';
        }

        // Generate HTML Table for premium Excel design
        $html = '
        <h3>LAPORAN KUNJUNGAN SALES - CyberNova Dev</h3>
        <p><b>Karyawan:</b> ' . Auth::user()->name . '<br><b>Periode:</b> ' . $periode . '<br><b>Cabang/Outlet:</b> ' . $outletName . '<br><b>Tanggal Unduh:</b> ' . now()->translatedFormat('d M Y H:i') . '</p>
        <table border="1" style="border-collapse:collapse; font-family:sans-serif; font-size:11px;">
            <thead>
                <tr style="background-color:#0f172a; color:white; font-weight:bold; text-align:center;">
                    <th style="padding:8px;">No. Kunjungan</th>
                    <th style="padding:8px;">Tanggal</th>
                    <th style="padding:8px;">Sales Area</th>
                    <th style="padding:8px;">Cabang</th>
                    <th style="padding:8px;">Pramuniaga 1</th>
                    <th style="padding:8px;">Pramuniaga 2</th>
                    <th style="padding:8px;">Setoran Uang</th>
                    <th style="padding:8px;">Modal Toko</th>
                    <th style="padding:8px;">Sisa Modal</th>
                    <th style="padding:8px;">Modal Aman?</th>
                    <th style="padding:8px;">Kerapian Seragam?</th>
                    <th style="padding:8px;">Penawaran Produk?</th>
                    <th style="padding:8px;">Pelayanan Prima?</th>
                    <th style="padding:8px;">Product Knowledge?</th>
                    <th style="padding:8px;">Produk Ditanyakan</th>
                    <th style="padding:8px;">Display Rapi?</th>
                    <th style="padding:8px;">Stok Aman?</th>
                    <th style="padding:8px;">Catatan Kehilangan</th>
                    <th style="padding:8px;">Toko Bersih?</th>
                    <th style="padding:8px;">Sampah Bersih?</th>
                    <th style="padding:8px;">Cek Piutang?</th>
                    <th style="padding:8px;">Catatan Piutang</th>
                    <th style="padding:8px;">Cek Expired?</th>
                    <th style="padding:8px;">Kartu Expired Temuan</th>
                    <th style="padding:8px;">Catatan Trainer</th>
                    <th style="padding:8px;">Catatan Manager</th>
                    <th style="padding:8px;">Catatan CS/Owner</th>
                    <th style="padding:8px;">Status Approval</th>
                    <th style="padding:8px;">Diverifikasi CS</th>
                    <th style="padding:8px;">Disetujui Owner</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($data as $v) {
            $statusLabel = match($v->status) {
                'pending_cs' => 'Menunggu CS',
                'pending_manager' => 'Menunggu Manager',
                'pending_owner' => 'Menunggu Owner',
                'approved' => 'Approved',
                'rejected' => 'Ditolak',
                'rollback' => 'Rollback',
                'rollback_sales' => 'Rollback Sales',
                default => $v->status
            };

            $html .= '<tr>
                <td style="padding:6px; font-family:monospace; font-weight:bold;">' . $v->visit_no . '</td>
                <td style="padding:6px;">' . ($v->date ? $v->date->translatedFormat('d M Y') : '-') . '</td>
                <td style="padding:6px;">' . (Auth::user()->name) . '</td>
                <td style="padding:6px;">' . ($v->outlet->name ?? 'OFFICE') . '</td>
                <td style="padding:6px;">' . ($v->shop_attendant_1 ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->shop_attendant_2 ?? '-') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->deposit_amount, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->shop_capital_amount, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->capital_remaining, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_capital_safe ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_well_dressed ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_offering_products ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_prime_service ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_product_knowledge_good ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->questioned_product ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_goods_displayed ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_stock_safe ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->display_loss_notes ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_shop_clean ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_trash_clean ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_receivable_checked ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->receivable_notes ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_expired_checked ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->expired_card_found ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->trainer_notes ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->sales_manager_notes ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->cs_notes ?? '-') . '</td>
                <td style="padding:6px; font-weight:bold; text-align:center;">' . $statusLabel . '</td>
                <td style="padding:6px;">' . ($v->csVerifier->name ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->approvedByOwner->name ?? '-') . '</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $filename = 'Laporan_Kunjungan_Sales_' . date('Ymd_His') . '.xls';
        
        return response($html)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function render() {
        $visits = collect();
        $employee = Auth::user()->employee;
        if ($employee) {
            $query = SalesVisit::where('employee_id', $employee->id)->with('outlet');

            // Filter dinamis tanggal & bulan & cabang
            if ($this->filterDate) {
                $query->whereDate('date', $this->filterDate);
            }
            if ($this->filterMonth) {
                $query->whereMonth('date', $this->filterMonth);
            }
            if ($this->filterOutletId) {
                $query->where('outlet_id', $this->filterOutletId);
            }

            $visits = $query->orderBy('date', 'desc')->paginate(12);
        }

        return view('livewire.employee.sales-visit-form', [
            'visits' => $visits,
            'outlets' => Outlet::orderBy('code')->get()
        ]);
    }
}
