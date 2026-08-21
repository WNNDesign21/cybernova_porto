<?php

namespace App\Livewire\Owner;

use App\Models\SalesVisit;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SalesVisitApproval extends Component {
    use WithPagination;

    public $selectedVisitId;
    public $showDetailModal = false;

    // Properti CS & Owner notes
    public $owner_notes;

    // Bulk selection states
    public $selectedIds = [];
    public $selectAll = false;

    public function updatedSelectAll($value) {
        if ($value) {
            $this->selectedIds = SalesVisit::where('status', 'pending_owner')
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    public function approveSelected() {
        if (empty($this->selectedIds)) {
            session()->flash('error', 'Pilih laporan kunjungan terlebih dahulu.');
            return;
        }

        $count = 0;
        foreach ($this->selectedIds as $id) {
            $visit = SalesVisit::find($id);
            if ($visit && $visit->status === 'pending_owner') {
                $disposition = $visit->disposition_history ?: [];
                $disposition[] = [
                    'user_name' => Auth::user()->name,
                    'role' => 'Owner / Direktur',
                    'action' => 'Setujui & Approve (Bulk)',
                    'notes' => 'Disetujui secara masal oleh Direktur.',
                    'time' => now()->toDateTimeString(),
                ];

                $visit->update([
                    'status' => 'approved',
                    'cs_notes' => 'Disetujui secara masal.',
                    'disposition_history' => $disposition,
                    'approved_by_owner_id' => Auth::id(),
                    'approved_at' => now(),
                ]);
                $count++;
            }
        }

        $this->reset(['selectedIds', 'selectAll']);
        session()->flash('success', "Berhasil menyetujui secara masal $count laporan kunjungan sales.");
    }

    public function openDetail($id) {
        $this->selectedVisitId = $id;
        $visit = SalesVisit::findOrFail($id);
        $this->owner_notes = $visit->cs_notes; // load catatan CS sebelumnya sebagai default/temp jika ada
        $this->showDetailModal = true;
    }

    public function approveVisit($id) {
        $visit = SalesVisit::findOrFail($id);

        $this->validate([
            'owner_notes' => 'required|string|min:5',
        ], [
            'owner_notes.required' => 'Catatan persetujuan Owner wajib diisi (minimal 5 karakter).',
        ]);

        $disposition = $visit->disposition_history ?: [];
        $disposition[] = [
            'user_name' => Auth::user()->name,
            'role' => 'Owner / Direktur',
            'action' => 'Setujui & Approve',
            'notes' => $this->owner_notes,
            'time' => now()->toDateTimeString(),
        ];

        $visit->update([
            'status' => 'approved',
            'cs_notes' => $this->owner_notes, // Simpan disposisi catatan owner di kolom cs_notes
            'disposition_history' => $disposition,
            'approved_by_owner_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' telah DISETUJUI secara final.');
    }

    public function rejectVisit($id) {
        $visit = SalesVisit::findOrFail($id);

        $this->validate([
            'owner_notes' => 'required|string|min:5',
        ], [
            'owner_notes.required' => 'Catatan alasan penolakan Owner wajib diisi (minimal 5 karakter).',
        ]);

        $disposition = $visit->disposition_history ?: [];
        $disposition[] = [
            'user_name' => Auth::user()->name,
            'role' => 'Owner / Direktur',
            'action' => 'Tolak Laporan',
            'notes' => $this->owner_notes,
            'time' => now()->toDateTimeString(),
        ];

        $visit->update([
            'status' => 'rejected',
            'cs_notes' => $this->owner_notes,
            'disposition_history' => $disposition,
        ]);

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' telah DITOLAK.');
    }

    public function rollbackToCS($id) {
        $visit = SalesVisit::findOrFail($id);

        $this->validate([
            'owner_notes' => 'required|string|min:5',
        ], [
            'owner_notes.required' => 'Catatan alasan rollback ke CS wajib diisi (minimal 5 karakter).',
        ]);

        $disposition = $visit->disposition_history ?: [];
        $disposition[] = [
            'user_name' => Auth::user()->name,
            'role' => 'Owner / Direktur',
            'action' => 'Rollback ke CS',
            'notes' => $this->owner_notes,
            'time' => now()->toDateTimeString(),
        ];

        $visit->update([
            'status' => 'pending_manager', // Kembalikan ke inbox Manager Sales terlebih dahulu
            'cs_notes' => $this->owner_notes,
            'disposition_history' => $disposition,
        ]);

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' berhasil DI-ROLLBACK ke Manager Sales.');
    }

    public function rollbackToSales($id) {
        $visit = SalesVisit::findOrFail($id);

        $this->validate([
            'owner_notes' => 'required|string|min:5',
        ], [
            'owner_notes.required' => 'Catatan alasan rollback ke Sales Area wajib diisi (minimal 5 karakter).',
        ]);

        $disposition = $visit->disposition_history ?: [];
        $disposition[] = [
            'user_name' => Auth::user()->name,
            'role' => 'Owner / Direktur',
            'action' => 'Rollback ke Sales Area',
            'notes' => $this->owner_notes,
            'time' => now()->toDateTimeString(),
        ];

        $visit->update([
            'status' => 'rollback_sales', // Status khusus rollback owner ke sales area
            'cs_notes' => $this->owner_notes,
            'disposition_history' => $disposition,
        ]);

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' berhasil DI-ROLLBACK langsung ke Sales Area.');
    }

    // Properti filter dinamis
    public $filterDate;
    public $filterMonth;
    public $filterOutletId;
    public $activeTab = 'pending_owner';

    protected $queryString = [
        'filterDate' => ['except' => ''],
        'filterMonth' => ['except' => ''],
        'filterOutletId' => ['except' => ''],
        'activeTab' => ['except' => 'pending_owner'],
    ];

    public function mount() {
        $this->filterMonth = now()->month;
        \App\Services\UniversalApprovalService::syncSalesVisitApprovalLogs();
    }

    public function exportExcel() {
        $query = SalesVisit::with(['employee.user', 'outlet', 'csVerifier', 'approvedByOwner']);

        // Terapkan Filter yang sama
        if ($this->activeTab === 'pending_owner') {
            $query->where('status', 'pending_owner');
        } elseif ($this->activeTab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($this->activeTab === 'rejected') {
            $query->where('status', 'rejected');
        } else {
            $query->whereIn('status', ['pending_cs', 'pending_manager', 'pending_owner', 'approved', 'rejected', 'rollback', 'rollback_sales']);
        }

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
        <p><b>Periode:</b> ' . $periode . '<br><b>Cabang/Outlet:</b> ' . $outletName . '<br><b>Tanggal Unduh:</b> ' . now()->translatedFormat('d M Y H:i') . '</p>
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
                <td style="padding:6px;">' . ($v->employee->user->name ?? '-') . '</td>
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
        $query = SalesVisit::with(['employee.user', 'outlet', 'csVerifier']);

        // Filter tab status
        if ($this->activeTab === 'pending_owner') {
            $query->whereIn('status', ['pending', 'pending_owner']);
        } elseif ($this->activeTab === 'pending_cs') {
            $query->whereIn('status', ['pending', 'pending_cs']);
        } elseif ($this->activeTab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($this->activeTab === 'rejected') {
            $query->where('status', 'rejected');
        } else {
            $query->whereIn('status', ['pending', 'pending_cs', 'pending_manager', 'pending_owner', 'approved', 'rejected', 'rollback', 'rollback_sales']);
        }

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

        $selectedVisit = $this->selectedVisitId 
            ? SalesVisit::with(['employee.user', 'outlet', 'csVerifier', 'csEditor'])->find($this->selectedVisitId) 
            : null;

        $outlets = \App\Models\Outlet::orderBy('name')->get();

        return view('livewire.owner.sales-visit-approval', [
            'visits' => $visits,
            'selectedVisit' => $selectedVisit,
            'outlets' => $outlets,
        ]);
    }
}
