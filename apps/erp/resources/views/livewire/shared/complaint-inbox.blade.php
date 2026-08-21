<div class="flex flex-col md:flex-row gap-4 max-w-7xl mx-auto p-2 md:p-4" style="font-family:'Plus Jakarta Sans',sans-serif;color:#1e293b;height: calc(100vh - 100px);" x-data="{ isDetailOpen: @entangle('detailId') }" wire:poll.30s.keep-alive>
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

    {{-- Left Side: Chat List Panel --}}
    <div class="w-full md:w-[360px] shrink-0 bg-white border border-slate-100 rounded-3xl shadow-sm flex flex-col h-full overflow-hidden" :class="{ 'hidden md:flex': isDetailOpen }">
        {{-- Header Panel --}}
        <div class="p-4 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Kotak Masuk Pesan</h2>
            <p class="text-[9px] font-bold text-slate-400 mt-0.5 leading-relaxed">Kelola keluhan, aduan, dan diskusi pesan secara real-time.</p>
        </div>

        {{-- Tabs --}}
        <div class="flex border-b border-slate-100 bg-slate-50/30 p-1 gap-1">
            <button wire:click="$set('activeTab','inbox')"
                    class="flex-1 py-3 px-2 rounded-xl text-center text-xs font-black transition-all cursor-pointer flex items-center justify-center gap-1.5 {{ $activeTab==='inbox' ? 'bg-white text-emerald-700 shadow-sm border border-slate-100' : 'text-slate-400 hover:text-slate-700' }}">
                📥 Masuk
                <span class="px-1.5 py-0.5 rounded-md text-[9px] {{ $activeTab==='inbox' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-150 text-slate-500' }}">{{ $inboxComplaints->count() }}</span>
            </button>
            <button wire:click="$set('activeTab','handled')"
                    class="flex-1 py-3 px-2 rounded-xl text-center text-xs font-black transition-all cursor-pointer flex items-center justify-center gap-1.5 {{ $activeTab==='handled' ? 'bg-white text-blue-700 shadow-sm border border-slate-100' : 'text-slate-400 hover:text-slate-700' }}">
                📂 Selesai
                <span class="px-1.5 py-0.5 rounded-md text-[9px] {{ $activeTab==='handled' ? 'bg-blue-100 text-blue-700' : 'bg-slate-150 text-slate-500' }}">{{ $handledComplaints->count() }}</span>
            </button>
        </div>

        {{-- Chat Search / List Area --}}
        <div class="flex-1 overflow-y-auto divide-y divide-slate-50 p-2 space-y-1.5">
            @php $list = $activeTab === 'inbox' ? $inboxComplaints : $handledComplaints; @endphp
            @forelse($list as $c)
                @php
                    $urgencyColor = match($c->urgency) { 'critical'=>'bg-red-500','high'=>'bg-orange-500','medium'=>'bg-amber-500',default=>'bg-emerald-500' };
                    $urgencyText = match($c->urgency) { 'critical'=>'text-red-650','high'=>'text-orange-650','medium'=>'text-amber-650',default=>'text-emerald-650' };
                    $urgencyBg = match($c->urgency) { 'critical'=>'bg-red-50','high'=>'bg-orange-50','medium'=>'bg-amber-50',default=>'bg-emerald-50' };
                    $urgencyLabel = match($c->urgency) { 'critical'=>'Mendesak','high'=>'Tinggi','medium'=>'Sedang',default=>'Rendah' };
                    $isSelected = $detailId === $c->id;
                @endphp
                <div wire:click="openDetail({{ $c->id }})"
                     class="p-4.5 rounded-2xl border transition-all cursor-pointer flex items-start gap-3 relative overflow-hidden group {{ $isSelected ? 'bg-slate-50 border-emerald-300 shadow-sm' : 'bg-white border-slate-100/70 hover:bg-slate-50/50 hover:border-slate-200' }}">
                    <div class="w-1.5 h-10 rounded-full shrink-0 mt-0.5 {{ $urgencyColor }}"></div>
                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex items-center gap-1.5 text-[9px] font-black tracking-wider uppercase">
                            <span class="text-slate-400 font-mono">{{ $c->ticket_no }}</span>
                            <span class="px-1.5 py-0.5 rounded-md {{ $urgencyBg }} {{ $urgencyText }}">{{ $urgencyLabel }}</span>
                            @if($c->hasUnreadMessagesForResponder())
                                <span class="bg-red-500 text-white px-1.5 py-0.5 rounded-md animate-pulse">Baru</span>
                            @endif
                        </div>
                        <div class="font-black text-slate-800 text-[11px] truncate leading-tight group-hover:text-emerald-700 transition-colors">{{ $c->subject }}</div>
                        <div class="text-[10px] text-slate-400 font-bold truncate">
                            {{ $c->reporter->user->name ?? '-' }} · {{ optional($c->outlet)->name ?? 'OFFICE' }}
                        </div>
                        <div class="text-[9px] text-slate-400 font-semibold text-right">
                            {{ $c->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-16 px-4">
                    <span class="text-3xl block mb-2">📭</span>
                    <div class="text-xs font-black text-slate-700">Tidak Ada Diskusi</div>
                    <p class="text-[10px] font-bold text-slate-400 mt-1">Daftar diskusi permohonan Anda kosong untuk kategori ini.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right Side: Realtime Chat Room Panel --}}
    <div class="flex-1 bg-white border border-slate-100 rounded-3xl shadow-sm flex flex-col h-full overflow-hidden relative" :class="{ 'hidden md:flex': !isDetailOpen }">
        @if($detail)
            {{-- Room Header --}}
            <div class="px-6 py-4.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between z-10 shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-mono font-bold text-slate-400">{{ $detail->ticket_no }}</span>
                        @php
                            $statusColors = match($detail->status) {
                                'open' => 'bg-amber-50 text-amber-700 border-amber-100',
                                'in_progress' => 'bg-blue-50 text-blue-700 border-blue-100',
                                'pending_close' => 'bg-orange-50 text-orange-700 border-orange-100',
                                'closed' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                                default => 'bg-slate-50 text-slate-700 border-slate-100'
                            };
                            $statusText = match($detail->status) {
                                'open' => 'Baru (Open)',
                                'in_progress' => 'Sedang Ditangani',
                                'pending_close' => 'Menunggu Tutup',
                                'closed' => 'Closed (Selesai)',
                                default => $detail->status
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black border uppercase tracking-wider {{ $statusColors }}">
                            {{ $statusText }}
                        </span>
                    </div>
                    <h3 class="text-xs font-black text-slate-800 truncate mt-1 leading-tight">{{ $detail->subject }}</h3>
                </div>

                {{-- Action Bar --}}
                <div class="flex items-center gap-1.5">
                    @if(($detail->status === 'open' || $detail->status === 'in_progress') && Auth::user()->hasPageAction('complaints_inbox', 'edit'))
                        <button wire:click="completeComplaint"
                                class="px-3.5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-[10px] font-black cursor-pointer transition-all shadow-sm shadow-emerald-500/10 flex items-center gap-1">
                            <span>✅</span>
                            <span>{{ Auth::user()->isHrdOrSalesManagerOrOwner() ? 'Selesaikan' : 'Ajukan Selesai' }}</span>
                        </button>
                    @endif
                    <button wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 bg-slate-100 hover:bg-slate-200 p-2 rounded-xl transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            {{-- Room Layout split: Left (Info & Members) - Right (Chat Area) --}}
            <div class="flex-1 flex flex-col lg:flex-row overflow-hidden">
                {{-- Info Box Column (Hidden on mobile) --}}
                <div class="hidden lg:flex w-[240px] border-r border-slate-100 bg-slate-50/20 p-5 flex-col justify-between overflow-y-auto shrink-0 gap-5">
                    <div class="space-y-4">
                        <div>
                            <span class="block text-[8px] font-black text-slate-400 uppercase tracking-widest">Pengaju & Unit</span>
                            <div class="font-black text-slate-700 text-xs mt-1">{{ $detail->reporter->user->name ?? '-' }}</div>
                            <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ optional($detail->outlet)->name ?? 'OFFICE' }}</div>
                        </div>

                        <div>
                            <span class="block text-[8px] font-black text-slate-400 uppercase tracking-widest">Ditujukan Ke</span>
                            <div class="font-bold text-slate-700 text-[11px] mt-1">{{ $detail->target_label }}</div>
                        </div>

                        <div class="bg-amber-50/40 border border-amber-100 rounded-2xl p-3.5 space-y-1.5">
                            <span class="block text-[8px] font-black text-amber-700 uppercase tracking-widest">Detail Deskripsi</span>
                            <div class="text-[10px] font-semibold text-slate-600 leading-relaxed max-h-[120px] overflow-y-auto">{{ $detail->body }}</div>
                            @if($detail->attachment_path)
                                <a href="{{ asset('storage/'.$detail->attachment_path) }}" target="_blank"
                                   class="inline-flex items-center gap-1 mt-2 text-[9px] font-black text-blue-600 hover:underline">
                                    📎 Lampiran Utama
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Members List --}}
                    <div class="space-y-2">
                        <span class="block text-[8px] font-black text-slate-400 uppercase tracking-widest">Grup Penerima</span>
                        <div class="flex flex-col gap-1.5">
                            @foreach($detail->members as $member)
                                @php
                                    $mUser = $member->user;
                                    $mEmployee = $mUser?->employee;
                                    $mRead = $member->last_read_at;
                                    $lastReply = $detail->replies()->latest()->first();
                                    $isUnread = !$mRead || ($lastReply && $lastReply->created_at->gt($mRead));

                                    // Deteksi status user / karyawan
                                    $isDeleted = !$mUser || $mUser->trashed() || ($mEmployee && $mEmployee->trashed());
                                    $isInactive = $mEmployee && !$mEmployee->is_active;
                                @endphp
                                <div class="flex items-center justify-between text-[10px] font-bold py-1.5 border-b border-slate-50/50 gap-2">
                                    <div class="flex flex-col min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-slate-700 truncate max-w-[130px] {{ $isDeleted ? 'line-through text-slate-400' : '' }}">
                                                👤 {{ $mUser->name ?? 'User Terhapus' }}
                                            </span>
                                            @if($isDeleted)
                                                <span class="bg-rose-50 text-rose-600 border border-rose-100 text-[8px] font-black px-1.5 py-0.2 rounded shrink-0">Resign</span>
                                            @elseif($isInactive)
                                                <span class="bg-amber-50 text-amber-600 border border-amber-100 text-[8px] font-black px-1.5 py-0.2 rounded shrink-0">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        @if($isDeleted)
                                            <span class="text-[8px] text-slate-300 font-semibold">—</span>
                                        @elseif($isUnread)
                                            <span class="w-1.5 h-1.5 bg-orange-500 rounded-full animate-pulse inline-block" title="Belum membaca"></span>
                                        @else
                                            <span class="text-[8px] text-emerald-500 font-bold">Read</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Chat & Respond Area --}}
                <div class="flex-1 flex flex-col overflow-hidden bg-slate-50/30" x-data="{
                    newReply: @entangle('hasNewReply'),
                    playAlarm() {
                        try {
                            let audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                            // Beep 1
                            let osc1 = audioCtx.createOscillator();
                            let gain1 = audioCtx.createGain();
                            osc1.type = 'sine';
                            osc1.frequency.setValueAtTime(880, audioCtx.currentTime); // A5 note
                            gain1.gain.setValueAtTime(0.3, audioCtx.currentTime);
                            osc1.connect(gain1);
                            gain1.connect(audioCtx.destination);
                            osc1.start();
                            osc1.stop(audioCtx.currentTime + 0.15);
                            
                            // Beep 2
                            setTimeout(() => {
                                let osc2 = audioCtx.createOscillator();
                                let gain2 = audioCtx.createGain();
                                osc2.type = 'sine';
                                osc2.frequency.setValueAtTime(1200, audioCtx.currentTime);
                                gain2.gain.setValueAtTime(0.3, audioCtx.currentTime);
                                osc2.connect(gain2);
                                gain2.connect(audioCtx.destination);
                                osc2.start();
                                osc2.stop(audioCtx.currentTime + 0.2);
                            }, 200);
                        } catch (e) { console.log('Audio Context error: ' + e); }
                    },
                    blinkTitle() {
                        let originalTitle = document.title;
                        let isBlinked = false;
                        let interval = setInterval(() => {
                            document.title = isBlinked ? '🔔 (1) Pesan Baru Masuk!' : originalTitle;
                            isBlinked = !isBlinked;
                        }, 500);
                        // Stop blinking on mouse move or click
                        const stopBlink = () => {
                            clearInterval(interval);
                            document.title = originalTitle;
                            window.removeEventListener('mousemove', stopBlink);
                            window.removeEventListener('click', stopBlink);
                        };
                        window.addEventListener('mousemove', stopBlink);
                        window.addEventListener('click', stopBlink);
                    }
                }" x-init="
                    $watch('newReply', value => {
                        if (value) {
                            playAlarm();
                            blinkTitle();
                            newReply = false;
                        }
                    })
                ">
                    {{-- Pinned Detail Deskripsi di Bagian Atas Obrolan --}}
                    <div class="px-5 py-3 border-b border-amber-100 bg-amber-50/50 flex flex-col gap-1 shrink-0 z-10">
                        <div class="flex items-center justify-between">
                            <span class="text-[9px] font-black text-amber-800 uppercase tracking-widest">📌 Deskripsi Pengajuan (Terpin)</span>
                            <span class="text-[9px] text-slate-400 font-bold">Dibuat: {{ $detail->created_at->translatedFormat('l, d F Y H:i') }}</span>
                        </div>
                        <p class="text-[10.5px] font-bold text-slate-700 leading-relaxed m-0">{{ $detail->body }}</p>
                        
                        {{-- Lampiran Utama Terpin --}}
                        @if($detail->attachment_path)
                            @php
                                $ext = strtolower(pathinfo($detail->attachment_path, PATHINFO_EXTENSION));
                                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            @endphp
                            <div class="mt-2">
                                @if($isImg)
                                    <div class="inline-block relative rounded-lg overflow-hidden border border-amber-200/60 bg-white max-w-[120px]">
                                        <img src="{{ asset('storage/'.$detail->attachment_path) }}" alt="Preview" class="max-h-[80px] object-cover cursor-zoom-in" onclick="window.open(this.src, '_blank')">
                                    </div>
                                @else
                                    <a href="{{ asset('storage/'.$detail->attachment_path) }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-[9px] font-black text-blue-600 hover:underline">
                                        📎 Buka File Lampiran Utama
                                    </a>
                                @endif
                            </div>
                        @endif

                        {{-- WhatsApp Reminder Quick Button --}}
                        @php
                            // Tentukan base link chat berdasarkan role user yang dituju.
                            $baseUser = Auth::user();
                            $targetPath = $baseUser->role === 'owner' ? '/complaints/inbox' : '/owner/complaints';
                            $waMsg = "Halo, mohon respon pesan '" . $detail->subject . "' (No: " . $detail->ticket_no . ") yang diajukan pada " . $detail->created_at->translatedFormat('d M Y') . ". Link chat: " . url($targetPath . '?detailId=' . $detail->id);
                            
                            // Resolve nomor telepon penerima
                            $targetPhone = '';
                            if ($detail->target_type === 'employee') {
                                $targetPhone = $employees->firstWhere('id', $detail->target_id)->phone_number ?? '';
                            }
                            // Clean dan format nomor telepon internasional
                            $targetPhoneCleaned = preg_replace('/[^0-9]/', '', $targetPhone);
                            if (str_starts_with($targetPhoneCleaned, '0')) {
                                $targetPhoneCleaned = '62' . substr($targetPhoneCleaned, 1);
                            }

                            // Resolve nomor telepon pembuat/reporter
                            $reporterPhone = $detail->reporter->phone_number ?? '';
                            $reporterPhoneCleaned = preg_replace('/[^0-9]/', '', $reporterPhone);
                            if (str_starts_with($reporterPhoneCleaned, '0')) {
                                $reporterPhoneCleaned = '62' . substr($reporterPhoneCleaned, 1);
                            }
                        @endphp
                        <div class="mt-1.5 flex gap-2 flex-wrap">
                            @if(!empty($targetPhoneCleaned))
                                <a href="https://api.whatsapp.com/send?phone={{ $targetPhoneCleaned }}&text={{ urlencode($waMsg) }}" target="_blank"
                                   class="inline-flex items-center gap-1 bg-[#25D366] hover:bg-[#20ba5a] text-white px-2.5 py-1 rounded-lg text-[9px] font-black transition-all">
                                    🟢 Hub Penerima via WA
                                </a>
                            @endif
                            @if(!empty($reporterPhoneCleaned))
                                <a href="https://api.whatsapp.com/send?phone={{ $reporterPhoneCleaned }}&text={{ urlencode($waMsg) }}" target="_blank"
                                   class="inline-flex items-center gap-1 bg-[#3b82f6] hover:bg-[#2563eb] text-white px-2.5 py-1 rounded-lg text-[9px] font-black transition-all">
                                    🔵 Hub Pembuat via WA
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Chat Stream --}}
                    <div class="flex-1 overflow-y-auto p-5 space-y-4 flex flex-col-reverse">
                        {{-- Urutan terbalik agar auto-scroll ke bawah alami --}}
                        @php $reversedReplies = $detail->replies->sortByDesc('created_at'); @endphp
                        @forelse($reversedReplies as $reply)
                            @php
                                $isSystem = in_array($reply->type, ['system', 'rollback', 'validation']);
                                $isMe = $reply->author_id === Auth::id();
                                $hasContent = !empty(trim((string) $reply->message)) || !empty($reply->attachment_path);
                            @endphp
                            
                            @if(!$hasContent) @continue @endif
                            
                            @if($isSystem)
                                <div class="flex justify-center my-1.5">
                                    <div class="bg-slate-100 text-slate-500 text-[9px] font-black px-3.5 py-1.5 rounded-full border border-slate-200 uppercase tracking-wider text-center max-w-[90%] leading-relaxed">
                                        ⚙️ {{ $reply->message }} · {{ $reply->created_at->translatedFormat('d M H:i') }}
                                    </div>
                                </div>
                            @else
                                <div class="flex w-full {{ $isMe ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-[75%] space-y-1">
                                        {{-- Sender Label --}}
                                        @if(!$isMe)
                                            @php
                                                $authorUser = $reply->author;
                                                $authorEmp = $authorUser?->employee;
                                                $authorDeleted = !$authorUser || $authorUser->trashed() || ($authorEmp && $authorEmp->trashed());
                                                $authorInactive = $authorEmp && !$authorEmp->is_active;
                                            @endphp
                                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider px-1 flex items-center gap-1.5">
                                                <span>{{ $authorUser->name ?? 'User Terhapus' }}</span>
                                                @if($authorDeleted)
                                                    <span class="bg-rose-50 text-rose-600 border border-rose-100 text-[8px] font-black px-1.5 py-0.2 rounded lowercase">resign</span>
                                                @elseif($authorInactive)
                                                    <span class="bg-amber-50 text-amber-600 border border-amber-100 text-[8px] font-black px-1.5 py-0.2 rounded lowercase">nonaktif</span>
                                                @endif
                                            </div>
                                        @endif
                                        
                                        {{-- Chat Bubble --}}
                                        <div class="p-3.5 rounded-2xl border text-xs font-semibold leading-relaxed shadow-sm break-words {{ $isMe ? 'bg-emerald-600 text-white border-emerald-700 rounded-tr-none' : 'bg-white text-slate-700 border-slate-200 rounded-tl-none' }}">
                                            <div>{{ $reply->message }}</div>
                                            
                                            {{-- Lampiran Detail Direct Render --}}
                                            @if($reply->attachment_path)
                                                @php
                                                    $rExt = strtolower(pathinfo($reply->attachment_path, PATHINFO_EXTENSION));
                                                    $rIsImg = in_array($rExt, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                                @endphp
                                                <div class="mt-2.5 pt-2 border-t {{ $isMe ? 'border-white/20' : 'border-slate-100' }}">
                                                    @if($rIsImg)
                                                        <div class="relative rounded-lg overflow-hidden border bg-white max-w-[200px] shadow-sm">
                                                            <img src="{{ asset('storage/'.$reply->attachment_path) }}" alt="Attachment Preview" class="max-h-[140px] w-full object-cover cursor-zoom-in" onclick="window.open(this.src, '_blank')">
                                                        </div>
                                                    @else
                                                        <a href="{{ asset('storage/'.$reply->attachment_path) }}" target="_blank"
                                                           class="inline-flex items-center gap-1 text-[10px] font-black {{ $isMe ? 'text-white hover:underline' : 'text-blue-600 hover:underline' }}">
                                                            📎 Buka Lampiran File
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Time Label --}}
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
                                <p class="text-[10px] font-semibold text-center max-w-[200px]">Kirimkan pesan pertama Anda untuk memulai diskusi tiket ini.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Form Footer Input --}}
                    <div class="p-4 border-t border-slate-150 bg-white shrink-0">
                        @if(($detail->status === 'open' || $detail->status === 'in_progress') && Auth::user()->hasPageAction('complaints_inbox', 'edit'))
                            <form wire:submit.prevent="respond" class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <textarea wire:model="replyMsg" rows="1" placeholder="Ketik pesan balasan Anda..."
                                              class="flex-1 min-h-[44px] max-h-[120px] bg-slate-50 border border-slate-200 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400 resize-none"></textarea>
                                    
                                    <button type="submit" wire:loading.attr="disabled"
                                            class="w-11 h-11 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl flex items-center justify-center shrink-0 transition-all shadow-md shadow-emerald-500/20 cursor-pointer">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                                    </button>
                                </div>
                                @error('replyMsg') <div class="text-red-500 text-[10px] font-bold">{{ $message }}</div> @enderror

                                {{-- Attachment row --}}
                                <div class="flex items-center justify-between gap-4 pt-1.5 border-t border-slate-50">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Lampiran:</span>
                                        <input type="file" wire:model="replyFile" class="text-[10px] font-bold text-slate-500 focus:outline-none">
                                    </div>
                                    @error('replyFile') <div class="text-red-500 text-[10px] font-bold">{{ $message }}</div> @enderror
                                </div>
                            </form>
                        @elseif($detail->status === 'pending_close')
                            {{-- State Menunggu Tutup --}}
                            <div class="bg-amber-50/50 border border-amber-250 rounded-2xl p-4.5 space-y-4">
                                <div class="flex items-start gap-2.5">
                                    <span class="text-lg">⚠️</span>
                                    <div class="space-y-0.5">
                                        <div class="text-xs font-black text-amber-900 leading-tight">Menunggu Persetujuan Selesai</div>
                                        <div class="text-[10px] font-semibold text-amber-800/90 leading-relaxed">Keluhan ini telah diajukan untuk diselesaikan. Hubungi Owner/HRD untuk menutup tiket diskusi.</div>
                                    </div>
                                </div>
                                @if(Auth::user()->isHrdOrSalesManagerOrOwner())
                                    <div class="flex gap-2">
                                        <button wire:click="rejectClose" class="flex-1 bg-white hover:bg-red-50 border border-red-200 text-red-650 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                            ❌ Tolak & Buka Kembali
                                        </button>
                                        <button wire:click="approveClose" class="flex-1 bg-emerald-500 hover:bg-emerald-650 text-white px-3.5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer shadow-md shadow-emerald-500/10">
                                            ✅ Setujui Selesai
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @else
                            {{-- Closed State --}}
                            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 text-center text-xs font-black text-emerald-800 flex items-center justify-center gap-2">
                                <span>🔒 Diskusi keluhan telah selesai dan ditutup.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            {{-- Room Empty State --}}
            <div class="flex-1 flex flex-col items-center justify-center p-8 text-slate-400 gap-2">
                <span class="text-4xl">💬</span>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest mt-2">Kotak Percakapan Belum Terpilih</h3>
                <p class="text-[10px] font-bold text-center max-w-[240px] leading-relaxed mt-1">Silakan klik salah satu daftar pesan di panel sebelah kiri untuk membuka ruang obrolan.</p>
            </div>
        @endif
    </div>
</div>
