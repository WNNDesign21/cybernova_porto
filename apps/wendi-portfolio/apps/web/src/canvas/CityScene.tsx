import React from 'react';
import { FutureCityLoader } from './FutureCityLoader';
import { CityTraffic } from './CityTraffic';
import { CityLamps } from './CityLamps';
import { AtmosphericSky } from './AtmosphericSky';
import { CityRoadFloor } from './CityRoadFloor';

interface CitySceneProps {
  scrollProgress: number;
  onCityReady?: () => void;
  isDark?: boolean;
  isMobile?: boolean;
}

// CityScene — Futuristic Architectural Metropolis
// Seamlessly toggles between Pristine Daylight Architecture and Living Cyber Night Mode.
export const CityScene: React.FC<CitySceneProps> = ({ 
  scrollProgress, 
  onCityReady,
  isDark = false,
  isMobile = false,
}) => {
  return (
    <>
      {/* ── REALISTIC ATMOSPHERIC SKY & CELESTIAL METEORS ────────── */}
      <AtmosphericSky isDark={isDark} isMobile={isMobile} />

      {/* ── HIGH-PERFORMANCE NIGHT ARCHITECTURAL ILLUMINATION ─────── */}
      {/* 1. Sky Hemisphere Light */}
      <hemisphereLight
        color="#38bdf8"
        groundColor="#020617"
        intensity={0.65}
      />

      {/* 2. Ambient Base */}
      <ambientLight intensity={0.45} color="#0f172a" />

      {/* 3. Primary Key Light (Moonlight & High-Rise Angle) */}
      <directionalLight
        position={[-50, 110, -40]}
        intensity={1.8}
        color="#e2e8f0"
      />

      {/* 4. Secondary Fill Light (Cyan City Horizon) */}
      <directionalLight
        position={[60, 80, 50]}
        intensity={1.0}
        color="#0284c7"
      />

      {/* ── REALISTIC ASPHALT ROADWAYS & URBAN PAVEMENT ─────────── */}
      <CityRoadFloor isDark={isDark} />

      {/* ── HIGH-TECH FUTURE CITY 3D METROPOLIS ────────────────────────── */}
      <FutureCityLoader onReady={onCityReady} isDark={isDark} isMobile={isMobile} />

      {/* ── LIVING URBAN ILLUMINATION (Enhanced in Dark Mode, subtle in Light Mode) ── */}
      <CityLamps isDark={isDark} />
      <CityTraffic />
    </>
  );
};
