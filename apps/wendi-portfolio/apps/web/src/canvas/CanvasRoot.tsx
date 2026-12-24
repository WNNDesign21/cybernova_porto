'use client';

import React from 'react';
import * as THREE from 'three';
import { Canvas } from '@react-three/fiber';
import { CityScene }  from './CityScene';
import { CameraRig }  from './CameraRig';
import { PostProcess } from './PostProcess';

interface CanvasRootProps {
  scrollProgress: number;
  cameraDamping?: number;
  onCityReady?: () => void;
  isDark?: boolean;
}

export const CanvasRoot: React.FC<CanvasRootProps> = ({
  scrollProgress,
  cameraDamping = 0.05,
  onCityReady,
  isDark = false,
}) => {
  const [cameraVelocity, setCameraVelocity] = React.useState(0);
  const [isMobile, setIsMobile] = React.useState(false);

  React.useEffect(() => {
    const checkMobile = () => {
      const mobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
      const smallScreen = window.innerWidth <= 768;
      setIsMobile(mobileUA || smallScreen);
    };
    checkMobile();
    window.addEventListener('resize', checkMobile);
    return () => window.removeEventListener('resize', checkMobile);
  }, []);

  const rendererRef = React.useRef<THREE.WebGLRenderer | null>(null);

  React.useEffect(() => {
    return () => {
      // Safe GPU Memory Cleanup on Mode Switch / Unmount
      if (rendererRef.current) {
        try {
          rendererRef.current.dispose();
        } catch (e) {
          // ignore cleanup errors
        }
      }
    };
  }, []);

  return (
    <div 
      className={`fixed inset-0 w-screen h-screen overflow-hidden z-0 transition-colors duration-500 ${
        isDark ? 'bg-[#050811]' : 'bg-[#f8fafc]'
      }`}
    >
      <Canvas
        camera={{ position: [3.6, 5.2, -55.0], fov: isMobile ? 50 : 44, near: 0.8, far: isMobile ? 900 : 1400 }}
        gl={{
          antialias: !isMobile,
          powerPreference: 'default',
          alpha: false,
          toneMapping: 1, // ACESFilmic
          toneMappingExposure: 1.15,
          precision: isMobile ? 'mediump' : 'highp',
          stencil: false,
          depth: true,
          preserveDrawingBuffer: false,
          failIfMajorPerformanceCaveat: false,
        }}
        dpr={isMobile ? [1, 1.25] : [1, 1.5]}
        style={{ width: '100vw', height: '100vh', display: 'block' }}
        onCreated={({ gl }) => {
          rendererRef.current = gl;
          gl.domElement.addEventListener('webglcontextlost', (e) => {
            e.preventDefault();
            console.warn('[CanvasRoot] WebGL context lost by browser. Waiting for restore...');
          }, false);
        }}
      >
        {/* Pure Obsidian Cosmos Backdrop (Pitch Black) */}
        <color attach="background" args={['#010309']} />
        <fog attach="fog" args={['#010309', 350, 750]} />

        <CameraRig
          scrollProgress={scrollProgress}
          damping={cameraDamping}
          isDark={isDark}
          onVelocityChange={setCameraVelocity}
        />

        <React.Suspense fallback={null}>
          <CityScene 
            scrollProgress={scrollProgress} 
            onCityReady={onCityReady}
            isDark={isDark}
            isMobile={isMobile}
          />
        </React.Suspense>
      </Canvas>

      {/* Realistic Peripheral Motion Blur & Anamorphic Edge Dispersion */}
      <PostProcess isDark={isDark} velocity={cameraVelocity} />
    </div>
  );
};
