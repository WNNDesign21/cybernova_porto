<div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <h1 class="text-2xl font-bold text-slate-800">Saldo & Pengajuan Cuti Saya</h1>
            <p class="text-sm text-slate-500">Informasi Jatah Cuti, Riwayat Penggunaan, dan Form Self-Service</p>
        </div>

        @if (session()->has('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-xl">
                {{ session('success') }}
            </div>
        @endif
        @if (session()->has('error'))
            <div x-data="{ open: true }" x-show="open" style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; background: rgba(15, 23, 42, 0.75) !important; backdrop-filter: blur(8px) !important; z-index: 999999 !important; display: flex !important; align-items: center !important; justify-content: center !important; margin: 0 !important; padding: 1rem !important;">
                <div style="position: relative !important; background: white !important; border-radius: 28px !important; max-width: 440px !important; width: 90% !important; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5) !important; border: 1px solid #f1f5f9 !important; padding: 2rem !important; text-align: center !important; margin: auto !important;" class="animate-scale-up">
                    <div style="width: 4rem; height: 4rem; background: #fef2f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #ef4444; margin: 0 auto 1.25rem auto; border: 1px solid #fee2e2;">
                        <svg style="width: 2.25rem; height: 2.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <h3 style="font-size: 1.25rem; font-weight: 900; color: #0f172a; margin: 0 0 0.75rem 0; letter-spacing: -0.02em;">Pengajuan Cuti Ditolak</h3>
                    <p style="font-size: 0.875rem; font-weight: 600; color: #475569; margin: 0 0 1.75rem 0; line-height: 1.5;">
                        {{ session('error') }}
                    </p>
                    <button @click="open = false; window.location.reload();" type="button" style="background: #ef4444; color: white; border: none; border-radius: 16px; width: 100%; padding: 0.85rem 1.5rem; font-size: 0.85rem; font-weight: 900; cursor: pointer; transition: all 0.2s; box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.3);">
                        Saya Mengerti & Tutup
                    </button>
                </div>
            </div>
        @endif

        @if ($eligibility && !$eligibility['eligible'])
            <div class="p-4 bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-xl">
                ⚠️ {{ $eligibility['reason'] }}
            </div>
        @endif

        {{-- WIDGET SALDO --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($balances as $bal)
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 space-y-1">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $bal['name'] }}</span>
                        @if(($bal['pending_held_days'] ?? 0) > 0)
                            <span class="text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full flex items-center gap-1">
                                ⏳ {{ $bal['pending_held_days'] }} Hari Hold
                            </span>
                        @endif
                    </div>
                    <div class="flex items-baseline space-x-2">
                        <span class="text-3xl font-extrabold text-emerald-600">
                            {{ $bal['available_balance'] ?? $bal['current_balance'] }}
                        </span>
                        <span class="text-sm font-medium text-slate-500">
                            Hari Saldo Tersedia
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 flex justify-between pt-2 border-t font-medium">
                        <span>Total: {{ $bal['current_balance'] }} Hari</span>
                        @if(($bal['pending_held_days'] ?? 0) > 0)
                            <span class="text-amber-600 font-bold">Di-Hold: {{ $bal['pending_held_days'] }} Hari</span>
                        @else
                            <span>Terpakai: {{ $bal['used_balance'] }} Hari</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- NAV TAB --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-2 flex space-x-2">
            <button wire:click="$set('activeTab', 'summary')" class="px-4 py-2 text-sm font-medium rounded-lg transition {{ $activeTab === 'summary' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                📝 Form Pengajuan Cuti
            </button>
            <button wire:click="$set('activeTab', 'history')" class="px-4 py-2 text-sm font-medium rounded-lg transition {{ $activeTab === 'history' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                📋 Riwayat Pengajuan
            </button>
            <button wire:click="$set('activeTab', 'ledger')" class="px-4 py-2 text-sm font-medium rounded-lg transition {{ $activeTab === 'ledger' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                📜 Mutasi Saldo
            </button>
        </div>

        {{-- FORM PENGAJUAN --}}
        @if ($activeTab === 'summary')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 max-w-2xl space-y-4">
                <h2 class="font-semibold text-slate-800 text-lg">Buat Pengajuan Cuti Baru</h2>
                <form wire:submit="submitRequest" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Pilih Jenis Cuti</label>
                        <select wire:model.live="leaveTypeId" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                            <option value="0">-- Pilih Jenis Cuti --</option>
                            @foreach($leaveTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }} {{ $type->requires_document ? '(Wajib Surat)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('leaveTypeId') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                            <div class="relative mt-1">
                                <input type="date" wire:model.live="startDate" onclick="this.showPicker()" min="{{ date('Y-m-d') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white cursor-pointer focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all font-medium text-slate-800">
                            </div>
                            @error('startDate') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                            <div class="relative mt-1">
                                <input type="date" wire:model.live="endDate" onclick="this.showPicker()" min="{{ $startDate ?: date('Y-m-d') }}" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm bg-white cursor-pointer focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all font-medium text-slate-800">
                            </div>
                            @error('endDate') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>


                    @if ($calculatedDays > 0)
                        @php
                            $selectedTypeName = optional($leaveTypes->firstWhere('id', $leaveTypeId))->name ?? 'Cuti';
                        @endphp
                        <div class="p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg text-sm font-medium">
                            🗓️ Total pengajuan Cuti: <span class="font-bold text-base">{{ $calculatedDays }} Hari</span>, menggunakan jenis Cuti: <span class="font-bold text-base">{{ $selectedTypeName }}</span>
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Alasan Cuti</label>
                        <textarea wire:model="reason" class="mt-1 w-full px-3 py-2 border border-slate-300 rounded-lg text-sm" rows="3" placeholder="Tuliskan alasan lengkap pengajuan cuti..."></textarea>
                        @error('reason') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Dokumen Pendukung (PDF/JPG/PNG)</label>
                        <input type="file" wire:model="document" class="mt-1 w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                        
                        <!-- Indikator Loading / Progress Upload -->
                        <div wire:loading wire:target="document" class="mt-2 p-2.5 bg-blue-50 border border-blue-200 rounded-lg text-xs font-semibold text-blue-700 flex items-center gap-2 animate-pulse">
                            <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Mengunggah dokumen pendukung... Mohon tunggu hingga selesai.</span>
                        </div>

                        @if($document)
                            <div class="mt-2 text-xs text-emerald-700 font-bold flex items-center gap-1.5 bg-emerald-50 border border-emerald-200 p-2 rounded-lg">
                                <span>✓ Berkas terunggah: {{ $document->getClientOriginalName() }}</span>
                            </div>
                        @endif
                        @error('document') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center space-x-2">
                        <input type="checkbox" wire:model="isUrgent" id="urgentCheck" class="rounded text-emerald-600">
                        <label for="urgentCheck" class="text-sm font-medium text-amber-700">Pengajuan Urgent / Mendadak</label>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="document" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-medium text-sm rounded-lg shadow-sm transition">Kirim Pengajuan Cuti</button>
                </form>
            </div>
        @endif

        {{-- RIWAYAT PENGAJUAN --}}
        @if ($activeTab === 'history')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 font-semibold border-b">
                            <tr>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Total Hari</th>
                                <th class="p-3">Alasan</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($requests as $req)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">{{ $req->leaveType->name }}</td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        <div>{{ $req->reason }}</div>
                                        @if ($req->status === 'rejected' && ($req->manager_notes || $req->owner_notes))
                                            <div class="mt-1 p-2 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-700">
                                                <span class="font-bold">Alasan Penolakan:</span> {{ $req->manager_notes ?: $req->owner_notes }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-{{ $req->status_color }}-100 text-{{ $req->status_color }}-800">
                                            {{ $req->status_label }}
                                        </span>
                                    </td>

                                    <td class="p-3 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            @if(str_starts_with($req->status, 'pending_'))
                                                <button wire:click="cancelRequest({{ $req->id }})" wire:confirm="Apakah Anda yakin ingin membatalkan pengajuan cuti ini? Saldo yang di-hold akan otomatis dilepas kembali." class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-xs rounded-lg transition cursor-pointer">
                                                    ❌ Batalkan
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-4 text-center text-slate-400">Belum ada riwayat pengajuan cuti.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- MUTASI SALDO --}}
        @if ($activeTab === 'ledger')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 font-semibold border-b">
                            <tr>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Jenis Mutasi</th>
                                <th class="p-3">Sumber</th>
                                <th class="p-3">Jumlah</th>
                                <th class="p-3">Saldo Sebelum</th>
                                <th class="p-3">Saldo Sesudah</th>
                                <th class="p-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($transactions as $trx)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 text-slate-500">{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="p-3 font-medium">{{ $trx->leaveType->name }}</td>
                                    <td class="p-3"><span class="px-2 py-0.5 bg-slate-100 rounded text-xs">{{ $trx->source_label }}</span></td>
                                    <td class="p-3 font-bold {{ $trx->transaction_type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $trx->transaction_type === 'credit' ? '+' : '-' }}{{ $trx->amount }} Hari
                                    </td>
                                    <td class="p-3 text-slate-500">{{ $trx->balance_before }}</td>
                                    <td class="p-3 font-semibold text-slate-900">{{ $trx->balance_after }}</td>
                                    <td class="p-3 text-slate-500 text-xs">{{ $trx->notes }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Belum ada riwayat mutasi saldo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
