<div wire:poll.30s.keep-alive style="font-family:'Plus Jakarta Sans',sans-serif;color:#1e293b;background:#f8fafc;padding:0.5rem;min-height:85vh;">
    <style>
        @keyframes card-pulse-orange {
            0% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.4);
            }
            70% {
                box-shadow: 0 0 0 6px rgba(249, 115, 22, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, 0);
            }
        }
        .pulsing-card-orange {
            animation: card-pulse-orange 2s infinite;
            border-color: #f97316 !important;
        }
        @keyframes status-pulse-dot {
            0% { transform: scale(0.95); opacity: 0.5; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.5; }
        }
        .pulsing-dot-orange {
            display: inline-block;
            width: 8px;
            height: 8px;
            background-color: #f97316;
            border-radius: 50%;
            animation: status-pulse-dot 1.2s infinite;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Flash Notifications --}}
    @if(session()->has('success'))
        <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)"
             style="position:fixed;top:1.25rem;right:1.25rem;z-index:99999;background:#ecfdf5;border:1px solid #10b981;color:#065f46;padding:1rem 1.5rem;border-radius:16px;font-weight:700;font-size:0.85rem;box-shadow:0 10px 25px rgba(0,0,0,0.1);">
            ✅ {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div style="background:linear-gradient(135deg,#0f172a,#1e293b);border-radius:24px;padding:2rem 2.5rem;margin-bottom:1.5rem;color:white;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;box-shadow:0 10px 25px rgba(0,0,0,0.2);">
        <div>
            <h2 style="margin:0;font-size:1.7rem;font-weight:900;letter-spacing:-0.03em;">Manajemen & Monitoring Pesan</h2>
            <p style="margin:0.35rem 0 0;color:#94a3b8;font-size:0.85rem;font-weight:500;">Monitor secara transparan, validasi, dan selesaikan aduan staf toko.</p>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem;">
        @foreach([
            ['label'=>'Total Tiket','value'=>$stats['total'],'color'=>'#6366f1','bg'=>'#eef2ff'],
            ['label'=>'Belum Direspon','value'=>$stats['open'],'color'=>'#f97316','bg'=>'#fff7ed'],
            ['label'=>'Sedang Diproses','value'=>$stats['in_progress'],'color'=>'#2563eb','bg'=>'#eff6ff'],
            ['label'=>'Menunggu Validasi','value'=>$stats['pending_validation'],'color'=>'#d97706','bg'=>'#fef9c3'],
            ['label'=>'Selesai','value'=>$stats['closed'],'color'=>'#10b981','bg'=>'#ecfdf5'],
        ] as $card)
        <div style="background:white;border-radius:18px;padding:1.1rem;border:1px solid #f1f5f9;display:flex;align-items:center;gap:0.85rem;box-shadow:0 2px 8px rgba(0,0,0,0.03);">
            <div style="width:2.75rem;height:2.75rem;border-radius:12px;background:{{ $card['bg'] }};display:flex;align-items:center;justify-content:center;font-size:1.4rem;color:{{ $card['color'] }};flex-shrink:0;">
                {{ match($card['label']) { 'Total Tiket'=>'📋','Belum Direspon'=>'🔔','Sedang Diproses'=>'⚙️','Menunggu Validasi'=>'⏳',default=>'✅' } }}
            </div>
            <div>
                <div style="font-size:1.5rem;font-weight:900;color:#0f172a;line-height:1.1;">{{ $card['value'] }}</div>
                <div style="font-size:0.68rem;font-weight:700;color:#64748b;margin-top:0.1rem;">{{ $card['label'] }}</div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Main Split Screen Workspace --}}
    <div wire:init="loadData" 
         x-data 
         x-on:tab-switched.window="$wire.loadData()" 
         style="display:flex;flex-direction:column;gap:1.5rem;background:white;border-radius:24px;border:1px solid #f1f5f9;box-shadow:0 4px 12px rgba(0,0,0,0.04);overflow:hidden;padding:1.25rem;">
        
        {{-- Tabs & Filters Row --}}
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;background:white;">
            <div style="display:flex;gap:0.5rem;overflow-x:auto;">
                @foreach([
                    ['key'=>'pending','label'=>'Menunggu Validasi','color'=>'#d97706','count'=>$pendingComplaintsCount],
                    ['key'=>'all','label'=>'Semua Tiket','color'=>'#3b82f6','count'=>$allComplaintsCount],
                    ['key'=>'analytics','label'=>'Analitik','color'=>'#6366f1','count'=>null],
                    ['key'=>'trash','label'=>'🗑️ Pesan Terhapus (Sampah)','color'=>'#ef4444','count'=>$trashedComplaintsCount],
                ] as $tab)
                <button wire:click="switchTab('{{ $tab['key'] }}')"
                        style="padding:0.75rem 1.25rem;font-weight:800;font-size:0.83rem;border:none;background:none;cursor:pointer;white-space:nowrap;border-bottom:3px solid {{ $activeTab===$tab['key'] ? $tab['color'] : 'transparent' }};color:{{ $activeTab===$tab['key'] ? '#0f172a' : '#94a3b8' }};transition:color 0.15s;">
                    {{ $tab['label'] }}
                    @if($tab['count'] !== null)
                    <span style="background:{{ $activeTab===$tab['key'] ? $tab['color'] : '#f1f5f9' }};color:{{ $activeTab===$tab['key'] ? 'white' : '#64748b' }};padding:0.1rem 0.45rem;border-radius:6px;font-size:0.65rem;margin-left:0.35rem;">{{ $tab['count'] }}</span>
                    @endif
                </button>
                @endforeach
            </div>

            {{-- Filters --}}
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;flex:1;justify-content:flex-end;align-items:center;">
                
                {{-- Filter Periode Waktu --}}
                <div style="display:flex;align-items:center;gap:0.35rem;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:12px;padding:0.25rem 0.6rem;">
                    <span style="font-size:0.7rem;font-weight:800;color:#64748b;">📅</span>
                    <select wire:model.live="periodType" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#0f172a;outline:none;cursor:pointer;">
                        <option value="monthly">Bulanan</option>
                        <option value="yearly">Tahunan</option>
                        <option value="date_range">Tanggalan (Rentang)</option>
                        <option value="all">Semua Periode</option>
                    </select>

                    @if($periodType === 'monthly')
                        <select wire:model.live="filterMonth" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                            @endfor
                        </select>
                        <select wire:model.live="filterYear" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                            @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    @elseif($periodType === 'yearly')
                        <select wire:model.live="filterYear" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                            @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    @elseif($periodType === 'date_range')
                        <div style="display:flex;align-items:center;gap:0.25rem;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                            <input wire:model.live="filterFromDate" type="date" style="border:none;background:transparent;font-size:0.75rem;font-weight:700;color:#0f172a;outline:none;">
                            <span style="font-size:0.7rem;color:#94a3b8;font-weight:800;">s/d</span>
                            <input wire:model.live="filterToDate" type="date" style="border:none;background:transparent;font-size:0.75rem;font-weight:700;color:#0f172a;outline:none;">
                        </div>
                    @endif
                </div>

                <input wire:model.live.debounce.300ms="searchTerm" type="text" placeholder="Cari No.Tiket, Karyawan..."
                       style="border:1.5px solid #e2e8f0;border-radius:12px;padding:0.5rem 1rem;font-size:0.82rem;font-weight:600;outline:none;background:#f8fafc;width:180px;">
                <select wire:model.live="filterSubject" style="border:1.5px solid #e2e8f0;border-radius:12px;padding:0.5rem 1rem;font-size:0.82rem;font-weight:700;outline:none;background:white;cursor:pointer;">
                    <option value="">Semua Jenis</option>
                    @foreach($subjectList as $sub)
                        <option value="{{ $sub }}">{{ $sub }}</option>
                    @endforeach
                </select>
                <select wire:model.live="filterTarget" style="border:1.5px solid #e2e8f0;border-radius:12px;padding:0.5rem 1rem;font-size:0.82rem;font-weight:700;outline:none;background:white;cursor:pointer;">
                    <option value="">Semua Penerima</option>
                    @foreach($targetList as $tgt)
                        <option value="{{ $tgt['value'] }}">{{ $tgt['label'] }}</option>
                    @endforeach
                </select>
                @if($activeTab === 'all' || $activeTab === 'analytics')
                <select wire:model.live="filterStatus" style="border:1.5px solid #e2e8f0;border-radius:12px;padding:0.5rem 1rem;font-size:0.82rem;font-weight:700;outline:none;cursor:pointer;">
                    <option value="">Semua Status</option>
                    <option value="open">Menunggu Respon</option>
                    <option value="in_progress">Sedang Diproses</option>
                    <option value="responded">Direspon</option>
                    <option value="pending_validation">Menunggu Validasi</option>
                    <option value="closed">Selesai</option>
                </select>
                @endif

                @if((Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') && !empty($selectedComplaints))
                    <button wire:click="deleteSelectedComplaints"
                            onclick="confirm('Apakah Anda yakin ingin menghapus ' + {{ count($selectedComplaints) }} + ' pesan keluhan yang dipilih secara permanen?') || event.stopImmediatePropagation()"
                            style="background:#ef4444;color:white;border:none;padding:0.5rem 1rem;border-radius:12px;font-size:0.82rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.35rem;box-shadow:0 4px 6px -1px rgba(239,68,68,0.2);">
                        🗑️ Hapus Terpilih ({{ count($selectedComplaints) }})
                    </button>
                @endif
            </div>
        </div>

        {{-- Panel Body --}}
        @if(!$readyToLoad)
            {{-- Skeleton Analitik --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;background:#f8fafc;padding:1.5rem;border-radius:24px;margin-bottom:1.5rem;" class="animate-pulse">
                <div style="background:white;border-radius:20px;padding:2rem;height:180px;">
                    <div style="background:#cbd5e1;height:1rem;width:40%;border-radius:4px;margin-bottom:1.5rem;"></div>
                    <div style="background:#e2e8f0;height:0.8rem;width:80%;border-radius:4px;margin-bottom:1rem;"></div>
                    <div style="background:#e2e8f0;height:0.8rem;width:60%;border-radius:4px;margin-bottom:1rem;"></div>
                </div>
                <div style="background:white;border-radius:20px;padding:2rem;height:180px;">
                    <div style="background:#cbd5e1;height:1rem;width:40%;border-radius:4px;margin-bottom:1.5rem;"></div>
                    <div style="background:#e2e8f0;height:0.8rem;width:70%;border-radius:4px;margin-bottom:1rem;"></div>
                    <div style="background:#e2e8f0;height:0.8rem;width:50%;border-radius:4px;margin-bottom:1rem;"></div>
                </div>
            </div>
        @elseif($activeTab === 'analytics')
            {{-- Executive Control Center Analytics Panel --}}
            
            {{-- Top Metrics Executive Banner --}}
            @php
                $resRate = $stats['total'] > 0 ? round(($stats['closed'] / $stats['total']) * 100) : 0;
            @endphp
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1.5rem;">
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:18px;padding:1.1rem;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;">Rate Penyelesaian</div>
                        <div style="font-size:1.5rem;font-weight:900;color:#0f172a;margin-top:0.2rem;">{{ $resRate }}%</div>
                    </div>
                    <div style="width:2.5rem;height:2.5rem;border-radius:12px;background:#ecfdf5;color:#10b981;display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:900;">📈</div>
                </div>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:18px;padding:1.1rem;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;">Tiket Aktif</div>
                        <div style="font-size:1.5rem;font-weight:900;color:#2563eb;margin-top:0.2rem;">{{ $stats['open'] + $stats['in_progress'] + $stats['pending_validation'] }}</div>
                    </div>
                    <div style="width:2.5rem;height:2.5rem;border-radius:12px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:900;">⚡</div>
                </div>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:18px;padding:1.1rem;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em;">Menunggu Approval</div>
                        <div style="font-size:1.5rem;font-weight:900;color:#d97706;margin-top:0.2rem;">{{ $stats['pending_validation'] }}</div>
                    </div>
                    <div style="width:2.5rem;height:2.5rem;border-radius:12px;background:#fef9c3;color:#d97706;display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:900;">⏳</div>
                </div>
            </div>

            {{-- 2-Column Split Dashboard --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">
                {{-- Interactive Funnel Pipeline --}}
                <div style="background:white;border:1px solid #e2e8f0;border-radius:20px;padding:1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                        <div style="font-weight:900;color:#0f172a;font-size:0.88rem;">📊 Filter Stage Funnel</div>
                        @if($analyticsFunnel !== 'all')
                            <button wire:click="filterByFunnel('all')" style="background:#f1f5f9;color:#475569;border:none;padding:0.25rem 0.6rem;border-radius:8px;font-size:0.68rem;font-weight:800;cursor:pointer;">
                                🔄 Lihat Semua Stage
                            </button>
                        @endif
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                        @foreach([
                            ['key'=>'unresponded','label'=>'📥 Baru','count'=>$stats['open'],'color'=>'#f97316','bg'=>'#fff7ed','border'=>'#ffedd5'],
                            ['key'=>'pending','label'=>'⚙️ Dalam Proses','count'=>$stats['in_progress'],'color'=>'#2563eb','bg'=>'#eff6ff','border'=>'#dbeafe'],
                            ['key'=>'waiting','label'=>'⏳ Menunggu Validation','count'=>$stats['pending_validation'],'color'=>'#d97706','bg'=>'#fef9c3','border'=>'#fef08a'],
                            ['key'=>'completed','label'=>'✅ Selesai','count'=>$stats['closed'],'color'=>'#10b981','bg'=>'#f0fdf4','border'=>'#bbf7d0'],
                        ] as $row)
                        @php $pct = $stats['total'] > 0 ? round(($row['count']/$stats['total'])*100) : 0; @endphp
                        <div wire:click="filterByFunnel('{{ $row['key'] }}')" 
                             style="cursor:pointer;padding:0.85rem;border-radius:14px;background:{{ $row['bg'] }};border:1.5px solid {{ $analyticsFunnel === $row['key'] ? $row['color'] : $row['border'] }};transition:all 0.15s;"
                             onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                            <div style="font-size:0.72rem;font-weight:800;color:{{ $row['color'] }};display:flex;justify-content:space-between;align-items:center;">
                                <span>{{ $row['label'] }}</span>
                                <span style="font-size:0.65rem;background:white;padding:0.1rem 0.35rem;border-radius:6px;font-weight:900;">{{ $pct }}%</span>
                            </div>
                            <div style="font-size:1.3rem;font-weight:900;color:#0f172a;margin-top:0.35rem;">{{ $row['count'] }} <span style="font-size:0.68rem;color:#64748b;font-weight:600;">Pesan</span></div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Hotspot Top Target --}}
                <div style="background:white;border:1px solid #e2e8f0;border-radius:20px;padding:1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                    <div style="font-weight:900;color:#0f172a;font-size:0.88rem;margin-bottom:1rem;">🎯 Top Hotspot Destinasi Keluhan</div>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;">
                        @foreach($topTargets as $i=>$t)
                        <div wire:click="filterByTopTarget('{{ $t['type'] }}', {{ $t['target_id'] }})"
                             style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;padding:0.5rem 0.75rem;border-radius:12px;background:#f8fafc;border:1px solid #f1f5f9;transition:all 0.15s;"
                             onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#f8fafc'">
                            <div style="display:flex;align-items:center;gap:0.6rem;">
                                <span style="font-size:0.7rem;font-weight:900;color:#94a3b8;">#{{ $i+1 }}</span>
                                <div>
                                    <div style="font-size:0.8rem;font-weight:800;color:#0f172a;">{{ $t['label'] }}</div>
                                    <div style="font-size:0.65rem;color:#94a3b8;font-weight:700;text-transform:capitalize;">Target {{ $t['type'] }}</div>
                                </div>
                            </div>
                            <span style="background:#e0e7ff;color:#4338ca;font-size:0.72rem;font-weight:900;padding:0.2rem 0.55rem;border-radius:8px;">{{ $t['total'] }} Tiket</span>
                        </div>
                        @endforeach
                        @if(count($topTargets) === 0)
                        <div style="color:#94a3b8;font-size:0.82rem;font-weight:600;text-align:center;padding:1.5rem 0;">Belum ada data destinasi keluhan.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Smart Unified Table --}}
            <div style="background:white;border:1px solid #e2e8f0;border-radius:20px;padding:1.25rem;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.75rem;">
                    <h3 style="margin:0;font-size:0.95rem;font-weight:900;color:#0f172a;display:flex;align-items:center;gap:0.5rem;">
                        📋 Daftar Detail Percakapan Pesan 
                        <span style="font-size:0.72rem;font-weight:800;background:#f1f5f9;color:#475569;padding:0.15rem 0.5rem;border-radius:8px;">{{ $analyticsComplaints->count() }} Data</span>
                    </h3>

                    @if((Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') && !empty($selectedComplaints))
                        <button wire:click="deleteSelectedComplaints"
                                onclick="confirm('Apakah Anda yakin ingin menghapus ' + {{ count($selectedComplaints) }} + ' pesan keluhan terpilih?') || event.stopImmediatePropagation()"
                                style="background:#ef4444;color:white;border:none;padding:0.4rem 0.85rem;border-radius:10px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                            🗑️ Hapus Terpilih ({{ count($selectedComplaints) }})
                        </button>
                    @endif
                </div>

                {{-- Toolbar Pencarian Cerdas & Filter Tanggal (Dari - Sampai) --}}
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:0.75rem 1rem;margin-bottom:1rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;">
                    {{-- Search Bar Cerdas --}}
                    <div style="position:relative;flex:1;min-width:240px;">
                        <span style="position:absolute;left:0.85rem;top:50%;transform:translateY(-50%);font-size:0.85rem;color:#94a3b8;">🔍</span>
                        <input wire:model.live.debounce.300ms="searchTerm" type="text" placeholder="Cari pencarian cerdas (No. Tiket, Karyawan, Subjek, Isi Pesan)..."
                               style="width:100%;border:1.5px solid #cbd5e1;border-radius:10px;padding:0.45rem 0.85rem 0.45rem 2.3rem;font-size:0.8rem;font-weight:600;outline:none;background:white;box-sizing:border-box;">
                    </div>

                    {{-- Dropdown Periode & Tanggal dari-sampai --}}
                    <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:0.35rem;background:white;border:1.5px solid #cbd5e1;border-radius:10px;padding:0.25rem 0.6rem;">
                            <span style="font-size:0.75rem;color:#64748b;font-weight:800;">📅 Filter Waktu:</span>
                            <select wire:model.live="periodType" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#0f172a;outline:none;cursor:pointer;">
                                <option value="monthly">Bulanan</option>
                                <option value="yearly">Tahunan</option>
                                <option value="date_range">Tanggalan (Rentang)</option>
                                <option value="all">Semua Periode</option>
                            </select>

                            @if($periodType === 'monthly')
                                <select wire:model.live="filterMonth" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                                    @endfor
                                </select>
                                <select wire:model.live="filterYear" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </select>
                            @elseif($periodType === 'yearly')
                                <select wire:model.live="filterYear" style="border:none;background:transparent;font-size:0.78rem;font-weight:800;color:#2563eb;outline:none;cursor:pointer;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endfor
                                </select>
                            @elseif($periodType === 'date_range')
                                <div style="display:flex;align-items:center;gap:0.25rem;border-left:1px solid #cbd5e1;padding-left:0.35rem;">
                                    <span style="font-size:0.7rem;color:#64748b;font-weight:800;">Dari:</span>
                                    <input wire:model.live="filterFromDate" type="date" style="border:none;background:transparent;font-size:0.75rem;font-weight:700;color:#0f172a;outline:none;">
                                    <span style="font-size:0.7rem;color:#94a3b8;font-weight:800;">s/d</span>
                                    <input wire:model.live="filterToDate" type="date" style="border:none;background:transparent;font-size:0.75rem;font-weight:700;color:#0f172a;outline:none;">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;text-align:left;font-size:0.78rem;">
                        <thead>
                            <tr style="background:#f8fafc;border-bottom:1px solid #f1f5f9;color:#64748b;font-size:0.68rem;font-weight:800;text-transform:uppercase;">
                                @if(Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR')
                                    <th style="padding:0.75rem 0.5rem;text-align:center;width:40px;">
                                        <input type="checkbox" wire:model.live="selectAll" style="cursor:pointer;width:15px;height:15px;">
                                    </th>
                                @endif
                                <th style="padding:0.75rem 0.85rem;">No. Tiket</th>
                                <th style="padding:0.75rem 0.85rem;">Status</th>
                                <th style="padding:0.75rem 0.85rem;">Pengaju (Karyawan)</th>
                                <th style="padding:0.75rem 0.85rem;">Subjek Pesan</th>
                                <th style="padding:0.75rem 0.85rem;">Ditujukan Ke</th>
                                <th style="padding:0.75rem 0.85rem;">Tgl Pengajuan</th>
                                <th style="padding:0.75rem 0.85rem;text-align:center;">WA Pengingat</th>
                                @if(Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR')
                                    <th style="padding:0.75rem 0.85rem;text-align:center;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody style="font-weight:600;color:#334155;">
                            @forelse($analyticsComplaints as $c)
                                @php
                                    $stBadge = match($c->status) {
                                        'open' => ['bg'=>'#fff7ed','txt'=>'#c2410c','lbl'=>'Baru'],
                                        'in_progress' => ['bg'=>'#eff6ff','txt'=>'#1d4ed8','lbl'=>'Proses'],
                                        'pending_validation', 'pending_close' => ['bg'=>'#fef9c3','txt'=>'#854d0e','lbl'=>'Validasi'],
                                        'closed' => ['bg'=>'#f0fdf4','txt'=>'#166534','lbl'=>'Selesai'],
                                        default => ['bg'=>'#f1f5f9','txt'=>'#475569','lbl'=>$c->status]
                                    };
                                @endphp
                                <tr wire:click="openDetail({{ $c->id }})" 
                                    @click="$dispatch('open-modal-detail')"
                                    style="border-bottom:1px solid #f8fafc;transition:background 0.15s;cursor:pointer;" 
                                    onmouseover="this.style.background='#f8fafc'" 
                                    onmouseout="this.style.background='transparent'">
                                    @if(Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR')
                                        <td style="padding:0.75rem 0.5rem;text-align:center;" onclick="event.stopPropagation();">
                                            <input type="checkbox" wire:model.live="selectedComplaints" value="{{ $c->id }}" style="cursor:pointer;width:15px;height:15px;">
                                        </td>
                                    @endif
                                    <td style="padding:0.75rem 0.85rem;font-family:monospace;font-weight:800;color:#475569;">{{ $c->ticket_no }}</td>
                                    <td style="padding:0.75rem 0.85rem;">
                                        <span style="background:{{ $stBadge['bg'] }};color:{{ $stBadge['txt'] }};padding:0.25rem 0.5rem;border-radius:6px;font-size:0.65rem;font-weight:900;">{{ $stBadge['lbl'] }}</span>
                                    </td>
                                    <td style="padding:0.75rem 0.85rem;">
                                        <div style="font-weight:800;color:#0f172a;">{{ $c->reporter->user->name ?? '-' }}</div>
                                        <div style="font-size:0.65rem;color:#94a3b8;">{{ $c->reporter->employee_code ?? '' }}</div>
                                    </td>
                                    <td style="padding:0.75rem 0.85rem;font-weight:800;color:#0f172a;">{{ $c->subject }}</td>
                                    <td style="padding:0.75rem 0.85rem;color:#64748b;">{{ $c->target_label }}</td>
                                    <td style="padding:0.75rem 0.85rem;color:#64748b;">{{ $c->created_at->translatedFormat('d M Y H:i') }}</td>
                                    <td style="padding:0.75rem 0.85rem;text-align:center;" onclick="event.stopPropagation();">
                                        @php
                                            $waTextRecipient = "Halo, mohon segera respon pesan/chat pending berikut mengenai '" . $c->subject . "' (No: " . $c->ticket_no . ") yang diajukan oleh " . ($c->reporter->user->name ?? '') . " pada " . $c->created_at->translatedFormat('d M Y') . ". Klik link untuk menjawab: " . url('/complaints/inbox?detailId=' . $c->id);
                                            $waTextReporter = "Halo " . ($c->reporter->user->name ?? '') . ", mengenai pesan '" . $c->subject . "' (No: " . $c->ticket_no . "), status terbarunya saat ini adalah '" . $c->status_label . "'. Klik link untuk meninjau: " . url('/employee/complaints?detailId=' . $c->id);
                                            
                                            $reporterPhoneCleaned = preg_replace('/[^0-9]/', '', $c->reporter->phone_number ?? '');
                                            if (str_starts_with($reporterPhoneCleaned, '0')) {
                                                $reporterPhoneCleaned = '62' . substr($reporterPhoneCleaned, 1);
                                            }
                                        @endphp

                                        <div style="display:inline-flex;gap:0.35rem;justify-content:center;">
                                            @if(!empty($reporterPhoneCleaned))
                                                <a href="https://wa.me/{{ $reporterPhoneCleaned }}?text={{ urlencode($waTextReporter) }}" target="_blank"
                                                   style="background:#3b82f6;color:white;text-decoration:none;font-size:0.68rem;font-weight:800;padding:0.35rem 0.65rem;border-radius:8px;">
                                                    🔵 Hub Pembuat
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    @if(Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR')
                                        <td style="padding:0.75rem 0.85rem;text-align:center;" onclick="event.stopPropagation();">
                                            <button wire:click="deleteSingleComplaint({{ $c->id }})" 
                                                    onclick="confirm('Apakah Anda yakin ingin menghapus pesan ini?') || event.stopImmediatePropagation()"
                                                    style="background:#ef4444;color:white;border:none;padding:0.35rem 0.65rem;border-radius:8px;font-size:0.68rem;font-weight:800;cursor:pointer;">
                                                🗑️ Hapus
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ (Auth::user()->isOwner() || Auth::user()->role === 'DEP DIREKTUR') ? 9 : 7 }}" style="padding:2.5rem;text-align:center;color:#94a3b8;font-weight:700;">
                                        Tidak ada pesan keluhan yang sesuai dengan filter analitik.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- Ticket Workspace (Split Screen Layout) --}}
            <div style="display:flex;flex-direction:row;gap:1.25rem;height: calc(100vh - 280px); overflow:hidden;">
                
                {{-- List Side --}}
                <div class="w-full md:w-[340px] {{ $detailId ? 'hidden md:flex' : 'flex' }}"
                     style="flex-shrink:0;border-right:1px solid #f1f5f9;padding-right:1.25rem;overflow-y:auto;height: 100%;flex-direction:column;gap:0.75rem;">
                    @php 
                        $list = $activeTab === 'pending' ? $pendingComplaints : ($activeTab === 'trash' ? $trashedComplaints : $allComplaints); 
                    @endphp

                    @if($activeTab === 'trash' && $trashedComplaintsCount > 0)
                        <div style="margin-bottom:0.5rem;padding:0.75rem;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                            <span style="font-size:0.7rem;font-weight:800;color:#991b1b;">🗑️ {{ $trashedComplaintsCount }} Pesan di Sampah</span>
                            <button wire:click="restoreAllComplaints" wire:confirm="Yakin ingin mengembalikan seluruh pesan terhapus ke inbox?"
                                    style="background:#10b981;color:white;border:none;padding:0.35rem 0.65rem;border-radius:8px;font-weight:800;font-size:0.65rem;cursor:pointer;box-shadow:0 2px 4px rgba(16,185,129,0.2);">
                                🔄 Pulihkan Semua
                            </button>
                        </div>
                    @endif

                    @if(!$readyToLoad)
                        {{-- Skeleton Loader Cards --}}
                        @foreach(range(1, 3) as $i)
                            <div class="animate-pulse" style="background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:16px;padding:1rem;display:flex;align-items:center;gap:0.75rem;opacity:0.6;">
                                <div style="width:4px;height:2.5rem;border-radius:4px;background:#e2e8f0;flex-shrink:0;"></div>
                                <div style="flex:1;display:flex;flex-direction:column;gap:0.4rem;">
                                    <div style="display:flex;justify-content:space-between;">
                                        <div style="background:#cbd5e1;height:0.6rem;width:40%;border-radius:4px;"></div>
                                        <div style="background:#cbd5e1;height:0.6rem;width:20%;border-radius:4px;"></div>
                                    </div>
                                    <div style="background:#cbd5e1;height:0.8rem;width:80%;border-radius:4px;"></div>
                                    <div style="background:#cbd5e1;height:0.6rem;width:60%;border-radius:4px;"></div>
                                </div>
                            </div>
                        @endforeach
                    @elseif($activeTab === 'trash')
                        @forelse($trashedComplaints as $c)
                            @php $isSelected = $detailId === $c->id; @endphp
                            <div style="background:{{ $isSelected ? '#fef2f2' : 'white' }};border:1.5px solid {{ $isSelected ? '#ef4444' : '#fee2e2' }};border-radius:16px;padding:1rem;display:flex;flex-direction:column;gap:0.5rem;position:relative;">
                                <div wire:click="openDetail({{ $c->id }})" style="cursor:pointer;display:flex;align-items:flex-start;gap:0.65rem;">
                                    <div style="width:4px;height:2.5rem;border-radius:4px;background:#ef4444;flex-shrink:0;"></div>
                                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:0.15rem;">
                                        <div style="display:flex;justify-content:space-between;font-size:0.6rem;font-weight:950;font-family:monospace;color:#ef4444;text-transform:uppercase;">
                                            <span>{{ $c->ticket_no }}</span>
                                            <span style="background:#fee2e2;color:#991b1b;padding:0.08rem 0.35rem;border-radius:4px;">Terhapus</span>
                                        </div>
                                        <div style="font-weight:800;color:#0f172a;font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $c->subject }}</div>
                                        <div style="font-size:0.68rem;color:#64748b;font-weight:600;">
                                            👤 {{ $c->reporter->user->name ?? '-' }} · 🎯 {{ $c->target_label }}
                                        </div>
                                        <div style="font-size:0.6rem;color:#94a3b8;font-weight:700;margin-top:0.2rem;">
                                            🗑️ Dihapus: {{ $c->deleted_at ? $c->deleted_at->translatedFormat('d M Y H:i') : '-' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Action Buttons: Restore & Force Delete --}}
                                <div style="display:flex;gap:0.35rem;margin-top:0.25rem;padding-top:0.5rem;border-top:1px dashed #fee2e2;">
                                    <button wire:click="restoreSingleComplaint({{ $c->id }})"
                                            style="flex:1;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;border-radius:8px;padding:0.35rem;font-weight:800;font-size:0.68rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.2rem;">
                                        🔄 Pulihkan
                                    </button>
                                    <button wire:click="forceDeleteSingleComplaint({{ $c->id }})" wire:confirm="Yakin ingin menghapus pesan ini secara PERMANEN dari server? Data tidak dapat dikembalikan lagi."
                                            style="flex:1;background:#fef2f2;color:#b91c1c;border:1px solid #fca5a5;border-radius:8px;padding:0.35rem;font-weight:800;font-size:0.68rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.2rem;">
                                        ❌ Permanen
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div style="text-align:center;padding:4rem 1rem;color:#94a3b8;font-size:0.75rem;font-weight:700;">Tidak ada pesan yang terhapus (Kotak sampah kosong).</div>
                        @endforelse
                    @elseif($activeTab === 'pending')
                        @forelse($list as $c)
                            @php
                                $urgencyColor = match($c->urgency) { 'critical'=>'#ef4444','high'=>'#f97316','medium'=>'#f59e0b',default=>'#10b981' };
                                $sc = match($c->status) {
                                    'open'=>['bg'=>'#fff7ed','txt'=>'#c2410c','lbl'=>'Baru'],
                                    'in_progress'=>['bg'=>'#eff6ff','txt'=>'#1d4ed8','lbl'=>'Proses'],
                                    'pending_validation'=>['bg'=>'#fef9c3','txt'=>'#854d0e','lbl'=>'Validasi'],
                                    'closed'=>['bg'=>'#f0fdf4','txt'=>'#166534','lbl'=>'Tutup'],
                                    default=>['bg'=>'#f1f5f9','txt'=>'#64748b','lbl'=>ucfirst($c->status)],
                                };
                                $isSelected = $detailId === $c->id;
                            @endphp
                            <div wire:click="openDetail({{ $c->id }})"
                                 style="background:{{ $isSelected ? '#f8fafc' : 'white' }};border:1.5px solid {{ $isSelected ? '#10b981' : '#e2e8f0' }};border-radius:16px;padding:1rem;display:flex;align-items:center;gap:0.75rem;cursor:pointer;transition:all 0.15s;position:relative;">
                                <div style="width:4px;height:2.5rem;border-radius:4px;background:{{ $urgencyColor }};flex-shrink:0;"></div>
                                <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:0.15rem;">
                                    <div style="display:flex;justify-content:space-between;font-size:0.6rem;font-weight:950;font-family:monospace;color:#94a3b8;text-transform:uppercase;">
                                        <span>{{ $c->ticket_no }}</span>
                                        <span style="background:{{ $sc['bg'] }};color:{{ $sc['txt'] }};padding:0.08rem 0.35rem;border-radius:4px;">{{ $sc['lbl'] }}</span>
                                    </div>
                                    <div style="font-weight:800;color:#0f172a;font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $c->subject }}</div>
                                    <div style="font-size:0.68rem;color:#64748b;font-weight:600;">
                                        👤 {{ $c->reporter->user->name ?? '-' }} · 🎯 {{ $c->target_label }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div style="text-align:center;padding:4rem 1rem;color:#94a3b8;font-weight:700;">Tidak ada keluhan yang menunggu validasi.</div>
                        @endforelse
                    @else
                        @php
                            $unprocessed = $list->filter(fn($x) => $x->status === 'open');
                            $onProgress = $list->filter(fn($x) => in_array($x->status, ['in_progress', 'responded', 'pending_validation']));
                            $completed = $list->filter(fn($x) => $x->status === 'closed');
                        @endphp

                        {{-- Sub-tabs Nav --}}
                        <div style="display:flex;background:#f1f5f9;padding:0.25rem;border-radius:10px;gap:0.25rem;margin-bottom:0.25rem;">
                            <button wire:click="$set('subTab', 'belum_diproses')"
                                    style="flex:1;border:none;padding:0.4rem 0.25rem;font-size:0.68rem;font-weight:800;border-radius:8px;cursor:pointer;
                                           background:{{ $subTab === 'belum_diproses' ? 'white' : 'transparent' }};
                                           color:{{ $subTab === 'belum_diproses' ? '#f97316' : '#64748b' }};
                                           box-shadow:{{ $subTab === 'belum_diproses' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none' }}; transition:all 0.15s;">
                                Baru ({{ $unprocessed->count() }})
                            </button>
                            <button wire:click="$set('subTab', 'dalam_proses')"
                                    style="flex:1;border:none;padding:0.4rem 0.25rem;font-size:0.68rem;font-weight:800;border-radius:8px;cursor:pointer;
                                           background:{{ $subTab === 'dalam_proses' ? 'white' : 'transparent' }};
                                           color:{{ $subTab === 'dalam_proses' ? '#2563eb' : '#64748b' }};
                                           box-shadow:{{ $subTab === 'dalam_proses' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none' }}; transition:all 0.15s;">
                                Proses ({{ $onProgress->count() }})
                            </button>
                            <button wire:click="$set('subTab', 'selesai')"
                                    style="flex:1;border:none;padding:0.4rem 0.25rem;font-size:0.68rem;font-weight:800;border-radius:8px;cursor:pointer;
                                           background:{{ $subTab === 'selesai' ? 'white' : 'transparent' }};
                                           color:{{ $subTab === 'selesai' ? '#10b981' : '#64748b' }};
                                           box-shadow:{{ $subTab === 'selesai' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none' }}; transition:all 0.15s;">
                                Selesai ({{ $completed->count() }})
                            </button>
                        </div>

                        {{-- Sub-tab Contents --}}
                        @if($subTab === 'belum_diproses')
                            @forelse($unprocessed as $c)
                                @php
                                    $urgencyColor = match($c->urgency) { 'critical'=>'#ef4444','high'=>'#f97316','medium'=>'#f59e0b',default=>'#10b981' };
                                    $isSelected = $detailId === $c->id;
                                @endphp
                                <div wire:click="openDetail({{ $c->id }})"
                                     class="{{ !$isSelected ? 'pulsing-card-orange' : '' }}"
                                     style="background:{{ $isSelected ? '#f8fafc' : 'white' }};border:1.5px solid {{ $isSelected ? '#10b981' : '#f97316' }};border-left: 5px solid #f97316;border-radius:16px;padding:1rem;display:flex;align-items:center;gap:0.75rem;cursor:pointer;transition:all 0.15s;position:relative;">
                                    <div style="width:4px;height:2.5rem;border-radius:4px;background:{{ $urgencyColor }};flex-shrink:0;"></div>
                                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:0.15rem;">
                                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.6rem;font-weight:950;font-family:monospace;color:#94a3b8;text-transform:uppercase;">
                                            <span style="display:inline-flex;align-items:center;gap:0.25rem;">
                                                <span class="pulsing-dot-orange"></span>
                                                {{ $c->ticket_no }}
                                            </span>
                                            <span style="background:#fff7ed;color:#c2410c;padding:0.08rem 0.35rem;border-radius:4px;font-weight:900;box-shadow:0 1px 2px rgba(249,115,22,0.1);">Baru</span>
                                        </div>
                                        <div style="font-weight:900;color:#0f172a;font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $c->subject }}</div>
                                        <div style="font-size:0.68rem;color:#64748b;font-weight:600;">
                                            👤 {{ $c->reporter->user->name ?? '-' }} · 🎯 {{ $c->target_label }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div style="text-align:center;padding:4rem 1rem;color:#94a3b8;font-size:0.75rem;font-weight:700;">Tidak ada tiket belum diproses.</div>
                            @endforelse
                        @elseif($subTab === 'dalam_proses')
                            @forelse($onProgress as $c)
                                @php
                                    $urgencyColor = match($c->urgency) { 'critical'=>'#ef4444','high'=>'#f97316','medium'=>'#f59e0b',default=>'#10b981' };
                                    $sc = match($c->status) {
                                        'in_progress'=>['bg'=>'#eff6ff','txt'=>'#1d4ed8','lbl'=>'Proses'],
                                        'pending_validation'=>['bg'=>'#fef9c3','txt'=>'#854d0e','lbl'=>'Validasi'],
                                        default=>['bg'=>'#f1f5f9','txt'=>'#64748b','lbl'=>'Direspon'],
                                    };
                                    $isSelected = $detailId === $c->id;
                                @endphp
                                <div wire:click="openDetail({{ $c->id }})"
                                     style="background:{{ $isSelected ? '#f8fafc' : 'white' }};border:1.5px solid {{ $isSelected ? '#10b981' : '#e2e8f0' }};border-radius:16px;padding:1rem;display:flex;align-items:center;gap:0.75rem;cursor:pointer;transition:all 0.15s;position:relative;">
                                    <div style="width:4px;height:2.5rem;border-radius:4px;background:{{ $urgencyColor }};flex-shrink:0;"></div>
                                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:0.15rem;">
                                        <div style="display:flex;justify-content:space-between;font-size:0.6rem;font-weight:950;font-family:monospace;color:#94a3b8;text-transform:uppercase;">
                                            <span>{{ $c->ticket_no }}</span>
                                            <span style="background:{{ $sc['bg'] }};color:{{ $sc['txt'] }};padding:0.08rem 0.35rem;border-radius:4px;">{{ $sc['lbl'] }}</span>
                                        </div>
                                        <div style="font-weight:800;color:#0f172a;font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $c->subject }}</div>
                                        <div style="font-size:0.68rem;color:#64748b;font-weight:600;">
                                            👤 {{ $c->reporter->user->name ?? '-' }} · 🎯 {{ $c->target_label }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div style="text-align:center;padding:4rem 1rem;color:#94a3b8;font-size:0.75rem;font-weight:700;">Tidak ada tiket dalam proses.</div>
                            @endforelse
                        @elseif($subTab === 'selesai')
                            @forelse($completed as $c)
                                @php
                                    $urgencyColor = match($c->urgency) { 'critical'=>'#ef4444','high'=>'#f97316','medium'=>'#f59e0b',default=>'#10b981' };
                                    $isSelected = $detailId === $c->id;
                                @endphp
                                <div wire:click="openDetail({{ $c->id }})"
                                     style="background:{{ $isSelected ? '#f8fafc' : 'white' }};border:1.5px solid {{ $isSelected ? '#10b981' : '#e2e8f0' }};border-radius:16px;padding:1rem;display:flex;align-items:center;gap:0.75rem;cursor:pointer;transition:all 0.15s;position:relative;opacity:0.75;">
                                    <div style="width:4px;height:2.5rem;border-radius:4px;background:#94a3b8;flex-shrink:0;"></div>
                                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:0.15rem;">
                                        <div style="display:flex;justify-content:space-between;font-size:0.6rem;font-weight:950;font-family:monospace;color:#94a3b8;text-transform:uppercase;">
                                            <span>{{ $c->ticket_no }}</span>
                                            <span style="background:#f1f5f9;color:#64748b;padding:0.08rem 0.35rem;border-radius:4px;">Tutup</span>
                                        </div>
                                        <div style="font-weight:700;color:#64748b;font-size:0.83rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-decoration:line-through;">{{ $c->subject }}</div>
                                        <div style="font-size:0.68rem;color:#94a3b8;font-weight:600;">
                                            👤 {{ $c->reporter->user->name ?? '-' }} · 🎯 {{ $c->target_label }}
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div style="text-align:center;padding:4rem 1rem;color:#94a3b8;font-size:0.75rem;font-weight:700;">Tidak ada tiket selesai.</div>
                            @endforelse
                        @endif
                    @endif
                </div>

                {{-- Chat & Audit Side --}}
                <div class="flex-1 {{ $detailId ? 'flex' : 'hidden md:flex' }}"
                     style="background:#f8fafc/30;border-radius:20px;border:1px solid #f1f5f9;overflow:hidden;flex-direction:column;height: 100%;">
                    @if($detail)
                        {{-- Chat Header --}}
                        <div style="padding:1rem 1.25rem;border-bottom:1px solid #f1f5f9;background:#f8fafc;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
                            <div>
                                <span style="font-size:0.65rem;font-weight:900;color:#94a3b8;font-family:monospace;">{{ $detail->ticket_no }} · {{ $detail->status_label }}</span>
                                <h3 style="font-size:0.95rem;font-weight:900;color:#0f172a;margin:0.15rem 0 0;">{{ $detail->subject }}</h3>
                            </div>
                            <button wire:click="closeDetail" style="background:#e2e8f0;border:none;width:1.85rem;height:1.85rem;border-radius:50%;cursor:pointer;font-size:0.95rem;">×</button>
                        </div>

                        {{-- Chat & Audit Split view --}}
                        <div style="flex:1;display:flex;flex-direction:row;overflow:hidden;">
                            
                            {{-- Chat Messages Area --}}
                            <div style="flex:1;display:flex;flex-direction:column;overflow:hidden;">
                                {{-- Pinned Deskripsi Awal --}}
                                <div style="padding:0.75rem 1.25rem;background:#fffbeb;border-bottom:1px solid #fde68a;display:flex;flex-direction:column;gap:0.25rem;flex-shrink:0;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;">
                                        <span style="font-size:0.6rem;font-weight:900;color:#92400e;text-transform:uppercase;letter-spacing:0.04em;">📌 Deskripsi Pengajuan (Terpin)</span>
                                        <span style="font-size:0.6rem;color:#94a3b8;font-weight:700;">Dibuat: {{ $detail->created_at->translatedFormat('d M Y H:i') }}</span>
                                    </div>
                                    <p style="margin:0;font-size:0.78rem;font-weight:700;color:#334155;line-height:1.4;">{{ $detail->body }}</p>
                                    @if($detail->attachment_path)
                                        <div style="margin-top:0.25rem;">
                                            <a href="{{ asset('storage/'.$detail->attachment_path) }}" target="_blank"
                                               style="font-size:0.68rem;font-weight:850;color:#2563eb;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;">
                                                📎 Buka Lampiran Utama
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div style="flex:1;overflow-y:auto;padding:1.25rem;display:flex;flex-direction:column-reverse;gap:0.75rem;background:#f8fafc/20;">
                                    @php $reversedReplies = $detail->replies->sortByDesc('created_at'); @endphp
                                    @forelse($reversedReplies as $reply)
                                        @php
                                            $isSystem = in_array($reply->type, ['system', 'rollback', 'validation']);
                                            $isReporter = $reply->author_id === optional(optional($detail->reporter)->user)->id;
                                            $hasContent = !empty(trim((string) $reply->message)) || !empty($reply->attachment_path);
                                        @endphp
                                        
                                        @if(!$hasContent) @continue @endif
                                        
                                        @if($isSystem)
                                            <div style="display:flex;justify-content:center;margin:0.25rem 0;">
                                                <span style="background:#f1f5f9;color:#64748b;font-size:0.58rem;font-weight:950;padding:0.2rem 0.65rem;border-radius:999px;border:1px solid #e2e8f0;text-transform:uppercase;letter-spacing:0.04em;text-align:center;max-width:90%;line-height:1.3;">
                                                    ⚙️ {{ $reply->message }}
                                                </span>
                                            </div>
                                        @else
                                            @php
                                                $authorUser = $reply->author;
                                                $authorEmp = $authorUser?->employee;
                                                $authorDeleted = !$authorUser || $authorUser->trashed() || ($authorEmp && $authorEmp->trashed());
                                                $authorInactive = $authorEmp && !$authorEmp->is_active;
                                            @endphp
                                            <div style="display:flex;width:100%;justify-content:{{ $isReporter ? 'flex-start' : 'flex-end' }};">
                                                <div style="max-width:75%;display:flex;flex-direction:column;gap:0.15rem;">
                                                    <span style="font-size:0.6rem;font-weight:900;color:#94a3b8;text-transform:uppercase;padding:0 0.25rem;display:flex;align-items:center;gap:0.3rem;">
                                                        <span>{{ $authorUser->name ?? ($isReporter ? 'Pembuat' : 'Responder') }}</span>
                                                        @if($authorDeleted)
                                                            <span style="background:#fff1f2;color:#e11d48;border:1px solid #ffe4e6;font-size:0.5rem;font-weight:900;padding:0.05rem 0.3rem;border-radius:4px;text-transform:lowercase;">resign</span>
                                                        @elseif($authorInactive)
                                                            <span style="background:#fffbeb;color:#d97706;border:1px solid #fef3c7;font-size:0.5rem;font-weight:900;padding:0.05rem 0.3rem;border-radius:4px;text-transform:lowercase;">nonaktif</span>
                                                        @endif
                                                    </span>
                                                    <div style="padding:0.75rem;border-radius:14px;font-size:0.78rem;font-weight:600;line-height:1.45;box-shadow:0 1px 3px rgba(0,0,0,0.05);word-break:break-word;
                                                                background:{{ $isReporter ? 'white' : '#0f766e' }};color:{{ $isReporter ? '#334155' : 'white' }};border:1px solid {{ $isReporter ? '#e2e8f0' : '#0d9488' }};">
                                                        {{ $reply->message }}
                                                        @if($reply->attachment_path)
                                                            <div style="margin-top:0.4rem;padding-top:0.4rem;border-top:1px solid {{ $isReporter ? '#f1f5f9' : 'rgba(255,255,255,0.15)' }};">
                                                                <a href="{{ asset('storage/'.$reply->attachment_path) }}" target="_blank"
                                                                   style="font-size:0.68rem;font-weight:800;text-decoration:none;color:{{ $isReporter ? '#2563eb' : '#fff' }};">
                                                                    📎 Buka Lampiran
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <span style="font-size:0.58rem;font-weight:700;color:#cbd5e1;padding:0 0.25rem;text-align:{{ $isReporter ? 'left' : 'right' }}">
                                                        {{ $reply->created_at->translatedFormat('d M H:i') }}
                                                    </span>
                                                </div>
                                            </div>
                                        @endif
                                    @empty
                                        <div style="text-align:center;padding:3rem 1rem;color:#cbd5e1;font-weight:700;display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;gap:0.35rem;">
                                            <span style="font-size:2rem;">💬</span>
                                            <span>Belum ada percakapan.</span>
                                        </div>
                                    @endforelse
                                </div>

                                {{-- Validation Decisions Area --}}
                                <div style="padding:1rem;border-top:1px solid #f1f5f9;background:white;flex-shrink:0;">
                                    @if($detail->status === 'pending_validation' || $detail->status === 'pending_close')
                                        @if(auth()->user()->hasAccess('owner_complaints', 'edit'))
                                            <div style="display:flex;flex-direction:column;gap:0.6rem;">
                                                <span style="font-size:0.68rem;font-weight:900;color:#0f172a;text-transform:uppercase;letter-spacing:0.04em;">⚡ Keputusan Validasi Akhir</span>
                                                <textarea wire:model="validationNote" rows="2" placeholder="Tuliskan catatan persetujuan / alasan dikembalikan (Wajib jika dikembalikan)..."
                                                          style="width:100%;border:1.5px solid #e2e8f0;border-radius:12px;padding:0.5rem 0.75rem;font-size:0.78rem;font-weight:600;outline:none;resize:none;box-sizing:border-box;font-family:inherit;"></textarea>
                                                @error('validationNote') <div style="font-size:0.72rem;color:#ef4444;font-weight:700;margin-bottom:0.25rem;">{{ $message }}</div> @enderror
                                                <div style="display:flex;gap:0.5rem;">
                                                    <button wire:click="rollbackTicket"
                                                            style="flex:1;background:#fef2f2;color:#dc2626;border:1.5px solid #fca5a5;border-radius:12px;padding:0.65rem;font-weight:800;font-size:0.75rem;cursor:pointer;">
                                                        ↩️ Tolak & Buka Kembali
                                                    </button>
                                                    <button wire:click="closTicket"
                                                            style="flex:1.5;background:linear-gradient(135deg,#10b981,#059669);color:white;border:none;border-radius:12px;padding:0.65rem;font-weight:800;font-size:0.75rem;cursor:pointer;box-shadow:0 4px 10px rgba(16,185,129,0.2);">
                                                        ✅ Setujui Selesai (Close)
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <div style="background:#fff7ed;border:1px solid #ffedd5;border-radius:10px;padding:0.65rem;font-size:0.75rem;font-weight:700;color:#c2410c;text-align:center;">
                                                ⏳ Status: Menunggu Validasi (Akses Hanya Lihat)
                                            </div>
                                        @endif
                                    @else
                                        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:0.65rem;font-size:0.78rem;font-weight:700;color:#166534;text-align:center;">
                                            Status Tiket: <strong>{{ $detail->status_label }}</strong>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Info Panel (Right side inside chat) --}}
                            <div style="width:200px;border-left:1px solid #f1f5f9;background:#f8fafc/30;padding:1rem;display:flex;flex-direction:column;gap:1rem;overflow:visible;flex-shrink:0;">
                                <div style="display:flex;flex-direction:column;gap:0.75rem;font-size:0.75rem;position:relative;">
                                    {{-- WA Pengingat --}}
                                    <div style="background:#e8f5e9;border:1px solid #c8e6c9;border-radius:10px;padding:0.6rem;display:flex;flex-direction:column;gap:0.4rem;">
                                        <span style="font-size:0.6rem;color:#2e7d32;font-weight:800;text-transform:uppercase;letter-spacing:0.02em;">🟢 Hubungi WA (Pengingat)</span>
                                        @php
                                            $waTextRecipient = "Halo, mohon segera respon pesan/chat pending berikut mengenai '" . $detail->subject . "' (No: " . $detail->ticket_no . ") yang diajukan oleh " . ($detail->reporter->user->name ?? '') . " pada " . $detail->created_at->translatedFormat('d M Y') . ". Klik link untuk menjawab: " . url('/complaints/inbox?detailId=' . $detail->id);
                                            $waTextReporter = "Halo " . ($detail->reporter->user->name ?? '') . ", mengenai pesan '" . $detail->subject . "' (No: " . $detail->ticket_no . "), status terbarunya saat ini adalah '" . $detail->status_label . "'. Klik link untuk meninjau: " . url('/employee/complaints?detailId=' . $detail->id);
                                            
                                            $reporterPhone = $detail->reporter->phone_number ?? '';
                                            $reporterPhoneCleaned = preg_replace('/[^0-9]/', '', $reporterPhone);
                                            if (str_starts_with($reporterPhoneCleaned, '0')) {
                                                $reporterPhoneCleaned = '62' . substr($reporterPhoneCleaned, 1);
                                            }

                                            $recipients = collect();
                                            $service = new \App\Services\ComplaintService();
                                            $dests = $detail->destinations;
                                            if ($dests && $dests->isNotEmpty()) {
                                                foreach ($dests as $d) {
                                                    $users = $service->resolveTargetUsers($d->target_type, $d->target_id);
                                                    foreach ($users as $u) {
                                                        if ($u->employee && $u->employee->phone_number) {
                                                            $recipients->push([
                                                                'name' => $u->name,
                                                                'phone' => $u->employee->phone_number,
                                                                'role' => optional($u->employee->position)->title ?? 'Staf'
                                                            ]);
                                                        }
                                                    }
                                                }
                                            } else {
                                                $users = $service->resolveTargetUsers($detail->target_type, $detail->target_id);
                                                foreach ($users as $u) {
                                                    if ($u->employee && $u->employee->phone_number) {
                                                        $recipients->push([
                                                            'name' => $u->name,
                                                            'phone' => $u->employee->phone_number,
                                                            'role' => optional($u->employee->position)->title ?? 'Staf'
                                                        ]);
                                                    }
                                                }
                                            }
                                            $recipients = $recipients->unique('phone');
                                        @endphp

                                        {{-- Hub Pembuat --}}
                                        @if(!empty($reporterPhoneCleaned))
                                            <a href="https://wa.me/{{ $reporterPhoneCleaned }}?text={{ urlencode($waTextReporter) }}" target="_blank"
                                               style="background:#3b82f6;color:white;text-decoration:none;font-size:0.65rem;font-weight:800;padding:0.4rem 0.5rem;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;gap:0.25rem;">
                                                🔵 Hub Pembuat
                                            </a>
                                        @endif

                                        {{-- Hub Penerima --}}
                                        @if($recipients->count() > 1)
                                            <div x-data="{ openDetailWa: false }" style="position:relative;width:100%;">
                                                <button @click="openDetailWa = !openDetailWa" @click.away="openDetailWa = false"
                                                        style="background:#25d366;color:white;border:none;font-size:0.65rem;font-weight:800;padding:0.4rem 0.5rem;border-radius:8px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:0.25rem;width:100%;">
                                                    🟢 Hub Penerima ({{ $recipients->count() }}) ▾
                                                </button>
                                                <div x-show="openDetailWa" style="position:absolute;right:0;top:105%;background:white;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.2);z-index:9999;min-width:220px;max-height:240px;overflow-y:auto;padding:0.35rem 0;text-align:left;">
                                                    @foreach($recipients as $rec)
                                                        @php
                                                            $phoneCleaned = preg_replace('/[^0-9]/', '', $rec['phone']);
                                                            if (str_starts_with($phoneCleaned, '0')) {
                                                                $phoneCleaned = '62' . substr($phoneCleaned, 1);
                                                            }
                                                        @endphp
                                                        <a href="https://wa.me/{{ $phoneCleaned }}?text={{ urlencode($waTextRecipient) }}" target="_blank"
                                                           style="display:block;padding:0.5rem 0.75rem;font-size:0.7rem;font-weight:700;color:#334155;text-decoration:none;border-bottom:1px solid #f8fafc;"
                                                           onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                                                            👤 {{ $rec['name'] }}
                                                            <span style="display:block;font-size:0.58rem;color:#94a3b8;font-weight:600;">{{ $rec['role'] }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @elseif($recipients->count() === 1)
                                            @php
                                                $rec = $recipients->first();
                                                $phoneCleaned = preg_replace('/[^0-9]/', '', $rec['phone']);
                                                if (str_starts_with($phoneCleaned, '0')) {
                                                    $phoneCleaned = '62' . substr($phoneCleaned, 1);
                                                }
                                            @endphp
                                            <a href="https://wa.me/{{ $phoneCleaned }}?text={{ urlencode($waTextRecipient) }}" target="_blank"
                                               style="background:#25d366;color:white;text-decoration:none;font-size:0.65rem;font-weight:800;padding:0.4rem 0.5rem;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;gap:0.25rem;">
                                                🟢 Hub Penerima
                                            </a>
                                        @endif
                                    </div>

                                    <div style="border-top:1px dashed #cbd5e1;padding-top:0.5rem;margin-top:0.25rem;">
                                        <span style="font-size:0.6rem;color:#94a3b8;font-weight:750;text-transform:uppercase;">Pengaju</span>
                                        <div style="font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detail->reporter->user->name ?? '-' }}</div>
                                    </div>
                                    <div>
                                        <span style="font-size:0.6rem;color:#94a3b8;font-weight:750;text-transform:uppercase;">Cabang</span>
                                        <div style="font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ optional($detail->outlet)->name ?? 'OFFICE' }}</div>
                                    </div>
                                    <div>
                                        <span style="font-size:0.6rem;color:#94a3b8;font-weight:750;text-transform:uppercase;">Urgensi</span>
                                        <div style="font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detail->urgency_label }}</div>
                                    </div>
                                </div>
                                </div>
                            </div>

                        </div>
                    @else
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#cbd5e1;padding:4rem 1rem;gap:0.35rem;">
                            <span style="font-size:2.5rem;">📥</span>
                            <span style="font-size:0.83rem;font-weight:800;color:#475569;">Pilih Laporan Keluhan</span>
                            <p style="font-size:0.72rem;color:#94a3b8;text-align:center;max-w:240px;margin:0.15rem 0 0;">Klik salah satu aduan di panel sebelah kiri untuk melihat percakapan lengkap dan memvalidasinya.</p>
                        </div>
                    @endif
                </div>

            </div>
        @endif
        
    </div>

    {{-- MODAL DETAIL CHAT OVERLAY (Instan Open + Reaktif Lazy Load Data) --}}
    <div x-data="{ showModal: false }"
         x-on:open-modal-detail.window="showModal = true"
         x-on:close-modal-detail.window="showModal = false"
         x-show="showModal"
         x-cloak
         style="position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        
        <div style="background:white;border-radius:24px;width:100%;max-width:960px;height:85vh;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);border:1px solid #f1f5f9;display:flex;flex-direction:column;overflow:hidden;" class="animate-scale-up">
            
            {{-- Modal Header --}}
            <div style="padding:1rem 1.5rem;border-bottom:1px solid #f1f5f9;background:#f8fafc;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
                <div>
                    @if($detail)
                        <span style="font-size:0.65rem;font-weight:900;color:#94a3b8;font-family:monospace;">{{ $detail->ticket_no }} · {{ $detail->status_label }}</span>
                        <h3 style="font-size:1rem;font-weight:900;color:#0f172a;margin:0.15rem 0 0;">{{ $detail->subject }}</h3>
                    @else
                        <div class="animate-pulse" style="height:0.8rem;width:120px;background:#e2e8f0;border-radius:4px;margin-bottom:0.25rem;"></div>
                        <div class="animate-pulse" style="height:1.1rem;width:240px;background:#cbd5e1;border-radius:4px;"></div>
                    @endif
                </div>
                <button wire:click="closeDetail" @click="$dispatch('close-modal-detail')" style="background:#e2e8f0;color:#475569;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-size:1.1rem;font-weight:900;">×</button>
            </div>

            {{-- Skeleton Loading (Tampil hanya saat data $detail belum siap) --}}
            @if(!$detail)
                <div style="flex:1;padding:2rem;display:flex;flex-direction:column;gap:1rem;" class="animate-pulse">
                    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:14px;padding:1rem;height:80px;"></div>
                    <div style="flex:1;background:#f8fafc;border-radius:16px;padding:1rem;display:flex;flex-direction:column;gap:1rem;">
                        <div style="background:#e2e8f0;height:40px;width:60%;border-radius:12px;"></div>
                        <div style="background:#cbd5e1;height:50px;width:75%;border-radius:12px;align-self:flex-end;"></div>
                        <div style="background:#e2e8f0;height:40px;width:50%;border-radius:12px;"></div>
                    </div>
                </div>
            @else
                {{-- Real Content (Otomatis tampil setelah $detail siap) --}}
                <div style="flex:1;display:flex;flex-direction:row;overflow:hidden;">
                    {{-- Chat Messages Area --}}
                    <div style="flex:1;display:flex;flex-direction:column;overflow:hidden;">
                        {{-- Deskripsi Utama --}}
                        <div style="padding:0.85rem 1.25rem;background:#fffbeb;border-bottom:1px solid #fde68a;display:flex;flex-direction:column;gap:0.25rem;flex-shrink:0;">
                            <div style="display:flex;align-items:center;justify-content:space-between;">
                                <span style="font-size:0.65rem;font-weight:900;color:#92400e;text-transform:uppercase;">📌 Deskripsi Pengajuan (Terpin)</span>
                                <span style="font-size:0.65rem;color:#94a3b8;font-weight:700;">{{ $detail->created_at->translatedFormat('d M Y H:i') }}</span>
                            </div>
                            <p style="margin:0;font-size:0.8rem;font-weight:700;color:#334155;line-height:1.4;">{{ $detail->body }}</p>
                            @if($detail->attachment_path)
                                <div style="margin-top:0.25rem;">
                                    <a href="{{ asset('storage/'.$detail->attachment_path) }}" target="_blank"
                                       style="font-size:0.7rem;font-weight:850;color:#2563eb;text-decoration:none;display:inline-flex;align-items:center;gap:0.25rem;">
                                        📎 Buka Lampiran Utama
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Bubble Chat History --}}
                        <div style="flex:1;padding:1.25rem;overflow-y:auto;display:flex;flex-direction:column;gap:0.85rem;background:#f8fafc/50;">
                            @forelse($detail->replies as $reply)
                                @php
                                    $isSystem = $reply->type === 'system' || $reply->type === 'validate_close' || $reply->type === 'rollback';
                                    $isMe     = $reply->author_id === Auth::id();
                                @endphp

                                @if($isSystem)
                                    <div style="text-align:center;margin:0.5rem 0;">
                                        <span style="font-size:0.65rem;font-weight:800;color:#64748b;background:#f1f5f9;border:1px solid #e2e8f0;padding:0.25rem 0.75rem;border-radius:99px;display:inline-block;">
                                            📢 {{ $reply->message }} · <span style="color:#94a3b8;">{{ $reply->created_at->format('H:i') }}</span>
                                        </span>
                                    </div>
                                @else
                                    <div style="display:flex;flex-direction:column;align-items:{{ $isMe ? 'flex-end' : 'flex-start' }};">
                                        <div style="font-size:0.62rem;font-weight:800;color:#94a3b8;margin-bottom:0.15rem;padding:0 0.25rem;">
                                            {{ $reply->author->name ?? 'User' }}
                                        </div>
                                        <div style="max-width:80%;padding:0.65rem 0.9rem;border-radius:14px;font-size:0.8rem;font-weight:600;line-height:1.45;
                                                    background:{{ $isMe ? '#2563eb' : 'white' }};
                                                    color:{{ $isMe ? 'white' : '#1e293b' }};
                                                    border:{{ $isMe ? 'none' : '1px solid #e2e8f0' }};
                                                    box-shadow:0 2px 4px rgba(0,0,0,0.02);">
                                            {{ $reply->message }}
                                            @if($reply->attachment_path)
                                                <div style="margin-top:0.35rem;padding-top:0.35rem;border-top:1px solid {{ $isMe ? 'rgba(255,255,255,0.2)' : '#f1f5f9' }};">
                                                    <a href="{{ asset('storage/'.$reply->attachment_path) }}" target="_blank"
                                                       style="color:{{ $isMe ? '#bfdbfe' : '#2563eb' }};font-weight:800;font-size:0.7rem;text-decoration:none;display:inline-flex;align-items:center;gap:0.2rem;">
                                                        📎 Lampiran Balasan
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                        <div style="font-size:0.58rem;color:#cbd5e1;margin-top:0.15rem;padding:0 0.25rem;">
                                            {{ $reply->created_at->format('H:i') }}
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div style="text-align:center;color:#94a3b8;font-size:0.75rem;padding:2rem 0;font-weight:700;">Belum ada tanggapan percakapan.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Sidebar Info & Actions --}}
                    <div style="width:260px;border-left:1px solid #f1f5f9;background:#f8fafc;padding:1.25rem;display:flex;flex-direction:column;gap:1rem;overflow-y:auto;" class="shrink-0">
                        <div>
                            <span style="font-size:0.6rem;color:#94a3b8;font-weight:800;text-transform:uppercase;">Pengaju</span>
                            <div style="font-size:0.85rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detail->reporter->user->name ?? '-' }}</div>
                            <div style="font-size:0.68rem;color:#64748b;">{{ optional($detail->outlet)->name ?? 'OFFICE' }}</div>
                        </div>

                        <div>
                            <span style="font-size:0.6rem;color:#94a3b8;font-weight:800;text-transform:uppercase;">Ditujukan Ke</span>
                            <div style="font-size:0.8rem;font-weight:800;color:#0f172a;margin-top:0.15rem;">{{ $detail->target_label }}</div>
                        </div>

                        @if($detail->status === 'pending_validation' || $detail->status === 'pending_close')
                            <div style="background:#fef9c3;border:1px solid #fef08a;border-radius:14px;padding:0.85rem;display:flex;flex-direction:column;gap:0.6rem;">
                                <div style="font-size:0.68rem;font-weight:900;color:#854d0e;">⚡ Approval Owner / Direktur</div>
                                <textarea wire:model="validationNote" placeholder="Catatan opsional..." rows="2"
                                          style="width:100%;border:1px solid #fde047;border-radius:8px;padding:0.4rem;font-size:0.72rem;outline:none;background:white;"></textarea>
                                <div style="display:flex;flex-direction:column;gap:0.35rem;">
                                    <button wire:click="closTicket" style="background:#10b981;color:white;border:none;padding:0.45rem;border-radius:8px;font-size:0.72rem;font-weight:800;cursor:pointer;">
                                        ✅ Disetujui & Selesaikan
                                    </button>
                                    <button wire:click="rollbackTicket" style="background:#ef4444;color:white;border:none;padding:0.45rem;border-radius:8px;font-size:0.72rem;font-weight:800;cursor:pointer;">
                                        ↩️ Pengembalian / Tolak
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>
