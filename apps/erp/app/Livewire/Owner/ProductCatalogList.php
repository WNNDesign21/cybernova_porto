<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\ProductCatalog;
use App\Imports\ProductCatalogImport;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductCatalogList extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';
    public string $activeTab = 'ipos'; // 'ipos' | 'otomax'
    public string $sortField = 'item_name';
    public string $sortDirection = 'asc';
    public int $perPage = 25;

    // Upload state
    public bool $showUploadModal = false;
    public $uploadFile = null;
    public string $uploadSourceType = 'ipos';

    // Edit Item & Single Image Upload state
    public bool $showEditModal = false;
    public ?int $editingProductId = null;
    public string $editItemCode = '';
    public string $editItemName = '';
    public string $editCategory = '';
    public string $editBrand = '';
    public $editImage = null;
    public ?string $existingImagePath = null;

    // Image Preview Modal state
    public bool $showImageModal = false;
    public string $previewImageUrl = '';
    public string $previewImageTitle = '';

    public function openImageModal(string $url, string $title = ''): void
    {
        $this->previewImageUrl = $url;
        $this->previewImageTitle = $title;
        $this->showImageModal = true;
    }

    public function closeImageModal(): void
    {
        $this->showImageModal = false;
        $this->previewImageUrl = '';
        $this->previewImageTitle = '';
    }

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function sortBy(string $field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public string $importMode = ''; // '' | 'create' | 'update'
    public array $uploadResult = [];

    public function openUploadModal(): void
    {
        $this->uploadFile   = null;
        $this->importMode   = '';
        $this->uploadResult = [];
        $this->showUploadModal = true;
    }

    public function resetUploadForm(): void
    {
        $this->uploadFile   = null;
        $this->uploadResult = [];
    }

    public function closeUploadModal(): void
    {
        $this->showUploadModal = false;
        $this->uploadFile   = null;
        $this->importMode   = '';
        $this->uploadResult = [];
    }

    public function importProducts(): void
    {
        $this->validate([
            'importMode' => 'required|in:create,update',
            'uploadFile' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'importMode.required' => 'Pilih metode import (Create / Update) terlebih dahulu!',
            'importMode.in'       => 'Pilih metode import yang valid.',
            'uploadFile.required' => 'Pilih file Excel/CSV terlebih dahulu.',
            'uploadFile.mimes'    => 'Format file harus xlsx, xls, atau csv.',
            'uploadFile.max'      => 'Ukuran file maksimal 5MB.',
        ]);

        try {
            $import = new ProductCatalogImport($this->importMode);
            Excel::import($import, $this->uploadFile->getRealPath());

            $modeText = $this->importMode === 'create' ? 'dibuat' : 'diperbarui';
            $msg = "Berhasil: {$import->imported} produk {$modeText}. Ditolak: {$import->skipped} baris.";

            $this->uploadResult = [
                'success'        => true,
                'message'        => $msg,
                'count'          => $import->imported,
                'skipped'        => $import->skipped,
                'skippedDetails' => $import->skippedDetails,
            ];
            $this->uploadFile = null;
        } catch (\Throwable $e) {
            $this->uploadResult = [
                'success' => false,
                'message' => 'Gagal import: ' . $e->getMessage(),
            ];
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header row
        $headers = ['item_code', 'item_name', 'category', 'brand', 'source_type'];
        foreach ($headers as $col => $header) {
            $cell = chr(65 + $col) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $sheet->getColumnDimensionByColumn($col + 1)->setWidth(22);
        }

        // Example rows
        $examples = [
            ['ITM001', 'Rokok Surya 16', 'ROKOK', 'SURYA', 'ipos'],
            ['PULSA-TLP-5K', 'Pulsa Telkomsel 5.000', 'PULSA', 'TELKOMSEL', 'otomax'],
        ];
        foreach ($examples as $r => $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValue(chr(65 + $c) . ($r + 2), $val);
            }
        }

        // Note row
        $sheet->setCellValue('A' . (count($examples) + 3), '* source_type diisi: ipos atau otomax');
        $sheet->getStyle('A' . (count($examples) + 3))->getFont()->setItalic(true)->setColor(
            (new \PhpOffice\PhpSpreadsheet\Style\Color('FF888888'))
        );

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_katalog_produk.xlsx';
        $tempPath = sys_get_temp_dir() . '/' . $filename;
        $writer->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function openEditModal(int $id): void
    {
        $product = ProductCatalog::findOrFail($id);
        $this->editingProductId = $product->id;
        $this->editItemCode     = $product->item_code;
        $this->editItemName     = $product->item_name;
        $this->editCategory     = $product->category ?? '';
        $this->editBrand        = $product->brand ?? '';
        $this->existingImagePath = $product->image_path;
        $this->editImage        = null;
        $this->showEditModal    = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal    = false;
        $this->editingProductId = null;
        $this->editImage        = null;
    }

    public function saveProduct(): void
    {
        if (!$this->editingProductId) return;

        $this->validate([
            'editItemName' => 'required|string|max:255',
            'editCategory' => 'nullable|string|max:100',
            'editBrand'    => 'nullable|string|max:100',
            'editImage'    => 'nullable|image|max:2048',
        ], [
            'editItemName.required' => 'Nama produk wajib diisi.',
            'editImage.image'       => 'File harus berupa gambar (jpg, png, webp).',
            'editImage.max'         => 'Ukuran gambar maksimal 2MB.',
        ]);

        $product = ProductCatalog::findOrFail($this->editingProductId);

        $imagePath = $product->image_path;
        if ($this->editImage) {
            $imagePath = $this->editImage->store('products', 'public');
        }

        $product->update([
            'item_name'  => $this->editItemName,
            'category'   => strtoupper($this->editCategory),
            'brand'      => strtoupper($this->editBrand),
            'image_path' => $imagePath,
        ]);

        $this->closeEditModal();
        session()->flash('message', 'Produk berhasil diperbarui.');
    }

    public function render()
    {
        $query = ProductCatalog::query();

        // Filter tab IPOS vs Otomax
        if ($this->activeTab === 'otomax') {
            $query->where(function($q) {
                $q->where('source_type', 'otomax')
                  ->orWhere('category', 'like', '%PULSA%')
                  ->orWhere('category', 'like', '%DATA%')
                  ->orWhere('category', 'like', '%VOUCHER%')
                  ->orWhere('category', 'like', '%PLN%')
                  ->orWhere('category', 'like', '%OTOMAX%');
            });
        } else {
            $query->where(function($q) {
                $q->where('source_type', 'ipos')
                  ->orWhere(function($sub) {
                      $sub->where(function($s) {
                              $s->where('source_type', '!=', 'otomax')
                                ->orWhereNull('source_type');
                          })
                          ->where('category', 'not like', '%PULSA%')
                          ->where('category', 'not like', '%DATA%')
                          ->where('category', 'not like', '%VOUCHER%')
                          ->where('category', 'not like', '%PLN%');
                  });
            });
        }

        if (!empty($this->search)) {
            $search = '%' . $this->search . '%';
            $query->where(function($q) use ($search) {
                $q->where('item_code', 'like', $search)
                  ->orWhere('item_name', 'like', $search)
                  ->orWhere('category', 'like', $search)
                  ->orWhere('brand', 'like', $search);
            });
        }

        $products = $query->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.owner.product-catalog-list', [
            'products' => $products
        ]);
    }
}
