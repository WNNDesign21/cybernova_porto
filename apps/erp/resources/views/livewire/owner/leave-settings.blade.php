<div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex justify-between items-center bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Pengaturan Kebijakan Cuti</h1>
                <p class="text-sm text-slate-500">Konfigurasi Aturan, Saldo, Masa Berlaku, dan Jenis Cuti (Zero Hardcode)</p>
            </div>
            <a href="{{ route('owner.leave') }}" class="inline-flex items-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                ← Kembali ke Dashboard Cuti
            </a>
        </div>

        @if (session()->has('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-xl">
                {{ session('success') }}
            </div>
        @endif

        {{-- SETTING GROUPS --}}
        <form wire:submit="saveSettings" class="space-y-6">
            @foreach($policies as $group => $items)
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                    <h2 class="font-bold text-slate-800 text-lg uppercase tracking-wider text-emerald-600 border-b pb-2">
                        Grup: {{ strtoupper($group) }}
                    </h2>

                    @if ($group === 'approval')
                        <div class="space-y-4">
                            <div class="flex justify-between items-center border-b pb-2">
                                <div>
                                    <h3 class="font-bold text-slate-900 text-base">Alur & Rantai Persetujuan Cuti (Dynamic Approval Chain)</h3>
                                    <p class="text-xs text-slate-500">Tentukan urutan tahapan approval yang harus dilewati sebelum cuti disetujui final. Akses menu & sidebar akan otomatis diberikan ke role/jabatan terpilih.</p>
                                </div>
                                <button type="button" wire:click="addStep" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center gap-1">
                                    + Tambah Tahapan Approval
                                </button>
                            </div>

                            <div class="space-y-3 pt-2">
                                @foreach($approvalSteps as $index => $step)
                                    @php
                                        $currentType = $approvalSteps[$index]['type'] ?? 'role';
                                    @endphp
                                    <div wire:key="step-card-{{ $index }}-{{ $currentType }}" class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm hover:border-emerald-300 transition-all">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-xs shadow-sm">
                                                T{{ $index + 1 }}
                                            </div>
                                            <div>
                                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tahap {{ $index + 1 }}</span>
                                                <h4 class="font-bold text-slate-800 text-sm">{{ $step['label'] ?? 'Pemeriksa' }}</h4>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-400 uppercase">Tipe Target</label>
                                                <select wire:model.live="approvalSteps.{{ $index }}.type" class="px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs bg-white font-medium">
                                                    <option value="role">Berdasarkan Role Sistem</option>
                                                    <option value="position">Berdasarkan Jabatan Spesifik</option>
                                                </select>
                                            </div>

                                            <div wire:key="target-wrapper-{{ $index }}-{{ $currentType }}">
                                                <label class="block text-[10px] font-bold text-slate-400 uppercase">Pilih Pemeriksa</label>
                                                @if($currentType === 'role')
                                                    <select wire:model.live="approvalSteps.{{ $index }}.target" class="px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs bg-white font-medium">
                                                        @foreach($systemRoles as $roleOption)
                                                            <option value="{{ $roleOption }}">Role: {{ strtoupper($roleOption) }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <select wire:model.live="approvalSteps.{{ $index }}.target" class="px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs bg-white font-medium">
                                                        @foreach($positions as $pos)
                                                            <option value="{{ $pos['id'] }}">Jabatan: {{ $pos['title'] }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>

                                            <div class="flex items-center gap-1 pt-3 md:pt-0">
                                                <button type="button" wire:click="moveStepUp({{ $index }})" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-200" title="Naikkan Urutan">▲</button>
                                                <button type="button" wire:click="moveStepDown({{ $index }})" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-200" title="Turunkan Urutan">▼</button>
                                                <button type="button" wire:click="removeStep({{ $index }})" class="p-1.5 text-rose-500 hover:text-rose-700 rounded-lg hover:bg-rose-100 font-bold" title="Hapus Tahapan">✕</button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        </div>
                    @else

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($items as $policy)
                                <div class="space-y-1">
                                    <label class="block text-sm font-medium text-slate-700">{{ $policy->label }}</label>
                                    <p class="text-xs text-slate-400">{{ $policy->description }}</p>

                                    @if ($policy->input_type === 'boolean')
                                        <select wire:model="settings.{{ $policy->key }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                            <option value="true">Aktif (True)</option>
                                            <option value="false">Nonaktif (False)</option>
                                        </select>
                                    @elseif ($policy->input_type === 'select' && $policy->options)
                                        <select wire:model="settings.{{ $policy->key }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                            @foreach($policy->options as $opt)
                                                <option value="{{ $opt }}">{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="{{ $policy->input_type === 'number' ? 'number' : 'text' }}" wire:model="settings.{{ $policy->key }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            @endforeach

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg shadow-sm text-sm transition">
                    Simpan Semua Pengaturan Kebijakan
                </button>
            </div>
        </form>

        {{-- MASTER JENIS CUTI --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
            <h2 class="font-bold text-slate-800 text-lg border-b pb-2">Master Jenis Cuti</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="bg-slate-50 font-semibold border-b">
                        <tr>
                            <th class="p-3">Kode</th>
                            <th class="p-3">Nama</th>
                            <th class="p-3">Kategori Pool</th>
                            <th class="p-3">Gaji Tetap Utuh</th>
                            <th class="p-3">Wajib Bukti</th>
                            <th class="p-3">Jatah Khusus</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach($leaveTypes as $type)
                            <tr class="hover:bg-slate-50">
                                <td class="p-3 font-mono text-xs text-slate-500">{{ $type->code }}</td>
                                <td class="p-3 font-medium text-slate-900">{{ $type->name }}</td>
                                <td class="p-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $type->pool_type === 'annual' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700' }}">
                                        {{ $type->pool_type === 'annual' ? 'Pool 1 (Tahunan)' : 'Pool 2 (Khusus/Event)' }}
                                    </span>
                                </td>
                                <td class="p-3">{{ $type->is_paid ? 'Ya' : 'Tidak (Potong)' }}</td>
                                <td class="p-3">{{ $type->requires_document ? 'Ya' : 'Tidak' }}</td>
                                <td class="p-3">{{ $type->special_days_allotment ? $type->special_days_allotment . ' Hari' : '-' }}</td>
                                <td class="p-3">
                                    <button wire:click="toggleTypeActive({{ $type->id }})" class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $type->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="p-3">
                                    <button wire:click="openEditType({{ $type->id }})" class="text-emerald-600 hover:text-emerald-800 font-medium text-xs">Edit</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- MODAL EDIT JENIS CUTI --}}
        @if ($editingType)
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                    <h3 class="font-bold text-slate-800 text-lg">Edit Jenis Cuti</h3>
                    <form wire:submit="saveLeaveType" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Nama Cuti</label>
                            <input type="text" wire:model="leaveTypeForm.name" class="mt-1 w-full px-3 py-2 border rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Kategori Pool</label>
                            <select wire:model="leaveTypeForm.pool_type" class="mt-1 w-full px-3 py-2 border rounded-lg text-sm">
                                <option value="annual">Pool 1 (Tahunan / Potong Saldo)</option>
                                <option value="special">Pool 2 (Khusus / Jatah Per-Event)</option>
                            </select>
                        </div>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center space-x-2 text-sm text-slate-700">
                                <input type="checkbox" wire:model="leaveTypeForm.is_paid" class="rounded text-emerald-600">
                                <span>Dibayar Utuh</span>
                            </label>
                            <label class="flex items-center space-x-2 text-sm text-slate-700">
                                <input type="checkbox" wire:model="leaveTypeForm.requires_document" class="rounded text-emerald-600">
                                <span>Wajib Dokumen/Surat</span>
                            </label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Jatah Khusus (Hari/Event)</label>
                            <input type="number" wire:model="leaveTypeForm.special_days_allotment" class="mt-1 w-full px-3 py-2 border rounded-lg text-sm" placeholder="Hanya untuk tipe Pool 2">
                        </div>
                        <div class="flex justify-end space-x-3 pt-2">
                            <button type="button" wire:click="$set('editingType', false)" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg">Batal</button>
                            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
