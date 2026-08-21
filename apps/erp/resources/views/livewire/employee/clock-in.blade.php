<div x-data="attendanceForm()" class="max-w-xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <!-- Profile Photo for Face-API Matching -->
    <img id="profilePhotoImg" src="{{ $profilePhotoBase64 }}" class="hidden" style="display: none;" wire:ignore>
    <!-- Leaflet.js Resources -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    
    <div class="bg-white rounded-3xl overflow-hidden shadow-xl shadow-slate-900/5 border border-slate-100">
        
        <!-- Header Section -->
        <div class="bg-gradient-to-br from-slate-950 to-slate-900 py-8 px-6 text-center text-white relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/5 rounded-full blur-2xl"></div>
            <h2 class="text-xl font-black tracking-tight">Presensi CyberNova Dev</h2>
            <p class="text-[10px] font-bold text-slate-400 mt-1 uppercase tracking-wider">{{ \Carbon\Carbon::now()->format('l, d F Y') }}</p>
            
            <div class="mt-6 text-5xl font-black font-mono tracking-tighter flex justify-center items-baseline gap-1">
                <span x-text="currentTime.split(':')[0]"></span><span class="opacity-50 animate-pulse">:</span><span x-text="currentTime.split(':')[1]"></span>
            </div>
            
            @if($employee)
            <div class="mt-5 inline-flex items-center gap-1.5 bg-white/10 backdrop-blur-md px-3.5 py-1.5 rounded-full text-[10px] font-black border border-white/10 tracking-wider">
                📍 {{ $outlet?->name ?? 'Tanpa Outlet' }} ({{ $outlet?->code ?? '-' }})
            </div>
            @endif
        </div>

        <div class="p-6">
            
            @if (session()->has('error'))
                <div class="bg-red-50 text-red-700 px-4 py-3 border border-red-200 rounded-2xl mb-6 font-bold text-xs flex items-start gap-2">
                    <svg class="w-4 h-4 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>{!! session('error') !!}</div>
                </div>
            @endif

            @if (session()->has('success'))
                <div class="bg-emerald-50 text-emerald-800 px-6 py-8 border border-emerald-200 rounded-3xl mb-6 text-center space-y-3">
                    <div class="w-12 h-12 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/10">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-800">Berhasil!</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">{{ session('success') }}</p>
                </div>
            @endif

            @if ($activeTab === 'on_leave')
                <!-- Banner Karyawan Sedang Cuti Resmi -->
                <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-200 text-emerald-900 rounded-3xl p-8 text-center space-y-4 shadow-sm">
                    <div class="w-16 h-16 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto shadow-lg text-2xl">
                        ✈️
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800">Status Hari Ini: SEDANG CUTI RESMI</h3>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
                            Pengajuan cuti Anda untuk hari ini telah disetujui secara resmi. Anda tidak perlu dan tidak diizinkan melakukan presensi (Clock In / Clock Out) selama masa cuti berlangsung.
                        </p>
                    </div>
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-100 text-emerald-800 rounded-xl text-xs font-bold border border-emerald-200">
                            ✓ Absensi Terkunci Otomatis (Cuti Approved)
                        </span>
                    </div>
                </div>
            @else
                <!-- Tab Selector for Clock In vs Clock Out -->
                <div class="flex gap-1 bg-slate-100 p-1 rounded-2xl mb-6 border border-slate-200/50">
                    <button wire:click="switchTab('clock_in')" type="button" class="flex-1 py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'clock_in' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        📥 Clock In (Masuk)
                    </button>
                    <button wire:click="switchTab('clock_out')" type="button" class="flex-1 py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'clock_out' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        📤 Clock Out (Pulang)
                    </button>
                </div>
            @endif


            <!-- Tab 1: Clock In -->
            @if($activeTab === 'clock_in')
                @if($todayAttendance && $todayAttendance->clock_in)
                    <!-- Already Clocked In Warning -->
                    <div class="bg-blue-50 border border-blue-100 text-blue-900 rounded-3xl p-6 text-center space-y-3">
                        <div class="w-12 h-12 bg-blue-500 text-white rounded-full flex items-center justify-center mx-auto shadow-md">
                            ✓
                        </div>
                        <h3 class="text-sm font-black text-slate-800">Anda Sudah Clock In</h3>
                        <p class="text-xs text-slate-500 leading-relaxed max-w-sm mx-auto">
                            Anda sudah absen masuk pada jam <span class="font-black text-slate-800">{{ \Carbon\Carbon::parse($todayAttendance->clock_in)->format('H:i') }}</span> hari ini. Silakan pindah ke tab **Clock Out** untuk absen pulang.
                        </p>
                    </div>
                @else
                    <div class="space-y-6">
                        @include('livewire.employee.clock.location-map')

                        @include('livewire.employee.clock.shift-selector')

                        @include('livewire.employee.clock.camera-panel', ['type' => 'in'])

                        <!-- Clock In Submit Button -->
                        <button wire:click="submitAttendance" wire:loading.attr="disabled"
                                :disabled="isUploadingPhoto || !$wire.selectedShiftName || ($wire.requiresCamera && (!$wire.faceMatchResult || $wire.faceMatchResult !== 'matched'))"
                                :class="(isUploadingPhoto || !$wire.selectedShiftName || ($wire.requiresCamera && (!$wire.faceMatchResult || $wire.faceMatchResult !== 'matched'))) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-slate-950 hover:bg-slate-900'"
                                class="w-full text-white py-4 rounded-2xl font-black text-sm transition-all cursor-pointer shadow-lg flex justify-center items-center gap-2">
                            <span x-show="!isUploadingPhoto" wire:loading.remove wire:target="submitAttendance, photo">Kirim Absen Masuk (Clock In)</span>
                            <span x-show="isUploadingPhoto" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengunggah Foto...</span>
                            <span x-show="!isUploadingPhoto" wire:loading wire:target="submitAttendance" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mencocokkan Wajah & Lokasi...</span>
                        </button>
                    </div>
                @endif

            <!-- Tab 2: Clock Out -->
            @elseif($activeTab === 'clock_out')
                @if(!$todayAttendance || !$todayAttendance->clock_in)
                    <!-- Not Clocked In Yet Warning -->
                    <div class="bg-amber-50 border border-amber-100 text-amber-900 rounded-3xl p-6 text-center space-y-3">
                        <div class="w-12 h-12 bg-amber-500 text-white rounded-full flex items-center justify-center mx-auto shadow-md">
                            ⚠️
                        </div>
                        <h3 class="text-sm font-black text-slate-800">Anda Belum Clock In</h3>
                        <p class="text-xs text-slate-500 leading-relaxed max-w-sm mx-auto">
                            Anda belum melakukan absensi masuk hari ini. Silakan pindah ke tab **Clock In** terlebih dahulu untuk merekam jam masuk Anda.
                        </p>
                    </div>
                @elseif($todayAttendance->clock_out)
                    <!-- Already Clocked Out -->
                    <div class="bg-emerald-50 border border-emerald-100 text-emerald-900 rounded-3xl p-6 text-center space-y-3">
                        <div class="w-12 h-12 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto shadow-md">
                            ✓
                        </div>
                        <h3 class="text-sm font-black text-slate-800">Presensi Hari Ini Selesai</h3>
                        <p class="text-xs text-slate-500 leading-relaxed max-w-sm mx-auto">
                            Anda sudah melakukan absensi masuk dan pulang untuk hari ini. Terima kasih!
                        </p>
                    </div>
                @else
                    <div class="space-y-6">
                        <div class="bg-indigo-50 border border-indigo-100 rounded-3xl p-5 flex items-start gap-3.5">
                            <div class="w-10 h-10 bg-indigo-500 text-white rounded-full flex items-center justify-center flex-shrink-0 shadow-md">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-xs font-black text-indigo-950">Shift Berjalan: {{ $selectedShiftName }}</h4>
                                <p class="text-slate-500 font-semibold text-[10px]">
                                    Anda masuk pada jam <span class="text-slate-800 font-black">{{ \Carbon\Carbon::parse($todayAttendance->clock_in)->format('H:i') }}</span>. 
                                    Durasi kerja saat ini: <span class="text-indigo-600 font-black">{{ $hoursWorked }} jam</span>.
                                </p>
                            </div>
                        </div>

                        <!-- Early Clock-Out Warning & Reason Form -->
                        @if($isEarly)
                            <div class="bg-amber-50 border border-amber-100 text-amber-900 rounded-3xl p-5 flex flex-col gap-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 bg-amber-500 text-white rounded-full flex items-center justify-center flex-shrink-0 shadow-md">⚠️</div>
                                    <div class="space-y-1 text-left">
                                        <h4 class="text-xs font-black text-amber-950">Pulang Lebih Awal / Sebelum Shift Berakhir</h4>
                                        <p class="text-slate-500 font-semibold text-[10px] leading-relaxed">
                                            Anda melakukan absensi pulang sebelum ketentuan shift berakhir. Tindakan ini memerlukan persetujuan Manager & Owner.
                                        </p>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-black text-amber-950 uppercase tracking-wider mb-2">Alasan Pulang Lebih Awal</label>
                                    <textarea wire:model="early_reason" rows="2" placeholder="Tulis alasan pulang lebih awal (contoh: Toko sepi / dipulangkan manager / sakit)..." 
                                              class="w-full bg-white border border-amber-300 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800 resize-none"></textarea>
                                    @error('early_reason') <span class="text-red-600 text-[10px] font-bold mt-1 block">⚠️ {{ $message }}</span> @enderror
                                </div>
                            </div>
                        @endif

                        <!-- Clock-Out Camera -->
                        <div class="space-y-6">
                            @include('livewire.employee.clock.camera-panel', ['type' => 'out'])

                            <!-- Clock Out Submit Button -->
                            <button wire:click="submitClockOut" wire:loading.attr="disabled"
                                    :disabled="isUploadingPhoto || ($wire.requiresCamera && (!$wire.faceMatchResult || $wire.faceMatchResult !== 'matched'))"
                                    :class="(isUploadingPhoto || ($wire.requiresCamera && (!$wire.faceMatchResult || $wire.faceMatchResult !== 'matched'))) ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-slate-950 hover:bg-slate-900'"
                                    class="w-full text-white py-4 rounded-2xl font-black text-sm transition-all cursor-pointer shadow-lg flex justify-center items-center gap-2">
                                <span x-show="!isUploadingPhoto" wire:loading.remove wire:target="submitClockOut, clockOutPhoto">Kirim Absen Pulang (Clock Out)</span>
                                <span x-show="isUploadingPhoto" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengunggah Foto...</span>
                                <span x-show="!isUploadingPhoto" wire:loading wire:target="submitClockOut" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menyimpan Absen Pulang...</span>
                            </button>
                        </div>
                    </div>
                @endif
            @endif

        </div>
    </div>

    @include('livewire.employee.clock.overtime-modal')
</div>

<script>
function attendanceForm() {
    return {
        currentTime: '',
        locStatus: 'none', // none, finding, found, error
        latitude: @entangle('latitude'),
        longitude: @entangle('longitude'),
        accuracy: @entangle('accuracy'),
        cameraActive: false,
        stream: null,
        hasWebcam: false,
        isDesktop: false,
        isSecure: window.isSecureContext,
        mapObj: null,
        markerObj: null,
        showFaceSuccess: false,
        showFaceError: false,
        faceMessage: '',
        faceApiLoaded: false,
        faceApiLoading: false,
        faceMatchChecking: false,
        faceCheckingTitle: 'Menganalisis Wajah...',
        faceCheckingDesc: 'Sistem sedang memverifikasi kemiripan selfie Anda dengan foto profil.',
        isUploadingPhoto: false,
        profileDescriptor: null,
        profileErrorDetail: '',
        profileFaceDescriptor: @entangle('profileFaceDescriptor'),

        init() {
            this.updateClock();
            setInterval(() => this.updateClock(), 1000);
            
            // Detect desktop vs mobile & webcam support
            this.isDesktop = !(/Mobi|Android|iPhone/i.test(navigator.userAgent));
            this.hasWebcam = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
            
            // Auto load location immediately
            this.initLocation();

            this.$watch('latitude', (val) => {
                if (val && this.longitude) {
                    this.renderMap();
                }
            });

            this.$watch('locStatus', (val) => {
                if (val === 'found') {
                    setTimeout(() => {
                        if (this.mapObj) {
                            this.mapObj.invalidateSize();
                        }
                    }, 300);
                }
            });

            this.$wire.on('face-check-result', (event) => {
                const data = event[0] || event;
                this.faceMessage = data.message;
                if (data.status === 'success') {
                    this.showFaceSuccess = true;
                } else {
                    this.showFaceError = true;
                }
            });
        },

        updateClock() {
            const now = new Date();
            this.currentTime = now.toTimeString().split(' ')[0].substring(0, 5);
        },

        async initFaceApi() {
            if (this.faceApiLoaded || this.faceApiLoading) return;
            this.faceApiLoading = true;
            try {
                if (typeof faceapi === 'undefined') {
                    await this.loadScript('https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js');
                }
                const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                await faceapi.nets.ssdMobilenetv1.loadFromUri(modelUrl);
                await faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl);
                await faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl);
                await faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl);
                
                this.faceApiLoaded = true;
                this.faceApiLoading = false;
                console.log('Face-api loaded successfully.');
            } catch (err) {
                console.error('Failed to load Face-API:', err);
                this.faceApiLoading = false;
            }
        },

        loadScript(src) {
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = src;
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        },

        downscaleImage(img, maxDim = 600) {
            const canvas = document.createElement('canvas');
            let width = img.naturalWidth || img.width || 600;
            let height = img.naturalHeight || img.height || 600;

            if (width > maxDim || height > maxDim) {
                if (width > height) {
                    height = Math.round((height * maxDim) / width);
                    width = maxDim;
                } else {
                    width = Math.round((width * maxDim) / height);
                    height = maxDim;
                }
            }

            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);
            return canvas;
        },

        async getProfileDescriptor() {
            if (this.profileDescriptor) return this.profileDescriptor;

            // Try to load pre-computed descriptor from database
            if (this.profileFaceDescriptor) {
                try {
                    let desc = this.profileFaceDescriptor;
                    if (typeof desc === 'string') {
                        desc = JSON.parse(desc);
                    }
                    if (Array.isArray(desc) && desc.length === 128) {
                        this.profileDescriptor = new Float32Array(desc);
                        console.log('Successfully loaded profile face descriptor from database cache.');
                        return this.profileDescriptor;
                    }
                } catch (e) {
                    console.warn('Failed to parse profileFaceDescriptor from DB, falling back to real-time detection:', e);
                }
            }
            
            const profileImg = document.getElementById('profilePhotoImg');
            if (!profileImg || !profileImg.src || profileImg.src === window.location.href || profileImg.src.endsWith('/')) {
                this.profileErrorDetail = 'Foto profil kosong atau belum diunggah.';
                return null;
            }

            // Dynamically construct an Image object in memory to ensure proper dimensions are loaded
            const tempImg = new Image();
            let isLoaded = false;
            await new Promise((resolve) => {
                tempImg.onload = () => {
                    isLoaded = true;
                    resolve();
                };
                tempImg.onerror = () => {
                    isLoaded = false;
                    resolve();
                };
                tempImg.src = profileImg.src;
                if (tempImg.complete && tempImg.naturalWidth) {
                    isLoaded = true;
                    resolve();
                }
            });

            if (!isLoaded || !tempImg.naturalWidth || !tempImg.naturalHeight) {
                console.warn('Profile image failed to load or has invalid dimensions.');
                this.profileErrorDetail = 'Gambar foto profil gagal dimuat oleh browser (Masalah format/dimensi).';
                return null;
            }

            // Force browser to decode the image fully before drawing on canvas
            try {
                if (typeof tempImg.decode === 'function') {
                    await tempImg.decode();
                }
            } catch (decodeErr) {
                console.warn('Image decode failed, proceeding anyway:', decodeErr);
            }

            // Downscale to max 600px to prevent WebGL/memory execution issues on high-res photos
            const scaledCanvas = this.downscaleImage(tempImg, 600);

            try {
                if (!this.faceApiLoaded) await this.initFaceApi();
                if (!this.faceApiLoaded) {
                    this.profileErrorDetail = 'Modul AI deteksi wajah gagal diinisialisasi.';
                    return null;
                }

                let detection = await faceapi.detectSingleFace(scaledCanvas)
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                if (!detection) {
                    console.warn('Face not detected with default backend. Retrying with CPU backend...');
                    try {
                        await faceapi.tf.setBackend('cpu');
                        await faceapi.tf.ready();
                        detection = await faceapi.detectSingleFace(scaledCanvas)
                            .withFaceLandmarks()
                            .withFaceDescriptor();
                    } catch (tfErr) {
                        console.error('Failed to set CPU backend:', tfErr);
                    }
                }

                // Secondary fallback: Tiny Face Detector
                if (!detection) {
                    console.warn('Face not detected with SSD. Retrying with Tiny Face Detector...');
                    try {
                        detection = await faceapi.detectSingleFace(scaledCanvas, new faceapi.TinyFaceDetectorOptions())
                            .withFaceLandmarks()
                            .withFaceDescriptor();
                    } catch (tinyErr) {
                        console.error('Failed to run Tiny Face Detector:', tinyErr);
                    }
                }

                if (detection) {
                    this.profileDescriptor = detection.descriptor;
                    
                    // Auto-cache the computed descriptor to database for next logins
                    try {
                        const descArray = Array.from(detection.descriptor);
                        this.$wire.saveProfileDescriptor(JSON.stringify(descArray));
                        console.log('Saved computed profile face descriptor to database.');
                    } catch (saveErr) {
                        console.error('Failed to save profile descriptor to DB:', saveErr);
                    }

                    return this.profileDescriptor;
                } else {
                    this.profileErrorDetail = 'Tidak ada wajah terdeteksi pada gambar foto profil. Silakan gunakan foto profil yang tegak, wajah terlihat jelas, dan pencahayaan cukup.';
                }
            } catch (err) {
                console.error('Error detecting profile face:', err);
                this.profileErrorDetail = 'Kesalahan deteksi: ' + err.message;
            }
            return null;
        },

        initLocation() {
            this.locStatus = 'finding';
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        this.latitude = position.coords.latitude;
                        this.longitude = position.coords.longitude;
                        this.accuracy = position.coords.accuracy;
                        this.locStatus = 'found';
                        this.renderMap();
                    },
                    (error) => {
                        console.error('GPS error:', error);
                        this.locStatus = 'error';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            } else {
                this.locStatus = 'error';
            }
        },

        renderMap() {
            this.$nextTick(() => {
                const mapContainer = document.getElementById('map');
                if (!mapContainer || !this.latitude || !this.longitude) return;

                const lat = parseFloat(this.latitude);
                const lng = parseFloat(this.longitude);

                if (!this.mapObj) {
                    this.mapObj = L.map('map', { zoomControl: false }).setView([lat, lng], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(this.mapObj);
                    
                    this.markerObj = L.marker([lat, lng]).addTo(this.mapObj)
                        .bindPopup('Lokasi Anda saat ini')
                        .openPopup();
                } else {
                    const newLatLng = new L.LatLng(lat, lng);
                    this.mapObj.setView(newLatLng, 16);
                    this.markerObj.setLatLng(newLatLng);
                }

                // Invalidate size to fix Leaflet map container rendering cut-off or grey area issue
                setTimeout(() => {
                    if (this.mapObj) {
                        this.mapObj.invalidateSize();
                    }
                }, 250);
            });
        },

        async startCamera(videoId) {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Kamera tidak didukung oleh browser Anda.');
                return;
            }

            // Lazy load Face-API and extract profile descriptor on-demand
            if (!this.faceApiLoaded) {
                this.faceCheckingTitle = 'Memuat Modul AI...';
                this.faceCheckingDesc = 'Mohon tunggu, sistem sedang mengunduh data modul pencocokan wajah dari server local.';
                this.faceMatchChecking = true;
                try {
                    await this.initFaceApi();
                    await this.getProfileDescriptor();
                } catch (err) {
                    console.error('Face-API lazy loading failed:', err);
                } finally {
                    this.faceMatchChecking = false;
                    // Reset to default texts
                    this.faceCheckingTitle = 'Menganalisis Wajah...';
                    this.faceCheckingDesc = 'Sistem sedang memverifikasi kemiripan selfie Anda dengan foto profil.';
                }
            }

            this.cameraActive = true;
            this.$nextTick(() => {
                navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user' },
                    audio: false
                })
                .then(stream => {
                    this.stream = stream;
                    const video = document.getElementById(videoId);
                    if (video) {
                        video.srcObject = stream;
                        video.play();
                    }
                })
                .catch(err => {
                    console.error('Camera init error:', err);
                    alert('Gagal mengakses kamera. Silakan pastikan izin kamera diaktifkan.');
                    this.cameraActive = false;
                });
            });
        },

        capturePhoto(videoId, fieldName) {
            const video = document.getElementById(videoId);
            if (!video) return;

            let vWidth = video.videoWidth || 640;
            let vHeight = video.videoHeight || 480;
            
            // Downscale to prevent giant Base64 payload and 500 server errors
            let targetWidth = vWidth;
            let targetHeight = vHeight;
            const maxDim = 800; // Cap to 800px

            if (targetWidth > maxDim || targetHeight > maxDim) {
                if (targetWidth > targetHeight) {
                    targetHeight = Math.round((targetHeight * maxDim) / targetWidth);
                    targetWidth = maxDim;
                } else {
                    targetWidth = Math.round((targetWidth * maxDim) / targetHeight);
                    targetHeight = maxDim;
                }
            }

            const canvas = document.createElement('canvas');
            canvas.width = targetWidth;
            canvas.height = targetHeight;
            
            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Lower quality slightly to ensure file is small (0.7 is plenty good for backend face matching)
            const dataUrl = canvas.toDataURL('image/jpeg', 0.7);

            if (this.stream) {
                this.stream.getTracks().forEach(track => track.stop());
                this.stream = null;
            }
            this.cameraActive = false;

            // Convert Base64 dataURL to a File object for Livewire upload support
            const arr = dataUrl.split(',');
            const mime = arr[0].match(/:(.*?);/)[1];
            const bstr = atob(arr[1]);
            let n = bstr.length;
            const u8arr = new Uint8Array(n);
            while (n--) {
                u8arr[n] = bstr.charCodeAt(n);
            }
            const blob = new Blob([u8arr], { type: mime });
            const file = new File([blob], fieldName + '.jpg', { type: mime });

            // Start Face Matching Comparison in Browser
            this.faceMatchChecking = true;

            const img = new Image();
            img.onload = async () => {
                try {
                    if (!this.faceApiLoaded) {
                        await this.initFaceApi();
                    }
                    if (!this.faceApiLoaded) {
                        this.faceMessage = 'Gagal memuat modul pendeteksi wajah. Silakan periksa koneksi internet Anda.';
                        this.showFaceError = true;
                        this.faceMatchChecking = false;
                        return;
                    }

                    // Ensure dimensions are populated and valid numbers for Face-API
                    img.width = img.naturalWidth || video.videoWidth || 640;
                    img.height = img.naturalHeight || video.videoHeight || 480;

                    // Force decode for selfie image
                    try {
                        if (typeof img.decode === 'function') {
                            await img.decode();
                        }
                    } catch (dErr) {}

                    // Downscale the captured selfie too (reduced to 320px for faster processing on low-end devices)
                    const scaledSelfieCanvas = this.downscaleImage(img, 320);

                    // Get profile photo descriptor
                    const profileDesc = await this.getProfileDescriptor();
                    if (!profileDesc) {
                        this.faceMessage = 'Pencocokan wajah gagal! ' + (this.profileErrorDetail || 'Tidak dapat mendeteksi wajah pada foto profil Anda. Pastikan foto profil Anda valid.');
                        this.showFaceError = true;
                        this.faceMatchChecking = false;
                        this.$wire.set('faceMatchResult', 'mismatched');
                        return;
                    }


                    // Detect face in captured selfie using Tiny Face Detector first (very fast on mobile)
                    let detection = null;
                    try {
                        detection = await faceapi.detectSingleFace(scaledSelfieCanvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }))
                            .withFaceLandmarks()
                            .withFaceDescriptor();
                    } catch (tinyErr) {
                        console.warn('Tiny Face Detector error, falling back to SSD:', tinyErr);
                    }

                    // Primary fallback: SSD MobileNet V1
                    if (!detection) {
                        console.warn('Face not detected on selfie with Tiny Face Detector. Retrying with SSD...');
                        try {
                            detection = await faceapi.detectSingleFace(scaledSelfieCanvas)
                                .withFaceLandmarks()
                                .withFaceDescriptor();
                        } catch (ssdErr) {
                            console.error('Failed to run SSD Detector:', ssdErr);
                        }
                    }

                    // Secondary fallback: CPU backend
                    if (!detection) {
                        console.warn('Face not detected with default backends. Retrying with CPU backend...');
                        try {
                            await faceapi.tf.setBackend('cpu');
                            await faceapi.tf.ready();
                            detection = await faceapi.detectSingleFace(scaledSelfieCanvas)
                                .withFaceLandmarks()
                                .withFaceDescriptor();
                        } catch (tfErr) {
                            console.error('Failed to set CPU backend:', tfErr);
                        }
                    }

                    if (!detection) {
                        this.faceMessage = 'Wajah tidak terdeteksi! Pastikan wajah Anda terlihat jelas di kamera dan tidak tertutup.';
                        this.showFaceError = true;
                        this.faceMatchChecking = false;
                        this.$wire.set('faceMatchResult', 'mismatched');
                        return;
                    }

                    // Calculate distance (standard Face-API euclidean distance)
                    const distance = faceapi.euclideanDistance(profileDesc, detection.descriptor);
                    const similarity = Math.round((1 - distance) * 100);

                    // Threshold: standard is < 0.6. We use 0.58 for higher accuracy.
                    const isMatch = distance < 0.58;

                    if (isMatch) {
                        this.faceMessage = `Wajah terverifikasi cocok! Tingkat kemiripan: ${similarity}%`;
                        this.showFaceSuccess = true;
                        this.faceMatchChecking = false;
                        this.$wire.set('faceMatchResult', 'matched');
                        this.$wire.set('faceMatchMessage', this.faceMessage);

                        // Upload to Livewire
                        this.uploadFile(file, fieldName);
                    } else {
                        this.faceMessage = `Wajah tidak cocok! Kemiripan hanya ${similarity}%. Pastikan Anda melakukan absensi sendiri.`;
                        this.showFaceError = true;
                        this.faceMatchChecking = false;
                        this.$wire.set('faceMatchResult', 'mismatched');
                    }
                } catch (err) {
                    console.error('Error during face comparison:', err);
                    this.faceMessage = 'Terjadi kesalahan saat mencocokkan wajah. Silakan coba lagi.';
                    this.showFaceError = true;
                    this.faceMatchChecking = false;
                }
            };
            img.src = dataUrl;
        },

        uploadFile(file, fieldName) {
            this.isUploadingPhoto = true;
            this.$wire.upload(fieldName, file, 
                (uploadedFilename) => {
                    console.log('Upload success:', uploadedFilename);
                    this.isUploadingPhoto = false;
                }, 
                (error) => {
                    console.error('Upload error:', error);
                    this.isUploadingPhoto = false;
                    alert('Gagal mengupload foto selfie. Silakan coba lagi.');
                }
            );
        },

        uploadDocument(event, fieldName) {
            const file = event.target.files[0];
            if (!file) return;
            @this.upload(fieldName, file, 
                (uploadedFilename) => {
                    console.log('Upload success:', uploadedFilename);
                }, 
                (error) => {
                    console.error('Upload error:', error);
                }
            );
        }
    }
}
</script>
