<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use App\Models\Employee;
use App\Models\User;
use App\Models\Outlet;
use App\Models\Position;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

new class extends Component
{
    // Form fields
    public $name, $email, $password;
    public $outlet_id, $position_id;
    public $nik, $phone_number, $gender = 'male';
    public $employment_status = 'permanent';
    public $join_date;

    // Search & filter
    public $search = '';
    public $filterOutlet = '';
    public $filterStatus = '';

    // State
    public $showModal = false;
    public $editMode = false;
    public $editEmployeeId = null;

    public function mount()
    {
        $this->join_date = now()->format('Y-m-d');
    }

    public function getEmployeesProperty()
    {
        return Employee::with(['user', 'outlet', 'position'])
            ->when($this->search, function($q) {
                $term = "%{$this->search}%";
                $q->where(function($query) use ($term) {
                    $query->where('employee_code', 'like', $term)
                          ->orWhere('nik', 'like', $term)
                          ->orWhere('phone_number', 'like', $term)
                          ->orWhere('npwp', 'like', $term)
                          ->orWhere('religion', 'like', $term)
                          ->orWhere('employment_status', 'like', $term)
                          ->orWhereHas('user', function($u) use ($term) {
                              $u->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                          })
                          ->orWhereHas('position', function($p) use ($term) {
                              $p->where('title', 'like', $term);
                          })
                          ->orWhereHas('outlet', function($o) use ($term) {
                              $o->where('name', 'like', $term);
                          });
                });
            })
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->when($this->filterStatus !== '', fn($q) => $q->where('is_active', $this->filterStatus))
            ->latest()
            ->paginate(10);
    }

    public function openModal()
    {
        $this->resetForm();
        $this->showModal = true;
        $this->editMode = false;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->name = $this->email = $this->password = null;
        $this->outlet_id = $this->position_id = null;
        $this->nik = $this->phone_number = null;
        $this->gender = 'male';
        $this->employment_status = 'permanent';
        $this->join_date = now()->format('Y-m-d');
        $this->editEmployeeId = null;
    }

    public function saveEmployee()
    {
        $rules = [
            'name'              => 'required|string|max:100',
            'email'             => 'required|email|unique:users,email' . ($this->editMode ? ',' . $this->editEmployeeId : ''),
            'outlet_id'         => 'required|exists:outlets,id',
            'position_id'       => 'required|exists:positions,id',
            'gender'            => 'required|in:male,female',
            'employment_status' => 'required|in:permanent,contract,probation',
            'join_date'         => 'required|date',
        ];

        if (!$this->editMode) {
            $rules['password'] = 'required|min:8';
        }

        $this->validate($rules);

        $user = User::create([
            'name'     => $this->name,
            'email'    => $this->email,
            'password' => Hash::make($this->password ?? 'password123'),
            'role'     => 'employee',
        ]);

        Employee::create([
            'user_id'           => $user->id,
            'outlet_id'         => $this->outlet_id,
            'position_id'       => $this->position_id,
            'nik'               => $this->nik,
            'phone_number'      => $this->phone_number,
            'gender'            => $this->gender,
            'employment_status' => $this->employment_status,
            'join_date'         => $this->join_date,
            'is_active'         => true,
            'leave_balance'     => 12,
        ]);

        $this->closeModal();
        session()->flash('success', "Karyawan {$this->name} berhasil ditambahkan!");
    }

    public function toggleStatus(int $employeeId)
    {
        $employee = Employee::findOrFail($employeeId);
        $employee->update(['is_active' => !$employee->is_active]);
        session()->flash('success', 'Status karyawan berhasil diubah.');
    }

    public function render()
    {
        return view('livewire.owner.employee-management', [
            'outlets'   => Outlet::orderBy('name')->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }
};
?>

<div x-data="{ showModal: @entangle('showModal') }" style="font-family: 'Instrument Sans', sans-serif;">

    <!-- Flash Message -->
    @if(session()->has('success'))
        <div style="background: #10b981; color: white; padding: 1rem 1.5rem; border-radius: 0.75rem; margin-bottom: 1.5rem; font-weight: 700; font-size: 0.85rem; display: flex; justify-content: space-between; align-items: center;">
            <span>✓ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" style="background: transparent; border: none; color: white; font-weight: 900; cursor: pointer; font-size: 1rem;">✕</button>
        </div>
    @endif

    <!-- Header Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <div>
            <h3 style="font-size: 1rem; font-weight: 900; color: #0f172a; margin: 0;">Daftar Karyawan</h3>
            <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.15rem;">Total: {{ $this->employees->total() }} karyawan terdaftar</p>
        </div>
        <button wire:click="openModal" style="background: #3b82f6; color: white; border: none; padding: 0.6rem 1.25rem; border-radius: 0.6rem; font-weight: 800; font-size: 0.8rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 10px rgba(59,130,246,0.3); transition: all 0.2s;"
            onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
            <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
            Tambah Karyawan
        </button>
    </div>

    <!-- Filter & Search Bar -->
    <div style="display: grid; grid-template-columns: 1fr 200px 200px; gap: 1rem; margin-bottom: 1.5rem;">
        <div style="position: relative;">
            <i data-lucide="search" style="width: 14px; height: 14px; position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
            <input wire:model.live="search" type="text" placeholder="Cari nama, email, NIK, telp, outlet, jabatan, status..."
                style="width: 100%; background: white; border: 1px solid #e2e8f0; padding: 0.65rem 0.75rem 0.65rem 2.5rem; border-radius: 0.6rem; font-size: 0.8rem; color: #0f172a; outline: none;">
        </div>
        <select wire:model.live="filterOutlet" style="background: white; border: 1px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.8rem; color: #64748b; outline: none;">
            <option value="">Semua Outlet</option>
            @foreach($outlets as $outlet)
                <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="filterStatus" style="background: white; border: 1px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.8rem; color: #64748b; outline: none;">
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Non-Aktif</option>
        </select>
    </div>

    <!-- Employee Table -->
    <div style="background: white; border: 1px solid #e2e8f0; border-radius: 1rem; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <th style="text-align: left; padding: 0.85rem 1.25rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Karyawan</th>
                    <th style="text-align: left; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Outlet</th>
                    <th style="text-align: left; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Jabatan</th>
                    <th style="text-align: left; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Status Kerja</th>
                    <th style="text-align: left; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Bergabung</th>
                    <th style="text-align: left; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Aktif</th>
                    <th style="text-align: center; padding: 0.85rem 1rem; font-size: 0.65rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($this->employees as $emp)
                <tr style="border-bottom: 1px solid #f8fafc; transition: background 0.2s;" onmouseover="this.style.background='#fafafa'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 1rem 1.25rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            <div style="width: 36px; height: 36px; border-radius: 10px; overflow: hidden; background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 0.9rem; flex-shrink: 0;">
                                @if($emp->user && $emp->user->profile_photo_path)
                                    <img src="{{ asset('storage/' . $emp->user->profile_photo_path) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                @else
                                    {{ substr($emp->user->name ?? 'U', 0, 1) }}
                                @endif
                            </div>
                            <div>
                                <div style="font-weight: 800; font-size: 0.85rem; color: #0f172a;">{{ $emp->user->name ?? '-' }}</div>
                                <div style="font-size: 0.7rem; color: #64748b;">{{ $emp->user->email ?? '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 1rem;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: #334155;">{{ $emp->outlet->name ?? '-' }}</span>
                    </td>
                    <td style="padding: 1rem;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: #334155;">{{ $emp->position->title ?? '-' }}</span>
                    </td>
                    <td style="padding: 1rem;">
                        @php
                            $statusConfig = [
                                'permanent'  => ['bg' => '#dcfce7', 'color' => '#16a34a', 'label' => 'Tetap'],
                                'contract'   => ['bg' => '#fef3c7', 'color' => '#d97706', 'label' => 'Kontrak'],
                                'probation'  => ['bg' => '#e0e7ff', 'color' => '#4338ca', 'label' => 'Probasi'],
                            ];
                            $sc = $statusConfig[$emp->employment_status] ?? ['bg' => '#f1f5f9', 'color' => '#64748b', 'label' => $emp->employment_status];
                        @endphp
                        <span style="background: {{ $sc['bg'] }}; color: {{ $sc['color'] }}; padding: 0.2rem 0.6rem; border-radius: 4px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase;">
                            {{ $sc['label'] }}
                        </span>
                    </td>
                    <td style="padding: 1rem;">
                        <span style="font-size: 0.8rem; color: #64748b;">{{ $emp->join_date ? $emp->join_date->format('d M Y') : '-' }}</span>
                    </td>
                    <td style="padding: 1rem;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; display: inline-block; background: {{ $emp->is_active ? '#10b981' : '#ef4444' }}; margin-right: 0.4rem;"></span>
                        <span style="font-size: 0.75rem; font-weight: 700; color: {{ $emp->is_active ? '#10b981' : '#ef4444' }};">{{ $emp->is_active ? 'Aktif' : 'Non-Aktif' }}</span>
                    </td>
                    <td style="padding: 1rem; text-align: center;">
                        <button wire:click="toggleStatus({{ $emp->id }})"
                            style="background: {{ $emp->is_active ? '#fef2f2' : '#ecfdf5' }}; color: {{ $emp->is_active ? '#ef4444' : '#10b981' }}; border: none; padding: 0.35rem 0.75rem; border-radius: 0.4rem; font-size: 0.65rem; font-weight: 800; cursor: pointer;">
                            {{ $emp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem; color: #94a3b8; font-size: 0.85rem; font-weight: 600;">
                        <i data-lucide="users" style="width: 48px; height: 48px; margin: 0 auto 0.75rem; display: block; color: #e2e8f0;"></i>
                        Tidak ada karyawan ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div style="padding: 1rem 1.25rem; border-top: 1px solid #f1f5f9;">
            {{ $this->employees->links() }}
        </div>
    </div>

    <!-- ADD EMPLOYEE MODAL -->
    <template x-if="showModal">
        <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15,23,42,0.4); backdrop-filter: blur(6px); display: flex; align-items: center; justify-content: center; z-index: 9999; padding: 1rem;">
            <div style="background: white; width: 100%; max-width: 560px; border-radius: 1.25rem; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.2); overflow: hidden; animation: fadeInUp 0.3s ease;">

                <!-- Modal Header -->
                <div style="padding: 1.5rem 2rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #3b82f6, #1d4ed8);">
                    <div>
                        <h2 style="margin: 0; font-size: 1.1rem; font-weight: 900; color: white;">Tambah Karyawan Baru</h2>
                        <p style="margin: 0; font-size: 0.7rem; color: rgba(255,255,255,0.75); margin-top: 0.2rem;">Lengkapi data karyawan di bawah ini</p>
                    </div>
                    <button wire:click="closeModal" style="background: rgba(255,255,255,0.2); border: none; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; color: white; font-weight: 900; font-size: 1rem; display: flex; align-items: center; justify-content: center;">✕</button>
                </div>

                <!-- Modal Body -->
                <div style="padding: 2rem; max-height: 70vh; overflow-y: auto;">
                    <form wire:submit.prevent="saveEmployee">

                        <!-- Section: Akun -->
                        <p style="font-size: 0.6rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem;">Informasi Akun</p>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Nama Lengkap *</label>
                                <input wire:model="name" type="text" placeholder="Nama lengkap"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                @error('name') <span style="color: #ef4444; font-size: 0.65rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Email *</label>
                                <input wire:model="email" type="email" placeholder="email@mitrasubur.com"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                @error('email') <span style="color: #ef4444; font-size: 0.65rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Password *</label>
                                <input wire:model="password" type="password" placeholder="Min. 8 karakter"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                @error('password') <span style="color: #ef4444; font-size: 0.65rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">No. HP</label>
                                <input wire:model="phone_number" type="text" placeholder="08xxxxxxxxxx"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                            </div>
                        </div>

                        <!-- Section: Penempatan -->
                        <p style="font-size: 0.6rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem;">Penempatan & Jabatan</p>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Outlet *</label>
                                <select wire:model="outlet_id" style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                    <option value="">-- Pilih Outlet --</option>
                                    @foreach($outlets as $outlet)
                                        <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                                @error('outlet_id') <span style="color: #ef4444; font-size: 0.65rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Jabatan *</label>
                                <select wire:model="position_id" style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                    <option value="">-- Pilih Jabatan --</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                    @endforeach
                                </select>
                                @error('position_id') <span style="color: #ef4444; font-size: 0.65rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Status Kepegawaian *</label>
                                <select wire:model="employment_status" style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                    <option value="permanent">Karyawan Tetap</option>
                                    <option value="contract">Kontrak</option>
                                    <option value="probation">Masa Percobaan</option>
                                </select>
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Tanggal Bergabung *</label>
                                <input wire:model="join_date" type="date"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                            </div>
                        </div>

                        <!-- Section: Data Pribadi -->
                        <p style="font-size: 0.6rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1rem;">Data Pribadi</p>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">Jenis Kelamin *</label>
                                <select wire:model="gender" style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                                    <option value="male">Laki-laki</option>
                                    <option value="female">Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label style="font-size: 0.7rem; font-weight: 700; color: #475569; display: block; margin-bottom: 0.4rem;">NIK</label>
                                <input wire:model="nik" type="text" placeholder="16 digit NIK"
                                    style="width: 100%; background: #f8fafc; border: 1.5px solid #e2e8f0; padding: 0.65rem 0.75rem; border-radius: 0.6rem; font-size: 0.85rem; color: #0f172a; outline: none;">
                            </div>
                        </div>

                        <!-- Footer Buttons -->
                        <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                            <button type="button" wire:click="closeModal"
                                style="background: #f1f5f9; color: #475569; border: none; padding: 0.75rem 1.5rem; border-radius: 0.6rem; font-weight: 800; font-size: 0.8rem; cursor: pointer;">
                                Batal
                            </button>
                            <button type="submit"
                                style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white; border: none; padding: 0.75rem 2rem; border-radius: 0.6rem; font-weight: 900; font-size: 0.85rem; cursor: pointer; box-shadow: 0 4px 12px rgba(59,130,246,0.3);">
                                <span wire:loading.remove>Simpan Karyawan</span>
                                <span wire:loading>Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
