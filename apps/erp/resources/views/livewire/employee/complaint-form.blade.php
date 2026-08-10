<div class="flex flex-col md:flex-row gap-4 max-w-7xl mx-auto p-2 md:p-4" 
     style="font-family:'Plus Jakarta Sans',sans-serif;color:#1e293b;height: calc(100vh - 100px);" 
     x-data="{ isDetailOpen: @entangle('selectedComplaintId') }"
     wire:poll.30s.keep-alive>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Flash Notifications --}}
    @if(session()->has('success'))
        <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)"
             class="fixed top-5 right-5 z-[99999] bg-emerald-50 border border-emerald-250 text-emerald-700 px-5 py-3.5 rounded-2xl font-black text-xs shadow-xl flex items-center gap-2 animate-in fade-in slide-in-from-top-4 duration-300">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session()->has('error'))
        <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)"
             class="fixed top-5 right-5 z-[99999] bg-red-50 border border-red-250 text-red-700 px-5 py-3.5 rounded-2xl font-black text-xs shadow-xl flex items-center gap-2 animate-in fade-in slide-in-from-top-4 duration-300">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Left Side: Complaint List Panel --}}
    <div class="w-full md:w-[360px] shrink-0 bg-white border border-slate-100 rounded-3xl shadow-sm flex flex-col h-full overflow-hidden"
         :class="{ 'hidden md:flex': isDetailOpen }">
        {{-- Header Panel --}}
        <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
            <div>
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Aduan & Pesan Saya</h2>
                <p class="text-[9px] font-bold text-slate-400 mt-0.5">Riwayat laporan Anda ke Manajemen.</p>
            </div>
            @if(Auth::user()->hasPageAction('my_complaints', 'edit'))
                <button wire:click="$set('showForm',true)"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl px-3 py-2 text-[10px] font-black cursor-pointer transition-all shadow-md shadow-emerald-500/10 flex items-center gap-1">
                    <span>➕</span><span>Baru</span>
                </button>
            @endif
        </div>

        {{-- Scrollable List Area --}}
        <div class="flex-1 overflow-y-auto divide-y divide-slate-50 p-2 space-y-1.5">
            @forelse($myComplaints as $c)
                @php
                    $statusConfig = match($c->status) {
                        'open'               => ['bg'=>'bg-orange-50', 'txt'=>'text-orange-700', 'border'=>'border-orange-100', 'label'=>'Menunggu Respon'],
                        'in_progress'        => ['bg'=>'bg-blue-50', 'txt'=>'text-blue-700', 'border'=>'border-blue-100', 'label'=>'Diproses'],
                        'responded'          => ['bg'=>'bg-indigo-50', 'txt'=>'text-indigo-700', 'border'=>'border-indigo-100', 'label'=>'Direspon'],
                        'pending_validation' => ['bg'=>'bg-amber-50', 'txt'=>'text-amber-700', 'border'=>'border-amber-100', 'label'=>'Menunggu Validasi'],
                        'closed'             => ['bg'=>'bg-emerald-50', 'txt'=>'text-emerald-700', 'border'=>'border-emerald-100', 'label'=>'Selesai'],
                        'rejected'           => ['bg'=>'bg-red-50', 'txt'=>'text-red-700', 'border'=>'border-red-100', 'label'=>'Ditolak'],
                        default              => ['bg'=>'bg-slate-50', 'txt'=>'text-slate-750', 'border'=>'border-slate-100', 'label'=>$c->status]
                    };
                    $urgencyColor = match($c->urgency) { 'critical'=>'bg-red-500','high'=>'bg-orange-500','medium'=>'bg-amber-500',default=>'bg-emerald-500' };
                    $isSelected = $selectedComplaintId === $c->id;
                @endphp
                <div wire:click="openDetail({{ $c->id }})"
                     class="p-4 rounded-2xl border transition-all cursor-pointer flex items-start gap-3 relative overflow-hidden group {{ $isSelected ? 'bg-slate-50 border-emerald-300 shadow-sm' : 'bg-white border-slate-100/70 hover:bg-slate-50/50 hover:border-slate-200' }}">
                    <div class="w-1 h-8 rounded-full shrink-0 mt-0.5 {{ $urgencyColor }}"></div>
                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex items-center justify-between text-[9px] font-black tracking-wider uppercase">
                            <span class="text-slate-400 font-mono">{{ $c->ticket_no }}</span>
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded-md {{ $statusConfig['bg'] }} {{ $statusConfig['txt'] }} border {{ $statusConfig['border'] }}">{{ $statusConfig['label'] }}</span>
                                @if($c->hasUnreadMessagesForReporter())
                                    <span class="bg-red-500 text-white px-1 py-0.5 rounded-md animate-pulse">Baru</span>
                                @endif
                            </div>
                        </div>
                        <div class="font-black text-slate-800 text-[11px] truncate leading-tight group-hover:text-emerald-700 transition-colors">{{ $c->subject }}</div>
                        <div class="text-[10px] text-slate-400 font-bold truncate">
                            Target: {{ $c->target_label }}
                        </div>
                        <div class="flex justify-between items-center text-[8px] text-slate-400 font-semibold pt-1">
                            <span>💬 {{ $c->replies->count() }} pesan</span>
                            <span>{{ $c->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-16 px-4">
                    <span class="text-3xl block mb-2">📭</span>
                    <div class="text-xs font-black text-slate-700">Belum ada aduan</div>
                    <p class="text-[10px] font-bold text-slate-400 mt-1">Daftar laporan Anda kosong. Klik "Baru" untuk mengirim keluhan.</p>
                </div>
            @endforelse
        </div>
        

    </div>

    {{-- Right Side: Realtime Chat Room Panel --}}
    <div class="flex-1 bg-white border border-slate-100 rounded-3xl shadow-sm flex flex-col h-full overflow-hidden relative"
         :class="{ 'hidden md:flex': !isDetailOpen }">
        @if($detail)
            {{-- Room Header --}}
            <div class="px-6 py-4.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between z-10 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-mono font-bold text-slate-400">{{ $detail->ticket_no }}</span>
                        @php
                            $roomStatus = match($detail->status) {
                                'open'               => 'bg-orange-50 text-orange-700 border-orange-100',
                                'in_progress'        => 'bg-blue-50 text-blue-700 border-blue-100',
                                'responded'          => 'bg-indigo-50 text-indigo-700 border-indigo-100',
                                'pending_close'      => 'bg-amber-50 text-amber-700 border-amber-100',
                                'pending_validation' => 'bg-amber-50 text-amber-700 border-amber-100',
                                'closed'             => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                default              => 'bg-slate-50 text-slate-700 border-slate-100'
                            };
                            $roomStatusLabel = match($detail->status) {
                                'open'               => 'Menunggu Respon',
                                'in_progress'        => 'Sedang Ditangani',
                                'responded'          => 'Direspon',
                                'pending_close'      => 'Diajukan Selesai',
                                'pending_validation' => 'Validasi Direksi',
                                'closed'             => 'Selesai (Closed)',
                                default              => $detail->status
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black border uppercase tracking-wider {{ $roomStatus }}">
                            {{ $roomStatusLabel }}
                        </span>
                    </div>
                    <h3 class="text-xs font-black text-slate-800 truncate mt-1 leading-tight">{{ $detail->subject }}</h3>
                </div>

                {{-- Action Bar --}}
                <div class="flex items-center gap-1.5">
                    @if(($detail->status === 'open' || $detail->status === 'in_progress') && Auth::user()->hasPageAction('my_complaints', 'edit'))
                        <button wire:click="completeComplaint"
                                class="px-3.5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-[10px] font-black cursor-pointer transition-all shadow-sm shadow-emerald-500/10 flex items-center gap-1">
                            <span>✅</span>
                            <span>Ajukan Selesai</span>
                        </button>
                    @endif
                    <button wire:click="openWaTarget({{ $detail->id }})" class="px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-xl text-[10px] font-black transition-all border border-emerald-100 flex items-center gap-1">
                        💬 WhatsApp
                    </button>
                    <button wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 bg-slate-100 hover:bg-slate-200 p-2 rounded-xl transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            {{-- Room Layout split: Left (Info) - Right (Chat Area) --}}
            <div class="flex-1 flex flex-col lg:flex-row overflow-hidden">
                {{-- Info Box Column (Hidden on mobile) --}}
                <div class="hidden lg:flex w-[240px] border-r border-slate-100 bg-slate-50/20 p-5 flex-col justify-between overflow-y-auto shrink-0 gap-5">
                    <div class="space-y-4">
                        <div>
                            <span class="block text-[8px] font-black text-slate-400 uppercase tracking-widest">Penerima Pesan</span>
                            <div class="font-black text-slate-700 text-xs mt-1">{{ $detail->target_label }}</div>
                        </div>

                        <div class="bg-amber-50/40 border border-amber-100 rounded-2xl p-3.5 space-y-1.5">
                            <span class="block text-[8px] font-black text-amber-700 uppercase tracking-widest">Isi Aduan Awal</span>
                            <div class="text-[10px] font-semibold text-slate-600 leading-relaxed max-h-[140px] overflow-y-auto">{{ $detail->body }}</div>
                            @if($detail->attachment_path)
                                <a href="{{ asset('storage/'.$detail->attachment_path) }}" target="_blank"
                                   class="inline-flex items-center gap-1 mt-2 text-[9px] font-black text-blue-600 hover:underline">
                                    📎 Buka Lampiran
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Chat & Respond Area --}}
                <div class="flex-1 flex flex-col overflow-hidden bg-slate-50/30">
                    {{-- Chat Stream --}}
                    <div class="flex-1 overflow-y-auto p-5 space-y-4 flex flex-col-reverse">
                        @php $reversedReplies = $detail->replies->sortByDesc('created_at'); @endphp
                        @forelse($reversedReplies as $reply)
                            @php
                                $isSystem = $reply->type === 'system';
                                $isRollback = $reply->type === 'rollback';
                                $isMe = $reply->author_id === Auth::id();
                                $hasContent = !empty(trim((string) $reply->message)) || !empty($reply->attachment_path);
                            @endphp
                            
                            @if(!$hasContent) @continue @endif
                            
                            @if($isSystem)
                                <div class="flex justify-center my-1.5">
                                    <div class="bg-slate-100 text-slate-500 text-[9px] font-black px-3.5 py-1.5 rounded-full border border-slate-200 uppercase tracking-wider">
                                        ⚙️ {{ $reply->message }} · {{ $reply->created_at->translatedFormat('H:i') }}
                                    </div>
                                </div>
                            @else
                                <div class="flex w-full {{ $isMe ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-[75%] space-y-1">
                                        @if(!$isMe)
                                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider px-1">
                                                {{ $reply->author?->name ?? 'Responder' }}
                                            </div>
                                        @endif
                                        
                                        <div class="p-3.5 rounded-2xl border text-xs font-semibold leading-relaxed shadow-sm break-words {{ $isMe ? 'bg-emerald-600 text-white border-emerald-650 rounded-tr-none' : 'bg-white text-slate-700 border-slate-100 rounded-tl-none' }}">
                                            <div>{{ $reply->message }}</div>
                                            @if($reply->attachment_path)
                                                <div class="mt-2 pt-2 border-t {{ $isMe ? 'border-white/20' : 'border-slate-100' }}">
                                                    <a href="{{ asset('storage/'.$reply->attachment_path) }}" target="_blank"
                                                       class="inline-flex items-center gap-1 text-[10px] font-black {{ $isMe ? 'text-white hover:underline' : 'text-blue-600 hover:underline' }}">
                                                        📎 Buka Lampiran
                                                    </a>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="text-[8px] font-bold text-slate-400 px-1 {{ $isMe ? 'text-right' : 'text-left' }}">
                                            {{ $reply->created_at->translatedFormat('d M H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <div class="flex flex-col items-center justify-center h-full text-slate-400 gap-1.5">
                                <span class="text-2xl">💬</span>
                                <div class="text-xs font-black">Belum ada percakapan.</div>
                                <p class="text-[10px] font-semibold text-center max-w-[200px]">Pesan Anda sedang menunggu tanggapan dari pihak Manajemen.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Form Footer Input --}}
                    <div class="p-4 border-t border-slate-150 bg-white shrink-0">
                        @if(($detail->status === 'open' || $detail->status === 'in_progress') && Auth::user()->hasPageAction('my_complaints', 'edit'))
                            <form wire:submit.prevent="sendReply" class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <textarea wire:model="replyMsg" rows="1" placeholder="Ketik pesan balasan Anda..."
                                              class="flex-1 min-h-[44px] max-h-[120px] bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400 resize-none"></textarea>
                                    
                                    <button type="submit" wire:loading.attr="disabled"
                                            class="w-11 h-11 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl flex items-center justify-center shrink-0 transition-all shadow-md shadow-emerald-500/20 cursor-pointer">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                                    </button>
                                </div>
                                @error('replyMsg') <div class="text-red-500 text-[10px] font-bold">{{ $message }}</div> @enderror

                                <div class="flex items-center justify-between gap-4 pt-1.5 border-t border-slate-50">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Lampiran:</span>
                                        <input type="file" wire:model="replyFile" class="text-[10px] font-bold text-slate-500 focus:outline-none">
                                    </div>
                                    @error('replyFile') <div class="text-red-500 text-[10px] font-bold">{{ $message }}</div> @enderror
                                </div>
                            </form>
                        @elseif($detail->status === 'pending_close' || $detail->status === 'pending_validation')
                            <div class="bg-amber-50/50 border border-amber-250 rounded-2xl p-4 text-center text-xs font-black text-amber-800">
                                ⏳ Pengajuan penyelesaian keluhan sedang diproses dan ditinjau oleh Owner/HRD.
                            </div>
                        @else
                            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 text-center text-xs font-black text-emerald-800 flex items-center justify-center gap-2">
                                <span>🔒 Diskusi keluhan telah selesai dan ditutup.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="flex-1 flex flex-col items-center justify-center p-8 text-slate-400 gap-2">
                <span class="text-4xl">💬</span>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest mt-2">Pilih Obrolan</h3>
                <p class="text-[10px] font-bold text-center max-w-[240px] leading-relaxed mt-1">Silakan klik salah satu laporan di panel sebelah kiri untuk melihat detail diskusi.</p>
            </div>
        @endif
    </div>

    {{-- === FORM MODAL (BARU) === --}}
    @if($showForm)
    <div style="position:fixed;inset:0;z-index:99990;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showForm',false)" style="position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(6px);"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col p-6 space-y-4 z-10" @click.stop>
            <div>
                <h3 class="text-sm font-black text-slate-800 tracking-tight uppercase">✏️ Tulis Pesan Baru</h3>
                <p class="text-[10px] font-bold text-slate-400 mt-1">Kirim keluhan, aduan, atau pesan tertutup kepada Manajemen.</p>
            </div>

            {{-- Subject --}}
            <div class="space-y-1">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Judul Keluhan / Judul *</label>
                <select wire:model.live="subject" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800 cursor-pointer">
                    <option value="">-- Pilih Judul Keluhan --</option>
                    @foreach($complaintTitles as $title)
                        <option value="{{ $title->title }}">{{ $title->title }}</option>
                    @endforeach
                </select>
                @error('subject') <span class="text-red-500 text-[10px] font-bold block">{{ $message }}</span> @enderror
            </div>

            {{-- Urgency --}}
            <div class="space-y-1">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Tingkat Urgensi *</label>
                <div class="grid grid-cols-4 gap-1.5">
                    @foreach(['low'=>['lbl'=>'Rendah','c'=>'border-emerald-200 text-emerald-700 bg-emerald-50/50','act'=>'bg-emerald-600 text-white border-emerald-600'],
                              'medium'=>['lbl'=>'Sedang','c'=>'border-amber-200 text-amber-700 bg-amber-50/50','act'=>'bg-amber-500 text-white border-amber-500'],
                              'high'=>['lbl'=>'Tinggi','c'=>'border-orange-200 text-orange-700 bg-orange-50/50','act'=>'bg-orange-500 text-white border-orange-500'],
                              'critical'=>['lbl'=>'Mendesak','c'=>'border-red-200 text-red-700 bg-red-50/50','act'=>'bg-red-650 text-white border-red-650']] as $val=>$cfg)
                        <button type="button" wire:click="$set('urgency','{{ $val }}')"
                                class="py-1.5 border rounded-xl text-[9px] font-black transition-all cursor-pointer text-center {{ $urgency===$val ? $cfg['act'] : $cfg['c'] }}">
                            {{ $cfg['lbl'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Target Multi-Select --}}
            @php
                $hasAutoTarget = collect($selectedTargets)->contains('is_auto', true);
            @endphp
            <div class="space-y-1 relative">
                <div class="flex items-center justify-between">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">
                        Ditujukan Kepada * {{ $hasAutoTarget ? '(Otomatis Sesuai Aturan)' : '(Bisa > 1)' }}
                    </label>
                    @if($hasAutoTarget)
                        <span class="text-[9px] font-black text-emerald-600 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded-md">🔒 Terkunci Otomatis</span>
                    @endif
                </div>

                @if(count($selectedTargets) > 0)
                    <div class="flex flex-wrap gap-1 mb-1.5">
                        @foreach($selectedTargets as $idx => $tgt)
                            <span class="inline-flex items-center gap-1 {{ !empty($tgt['is_auto']) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-blue-700 border-blue-150' }} border px-2 py-0.5 rounded-lg text-[9px] font-bold">
                                <span>[{{ $tgt['group'] ?? 'Jabatan' }}] {{ $tgt['label'] }}</span>
                                @if(empty($tgt['is_auto']))
                                    <button type="button" wire:click="removeTarget({{ $idx }})" class="text-red-500 font-bold hover:text-red-700">×</button>
                                @endif
                            </span>
                        @endforeach
                    </div>
                @endif

                @if(!$hasAutoTarget)
                    <input wire:model.live.debounce.300ms="targetSearch" type="text"
                           placeholder="Ketik nama cabang, jabatan, staf..."
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800">
                    
                    @if(count($targetOptions) > 0)
                        <div class="absolute top-full left-0 right-0 bg-white border border-slate-200 rounded-xl shadow-lg z-[99] max-h-40 overflow-y-auto mt-1 divide-y divide-slate-50">
                            @php $lastGroup = null; @endphp
                            @foreach($targetOptions as $opt)
                                @if($opt['group'] !== $lastGroup)
                                    <div class="px-3 py-1 text-[8px] font-black text-slate-400 bg-slate-50 uppercase tracking-wider">{{ $opt['group'] }}</div>
                                    @php $lastGroup = $opt['group']; @endphp
                                @endif
                                <button type="button" wire:click="selectTarget('{{ $opt['type'] }}', {{ $opt['id'] }})"
                                        class="w-full text-left px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                    + {{ $opt['label'] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-[10px] text-slate-500 font-semibold italic flex items-center gap-1.5">
                        <span>ℹ️</span>
                        <span>Tujuan penerima pesan telah diset otomatis oleh sistem sesuai aturan topik keluhan ini.</span>
                    </div>
                @endif
            </div>

            {{-- Body --}}
            <div class="space-y-1">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Isi Keluhan / Catatan *</label>
                <textarea wire:model="body" rows="3" placeholder="Ceritakan laporan aduan Anda secara lengkap..."
                          class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-2.5 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800"></textarea>
                @error('body') <span class="text-red-500 text-[10px] font-bold block">{{ $message }}</span> @enderror
            </div>

            {{-- Attachment --}}
            <div class="space-y-1">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Lampiran File (opsional)</label>
                <input wire:model="attachment" type="file" class="text-[10px] font-bold text-slate-500 focus:outline-none">
                @error('attachment') <span class="text-red-500 text-[10px] font-bold block">{{ $message }}</span> @enderror
            </div>

            {{-- Action buttons --}}
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" wire:click="$set('showForm',false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="submitComplaint" wire:loading.attr="disabled"
                        class="px-4.5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10">
                    <span wire:loading.remove wire:target="submitComplaint">📤 Kirim</span>
                    <span wire:loading wire:target="submitComplaint">Mengirim...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- WA Target Modal --}}
    @if($showWaModal)
    <div style="position:fixed;inset:0;z-index:99995;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showWaModal',false)" style="position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(6px);"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-sm my-auto overflow-hidden flex flex-col p-5 space-y-4 z-10" @click.stop>
            <div>
                <h3 class="text-xs font-black text-slate-800 tracking-tight uppercase">Pilih Penerima WhatsApp</h3>
                <p class="text-[10px] font-bold text-slate-400 mt-1">Keluhan ini ditujukan ke beberapa orang. Silakan klik salah satu untuk chat WA.</p>
            </div>
            <div class="divide-y divide-slate-50 max-h-48 overflow-y-auto">
                @foreach($waOptions as $opt)
                    @php
                        $phone = preg_replace('/[^0-9]/', '', $opt['phone']);
                        if (str_starts_with($phone, '0')) { $phone = '62' . substr($phone, 1); }
                    @endphp
                    <a href="https://wa.me/{{ $phone }}" target="_blank"
                       class="flex justify-between items-center py-2.5 hover:bg-slate-50 transition-colors px-1 text-xs font-bold">
                        <div>
                            <div class="text-slate-800 font-black">{{ $opt['name'] }}</div>
                            <div class="text-[9px] text-slate-400 font-bold mt-0.5">{{ $opt['position'] }}</div>
                        </div>
                        <span class="text-[10px] text-emerald-600 font-black">Chat WA ➔</span>
                    </a>
                @endforeach
            </div>
            <button type="button" wire:click="$set('showWaModal',false)"
                    class="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-650 rounded-xl text-xs font-bold transition-all cursor-pointer text-center">
                Tutup
            </button>
        </div>
    </div>
    @endif

    {{-- === POPUP MODAL NOTIFIKASI PENERIMA OTOMATIS === --}}
    @if($showTargetNoticeModal)
    <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div wire:click="$set('showTargetNoticeModal',false)" style="position:fixed;inset:0;background:rgba(15,23,42,.7);backdrop-filter:blur(8px);"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-sm my-auto overflow-hidden flex flex-col p-6 text-center z-10 animate-in fade-in zoom-in duration-200">
            <div class="w-14 h-14 bg-amber-50 border border-amber-100 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3">
                📢
            </div>
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-2">Konfirmasi Tujuan Pesan</h3>
            <p class="text-xs text-slate-600 font-semibold leading-relaxed mb-5">
                Judul ini akan mengirim pesan ke <span class="font-black text-indigo-700 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-lg inline-block my-1">{{ $autoTargetNoticeText }}</span>, pastikan kamu memilih judul yang sesuai.
            </p>
            <button type="button" wire:click="$set('showTargetNoticeModal',false)"
                    class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-2xl text-xs font-black transition-all shadow-lg shadow-emerald-500/20 cursor-pointer">
                Ya, Saya Mengerti
            </button>
        </div>
    </div>
    @endif
</div>
