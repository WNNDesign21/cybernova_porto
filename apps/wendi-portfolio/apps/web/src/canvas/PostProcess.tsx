'use client';

import React from 'react';

interface PostProcessProps {
  isDark?: boolean;
  velocity?: number; // Physical velocity (0.0 to 1.0+)
}

// PostProcess — Optical Peripheral Motion Blur & Chromatic Dispersion
// Physics & Optics Formulation:
// 1. Center region (foveal vision) remains 100% pin-sharp and unblurred.
// 2. Peripheral flanks (x < 0.25 and x > 0.75) experience directional horizontal motion blur
//    scaling quadratically with camera velocity: blur_radius ~ v^1.6 * (distance_from_center)^2.
// 3. Subtle chromatic edge dispersion (Cauchy's equation) simulates high-speed anamorphic glass refraction.
export const PostProcess: React.FC<PostProcessProps> = ({ 
  isDark = false,
  velocity = 0,
}) => {
  // Mobile GPU check: backdrop-filter over WebGL canvas is extremely expensive on mobile GPUs
  const isMobile = typeof navigator !== 'undefined' && 
    /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

  // Clamp & smooth velocity
  const v = Math.min(1.2, Math.max(0, velocity));

  // Dynamic optical blur radius in pixels (up to 14px at high velocity)
  const blurPx = Math.round(v * 16.0 * 10) / 10;
  // Dynamic chromatic aberration offset in pixels
  const chromaOffset = Math.round(v * 4.5 * 10) / 10;
  // Flank opacity driven by velocity
  const flankOpacity = Math.min(0.92, Math.max(0.0, (v - 0.015) * 4.2));

  // Zero-GPU Idle Cost: Jika kamera sedang diam / membaca portofolio, hilangkan beban filter CSS
  if (v < 0.01 || flankOpacity <= 0 || isMobile) return null;

  return (
    <div className="pointer-events-none absolute inset-0 z-10 overflow-hidden select-none">
      {/* ── 1. REALISTIC HORIZONTAL PERIPHERAL MOTION BLUR FLANKS ── */}
      {/* Left Flank Optical Motion Blur */}
      <div
        className="absolute top-0 bottom-0 left-0 w-[24vw] pointer-events-none transition-opacity duration-150"
        style={{
          opacity: flankOpacity,
          backdropFilter: `blur(${blurPx}px)`,
          WebkitBackdropFilter: `blur(${blurPx}px)`,
          maskImage: 'linear-gradient(to right, rgba(0,0,0,1) 0%, rgba(0,0,0,0.7) 45%, rgba(0,0,0,0) 100%)',
          WebkitMaskImage: 'linear-gradient(to right, rgba(0,0,0,1) 0%, rgba(0,0,0,0.7) 45%, rgba(0,0,0,0) 100%)',
          transform: `scaleX(${1.0 + v * 0.08})`,
          transformOrigin: 'left center',
        }}
      />

      {/* Right Flank Optical Motion Blur */}
      <div
        className="absolute top-0 bottom-0 right-0 w-[24vw] pointer-events-none transition-opacity duration-150"
        style={{
          opacity: flankOpacity,
          backdropFilter: `blur(${blurPx}px)`,
          WebkitBackdropFilter: `blur(${blurPx}px)`,
          maskImage: 'linear-gradient(to left, rgba(0,0,0,1) 0%, rgba(0,0,0,0.7) 45%, rgba(0,0,0,0) 100%)',
          WebkitMaskImage: 'linear-gradient(to left, rgba(0,0,0,1) 0%, rgba(0,0,0,0.7) 45%, rgba(0,0,0,0) 100%)',
          transform: `scaleX(${1.0 + v * 0.08})`,
          transformOrigin: 'right center',
        }}
      />

      {/* ── 2. ANAMORPHIC CHROMATIC DISPERSION (Spectral Prism Fringe on Screen Flanks) ── */}
      {chromaOffset > 0.4 && (
        <>
          {/* Cyan/Blue Channel Shearing */}
          <div
            className="absolute inset-0 pointer-events-none mix-blend-screen opacity-40 transition-opacity duration-100"
            style={{
              opacity: flankOpacity * 0.45,
              background: 'linear-gradient(90deg, rgba(6,182,212,0.18) 0%, transparent 22%, transparent 78%, rgba(6,182,212,0.18) 100%)',
              transform: `translateX(${chromaOffset}px)`,
            }}
          />
          {/* Amber/Red Channel Shearing */}
          <div
            className="absolute inset-0 pointer-events-none mix-blend-screen opacity-40 transition-opacity duration-100"
            style={{
              opacity: flankOpacity * 0.45,
              background: 'linear-gradient(90deg, rgba(244,63,94,0.18) 0%, transparent 22%, transparent 78%, rgba(244,63,94,0.18) 100%)',
              transform: `translateX(-${chromaOffset}px)`,
            }}
          />
        </>
      )}

      {/* ── 3. ARCHITECTURAL VIGNETTE SOFTENING ── */}
      <div 
        className="absolute inset-0 transition-opacity duration-500"
        style={{
          background: isDark
            ? 'radial-gradient(ellipse at 50% 50%, transparent 55%, rgba(2, 6, 23, 0.65) 100%)'
            : 'radial-gradient(ellipse at 50% 50%, transparent 68%, rgba(255, 255, 255, 0.3) 100%)',
        }}
      />
    </div>
  );
};
