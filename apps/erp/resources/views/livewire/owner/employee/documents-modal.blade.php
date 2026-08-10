    {{-- ===== MODAL DOKUMEN KARYAWAN ===== --}}
    @if($showDocsModal && $docsEmployee)
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[460px] my-auto rounded-2xl shadow-2xl shadow-slate-900/15 overflow-hidden border border-slate-100">

            {{-- Header --}}
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-violet-50 border border-violet-100 flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-xs font-black text-slate-800">Dokumen Karyawan</h2>
                        <p class="text-[10px] text-slate-400 font-semibold mt-0.5">{{ $docsEmployee->user->name ?? '-' }}
                            @if($docsEmployee->employee_code)
                                <span class="text-violet-500 font-black">· {{ $docsEmployee->employee_code }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                <button wire:click="closeDocsModal" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs font-black cursor-pointer transition-colors">✕</button>
            </div>

            {{-- Doc List --}}
            <div class="p-4">
                @php
                    $docList = [
                        ['icon' => '🪪', 'label' => 'KTP', 'current' => $docsEmployee->doc_ktp, 'wire' => 'doc_ktp'],
                        ['icon' => '👨‍👩‍👧', 'label' => 'Kartu Keluarga (KK)', 'current' => $docsEmployee->doc_kk, 'wire' => 'doc_kk'],
                        ['icon' => '🧾', 'label' => 'NPWP', 'current' => $docsEmployee->doc_npwp, 'wire' => 'doc_npwp_file'],
                        ['icon' => '📋', 'label' => 'Surat Perjanjian Kerja', 'current' => $docsEmployee->doc_contract, 'wire' => 'doc_contract_file'],
                    ];
                @endphp
                <div class="space-y-2">
                    @foreach($docList as $doc)
                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl border {{ $doc['current'] ? 'border-emerald-100 bg-emerald-50/40' : 'border-slate-100 bg-slate-50/60' }} hover:border-violet-200 hover:bg-violet-50/30 transition-all group">
                        {{-- Icon & Label --}}
                        <span class="text-base leading-none flex-shrink-0">{{ $doc['icon'] }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-[10px] font-black text-slate-700 uppercase tracking-wide">{{ $doc['label'] }}</span>
                                @if($doc['current'])
                                    <span class="text-[9px] font-black text-emerald-600 bg-emerald-100 px-1.5 py-0.5 rounded-full">✓ Ada</span>
                                @endif
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="file" wire:model="{{ $doc['wire'] }}" accept=".jpg,.jpeg,.png,.pdf"
                                    class="text-[10px] text-slate-500 w-full
                                    file:py-1 file:px-2.5 file:rounded-lg file:border-0
                                    file:text-[9px] file:font-black
                                    file:bg-violet-100 file:text-violet-700
                                    hover:file:bg-violet-200 file:cursor-pointer
                                    file:transition-colors file:mr-2">
                            </label>
                            @error($doc['wire']) <span class="text-red-500 text-[9px] font-bold block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                        {{-- View link --}}
                        @if($doc['current'])
                        <a href="{{ asset('storage/' . $doc['current']) }}" target="_blank"
                           class="flex-shrink-0 w-7 h-7 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-600 flex items-center justify-center transition-colors"
                           title="Lihat file">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        </a>
                        @else
                        <div class="flex-shrink-0 w-7 h-7 rounded-lg bg-slate-100 text-slate-300 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>

                {{-- SP Section --}}
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-black text-slate-700 uppercase tracking-wide">Surat Peringatan (SP)</span>
                        @if(auth()->user()->hasAccess('mgmt_employees', 'edit'))
                        <button type="button" wire:click="openSpModal({{ $docsEmployee->id }}); $set('showDocsModal', false)" class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 hover:border-rose-200 px-2 py-1 rounded-lg text-[9px] font-black transition-all cursor-pointer flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Tambah SP</span>
                        </button>
                        @endif
                    </div>
                    @php $spList = $docsEmployee->warning_letters ?? []; @endphp
                    @if(count($spList) > 0)
                        <div class="space-y-1.5 max-h-[150px] overflow-y-auto pr-1">
                            @foreach($spList as $index => $sp)
                                @php
                                    $isExpired = !empty($sp['expires_at']) && \Carbon\Carbon::parse($sp['expires_at'])->isPast();
                                @endphp
                                <div class="flex items-center justify-between p-2 rounded-lg border {{ $isExpired ? 'border-slate-100 bg-slate-50/50' : 'border-rose-100 bg-rose-50/30' }} text-[10px]">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-black text-rose-700">{{ $sp['type'] }}</span>
                                            <span class="text-[9px] text-slate-400 font-semibold">{{ \Carbon\Carbon::parse($sp['issued_at'])->format('d M Y') }}</span>
                                            @if($isExpired)
                                                <span class="text-[8px] font-bold text-slate-400 bg-slate-100 px-1 rounded">Kedaluwarsa</span>
                                            @else
                                                <span class="text-[8px] font-bold text-rose-600 bg-rose-100 px-1 rounded">Aktif</span>
                                            @endif
                                        </div>
                                        @if(!empty($sp['notes']))
                                            <p class="text-[9px] text-slate-500 mt-0.5 truncate">{{ $sp['notes'] }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if(!empty($sp['file_path']))
                                            <a href="{{ asset('storage/' . $sp['file_path']) }}" target="_blank" class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                            </a>
                                        @endif
                                        @if(auth()->user()->hasAccess('mgmt_employees', 'full'))
                                            <button type="button" wire:click="deleteSp({{ $docsEmployee->id }}, {{ $index }})" class="w-6 h-6 rounded-md bg-rose-100 hover:bg-rose-200 text-rose-600 flex items-center justify-center transition-colors">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[10px] text-slate-400 font-semibold italic text-center py-2">Belum ada Surat Peringatan (SP).</p>
                    @endif
                </div>

                <p class="text-center text-[9px] text-slate-300 font-semibold mt-3">JPG · PNG · PDF · Maks 5MB</p>
            </div>

            {{-- Footer --}}
            <div class="px-4 pb-4 flex gap-2 justify-end">
                <button wire:click="closeDocsModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-[10px] font-black transition-all cursor-pointer">Batal</button>
                <button wire:click="saveDocuments" class="px-5 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-[10px] font-black transition-all shadow-md shadow-violet-500/20 cursor-pointer flex items-center gap-1.5">
                    <span wire:loading.remove wire:target="saveDocuments">Simpan Dokumen</span>
                    <span wire:loading wire:target="saveDocuments" class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menyimpan...
                    </span>
                </button>
            </div>

        </div>
    </div>
    @endif
