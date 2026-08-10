<?php

use Livewire\Component;
use App\Models\Attendance;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $latitude;
    public $longitude;
    public $photo;
    public $isWithinRadius = false;
    public $status = 'Checking location...';

    public function checkLocation($lat, $lng)
    {
        $this->latitude = $lat;
        $this->longitude = $lng;

        $employee = Auth::user()->employee;
        $outlet = $employee->outlet;

        // Calculate distance (Haversine formula simplified)
        $distance = $this->calculateDistance($lat, $lng, $outlet->coord_lat, $outlet->coord_long);
        
        $this->isWithinRadius = $distance <= $outlet->radius_check;
        $this->status = $this->isWithinRadius 
            ? "Location Verified: You are at {$outlet->name}" 
            : "Too far from outlet ({$distance}m away). Must be < {$outlet->radius_check}m.";
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return round($earthRadius * $c);
    }

    public function clockIn($photoData)
    {
        if (!$this->isWithinRadius) return;

        $employee = Auth::user()->employee;
        
        Attendance::create([
            'employee_id' => $employee->id,
            'clock_in' => now(),
            'lat_long' => "{$this->latitude},{$this->longitude}",
            'photo_path' => 'mocked_selfie_path.jpg', // In real app, store the $photoData
            'status' => 'present'
        ]);

        session()->flash('message', 'Clock-in successful!');
    }
};
?>

<div class="premium-card">
    <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">GPS Geofencing Attendance</h2>
    
    <div x-data="{ 
        init() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((pos) => {
                    $wire.checkLocation(pos.coords.latitude, pos.coords.longitude);
                });
            }
        }
    }">
        <p style="color: {{ $isWithinRadius ? 'var(--success)' : 'var(--danger)' }}; font-weight: 600;">
            {{ $status }}
        </p>

        <div style="margin-top: 1.5rem; border: 2px dashed var(--glass-border); border-radius: 1rem; height: 200px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.2);">
            <p style="color: var(--text-muted);">[ Camera View for Biometric Selfie ]</p>
        </div>

        @if($isWithinRadius)
        <button wire:click="clockIn('dummy_data')" class="btn-premium" style="width: 100%; margin-top: 1.5rem;">
            Verify Identity & Clock-in
        </button>
        @else
        <button disabled class="btn-premium" style="width: 100%; margin-top: 1.5rem; opacity: 0.5; cursor: not-allowed;">
            Out of Range
        </button>
        @endif
    </div>

    @if (session()->has('message'))
        <div style="margin-top: 1rem; color: var(--success); font-size: 0.875rem;">
            {{ session('message') }}
        </div>
    @endif
</div>