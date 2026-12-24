'use client';

import React, { useRef, useEffect, useState } from 'react';
import { useFrame, useThree } from '@react-three/fiber';
import * as THREE from 'three';
import { SpeedParticleStreaks } from './SpeedParticleStreaks';

interface CameraRigProps {
  scrollProgress: number;
  damping?: number;
  isDark?: boolean;
  onVelocityChange?: (v: number) => void;
}

// Grand Sightseeing City-Tour Camera Rig (Expansive 10x Epic Cross-Metropolis Journey)
// Lintasan spektakuler yang menempuh perjalanan mengitari dan menembus seluruh sektor kota masa depan:
// - Start (0.00 - 0.20): South Entrance Boulevard (X: 3.6, Y: 6.5, Z: -115.0) — Meluncur di koridor selatan
// - Sector 2 (0.20 - 0.40): Central Crossing & Eastward Boulevard (Z: 35 -> X: 105, Z: 112) — Belokan megah menyusuri distrik timur
// - Sector 3 (0.40 - 0.65): East Canyon Skyway & High-Rise Boulevard Ascent (X: 112 -> Z: -110) — Naik anggun di antara ngarai gedung timur
// - Sector 4 (0.65 - 0.85): South-East Skyway to West Transit (X: 20 -> X: -112) — Melintasi jembatan udara skyline selatan ke barat
// - Finish (0.85 - 1.00): Grand North-West Terminal Vista (X: -60.0, Y: 35.0, Z: 120.0) — Berhenti di titik koordinat baru di barat laut menatap panorama seluruh kota!
export const CameraRig: React.FC<CameraRigProps> = ({ 
  scrollProgress, 
  damping = 0.055,
  isDark = false,
  onVelocityChange,
}) => {
  const { camera } = useThree();
  const mouse = useRef({ x: 0, y: 0 });

  // Sightseeing Path: Berkeliling di dalam batas kota 5x5 tanpa pernah keluar dari tapak kota
  // Batas daratan kota: X [-140 s.d +140], Z [-84 s.d +196]
  const posSpline = useRef(
    new THREE.CatmullRomCurve3(
      [
        // Sector 1 (0.00 - 0.20): Avenue Boulevard Selatan dalam kota (Start aman di dalam blok selatan)
        new THREE.Vector3(3.6, 5.2, -55.0),
        new THREE.Vector3(3.6, 5.5, -28.0),
        new THREE.Vector3(3.6, 5.8, -5.0),

        // Sector 2 (0.20 - 0.40): Pusat Kota Meluncur Belok ke Distrik Timur
        new THREE.Vector3(3.6, 6.2, 28.0),
        new THREE.Vector3(25.0, 7.5, 60.0),
        new THREE.Vector3(65.0, 8.8, 85.0),
        new THREE.Vector3(88.0, 10.2, 90.0),

        // Sector 3 (0.40 - 0.65): Ngarai Distrik Timur (Tetap di dalam tapak X: 88, Z: 90 -> -45)
        new THREE.Vector3(90.0, 12.0, 45.0),
        new THREE.Vector3(90.0, 13.5, 0.0),
        new THREE.Vector3(85.0, 15.0, -45.0),
        new THREE.Vector3(55.0, 16.5, -55.0),

        // Sector 4 (0.65 - 0.85): Melintasi Skyline Selatan Menuju Distrik Barat
        new THREE.Vector3(10.0, 17.5, -55.0),
        new THREE.Vector3(-45.0, 18.5, -50.0),
        new THREE.Vector3(-80.0, 19.5, -30.0),
        new THREE.Vector3(-88.0, 20.5, 20.0),

        // Sector 5 (0.85 - 1.00): Observatorium Atas Distrik Barat Laut Menatap Pusat Kota
        new THREE.Vector3(-85.0, 22.0, 70.0),
        new THREE.Vector3(-65.0, 23.5, 115.0),
        new THREE.Vector3(-40.0, 24.0, 140.0)
      ],
      false,
      'catmullrom',
      0.5
    )
  );

  // Dynamic LookAt Focus Points: Selalu menatap deretan fasad gedung & boulevard di dalam kota
  const lookAtSpline = useRef(
    new THREE.CatmullRomCurve3(
      [
        // Sector 1: Menatap lurus menyusuri lorong boulevard ke arah utara
        new THREE.Vector3(3.6, 5.8, -20.0),
        new THREE.Vector3(3.6, 6.2, 10.0),
        new THREE.Vector3(3.6, 6.5, 45.0),

        // Sector 2: Menatap ke arah belokan distrik timur
        new THREE.Vector3(25.0, 7.2, 65.0),
        new THREE.Vector3(60.0, 8.2, 85.0),
        new THREE.Vector3(88.0, 9.5, 75.0),
        new THREE.Vector3(88.0, 11.0, 45.0),

        // Sector 3: Menatap koridor ngarai timur ke arah selatan
        new THREE.Vector3(90.0, 12.5, 15.0),
        new THREE.Vector3(90.0, 13.8, -25.0),
        new THREE.Vector3(75.0, 14.5, -55.0),
        new THREE.Vector3(35.0, 15.2, -55.0),

        // Sector 4: Menatap koridor layang barat melintasi kota
        new THREE.Vector3(-20.0, 16.0, -50.0),
        new THREE.Vector3(-65.0, 17.0, -25.0),
        new THREE.Vector3(-88.0, 18.0, 10.0),
        new THREE.Vector3(-85.0, 19.0, 50.0),

        // Sector 5: Menatap ke jantung metropolis pusat kota 'r'
        new THREE.Vector3(-55.0, 18.0, 75.0),
        new THREE.Vector3(-25.0, 15.0, 60.0),
        new THREE.Vector3(0.0, 12.0, 0.0)
      ],
      false,
      'catmullrom',
      0.5
    )
  );

  const currentPos = useRef(new THREE.Vector3(3.6, 5.2, -55.0));
  const currentLookAt = useRef(new THREE.Vector3(3.6, 5.8, -20.0));

  useEffect(() => {
    let ticking = false;
    const onMove = (e: MouseEvent) => {
      if (!ticking) {
        window.requestAnimationFrame(() => {
          mouse.current.x = (e.clientX / window.innerWidth - 0.5) * 0.25;
          mouse.current.y = (e.clientY / window.innerHeight - 0.5) * 0.18;
          ticking = false;
        });
        ticking = true;
      }
    };
    window.addEventListener('mousemove', onMove, { passive: true });
    return () => window.removeEventListener('mousemove', onMove);
  }, []);

  const isInitial = useRef(true);

  const tempTargetPos = useRef(new THREE.Vector3());
  const tempTargetLookAt = useRef(new THREE.Vector3());

  // Real physical motion state
  const prevCameraPos = useRef(new THREE.Vector3());
  const [velocityState, setVelocityState] = useState(0);
  const [cameraDirState] = useState(() => new THREE.Vector3(0, 0, -1));
  const currentCameraDir = useRef(new THREE.Vector3(0, 0, -1));
  const lastVelocityReported = useRef(0);

  useFrame((_, delta) => {
    const p = Math.max(0, Math.min(1, scrollProgress));

    // Sample continuous spline positions
    const targetPos = posSpline.current.getPointAt(p);
    const targetLookAt = lookAtSpline.current.getPointAt(p);

    // Cinematic Telephoto Compression FOV: 44° to 38° for extremely dense urban canyon feel
    const targetFov = THREE.MathUtils.lerp(44, 38, p);

    // Subtle micro-parallax from mouse interaction
    const swayX = mouse.current.x * 1.2;
    const swayY = mouse.current.y * 0.8;

    tempTargetPos.current.set(targetPos.x + swayX, targetPos.y + swayY, targetPos.z);
    tempTargetLookAt.current.set(targetLookAt.x + swayX * 0.3, targetLookAt.y, targetLookAt.z);

    if (isInitial.current) {
      currentPos.current.copy(tempTargetPos.current);
      currentLookAt.current.copy(tempTargetLookAt.current);
      prevCameraPos.current.copy(tempTargetPos.current);
      isInitial.current = false;
    } else {
      currentPos.current.lerp(tempTargetPos.current, damping);
      currentLookAt.current.lerp(tempTargetLookAt.current, damping);
    }

    camera.position.copy(currentPos.current);
    camera.lookAt(currentLookAt.current);

    // Physical Delta Velocity: v = |p_now - p_prev| / dt
    const safeDelta = Math.max(0.001, Math.min(0.1, delta));
    const dist = camera.position.distanceTo(prevCameraPos.current);
    const instantaneousVel = dist / (safeDelta * 60.0); // Normalized frame-rate independent velocity
    prevCameraPos.current.copy(camera.position);

    // Forward direction vector of camera
    camera.getWorldDirection(currentCameraDir.current);
    cameraDirState.copy(currentCameraDir.current);

    // Only update React state if velocity change is meaningful (prevent excessive re-renders)
    if (Math.abs(instantaneousVel - lastVelocityReported.current) > 0.015 || (instantaneousVel < 0.005 && lastVelocityReported.current !== 0)) {
      lastVelocityReported.current = instantaneousVel;
      setVelocityState(instantaneousVel);
      if (onVelocityChange) {
        onVelocityChange(instantaneousVel);
      }
    }

    // Physics: Kinetic Dolly-Zoom / Optical Perspective Stretch
    // When accelerating at high velocity, camera focal length dynamically widens (FOV expands).
    // In optics, widening FOV while moving forward pulls and elongates peripheral objects (buildings on sides)
    // backwards without distorting geometry into rubber! Center remains focused and sharp.
    const velocityFovBoost = Math.min(18.0, instantaneousVel * 26.0);
    const dynamicTargetFov = targetFov + velocityFovBoost;

    if ('fov' in camera) {
      const pCam = camera as THREE.PerspectiveCamera;
      const nextFov = THREE.MathUtils.lerp(pCam.fov, dynamicTargetFov, Math.min(1.0, damping * 2.2));
      if (Math.abs(pCam.fov - nextFov) > 0.01) {
        pCam.fov = nextFov;
        pCam.updateProjectionMatrix();
      }
    }
  });

  return (
    <group position={currentPos.current}>
      {/* Photorealistic Atmospheric Dust & Light Streaks attached to camera */}
      <SpeedParticleStreaks
        velocity={velocityState}
        cameraDir={cameraDirState}
        isDark={isDark}
      />
    </group>
  );
};