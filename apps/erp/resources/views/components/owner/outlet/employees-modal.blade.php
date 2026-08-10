    <!-- Outlet Employees Modal -->
    @if($showEmployeesModal && $employeesOutlet)
    <div x-data="{ show: true }" x-show="show" x-init="if (typeof lucide !== 'undefined') lucide.createIcons()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 py-8 px-4 md:py-12 overflow-y-auto" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeEmployeesModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[440px] shadow-2xl overflow-hidden max-h-[90vh] sm:max-h-[80vh] flex flex-col my-auto">
            <!-- Header Modal -->
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50 flex-shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="users" class="w-4.5 h-4.5"></i>
                    </div>
                    <div class="text-left">
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Daftar Karyawan</h3>
                        <p class="text-[10px] font-bold text-slate-400">Outlet: {{ $employeesOutlet->name }}</p>
                    </div>
                </div>
                <button wire:click="closeEmployeesModal" class="text-slate-400 hover:text-slate-600 transition-colors cursor-pointer border-none bg-transparent flex items-center justify-center">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-6 space-y-3.5">
                @forelse($employeesOutlet->employees as $emp)
                <div class="p-3.5 rounded-2xl border border-slate-100 hover:border-slate-200 bg-slate-50/30 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500">
                            <i data-lucide="user" class="w-4.5 h-4.5"></i>
                        </div>
                        <div class="text-left">
                            <h4 class="text-xs font-extrabold text-slate-800">{{ $emp->user->name }}</h4>
                            <p class="text-[9px] font-bold text-slate-400 mt-0.5">
                                {{ $emp->employee_code ?: $emp->nik ?: '-' }} • <span class="text-slate-500">{{ $emp->position->title ?? 'Staf' }}</span>
                            </p>
                        </div>
                    </div>
                    <div>
                        @if($emp->is_active)
                        <span class="text-emerald-600 font-extrabold text-[8px] bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                            <span class="w-1 h-1 bg-emerald-500 rounded-full"></span>
                            <span>AKTIF</span>
                        </span>
                        @else
                        <span class="text-slate-500 font-extrabold text-[8px] bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                            <span class="w-1 h-1 bg-slate-400 rounded-full"></span>
                            <span>NONAKTIF</span>
                        </span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-12 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                        <i data-lucide="users" class="w-6 h-6"></i>
                    </div>
                    <span class="text-xs font-semibold text-slate-400 block">Tidak ada karyawan di outlet ini.</span>
                </div>
                @endforelse
            </div>

            <!-- Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex-shrink-0">
                <button wire:click="closeEmployeesModal" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
    @endif
