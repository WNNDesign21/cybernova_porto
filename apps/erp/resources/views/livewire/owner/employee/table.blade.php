    {{-- Table --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 select-none">
                        {{-- ID Karyawan --}}
                        <th wire:click="sortBy('employee_code')" class="py-3.5 px-4 hidden sm:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>ID Karyawan</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'employee_code' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'employee_code')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Karyawan --}}
                        <th wire:click="sortBy('name')" class="py-3.5 px-5 cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Karyawan</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'name' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'name')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Outlet --}}
                        <th wire:click="sortBy('outlet')" class="py-3.5 px-4 cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Outlet</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'outlet' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'outlet')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Jabatan --}}
                        <th wire:click="sortBy('position')" class="py-3.5 px-4 cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Jabatan</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'position' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'position')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Status Kepegawaian --}}
                        <th wire:click="sortBy('employment_status')" class="py-3.5 px-4 hidden sm:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Status</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'employment_status' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'employment_status')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Hari Kerja --}}
                        <th wire:click="sortBy('working_days')" class="py-3.5 px-4 hidden sm:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Hari Kerja</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'working_days' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'working_days')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Bergabung --}}
                        <th wire:click="sortBy('join_date')" class="py-3.5 px-4 hidden md:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Bergabung</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'join_date' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'join_date')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Kontrak Habis --}}
                        <th wire:click="sortBy('contract_end')" class="py-3.5 px-4 hidden md:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Kontrak Habis</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'contract_end' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'contract_end')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Aktif --}}
                        <th wire:click="sortBy('is_active')" class="py-3.5 px-4 hidden sm:table-cell cursor-pointer hover:bg-slate-100/80 hover:text-slate-700 transition-colors group">
                            <div class="flex items-center gap-1.5">
                                <span>Aktif</span>
                                <span class="text-xs transition-opacity {{ $sortField === 'is_active' ? 'text-blue-600 font-black' : 'text-slate-300 opacity-40 group-hover:opacity-100' }}">
                                    @if($sortField === 'is_active')
                                        {{ $sortDirection === 'asc' ? '▲' : '▼' }}
                                    @else
                                        ⇅
                                    @endif
                                </span>
                            </div>
                        </th>

                        {{-- Aksi --}}
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($employees as $emp)
                    <tr class="hover:bg-slate-50/50 transition-colors {{ !$emp->is_active ? 'opacity-50 grayscale bg-slate-50/50' : '' }}">
                        <td class="py-4 px-4 hidden sm:table-cell">
                            @if($emp->employee_code)
                                <span class="font-mono text-[10px] font-black bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded-lg border border-indigo-100">{{ $emp->employee_code }}</span>
                            @else
                                <span class="text-slate-300 text-[10px]">—</span>
                            @endif
                        </td>
                        <td class="py-4 px-5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl overflow-hidden bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-sm flex-shrink-0 shadow-sm {{ ($emp->user && $emp->user->profile_photo_path) ? 'cursor-zoom-in' : '' }}"
                                     @if($emp->user && $emp->user->profile_photo_path)
                                         @click.stop="photoLightbox = '{{ asset('storage/' . $emp->user->profile_photo_path) }}'"
                                         title="Klik untuk lihat foto penuh"
                                     @endif>
                                    @if($emp->user && $emp->user->profile_photo_path)
                                        <img src="{{ asset('storage/' . $emp->user->profile_photo_path) }}" class="w-full h-full object-cover">
                                    @else
                                        {{ substr($emp->user->name ?? 'U', 0, 1) }}
                                    @endif
                                </div>
                                <div>
                                    <div class="font-black text-slate-800">{{ $emp->user->name ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $emp->user->email ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-4 text-slate-700">
                            @if($emp->outlet)
                                <span class="text-[9px] font-black text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded mr-1.5">{{ $emp->outlet->code }}</span>{{ $emp->outlet->name }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-4 px-4 text-slate-700">{{ $emp->position->title ?? '-' }}</td>
                        <td class="py-4 px-4 hidden sm:table-cell">
                            @php 
                                $sc = match($emp->employment_status) { 
                                     'permanent'=>['bg-emerald-50 text-emerald-600','Tetap'], 
                                     'contract'=>['bg-amber-50 text-amber-600','Kontrak'], 
                                     'probation'=>['bg-indigo-50 text-indigo-600','Probasi'], 
                                     default=>['bg-slate-50 text-slate-500', $emp->employment_status] 
                                }; 
                            @endphp
                            <span class="{{ $sc[0] }} px-2 py-0.5 rounded text-[10px] font-black uppercase">{{ $sc[1] }}</span>
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell">
                            <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[10px] font-black">{{ $emp->working_days ?? 26 }} Hari</span>
                        </td>
                        <td class="py-4 px-4 text-slate-500 hidden md:table-cell">{{ $emp->join_date ? $emp->join_date->format('d M Y') : '-' }}</td>
                        <td class="py-4 px-4 hidden md:table-cell">
                            @if($emp->contract_end)
                                @php $expired = $emp->contract_end->isPast(); $soon = !$expired && $emp->contract_end->diffInDays(now()) <= 30; @endphp
                                <span class="text-[10px] font-black px-2 py-0.5 rounded {{ $expired ? 'bg-red-50 text-red-600' : ($soon ? 'bg-amber-50 text-amber-600' : 'bg-slate-50 text-slate-500') }}">
                                    {{ $emp->contract_end->format('d M Y') }}
                                </span>
                            @else
                                <span class="text-slate-300 text-[10px]">—</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold {{ $emp->is_active ? 'text-emerald-500' : 'text-red-500' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $emp->is_active ? 'bg-emerald-500 animate-pulse' : 'bg-red-500' }}"></span>
                                {{ $emp->is_active ? 'Aktif' : 'Non-Aktif' }}
                            </span>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex items-center justify-center gap-2">
                                <button wire:click="viewEmployee({{ $emp->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 hover:border-blue-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <span>Lihat</span>
                                </button>
                                @if($emp->phone_number)
                                @php $waNumber = preg_replace('/[^0-9]/', '', $emp->phone_number); $waNumber = preg_replace('/^0/', '62', $waNumber); @endphp
                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-100 hover:border-emerald-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.113.549 4.094 1.512 5.814L.057 23.21a.75.75 0 00.927.925l5.448-1.437A11.944 11.944 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.89 0-3.66-.522-5.174-1.43l-.37-.22-3.838 1.013 1.03-3.757-.242-.386A10 10 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
                                    <span>WA</span>
                                </a>
                                @else
                                <span class="bg-slate-100 text-slate-400 border border-slate-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black flex items-center gap-1 opacity-60 cursor-not-allowed select-none" title="No. HP tidak terdaftar">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.113.549 4.094 1.512 5.814L.057 23.21a.75.75 0 00.927.925l5.448-1.437A11.944 11.944 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.89 0-3.66-.522-5.174-1.43l-.37-.22-3.838 1.013 1.03-3.757-.242-.386A10 10 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/></svg>
                                    <span>WA</span>
                                </span>
                                @endif

                                <button wire:click="openDocsModal({{ $emp->id }})" class="bg-violet-50 hover:bg-violet-100 text-violet-600 border border-violet-100 hover:border-violet-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <span>Dokumen</span>
                                </button>
                                @if(auth()->user()->hasAccess('mgmt_employees', 'edit'))
                                <button wire:click="editEmployee({{ $emp->id }})" class="bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-100 hover:border-amber-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    <span>Edit</span>
                                </button>
                                @endif
                                @if($activeTab === 'deleted')
                                 <button wire:click="restoreEmployee({{ $emp->id }})" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-100 hover:border-emerald-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                     <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                     <span>Pulihkan</span>
                                 </button>
                                 @else
                                 @if(auth()->user()->hasAccess('mgmt_employees', 'full'))
                                <button onclick="confirm('Apakah Anda yakin ingin menghapus data karyawan {{ $emp->user->name ?? '' }}?') || event.stopImmediatePropagation()" wire:click="deleteEmployee({{ $emp->id }})" class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 hover:border-rose-200 px-2.5 py-1.5 rounded-xl text-[10px] font-black transition-all cursor-pointer flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    <span>Hapus</span>
                                </button>
                                <button wire:click="confirmToggleStatus({{ $emp->id }})"
                                    class="px-2.5 py-1.5 rounded-xl text-[10px] font-black cursor-pointer transition-all border {{ $emp->is_active ? 'bg-red-50 hover:bg-red-100 text-red-500 border-red-100 hover:border-red-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-500 border-emerald-100 hover:border-emerald-200' }}">
                                    {{ $emp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-16 text-slate-400 font-bold">
                            <div class="text-3xl mb-2">👥</div>
                            <div>Tidak ada karyawan ditemukan.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $employees->links() }}</div>
    </div>
