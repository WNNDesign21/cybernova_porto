<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\ExpenseCategory;
use App\Models\ExpenseBrand;
use App\Models\ExpensePaymentMethod;
use App\Models\Expense;
use App\Models\ComplaintTitle;
use App\Exports\ExpenseMasterTemplateExport;
use App\Exports\ExpenseMasterDataExport;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExpenseMasterManager extends Component
{
    use WithPagination, WithFileUploads;

    public $activeTab = 'brands'; // 'brands', 'categories', 'payment_methods', 'suppliers', 'complaint_titles'

    // Excel Import/Export
    public $expenseExcelFile;
    public $previewData = [];
    public $showUploadModal = false;
    public $revisionCount = 0;

    // Search & Filter
    public $searchBrand = '';
    public $searchCategory = '';
    public $filterCategoryCode = '';

    // Multi-Select
    public $selectedBrands = [];
    public $selectedCategories = [];
    public $selectAllBrands = false;
    public $selectAllCategories = false;

    // Confirm bulk delete modal
    public $showBulkDeleteModal = false;
    public $bulkDeleteTarget = ''; // 'brands' or 'categories'

    // Modal state
    public $showCategoryModal = false;
    public $showBrandModal = false;

    // Form Category
    public $catId = null;
    public $catCode = '';
    public $catName = '';

    // Form Brand
    public $brandId = null;
    public $brandCode = '';
    public $brandName = '';
    public $brandCategoryCode = '';
    public $brandDescription = '';

    // Brand Detail / Description Alert Modal
    public $showBrandDetailModal = false;
    public $detailBrandName = '';
    public $detailBrandCode = '';
    public $detailBrandCategory = '';
    public $detailBrandDescription = '';

    // Payment Method
    public $showPaymentModal = false;
    public $pmId = null;
    public $pmName = '';
    public $pmType = 'other';
    public $pmSortOrder = 0;

    // Supplier CRUD
    public $showSupplierModal = false;
    public $searchSupplier = '';
    public $supId = null;
    public $supName = '';
    public $supCode = '';
    public $supPhone = '';
    public $supAddress = '';
    public $supBankName = '';
    public $supBankAccountNo = '';
    public $supDescription = '';

    // Supplier Detail / Description Alert Modal
    public $showSupplierDetailModal = false;
    public $detailSupplierName = '';
    public $detailSupplierCode = '';
    public $detailSupplierPhone = '';
    public $detailSupplierAddress = '';
    public $detailSupplierBankName = '';
    public $detailSupplierBankAccountNo = '';
    public $detailSupplierDescription = '';

    // Supplier Upload & Template State
    public $showSupplierUploadModal = false;
    public $supplierExcelFile = null;
    public string $supplierImportMode = ''; // '' | 'create' | 'update'
    public array $supplierUploadResult = [];

    // Complaint Title CRUD
    public $showComplaintTitleModal = false;
    public $showComplaintTitleDetailModal = false;
    public $searchComplaintTitle = '';
    public $complTitleId = null;
    public $complTitleText = '';
    public $complTitleDesc = '';
    public $complTitleTemplate = '';
    public array $complTitlePositions = [];
    public array $complTitleUsers = [];

    // Complaint Title Detail Modal Properties
    public string $detailComplaintTitleText = '';
    public string $detailComplaintTitleDesc = '';
    public string $detailComplaintTitleTemplate = '';
    public array $detailComplaintTitlePositions = [];
    public array $detailComplaintTitleUsers = [];

    // Reset pagination on search change
    public function updatedSearchBrand()
    {
        $this->resetPage('brandPage');
    }

    public function updatedSearchCategory()
    {
        $this->resetPage('categoryPage');
    }

    public function updatedFilterCategoryCode()
    {
        $this->resetPage('brandPage');
    }

    // Modal Actions
    public function openCategoryModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $category = ExpenseCategory::findOrFail($id);
            $this->catId = $category->id;
            $this->catCode = $category->code;
            $this->catName = $category->name;
        } else {
            $this->catId = null;
            $this->catCode = '';
            $this->catName = '';
        }
        $this->showCategoryModal = true;
    }

    public function closeCategoryModal()
    {
        $this->showCategoryModal = false;
    }

    public function openBrandModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $brand = ExpenseBrand::findOrFail($id);
            $this->brandId = $brand->id;
            $this->brandCode = $brand->code;
            $this->brandName = $brand->name;
            $this->brandCategoryCode = $brand->category_code;
            $this->brandDescription = $brand->description ?? '';
        } else {
            $this->brandId = null;
            $this->brandCode = '';
            $this->brandName = '';
            $this->brandCategoryCode = '';
            $this->brandDescription = '';
        }
        $this->showBrandModal = true;
    }

    public function closeBrandModal()
    {
        $this->showBrandModal = false;
    }

    public function showBrandDetail($id)
    {
        $brand = ExpenseBrand::with('category')->findOrFail($id);
        $this->detailBrandName = $brand->name;
        $this->detailBrandCode = $brand->code;
        $this->detailBrandCategory = $brand->category->name ?? $brand->category_code;
        $this->detailBrandDescription = $brand->description ?? 'Tidak ada keterangan khusus untuk merek beban ini.';
        $this->showBrandDetailModal = true;
    }

    public function closeBrandDetailModal()
    {
        $this->showBrandDetailModal = false;
    }

    // Category CRUD
    public function saveCategory()
    {
        $rules = [
            'catCode' => 'required|string|unique:expense_categories,code,' . $this->catId,
            'catName' => 'required|string|max:255',
        ];

        $this->validate($rules, [
            'catCode.required' => 'Kode kategori wajib diisi.',
            'catCode.unique' => 'Kode kategori sudah digunakan.',
            'catName.required' => 'Nama kategori wajib diisi.',
        ]);

        if ($this->catId) {
            $category = ExpenseCategory::findOrFail($this->catId);

            // If the code is changed, update the children's category_code!
            $oldCode = $category->code;
            $category->update([
                'code' => $this->catCode,
                'name' => $this->catName,
            ]);

            if ($oldCode !== $this->catCode) {
                ExpenseBrand::where('category_code', $oldCode)->update(['category_code' => $this->catCode]);
            }

            $this->dispatch('notify', message: 'Kategori beban berhasil diperbarui.', type: 'success');
        } else {
            ExpenseCategory::create([
                'code' => $this->catCode,
                'name' => $this->catName,
            ]);
            $this->dispatch('notify', message: 'Kategori beban berhasil ditambahkan.', type: 'success');
        }

        $this->showCategoryModal = false;
    }

    public function deleteCategory($id)
    {
        $category = ExpenseCategory::findOrFail($id);

        // This will cascade delete because of the foreign key constraint:
        // $table->foreign('category_code')->references('code')->on('expense_categories')->onDelete('cascade');
        $category->delete();

        $this->dispatch('notify', message: 'Kategori beban beserta merek di dalamnya berhasil dihapus.', type: 'success');
    }

    // Brand CRUD
    public function saveBrand()
    {
        $rules = [
            'brandCode' => 'required|string|unique:expense_brands,code,' . $this->brandId,
            'brandName' => 'required|string|max:255',
            'brandCategoryCode' => 'required|string|exists:expense_categories,code',
            'brandDescription' => 'nullable|string|max:1000',
        ];

        $this->validate($rules, [
            'brandCode.required' => 'Kode merek wajib diisi.',
            'brandCode.unique' => 'Kode merek sudah digunakan.',
            'brandName.required' => 'Nama merek wajib diisi.',
            'brandCategoryCode.required' => 'Jenis beban wajib dipilih.',
            'brandCategoryCode.exists' => 'Jenis beban yang dipilih tidak valid.',
        ]);

        if ($this->brandId) {
            $brand = ExpenseBrand::findOrFail($this->brandId);
            $brand->update([
                'code' => $this->brandCode,
                'name' => $this->brandName,
                'category_code' => $this->brandCategoryCode,
                'description' => $this->brandDescription,
            ]);
            $this->dispatch('notify', message: 'Merek beban berhasil diperbarui.', type: 'success');
        } else {
            ExpenseBrand::create([
                'code' => $this->brandCode,
                'name' => $this->brandName,
                'category_code' => $this->brandCategoryCode,
                'description' => $this->brandDescription,
            ]);
            $this->dispatch('notify', message: 'Merek beban berhasil ditambahkan.', type: 'success');
        }

        $this->showBrandModal = false;
    }

    public function deleteBrand($id)
    {
        $brand = ExpenseBrand::findOrFail($id);
        $brand->delete();

        $this->dispatch('notify', message: 'Merek beban berhasil dihapus.', type: 'success');
    }

    public function switchTab($tab)
    {
        $this->activeTab = $tab;
        $this->selectedBrands = [];
        $this->selectedCategories = [];
        $this->selectAllBrands = false;
        $this->selectAllCategories = false;
    }

    public function updatedSelectAllBrands($value)
    {
        if ($value) {
            $query = ExpenseBrand::query();
            if ($this->searchBrand) {
                $query->where(function ($q) {
                    $q->where('code', 'like', '%' . $this->searchBrand . '%')
                        ->orWhere('name', 'like', '%' . $this->searchBrand . '%');
                });
            }
            if ($this->filterCategoryCode) {
                $query->where('category_code', $this->filterCategoryCode);
            }
            $this->selectedBrands = $query->pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selectedBrands = [];
        }
    }

    public function updatedSelectAllCategories($value)
    {
        if ($value) {
            $query = ExpenseCategory::query();
            if ($this->searchCategory) {
                $query->where(function ($q) {
                    $q->where('code', 'like', '%' . $this->searchCategory . '%')
                        ->orWhere('name', 'like', '%' . $this->searchCategory . '%');
                });
            }
            $this->selectedCategories = $query->pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selectedCategories = [];
        }
    }

    public function confirmBulkDelete($target)
    {
        $this->bulkDeleteTarget = $target;
        $this->showBulkDeleteModal = true;
    }

    public function executeBulkDelete()
    {
        if ($this->bulkDeleteTarget === 'brands') {
            if (empty($this->selectedBrands)) {
                $this->showBulkDeleteModal = false;
                return;
            }
            ExpenseBrand::whereIn('id', $this->selectedBrands)->delete();
            $count = count($this->selectedBrands);
            $this->selectedBrands = [];
            $this->selectAllBrands = false;
            $this->dispatch('notify', message: $count . ' merek beban berhasil dihapus.', type: 'success');
        } elseif ($this->bulkDeleteTarget === 'categories') {
            if (empty($this->selectedCategories)) {
                $this->showBulkDeleteModal = false;
                return;
            }
            // Also deletes cascaded brands
            ExpenseCategory::whereIn('id', $this->selectedCategories)->delete();
            $count = count($this->selectedCategories);
            $this->selectedCategories = [];
            $this->selectAllCategories = false;
            $this->dispatch('notify', message: $count . ' kategori beserta merek di dalamnya berhasil dihapus.', type: 'success');
        } elseif ($this->bulkDeleteTarget === 'all_brands') {
            $count = ExpenseBrand::count();
            ExpenseBrand::truncate();
            $this->selectedBrands = [];
            $this->selectAllBrands = false;
            $this->dispatch('notify', message: 'Semua (' . $count . ') merek beban berhasil dihapus.', type: 'success');
        } elseif ($this->bulkDeleteTarget === 'all_categories') {
            $count = ExpenseCategory::count();
            // truncate brands first due to FK
            ExpenseBrand::truncate();
            ExpenseCategory::truncate();
            $this->selectedCategories = [];
            $this->selectAllCategories = false;
            $this->dispatch('notify', message: 'Semua (' . $count . ') kategori dan merek berhasil dihapus.', type: 'success');
        }
        $this->showBulkDeleteModal = false;
        $this->bulkDeleteTarget = '';
    }

    public function toggleBrandStatus($id)
    {
        $brand = ExpenseBrand::findOrFail($id);
        $brand->is_active = !$brand->is_active;
        $brand->save();
        $this->dispatch('notify', message: 'Status merek ' . $brand->name . ' berhasil diubah.', type: 'success');
    }

    public function toggleCategoryStatus($id)
    {
        $category = ExpenseCategory::findOrFail($id);
        $category->is_active = !$category->is_active;
        $category->save();
        $this->dispatch('notify', message: 'Status jenis ' . $category->name . ' berhasil diubah.', type: 'success');
    }

    public function updatedSearchComplaintTitle()
    {
        $this->resetPage('complaintTitlePage');
    }

    public function openComplaintTitleModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $title = ComplaintTitle::findOrFail($id);
            $this->complTitleId = $title->id;
            $this->complTitleText = $title->title;
            $this->complTitleDesc = $title->description;
            $this->complTitleTemplate = $title->message_template;
            $this->complTitlePositions = array_map('intval', $title->target_position_ids ?? []);
            $this->complTitleUsers = array_map('intval', $title->target_user_ids ?? []);
        } else {
            $this->complTitleId = null;
            $this->complTitleText = '';
            $this->complTitleDesc = '';
            $this->complTitleTemplate = '';
            $this->complTitlePositions = [];
            $this->complTitleUsers = [];
        }
        $this->showComplaintTitleModal = true;
    }

    public function closeComplaintTitleModal()
    {
        $this->showComplaintTitleModal = false;
    }

    public function saveComplaintTitle()
    {
        $this->validate([
            'complTitleText'      => 'required|string|max:255|unique:complaint_titles,title,' . ($this->complTitleId ?? 'NULL'),
            'complTitleDesc'      => 'nullable|string|max:500',
            'complTitleTemplate'  => 'nullable|string|max:2000',
            'complTitlePositions' => 'nullable|array',
            'complTitleUsers'     => 'nullable|array',
        ], [
            'complTitleText.required' => 'Judul keluhan wajib diisi.',
            'complTitleText.unique'   => 'Judul keluhan sudah terdaftar.',
        ]);

        $positions = array_values(array_map('intval', array_filter($this->complTitlePositions)));
        $users     = array_values(array_map('intval', array_filter($this->complTitleUsers)));

        ComplaintTitle::updateOrCreate(
            ['id' => $this->complTitleId],
            [
                'title'               => trim($this->complTitleText),
                'description'         => $this->complTitleDesc,
                'message_template'    => $this->complTitleTemplate,
                'target_position_ids' => $positions,
                'target_user_ids'     => $users,
            ]
        );

        $this->showComplaintTitleModal = false;
        $this->reset(['complTitleId', 'complTitleText', 'complTitleDesc', 'complTitleTemplate', 'complTitlePositions', 'complTitleUsers']);
        $this->dispatch('notify', message: 'Judul keluhan & template pesan berhasil disimpan.', type: 'success');
        $this->resetPage('complaintTitlePage');
    }

    public function openComplaintTitleDetailModal($id)
    {
        $title = ComplaintTitle::findOrFail($id);
        $this->detailComplaintTitleText = $title->title;
        $this->detailComplaintTitleDesc = $title->description ?? '';
        $this->detailComplaintTitleTemplate = $title->message_template ?? '';
        $this->detailComplaintTitlePositions = array_map('intval', $title->target_position_ids ?? []);
        $this->detailComplaintTitleUsers = array_map('intval', $title->target_user_ids ?? []);
        $this->showComplaintTitleDetailModal = true;
    }

    public function closeComplaintTitleDetailModal()
    {
        $this->showComplaintTitleDetailModal = false;
    }

    public function deleteComplaintTitle($id)
    {
        $title = ComplaintTitle::findOrFail($id);
        $title->delete();
        $this->dispatch('notify', message: 'Judul keluhan berhasil dihapus.', type: 'success');
        $this->resetPage('complaintTitlePage');
    }

    // ================= Supplier CRUD & Actions =================
    public function updatedSearchSupplier()
    {
        $this->resetPage('supplierPage');
    }

    public function openSupplierModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $sup = \App\Models\Supplier::findOrFail($id);
            $this->supId = $sup->id;
            $this->supName = $sup->name;
            $this->supCode = $sup->code;
            $this->supPhone = $sup->phone;
            $this->supAddress = $sup->address;
            $this->supBankName = $sup->bank_name ?? '';
            $this->supBankAccountNo = $sup->bank_account_no ?? '';
            $this->supDescription = $sup->description ?? '';
        } else {
            $this->supId = null;
            $this->supName = '';
            $this->supCode = '';
            $this->supPhone = '';
            $this->supAddress = '';
            $this->supBankName = '';
            $this->supBankAccountNo = '';
            $this->supDescription = '';
        }
        $this->showSupplierModal = true;
    }

    public function closeSupplierModal()
    {
        $this->showSupplierModal = false;
    }

    public function saveSupplier()
    {
        $rules = [
            'supName' => 'required|string|max:255',
            'supCode' => 'nullable|string|max:50|unique:suppliers,code,' . ($this->supId ?? 'NULL'),
            'supPhone' => 'nullable|string|max:50',
            'supAddress' => 'nullable|string|max:500',
            'supBankName' => 'nullable|string|max:100',
            'supBankAccountNo' => 'nullable|string|max:100',
            'supDescription' => 'nullable|string|max:1000',
        ];

        $this->validate($rules, [
            'supName.required' => 'Nama Supplier wajib diisi.',
            'supCode.unique' => 'Kode Supplier sudah terdaftar.',
        ]);

        $code = $this->supCode;
        if (empty($code)) {
            $code = 'SUP' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $this->supName), 0, 4)) . rand(10, 99);
        }

        \App\Models\Supplier::updateOrCreate(
            ['id' => $this->supId],
            [
                'name' => trim($this->supName),
                'code' => strtoupper($code),
                'phone' => $this->supPhone,
                'address' => $this->supAddress,
                'bank_name' => strtoupper(trim($this->supBankName)),
                'bank_account_no' => $this->supBankAccountNo,
                'description' => $this->supDescription,
            ]
        );

        $this->showSupplierModal = false;
        $this->dispatch('notify', message: 'Data Supplier berhasil disimpan.', type: 'success');
        $this->resetPage('supplierPage');
    }

    public function deleteSupplier($id)
    {
        $sup = \App\Models\Supplier::findOrFail($id);
        $sup->delete();
        $this->dispatch('notify', message: 'Supplier berhasil dihapus.', type: 'success');
        $this->resetPage('supplierPage');
    }

    public function toggleSupplierStatus($id)
    {
        $sup = \App\Models\Supplier::findOrFail($id);
        $sup->is_active = !$sup->is_active;
        $sup->save();
        $this->dispatch('notify', message: 'Status Supplier ' . $sup->name . ' berhasil diubah.', type: 'success');
    }

    public function showSupplierDetail($id)
    {
        $sup = \App\Models\Supplier::findOrFail($id);
        $this->detailSupplierName = $sup->name;
        $this->detailSupplierCode = $sup->code;
        $this->detailSupplierPhone = $sup->phone ?: '-';
        $this->detailSupplierAddress = $sup->address ?: '-';
        $this->detailSupplierBankName = $sup->bank_name ?: '-';
        $this->detailSupplierBankAccountNo = $sup->bank_account_no ?: '-';
        $this->detailSupplierDescription = $sup->description ?: 'Tidak ada keterangan khusus untuk supplier ini.';
        $this->showSupplierDetailModal = true;
    }

    public function closeSupplierDetailModal()
    {
        $this->showSupplierDetailModal = false;
    }

    public function openSupplierUploadModal()
    {
        $this->supplierExcelFile = null;
        $this->supplierImportMode = '';
        $this->supplierUploadResult = [];
        $this->showSupplierUploadModal = true;
    }

    public function resetSupplierUploadForm()
    {
        $this->supplierExcelFile = null;
        $this->supplierUploadResult = [];
    }

    public function closeSupplierUploadModal()
    {
        $this->showSupplierUploadModal = false;
        $this->supplierExcelFile = null;
        $this->supplierImportMode = '';
        $this->supplierUploadResult = [];
    }

    public function importSuppliers()
    {
        $this->validate([
            'supplierImportMode' => 'required|in:create,update',
            'supplierExcelFile' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'supplierImportMode.required' => 'Pilih metode import (Create / Update) terlebih dahulu!',
            'supplierImportMode.in' => 'Pilih metode import yang valid.',
            'supplierExcelFile.required' => 'Pilih file Excel/CSV terlebih dahulu.',
            'supplierExcelFile.mimes' => 'Format file harus xlsx, xls, atau csv.',
            'supplierExcelFile.max' => 'Ukuran file maksimal 5MB.',
        ]);

        try {
            $import = new \App\Imports\SupplierImport($this->supplierImportMode);
            \Maatwebsite\Excel\Facades\Excel::import($import, $this->supplierExcelFile->getRealPath());

            $modeText = $this->supplierImportMode === 'create' ? 'dibuat' : 'diperbarui';
            $msg = "Berhasil: {$import->imported} supplier {$modeText}. Ditolak: {$import->skipped} baris.";

            $this->supplierUploadResult = [
                'success' => true,
                'message' => $msg,
                'count' => $import->imported,
                'skipped' => $import->skipped,
                'skippedDetails' => $import->skippedDetails,
            ];
            $this->supplierExcelFile = null;
            $this->resetPage('supplierPage');
        } catch (\Throwable $e) {
            $this->supplierUploadResult = [
                'success' => false,
                'message' => 'Gagal import: ' . $e->getMessage(),
            ];
        }
    }

    public function downloadSupplierTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header row
        $headers = ['code', 'name', 'phone', 'address', 'bank_name', 'bank_account_no', 'description'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getColumnDimensionByColumn($col + 1)->setWidth(22);
        }

        // Example row
        $examples = [
            ['SUP001', 'PT INDOSAT OOREDOO', '081234567890', 'Jl. Medan Merdeka Barat No. 21 Jakarta', 'BCA', '1234567890', 'Hanya untuk pembelian produk Indosat Voucher'],
            ['SUP002', 'CV SUBUR JAYA', '085678901234', 'Jl. Ahmad Yani No. 45 Surabaya', 'MANDIRI', '0987654321', 'Supplier sparepart dan peralatan kantor'],
        ];
        foreach ($examples as $r => $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValue(chr(65 + $c) . ($r + 2), $val);
            }
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'template_data_supplier.xlsx';
        $tempPath = sys_get_temp_dir() . '/' . $filename;
        $writer->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportSupplierData()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\SupplierExport(), 'data_supplier_' . date('Y-m-d') . '.xlsx');
    }

    public function render()
    {
        // Fetch categories for dropdown
        $allCategories = ExpenseCategory::orderBy('code')->get();

        // Paginated Categories
        $categoriesQuery = ExpenseCategory::query();
        if ($this->searchCategory) {
            $categoriesQuery->where(function ($q) {
                $q->where('code', 'like', '%' . $this->searchCategory . '%')
                    ->orWhere('name', 'like', '%' . $this->searchCategory . '%');
            });
        }
        $categories = $categoriesQuery->orderBy('code')->paginate(10, pageName: 'categoryPage');

        // Paginated Brands
        $brandsQuery = ExpenseBrand::query()->with('category');
        if ($this->searchBrand) {
            $brandsQuery->where(function ($q) {
                $q->where('code', 'like', '%' . $this->searchBrand . '%')
                    ->orWhere('name', 'like', '%' . $this->searchBrand . '%');
            });
        }
        if ($this->filterCategoryCode) {
            $brandsQuery->where('category_code', $this->filterCategoryCode);
        }
        $brands = $brandsQuery->orderBy('code')->paginate(15, pageName: 'brandPage');

        // Paginated Suppliers
        $suppliersQuery = \App\Models\Supplier::query();
        if ($this->searchSupplier) {
            $suppliersQuery->where(function ($q) {
                $q->where('code', 'like', '%' . $this->searchSupplier . '%')
                    ->orWhere('name', 'like', '%' . $this->searchSupplier . '%')
                    ->orWhere('phone', 'like', '%' . $this->searchSupplier . '%');
            });
        }
        $suppliersList = $suppliersQuery->orderBy('name')->paginate(15, pageName: 'supplierPage');

        // Paginated Complaint Titles
        $complaintTitlesQuery = ComplaintTitle::query();
        if ($this->searchComplaintTitle) {
            $complaintTitlesQuery->where(function ($q) {
                $q->where('title', 'like', '%' . $this->searchComplaintTitle . '%')
                    ->orWhere('description', 'like', '%' . $this->searchComplaintTitle . '%');
            });
        }
        $complaintTitlesList = $complaintTitlesQuery->orderBy('title')->paginate(15, pageName: 'complaintTitlePage');

        $usersList = \App\Models\Employee::with(['user', 'outlet', 'position'])
            ->where('is_active', true)
            ->get();

        return view('livewire.owner.expense-master-manager', [
            'categories' => $categories,
            'brands' => $brands,
            'allCategories' => $allCategories,
            'paymentMethodsList' => ExpensePaymentMethod::orderBy('sort_order')->orderBy('name')->get(),
            'suppliersList' => $suppliersList,
            'complaintTitlesList' => $complaintTitlesList,
            'positionsList' => \App\Models\Position::orderBy('title')->get(['id', 'title']),
            'usersList' => $usersList,
        ]);
    }

    public function downloadTemplate()
    {
        return (new ExpenseMasterTemplateExport())->download();
    }

    public function exportData()
    {
        return (new ExpenseMasterDataExport())->download();
    }

    public function updatedExpenseExcelFile()
    {
        $this->validate([
            'expenseExcelFile' => 'required|file|max:5120|mimes:xlsx,xls',
        ]);

        $this->parsePreview();
    }

    private function parsePreview()
    {
        $this->previewData = [];
        $this->revisionCount = 0;

        try {
            $path = $this->expenseExcelFile->getRealPath();
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $rowIdx = 2; // Mulai dari baris ke-2 (di bawah header)
            while (true) {
                $catCodeCell = $sheet->getCellByColumnAndRow(1, $rowIdx);
                $catCode = trim($catCodeCell->getValue() ?? '');

                $catNameCell = $sheet->getCellByColumnAndRow(2, $rowIdx);
                $catName = trim($catNameCell->getValue() ?? '');

                $brandCodeCell = $sheet->getCellByColumnAndRow(3, $rowIdx);
                $brandCode = trim($brandCodeCell->getValue() ?? '');

                $brandNameCell = $sheet->getCellByColumnAndRow(4, $rowIdx);
                $brandName = trim($brandNameCell->getValue() ?? '');

                if (empty($catCode) && empty($brandCode)) {
                    break;
                }

                $status = 'Valid Baru';
                $note = '';
                $comparison = '';

                if (empty($catCode)) {
                    $status = 'Error';
                    $note .= 'Kode Jenis tidak boleh kosong. ';
                }

                // Cek Kategori di database
                $existingCat = null;
                if (!empty($catCode)) {
                    $existingCat = ExpenseCategory::where('code', $catCode)->first();
                    if ($existingCat) {
                        if ($existingCat->name !== $catName && !empty($catName)) {
                            $status = 'Revisi';
                            $comparison .= "Jenis: [Lama: '{$existingCat->name}' ➔ Baru: '{$catName}']. ";
                            $this->revisionCount++;
                        } else {
                            $status = 'Duplikat (Sama)';
                        }
                    }
                }

                // Cek Merek di database
                if (!empty($brandCode)) {
                    $existingBrand = ExpenseBrand::where('code', $brandCode)->first();
                    if ($existingBrand) {
                        $brandChanges = [];
                        if ($existingBrand->name !== $brandName && !empty($brandName)) {
                            $brandChanges[] = "Nama: '{$existingBrand->name}' ➔ '{$brandName}'";
                        }
                        if ($existingBrand->category_code !== $catCode) {
                            $brandChanges[] = "Induk: '{$existingBrand->category_code}' ➔ '{$catCode}'";
                        }

                        if (!empty($brandChanges)) {
                            $status = 'Revisi';
                            $comparison .= "Merek: [" . implode(', ', $brandChanges) . "]. ";
                            $this->revisionCount++;
                        } elseif ($status !== 'Revisi') {
                            $status = 'Duplikat (Sama)';
                        }
                    } else {
                        if ($status !== 'Revisi') {
                            $status = 'Valid Baru';
                        }
                    }
                }

                $this->previewData[] = [
                    'cat_code' => $catCode,
                    'cat_name' => $catName,
                    'brand_code' => $brandCode,
                    'brand_name' => $brandName,
                    'status' => $status,
                    'note' => rtrim($note, ' '),
                    'comparison' => rtrim($comparison, ' '),
                ];

                $rowIdx++;
            }

            if (empty($this->previewData)) {
                session()->flash('error', 'Tidak ada data baris yang valid ditemukan di file Excel.');
                $this->reset(['expenseExcelFile']);
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal memproses file Excel: ' . $e->getMessage());
            $this->reset(['expenseExcelFile']);
        }
    }

    public function importExpenses()
    {
        if (empty($this->previewData)) {
            session()->flash('error', 'Tidak ada data untuk diimpor.');
            return;
        }

        // Cek jika ada yang berstatus Error
        foreach ($this->previewData as $p) {
            if ($p['status'] === 'Error') {
                session()->flash('error', 'Harap perbaiki baris data yang Error terlebih dahulu sebelum menyimpan.');
                return;
            }
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            foreach ($this->previewData as $row) {
                // 1. Simpan/Update Jenis (Category)
                if (!empty($row['cat_code'])) {
                    ExpenseCategory::updateOrCreate(
                        ['code' => $row['cat_code']],
                        ['name' => $row['cat_name'] ?: 'Tanpa Nama']
                    );
                }

                // 2. Simpan/Update Merek (Brand)
                if (!empty($row['brand_code'])) {
                    ExpenseBrand::updateOrCreate(
                        ['code' => $row['brand_code']],
                        [
                            'name' => $row['brand_name'] ?: 'Tanpa Nama',
                            'category_code' => $row['cat_code']
                        ]
                    );
                }
            }

            \Illuminate\Support\Facades\DB::commit();
            $this->dispatch('notify', message: 'Data Jenis & Merek Beban berhasil diimpor/diperbarui!', type: 'success');
            $this->reset(['expenseExcelFile', 'previewData', 'showUploadModal', 'revisionCount']);
            $this->resetPage('brandPage');
            $this->resetPage('categoryPage');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            session()->flash('error', 'Gagal menyimpan data import: ' . $e->getMessage());
        }
    }

    public function openUploadModal()
    {
        $this->reset(['expenseExcelFile', 'previewData', 'revisionCount']);
        $this->showUploadModal = true;
    }

    public function cancelUpload()
    {
        $this->expenseExcelFile = null;
        $this->previewData = [];
        $this->showUploadModal = false;
        $this->revisionCount = 0;
    }

    // ---- Payment Method Methods ----
    public function openPaymentModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $pm = ExpensePaymentMethod::findOrFail($id);
            $this->pmId = $pm->id;
            $this->pmName = $pm->name;
            $this->pmType = $pm->type;
            $this->pmSortOrder = $pm->sort_order;
        } else {
            $this->pmId = null;
            $this->pmName = '';
            $this->pmType = 'other';
            $this->pmSortOrder = 0;
        }
        $this->showPaymentModal = true;
    }

    public function savePaymentMethod()
    {
        $this->validate([
            'pmName' => 'required|string|max:100|unique:expense_payment_methods,name,' . ($this->pmId ?? 'NULL'),
            'pmType' => 'required|in:bank,company_cash,other',
            'pmSortOrder' => 'integer|min:0',
        ]);

        ExpensePaymentMethod::updateOrCreate(
            ['id' => $this->pmId],
            ['name' => strtoupper(trim($this->pmName)), 'type' => $this->pmType, 'sort_order' => $this->pmSortOrder, 'is_active' => true]
        );

        $this->showPaymentModal = false;
        $this->reset(['pmId', 'pmName', 'pmType', 'pmSortOrder']);
        session()->flash('success', 'Metode pembayaran berhasil disimpan.');
    }

    public function togglePaymentActive($id)
    {
        $pm = ExpensePaymentMethod::findOrFail($id);
        $pm->update(['is_active' => !$pm->is_active]);
    }

    public function deletePaymentMethod($id)
    {
        $pm = ExpensePaymentMethod::findOrFail($id);
        $used = Expense::where('payment_method', $pm->name)->exists();
        if ($used) {
            session()->flash('error', 'Metode "' . $pm->name . '" tidak dapat dihapus karena masih digunakan dalam data pengeluaran.');
            return;
        }
        $pm->delete();
        session()->flash('success', 'Metode pembayaran berhasil dihapus.');
    }
}
