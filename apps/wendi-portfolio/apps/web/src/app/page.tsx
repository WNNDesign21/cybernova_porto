'use client';

import React, { useEffect, useState } from 'react';
import { CanvasRoot }          from '../canvas/CanvasRoot';
import { SamuraiScene }        from '../canvas/SamuraiScene';
import { SceneTypography }     from '../components/SceneTypography';
import { ContactTerminal }     from '../components/ContactTerminal';
import { GrandEntranceLoader } from '../components/GrandEntranceLoader';
import { useVirtualScroll }    from '../hooks/useVirtualScroll';
import { useEngineConfig }     from '../hooks/useEngineConfig';
import { fetchManifest, ManifestData } from '../lib/api';

import { WebGLErrorBoundary } from '../components/WebGLErrorBoundary';

export default function MasterViewportPage() {
  const { progress } = useVirtualScroll();
  const { config }   = useEngineConfig();
  const [manifest, setManifest] = useState<ManifestData | null>(null);
  const [isMeshReady, setIsMeshReady] = useState(false);
  const [isRevealed, setIsRevealed]   = useState(false);
  const [activeMode, setActiveMode]   = useState<'city' | 'ronin'>('city');
  const isDark                        = true; // Dark mode adalah tema utama permanen

  useEffect(() => {
    fetchManifest().then(data => setManifest(data));

    // Hard safety timeout: guarantees loading screen unlocks seamlessly even on slow GPU/iGPU
    const fallbackTimer = setTimeout(() => {
      setIsMeshReady(true);
    }, 2800);

    return () => clearTimeout(fallbackTimer);
  }, []);

  return (
    <main 
      className="relative w-screen h-screen overflow-hidden bg-[#010204] select-none"
    >
      {/* ── MINIMALIST FLOATING MODE SWITCHER (Top Right) ── */}
      <div className="fixed top-4 right-4 sm:top-5 sm:right-6 z-50 pointer-events-auto">
        <div className="inline-flex items-center p-1 bg-black/60 backdrop-blur-lg border border-white/15 rounded-full shadow-xl">
          <button
            onClick={() => setActiveMode('city')}
            title="Switch to Metropolis Mode"
            className={`flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium transition-all duration-300 ${
              activeMode === 'city'
                ? 'bg-sky-500 text-black font-semibold shadow-[0_0_10px_rgba(56,189,248,0.5)]'
                : 'text-white/60 hover:text-white'
            }`}
          >
            <span>🏙️</span>
            <span className="hidden sm:inline text-[11px]">City</span>
          </button>

          <button
            onClick={() => setActiveMode('ronin')}
            title="Switch to Ronin Mode"
            className={`flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium transition-all duration-300 ${
              activeMode === 'ronin'
                ? 'bg-amber-500 text-black font-semibold shadow-[0_0_10px_rgba(245,158,11,0.5)]'
                : 'text-white/60 hover:text-white'
            }`}
          >
            <span>⚔️</span>
            <span className="hidden sm:inline text-[11px]">Ronin</span>
          </button>
        </div>
      </div>

      {/* ── MODE 1: METROPOLIS ── */}
      {activeMode === 'city' && (
        <>
          {/* Luxurious Architectural Loading Screen with Real-Time Progress synced to WebGL Mesh */}
          <GrandEntranceLoader 
            isCityReady={isMeshReady} 
            onLoaded={() => setIsRevealed(true)} 
          />

          {/* 3D Seamless Metropolis Canvas with Smooth Cinematic Entrance */}
          <div 
            className={`w-full h-full transition-all duration-1000 ease-out ${
              isRevealed 
                ? 'opacity-100 scale-100 filter-none' 
                : 'opacity-0 scale-[1.04] filter blur-md'
            }`}
            style={{
              transitionDuration: '1200ms',
              transitionTimingFunction: 'cubic-bezier(0.16, 1, 0.3, 1)',
            }}
          >
            <CanvasRoot
              scrollProgress={progress}
              cameraDamping={config.camera_damping}
              onCityReady={() => setIsMeshReady(true)}
              isDark={isDark}
            />
          </div>

          {/* 5-Sector Editorial Typography Overlay */}
          <div
            className={`transition-opacity duration-1000 delay-300 ${
              isRevealed ? 'opacity-100' : 'opacity-0'
            }`}
          >
            <SceneTypography
              progress={progress}
              profile={manifest?.profile}
              isDark={isDark}
            />
            {/* Contact Transmission Terminal */}
            <ContactTerminal progress={progress} isDark={isDark} />
          </div>
        </>
      )}

      {/* ── MODE 2: THE RONIN (SAMURAI UNIVERSE) ── */}
      {activeMode === 'ronin' && (
        <div className="w-full h-full animate-fadeIn transition-opacity duration-700">
          <SamuraiScene />
        </div>
      )}
    </main>
  );
}
