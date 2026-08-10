<div style="font-family: 'Instrument Sans', sans-serif; color: #1e293b;">
    @if (session()->has('success_password'))
        <div style="background: #ecfdf5; color: #065f46; padding: 1rem; border-radius: 16px; margin-bottom: 1.5rem; font-weight: 700; font-size: 0.85rem; border: 1px solid #10b981; display: flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1);">
            <svg style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('success_password') }}
        </div>
    @endif

    @if (session()->has('success_photo'))
        <div style="background: #ecfdf5; color: #065f46; padding: 1rem; border-radius: 16px; margin-bottom: 1.5rem; font-weight: 700; font-size: 0.85rem; border: 1px solid #10b981; display: flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1);">
            <svg style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('success_photo') }}
        </div>
    @endif

    <div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; lg:grid-template-columns: 3fr 2fr;">
        {{-- Profile Card & Personal Info --}}
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            {{-- Main User Summary Card --}}
            <div style="background: white; border: 1px solid #f1f5f9; border-radius: 24px; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); display: flex; flex-direction: column; md:flex-row; gap: 2rem; align-items: center; position: relative; overflow: hidden;">
                <div style="position: absolute; right: -20px; top: -20px; font-size: 8rem; font-weight: 900; color: #f8fafc; pointer-events: none; opacity: 0.8; select: none;">MS</div>
                
                {{-- Avatar Container --}}
                <div style="position: relative; flex-shrink: 0; align-self: center; justify-self: center;">
                    <div style="width: 80px; height: 80px; border-radius: 24px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative; border: 2px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                        @if($user->profile_photo_path)
                            <img src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 2.25rem; font-weight: 900; line-height: 80px; text-align: center;">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                        @endif
                    </div>
                    
                    {{-- Edit/Camera overlay button --}}
                    <button wire:click="openPhotoModal" style="position: absolute; bottom: -4px; right: -4px; width: 28px; height: 28px; border-radius: 50%; background: #4f46e5; border: 2px solid white; color: white; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.15); transition: all 0.2s;" onmouseover="this.style.transform='scale(1.1)'; this.style.background='#3730a3';" onmouseout="this.style.transform='scale(1)'; this.style.background='#4f46e5';">
                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </button>
                </div>

                <div style="flex-grow: 1; text-align: center; md:text-left;">
                    <span style="background: #eff6ff; color: #1d4ed8; font-size: 9px; font-weight: 800; padding: 0.25rem 0.75rem; border-radius: 9999px; text-transform: uppercase; tracking: 0.05em; display: inline-block; margin-bottom: 0.5rem;">
                        {{ $user->role }}
                    </span>
                    <h2 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.2;">{{ $user->name }}</h2>
                    <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.25rem; font-weight: 500;">{{ $user->email }}</p>
                    
                    @if($employee)
                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem; justify-content: center; md:justify-content: flex-start;">
                            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 10px; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 12px; font-family: monospace;">
                                ID: {{ $employee->employee_code }}
                            </span>
                            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 10px; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 12px;">
                                💼 {{ $employee->position->title ?? 'Staf' }}
                            </span>
                            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 10px; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 12px;">
                                🏬 {{ $employee->outlet->name ?? '-' }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Action Button --}}
                <div style="align-self: center; md:align-self: flex-start; z-10; margin-top: 1rem; md:margin-top: 0;">
                    <button wire:click="openPasswordModal" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: white; border: none; border-radius: 16px; padding: 0.6rem 1.2rem; font-size: 0.75rem; font-weight: 800; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.15); display: flex; align-items: center; gap: 0.5rem;">
                        <svg style="width: 0.9rem; height: 0.9rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        Ganti Password
                    </button>
                </div>
            </div>

            @if($employee)
                {{-- Data Detail Karyawan --}}
                <div style="background: white; border: 1px solid #f1f5f9; border-radius: 24px; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);">
                    <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0 0 1.25rem 0; text-transform: uppercase; letter-spacing: 0.05em;">Informasi Pribadi & Kepegawaian</h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr; md:grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">NIK (Nomor Induk Kependudukan)</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">{{ $employee->nik ?? '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">NPWP</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">{{ $employee->npwp ?? '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Nomor Rekening Bank</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">{{ $employee->bank_acc ?? '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Status Kepegawaian</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0; text-transform: uppercase;">{{ $employee->employment_status ?? '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Tanggal Bergabung (Join Date)</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">{{ $employee->join_date ? $employee->join_date->format('d F Y') : '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Masa Kontrak Kerja (PKWT)</span>
                            @if($employee->contract_end)
                                <p style="font-size: 0.85rem; font-weight: 700; margin: 0.25rem 0 0 0; color: {{ $employee->contract_end->isPast() ? '#dc2626' : ($employee->contract_end->diffInDays(now()) <= 30 ? '#d97706' : '#059669') }}">
                                    {{ $employee->contract_end->format('d F Y') }}
                                    @if($employee->contract_end->isPast())
                                        <span style="font-size: 8px; font-weight: 850; background: #fef2f2; color: #dc2626; padding: 0.15rem 0.4rem; border-radius: 6px; margin-left: 0.25rem; border: 1px solid #fee2e2;">EXPIRED</span>
                                    @elseif($employee->contract_end->diffInDays(now()) <= 30)
                                        <span style="font-size: 8px; font-weight: 850; background: #fffbeb; color: #d97706; padding: 0.15rem 0.4rem; border-radius: 6px; margin-left: 0.25rem; border: 1px solid #fef3c7;">HAMPIR HABIS</span>
                                    @endif
                                </p>
                            @else
                                <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">Karyawan Tetap (Karyawan Bulanan)</p>
                            @endif
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Nomor HP / Telepon</span>
                            <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">{{ $employee->phone_number ?? '—' }}</p>
                        </div>
                        <div>
                            <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase;">Kontak Darurat</span>
                            @if($employee->emergency_contact)
                                <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">
                                    {{ $employee->emergency_contact }} 
                                    <span style="font-size: 9px; font-weight: 600; color: #64748b;">({{ $employee->emergency_contact_name ?? '—' }} / {{ $employee->emergency_contact_relation ?? '—' }})</span>
                                </p>
                            @else
                                <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin: 0.25rem 0 0 0;">—</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Legal Documents Status --}}
        @if($employee)
            <div style="background: white; border: 1px solid #f1f5f9; border-radius: 24px; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); height: fit-content;">
                <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0 0 1.25rem 0; text-transform: uppercase; letter-spacing: 0.05em;">Berkas Dokumen Legal</h3>
                <p style="color: #64748b; font-size: 0.75rem; margin-top: -0.75rem; margin-bottom: 1.5rem; font-weight: 500;">Berikut adalah status berkas kependudukan dan kontrak yang terdaftar di HRD.</p>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    @php
                        $docs = [
                            ['label' => 'KTP', 'field' => 'doc_ktp', 'file' => $employee->doc_ktp],
                            ['label' => 'Kartu Keluarga (KK)', 'field' => 'doc_kk', 'file' => $employee->doc_kk],
                            ['label' => 'NPWP', 'field' => 'doc_npwp', 'file' => $employee->doc_npwp],
                            ['label' => 'Kontrak Kerja (SPK)', 'field' => 'doc_contract', 'file' => $employee->doc_contract],
                        ];
                    @endphp

                    @foreach($docs as $doc)
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.85rem 1.25rem; border-radius: 16px; border: 1px solid #f1f5f9; background: #fafafa;">
                            <div>
                                <span style="font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; tracking: 0.05em;">{{ $doc['label'] }}</span>
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem;">
                                    @if($doc['file'])
                                        <span style="font-size: 9px; font-weight: 800; color: #059669; display: inline-flex; align-items: center; gap: 0.2rem;">
                                            <span style="width: 5px; height: 5px; border-radius: 9999px; background: #10b981;"></span>
                                            Ada (Ter-upload)
                                        </span>
                                    @else
                                        <span style="font-size: 9px; font-weight: 800; color: #94a3b8; display: inline-flex; align-items: center; gap: 0.2rem;">
                                            <span style="width: 5px; height: 5px; border-radius: 9999px; background: #94a3b8;"></span>
                                            Belum Ada
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($doc['file'])
                                <a href="{{ asset('storage/' . $doc['file']) }}" target="_blank" style="font-size: 9px; font-weight: 800; text-transform: uppercase; background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; padding: 0.35rem 0.75rem; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem; transition: background 0.2s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                                    Lihat File ↗
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Elegant Change Password Popup Modal --}}
    @if($showPasswordModal)
        <div style="position: fixed; inset: 0; background-color: rgba(15, 23, 42, 0.4); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 999; padding: 1rem;">
            <div style="background: white; width: 100%; max-width: 440px; border-radius: 28px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; border: 1px solid #f1f5f9; animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                {{-- Header --}}
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fafafa;">
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0;">Ganti Password Akun</h4>
                        <p style="color: #64748b; font-size: 9px; margin-top: 0.15rem; font-weight: 600;">Perbarui password keamanan akun Anda secara berkala.</p>
                    </div>
                    <button wire:click="closePasswordModal" style="background: none; border: none; font-size: 1.1rem; color: #94a3b8; cursor: pointer; font-weight: 700; padding: 0.25rem;">✕</button>
                </div>

                {{-- Form Body --}}
                <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label style="display: block; font-size: 9px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 0.4rem;">Password Lama</label>
                        <input type="password" wire:model="currentPassword" placeholder="••••••••" style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.6rem 0.85rem; font-size: 0.8rem; font-weight: 600; outline: none; background-color: #f8fafc;">
                        @error('currentPassword') <span style="font-size: 9px; color: #dc2626; font-weight: 700; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    <div style="border-t: 1px solid #f1f5f9; padding-top: 0.5rem;">
                        <label style="display: block; font-size: 9px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 0.4rem;">Password Baru</label>
                        <input type="password" wire:model="newPassword" placeholder="••••••••" style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.6rem 0.85rem; font-size: 0.8rem; font-weight: 600; outline: none; background-color: #f8fafc;">
                        @error('newPassword') <span style="font-size: 9px; color: #dc2626; font-weight: 700; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display: block; font-size: 9px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 0.4rem;">Konfirmasi Password Baru</label>
                        <input type="password" wire:model="newPasswordConfirmation" placeholder="••••••••" style="width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.6rem 0.85rem; font-size: 0.8rem; font-weight: 600; outline: none; background-color: #f8fafc;">
                        @error('newPasswordConfirmation') <span style="font-size: 9px; color: #dc2626; font-weight: 700; margin-top: 0.25rem; display: block;">{{ $message }}</span> @enderror
                    </div>

                    {{-- Actions --}}
                    <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1rem; border-t: 1px solid #f1f5f9; padding-top: 1rem;">
                        <button wire:click="closePasswordModal" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; border-radius: 12px; padding: 0.5rem 1.25rem; font-size: 0.75rem; font-weight: 800; cursor: pointer;">
                            Batal
                        </button>
                        <button wire:click="changePassword" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: white; border: none; border-radius: 12px; padding: 0.5rem 1.25rem; font-size: 0.75rem; font-weight: 800; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.15); display: flex; align-items: center; gap: 0.35rem;">
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Photo Action Modal --}}
    @if($showPhotoModal)
        <div style="position: fixed; inset: 0; background-color: rgba(15, 23, 42, 0.4); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 999; padding: 1rem;">
            <div style="background: white; width: 100%; max-width: 380px; border-radius: 28px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; border: 1px solid #f1f5f9; position: relative; animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                {{-- Face Detection Loading/Status Overlay --}}
                <div id="profileLoadingOverlay" style="display: none; position: absolute; inset: 0; background: rgba(255, 255, 255, 0.95); z-index: 50; flex-direction: column; align-items: center; justify-content: center; padding: 2rem; text-align: center;">
                    <div style="width: 40px; height: 40px; border: 3px solid #e2e8f0; border-top-color: #4f46e5; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                    <h5 id="profileLoadingTitle" style="font-size: 0.9rem; font-weight: 800; color: #0f172a; margin: 1rem 0 0.25rem 0;">Memproses Foto...</h5>
                    <p id="profileLoadingDesc" style="color: #64748b; font-size: 0.75rem; font-weight: 500; margin: 0;">Sistem sedang mendeteksi wajah pada foto untuk keamanan absensi biometrik.</p>
                </div>
                <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fafafa;">
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0;">Foto Profil</h4>
                        <p style="color: #64748b; font-size: 9px; margin-top: 0.15rem; font-weight: 600;">Pilih sumber untuk memperbarui foto profil Anda.</p>
                    </div>
                    <button wire:click="closePhotoModal" style="background: none; border: none; font-size: 1.1rem; color: #94a3b8; cursor: pointer; font-weight: 700; padding: 0.25rem;">✕</button>
                </div>
                <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 0.75rem;">
                    <!-- Camera Button -->
                    <button onclick="document.getElementById('profileCameraInput').click();" style="width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; color: #1e293b; padding: 0.85rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; transition: all 0.2s;" onmouseover="this.style.background='#eff6ff'; this.style.borderColor='#3b82f6'; this.style.color='#1d4ed8';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.color='#1e293b';">
                        <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Ambil Foto (Kamera)
                    </button>

                    <!-- Gallery Button -->
                    <button onclick="document.getElementById('profileGalleryInput').click();" style="width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; color: #1e293b; padding: 0.85rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; transition: all 0.2s;" onmouseover="this.style.background='#eff6ff'; this.style.borderColor='#3b82f6'; this.style.color='#1d4ed8';" onmouseout="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.color='#1e293b';">
                        <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Pilih dari Galeri
                    </button>

                    @if($user->profile_photo_path)
                        <!-- Delete Button -->
                        <button wire:click="deletePhoto" style="width: 100%; background: #fef2f2; border: 1px solid #fee2e2; color: #dc2626; padding: 0.85rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; transition: all 0.2s;" onmouseover="this.style.background='#fde8e8';" onmouseout="this.style.background='#fef2f2';">
                            <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Hapus Foto
                        </button>
                    @endif

                    <button wire:click="closePhotoModal" style="width: 100%; background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; padding: 0.85rem; border-radius: 16px; font-weight: 700; font-size: 0.85rem; cursor: pointer; margin-top: 0.5rem;">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Hidden Inputs for File Selection -->
    <input type="file" id="profileCameraInput" style="display: none;" accept="image/*" capture="user" onchange="handleProfilePhotoUpload(this)">
    <input type="file" id="profileGalleryInput" style="display: none;" accept="image/*" onchange="handleProfilePhotoUpload(this)">

    {{-- CSS Keyframe Animation --}}
    <style>
        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
 
    <script>
        let profileFaceApiLoaded = false;
        async function initProfileFaceApi() {
            if (profileFaceApiLoaded) return;
            try {
                if (typeof faceapi === 'undefined') {
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js';
                        script.onload = resolve;
                        script.onerror = reject;
                        document.head.appendChild(script);
                    });
                }
                const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                await faceapi.nets.ssdMobilenetv1.loadFromUri(modelUrl);
                await faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl);
                await faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl);
                profileFaceApiLoaded = true;
                console.log('Face-API initialized on profile details.');
            } catch (err) {
                console.error('Failed to load Face-API on profile details:', err);
                throw err;
            }
        }

        function handleProfilePhotoUpload(input) {
            const file = input.files[0];
            if (!file) return;
 
            if (!file.type.startsWith('image/')) {
                alert('Berkas harus berupa gambar.');
                return;
            }
 
            // Show loading overlay
            const overlay = document.getElementById('profileLoadingOverlay');
            const titleEl = document.getElementById('profileLoadingTitle');
            const descEl = document.getElementById('profileLoadingDesc');
            if (overlay) {
                overlay.style.display = 'flex';
                titleEl.innerText = 'Memuat Modul AI...';
                descEl.innerText = 'Mohon tunggu, sistem sedang menyiapkan modul deteksi wajah.';
            }

            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = (e) => {
                const img = new Image();
                img.src = e.target.result;
                img.onload = async () => {
                    const MAX_WIDTH = 500;
                    const MAX_HEIGHT = 500;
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
 
                    try {
                        if (titleEl) {
                            titleEl.innerText = 'Menganalisis Wajah...';
                            descEl.innerText = 'Memastikan wajah Anda terlihat jelas pada foto profil baru.';
                        }

                        // Initialize Face-API
                        await initProfileFaceApi();

                        // Detect face
                        const detection = await faceapi.detectSingleFace(canvas)
                            .withFaceLandmarks()
                            .withFaceDescriptor();

                        if (!detection) {
                            alert('Tidak ada wajah terdeteksi pada gambar foto profil. Silakan gunakan foto profil yang tegak, wajah terlihat jelas, dan pencahayaan cukup.');
                            if (overlay) overlay.style.display = 'none';
                            input.value = ''; // reset file input
                            return;
                        }

                        // Send face descriptor to Livewire
                        const descArray = Array.from(detection.descriptor);
                        @this.call('setTempFaceDescriptor', JSON.stringify(descArray));

                        if (titleEl) {
                            titleEl.innerText = 'Mengunggah Foto...';
                            descEl.innerText = 'Menyimpan foto profil dan sidik wajah baru ke database.';
                        }

                        canvas.toBlob((blob) => {
                            if (!blob) {
                                @this.upload('photo', file);
                                return;
                            }
                            
                            const compressedFile = new File([blob], file.name || 'avatar.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
 
                            @this.upload('photo', compressedFile);
                        }, 'image/jpeg', 0.85);

                    } catch (err) {
                        console.error('Face detection during upload failed, skipping verification:', err);
                        // Fallback: still let the user upload if Face-API fails to load
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                @this.upload('photo', file);
                                return;
                            }
                            
                            const compressedFile = new File([blob], file.name || 'avatar.jpg', {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
 
                            @this.upload('photo', compressedFile);
                        }, 'image/jpeg', 0.85);
                    }
                };
            };
        }
    </script>
</div>

