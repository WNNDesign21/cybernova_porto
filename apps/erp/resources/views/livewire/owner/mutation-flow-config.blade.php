<div class="space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
             class="fixed top-6 right-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3.5 rounded-2xl font-bold text-xs flex items-center gap-2 shadow-lg z-50 transition-all duration-300">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight font-sans">Pengaturan Alur Approval Mutasi</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Konfigurasikan rantai persetujuan dinamis berdasarkan tipe mutasi dan jabatan karyawan yang dimutasi.</p>
        </div>
        <button wire:click="openAddModal" 
                class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-3 rounded-2xl font-black text-xs cursor-pointer transition-all shadow-md flex items-center justify-center gap-2 self-stretch md:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
            <span>Buat Alur Baru</span>
        </button>
    </div>

    <!-- Flows List & Visualizations -->
    <div class="grid grid-cols-1 gap-6">
        @forelse($flows as $flow)
            <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm space-y-4 hover:shadow-md hover:border-slate-200 transition-all">
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-black text-slate-800">{{ $flow->name }}</h3>
                            <button wire:click="toggleActive({{ $flow->id }})" 
                                    class="px-2.5 py-0.5 rounded-full text-[9px] font-black border {{ $flow->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-50 text-slate-400 border-slate-200' }}">
                                {{ $flow->is_active ? 'AKTIF' : 'NON-AKTIF' }}
                            </button>
                        </div>
                        <div class="text-[10px] text-slate-400 font-semibold space-x-3">
                            <span>Tipe Mutasi: <strong class="text-slate-600 uppercase">{{ $flow->mutation_type }}</strong></span>
                            <span>•</span>
                            <span>Jabatan Asal: <strong class="text-slate-600">{{ $flow->position?->title ?? 'Semua Jabatan' }}</strong></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button wire:click="openEditModal({{ $flow->id }})" 
                                class="bg-slate-50 hover:bg-slate-100 border border-slate-200 p-2 rounded-xl text-slate-500 hover:text-slate-800 transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </button>
                        <button onclick="confirm('Hapus alur approval ini?') || event.stopImmediatePropagation()" 
                                wire:click="deleteFlow({{ $flow->id }})" 
                                class="bg-red-50 hover:bg-red-100 border border-red-100 p-2 rounded-xl text-red-600 transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </div>

                <!-- Visual Sequence Flowchart -->
                <div class="bg-slate-50/50 p-4 rounded-2xl border border-slate-100/80 overflow-x-auto">
                    <div class="flex items-center gap-3 min-w-max py-2">
                        <!-- Step 0: Pencatat -->
                        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-200 shadow-sm flex flex-col items-center justify-center w-28 text-center">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Pencatat</span>
                            <span class="text-xs font-bold text-slate-800 mt-1">
                                @if($flow->recorder_role === 'all')
                                    Semua Role
                                @elseif($flow->recorder_role === 'position')
                                    {{ $flow->recorderPosition?->title ?? 'Jabatan' }}
                                @elseif($flow->recorder_role === 'hrd')
                                    HRD
                                @elseif($flow->recorder_role === 'owner')
                                    Owner
                                @elseif($flow->recorder_role === 'manager')
                                    Manager
                                @else
                                    {{ strtoupper($flow->recorder_role) }}
                                @endif
                            </span>
                        </div>

                        @foreach($flow->steps as $step)
                            <!-- Connector Arrow -->
                            <div class="text-slate-300">
                                <svg class="w-5 h-5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"></path></svg>
                            </div>

                            <!-- Approver Step -->
                            <div class="bg-white px-4 py-3 rounded-2xl border border-slate-200 shadow-sm flex flex-col items-center justify-center w-36 text-center relative">
                                <div class="absolute -top-2 bg-blue-600 text-white text-[8px] font-black px-1.5 py-0.5 rounded-full">Step {{ $step->step_order }}</div>
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-1">
                                    {{ $step->approver_role === 'owner' ? 'Owner / Direktur' : ($step->approver_position_id ? 'Jabatan Spesifik' : 'Manager') }}
                                </span>
                                <span class="text-xs font-bold text-slate-800 mt-1 truncate max-w-full">
                                    {{ $step->approverPosition?->title ?? ($step->approver_role === 'owner' ? 'Owner' : 'Manager Area') }}
                                </span>
                                @if($step->is_final)
                                    <span class="text-[8px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200 px-1.5 py-0.5 rounded-full mt-1.5">FINAL</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white p-12 text-center rounded-3xl border border-slate-100 font-bold text-slate-400">
                Belum ada konfigurasi alur persetujuan mutasi. Klik "Buat Alur Baru" di atas.
            </div>
        @endforelse
    </div>

    <!-- Modal Form Flow -->
    @if($showFlowModal)
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex items-center justify-center p-4">
            <div class="bg-white w-full rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-200" style="max-width: 480px; max-height: 90vh;">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                    <h3 class="text-xs font-black text-slate-950 font-sans">{{ $flowId ? 'Edit Alur Approval' : 'Buat Alur Approval Baru' }}</h3>
                    <button wire:click="resetForm" class="text-slate-400 hover:text-slate-600 cursor-pointer text-lg font-bold">&times;</button>
                </div>
                
                <form wire:submit.prevent="saveFlow" class="flex flex-col flex-1 overflow-hidden">
                    <div class="p-5 space-y-4 overflow-y-auto flex-1">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Nama Alur</label>
                            <input type="text" wire:model.live="name" placeholder="Contoh: Alur Mutasi Staff Outlet" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                            @error('name') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tipe Mutasi</label>
                                <select wire:model.live="mutation_type" 
                                        class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                    <option value="all">Semua Tipe</option>
                                    <option value="permanent">Permanen (SK)</option>
                                    <option value="backup">Backup (Sementara)</option>
                                </select>
                                @error('mutation_type') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Jabatan Asal</label>
                                <select wire:model.live="position_id" 
                                        class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700">
                                    <option value="">Semua Jabatan</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                    @endforeach
                                </select>
                                @error('position_id') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        
                        <!-- Aturan Pencatat Mutasi -->
                        <div class="bg-slate-50/50 p-4 rounded-2xl border border-slate-200/50 space-y-3">
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider">Aturan Pencatat Mutasi (Pengaju)</label>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Otoritas Pengaju</label>
                                    <select wire:model.live="recorder_role" 
                                            class="w-full bg-white border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold text-slate-700">
                                        <option value="hrd">HRD Only (Default)</option>
                                        <option value="manager">Manager / Atasan</option>
                                        <option value="owner">Owner / Direktur Only</option>
                                        <option value="position">Jabatan Spesifik</option>
                                        <option value="all">Semua Karyawan</option>
                                    </select>
                                    @error('recorder_role') <span class="text-red-500 text-[9px] font-bold mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    @if($recorder_role === 'position')
                                        <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Pilih Jabatan Pengaju</label>
                                        <select wire:model.live="recorder_position_id" 
                                                class="w-full bg-white border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold text-slate-700">
                                            <option value="">-- Pilih Jabatan --</option>
                                            @foreach($positions as $pos)
                                                <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                            @endforeach
                                        </select>
                                        @error('recorder_position_id') <span class="text-red-500 text-[9px] font-bold mt-1 block">{{ $message }}</span> @enderror
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Config Step Lists -->
                        <div class="space-y-3 pt-2">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Tahapan Persetujuan (Steps)</label>
                                <button type="button" wire:click="addStep" class="text-blue-600 hover:text-blue-800 font-extrabold text-[10px] flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"></path></svg>
                                    Tambah Step
                                </button>
                            </div>

                            @foreach($steps as $index => $step)
                                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/50 space-y-3 relative">
                                    <div class="flex items-center justify-between">
                                        <span class="bg-blue-600 text-white text-[9px] font-black px-2 py-0.5 rounded-full">Step {{ $step['step_order'] }}</span>
                                        @if(count($steps) > 1)
                                            <button type="button" wire:click="removeStep({{ $index }})" class="text-red-500 hover:text-red-700 font-bold text-xs">&times;</button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Jenis Otoritas</label>
                                            <select wire:model.live="steps.{{ $index }}.approver_role" 
                                                    class="w-full bg-white border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold text-slate-700">
                                                <option value="owner">Owner / Direktur</option>
                                                <option value="manager">Manager</option>
                                                <option value="position">Jabatan Spesifik</option>
                                            </select>
                                        </div>

                                        @if(($steps[$index]['approver_role'] ?? '') === 'position')
                                            <div>
                                                <label class="block text-[9px] font-black text-slate-400 uppercase mb-1">Pilih Jabatan Approver</label>
                                                <select wire:model.live="steps.{{ $index }}.approver_position_id" 
                                                        class="w-full bg-white border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold text-slate-700">
                                                    <option value="">-- Pilih Jabatan --</option>
                                                    @foreach($positions as $pos)
                                                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" id="step-final-{{ $index }}" wire:model.live="steps.{{ $index }}.is_final" class="w-3.5 h-3.5 text-blue-600 border-slate-300 rounded focus:ring-blue-500">
                                        <label for="step-final-{{ $index }}" class="text-[10px] font-bold text-slate-600 cursor-pointer">Ini adalah Persetujuan Akhir (Final)</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2.5 p-5 border-t border-slate-100 flex-shrink-0 bg-slate-50">
                        <button type="button" wire:click="resetForm" 
                                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-2xl font-bold cursor-pointer transition-all">
                            Batal
                        </button>
                        <button type="submit" 
                                class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-2.5 rounded-2xl font-black cursor-pointer transition-all shadow-md">
                            Simpan Alur
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
