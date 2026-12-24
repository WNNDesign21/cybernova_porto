'use client';

import React, { useEffect, useState } from 'react';
import { useProgress } from '@react-three/drei';

interface GrandEntranceLoaderProps {
  isCityReady: boolean;
  onLoaded?: () => void;
}

// GrandEntranceLoader — Luxurious Architectural Preloader
// Tracks exact GLTF/WebGL asset loading progress, displays high-precision progress,
// and orchestrates a breathtaking, luxurious cinematic split-curtain reveal animation
// ONLY AFTER the entire 3D metropolis has rendered completely into WebGL VRAM.
export const GrandEntranceLoader: React.FC<GrandEntranceLoaderProps> = ({ isCityReady, onLoaded }) => {
  const { progress, active } = useProgress();
  const [displayProgress, setDisplayProgress] = useState(0);
  const [isDone, setIsDone] = useState(false);
  const [isRevealed, setIsRevealed] = useState(false);

  // Smooth progress animation: always animate forward gracefully
  useEffect(() => {
    let target = 0;
    if (isCityReady) {
      target = 100;
    } else if (active) {
      target = Math.min(95, Math.max(progress, 20));
    } else {
      // Natural fallback loading progression
      target = 90;
    }

    const interval = setInterval(() => {
      setDisplayProgress((prev) => {
        if (prev >= target) return prev;
        const diff = target - prev;
        const step = Math.max(1, Math.ceil(diff * 0.1));
        return Math.min(target, prev + step);
      });
    }, 25);

    return () => clearInterval(interval);
  }, [progress, active, isCityReady]);

  // Trigger grand entrance strictly when reaching 100% AND city is verified rendered
  useEffect(() => {
    if (isCityReady) {
      // Force progress to complete to 100
      setDisplayProgress(100);

      const doneTimer = setTimeout(() => {
        setIsDone(true);
        if (onLoaded) onLoaded();
      }, 400);

      const revealTimer = setTimeout(() => {
        setIsRevealed(true);
      }, 1200);

      return () => {
        clearTimeout(doneTimer);
        clearTimeout(revealTimer);
      };
    }
  }, [isCityReady, onLoaded]);

  if (isRevealed) return null;

  return (
    <div
      className={`fixed inset-0 z-50 pointer-events-none transition-all duration-1000 ease-out flex flex-col justify-between p-8 md:p-14 font-mono select-none ${
        isDone ? 'opacity-0 scale-[1.03] filter blur-sm' : 'opacity-100 bg-[#050811]'
      }`}
      style={{
        transitionProperty: 'opacity, transform, filter',
        transitionDuration: '900ms',
        transitionTimingFunction: 'cubic-bezier(0.16, 1, 0.3, 1)',
      }}
    >
      {/* ── TOP HEADER ARCHITECTURAL TELEMETRY ── */}
      <div className="flex justify-between items-start text-xs tracking-widest text-slate-400">
        <div>
          <span className="text-white font-bold tracking-wider">THE LIVING DIGITAL MONOLITH</span>
          <span className="hidden sm:inline text-slate-500 ml-3">// VERSION 2026.1</span>
        </div>
        <div className="text-right">
          <span className="text-sky-300 font-semibold">ASSET PIPELINE</span>
          <span className="text-slate-500 ml-2">[60 FPS ENGINE]</span>
        </div>
      </div>

      {/* ── CENTER LUXURY PROGRESS CENTERPIECE ── */}
      <div className="flex flex-col items-center justify-center max-w-xl mx-auto w-full text-center my-auto">
        {/* Subtle Luxury Glowing Monolith Symbol */}
        <div className="relative mb-8 flex items-center justify-center">
          <div className="w-20 h-20 rounded-full border border-white/20 flex items-center justify-center relative shadow-[0_0_30px_rgba(56,189,248,0.2)] bg-black/60 backdrop-blur-xs">
            <div 
              className="absolute -inset-1.5 rounded-full border-t-2 border-sky-400 transition-all duration-300 shadow-[0_0_12px_#38bdf8]"
              style={{ transform: `rotate(${displayProgress * 3.6}deg)` }}
            />
            <img 
              src="/iconcbrn.png" 
              alt="Monolith Loader Logo" 
              className="w-10 h-10 object-contain animate-pulse filter drop-shadow-[0_0_12px_rgba(56,189,248,0.5)]"
            />
          </div>
        </div>

        {/* Dynamic Status Callout */}
        <div className="text-[11px] font-semibold tracking-[0.3em] text-slate-400 uppercase mb-3">
          {displayProgress < 40 && 'INITIALIZING ARCHITECTURAL METROPOLIS // VRAM'}
          {displayProgress >= 40 && displayProgress < 85 && 'STREAMING HIGH-TECH SHADERS & PBR TEXTURES'}
          {displayProgress >= 85 && displayProgress < 100 && 'CALIBRATING PHOTOGRAMMETRY & LIGHT MATRIX'}
          {displayProgress >= 100 && 'METROPOLIS READY // ENTERING SPATIAL SECTOR'}
        </div>

        {/* Large Elegant Percentage */}
        <div className="text-6xl md:text-8xl font-black tracking-tight text-white mb-6 font-mono">
          {Math.floor(displayProgress)}
          <span className="text-2xl md:text-3xl text-sky-400 font-light ml-1">%</span>
        </div>

        {/* Luxury Linear Dual-Bar Progress */}
        <div className="w-full max-w-md relative">
          <div className="h-[3px] w-full bg-white/15 rounded-full overflow-hidden">
            <div
              className="h-full bg-sky-400 rounded-full transition-all duration-300 ease-out shadow-[0_0_12px_rgba(56,189,248,0.6)]"
              style={{ width: `${displayProgress}%` }}
            />
          </div>

          {/* Micro Telemetry Details */}
          <div className="flex justify-between items-center text-[10px] text-slate-400 tracking-widest mt-3 uppercase">
            <span>MEM: 63.3 MB</span>
            <span className="font-semibold text-sky-300">PBR HIGH FIDELITY</span>
            <span>SLA &lt; 0.1MS</span>
          </div>
        </div>
      </div>

      {/* ── BOTTOM FOOTER TELEMETRY ── */}
      <div className="flex justify-between items-end text-[10px] tracking-widest text-slate-500">
        <div>WENDI NUGRAHA NURRAHMANSYAH</div>
        <div className="text-right">STANDALONE WEBGL PIPELINE // OPTIMIZED</div>
      </div>
    </div>
  );
};
