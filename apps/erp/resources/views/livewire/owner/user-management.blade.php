<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Manajemen Keamanan Akun</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Kelola akses pengguna, peran (role), dan reset password sistem.</p>
        </div>
        <!-- Hapus tambah pengguna button sesuai request -->
    </div>

    @if(session()->has('notify'))
        <div class="px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs border flex justify-between items-center {{ session('notify')['type'] === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
            <span>{{ session('notify')['message'] }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="relative w-full sm:w-[300px]">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama atau email..." 
                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>

            <div class="flex items-center gap-2 sm:ml-auto">
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Filter Akses:</label>
                <select wire:model.live="filterRole" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none cursor-pointer">
                    <option value="">Semua Akses</option>
                    <option value="owner">👑 Owner</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}">💼 {{ $dept }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th wire:click="sortBy('id')" class="py-3.5 px-5 cursor-pointer hover:text-slate-800 transition-colors select-none">
                            ID {!! $sortField === 'id' ? ($sortDirection === 'asc' ? '↑' : '↓') : '↕' !!}
                        </th>
                        <th wire:click="sortBy('name')" class="py-3.5 px-4 cursor-pointer hover:text-slate-800 transition-colors select-none">
                            Pengguna {!! $sortField === 'name' ? ($sortDirection === 'asc' ? '↑' : '↓') : '↕' !!}
                        </th>
                        <th wire:click="sortBy('role')" class="py-3.5 px-4 cursor-pointer hover:text-slate-800 transition-colors select-none">
                            Akses (Role) {!! $sortField === 'role' ? ($sortDirection === 'asc' ? '↑' : '↓') : '↕' !!}
                        </th>
                        <th class="py-3.5 px-5">Aksi Keamanan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @foreach($users as $user)
                        @php
                            $isInactive = !$user->isOwner() && $user->employee && !$user->employee->is_active;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $isInactive ? 'opacity-50 grayscale bg-slate-50/80' : '' }}">
                            <td class="py-4 px-5 text-slate-400 font-mono">#{{ $user->id }}</td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl overflow-hidden bg-slate-100 text-slate-500 flex items-center justify-center font-black text-sm flex-shrink-0">
                                        @if($user->profile_photo_path)
                                            <img src="{{ asset('storage/' . $user->profile_photo_path) }}" class="w-full h-full object-cover">
                                        @else
                                            {{ substr($user->name, 0, 1) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-black text-slate-800">{{ $user->name }}</div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                @if($user->role === 'owner')
                                    <span class="bg-red-50 text-red-600 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border border-red-100">
                                        👑 Owner
                                    </span>
                                @else
                                    <span class="bg-blue-50 text-blue-600 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border border-blue-100">
                                        💼 {{ $user->role }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex gap-2">
                                    <button wire:click="openEditModal({{ $user->id }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 hover:border-blue-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Edit Akses">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    @php
                                        // Cek apakah target user adalah Owner atau Direktur (DEP DIREKTUR)
                                        $targetIsOwner = $user->role === 'owner';
                                        $targetIsDirektur = !$targetIsOwner
                                            && $user->employee
                                            && $user->employee->position
                                            && $user->employee->position->department
                                            && strtoupper($user->employee->position->department->name) === 'DEP DIREKTUR';
                                        $canGeneratePassword = auth()->user()->isOwner() || (!$targetIsOwner && !$targetIsDirektur);
                                    @endphp
                                    @if($canGeneratePassword)
                                    <button wire:click="generateNewPassword({{ $user->id }})" wire:confirm="Anda yakin ingin me-reset password pengguna ini? Password baru akan digenerate secara otomatis." class="bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-100 hover:border-amber-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center" title="Generate Ulang Password">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $users->links(data: ['scrollTo' => false]) }}
        </div>
    </div>

    <!-- Create Modal removed according to user request -->

    <!-- Edit Modal -->
    @if($showEditModal)
    <div x-data="{ show: @entangle('showEditModal') }" x-show="show" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" @click="show = false"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[500px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-sm font-black text-slate-900">Edit Data & Akses</h3>
                <button @click="show = false" class="bg-transparent border-none text-slate-400 hover:text-slate-600 cursor-pointer p-1"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>
            <form wire:submit.prevent="updateUser" class="p-6 space-y-4">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Lengkap</label>
                    <input type="text" wire:model="name" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" required>
                    @error('name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Alamat Email</label>
                    <input type="email" wire:model="email" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" required>
                    @error('email') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Hak Akses (Role)</label>
                    <select wire:model="role" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer" required>
                        <option value="owner">Pemilik (Owner)</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}">{{ $dept }}</option>
                        @endforeach
                    </select>
                    @error('role') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                </div>
                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" @click="show = false" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg shadow-blue-500/10 cursor-pointer">Update Akses</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Generated Password Modal -->
    @if($showPasswordModal)
    <div x-data="{ show: @entangle('showPasswordModal') }" x-show="show" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-[60] p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0 bg-slate-900/40" @click="show = false"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[400px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden text-center">
            <div class="p-6">
                <div class="w-16 h-16 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </div>
                <h3 class="text-sm font-black text-slate-900">Password Berhasil Di-reset!</h3>
                <p class="text-[11px] font-semibold text-slate-400 leading-relaxed my-3">Akun dengan email <strong class="text-slate-800">{{ $generatedUserEmail }}</strong> telah diberikan kata sandi baru. Harap copy dan simpan sekarang, karena ini tidak akan ditampilkan lagi.</p>
                
                <div class="bg-slate-50 border-2 border-dashed border-slate-200 p-4 rounded-2xl relative mt-4">
                    <div class="font-mono text-xl font-black tracking-widest text-slate-800" id="newPasswordText">{{ $generatedPassword }}</div>
                </div>
            </div>
            <div class="p-4 bg-slate-50 border-t border-slate-100">
                <button @click="show = false" class="w-full bg-slate-950 hover:bg-slate-900 text-white py-3 rounded-2xl font-black text-xs transition-all shadow-md shadow-slate-950/10 cursor-pointer">Tutup Peringatan</button>
            </div>
        </div>
    </div>
    @endif
</div>
