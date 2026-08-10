<div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto space-y-6">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <h1 class="text-2xl font-bold text-slate-800">Approval Pengajuan Cuti (Manager Level)</h1>
            <p class="text-sm text-slate-500">Daftar pengajuan cuti tim/outlet yang membutuhkan verifikasi Manager</p>
        </div>

        @if (session()->has('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-xl">
                {{ session('success') }}
            </div>
        @endif

        {{-- Navigasi Tab Manager --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-2 flex space-x-2">
            <button wire:click="$set('activeTab', 'pending')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'pending' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                ⏳ Antrean Approval Saya
            </button>
            <button wire:click="$set('activeTab', 'history')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'history' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                📜 Riwayat Approval Saya
            </button>
        </div>

        {{-- TAB 1: ANTREAN APPROVAL PENDING --}}
        @if($activeTab === 'pending')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 font-semibold text-slate-700 border-b">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Outlet</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal Rentang</th>
                                <th class="p-3">Hari Kerja</th>
                                <th class="p-3">Alasan</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($pendingApprovals as $req)
                                @php
                                    $stepIndex = 0;
                                    if (preg_match('/pending_step_(\d+)/', $req->status, $m)) {
                                        $stepIndex = (int)$m[1];
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">{{ $req->employee->user->name ?? '-' }}</td>
                                    <td class="p-3">{{ $req->employee->outlet->name ?? '-' }}</td>
                                    <td class="p-3">
                                        <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">
                                            {{ $req->leaveType->name }}
                                        </span>
                                    </td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        <div>{{ $req->reason }}</div>
                                        <span class="text-[10px] text-amber-600 font-bold uppercase tracking-wider block mt-0.5">
                                            {{ $req->status_label }}
                                        </span>
                                    </td>
                                    <td class="p-3 flex items-center gap-2">
                                        <button wire:click="openDetail({{ $req->id }})" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold rounded-lg text-xs transition">🔍 Detail</button>
                                        <button wire:click="approve({{ $req->id }}, {{ $stepIndex }})" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded-lg text-xs shadow-sm">Setujui</button>
                                        <button wire:click="openRejectModal({{ $req->id }})" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg text-xs">Tolak</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Tidak ada pengajuan cuti yang menunggu approval Manager.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB 2: RIWAYAT APPROVAL MANAGER --}}
        @if($activeTab === 'history')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <div class="flex justify-between items-center flex-wrap gap-4">
                    <div>
                        <h2 class="font-semibold text-slate-800">Riwayat Approval Cuti Tim</h2>
                        <p class="text-xs text-slate-500">Daftar rekapitulasi pengajuan cuti bawahan yang telah disetujui / ditolak</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 font-semibold text-slate-700 border-b">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal Cuti</th>
                                <th class="p-3">Total Hari</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Diproses Oleh</th>
                                <th class="p-3">Tanggal Diproses</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse($approvalHistory as $req)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">
                                        <div>{{ $req->employee->user->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-400 font-normal">{{ $req->employee->position->title ?? '-' }} • {{ $req->employee->outlet->name ?? '-' }}</div>
                                    </td>
                                    <td class="p-3"><span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">{{ $req->leaveType->name }}</span></td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        @if($req->status === 'approved')
                                            <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-black">Disetujui</span>
                                        @else
                                            <span class="px-2.5 py-1 bg-rose-100 text-rose-800 rounded-full text-xs font-black">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs">
                                        @if($req->ownerApprovedBy)
                                            <div class="font-bold text-slate-800">Owner: {{ $req->ownerApprovedBy->name }}</div>
                                        @elseif($req->managerApprovedBy)
                                            <div class="font-bold text-slate-800">Manager: {{ $req->managerApprovedBy->name }}</div>
                                        @else
                                            <div class="text-slate-400">-</div>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs text-slate-500">
                                        {{ $req->updated_at ? $req->updated_at->translatedFormat('d M Y H:i') : '-' }}
                                    </td>
                                    <td class="p-3">
                                        <button wire:click="openDetail({{ $req->id }})" class="px-3 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold rounded-lg text-xs transition">🔍 Detail</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="p-4 text-center text-slate-400">Belum ada riwayat approval cuti tim.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($approvalHistory)
                    <div>{{ $approvalHistory->links() }}</div>
                @endif
            </div>
        @endif

        {{-- MODAL DETAIL PENGAJUAN --}}
        @if ($showDetailModal && $selectedRequest)
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-slate-900 text-lg">Detail Pengajuan Cuti</h3>
                        <button wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Karyawan:</span> <span class="font-bold text-slate-800">{{ $selectedRequest->employee->user->name ?? '-' }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Jabatan / Outlet:</span> <span class="font-medium">{{ $selectedRequest->employee->position->title ?? '-' }} ({{ $selectedRequest->employee->outlet->name ?? '-' }})</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Jenis Cuti:</span> <span class="font-bold text-emerald-600">{{ $selectedRequest->leaveType->name }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Rentang Tanggal:</span> <span class="font-medium">{{ $selectedRequest->start_date->format('d M Y') }} s/d {{ $selectedRequest->end_date->format('d M Y') }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Total Hari Kerja:</span> <span class="font-black text-slate-900 text-base">{{ $selectedRequest->total_days }} Hari</span></div>
                        
                        <div>
                            <span class="text-slate-500 block mb-1">Alasan Pengajuan:</span>
                            <div class="p-3 bg-slate-50 border rounded-xl text-slate-700 italic">{{ $selectedRequest->reason ?: 'Tidak ada catatan.' }}</div>
                        </div>

                        @if ($selectedRequest->document_path)
                            @php
                                $docUrl = asset('storage/' . $selectedRequest->document_path);
                                $ext    = strtolower(pathinfo($selectedRequest->document_path, PATHINFO_EXTENSION));
                                $isImg  = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
                            @endphp
                            <div x-data="{ showLightbox: false }" class="pt-2 border-t">
                                <span class="text-slate-500 block mb-1 font-medium">Dokumen Pendukung:</span>
                                
                                <!-- Embedded Direct Thumbnail -->
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-col items-start gap-2">
                                    @if($isImg)
                                        <div @click="showLightbox = true" class="relative group cursor-pointer overflow-hidden rounded-lg border border-slate-200 max-h-48 w-full flex items-center justify-center bg-slate-100">
                                            <img src="{{ $docUrl }}" alt="Dokumen Cuti" class="max-h-48 object-contain transition-transform group-hover:scale-105">
                                            <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-1">
                                                🔍 Klik Perbesar Tampilan Full
                                            </div>
                                        </div>
                                    @else
                                        <div class="w-full flex items-center justify-between bg-white p-3 rounded-lg border border-slate-200">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xl">📄</span>
                                                <div>
                                                    <div class="text-xs font-bold text-slate-800">Berkas Dokumen PDF</div>
                                                    <div class="text-[10px] text-slate-400">Format PDF Pendukung</div>
                                                </div>
                                            </div>
                                            <button type="button" @click="showLightbox = true" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs rounded-lg transition">
                                                🔍 Lihat Full In-Page
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <!-- IN-PAGE FULLSCREEN LIGHTBOX VIEWER -->
                                <template x-teleport="body">
                                    <div x-show="showLightbox" x-transition style="position: fixed; inset: 0; z-index: 999999; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); display: flex; flex-direction: column; padding: 1.5rem;" @keydown.escape.window="showLightbox = false">
                                        <div style="display: flex; justify-content: space-between; align-items: center; color: white; margin-bottom: 1rem;">
                                            <div style="font-weight: 800; font-size: 1rem;">Lampiran Dokumen Cuti - {{ $selectedRequest->employee->user->name ?? '' }}</div>
                                            <button type="button" @click="showLightbox = false" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 0.5rem 1rem; border-radius: 9999px; font-weight: 800; cursor: pointer;">✕ Tutup Viewer</button>
                                        </div>
                                        <div style="flex: 1; display: flex; items-center; justify-content: center; overflow: hidden; background: rgba(0,0,0,0.4); border-radius: 16px; padding: 1rem;">
                                            @if($isImg)
                                                <img src="{{ $docUrl }}" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;">
                                            @else
                                                <iframe src="{{ $docUrl }}" style="width: 100%; height: 100%; border: none; border-radius: 8px;"></iframe>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endif

                        @if ($selectedRequest->manager_notes || $selectedRequest->owner_notes)
                            <div class="pt-2 border-t">
                                <span class="text-slate-500 block mb-1">Riwayat Catatan Audit:</span>
                                <p class="text-xs text-slate-600 bg-amber-50 p-2.5 rounded-lg border border-amber-200">{{ $selectedRequest->manager_notes ?: $selectedRequest->owner_notes }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end pt-2">
                        <button wire:click="closeDetail" class="px-4 py-2 bg-slate-100 text-slate-700 font-medium rounded-lg text-sm">Tutup</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- MODAL REJECT REASON --}}
        @if ($showRejectModal)
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-rose-600 text-lg">Penolakan Pengajuan Cuti</h3>
                        <button wire:click="$set('showRejectModal', false)" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs text-slate-500">Berikan alasan jelas mengapa pengajuan cuti ini ditolak. Alasan ini akan dikirimkan langsung ke dashboard karyawan.</p>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alasan Penolakan</label>
                            <textarea wire:model="rejectReason" class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-rose-500 focus:border-rose-500" rows="3" placeholder="Tuliskan alasan penolakan..."></textarea>
                            @error('rejectReason') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-2">
                        <button type="button" wire:click="$set('showRejectModal', false)" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg">Batal</button>
                        <button type="button" wire:click="executeReject" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-lg shadow-sm">Konfirmasi Tolak Cuti</button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
