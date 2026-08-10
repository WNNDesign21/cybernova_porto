{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- CLOCK LOCATION DETECT & MAP                                --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<!-- GPS Status & Validation -->
@if($requiresGps)
<div>
    <div class="flex items-center justify-between mb-2">
        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Validasi Lokasi (GPS)</label>
        <span x-show="locStatus === 'finding'" class="text-[10px] text-amber-600 font-bold flex items-center gap-1">
            <span class="w-2.5 h-2.5 border-2 border-amber-600 border-t-transparent rounded-full animate-spin"></span>
            Mencari...
        </span>
        <span x-show="locStatus === 'found'" class="text-[10px] text-emerald-600 font-bold">✅ Lokasi Ditemukan</span>
        <span x-show="locStatus === 'error'" class="text-[10px] text-red-500 font-bold">❌ Gagal Akses GPS</span>
    </div>

    <div x-show="locStatus !== 'found'" class="mb-3">
        <button type="button" @click="initLocation()" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-2xl font-black text-xs cursor-pointer shadow-md flex items-center justify-center gap-1.5 transition-colors">
            🛰️ Deteksi Lokasi Saya (GPS)
        </button>
    </div>

    <div x-show="locStatus === 'found' && latitude && longitude" wire:ignore class="mb-3 rounded-3xl overflow-hidden border border-slate-200 shadow-sm" style="height: 180px; position: relative; z-index: 10;">
        <div id="map" style="width: 100%; height: 100%;"></div>
    </div>

    {{-- Geofence Radius Indicator --}}
    @if($outlet && $outlet->coord_lat && $outlet->coord_long)
    @php
        $outLat = (float)$outlet->coord_lat;
        $outLng = (float)$outlet->coord_long;
        $radius = $outlet->radius_check ?? 100;
    @endphp
    <div x-show="locStatus === 'found' && latitude && longitude"
         x-data="{
            outLat: {{ $outLat }},
            outLng: {{ $outLng }},
            radius: {{ $radius }},
            distanceM: null,
            calcDistance(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const dLat = (lat2-lat1)*Math.PI/180;
                const dLon = (lon2-lon1)*Math.PI/180;
                const a = Math.sin(dLat/2)*Math.sin(dLat/2)+
                          Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*
                          Math.sin(dLon/2)*Math.sin(dLon/2);
                return Math.round(R*2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a)));
            },
            update(lat, lng) {
                if (lat && lng) this.distanceM = this.calcDistance(parseFloat(lat), parseFloat(lng), this.outLat, this.outLng);
            }
         }"
         x-init="
            update(latitude, longitude);
            $watch('latitude', v => update(v, longitude));
            $watch('longitude', v => update(latitude, v));
         "
         class="mb-4">
        <div :class="distanceM <= radius ? 'bg-emerald-50 border-emerald-300' : 'bg-red-50 border-red-300'"
             class="flex items-center gap-3 px-4 py-3 rounded-2xl border font-bold text-xs">
            <div :class="distanceM <= radius ? 'bg-emerald-500' : 'bg-red-500'" class="w-9 h-9 rounded-full flex items-center justify-center text-white flex-shrink-0 text-base">
                <span x-text="distanceM <= radius ? '✓' : '✕'"></span>
            </div>
            <div class="flex-1">
                <div :class="distanceM <= radius ? 'text-emerald-900' : 'text-red-900'" class="font-black text-xs">
                    <span x-text="distanceM <= radius ? '✅ Anda berada di dalam area outlet' : '❌ Anda di luar area outlet'"></span>
                </div>
                <div class="text-[10px] font-semibold mt-0.5 opacity-75">
                    Jarak: <span x-text="distanceM"></span> meter &nbsp;·&nbsp; Batas: {{ $radius }} meter
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endif
