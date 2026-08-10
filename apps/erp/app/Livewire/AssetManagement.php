<?php

namespace App\Livewire;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetCategory;
use App\Models\AssetHistory;
use App\Models\AssetPermission;
use App\Models\Employee;
use App\Models\Outlet;
use App\Services\AssetPermissionService;
use App\Services\AssetService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class AssetManagement extends Component
{
    use WithPagination, WithFileUploads;

    // UI State
    public string $activeTab = 'dashboard';
    public string $search = '';
    public string $filterCategory = '';
    public string $filterStatus = '';
    public string $filterCondition = '';

    // Modals
    public bool $showAssetModal = false;
    public bool $showAssignModal = false;
    public bool $showReturnModal = false;
    public bool $showCategoryModal = false;
    public bool $showDetailPanel = false;
    public bool $showPrintModal = false;

    // Asset Form
    public ?int $editingAssetId = null;
    public string $assetName = '';
    public string $assetBrand = '';
    public string $assetSerial = '';
    public int $assetCategoryId = 0;
    public string $assetStatus = 'available';
    public string $assetCondition = 'good';
    public string $assetPurchaseDate = '';
    public string $assetPurchasePrice = '';
    public string $assetLocation = '';
    public string $assetNotes = '';
    public array $dynamicValues = [];
    public $assetImage = null;
    public string $existingImagePath = '';

    // Assignment Form
    public int $assignAssetId = 0;
    public int $assignEmployeeId = 0;
    public string $assignConditionOut = 'good';
    public string $assignNotes = '';
    public string $assignedAt = '';
    public $assignProofImage = null;

    // Return Form
    public ?int $returningAssignmentId = null;
    public string $returnConditionIn = 'good';
    public string $returnNotes = '';

    // Category Form
    public ?int $editingCategoryId = null;
    public string $catName = '';
    public string $catIcon = 'box';
    public string $catColor = 'slate';
    public bool $catIsActive = true;
    public array $catSchema = [];

    // Detail
    public ?int $selectedAssetId = null;
    public ?int $printAssetId = null;

    // Permission matrix (for settings tab)
    public array $permissionMatrix = [];

    // History filter
    public ?int $historyAssetId = null;
    public string $historySearch = '';
    public string $historyEvent = '';

    protected AssetService $assetService;

    public function boot(AssetService $assetService): void
    {
        $this->assetService = $assetService;
    }

    public function mount(): void
    {
        AssetPermissionService::reset();
        if (!AssetPermissionService::canAccess()) {
            abort(403, 'Tidak memiliki akses ke Manajemen Aset.');
        }
        $this->assignedAt = now()->format('Y-m-d\TH:i');
        $this->loadPermissionMatrix();
    }

    // ===================== COMPUTED PROPS =====================

    public function getCanAttribute(): AssetPermission|null
    {
        return AssetPermissionService::get();
    }

    public function getAssetsProperty()
    {
        return AssetPermissionService::getAccessibleAssetsQuery()
            ->when($this->search, fn($q) => $q->where(fn($q) =>
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('asset_code', 'like', "%{$this->search}%")
                  ->orWhere('serial_number', 'like', "%{$this->search}%")
            ))
            ->when($this->filterCategory, fn($q) => $q->where('category_id', $this->filterCategory))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterCondition, fn($q) => $q->where('condition', $this->filterCondition))
            ->orderByDesc('id')
            ->paginate(15);
    }

    public function getCategoriesProperty()
    {
        return AssetCategory::where('is_active', true)->orderBy('name')->get();
    }

    public function getAllCategoriesProperty()
    {
        return AssetCategory::orderBy('name')->get();
    }

    public function getEmployeesProperty()
    {
        return Employee::with('user')->whereHas('user', fn($q) => $q->where('is_active', true))->orderBy('id')->get();
    }

    public function getActiveAssignmentsProperty()
    {
        return AssetAssignment::with(['asset.category', 'employee.user'])
            ->active()
            ->orderByDesc('assigned_at')
            ->paginate(15, pageName: 'assignPage');
    }

    public function getSelectedAssetProperty(): ?Asset
    {
        if (!$this->selectedAssetId) return null;
        return Asset::with(['category', 'assignments.employee.user', 'assignments.assignedBy', 'outlet'])->find($this->selectedAssetId);
    }

    public function getDashboardStatsProperty(): array
    {
        $employeeId = AssetPermissionService::can('can_view_all')
            ? null
            : Auth::user()?->employee?->id;
        return $this->assetService->getDashboardStats($employeeId);
    }

    public function getExpiringAssetsProperty(): array
    {
        return $this->assetService->checkExpiringAssets();
    }

    public function getDynamicSchemaProperty(): array
    {
        if (!$this->assetCategoryId) return [];
        $cat = AssetCategory::find($this->assetCategoryId);
        return $cat?->custom_schema ?? [];
    }

    public function getHistoriesProperty()
    {
        if (!$this->historyAssetId && !$this->historySearch) {
            return AssetHistory::with(['asset', 'user'])
                ->when($this->historyEvent, fn($q) => $q->where('event', $this->historyEvent))
                ->orderByDesc('created_at')->paginate(20, pageName: 'histPage');
        }

        return AssetHistory::with(['asset', 'user'])
            ->when($this->historyAssetId, fn($q) => $q->where('asset_id', $this->historyAssetId))
            ->when($this->historySearch, fn($q) => $q->whereHas('asset', fn($aq) =>
                $aq->where('name', 'like', "%{$this->historySearch}%")->orWhere('asset_code', 'like', "%{$this->historySearch}%")
            ))
            ->when($this->historyEvent, fn($q) => $q->where('event', $this->historyEvent))
            ->orderByDesc('created_at')->paginate(20, pageName: 'histPage');
    }

    // ===================== ASSET CRUD =====================

    public function openAssetForm(?int $id = null): void
    {
        $this->resetAssetForm();
        $this->editingAssetId = $id;
        if ($id) {
            $asset = Asset::findOrFail($id);
            $this->assetName = $asset->name;
            $this->assetBrand = $asset->brand ?? '';
            $this->assetSerial = $asset->serial_number ?? '';
            $this->assetCategoryId = $asset->category_id;
            $this->assetStatus = $asset->status;
            $this->assetCondition = $asset->condition;
            $this->assetPurchaseDate = $asset->purchase_date?->format('Y-m-d') ?? '';
            $this->assetPurchasePrice = $asset->purchase_price ? (string)$asset->purchase_price : '';
            $this->assetLocation = $asset->location ?? '';
            $this->assetNotes = $asset->notes ?? '';
            $this->dynamicValues = $asset->specifications ?? [];
            $this->existingImagePath = $asset->image_path ?? '';
        }
        $this->showAssetModal = true;
    }

    public function saveAsset(): void
    {
        if (!AssetPermissionService::can($this->editingAssetId ? 'can_edit' : 'can_create')) {
            session()->flash('error', 'Tidak memiliki izin.');
            return;
        }

        $this->validate([
            'assetName' => 'required|string|max:255',
            'assetCategoryId' => 'required|exists:asset_categories,id',
            'assetStatus' => 'required|string',
            'assetCondition' => 'required|string',
        ]);

        // Validasi dynamic fields
        $schema = $this->dynamicSchema;
        $fieldErrors = $this->assetService->validateDynamicFields($this->dynamicValues, $schema);
        if (!empty($fieldErrors)) {
            foreach ($fieldErrors as $key => $msg) {
                $this->addError('dynamicValues.' . $key, $msg);
            }
            return;
        }

        DB::transaction(function () {
            $imagePath = $this->existingImagePath;
            if ($this->assetImage) {
                $imagePath = $this->assetImage->store('assets/images', 'public');
            }

            $data = [
                'category_id' => $this->assetCategoryId,
                'name' => $this->assetName,
                'brand' => $this->assetBrand ?: null,
                'serial_number' => $this->assetSerial ?: null,
                'status' => $this->assetStatus,
                'condition' => $this->assetCondition,
                'purchase_date' => $this->assetPurchaseDate ?: null,
                'purchase_price' => $this->assetPurchasePrice ? (float)str_replace(['.', ','], ['', '.'], $this->assetPurchasePrice) : null,
                'location' => $this->assetLocation ?: null,
                'notes' => $this->assetNotes ?: null,
                'specifications' => !empty($this->dynamicValues) ? $this->dynamicValues : null,
                'image_path' => $imagePath ?: null,
            ];

            if ($this->editingAssetId) {
                $asset = Asset::findOrFail($this->editingAssetId);
                $asset->update($data);
            } else {
                $data['asset_code'] = $this->assetService->generateAssetCode();
                $asset = Asset::create($data);
                $this->assetService->logEvent($asset, 'created', 'Aset baru ditambahkan: ' . $asset->name);
                $this->assetService->generateQrCode($asset);
            }
        });

        $this->showAssetModal = false;
        $this->resetAssetForm();
        session()->flash('success', $this->editingAssetId ? 'Data aset berhasil diperbarui.' : 'Aset baru berhasil ditambahkan.');
    }

    public function retireAsset(int $id): void
    {
        if (!AssetPermissionService::can('can_retire')) {
            session()->flash('error', 'Tidak memiliki izin untuk mempensiunkan aset.'); return;
        }
        $asset = Asset::findOrFail($id);
        if ($asset->currentHolder) {
            session()->flash('error', 'Aset masih dipegang karyawan. Tarik kembali terlebih dahulu.'); return;
        }
        DB::transaction(function () use ($asset) {
            $this->assetService->logEvent($asset, 'retired', 'Aset dipensiunkan dari peredaran.', ['status' => $asset->status], ['status' => 'retired']);
            $asset->update(['status' => 'retired']);
            $asset->delete();
        });
        session()->flash('success', 'Aset berhasil dipensiunkan.');
    }

    public function openPrintLabel(int $id): void
    {
        if (!AssetPermissionService::can('can_print_qr')) return;
        $this->printAssetId = $id;
        $asset = Asset::find($id);
        if ($asset && !$asset->qr_code_path) {
            $this->assetService->generateQrCode($asset);
        }
        $this->showPrintModal = true;
    }

    // ===================== ASSIGN / RETURN =====================

    public function openAssignForm(int $assetId): void
    {
        if (!AssetPermissionService::can('can_assign')) return;
        $this->resetAssignForm();
        $this->assignAssetId = $assetId;
        $this->showAssignModal = true;
    }

    public function assignAsset(): void
    {
        if (!AssetPermissionService::can('can_assign')) { session()->flash('error', 'Tidak memiliki izin.'); return; }
        $this->validate([
            'assignAssetId' => 'required|exists:assets,id',
            'assignEmployeeId' => 'required|exists:employees,id',
            'assignConditionOut' => 'required|string',
            'assignedAt' => 'required|date',
        ]);

        DB::transaction(function () {
            $proofPath = null;
            if ($this->assignProofImage) {
                $proofPath = $this->assignProofImage->store('assets/proofs', 'public');
            }

            $assignment = AssetAssignment::create([
                'asset_id' => $this->assignAssetId,
                'employee_id' => $this->assignEmployeeId,
                'assigned_by' => Auth::id(),
                'assigned_at' => $this->assignedAt,
                'condition_out' => $this->assignConditionOut,
                'assignment_notes' => $this->assignNotes ?: null,
                'proof_image' => $proofPath,
            ]);

            $asset = Asset::find($this->assignAssetId);
            $asset->update(['status' => 'in_use']);
            $employee = Employee::with('user')->find($this->assignEmployeeId);
            $this->assetService->logEvent($asset, 'assigned', 'Diserahkan ke: ' . ($employee?->user?->name ?? 'Karyawan'), [], ['employee_id' => $this->assignEmployeeId]);
        });

        $this->showAssignModal = false;
        $this->resetAssignForm();
        session()->flash('success', 'Aset berhasil diserahkan ke karyawan.');
    }

    public function openReturnForm(int $assignmentId): void
    {
        if (!AssetPermissionService::can('can_return')) return;
        $this->returningAssignmentId = $assignmentId;
        $this->returnConditionIn = 'good';
        $this->returnNotes = '';
        $this->showReturnModal = true;
    }

    public function returnAsset(): void
    {
        if (!AssetPermissionService::can('can_return')) { session()->flash('error', 'Tidak memiliki izin.'); return; }
        $this->validate(['returnConditionIn' => 'required|string']);

        DB::transaction(function () {
            $assignment = AssetAssignment::findOrFail($this->returningAssignmentId);
            $assignment->update([
                'returned_at' => now(),
                'returned_to' => Auth::id(),
                'condition_in' => $this->returnConditionIn,
                'return_notes' => $this->returnNotes ?: null,
            ]);

            $asset = $assignment->asset;
            $newStatus = $this->returnConditionIn === 'poor' ? 'maintenance' : 'available';
            $asset->update(['status' => $newStatus, 'condition' => $this->returnConditionIn]);
            $this->assetService->logEvent($asset, 'returned', 'Dikembalikan. Kondisi: ' . $this->returnConditionIn);
        });

        $this->showReturnModal = false;
        session()->flash('success', 'Aset berhasil diterima kembali.');
    }

    // ===================== CATEGORY CRUD =====================

    public function openCategoryForm(?int $id = null): void
    {
        if (!AssetPermissionService::can('can_manage_categories')) return;
        $this->resetCategoryForm();
        $this->editingCategoryId = $id;
        if ($id) {
            $cat = AssetCategory::findOrFail($id);
            $this->catName = $cat->name;
            $this->catIcon = $cat->icon ?? 'box';
            $this->catColor = $cat->color ?? 'slate';
            $this->catIsActive = $cat->is_active;
            $this->catSchema = $cat->custom_schema ?? [];
        }
        $this->showCategoryModal = true;
    }

    public function addCustomField(): void
    {
        $this->catSchema[] = ['key' => 'field_' . time(), 'label' => '', 'type' => 'text', 'required' => false, 'options' => '', 'notify_before_days' => null];
    }

    public function removeCustomField(int $index): void
    {
        array_splice($this->catSchema, $index, 1);
        $this->catSchema = array_values($this->catSchema);
    }

    public function moveFieldUp(int $index): void
    {
        if ($index === 0) return;
        [$this->catSchema[$index - 1], $this->catSchema[$index]] = [$this->catSchema[$index], $this->catSchema[$index - 1]];
    }

    public function moveFieldDown(int $index): void
    {
        if ($index >= count($this->catSchema) - 1) return;
        [$this->catSchema[$index], $this->catSchema[$index + 1]] = [$this->catSchema[$index + 1], $this->catSchema[$index]];
    }

    public function saveCategory(): void
    {
        if (!AssetPermissionService::can('can_manage_categories')) return;
        $this->validate(['catName' => 'required|string|max:100']);

        $schema = array_map(function ($f) {
            $key = $f['key'];
            if (preg_match('/^field_\d+$/', $key)) {
                $key = strtolower(preg_replace('/\s+/', '_', $f['label']));
            }
            return array_merge($f, ['key' => $key]);
        }, $this->catSchema);

        AssetCategory::updateOrCreate(
            ['id' => $this->editingCategoryId],
            ['name' => $this->catName, 'icon' => $this->catIcon, 'color' => $this->catColor, 'is_active' => $this->catIsActive, 'custom_schema' => $schema]
        );

        $this->showCategoryModal = false;
        $this->resetCategoryForm();
        session()->flash('success', 'Kategori berhasil disimpan.');
    }

    public function toggleCategoryActive(int $id): void
    {
        if (!AssetPermissionService::can('can_manage_categories')) return;
        $cat = AssetCategory::findOrFail($id);
        $cat->update(['is_active' => !$cat->is_active]);
    }

    public function deleteCategory(int $id): void
    {
        if (!AssetPermissionService::can('can_manage_categories')) return;
        $cat = AssetCategory::findOrFail($id);
        if ($cat->assets()->count() > 0) {
            session()->flash('error', 'Kategori tidak dapat dihapus karena masih memiliki aset.'); return;
        }
        $cat->delete();
        session()->flash('success', 'Kategori berhasil dihapus.');
    }

    // ===================== PERMISSIONS =====================

    protected function loadPermissionMatrix(): void
    {
        if (!AssetPermissionService::can('can_manage_permissions')) return;
        $this->permissionMatrix = AssetPermission::orderBy('position_name')->get()
            ->map(fn($p) => $p->toArray())->toArray();
    }

    public function savePermissionMatrix(): void
    {
        if (!AssetPermissionService::can('can_manage_permissions')) return;
        DB::transaction(function () {
            foreach ($this->permissionMatrix as $row) {
                AssetPermission::where('id', $row['id'])->update(array_filter($row, fn($k) => str_starts_with($k, 'can_'), ARRAY_FILTER_USE_KEY));
            }
        });
        AssetPermissionService::reset();
        session()->flash('success', 'Pengaturan akses berhasil disimpan.');
    }

    public function addPermissionRow(): void
    {
        if (!AssetPermissionService::can('can_manage_permissions')) return;
        $this->permissionMatrix[] = [
            'id' => null, 'position_name' => '', 'can_view_all' => false, 'can_view_own' => true,
            'can_create' => false, 'can_edit' => false, 'can_assign' => false, 'can_return' => false,
            'can_retire' => false, 'can_manage_categories' => false, 'can_manage_permissions' => false,
            'can_print_qr' => false, 'can_export' => false,
        ];
    }

    public function saveNewPermissionRow(int $index): void
    {
        if (!AssetPermissionService::can('can_manage_permissions')) return;
        $row = $this->permissionMatrix[$index];
        if (empty($row['position_name'])) return;

        $perm = AssetPermission::create(array_filter($row, fn($k) => $k !== 'id', ARRAY_FILTER_USE_KEY));
        $this->permissionMatrix[$index]['id'] = $perm->id;
        session()->flash('success', 'Jabatan baru berhasil ditambahkan.');
    }

    // ===================== HELPERS =====================

    public function openDetail(int $id): void
    {
        $this->selectedAssetId = $id;
        $this->showDetailPanel = true;
    }

    public function resetAssetForm(): void
    {
        $this->editingAssetId = null;
        $this->assetName = $this->assetBrand = $this->assetSerial = '';
        $this->assetCategoryId = 0;
        $this->assetStatus = 'available';
        $this->assetCondition = 'good';
        $this->assetPurchaseDate = $this->assetPurchasePrice = $this->assetLocation = $this->assetNotes = '';
        $this->dynamicValues = [];
        $this->assetImage = null;
        $this->existingImagePath = '';
        $this->resetErrorBag();
    }

    public function resetAssignForm(): void
    {
        $this->assignAssetId = $this->assignEmployeeId = 0;
        $this->assignConditionOut = 'good';
        $this->assignNotes = '';
        $this->assignedAt = now()->format('Y-m-d\TH:i');
        $this->assignProofImage = null;
    }

    public function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->catName = '';
        $this->catIcon = 'box';
        $this->catColor = 'slate';
        $this->catIsActive = true;
        $this->catSchema = [];
    }

    public function updatedAssetCategoryId(): void
    {
        $this->dynamicValues = [];
    }

    public function render()
    {
        return view('livewire.asset-management')->layout('layouts.app');
    }
}
