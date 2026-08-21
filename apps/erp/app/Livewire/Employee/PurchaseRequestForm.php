<?php

namespace App\Livewire\Employee;

use App\Models\ExpensePaymentMethod;
use App\Models\Outlet;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class PurchaseRequestForm extends Component
{
    use WithFileUploads;

    public $date_from;
    public $ipos_transaction_no;
    public $amount;
    public $amount_display = '';
    public $supplier_name = '';
    public $searchSupplier = '';
    public $payment_method = '';
    public $description = '';
    public $evidence_img;

    public bool   $showModal = false;
    public bool   $isEdit = false;
    public ?int   $editingRequestId = null;
    public ?string $existingAttachmentUrl = null;
    public ?string $activeRollbackNotes = null;

    protected array $rules = [
        'date_from'      => 'required|date',
        'amount'         => 'required|numeric|min:1',
        'supplier_name'  => 'required|string|max:255',
        'payment_method' => 'required|string|max:255',
        'description'    => 'nullable|string',
        'evidence_img'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
    ];

    protected array $messages = [
        'date_from.required'      => 'Tanggal pemakaian wajib diisi.',
        'amount.required'         => 'Nominal pengeluaran wajib diisi.',
        'amount.min'              => 'Nominal pengeluaran minimal Rp 1.',
        'supplier_name.required'  => 'Nama suplier wajib dipilih atau diisi.',
        'payment_method.required' => 'Metode pembayaran (Sumber Kas) wajib dipilih.',
    ];

    public function mount(): void
    {
        $this->date_from = now()->format('Y-m-d');
    }

    public function updatedAmountDisplay($value): void
    {
        $raw = preg_replace('/[^0-9]/', '', (string)$value);
        if ($raw !== '') {
            $this->amount = (float)$raw;
            $this->amount_display = number_format((int)$raw, 0, ',', '.');
        } else {
            $this->amount = null;
            $this->amount_display = '';
        }
    }

    public function updatedIposTransactionNo($value): void
    {
        $this->ipos_transaction_no = strtoupper(trim(preg_replace('/\s+/', '', (string)$value)));
    }

    public function openCreateModal(): void
    {
        $this->reset(['amount', 'amount_display', 'supplier_name', 'searchSupplier', 'payment_method', 'description', 'evidence_img', 'ipos_transaction_no', 'isEdit', 'editingRequestId', 'existingAttachmentUrl', 'activeRollbackNotes']);
        $this->date_from = now()->format('Y-m-d');
        $this->showModal = true;
    }

    public function editRevision(int $id): void
    {
        $pr = PurchaseRequest::findOrFail($id);
        $this->isEdit = true;
        $this->editingRequestId = $id;

        // Ekstrak nama supplier & catatan bersih jika sebelumnya digabung
        $notes = $pr->notes ?? '';
        $supplier = '';
        $iposNo = '';

        if (preg_match('/\[Suplier:\s*([^\]]+)\]/', $notes, $matches)) {
            $supplier = trim($matches[1]);
            $notes = trim(str_replace($matches[0], '', $notes));
        }

        if (preg_match('/\(No\.\s*IPOS:\s*([^)]+)\)/i', $notes, $matchesIpos)) {
            $iposNo = trim($matchesIpos[1]);
            $notes = trim(str_replace($matchesIpos[0], '', $notes));
        }

        if (!$supplier && str_starts_with($pr->item_name, 'Pembelian - ')) {
            $supplier = trim(substr($pr->item_name, 12));
        }

        $amt = (float)($pr->total_price ?: $pr->estimated_price);
        $this->amount = $amt;
        $this->amount_display = number_format((int)$amt, 0, ',', '.');
        $this->supplier_name = $supplier ?: $pr->item_name;
        $this->searchSupplier = $this->supplier_name;
        $this->ipos_transaction_no = $iposNo;
        $this->description = $notes;
        $this->date_from = $pr->created_at ? $pr->created_at->format('Y-m-d') : now()->format('Y-m-d');
        $this->existingAttachmentUrl = $pr->attachment_url;
        $this->activeRollbackNotes = $pr->rollback_notes;
        $this->evidence_img = null;
        $this->showModal = true;
    }

    public function submitRequest(): void
    {
        if ($this->amount_display && !$this->amount) {
            $raw = preg_replace('/[^0-9]/', '', (string)$this->amount_display);
            if ($raw !== '') {
                $this->amount = (float)$raw;
            }
        }

        $this->validate();

        $user = Auth::user();
        $employee = $user?->employee;
        if (!$employee) {
            session()->flash('error', 'Data karyawan tidak ditemukan.');
            return;
        }

        $totalPrice = (float)$this->amount;

        // Susun nama barang dan deskripsi standar
        $itemName = $this->supplier_name ? 'Pembelian - ' . trim($this->supplier_name) : 'Pengajuan Pembelian Barang';
        $purchaseDesc = trim((string)$this->description);
        if (!empty($this->supplier_name)) {
            $purchaseDesc = '[Suplier: ' . trim($this->supplier_name) . '] ' . $purchaseDesc;
        }
        if (!empty($this->ipos_transaction_no)) {
            $purchaseDesc = $purchaseDesc . ' (No. IPOS: ' . $this->ipos_transaction_no . ')';
        }

        if ($this->isEdit && $this->editingRequestId) {
            $pr = PurchaseRequest::findOrFail($this->editingRequestId);

            $attachPath = $this->existingAttachmentUrl;
            if ($this->evidence_img) {
                $attachPath = $this->evidence_img->store('purchase-requests', 'public');
            }

            $pr->update([
                'item_name'          => $itemName,
                'qty'                => 1,
                'estimated_price'    => $totalPrice,
                'total_price'        => $totalPrice,
                'urgency'            => 'normal',
                'notes'              => $purchaseDesc ?: null,
                'attachment_url'     => $attachPath,
                'status'             => 'pending',
                'current_step_order' => 1,
                'is_rollback'        => false,
                'rollback_notes'     => null,
            ]);

            // Inisialisasi ulang alur persetujuan
            UniversalApprovalService::initApproval($pr, 'purchase', $totalPrice);

            session()->flash('success', "Revisi pengajuan pembelian {$pr->ticket_number} berhasil dikirim ulang ke alur persetujuan!");
        } else {
            $attachPath = null;
            if ($this->evidence_img) {
                $attachPath = $this->evidence_img->store('purchase-requests', 'public');
            }

            $ticketNo = 'PR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $pr = PurchaseRequest::create([
                'ticket_number'      => $ticketNo,
                'employee_id'        => $employee->id,
                'outlet_id'          => $employee->outlet_id,
                'item_name'          => $itemName,
                'qty'                => 1,
                'estimated_price'    => $totalPrice,
                'total_price'        => $totalPrice,
                'urgency'            => 'normal',
                'notes'              => $purchaseDesc ?: null,
                'attachment_url'     => $attachPath,
                'status'             => 'pending',
                'current_step_order' => 1,
                'is_rollback'        => false,
            ]);

            UniversalApprovalService::initApproval($pr, 'purchase', $totalPrice);

            session()->flash('success', "Pengajuan Pembelian {$ticketNo} berhasil dikirim dan masuk ke alur persetujuan!");
        }

        $this->reset(['amount', 'amount_display', 'supplier_name', 'searchSupplier', 'payment_method', 'description', 'evidence_img', 'ipos_transaction_no', 'showModal', 'isEdit', 'editingRequestId', 'existingAttachmentUrl', 'activeRollbackNotes']);
        $this->date_from = now()->format('Y-m-d');
    }

    public function render()
    {
        $employee = Auth::user()?->employee;

        $requests = PurchaseRequest::with(['outlet', 'approvalLogs.position', 'approvalLogs.approverUser', 'approvalLogs.actionUser'])
            ->where('employee_id', $employee?->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Ambil data yang butuh revisi oleh pengaju (status pending_revision atau rejected)
        $pendingRevisions = PurchaseRequest::where('employee_id', $employee?->id)
            ->where(function($q) {
                $q->where('status', 'pending_revision')
                  ->orWhere('status', 'rejected');
            })
            ->latest()
            ->get();

        // Standard payment methods from outlets and extra methods
        $dbOutletCodes = Outlet::where('code', 'like', 'TK%')
            ->orderBy('code')
            ->pluck('code')
            ->map(fn($c) => strtoupper($c))
            ->toArray();
        $extraMethods = ExpensePaymentMethod::active()->orderBy('sort_order')->orderBy('name')->pluck('name')->toArray();
        $paymentMethods = array_merge($dbOutletCodes, $extraMethods);

        // Active Suppliers
        $suppliersQuery = Supplier::active();
        if ($this->searchSupplier) {
            $suppliersQuery->where('name', 'like', '%' . $this->searchSupplier . '%');
        }
        $suppliers = $suppliersQuery->orderBy('name')->take(20)->get();

        return view('livewire.employee.purchase-request-form', compact('requests', 'pendingRevisions', 'paymentMethods', 'suppliers'));
    }
}
