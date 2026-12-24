'use client';

import React from 'react';
import { Html } from '@react-three/drei';

interface SpatialTrackingSector1Props {
  scrollProgress: number;
}

// SpatialTrackingSector1 — After Effects 3D Camera Tracking Typography
// Zero cards. Text elements are anchored directly in 3D world space at building coordinates:
// - Projected onto architectural building facades with accurate yaw/pitch angles
// - Renders crisp vector Arial typography
// - Parallaxes and recedes naturally with camera flight
export const SpatialTrackingSector1: React.FC<SpatialTrackingSector1Props> = ({ scrollProgress }) => {
  // Sector 1 Active Range (Scroll progress: 0.00 to 0.22)
  const fade = (s: number, peak: number, e: number) => {
    if (scrollProgress < s || scrollProgress > e) return 0;
    if (scrollProgress <= peak) return (scrollProgress - s) / (peak - s);
    return 1 - (scrollProgress - peak) / (e - peak);
  };

  const opacity = fade(-0.02, 0.07, 0.22);
  if (opacity <= 0.01) return null;

  return (
    <group position={[0, 0, 0]}>
      {/* ── TRACK 1: MEGA NAME BANNER (SCREEN LEFT SIGHTLINE) ── */}
      {/* Placed at X: 11, Y: 46, Z: -48 with crisp contrast */}
      <group position={[11.0, 46.0, -48.0]} rotation={[-0.03, Math.PI + 0.10, 0.0]}>
        <Html
          transform
          distanceFactor={44}
          center
          style={{
            opacity,
            transition: 'opacity 300ms ease-out',
            pointerEvents: 'none',
            userSelect: 'none',
          }}
        >
          <div className="w-[540px] font-sans text-left">
            {/* 3D Motion Tracker Anchor Indicator */}
            <div className="flex items-center gap-2 mb-2 text-slate-900 text-[11px] font-black tracking-widest uppercase">
              <span className="w-2.5 h-2.5 border-2 border-slate-950 flex items-center justify-center bg-white shadow-xs">
                <span className="w-1 h-1 bg-slate-950" />
              </span>
              <span className="drop-shadow-[0_1px_4px_rgba(255,255,255,1)]">
                TRACK_NODE_01 // METROPOLIS WEST ELEVATION
              </span>
            </div>

            {/* Impressive Giant Name with Crisp White Aura for 100% Readability */}
            <h1 
              className="text-5xl font-black text-slate-950 tracking-tight leading-[0.92]"
              style={{
                textShadow: '0 0 16px rgba(255,255,255,1), 0 0 8px rgba(255,255,255,1), 2px 2px 0 #ffffff, -2px -2px 0 #ffffff, 2px -2px 0 #ffffff, -2px 2px 0 #ffffff'
              }}
            >
              WENDI NUGRAHA
              <br />
              <span className="text-slate-900 font-extrabold text-4xl">
                NURRAHMANSYAH
              </span>
            </h1>

            {/* Sub-Headline Specialty Tag */}
            <div className="mt-3 flex items-center gap-2.5">
              <span className="bg-slate-950 text-white font-extrabold text-[11px] px-3.5 py-1 tracking-wider uppercase shadow-md">
                SYSTEM ARCHITECT
              </span>
              <span 
                className="text-slate-950 font-black text-xs tracking-wider uppercase"
                style={{ textShadow: '0 0 6px #ffffff, 1px 1px 0 #ffffff' }}
              >
                &amp; FULL-STACK ENGINEER
              </span>
            </div>
          </div>
        </Html>
      </group>

      {/* ── TRACK 2: DETAILED PROFESSIONAL BIO (SCREEN RIGHT SIGHTLINE) ── */}
      {/* Positioned at X: -18, Y: 28, Z: -36 with crisp contrast */}
      <group position={[-18.0, 28.0, -36.0]} rotation={[-0.03, Math.PI - 0.12, 0.0]}>
        <Html
          transform
          distanceFactor={40}
          center
          style={{
            opacity,
            transition: 'opacity 300ms ease-out',
            pointerEvents: 'none',
            userSelect: 'none',
          }}
        >
          <div className="w-[450px] font-sans text-left">
            {/* Technical Header Line */}
            <div className="border-b-2 border-slate-950 pb-1 mb-2 flex justify-between items-center">
              <span 
                className="text-[11px] font-black text-slate-950 tracking-widest uppercase"
                style={{ textShadow: '0 0 6px #ffffff' }}
              >
                EXECUTIVE DOSSIER // CORE OVERVIEW
              </span>
              <span className="text-[10px] font-black text-slate-900 bg-white/95 px-2 py-0.5 border border-slate-300">
                PROVEN IMPACT
              </span>
            </div>

            {/* Paragraph 1 */}
            <p 
              className="text-[13.5px] font-extrabold text-slate-950 leading-snug"
              style={{
                textShadow: '0 0 12px rgba(255,255,255,1), 0 0 6px rgba(255,255,255,1), 1px 1px 0 #ffffff, -1px -1px 0 #ffffff'
              }}
            >
              Arsitek Sistem dan Full-Stack Engineer berpengalaman yang menguasai ekosistem dari optimasi sistem tingkat rendah (Linux &amp; IoT) hingga mikroservis Golang dan keamanan aplikasi.
            </p>

            {/* Paragraph 2 */}
            <p 
              className="mt-2 text-[11.5px] font-bold text-slate-900 leading-snug"
              style={{
                textShadow: '0 0 10px rgba(255,255,255,1), 0 0 4px rgba(255,255,255,0.9), 1px 1px 0 #ffffff'
              }}
            >
              Berfokus pada efisiensi brutal dan eksekusi presisi, saya memiliki rekam jejak dalam merancang infrastruktur IT berskala besar: mulai dari sistem ERP multi-outlet, modul absensi digital berbasis biometrik facial recognition dan barcode, core banking, hingga platform analisis psikometri berbasis data untuk rekomendasi karier dan pendidikan.
            </p>

            {/* Paragraph 3 Mandate */}
            <p 
              className="mt-2 text-[10.5px] font-black text-slate-950 tracking-wide uppercase border-l-2 border-slate-950 pl-2 bg-white/80 py-0.5"
              style={{ textShadow: '0 0 4px #ffffff' }}
            >
              Menghadirkan standar rekayasa perangkat lunak tanpa kompromi untuk menyelesaikan tantangan bisnis paling kompleks dan krusial.
            </p>
          </div>
        </Html>
      </group>

      {/* ── TRACK 3: HUD CALLOUT DATA ANCHORS (FLOATING 3D PINS) ── */}
      {/* Pin 1: Low Latency Callout floating above central highway */}
      <group position={[-8.0, 36.0, -32.0]} rotation={[0, Math.PI - 0.1, 0]}>
        <Html
          transform
          distanceFactor={32}
          center
          style={{
            opacity,
            transition: 'opacity 300ms ease-out',
            pointerEvents: 'none',
            userSelect: 'none',
          }}
        >
          <div className="font-sans flex items-center gap-2">
            <span className="w-2.5 h-2.5 rounded-full bg-slate-950 animate-ping" />
            <div className="border-l-2 border-slate-950 pl-2 text-left bg-white/90 py-0.5 pr-2">
              <div className="text-[9px] font-black text-slate-800 tracking-wider">CRITICAL SLA</div>
              <div className="text-xs font-black text-slate-950 leading-none">&lt; 0.5ms LATENCY</div>
            </div>
          </div>
        </Html>
      </group>

      {/* Pin 2: Biometrics Enterprise Callout on far east side */}
      <group position={[38.0, 36.0, -42.0]} rotation={[0, Math.PI + 0.3, 0]}>
        <Html
          transform
          distanceFactor={34}
          center
          style={{
            opacity,
            transition: 'opacity 300ms ease-out',
            pointerEvents: 'none',
            userSelect: 'none',
          }}
        >
          <div className="font-sans flex items-center gap-2">
            <span className="w-2.5 h-2.5 rounded-full bg-slate-950 animate-pulse" />
            <div className="border-l-2 border-slate-950 pl-2 text-left bg-white/90 py-0.5 pr-2">
              <div className="text-[9px] font-black text-slate-800 tracking-wider">ENTERPRISE SCALE</div>
              <div className="text-xs font-black text-slate-950 leading-none">BIOMETRIC AI &amp; ERP</div>
            </div>
          </div>
        </Html>
      </group>
    </group>
  );
};
