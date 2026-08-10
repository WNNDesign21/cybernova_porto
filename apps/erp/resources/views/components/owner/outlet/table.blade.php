        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5">Kode</th>
                        <th class="py-3.5 px-4">Nama Outlet</th>
                        <th class="py-3.5 px-4 hidden sm:table-cell">Kategori</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($outlets as $out)
                    <tr class="hover:bg-slate-50/60 transition-colors" wire:key="outlet-{{ $out->id }}">
                        <td class="py-4 px-5 font-mono font-bold text-blue-600">
                            {{ $out->code }}
                        </td>
                        <td class="py-4 px-4">
                            <div class="font-black text-slate-800">{{ $out->name }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1">
                                <i data-lucide="user" class="w-3 h-3 text-slate-400"></i>
                                <span>PIC: {{ $out->pic_name ?: 'Belum Ditunjuk' }}</span>
                            </div>
                        </td>
                        <td class="py-4 px-4 hidden sm:table-cell">
                            @if($out->category)
                                <span class="bg-blue-50 text-blue-600 border border-blue-100 px-2 py-0.5 rounded text-[10px] font-black uppercase">
                                    {{ $out->category }}
                                </span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-4 px-4">
                            @if($out->status == 'active')
                                <span class="text-emerald-600 font-extrabold text-[10px] bg-emerald-50 border border-emerald-100 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                    <span>AKTIF</span>
                                </span>
                            @elseif($out->status == 'under_construction')
                                <span class="text-amber-600 font-extrabold text-[10px] bg-amber-50 border border-amber-100 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                                    <span>PEMBANGUNAN</span>
                                </span>
                            @else
                                <span class="text-red-600 font-extrabold text-[10px] bg-red-50 border border-red-100 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span>
                                    <span>NONAKTIF</span>
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-5 text-right">
                            <div class="flex flex-wrap sm:flex-nowrap justify-end gap-1.5 sm:gap-2">
                                <button wire:click="viewEmployees({{ $out->id }})" class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-600 px-2.5 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer" title="Lihat Karyawan">
                                    Lihat Karyawan
                                </button>
                                <button wire:click="viewOutlet({{ $out->id }})" class="bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer" title="Lihat Detail">
                                    Detail
                                </button>
                                <button wire:click="editOutlet({{ $out->id }})" class="bg-blue-50 hover:bg-blue-100 border border-blue-100 text-blue-600 px-3 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer" title="Edit Data">
                                    Edit
                                </button>
                                <button wire:click="deleteOutlet({{ $out->id }})" onclick="confirm('Yakin ingin menghapus outlet ini? Tindakan ini tidak bisa dibatalkan.') || event.stopImmediatePropagation()" class="bg-red-50 hover:bg-red-100 border border-red-100 text-red-600 px-3 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer" title="Hapus Outlet">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center bg-slate-50/50">
                            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                                <i data-lucide="store" class="w-6 h-6"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-400 block">Tidak ada outlet yang cocok dengan kriteria pencarian.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
