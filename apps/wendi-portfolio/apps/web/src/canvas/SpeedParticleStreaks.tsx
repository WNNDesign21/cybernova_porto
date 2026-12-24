'use client';

import React, { useMemo, useRef } from 'react';
import * as THREE from 'three';
import { useFrame } from '@react-three/fiber';

interface SpeedParticleStreaksProps {
  velocity: number; // Real physical camera velocity in units/frame
  cameraDir: THREE.Vector3;
  isDark?: boolean;
}

// SpeedParticleStreaks — Physically-Simulated Atmospheric Dust & Light Streaks
// Real-world physics principle:
// 1. Dust & mist particles suspend organically in ambient urban atmosphere around camera.
// 2. As camera accelerates forward, relative velocity elongates particles along line-of-motion.
// 3. Stretched length L = velocity * shutter_time.
// 4. Peripheral concentration: particles closer to screen sides have larger angular parallax.
export const SpeedParticleStreaks: React.FC<SpeedParticleStreaksProps> = ({
  velocity,
  cameraDir,
  isDark = false,
}) => {
  const COUNT = 160;
  const meshRef = useRef<THREE.InstancedMesh>(null);
  const dummy = useMemo(() => new THREE.Object3D(), []);

  // Persistent physical state for each particle: initial local box offsets
  const particles = useMemo(() => {
    const data = [];
    for (let i = 0; i < COUNT; i++) {
      // Concentrate particles on peripheral left and right flanks of camera view
      const side = Math.random() > 0.5 ? 1 : -1;
      const x = side * (4.5 + Math.random() * 14.0); // Side flanks
      const y = (Math.random() - 0.45) * 8.0;         // Vertical eye-level span
      const z = -6.0 - Math.random() * 26.0;         // Forward depth in front of camera

      data.push({
        basePos: new THREE.Vector3(x, y, z),
        speedMult: 0.85 + Math.random() * 0.4,
        scale: 0.035 + Math.random() * 0.045,
        alpha: 0.25 + Math.random() * 0.65,
      });
    }
    return data;
  }, []);

  const smoothVelocity = useRef(0);

  // Reusable vectors avoiding GC in render loop
  const tempPos = useRef(new THREE.Vector3());
  const quat = useRef(new THREE.Quaternion());

  useFrame((_, delta) => {
    if (!meshRef.current) return;

    // Physical inertia: Exponential moving average (Spring-damper relaxation)
    const lerpFactor = Math.min(1.0, delta * 12.0);
    smoothVelocity.current += (velocity - smoothVelocity.current) * lerpFactor;

    const currentSpeed = smoothVelocity.current;
    const dynamicOpacity = Math.min(0.95, Math.max(0.0, (currentSpeed - 0.015) * 8.5));

    const material = meshRef.current.material as THREE.MeshBasicMaterial;
    material.opacity = dynamicOpacity;
    material.visible = dynamicOpacity > 0.01;

    // Zero-CPU Cost Idle Bypass: Jika kamera diam, skip seluruh perhitungan 160 partikel
    if (!material.visible) return;

    // Shutter speed elongation formula: L = max(min_size, speed * shutter_coefficient)
    const stretchZ = 1.0 + Math.min(48.0, currentSpeed * 75.0);

    // Align orientation to camera trajectory direction
    quat.current.setFromUnitVectors(new THREE.Vector3(0, 0, -1), cameraDir);

    for (let i = 0; i < COUNT; i++) {
      const p = particles[i];

      // Relative motion: particles rush past camera when moving forward
      const cycleZ = (p.basePos.z + (performance.now() * 0.001 * currentSpeed * 65.0 * p.speedMult)) % 30.0;
      const actualZ = cycleZ > 0 ? cycleZ - 30.0 : cycleZ;

      tempPos.current.set(p.basePos.x, p.basePos.y, actualZ);
      tempPos.current.applyQuaternion(quat.current);

      dummy.position.copy(tempPos.current);
      dummy.quaternion.copy(quat.current);
      // Stretch dynamically along direction of travel
      dummy.scale.set(p.scale, p.scale, p.scale * stretchZ);
      dummy.updateMatrix();

      meshRef.current.setMatrixAt(i, dummy.matrix);
    }

    meshRef.current.instanceMatrix.needsUpdate = true;
  });

  // Cylinder needle representing stretched photonic streak
  const streakGeo = useMemo(() => new THREE.CylinderGeometry(0.5, 0.5, 1.0, 4), []);

  return (
    <instancedMesh
      ref={meshRef}
      args={[streakGeo, undefined as any, COUNT]}
      frustumCulled={false}
    >
      <meshBasicMaterial
        color={isDark ? '#38bdf8' : '#e2e8f0'}
        transparent
        opacity={0}
        blending={THREE.AdditiveBlending}
        depthWrite={false}
      />
    </instancedMesh>
  );
};
