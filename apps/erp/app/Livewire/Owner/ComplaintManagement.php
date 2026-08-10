<?php

namespace App\Livewire\Owner;

use App\Models\Complaint;
use App\Models\Department;
use App\Models\Position;
use App\Services\ComplaintService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

use App\Traits\HasDynamicAccessControl;

class ComplaintManagement extends Component
{
    use HasDynamicAccessControl, WithPagination;

    public string $menuKey = 'owner_complaints';

    #[Url(keep: true)]
    public string  $activeTab       = 'pending';
    #[Url(keep: true)]
    public string  $subTab          = 'belum_diproses'; // 'belum_diproses', 'dalam_proses', 'selesai'
    public ?int    $detailId        = null;
    public bool    $isDetailLoading = false;
    public string  $validationNote  = '';
    public string  $analyticsFunnel = 'all'; // 'all', 'unresponded', 'pending', 'waiting', 'completed'

    public function filterByFunnel(string $funnelKey): void
    {
        $this->analyticsFunnel = $funnelKey;
    }

    public function filterByTopTarget(string $type, int $id): void
    {
        $this->filterTarget = $type . '_' . $id;
    }
    public string  $filterStatus    = '';
    public string  $filterUrgency   = '';
    public string  $searchTerm      = '';
    public string  $filterSubject    = '';
    public string  $filterTarget     = ''; // format target: 'type_id' (contoh: 'outlet_2', 'employee_5')

    // Filter Periode Waktu (Bulanan/Tahunan/Tanggalan/Semua)
    public string  $periodType      = 'monthly'; // 'monthly', 'yearly', 'date_range', 'all'
    public string  $filterFromDate  = '';
    public string  $filterToDate    = '';
    public int     $filterMonth     = 0;
    public int     $filterYear      = 0;

    public bool    $readyToLoad     = false;

    public array   $targetList      = [];
    public array   $subjectList     = [];

    // Fitur Seleksi & Hapus Tiket (Khusus Owner / Direktur)
    public array   $selectedComplaints = [];
    public bool    $selectAll           = false;

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $queryBuilder = Complaint::query()
                ->when($this->filterSubject, fn($q) => $q->where('subject', $this->filterSubject))
                ->when($this->searchTerm, function($q) {
                    $term = '%' . $this->searchTerm . '%';
                    $q->where(function($sub) use ($term) {
                        $sub->where('ticket_no', 'like', $term)
                            ->orWhere('subject', 'like', $term)
                            ->orWhere('body', 'like', $term);
                    });
                });
            $this->selectedComplaints = $queryBuilder->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedComplaints = [];
        }
    }

    public function deleteSingleComplaint(int $id): void
    {
        if (!Auth::user()->isOwner() && Auth::user()->role !== 'DEP DIREKTUR') {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak menghapus pesan keluhan.');
            return;
        }

        Complaint::destroy($id);
        if ($this->detailId === $id) {
            $this->detailId = null;
        }
        $this->selectedComplaints = array_diff($this->selectedComplaints, [(string)$id]);
        session()->flash('success', 'Pesan keluhan berhasil dihapus.');
    }

    public function deleteSelectedComplaints(): void
    {
        if (!Auth::user()->isOwner() && Auth::user()->role !== 'DEP DIREKTUR') {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak menghapus pesan keluhan.');
            return;
        }

        if (empty($this->selectedComplaints)) {
            session()->flash('error', 'Pilih minimal 1 pesan keluhan untuk dihapus.');
            return;
        }

        Complaint::whereIn('id', $this->selectedComplaints)->delete();
        if ($this->detailId && in_array((string)$this->detailId, $this->selectedComplaints, true)) {
            $this->detailId = null;
        }
        $count = count($this->selectedComplaints);
        $this->selectedComplaints = [];
        $this->selectAll = false;

        session()->flash('success', "Sebanyak {$count} pesan keluhan berhasil dipindahkan ke tempat sampah.");
    }

    public function restoreSingleComplaint(int $id): void
    {
        if (!Auth::user()->isOwner() && Auth::user()->role !== 'DEP DIREKTUR') {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak mengembalikan pesan.');
            return;
        }

        Complaint::onlyTrashed()->find($id)?->restore();
        session()->flash('success', 'Pesan berhasil dikembalikan ke kotak masuk!');
    }

    public function restoreAllComplaints(): void
    {
        if (!Auth::user()->isOwner() && Auth::user()->role !== 'DEP DIREKTUR') {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak mengembalikan pesan.');
            return;
        }

        $count = Complaint::onlyTrashed()->count();
        Complaint::onlyTrashed()->restore();
        session()->flash('success', "Sebanyak {$count} pesan terhapus berhasil dikembalikan ke kotak masuk!");
    }

    public function forceDeleteSingleComplaint(int $id): void
    {
        if (!Auth::user()->isOwner() && Auth::user()->role !== 'DEP DIREKTUR') {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak menghapus permanen.');
            return;
        }

        Complaint::onlyTrashed()->find($id)?->forceDelete();
        session()->flash('success', 'Pesan berhasil dihapus secara permanen dari server.');
    }

    public function mount(): void
    {
        $targets = collect();
        // Ambil Cabang/Outlet
        foreach (\App\Models\Outlet::orderBy('name')->get(['id', 'name']) as $o) {
            $targets->push(['value' => 'outlet_' . $o->id, 'label' => $o->name . ' (Cabang)']);
        }
        // Ambil Jabatan
        foreach (Position::orderBy('title')->get(['id', 'title']) as $p) {
            $targets->push(['value' => 'position_' . $p->id, 'label' => $p->title . ' (Jabatan)']);
        }
        // Ambil Departemen
        foreach (Department::orderBy('name')->get(['id', 'name']) as $d) {
            $targets->push(['value' => 'department_' . $d->id, 'label' => $d->name . ' (Departemen)']);
        }
        // Ambil Karyawan
        foreach (\App\Models\Employee::with('user:id,name')->get(['id', 'user_id']) as $e) {
            if ($e->user) {
                $targets->push(['value' => 'employee_' . $e->id, 'label' => $e->user->name . ' (Staf)']);
            }
        }
        $this->targetList = $targets->toArray();
        $this->subjectList = \App\Models\ComplaintTitle::orderBy('title')->pluck('title')->toArray();

        // Default Filter Periode: Bulan Berjalan
        $this->filterMonth    = (int) date('m');
        $this->filterYear     = (int) date('Y');
        $this->filterFromDate = date('Y-m-01');
        $this->filterToDate   = date('Y-m-t');
    }

    public function switchTab(string $tabKey): void
    {
        $this->activeTab = $tabKey;
        $this->readyToLoad = false;
        $this->dispatch('tab-switched');
    }

    public function loadData(): void
    {
        $this->readyToLoad = true;
    }

    public function openDetail(int $id): void
    {
        $this->detailId          = $id;
        $this->isDetailLoading    = true;
        $this->validationNote     = '';
    }

    public function closeDetail(): void
    {
        $this->detailId          = null;
        $this->isDetailLoading    = false;
    }

    public function closTicket(): void
    {
        if (!Auth::user()->hasPageAction('owner_complaints', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        $complaint = Complaint::findOrFail($this->detailId);
        (new ComplaintService())->validate($complaint, Auth::user(), 'close', $this->validationNote ?: null);
        session()->flash('success', 'Tiket berhasil ditutup / diselesaikan.');
        $this->closeDetail();
    }

    public function rollbackTicket(): void
    {
        if (!Auth::user()->hasPageAction('owner_complaints', 'edit')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memodifikasi pesan.');
        }

        $this->validate(['validationNote' => 'required|string|min:5'], [], ['validationNote' => 'Catatan Pengembalian']);
        $complaint = Complaint::findOrFail($this->detailId);
        (new ComplaintService())->validate($complaint, Auth::user(), 'rollback', $this->validationNote);
        session()->flash('success', 'Tiket dikembalikan ke responden.');
        $this->closeDetail();
    }

    public function render()
    {
        $analyticsList = [];
        $topTargets = collect();
        $stats = [
            'total'              => 0,
            'open'               => 0,
            'in_progress'        => 0,
            'pending_validation' => 0,
            'closed'             => 0,
        ];

        // Base Query untuk filter dinamis
        $queryBuilder = Complaint::query()
            ->when($this->periodType === 'monthly' && $this->filterMonth && $this->filterYear, function($q) {
                $q->whereMonth('created_at', $this->filterMonth)
                  ->whereYear('created_at', $this->filterYear);
            })
            ->when($this->periodType === 'yearly' && $this->filterYear, function($q) {
                $q->whereYear('created_at', $this->filterYear);
            })
            ->when($this->periodType === 'date_range' && $this->filterFromDate && $this->filterToDate, function($q) {
                $q->whereBetween('created_at', [
                    $this->filterFromDate . ' 00:00:00',
                    $this->filterToDate . ' 23:59:59'
                ]);
            })
            ->when($this->filterSubject, fn($q) => $q->where('subject', $this->filterSubject))
            ->when($this->filterTarget, function($q) {
                $parts = explode('_', $this->filterTarget, 2);
                if (count($parts) === 2) {
                    $type = $parts[0];
                    $id = (int) $parts[1];
                    // Cek di tabel destinasi relasi (multi target)
                    $q->where(function($sub) use ($type, $id) {
                        $sub->where(function($direct) use ($type, $id) {
                            $direct->where('target_type', $type)->where('target_id', $id);
                        })->orWhereHas('destinations', function($destQuery) use ($type, $id) {
                            $destQuery->where('target_type', $type)->where('target_id', $id);
                        });
                    });
                }
            })
            ->when($this->searchTerm, function($q) {
                $term = '%' . $this->searchTerm . '%';
                $q->where(function($sub) use ($term) {
                    $sub->where('ticket_no', 'like', $term)
                        ->orWhere('subject', 'like', $term)
                        ->orWhere('body', 'like', $term)
                        ->orWhereHas('reporter.user', fn($u) => $u->where('name', 'like', $term))
                        ->orWhereHas('destinations', function($dest) use ($term) {
                            $dest->where('target_type', 'employee')
                                 ->whereHas('targetEmployee.user', fn($eu) => $eu->where('name', 'like', $term));
                        });
                });
            });

        // Hitung total angka badge & stats cards secara instan langsung dari database
        $pendingComplaintsCount = (clone $queryBuilder)->pendingValidation()->count();
        $allComplaintsCount = (clone $queryBuilder)
            ->when($this->filterStatus,  fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterUrgency, fn($q) => $q->where('urgency', $this->filterUrgency))
            ->count();

        $stats = [
            'total'              => (clone $queryBuilder)->count(),
            'open'               => (clone $queryBuilder)->where('status', 'open')->count(),
            'in_progress'        => (clone $queryBuilder)->where('status', 'in_progress')->count(),
            'pending_validation' => (clone $queryBuilder)->whereIn('status', ['pending_validation', 'pending_close'])->count(),
            'closed'             => (clone $queryBuilder)->where('status', 'closed')->count(),
        ];

        // Tab: Menunggu Validasi
        $pendingComplaints = collect();
        if ($this->activeTab === 'pending' && $this->readyToLoad) {
            $pendingComplaints = (clone $queryBuilder)->with(['reporter.user', 'outlet', 'replies.author', 'destinations'])
                ->pendingValidation()
                ->latest()
                ->get();
        }

        // Tab: Semua Tiket
        $allComplaints = collect();
        if ($this->activeTab === 'all' && $this->readyToLoad) {
            $allComplaints = (clone $queryBuilder)->with(['reporter.user', 'outlet', 'replies.author', 'destinations'])
                ->when($this->filterStatus,  fn($q) => $q->where('status', $this->filterStatus))
                ->when($this->filterUrgency, fn($q) => $q->where('urgency', $this->filterUrgency))
                ->latest()
                ->get();
        }

        // Tab: Analitik
        $topTargets = collect();
        $analyticsComplaints = collect();
        if ($this->activeTab === 'analytics' && $this->readyToLoad) {
            $baseAnalyticsQuery = clone $queryBuilder;

            // Single Unified Collection untuk Tabel Analitik Pintar
            $analyticsQuery = clone $baseAnalyticsQuery;
            if ($this->analyticsFunnel === 'unresponded') {
                $analyticsQuery->where('status', 'open');
            } elseif ($this->analyticsFunnel === 'pending') {
                $analyticsQuery->where('status', 'in_progress');
            } elseif ($this->analyticsFunnel === 'waiting') {
                $analyticsQuery->whereIn('status', ['pending_validation', 'pending_close']);
            } elseif ($this->analyticsFunnel === 'completed') {
                $analyticsQuery->where('status', 'closed');
            }
            $analyticsComplaints = $analyticsQuery->with(['reporter.user', 'destinations.targetEmployee.user'])->latest()->get();

            // Top 5 target jabatan dengan keluhan terbanyak
            $topTargets = (clone $baseAnalyticsQuery)
                ->selectRaw('target_type, target_id, COUNT(*) as total')
                ->groupBy('target_type', 'target_id')
                ->orderByDesc('total')
                ->limit(5)
                ->get()
                ->map(function ($item) {
                    $label = match ($item->target_type) {
                        'position'   => optional(Position::find($item->target_id))->title,
                        'department' => optional(Department::find($item->target_id))->name,
                        'employee'   => optional(\App\Models\Employee::with('user')->find($item->target_id))?->user?->name,
                        'outlet'     => optional(\App\Models\Outlet::find($item->target_id))->name,
                        default      => '-',
                    };
                    return [
                        'label'     => $label ?? '-', 
                        'total'     => $item->total, 
                        'type'      => $item->target_type,
                        'target_id' => $item->target_id
                    ];
                });
        }

        $trashedComplaintsCount = Complaint::onlyTrashed()->count();
        $trashedComplaints = collect();
        if ($this->activeTab === 'trash' && $this->readyToLoad) {
            $trashedComplaints = Complaint::onlyTrashed()
                ->with(['reporter.user', 'outlet', 'replies.author', 'destinations'])
                ->latest('deleted_at')
                ->get();
        }

        $detail = $this->detailId
            ? Complaint::withTrashed()->with(['reporter.user', 'outlet', 'replies.author'])->find($this->detailId)
            : null;

        $employees = collect();
        if ($this->detailId && ($detail->status === 'pending_validation' || $detail->status === 'pending_close')) {
            $employees = \App\Models\Employee::with('user')->get();
        }

        $analyticsComplaints = $analyticsComplaints ?? collect();

        return view('livewire.owner.complaint-management', compact(
            'pendingComplaints', 'allComplaints', 'pendingComplaintsCount', 'allComplaintsCount', 'trashedComplaints', 'trashedComplaintsCount', 'stats', 'topTargets', 'detail', 'analyticsList', 'analyticsComplaints', 'employees'
        ));
    }
}
