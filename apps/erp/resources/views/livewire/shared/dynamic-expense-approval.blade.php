<div style="font-family:'Instrument Sans',sans-serif;color:#1e293b;">

    {{-- Top Title Banner --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h2 style="font-size:1.5rem;font-weight:900;margin:0;color:#0f172a;letter-spacing:-0.02em;">Persetujuan Beban & Operasional</h2>
            <p style="color:#64748b;font-size:0.85rem;margin-top:0.25rem;">Kotak masuk verifikasi, otorisasi kas, dan pencairan dana pengeluaran beban operasional.</p>
        </div>
        {{-- Search input --}}
        <div style="position:relative;width:100%;max-width:300px;">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari deskripsi atau nominal..."
                style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.6rem 0.9rem;border-radius:12px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
        </div>
    </div>
    <div style="background:white;border-radius:18px;border:1px solid #e2e8f0;padding:1.25rem;margin-bottom:1.5rem;box-shadow:0 2px 10px rgba(0,0,0,0.02);">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:1rem;align-items:end;">
            
            {{-- Filter Tipe Periode --}}
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Tipe Periode</label>
                <select wire:model.live="periodType" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                    <option value="month">📅 Bulanan</option>
                    <option value="range">📆 Rentang Tanggal</option>
                    <option value="all">♾️ Semua Periode</option>
                </select>
            </div>

            @if($periodType === 'month')
            {{-- Bulan & Tahun --}}
            <div style="display:flex;gap:0.5rem;">
                <div style="flex:1;">
                    <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Bulan</label>
                    <select wire:model.live="filterMonth" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.5rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ sprintf('%02d', $m) }}">{{ DateTime::createFromFormat('!m', $m)->format('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex:1;">
                    <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Tahun</label>
                    <select wire:model.live="filterYear" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.5rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                        @foreach(range(date('Y'), date('Y') - 5) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @elseif($periodType === 'range')
            {{-- Rentang Tanggal --}}
            <div style="display:flex;gap:0.5rem;">
                <div style="flex:1;">
                    <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Dari Tanggal</label>
                    <input type="date" wire:model.live="dateFrom" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.5rem;border-radius:10px;font-size:0.78rem;font-weight:700;color:#0f172a;outline:none;">
                </div>
                <div style="flex:1;">
                    <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Sampai</label>
                    <input type="date" wire:model.live="dateTo" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.5rem;border-radius:10px;font-size:0.78rem;font-weight:700;color:#0f172a;outline:none;">
                </div>
            </div>
            @endif

            {{-- Dropdown Cabang Pengukuhan --}}
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Cabang Pengukuhan</label>
                <select wire:model.live="outletPengukuhan" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                    <option value="">Semua Cabang Pengukuhan</option>
                    @foreach($outlets as $ot)
                        <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Cabang Pengaju --}}
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Cabang Pengaju</label>
                <select wire:model.live="outletPengaju" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                    <option value="">Semua Cabang Pengaju</option>
                    @foreach($outlets as $ot)
                        <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Jenis Beban --}}
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Jenis / Kategori Beban</label>
                <select wire:model.live="categoryId" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                    <option value="">Semua Jenis Beban</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->code }}">{{ $cat->code }} - {{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Merek Beban --}}
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#64748b;margin-bottom:0.35rem;">Merek Beban (Brand)</label>
                <select wire:model.live="brandCode" style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:10px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;">
                    <option value="">Semua Merek Beban</option>
                    @foreach($brands as $br)
                        <option value="{{ $br->code }}">{{ $br->code }} - {{ $br->name }}</option>
                    @endforeach
                </select>
            </div>

        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session()->has('success'))
        <div style="background:#ecfdf5;color:#065f46;padding:0.9rem 1.25rem;border-radius:14px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;border:1px solid #10b981;display:flex;align-items:center;gap:0.5rem;box-shadow:0 2px 8px rgba(16,185,129,0.1);">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;color:#10b981;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div style="background:#fef2f2;color:#991b1b;padding:0.9rem 1.25rem;border-radius:14px;margin-bottom:1.5rem;font-weight:700;font-size:0.85rem;border:1px solid #ef4444;display:flex;align-items:center;gap:0.5rem;">
            <svg style="width:1.25rem;height:1.25rem;flex-shrink:0;color:#ef4444;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('error') }}
        </div>
    @endif

    {{-- Tabs --}}
    <div style="display:flex;gap:0.6rem;margin-bottom:1.5rem;border-bottom:2px solid #e2e8f0;padding-bottom:0.5rem;">
        <button wire:click="$set('activeTab', 'pending')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;{{ $activeTab === 'pending' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            Menunggu Persetujuan ({{ $pendingLogs->total() }})
        </button>
        <button wire:click="$set('activeTab', 'history')"
            style="padding:0.65rem 1.35rem;border:none;border-radius:12px;font-weight:800;font-size:0.85rem;cursor:pointer;transition:all 0.2s;{{ $activeTab === 'history' ? 'background:#0f172a;color:#ffffff;box-shadow:0 4px 12px rgba(15,23,42,0.15);' : 'background:#f8fafc;color:#64748b;' }}">
            Riwayat Persetujuan Saya
        </button>
    </div>

    @if($activeTab === 'pending')
    {{-- Sub-Filter Tabs for Approval Steps & Multi-Select Toolbar --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
            <span style="font-size:0.75rem;font-weight:800;color:#64748b;margin-right:0.25rem;">Filter Tahap Step:</span>

            <button wire:click="setStepFilter('all')"
                style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === 'all' ? '#0f172a' : '#cbd5e1' }};{{ $stepFilter === 'all' ? 'background:#0f172a;color:white;' : 'background:white;color:#334155;' }}">
                Semua Antrean ({{ array_sum($stepCounts) }})
            </button>

            @if(($stepCounts['1'] ?? 0) > 0 || $stepFilter === '1')
            <button wire:click="setStepFilter('1')"
                style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '1' ? '#0284c7' : '#cbd5e1' }};{{ $stepFilter === '1' ? 'background:#0284c7;color:white;' : 'background:white;color:#334155;' }}">
                Step 1: Verifikasi Anggaran Manager ({{ $stepCounts['1'] ?? 0 }})
            </button>
            @endif

            @if(($stepCounts['2'] ?? 0) > 0 || $stepFilter === '2')
            <button wire:click="setStepFilter('2')"
                style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '2' ? '#7e22ce' : '#cbd5e1' }};{{ $stepFilter === '2' ? 'background:#7e22ce;color:white;' : 'background:white;color:#334155;' }}">
                Step 2: Otorisasi Kas Owner ({{ $stepCounts['2'] ?? 0 }})
            </button>
            @endif

            @if(($stepCounts['3'] ?? 0) > 0 || $stepFilter === '3')
            <button wire:click="setStepFilter('3')"
                style="padding:0.45rem 0.95rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;border:1px solid {{ $stepFilter === '3' ? '#059669' : '#a7f3d0' }};{{ $stepFilter === '3' ? 'background:#059669;color:white;box-shadow:0 2px 8px rgba(5,150,105,0.2);' : 'background:#ecfdf5;color:#047857;' }}">
                💳 Step 3 (Final): Pencairan Dana Payment ({{ $stepCounts['3'] ?? 0 }})
            </button>
            @endif
        </div>

        {{-- Select All Toolbar --}}
        @if($pendingLogs->total() > 0)
        <div style="display:flex;align-items:center;gap:0.6rem;background:white;padding:0.4rem 0.85rem;border-radius:12px;border:1px solid #e2e8f0;box-shadow:0 1px 4px rgba(0,0,0,0.02);">
            <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;font-weight:800;color:#0f172a;cursor:pointer;user-select:none;">
                <input type="checkbox" wire:model.live="selectAll" style="width:1.05rem;height:1.05rem;accent-color:#0f172a;cursor:pointer;border-radius:4px;">
                Pilih Semua
            </label>
            @if(count($selectedLogIds) > 0)
                <span style="background:#e0f2fe;color:#0369a1;font-size:0.72rem;font-weight:900;padding:0.15rem 0.5rem;border-radius:6px;border:1px solid #bae6fd;">
                    {{ count($selectedLogIds) }} Terpilih
                </span>
            @endif
        </div>
        @endif
    </div>

    {{-- Pending Grid --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(380px, 1fr));gap:1.5rem;" x-data="{ lightboxImg: null }">
        @forelse($pendingLogs as $log)
            @php
                $exp = $log->approvable;
                $isFinal = $log->step?->is_final_step;
                $evidenceUrl = $exp?->evidence_img ? Storage::url($exp->evidence_img) : null;
                $isPdf = $evidenceUrl && str_ends_with(strtolower($exp->evidence_img), '.pdf');
                $isSelected = in_array($log->id, $selectedLogIds, true);
            @endphp
            @if($exp)
            <div style="background:white;border-radius:20px;border:2px solid {{ $isSelected ? '#0f172a' : '#e2e8f0' }};padding:1.5rem;display:flex;flex-direction:column;justify-content:space-between;box-shadow:{{ $isSelected ? '0 8px 24px rgba(15,23,42,0.12)' : '0 4px 14px rgba(0,0,0,0.03)' }};transition:all 0.2s;position:relative;">
                <div>
                    {{-- Card Header & Step Label & Checkbox --}}
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.85rem;">
                        <div style="display:flex;align-items:flex-start;gap:0.6rem;">
                            <input type="checkbox" wire:click="toggleSelectLog({{ $log->id }})" {{ $isSelected ? 'checked' : '' }}
                                style="width:1.2rem;height:1.2rem;accent-color:#0f172a;cursor:pointer;margin-top:0.15rem;border-radius:4px;">
                            <div>
                                @if($log->step?->step_label)
                                    <div style="font-size:0.7rem;font-weight:900;color:#0284c7;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:0.15rem;">
                                        {{ $log->step->step_label }}
                                    </div>
                                @endif
                                <span style="background:{{ $isFinal ? '#ecfdf5' : '#e0f2fe' }};color:{{ $isFinal ? '#047857' : '#0369a1' }};padding:0.25rem 0.65rem;border-radius:8px;font-weight:900;font-size:0.75rem;border:1px solid {{ $isFinal ? '#a7f3d0' : '#bae6fd' }};">
                                    {{ $isFinal ? '💳 Step ' . $log->step_order . ' (Pencairan Dana Final)' : 'Step ' . $log->step_order . ' Approval' }}
                                </span>
                            </div>
                        </div>
                        <span style="font-size:0.72rem;color:#64748b;font-weight:700;background:#f8fafc;padding:0.25rem 0.5rem;border-radius:6px;border:1px solid #f1f5f9;">
                            📅 {{ \Carbon\Carbon::parse($exp->date ?? $exp->created_at)->format('d M Y') }}
                        </span>
                    </div>

                    {{-- Description & Badges --}}
                    <h3 style="margin:0 0 0.35rem;font-size:1.15rem;font-weight:900;color:#0f172a;line-height:1.3;">
                        {{ $exp->description ?: 'Beban Operasional' }}
                    </h3>

                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.75rem;">
                        @if($exp->category_name && $exp->category_name !== '-')
                            <span style="background:#e0f2fe;color:#0369a1;font-size:0.7rem;font-weight:800;padding:0.15rem 0.5rem;border-radius:6px;border:1px solid #bae6fd;">
                                🏷️ {{ $exp->category_name }}
                            </span>
                        @endif
                        @if($exp->brand_name && $exp->brand_name !== '-')
                            <span style="background:#f1f5f9;color:#334155;font-size:0.7rem;font-weight:800;padding:0.15rem 0.5rem;border-radius:6px;border:1px solid #cbd5e1;">
                                🏷️ {{ $exp->brand_name }}
                            </span>
                        @endif
                        @if($exp->expense_type)
                            <span style="background:#fef3c7;color:#92400e;font-size:0.7rem;font-weight:800;padding:0.15rem 0.5rem;border-radius:6px;border:1px solid #fde68a;">
                                {{ ucfirst($exp->expense_type) }}
                            </span>
                        @endif
                        @if($exp->supplier_name || $exp->supplier?->name)
                            <span style="background:#f0fdf4;color:#166534;font-size:0.7rem;font-weight:800;padding:0.15rem 0.5rem;border-radius:6px;border:1px solid #bbf7d0;">
                                🏢 {{ $exp->supplier_name ?: $exp->supplier?->name }}
                            </span>
                        @endif
                    </div>

                    {{-- Applicant Info --}}
                    <div style="font-size:0.8rem;color:#475569;font-weight:600;margin-bottom:0.85rem;background:#f8fafc;padding:0.6rem 0.85rem;border-radius:10px;border:1px solid #f1f5f9;">
                        <div>👤 Pengaju: <strong style="color:#0f172a;">{{ $exp->employee?->user?->name ?? 'Karyawan' }}</strong> @if($exp->employee?->position)<span style="color:#64748b;font-weight:700;">({{ $exp->employee->position->title }})</span>@endif</div>
                        <div style="margin-top:0.2rem;">📍 Cabang: <strong style="color:#0369a1;">{{ $exp->outlet?->name ?? 'Global' }}</strong> @if($exp->payment_method)• Metode: <strong style="color:#475569;">{{ strtoupper(str_replace('_', ' ', $exp->payment_method)) }}</strong>@endif</div>
                    </div>

                    {{-- Amount Display --}}
                    <div style="background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:14px;margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:0.78rem;font-weight:800;color:#64748b;">Nominal Pengajuan:</span>
                        <span style="font-size:1.3rem;font-weight:900;color:#0f172a;letter-spacing:-0.02em;">Rp {{ number_format($exp->amount, 0, ',', '.') }}</span>
                    </div>

                    {{-- Attachment / Evidence Image Live Preview --}}
                    <div style="margin-bottom:1.25rem;">
                        <div style="font-size:0.75rem;font-weight:800;color:#475569;margin-bottom:0.4rem;display:flex;align-items:center;justify-content:space-between;">
                            <span>📎 Lampiran Bukti Nota:</span>
                            @if($evidenceUrl)
                                <a href="{{ $evidenceUrl }}" target="_blank" style="color:#0284c7;text-decoration:none;font-weight:800;font-size:0.7rem;">Buka Full Screen ↗</a>
                            @endif
                        </div>
                        @if($evidenceUrl)
                            @if($isPdf)
                                <a href="{{ $evidenceUrl }}" target="_blank" style="display:flex;align-items:center;gap:0.5rem;background:#f8fafc;border:1px dashed #cbd5e1;padding:0.75rem;border-radius:12px;text-decoration:none;color:#0f172a;font-size:0.8rem;font-weight:700;">
                                    <span style="font-size:1.5rem;">📄</span>
                                    <div>
                                        <div>Dokumen Bukti Nota (PDF)</div>
                                        <div style="font-size:0.7rem;color:#64748b;">Klik untuk melihat PDF di tab baru</div>
                                    </div>
                                </a>
                            @else
                                <div style="position:relative;width:100%;height:160px;border-radius:12px;overflow:hidden;border:1px solid #cbd5e1;background:#000;cursor:pointer;" @click.stop="lightboxImg = '{{ $evidenceUrl }}'">
                                    <img src="{{ $evidenceUrl }}" alt="Bukti Nota" style="width:100%;height:100%;object-fit:cover;opacity:0.9;transition:opacity 0.2s;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.9'">
                                    <div style="position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,0.75);backdrop-filter:blur(4px);color:white;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.7rem;font-weight:800;display:flex;align-items:center;gap:0.25rem;">
                                        🔍 Klik untuk Zoom
                                    </div>
                                </div>
                            @endif
                        @else
                            <div style="background:#f8fafc;border:1px dashed #cbd5e1;padding:0.85rem;border-radius:12px;text-align:center;color:#94a3b8;font-size:0.78rem;font-weight:700;">
                                🚫 Tidak melampirkan foto bukti nota
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div style="display:flex;flex-direction:column;gap:0.6rem;border-top:1px solid #f1f5f9;padding-top:1rem;">
                    <div style="display:flex;gap:0.5rem;">
                        <button type="button" wire:click="openDetailModal({{ $exp->id }})"
                            style="flex:1;background:#f8fafc;color:#334155;border:1px solid #cbd5e1;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.3rem;">
                            <svg style="width:0.85rem;height:0.85rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Detail Lengkap
                        </button>
                        <button type="button" wire:click="openRejectModal({{ $log->id }})"
                            style="flex:1;background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;padding:0.6rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.3rem;">
                            ✕ Tolak
                        </button>
                    </div>

                    @if($log->step_order > 1)
                        <button type="button" wire:click="openRollbackModal({{ $exp->id }}, null)"
                            style="width:100%;background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.55rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.4rem;transition:all 0.2s;">
                            ↩ Opsi Rollback (Mundur 1 Step / Ke Pengaju)
                        </button>
                    @endif

                    @if($isFinal)
                        {{-- Final Step / Payment Button --}}
                        <button wire:click="openPaymentModal({{ $log->id }})"
                            style="width:100%;background:#059669;color:#ffffff;border:none;padding:0.7rem;border-radius:10px;font-size:0.85rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.5rem;box-shadow:0 4px 12px rgba(5,150,105,0.25);">
                            💳 Bayar / Cairkan Dana (Paid)
                        </button>
                    @else
                        {{-- Regular Step Approval Button --}}
                        <button wire:click="processApprove({{ $log->id }})"
                            style="width:100%;background:#0f172a;color:#ffffff;border:none;padding:0.7rem;border-radius:10px;font-size:0.85rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:0.5rem;">
                            ✓ Setujui (ACC Step {{ $log->step_order }})
                        </button>
                    @endif
                </div>
            </div>
            @endif
        @empty
            <div style="grid-column:1/-1;background:white;border-radius:20px;border:1px solid #e2e8f0;padding:3.5rem;text-align:center;color:#94a3b8;font-style:italic;">
                Tidak ada pengajuan beban operasional yang sedang menunggu persetujuan Anda saat ini.
            </div>
        @endforelse

        {{-- LIGHTBOX OVERLAY UNTUK ZOOM BUKTI FOTO --}}
        <template x-if="lightboxImg">
            <div style="position:fixed;inset:0;z-index:999;background:rgba(15,23,42,0.85);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:1.5rem;" @click.self="lightboxImg = null">
                <div style="position:relative;max-width:90vw;max-height:90vh;">
                    <button @click="lightboxImg = null" style="position:absolute;top:-40px;right:0;background:none;border:none;color:white;font-size:2rem;cursor:pointer;font-weight:bold;">&times;</button>
                    <img :src="lightboxImg" style="max-width:90vw;max-height:85vh;border-radius:16px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);object-fit:contain;">
                </div>
            </div>
        </template>
    </div>
    @if($pendingLogs->hasPages())
        <div style="margin-top:1.5rem;">{{ $pendingLogs->links() }}</div>
    @endif

    {{-- FLOATING ACTION BAR FOR BATCH DECISIONS --}}
    @if(count($selectedLogIds) > 0)
        @php
            $totalSelectedAmount = $selectedLogs->sum(fn($l) => (float)($l->approvable?->amount ?? 0));
        @endphp
        <div style="position:fixed;bottom:1.5rem;left:50%;transform:translateX(-50%);z-index:45;background:#0f172a;color:white;padding:0.85rem 1.5rem;border-radius:20px;box-shadow:0 20px 40px rgba(15,23,42,0.35);display:flex;align-items:center;gap:1.5rem;border:1px solid #334155;max-width:90vw;flex-wrap:wrap;justify-content:space-between;animation:fadeInUp 0.3s ease;">
            <div style="display:flex;align-items:center;gap:1rem;">
                <div style="background:#1e293b;padding:0.4rem 0.85rem;border-radius:12px;border:1px solid #334155;display:flex;align-items:center;gap:0.4rem;">
                    <span style="font-size:1.1rem;">🎯</span>
                    <div>
                        <div style="font-size:0.85rem;font-weight:900;color:white;">{{ count($selectedLogIds) }} Item Terpilih</div>
                        <div style="font-size:0.72rem;color:#94a3b8;font-weight:700;">Total: <strong style="color:#10b981;">Rp {{ number_format($totalSelectedAmount, 0, ',', '.') }}</strong></div>
                    </div>
                </div>
                <button type="button" wire:click="$set('selectedLogIds', [])" style="background:transparent;border:none;color:#94a3b8;font-size:0.75rem;font-weight:800;cursor:pointer;text-decoration:underline;">
                    Batal Pilih
                </button>
            </div>

            <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                <button type="button" wire:click="openBatchRollbackModal"
                    style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.6rem 1.1rem;border-radius:12px;font-size:0.82rem;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:0.35rem;transition:all 0.2s;">
                    ↩ Rollback Terpilih ({{ count($selectedLogIds) }})
                </button>
                <button type="button" wire:click="openBatchRejectModal"
                    style="background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;padding:0.6rem 1.1rem;border-radius:12px;font-size:0.82rem;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:0.35rem;transition:all 0.2s;">
                    ✕ Tolak Terpilih ({{ count($selectedLogIds) }})
                </button>
                <button type="button" wire:click="openBatchApproveModal"
                    style="background:#10b981;color:white;border:none;padding:0.6rem 1.35rem;border-radius:12px;font-size:0.82rem;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:0.35rem;box-shadow:0 4px 14px rgba(16,185,129,0.3);transition:all 0.2s;">
                    ✓ Setujui Terpilih ({{ count($selectedLogIds) }})
                </button>
            </div>
        </div>
    @endif

    {{-- BATCH APPROVE MODAL WITH FULL REVIEW LIST & DETAIL BUTTONS --}}
    @if($showBatchApproveModal)
    <div style="position:fixed;inset:0;z-index:60;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showBatchApproveModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:760px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.35);max-height:90vh;overflow-y:auto;">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;">
                <div>
                    <h3 style="margin:0;font-size:1.2rem;font-weight:900;color:#0f172a;display:flex;align-items:center;gap:0.5rem;">
                        <span style="background:#ecfdf5;color:#059669;padding:0.25rem 0.6rem;border-radius:10px;font-size:0.9rem;">✓</span>
                        Review Persetujuan Massal (Batch Approval)
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;font-weight:600;">
                        Periksa kembali daftar <strong>{{ count($selectedLogIds) }}</strong> permohonan beban berikut sebelum menyetujui sekaligus.
                    </p>
                </div>
                <button type="button" wire:click="$set('showBatchApproveModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            {{-- Summary Stats Bar --}}
            <div style="background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);border:1px solid #e2e8f0;padding:1rem 1.25rem;border-radius:16px;margin-bottom:1.25rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <div>
                    <div style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;">Jumlah Item Terpilih:</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#0f172a;">{{ count($selectedLogs) }} Pengajuan Beban</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;">Total Akumulasi Nominal:</div>
                    <div style="font-size:1.35rem;font-weight:900;color:#059669;">Rp {{ number_format($selectedLogs->sum(fn($l) => (float)($l->approvable?->amount ?? 0)), 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Detailed Table of Selected Expenses --}}
            <div style="border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;margin-bottom:1.25rem;">
                <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">No</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Pengaju & Cabang</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Deskripsi & Kategori</th>
                            <th style="padding:0.75rem 0.9rem;text-align:right;font-weight:800;color:#64748b;">Nominal</th>
                            <th style="padding:0.75rem 0.9rem;text-align:center;font-weight:800;color:#64748b;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selectedLogs as $idx => $sLog)
                            @php
                                $sExp = $sLog->approvable;
                            @endphp
                            @if($sExp)
                            <tr style="border-bottom:1px solid #f1f5f9;background:white;">
                                <td style="padding:0.75rem 0.9rem;font-weight:800;color:#64748b;">{{ $idx + 1 }}.</td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <strong style="color:#0f172a;display:block;">{{ $sExp->employee?->user?->name ?? 'Karyawan' }}</strong>
                                    <span style="font-size:0.7rem;color:#0284c7;font-weight:700;">📍 {{ $sExp->outlet?->name ?? 'Global' }}</span>
                                </td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <div style="font-weight:800;color:#0f172a;">{{ $sExp->description ?: 'Beban Operasional' }}</div>
                                    <div style="display:flex;gap:0.3rem;margin-top:0.2rem;flex-wrap:wrap;">
                                        @if($sExp->category_name && $sExp->category_name !== '-')
                                            <span style="font-size:0.65rem;background:#e0f2fe;color:#0369a1;padding:0.1rem 0.35rem;border-radius:4px;font-weight:800;">
                                                {{ $sExp->category_name }}
                                            </span>
                                        @endif
                                        @if($sExp->brand_name && $sExp->brand_name !== '-')
                                            <span style="font-size:0.65rem;background:#f1f5f9;color:#475569;padding:0.1rem 0.35rem;border-radius:4px;font-weight:700;">
                                                {{ $sExp->brand_name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:right;font-weight:900;color:#0f172a;">
                                    Rp {{ number_format($sExp->amount, 0, ',', '.') }}
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:center;">
                                    <button type="button" wire:click="openDetailModal({{ $sExp->id }})"
                                        style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.25rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.2rem;">
                                        👁️ Detail
                                    </button>
                                </td>
                            </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" style="padding:2rem;text-align:center;color:#94a3b8;">Tidak ada data terpilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Notice Warning --}}
            <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:0.85rem 1rem;border-radius:12px;color:#1e40af;font-size:0.78rem;font-weight:700;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.5rem;">
                <span style="font-size:1.1rem;">💡</span>
                <span>Seluruh keputusan persetujuan akan dicatat secara mendalam di Riwayat Audit Log sistem.</span>
            </div>

            {{-- Actions --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" wire:click="$set('showBatchApproveModal',false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.65rem 1.25rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="executeBatchApprove" wire:loading.attr="disabled"
                    style="background:#059669;color:white;border:none;padding:0.65rem 1.6rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px rgba(5,150,105,0.3);display:inline-flex;align-items:center;gap:0.4rem;">
                    ✓ Setujui Semua Terpilih ({{ count($selectedLogIds) }})
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- BATCH REJECT MODAL WITH FULL REVIEW LIST & MANDATORY NOTES --}}
    @if($showBatchRejectModal)
    <div style="position:fixed;inset:0;z-index:60;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showBatchRejectModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:760px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.35);max-height:90vh;overflow-y:auto;">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;">
                <div>
                    <h3 style="margin:0;font-size:1.2rem;font-weight:900;color:#991b1b;display:flex;align-items:center;gap:0.5rem;">
                        <span style="background:#fef2f2;color:#ef4444;padding:0.25rem 0.6rem;border-radius:10px;font-size:0.9rem;">✕</span>
                        Review Penolakan Massal (Batch Rejection)
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;font-weight:600;">
                        Konfirmasi penolakan untuk <strong>{{ count($selectedLogIds) }}</strong> pengajuan beban terpilih.
                    </p>
                </div>
                <button type="button" wire:click="$set('showBatchRejectModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            {{-- Summary Stats Bar --}}
            <div style="background:#fef2f2;border:1px solid #fca5a5;padding:1rem 1.25rem;border-radius:16px;margin-bottom:1.25rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <div>
                    <div style="font-size:0.72rem;font-weight:800;color:#991b1b;text-transform:uppercase;">Jumlah Item Ditolak:</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#7f1d1d;">{{ count($selectedLogs) }} Pengajuan Beban</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.72rem;font-weight:800;color:#991b1b;text-transform:uppercase;">Total Nominal Dibatalkan:</div>
                    <div style="font-size:1.35rem;font-weight:900;color:#991b1b;">Rp {{ number_format($selectedLogs->sum(fn($l) => (float)($l->approvable?->amount ?? 0)), 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Detailed Table of Selected Expenses --}}
            <div style="border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;margin-bottom:1.25rem;">
                <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">No</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Pengaju & Cabang</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Deskripsi & Kategori</th>
                            <th style="padding:0.75rem 0.9rem;text-align:right;font-weight:800;color:#64748b;">Nominal</th>
                            <th style="padding:0.75rem 0.9rem;text-align:center;font-weight:800;color:#64748b;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selectedLogs as $idx => $sLog)
                            @php
                                $sExp = $sLog->approvable;
                            @endphp
                            @if($sExp)
                            <tr style="border-bottom:1px solid #f1f5f9;background:white;">
                                <td style="padding:0.75rem 0.9rem;font-weight:800;color:#64748b;">{{ $idx + 1 }}.</td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <strong style="color:#0f172a;display:block;">{{ $sExp->employee?->user?->name ?? 'Karyawan' }}</strong>
                                    <span style="font-size:0.7rem;color:#0284c7;font-weight:700;">📍 {{ $sExp->outlet?->name ?? 'Global' }}</span>
                                </td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <div style="font-weight:800;color:#0f172a;">{{ $sExp->description ?: 'Beban Operasional' }}</div>
                                    <div style="display:flex;gap:0.3rem;margin-top:0.2rem;flex-wrap:wrap;">
                                        @if($sExp->category_name && $sExp->category_name !== '-')
                                            <span style="font-size:0.65rem;background:#e0f2fe;color:#0369a1;padding:0.1rem 0.35rem;border-radius:4px;font-weight:800;">
                                                {{ $sExp->category_name }}
                                            </span>
                                        @endif
                                        @if($sExp->brand_name && $sExp->brand_name !== '-')
                                            <span style="font-size:0.65rem;background:#f1f5f9;color:#475569;padding:0.1rem 0.35rem;border-radius:4px;font-weight:700;">
                                                {{ $sExp->brand_name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:right;font-weight:900;color:#0f172a;">
                                    Rp {{ number_format($sExp->amount, 0, ',', '.') }}
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:center;">
                                    <button type="button" wire:click="openDetailModal({{ $sExp->id }})"
                                        style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.25rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.2rem;">
                                        👁️ Detail
                                    </button>
                                </td>
                            </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" style="padding:2rem;text-align:center;color:#94a3b8;">Tidak ada data terpilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Alasan Penolakan Bersama --}}
            <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:1rem;border-radius:16px;margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.75rem;font-weight:900;color:#991b1b;margin-bottom:0.35rem;">
                    Alasan Penolakan Bersama (Akan dikirimkan ke seluruh pengaju di atas)
                </label>
                <textarea wire:model="batchRejectNotes" placeholder="Tuliskan catatan/alasan penolakan..." rows="3"
                    style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.65rem 0.9rem;border-radius:10px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;"></textarea>
            </div>

            {{-- Actions --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" wire:click="$set('showBatchRejectModal',false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.65rem 1.25rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="executeBatchReject" wire:loading.attr="disabled"
                    style="background:#ef4444;color:white;border:none;padding:0.65rem 1.6rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px rgba(239,68,68,0.3);display:inline-flex;align-items:center;gap:0.4rem;">
                    ✕ Tolak Semua Terpilih ({{ count($selectedLogIds) }})
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- BATCH ROLLBACK MODAL (MULTI ROLLBACK) --}}
    @if($showBatchRollbackModal)
    <div style="position:fixed;inset:0;z-index:60;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showBatchRollbackModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:760px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.35);max-height:90vh;overflow-y:auto;animation:fadeIn 0.2s ease-out;">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;">
                <div>
                    <h3 style="margin:0;font-size:1.2rem;font-weight:900;color:#0f172a;display:flex;align-items:center;gap:0.5rem;">
                        <span style="background:#fffbeb;color:#b45309;padding:0.25rem 0.6rem;border-radius:10px;font-size:0.9rem;">↩</span>
                        Review Rollback Massal (Batch Rollback)
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;font-weight:600;">
                        Konfirmasi pengembalian status (rollback) untuk <strong>{{ count($selectedLogIds) }}</strong> pengajuan beban terpilih.
                    </p>
                </div>
                <button type="button" wire:click="$set('showBatchRollbackModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            {{-- Summary Stats Bar --}}
            <div style="background:#fffbeb;border:1px solid #fde68a;padding:1rem 1.25rem;border-radius:16px;margin-bottom:1.25rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
                <div>
                    <div style="font-size:0.72rem;font-weight:800;color:#92400e;text-transform:uppercase;">Jumlah Item Di-Rollback:</div>
                    <div style="font-size:1.15rem;font-weight:900;color:#78350f;">{{ count($selectedLogs) }} Pengajuan Beban</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.72rem;font-weight:800;color:#92400e;text-transform:uppercase;">Total Akumulasi Nominal:</div>
                    <div style="font-size:1.35rem;font-weight:900;color:#b45309;">Rp {{ number_format($selectedLogs->sum(fn($l) => (float)($l->approvable?->amount ?? 0)), 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Detailed Table of Selected Expenses --}}
            <div style="border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;margin-bottom:1.25rem;">
                <table style="width:100%;border-collapse:collapse;font-size:0.78rem;">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">No</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Pengaju & Cabang</th>
                            <th style="padding:0.75rem 0.9rem;text-align:left;font-weight:800;color:#64748b;">Deskripsi & Kategori</th>
                            <th style="padding:0.75rem 0.9rem;text-align:right;font-weight:800;color:#64748b;">Nominal</th>
                            <th style="padding:0.75rem 0.9rem;text-align:center;font-weight:800;color:#64748b;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selectedLogs as $idx => $sLog)
                            @php
                                $sExp = $sLog->approvable;
                            @endphp
                            @if($sExp)
                            <tr style="border-bottom:1px solid #f1f5f9;background:white;">
                                <td style="padding:0.75rem 0.9rem;font-weight:800;color:#64748b;">{{ $idx + 1 }}.</td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <strong style="color:#0f172a;display:block;">{{ $sExp->employee?->user?->name ?? 'Karyawan' }}</strong>
                                    <span style="font-size:0.7rem;color:#0284c7;font-weight:700;">📍 {{ $sExp->outlet?->name ?? 'Global' }}</span>
                                </td>
                                <td style="padding:0.75rem 0.9rem;">
                                    <div style="font-weight:800;color:#0f172a;">{{ $sExp->description ?: 'Beban Operasional' }}</div>
                                    <div style="display:flex;gap:0.3rem;margin-top:0.2rem;flex-wrap:wrap;">
                                        @if($sExp->category_name && $sExp->category_name !== '-')
                                            <span style="font-size:0.65rem;background:#e0f2fe;color:#0369a1;padding:0.1rem 0.35rem;border-radius:4px;font-weight:800;">
                                                {{ $sExp->category_name }}
                                            </span>
                                        @endif
                                        @if($sExp->brand_name && $sExp->brand_name !== '-')
                                            <span style="font-size:0.65rem;background:#f1f5f9;color:#475569;padding:0.1rem 0.35rem;border-radius:4px;font-weight:700;">
                                                {{ $sExp->brand_name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:right;font-weight:900;color:#0f172a;">
                                    Rp {{ number_format($sExp->amount, 0, ',', '.') }}
                                </td>
                                <td style="padding:0.75rem 0.9rem;text-align:center;">
                                    <button type="button" wire:click="openDetailModal({{ $sExp->id }})"
                                        style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.25rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.2rem;">
                                        👁️ Detail
                                    </button>
                                </td>
                            </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" style="padding:2rem;text-align:center;color:#94a3b8;">Tidak ada data terpilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pilihan Tipe Rollback Massal --}}
            <div style="display:flex;flex-direction:column;gap:0.85rem;margin-bottom:1.25rem;">
                {{-- Opsi 1: Mundur 1 Step --}}
                <label style="display:flex;align-items:flex-start;gap:0.75rem;padding:1rem;border-radius:14px;border:2px solid {{ $batchRollbackType === 'one_step' ? '#0284c7' : '#e2e8f0' }};background:{{ $batchRollbackType === 'one_step' ? '#f0f9ff' : 'white' }};cursor:pointer;transition:all 0.2s;">
                    <input type="radio" wire:model.live="batchRollbackType" value="one_step" style="margin-top:0.25rem;accent-color:#0284c7;cursor:pointer;">
                    <div>
                        <div style="font-weight:900;color:#0f172a;font-size:0.88rem;">↩ Rollback Mundur 1 Step</div>
                        <div style="font-size:0.76rem;color:#475569;font-weight:600;margin-top:0.2rem;line-height:1.4;">
                            Membatalkan keputusan persetujuan terakhir dan mengembalikan seluruh item terpilih ke antrean approval tahap sebelumnya.
                        </div>
                    </div>
                </label>

                {{-- Opsi 2: Rollback Penuh ke Pengaju / Reset Step 1 --}}
                <label style="display:flex;align-items:flex-start;gap:0.75rem;padding:1rem;border-radius:14px;border:2px solid {{ $batchRollbackType === 'to_creator' ? '#ef4444' : '#e2e8f0' }};background:{{ $batchRollbackType === 'to_creator' ? '#fef2f2' : 'white' }};cursor:pointer;transition:all 0.2s;">
                    <input type="radio" wire:model.live="batchRollbackType" value="to_creator" style="margin-top:0.25rem;accent-color:#ef4444;cursor:pointer;">
                    <div>
                        <div style="font-weight:900;color:#991b1b;font-size:0.88rem;">⏮️ Rollback Penuh ke Pengaju (Reset ke Step 1)</div>
                        <div style="font-size:0.76rem;color:#7f1d1d;font-weight:600;margin-top:0.2rem;line-height:1.4;">
                            Mereset seluruh persetujuan yang sudah ada dan mengembalikan seluruh nota terpilih langsung ke tahap paling awal (Step 1 / Pengaju) agar dapat diperbaiki.
                        </div>
                    </div>
                </label>
            </div>

            {{-- Alasan Rollback Bersama --}}
            <div style="background:#f8fafc;border:1px solid #cbd5e1;padding:1rem;border-radius:16px;margin-bottom:1.25rem;">
                <label style="display:block;font-size:0.75rem;font-weight:900;color:#334155;margin-bottom:0.35rem;">
                    Alasan / Catatan Rollback Bersama (Opsional)
                </label>
                <textarea wire:model="batchRollbackReason" placeholder="Tuliskan catatan alasan rollback massal..." rows="2"
                    style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.65rem 0.9rem;border-radius:10px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;"></textarea>
            </div>

            {{-- Actions --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" wire:click="$set('showBatchRollbackModal',false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.65rem 1.25rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="executeBatchRollback" wire:loading.attr="disabled"
                    style="background:{{ $batchRollbackType === 'to_creator' ? '#ef4444' : '#0284c7' }};color:white;border:none;padding:0.65rem 1.6rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px {{ $batchRollbackType === 'to_creator' ? 'rgba(239,68,68,0.3)' : 'rgba(2,132,199,0.3)' }};display:inline-flex;align-items:center;gap:0.4rem;">
                    {{ $batchRollbackType === 'to_creator' ? '⏮️ Rollback Semua ke Pengaju' : '↩ Rollback Semua 1 Step' }} ({{ count($selectedLogIds) }})
                </button>
            </div>
        </div>
    </div>
    @endif
    @else
    {{-- History Table --}}
    <div style="background:white;border-radius:20px;border:1px solid #e2e8f0;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.02);">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
                <thead>
                    <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                        <th style="padding:0.85rem 1.25rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Tanggal</th>
                        <th style="padding:0.85rem 1.25rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Deskripsi Beban</th>
                        <th style="padding:0.85rem 1.25rem;text-align:left;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Step & Fungsi</th>
                        <th style="padding:0.85rem 1.25rem;text-align:right;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Nominal</th>
                        <th style="padding:0.85rem 1.25rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Status / Keputusan</th>
                        <th style="padding:0.85rem 1.25rem;text-align:center;font-weight:800;color:#64748b;font-size:0.72rem;text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($historyLogs as $log)
                        @php
                            $exp = $log->approvable;
                            $isPaid = ($exp?->status === 'paid') || ($log->step?->is_final_step && $log->status === 'approved');
                        @endphp
                        @if($exp)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:0.85rem 1.25rem;font-weight:700;color:#475569;">
                                {{ \Carbon\Carbon::parse($log->action_at ?? $log->created_at)->format('d M Y H:i') }}
                            </td>
                            <td style="padding:0.85rem 1.25rem;font-weight:800;color:#0f172a;">
                                {{ $exp->description ?: 'Beban Operasional' }}
                                <div style="display:flex;gap:0.35rem;margin-top:0.25rem;flex-wrap:wrap;">
                                    @if($exp->category_name && $exp->category_name !== '-')
                                        <span style="font-size:0.68rem;background:#e0f2fe;color:#0369a1;padding:0.1rem 0.4rem;border-radius:4px;font-weight:800;">
                                            {{ $exp->category_name }}
                                        </span>
                                    @endif
                                    @if($exp->brand_name && $exp->brand_name !== '-')
                                        <span style="font-size:0.68rem;background:#f1f5f9;color:#475569;padding:0.1rem 0.4rem;border-radius:4px;font-weight:700;">
                                            {{ $exp->brand_name }}
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size:0.72rem;color:#64748b;font-weight:600;margin-top:0.2rem;">Pengaju: {{ $exp->employee?->user?->name ?? 'Karyawan' }}</div>
                            </td>
                            <td style="padding:0.85rem 1.25rem;font-weight:700;color:#0369a1;">
                                Step {{ $log->step_order }}
                                @if($log->step?->step_label)<div style="font-size:0.7rem;color:#64748b;">{{ $log->step->step_label }}</div>@endif
                            </td>
                            <td style="padding:0.85rem 1.25rem;text-align:right;font-weight:900;color:#0f172a;">
                                Rp {{ number_format($exp->amount, 0, ',', '.') }}
                            </td>
                            <td style="padding:0.85rem 1.25rem;text-align:center;">
                                @if($isPaid)
                                    <span style="background:#ecfdf5;color:#047857;padding:0.25rem 0.65rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #a7f3d0;">
                                        PAID (CAIR)
                                    </span>
                                @elseif($log->status === 'approved')
                                    <span style="background:#e0f2fe;color:#0369a1;padding:0.25rem 0.65rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #bae6fd;">
                                        APPROVED (STEP {{ $log->step_order }})
                                    </span>
                                @else
                                    <span style="background:#fef2f2;color:#991b1b;padding:0.25rem 0.65rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #fca5a5;">
                                        REJECTED
                                    </span>
                                @endif
                            </td>
                            <td style="padding:0.85rem 1.25rem;text-align:center;">
                                <div style="display:flex;gap:0.4rem;justify-content:center;">
                                    <button type="button" wire:click="openDetailModal({{ $exp->id }})"
                                        style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.3rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;cursor:pointer;">
                                        Detail
                                    </button>
                                    @if(in_array($log->status, ['approved', 'rejected']))
                                        <button wire:click="openRollbackModal({{ $exp->id }}, {{ $log->id }})"
                                            style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.3rem 0.6rem;border-radius:6px;font-size:0.72rem;font-weight:800;cursor:pointer;">
                                            ↩ Rollback
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" style="padding:3.5rem;text-align:center;color:#94a3b8;font-style:italic;">Belum ada riwayat persetujuan beban.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($historyLogs->hasPages())
            <div style="padding:1rem 1.25rem;border-top:1px solid #f1f5f9;">{{ $historyLogs->links() }}</div>
        @endif
    </div>
    @endif

    {{-- Reject Modal --}}
    @if($showRejectModal)
    <div style="position:fixed;inset:0;z-index:50;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showRejectModal',false)">
        <div style="background:white;border-radius:20px;width:100%;max-width:450px;padding:1.5rem;box-shadow:0 25px 60px rgba(0,0,0,0.3);">
            <h3 style="margin:0 0 0.5rem;font-size:1.1rem;font-weight:900;color:#991b1b;">Tolak Permohonan Beban</h3>
            <p style="margin:0 0 1rem;font-size:0.82rem;color:#64748b;">Masukkan alasan penolakan untuk pengaju beban ini:</p>

            <textarea wire:model="rejectNotes" rows="3" placeholder="Tulis alasan penolakan..."
                style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.65rem 0.9rem;border-radius:10px;font-size:0.85rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;margin-bottom:1.25rem;"></textarea>

            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button wire:click="$set('showRejectModal',false)" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:0.6rem 1.1rem;border-radius:10px;font-weight:800;font-size:0.82rem;cursor:pointer;">Batal</button>
                <button wire:click="confirmReject" style="background:#ef4444;color:#fff;border:none;padding:0.6rem 1.25rem;border-radius:10px;font-weight:900;font-size:0.82rem;cursor:pointer;">Konfirmasi Tolak</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Original Payment Modal --}}
    @if($showPaymentModal)
    <div style="position:fixed;inset:0;z-index:60;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;"
        x-data="{
            compressAndUpload(event) {
                const file = event.target.files[0];
                if (!file) return;

                if (!file.type.startsWith('image/')) {
                    @this.upload('paymentProof', file);
                    return;
                }

                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = (e) => {
                    const img = new Image();
                    img.src = e.target.result;
                    img.onload = () => {
                        const MAX_WIDTH = 1200;
                        const MAX_HEIGHT = 1200;
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > MAX_WIDTH) {
                                height *= MAX_WIDTH / width;
                                width = MAX_WIDTH;
                            }
                        } else {
                            if (height > MAX_HEIGHT) {
                                width *= MAX_HEIGHT / height;
                                height = MAX_HEIGHT;
                            }
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob((blob) => {
                            if (!blob) {
                                @this.upload('paymentProof', file);
                                return;
                            }
                            const compressedFile = new File([blob], file.name || 'payment_proof.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            @this.upload('paymentProof', compressedFile);
                            event.target.value = '';
                        }, 'image/jpeg', 0.80);
                    };
                };
            }
        }">
        <div style="background:white;border-radius:24px;width:100%;max-width:480px;padding:1.5rem;box-shadow:0 25px 60px rgba(0,0,0,0.3);max-height:90vh;overflow-y:auto;">
            {{-- Modal Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.75rem;">
                <div>
                    <h3 style="margin:0;font-size:1.1rem;font-weight:900;color:#0f172a;">Proses Pembayaran & Pencairan Dana</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;font-weight:600;">Selesaikan alur verifikasi & bukti pencairan kas.</p>
                </div>
                <button wire:click="$set('showPaymentModal', false)" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            @if($paymentStep === 1)
                {{-- Step 1: Select Payment Method --}}
                <div style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1.5rem;">
                    <label style="font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;letter-spacing:0.04em;">Pilih Metode / Sumber Pembayaran:</label>

                    <button type="button" wire:click="selectPaymentMethod('kas_beban')"
                        style="text-align:left;padding:0.85rem 1rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:14px;font-weight:800;font-size:0.85rem;color:#0f172a;cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
                        <span>💵 Kas Beban Perusahaan</span>
                        <span style="font-size:0.8rem;color:#94a3b8;">→</span>
                    </button>

                    @foreach(['bca' => 'Kas Bank BCA', 'mandiri' => 'Kas Bank Mandiri', 'bni' => 'Kas Bank BNI'] as $key => $label)
                        <button type="button" wire:click="selectPaymentMethod('{{ $key }}')"
                            style="text-align:left;padding:0.85rem 1rem;background:#f8fafc;border:1px solid #cbd5e1;border-radius:14px;font-weight:800;font-size:0.85rem;color:#0f172a;cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
                            <span>🏦 {{ $label }}</span>
                            <span style="font-size:0.8rem;color:#94a3b8;">→</span>
                        </button>
                    @endforeach
                </div>
            @else
                {{-- Step 2: Form & Verification --}}
                <div style="display:flex;flex-direction:column;gap:1.25rem;margin-bottom:1.5rem;">
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:0.75rem 1rem;border-radius:12px;display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;">Metode Dipilih:</div>
                            <div style="font-weight:900;font-size:0.85rem;color:#0f172a;">
                                {{ $paymentMethod === 'kas_beban' ? 'Kas Beban Perusahaan' : 'Kas Bank ' . strtoupper($paymentMethod) }}
                            </div>
                        </div>
                        <button type="button" wire:click="$set('paymentStep', 1)" style="background:white;border:1px solid #cbd5e1;padding:0.3rem 0.6rem;border-radius:8px;font-size:0.72rem;font-weight:800;color:#0284c7;cursor:pointer;">
                            Ubah
                        </button>
                    </div>

                    @if($paymentMethod === 'kas_beban')
                        {{-- Kas Beban WA Step 1 --}}
                        <div style="border:1px solid {{ $waKirimSent ? '#a7f3d0' : '#cbd5e1' }};background:{{ $waKirimSent ? '#ecfdf5' : '#ffffff' }};padding:0.85rem;border-radius:14px;">
                            <div style="font-size:0.78rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                                <span style="background:{{ $waKirimSent ? '#059669' : '#64748b' }};color:white;width:1.25rem;height:1.25rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:900;">1</span>
                                Kirim WA ke Admin Saldo
                            </div>
                            <div style="display:flex;gap:0.5rem;padding-left:1.6rem;">
                                <a href="{{ $paymentExpense ? $paymentExpense->whatsapp_kirim_url : '#' }}" target="_blank"
                                     style="background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;padding:0.4rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:0.3rem;">
                                     📲 Buka WhatsApp
                                </a>
                                @if(!$waKirimSent)
                                    <button type="button" wire:click="confirmWaKirim" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.4rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                        Sudah Kirim
                                    </button>
                                @else
                                    <span style="font-size:0.75rem;font-weight:900;color:#059669;display:flex;align-items:center;gap:0.2rem;">✓ Terkonfirmasi</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Bukti & Catatan --}}
                    <div style="border:1px solid {{ ($paymentProof || $paymentNotes) ? '#a7f3d0' : '#cbd5e1' }};background:{{ ($paymentProof || $paymentNotes) ? '#ecfdf5' : '#ffffff' }};padding:0.85rem;border-radius:14px;">
                        <div style="font-size:0.78rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                            <span style="background:{{ ($paymentProof || $paymentNotes) ? '#059669' : '#64748b' }};color:white;width:1.25rem;height:1.25rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:900;">
                                {{ $paymentMethod === 'kas_beban' ? '2' : '1' }}
                            </span>
                            Lampirkan Bukti & Catatan
                        </div>

                        <div style="padding-left:1.6rem;display:flex;flex-direction:column;gap:0.75rem;">
                            <div>
                                <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.3rem;">Bukti Gambar / PDF (Opsional)</label>

                                @if($paymentProof)
                                    <div style="position:relative;width:6rem;height:6rem;border-radius:10px;border:1px solid #cbd5e1;overflow:hidden;margin-bottom:0.4rem;background:#f8fafc;display:flex;align-items:center;justify-content:center;">
                                        @if(in_array(strtolower($paymentProof->getClientOriginalExtension()), ['jpg','jpeg','png','webp']))
                                            <img src="{{ $paymentProof->temporaryUrl() }}" style="width:100%;height:100%;object-fit:cover;">
                                        @else
                                            <span style="font-size:0.7rem;font-weight:800;color:#ef4444;">PDF Berkas</span>
                                        @endif
                                        <button type="button" wire:click="$set('paymentProof', null)" style="position:absolute;top:2px;right:2px;background:#ef4444;color:white;border:none;border-radius:50%;width:1.25rem;height:1.25rem;cursor:pointer;font-weight:900;font-size:0.7rem;">×</button>
                                    </div>
                                @endif

                                <div style="display:flex;align-items:center;gap:0.5rem;">
                                    <label for="paymentProofFile" style="background:#0284c7;color:white;padding:0.4rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;display:inline-block;">
                                        📎 {{ $paymentProof ? 'Ubah File' : 'Pilih File Bukti' }}
                                    </label>
                                    <input id="paymentProofFile" type="file" @change="compressAndUpload" style="display:none;" accept="image/*,application/pdf">
                                    <div wire:loading wire:target="paymentProof" style="font-size:0.72rem;color:#0284c7;font-weight:800;">Mengunggah...</div>
                                </div>
                            </div>

                            <div>
                                <label style="display:block;font-size:0.68rem;font-weight:800;color:#64748b;margin-bottom:0.3rem;">Catatan Pembayaran (Wajib)</label>
                                <textarea wire:model.live="paymentNotes" placeholder="Contoh: Selesai di-transfer via M-Banking / Kasir..." rows="2"
                                    style="width:100%;background:#f8fafc;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:8px;font-size:0.78rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;font-family:inherit;"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- WA Konfirmasi Karyawan --}}
                    <div style="border:1px solid {{ $waKonfirmasiSent ? '#a7f3d0' : '#cbd5e1' }};background:{{ $waKonfirmasiSent ? '#ecfdf5' : '#ffffff' }};padding:0.85rem;border-radius:14px;">
                        <div style="font-size:0.78rem;font-weight:800;color:#0f172a;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.4rem;">
                            <span style="background:{{ $waKonfirmasiSent ? '#059669' : '#64748b' }};color:white;width:1.25rem;height:1.25rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:900;">
                                {{ $paymentMethod === 'kas_beban' ? '3' : '2' }}
                            </span>
                            Kirim WA Konfirmasi ke Karyawan
                        </div>
                        <div style="display:flex;gap:0.5rem;padding-left:1.6rem;">
                            <a href="{{ $paymentExpense ? $paymentExpense->whatsapp_konfirmasi_url : '#' }}" target="_blank"
                                style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;padding:0.4rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:0.3rem;">
                                📲 Buka WA Konfirmasi
                            </a>
                            @if(!$waKonfirmasiSent)
                                <button type="button" wire:click="confirmWaKonfirmasi" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;padding:0.4rem 0.75rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;">
                                    Sudah Kirim
                                </button>
                            @else
                                <span style="font-size:0.75rem;font-weight:900;color:#059669;display:flex;align-items:center;gap:0.2rem;">✓ Terkonfirmasi</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @error('paymentProof') 
                <span style="font-size:0.75rem;color:#ef4444;font-weight:800;display:block;margin-bottom:0.5rem;">{{ $message }}</span> 
            @enderror
            @error('paymentNotes') 
                <span style="font-size:0.75rem;color:#ef4444;font-weight:800;display:block;margin-bottom:0.5rem;">{{ $message }}</span> 
            @enderror

            {{-- Footer Buttons --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;border-top:1px solid #f1f5f9;padding-top:1rem;">
                <button type="button" wire:click="$set('showPaymentModal', false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.6rem 1.1rem;border-radius:10px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                @if($paymentStep === 2)
                    @php
                        $waCondition = ($paymentMethod === 'kas_beban' ? ($waKirimSent && $waKonfirmasiSent) : $waKonfirmasiSent);
                        $hasFileOrNotes = ($paymentProof || $existingPaymentProof || !empty(trim($paymentNotes)));
                        $canSubmit = $waCondition && $hasFileOrNotes;
                    @endphp
                    <button type="button" wire:click="submitPayment" wire:loading.attr="disabled"
                        style="padding:0.6rem 1.35rem;border-radius:10px;font-weight:900;font-size:0.82rem;cursor:pointer;border:none;{{ $canSubmit ? 'background:#059669;color:white;box-shadow:0 4px 12px rgba(5,150,105,0.25);' : 'background:#cbd5e1;color:#94a3b8;cursor:not-allowed;' }}"
                        @if(!$canSubmit) disabled @endif>
                        Simpan & Kirim (Selesai)
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- RICH COMPREHENSIVE DETAIL MODAL --}}
    @if($showDetailModal)
    <div style="position:fixed;inset:0;z-index:60;background:rgba(15,23,42,0.55);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showDetailModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:700px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.3);max-height:90vh;overflow-y:auto;">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:0.85rem;">
                <div>
                    <h3 style="margin:0;font-size:1.2rem;font-weight:900;color:#0f172a;">Detail Permohonan Beban & Pencairan</h3>
                    <p style="margin:0.2rem 0 0;font-size:0.78rem;color:#64748b;font-weight:600;">Informasi komprehensif nota pengajuan, verifikasi, dan status pencairan.</p>
                </div>
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    @if(!$isEditMode)
                        <button type="button" wire:click="setEditMode(true)" style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;padding:0.45rem 0.85rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:0.3rem;">
                            ✏️ Edit / Revisi Data
                        </button>
                    @else
                        <button type="button" wire:click="setEditMode(false)" style="background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;padding:0.45rem 0.85rem;border-radius:10px;font-size:0.78rem;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:0.3rem;">
                            ✕ Batal Edit
                        </button>
                    @endif
                    <button type="button" wire:click="$set('showDetailModal',false)" style="background:#f1f5f9;border:none;width:2.2rem;height:2.2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
                </div>
            </div>

            @if($detailExpense)

            @if($isEditMode)
                {{-- EDIT / REVISION FORM --}}
                <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:18px;padding:1.25rem;margin-bottom:1rem;">
                    <div style="font-size:0.95rem;font-weight:900;color:#0f172a;margin-bottom:0.25rem;display:flex;align-items:center;gap:0.4rem;">
                        ✏️ Form Revisi Data Pengajuan Beban
                    </div>
                    <p style="font-size:0.75rem;color:#64748b;margin:0 0 1rem;">Lakukan penyesuaian isian data jika ada kesalahan. Seluruh perubahan akan dicatat secara mendalam di Riwayat Audit Log.</p>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.85rem;font-size:0.8rem;">
                        {{-- Deskripsi --}}
                        <div style="grid-column:span 2;">
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Deskripsi Beban</label>
                            <input type="text" wire:model="editDescription" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.82rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>

                        {{-- Nominal --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Nominal Beban (Rp)</label>
                            <input type="number" wire:model="editAmount" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>

                        {{-- Tanggal --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Tanggal Beban</label>
                            <input type="date" wire:model="editDate" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.82rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>

                        {{-- Cabang Pengukuhan --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Cabang Pengukuhan</label>
                            <select wire:model="editOutletId" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                <option value="">Global / Tanpa Cabang</option>
                                @foreach($outlets as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Kategori Beban --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Kategori Beban</label>
                            <select wire:model="editCategoryId" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                <option value="">Pilih Kategori</option>
                                @if($editCategoryId && !$categories->pluck('code')->contains($editCategoryId))
                                    <option value="{{ $editCategoryId }}" selected>{{ $editCategoryId }}</option>
                                @endif
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->code }}">{{ $cat->code }} - {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Merek (Brand) --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Merek (Brand)</label>
                            <select wire:model="editBrandCode" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                <option value="">Tanpa Brand</option>
                                @if($editBrandCode && !$brands->pluck('code')->contains($editBrandCode))
                                    <option value="{{ $editBrandCode }}" selected>{{ $editBrandCode }}</option>
                                @endif
                                @foreach($brands as $br)
                                    <option value="{{ $br->code }}">{{ $br->code }} - {{ $br->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Cost Center --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Cost Center</label>
                            <input type="text" wire:model="editCostCenter" placeholder="Contoh: MARKETING / OPERASIONAL..." style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>

                        {{-- Metode Pembayaran --}}
                        <div>
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Metode Pembayaran</label>
                            <select wire:model="editPaymentMethod" style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:700;color:#0f172a;outline:none;box-sizing:border-box;">
                                <option value="">Pilih Metode</option>
                                @if($editPaymentMethod && !in_array($editPaymentMethod, ['kas_beban', 'bca', 'mandiri', 'bni']))
                                    <option value="{{ $editPaymentMethod }}" selected>{{ strtoupper(str_replace('_', ' ', $editPaymentMethod)) }}</option>
                                @endif
                                <option value="kas_beban">Kas Beban Perusahaan</option>
                                <option value="bca">Kas Bank BCA</option>
                                <option value="mandiri">Kas Bank Mandiri</option>
                                <option value="bni">Kas Bank BNI</option>
                            </select>
                        </div>

                        {{-- No Transaksi IPOS --}}
                        <div style="grid-column:span 2;">
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">No. Transaksi IPOS</label>
                            <input type="text" wire:model="editIposNo" placeholder="No. IPOS..." style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.5rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
                        </div>

                        {{-- Unggah Foto Nota Baru --}}
                        <div style="grid-column:span 2;">
                            <label style="display:block;font-size:0.7rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Foto Bukti Nota Baru (Opsional, upload jika ingin mengganti)</label>
                            <input type="file" wire:model="editEvidenceImg" accept="image/*,application/pdf" style="font-size:0.78rem;color:#0f172a;">
                            <div wire:loading wire:target="editEvidenceImg" style="font-size:0.72rem;color:#0284c7;font-weight:800;">Mengunggah berkas nota baru...</div>
                        </div>

                        {{-- Alasan Revisi / Catatan Perubahan (WAJIB) --}}
                        <div style="grid-column:span 2;background:#fef2f2;border:1px solid #fca5a5;padding:0.85rem;border-radius:12px;">
                            <label style="display:block;font-size:0.75rem;font-weight:900;color:#991b1b;margin-bottom:0.35rem;">⚠️ Alasan Revisi / Catatan Perubahan (WAJIB DIISI)</label>
                            <textarea wire:model="editRevisionNotes" placeholder="Jelaskan alasan pengubahan data ini (contoh: Koreksi salah ketik nominal nota / penyesuaian cabang pengukuhan oleh Manager)..." rows="2"
                                style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.55rem 0.75rem;border-radius:8px;font-size:0.8rem;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;font-family:inherit;"></textarea>
                            @error('editRevisionNotes')
                                <span style="font-size:0.72rem;color:#ef4444;font-weight:800;display:block;margin-top:0.25rem;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Actions Form Edit --}}
                    <div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:1.25rem;">
                        <button type="button" wire:click="setEditMode(false)" style="background:white;color:#475569;border:1px solid #cbd5e1;padding:0.55rem 1.1rem;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;">
                            Batal
                        </button>
                        <button type="button" wire:click="saveRevision" wire:loading.attr="disabled"
                            style="background:#0284c7;color:white;border:none;padding:0.55rem 1.35rem;border-radius:10px;font-weight:900;font-size:0.82rem;cursor:pointer;box-shadow:0 4px 12px rgba(2,132,199,0.25);">
                            💾 Simpan Perubahan & Catat Log
                        </button>
                    </div>
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:1.25rem;">
                {{-- Banner Box --}}
                <div style="background:#f8fafc;padding:1.2rem;border-radius:16px;border:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:0.75rem;">
                    <div>
                        <div style="display:flex;align-items:center;gap:0.4rem;margin-bottom:0.3rem;">
                            <span style="background:#e0f2fe;color:#0369a1;padding:0.2rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:900;text-transform:uppercase;">
                                {{ $detailExpense->category_code ?: ($detailExpense->category_id ?: 'Beban Operasional') }}
                            </span>
                            @if($detailExpense->outlet)
                                <span style="background:#f3e8ff;color:#7e22ce;padding:0.2rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:900;text-transform:uppercase;">
                                    {{ $detailExpense->outlet->name }}
                                </span>
                            @endif
                        </div>
                        <div style="font-size:1.15rem;font-weight:900;color:#0f172a;line-height:1.3;">
                            {{ $detailExpense->description ?: 'Beban Operasional' }}
                        </div>
                    </div>
                    <div style="text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:0.4rem;">
                        <div>
                            <div style="font-size:0.72rem;font-weight:800;color:#64748b;text-transform:uppercase;">Nominal Beban:</div>
                            <div style="font-size:1.4rem;font-weight:900;color:#059669;">Rp {{ number_format($detailExpense->amount, 0, ',', '.') }}</div>
                        </div>
                        <button type="button" wire:click="openRollbackModal({{ $detailExpense->id }}, null)"
                            style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.4rem 0.85rem;border-radius:8px;font-size:0.75rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:0.35rem;">
                            ↩ Opsi Rollback Pengajuan Ini
                        </button>
                    </div>
                </div>

                {{-- Rollback & Reject Alerts --}}
                @if($detailExpense->rollback_notes)
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.85rem 1rem;border-radius:12px;color:#991b1b;font-size:0.8rem;font-weight:700;">
                        🚨 <strong>Catatan Rollback:</strong> "{{ $detailExpense->rollback_notes }}"
                    </div>
                @endif
                @if($detailExpense->reject_notes)
                    <div style="background:#fef2f2;border:1px solid #fca5a5;padding:0.85rem 1rem;border-radius:12px;color:#991b1b;font-size:0.8rem;font-weight:700;">
                        ❌ <strong>Catatan Penolakan:</strong> "{{ $detailExpense->reject_notes }}"
                    </div>
                @endif

                {{-- Comprehensive Info Grid --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:0.82rem;">
                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Diajukan Oleh</span>
                        <strong style="color:#0f172a;font-size:0.88rem;">{{ $detailExpense->employee?->user?->name ?? 'Karyawan' }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Status Transaksi / Pencairan</span>
                        <strong style="color:{{ $detailExpense->status === 'paid' ? '#059669' : '#0369a1' }};font-size:0.88rem;">
                            {{ $detailExpense->status === 'paid' ? 'PAID (DANA DICAIKAN)' : strtoupper($detailExpense->status) }}
                        </strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Jenis / Kategori Beban</span>
                        <strong style="color:#0369a1;font-size:0.88rem;">{{ $detailExpense->category_name ?? ($detailExpense->category_code ?: '-') }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Merek Beban (Brand)</span>
                        <strong style="color:#0f172a;">{{ $detailExpense->brand_name ?? ($detailExpense->brand_code ?: '-') }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">No. Transaksi IPOS</span>
                        <strong style="color:#0f172a;">{{ $detailExpense->ipos_transaction_no ?: '-' }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Sumber Kas / Metode Payment</span>
                        <strong style="color:#0f172a;">{{ $detailExpense->payment_source ?: ($detailExpense->payment_method ?: '-') }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Alokasi Cost Center</span>
                        <strong style="color:#0f172a;">{{ $detailExpense->cost_center ?: '-' }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Tanggal Nota Beban</span>
                        <strong style="color:#0f172a;">{{ \Carbon\Carbon::parse($detailExpense->date)->format('d M Y') }}</strong>
                    </div>

                    <div style="background:#f8fafc;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #f1f5f9;">
                        <span style="font-size:0.68rem;font-weight:800;color:#64748b;text-transform:uppercase;display:block;">Tanggal Pencairan (Paid)</span>
                        <strong style="color:#0f172a;">
                            {{ $detailExpense->paid_at ? \Carbon\Carbon::parse($detailExpense->paid_at)->format('d M Y H:i') : '-' }}
                        </strong>
                    </div>

                    @if($detailExpense->expense_type === 'pembelian')
                        <div style="background:#e0f2fe;padding:0.75rem 0.9rem;border-radius:12px;border:1px solid #bae6fd;grid-column:span 2;">
                            <span style="font-size:0.68rem;font-weight:800;color:#0369a1;text-transform:uppercase;display:block;">Nama Supplier (Pembelian)</span>
                            <strong style="color:#0369a1;font-size:0.9rem;">🛒 {{ $detailExpense->supplier_name ?: '-' }}</strong>
                        </div>
                    @endif
                </div>

                {{-- Catatan Pembayaran --}}
                @if($detailExpense->payment_notes)
                    <div style="background:#ecfdf5;border:1px solid #a7f3d0;padding:0.85rem 1rem;border-radius:12px;">
                        <div style="font-size:0.7rem;font-weight:900;color:#047857;text-transform:uppercase;margin-bottom:0.25rem;">Catatan Pembayaran / Transfer:</div>
                        <div style="font-size:0.85rem;font-weight:700;color:#065f46;">"{{ $detailExpense->payment_notes }}"</div>
                    </div>
                @endif

                {{-- Bukti Nota Pengajuan --}}
                <div style="border-top:1px solid #f1f5f9;padding-top:1rem;">
                    <div style="font-size:0.72rem;font-weight:900;color:#64748b;text-transform:uppercase;margin-bottom:0.5rem;">Bukti Nota / Resi Pengajuan:</div>
                    @if($detailExpense->evidence_img)
                        @if(str_ends_with(strtolower($detailExpense->evidence_img), '.pdf'))
                            <a href="{{ asset('storage/' . $detailExpense->evidence_img) }}" target="_blank"
                                style="display:flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.85rem;background:#fef2f2;border:1px solid #fca5a5;border-radius:12px;color:#991b1b;font-weight:900;font-size:0.82rem;text-decoration:none;">
                                📄 Buka Berkas PDF Nota Pengajuan
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $detailExpense->evidence_img) }}" target="_blank" style="display:block;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;max-height:220px;">
                                <img src="{{ asset('storage/' . $detailExpense->evidence_img) }}" style="width:100%;height:auto;max-height:220px;object-fit:cover;">
                            </a>
                        @endif
                    @else
                        <div style="background:#f8fafc;padding:0.85rem;border-radius:12px;border:1px dashed #cbd5e1;text-align:center;font-size:0.78rem;color:#94a3b8;font-style:italic;">
                            Tidak ada lampiran foto nota pengajuan.
                        </div>
                    @endif
                </div>

                {{-- Bukti Transfer Pembayaran --}}
                <div style="border-top:1px solid #f1f5f9;padding-top:1rem;">
                    <div style="font-size:0.72rem;font-weight:900;color:#0284c7;text-transform:uppercase;margin-bottom:0.5rem;">Bukti Transfer / Pembayaran Kasir:</div>
                    @if($detailExpense->payment_proof_img)
                        @if(str_ends_with(strtolower($detailExpense->payment_proof_img), '.pdf'))
                            <a href="{{ asset('storage/' . $detailExpense->payment_proof_img) }}" target="_blank"
                                style="display:flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.85rem;background:#e0f2fe;border:1px solid #bae6fd;border-radius:12px;color:#0369a1;font-weight:900;font-size:0.82rem;text-decoration:none;">
                                💳 Buka Berkas PDF Bukti Transfer
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $detailExpense->payment_proof_img) }}" target="_blank" style="display:block;border-radius:14px;overflow:hidden;border:1px solid #bae6fd;max-height:220px;">
                                <img src="{{ asset('storage/' . $detailExpense->payment_proof_img) }}" style="width:100%;height:auto;max-height:220px;object-fit:cover;">
                            </a>
                        @endif
                    @else
                        <div style="background:#f0f9ff;padding:0.85rem;border-radius:12px;border:1px dashed #bae6fd;text-align:center;font-size:0.78rem;color:#0284c7;font-weight:700;">
                            Belum melampirkan bukti foto transfer / pencairan dana.
                        </div>
                    @endif
                </div>

                {{-- SECTION: RIWAYAT AUDIT REVISI & PERUBAHAN DATA --}}
                @if($detailExpense->revisions && $detailExpense->revisions->count() > 0)
                    <div style="border-top:1px solid #e2e8f0;padding-top:1.25rem;">
                        <div style="font-size:0.82rem;font-weight:900;color:#0369a1;text-transform:uppercase;margin-bottom:0.75rem;display:flex;align-items:center;gap:0.4rem;">
                            📜 Riwayat Audit Revisi & Perubahan Data ({{ $detailExpense->revisions->count() }})
                        </div>
                        <div style="display:flex;flex-direction:column;gap:0.75rem;">
                            @foreach($detailExpense->revisions as $rev)
                                <div style="background:#f0f9ff;border:1px solid #bae6fd;padding:0.85rem 1rem;border-radius:14px;">
                                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.5rem;flex-wrap:wrap;gap:0.4rem;">
                                        <div>
                                            <span style="font-weight:900;color:#0f172a;font-size:0.82rem;">👤 {{ $rev->user?->name ?? 'Pengguna' }}</span>
                                            <span style="font-size:0.72rem;color:#64748b;margin-left:0.4rem;">({{ \Carbon\Carbon::parse($rev->created_at)->format('d M Y H:i:s') }})</span>
                                        </div>
                                        <span style="background:#bae6fd;color:#0369a1;font-size:0.68rem;font-weight:900;padding:0.15rem 0.5rem;border-radius:6px;">
                                            REVISI DATA
                                        </span>
                                    </div>

                                    @if($rev->revision_notes)
                                        <div style="font-size:0.78rem;font-weight:700;color:#0369a1;background:white;padding:0.4rem 0.65rem;border-radius:8px;border:1px solid #e0f2fe;margin-bottom:0.5rem;">
                                            💬 Alasan Revisi: "{{ $rev->revision_notes }}"
                                        </div>
                                    @endif

                                    @if(!empty($rev->changes))
                                        <div style="font-size:0.75rem;display:flex;flex-direction:column;gap:0.3rem;">
                                            @foreach($rev->changes as $ch)
                                                <div style="background:white;padding:0.4rem 0.65rem;border-radius:8px;border:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.3rem;">
                                                    <span style="font-weight:800;color:#475569;">{{ $ch['label'] ?? $ch['field'] }}:</span>
                                                    <div style="font-weight:700;">
                                                        <span style="color:#991b1b;text-decoration:line-through;margin-right:0.3rem;">
                                                            {{ is_array($ch['old_value']) ? json_encode($ch['old_value']) : ($ch['old_value'] ?: '(kosong)') }}
                                                        </span>
                                                        <span style="color:#059669;">
                                                            ➔ {{ is_array($ch['new_value']) ? json_encode($ch['new_value']) : ($ch['new_value'] ?: '(kosong)') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Timeline Log Step Persetujuan --}}
                <div style="border-top:1px dashed #cbd5e1;padding-top:1rem;">
                    <div style="font-size:0.75rem;font-weight:900;color:#0f172a;text-transform:uppercase;margin-bottom:0.65rem;">Hirarki Riwayat Persetujuan Step:</div>
                    <div style="display:flex;flex-direction:column;gap:0.5rem;">
                        @forelse($detailExpense->approvalLogs as $l)
                            <div style="background:#f8fafc;padding:0.75rem 1rem;border-radius:12px;font-size:0.8rem;display:flex;justify-content:space-between;align-items:center;border:1px solid #e2e8f0;flex-wrap:wrap;gap:0.5rem;">
                                <div>
                                    <div style="font-weight:900;color:#0f172a;">
                                        Step {{ $l->step_order }}
                                        @if($l->step?->step_label)<span style="color:#0369a1;margin-left:0.3rem;">({{ $l->step->step_label }})</span>@endif
                                    </div>
                                    <div style="font-size:0.72rem;color:#64748b;font-weight:600;margin-top:0.1rem;">
                                        Approver Target: {{ $l->position?->title ?? ($l->approverUser?->name ?? 'User') }}
                                        @if($l->actionUser)
                                            • <strong style="color:#0f172a;">Diproses oleh: {{ $l->actionUser->name }}</strong>
                                        @endif
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:0.5rem;">
                                    @if($l->step?->is_final_step && $l->status === 'approved')
                                        <span style="background:#ecfdf5;color:#047857;padding:0.25rem 0.6rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #a7f3d0;">
                                            PAID (CAIR)
                                        </span>
                                    @elseif($l->status === 'approved')
                                        <span style="background:#e0f2fe;color:#0369a1;padding:0.25rem 0.6rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #bae6fd;">
                                            APPROVED
                                        </span>
                                    @else
                                        <span style="background:{{ $l->status === 'pending' ? '#f8fafc' : '#fef2f2' }};color:{{ $l->status === 'pending' ? '#64748b' : '#991b1b' }};padding:0.25rem 0.6rem;border-radius:6px;font-weight:900;font-size:0.72rem;border:1px solid #e2e8f0;">
                                            {{ strtoupper($l->status) }}
                                        </span>
                                    @endif

                                    @if(in_array($l->status, ['approved', 'rejected']))
                                        <button wire:click="rollback({{ $l->id }})" wire:confirm="Batalkan keputusan pada Step {{ $l->step_order }} ini dan kembalikan pengajuan ke status antrean pending Step {{ $l->step_order }}?"
                                            style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;padding:0.25rem 0.55rem;border-radius:6px;font-size:0.7rem;font-weight:800;cursor:pointer;">
                                            ↩ Rollback Step
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div style="font-size:0.78rem;color:#94a3b8;font-style:italic;">Belum ada log persetujuan step.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif

            @else
                <div style="padding:2rem;text-align:center;color:#64748b;font-weight:700;">
                    Mengambil data detail...
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- MODAL PILIHAN ROLLBACK (1 STEP ATAU KE PENGAJU) --}}
    @if($showRollbackModal)
    <div style="position:fixed;inset:0;z-index:70;background:rgba(15,23,42,0.65);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:1rem;" wire:click.self="$set('showRollbackModal',false)">
        <div style="background:white;border-radius:24px;width:100%;max-width:560px;padding:1.75rem;box-shadow:0 25px 60px rgba(0,0,0,0.35);animation:fadeIn 0.2s ease-out;">
            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.25rem;border-bottom:1px solid #f1f5f9;padding-bottom:1rem;">
                <div>
                    <h3 style="margin:0;font-size:1.15rem;font-weight:900;color:#0f172a;display:flex;align-items:center;gap:0.5rem;">
                        <span style="background:#fffbeb;color:#b45309;padding:0.25rem 0.6rem;border-radius:10px;font-size:0.9rem;">↩</span>
                        Konfirmasi Rollback Pengajuan Beban
                    </h3>
                    <p style="margin:0.25rem 0 0;font-size:0.8rem;color:#64748b;font-weight:600;">
                        Tentukan target pengembalian status untuk nota pengajuan ini.
                    </p>
                </div>
                <button type="button" wire:click="$set('showRollbackModal',false)" style="background:#f1f5f9;border:none;width:2rem;height:2rem;border-radius:50%;cursor:pointer;font-weight:800;color:#64748b;">×</button>
            </div>

            {{-- Pilihan Opsi Rollback --}}
            <div style="display:flex;flex-direction:column;gap:0.85rem;margin-bottom:1.25rem;">
                {{-- Opsi 1: Mundur 1 Step --}}
                <label style="display:flex;align-items:flex-start;gap:0.75rem;padding:1rem;border-radius:14px;border:2px solid {{ $rollbackType === 'one_step' ? '#0284c7' : '#e2e8f0' }};background:{{ $rollbackType === 'one_step' ? '#f0f9ff' : 'white' }};cursor:pointer;transition:all 0.2s;">
                    <input type="radio" wire:model.live="rollbackType" value="one_step" style="margin-top:0.25rem;accent-color:#0284c7;cursor:pointer;">
                    <div>
                        <div style="font-weight:900;color:#0f172a;font-size:0.88rem;">↩ Rollback Mundur 1 Step</div>
                        <div style="font-size:0.76rem;color:#475569;font-weight:600;margin-top:0.2rem;line-height:1.4;">
                            Membatalkan keputusan persetujuan terakhir dan mengembalikan status ke antrean approval tahap sebelumnya (misal: Step 2 kembali ke Step 1, atau Step 3 kembali ke Step 2).
                        </div>
                    </div>
                </label>

                {{-- Opsi 2: Rollback Penuh ke Pengaju / Reset Step 1 --}}
                <label style="display:flex;align-items:flex-start;gap:0.75rem;padding:1rem;border-radius:14px;border:2px solid {{ $rollbackType === 'to_creator' ? '#ef4444' : '#e2e8f0' }};background:{{ $rollbackType === 'to_creator' ? '#fef2f2' : 'white' }};cursor:pointer;transition:all 0.2s;">
                    <input type="radio" wire:model.live="rollbackType" value="to_creator" style="margin-top:0.25rem;accent-color:#ef4444;cursor:pointer;">
                    <div>
                        <div style="font-weight:900;color:#991b1b;font-size:0.88rem;">⏮️ Rollback Penuh ke Pengaju (Reset ke Step 1)</div>
                        <div style="font-size:0.76rem;color:#7f1d1d;font-weight:600;margin-top:0.2rem;line-height:1.4;">
                            Mereset seluruh persetujuan yang sudah ada dan mengembalikan nota langsung ke tahap paling awal (Step 1 / Pengaju) agar dapat diperbaiki atau diulang dari awal.
                        </div>
                    </div>
                </label>
            </div>

            {{-- Catatan / Alasan Rollback --}}
            <div style="margin-bottom:1.5rem;">
                <label style="display:block;font-size:0.75rem;font-weight:800;color:#334155;margin-bottom:0.35rem;">
                    Alasan / Catatan Rollback (Opsional)
                </label>
                <textarea wire:model="rollbackReason" placeholder="Tuliskan catatan alasan rollback (contoh: Salah nominal nota / butuh verifikasi ulang dari Manager)..." rows="2"
                    style="width:100%;background:white;border:1px solid #cbd5e1;padding:0.6rem 0.85rem;border-radius:10px;font-size:0.8rem;font-weight:600;color:#0f172a;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;"></textarea>
            </div>

            {{-- Action Buttons --}}
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" wire:click="$set('showRollbackModal',false)"
                    style="background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;padding:0.6rem 1.25rem;border-radius:12px;font-weight:800;font-size:0.82rem;cursor:pointer;">
                    Batal
                </button>
                <button type="button" wire:click="confirmRollback" wire:loading.attr="disabled"
                    style="background:{{ $rollbackType === 'to_creator' ? '#ef4444' : '#0284c7' }};color:white;border:none;padding:0.6rem 1.6rem;border-radius:12px;font-weight:900;font-size:0.85rem;cursor:pointer;box-shadow:0 4px 14px {{ $rollbackType === 'to_creator' ? 'rgba(239,68,68,0.3)' : 'rgba(2,132,199,0.3)' }};display:inline-flex;align-items:center;gap:0.4rem;">
                    {{ $rollbackType === 'to_creator' ? '⏮️ Eksekusi Rollback ke Pengaju' : '↩ Eksekusi Rollback 1 Step' }}
                </button>
            </div>
        </div>
    </div>
    @endif

</div>
