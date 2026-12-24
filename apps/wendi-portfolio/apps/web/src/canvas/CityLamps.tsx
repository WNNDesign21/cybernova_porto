'use client';

import React, { useMemo, useRef } from 'react';
import * as THREE from 'three';
import { useFrame } from '@react-three/fiber';

// CityLamps — High-Density Urban Street Lamps & Tower Aviation Beacons
// Distributes glowing street lanterns along sidewalks, plazas, and flashing beacons
// on top of architectural spires to make the night metropolis vibrant and luminous.

interface CityLampsProps {
  isDark?: boolean;
}

export const CityLamps: React.FC<CityLampsProps> = ({ isDark = false }) => {
  // Street lamp coordinates around the downtown hub & avenues
  const lampPositions = useMemo(() => {
    const coords: [number, number, number][] = [];

    // 1. Central Boulevard Streetlamps (North-South, flanking both sides)
    for (let z = -130; z <= 110; z += 15) {
      coords.push([-14, 0.6, z]);
      coords.push([14, 0.6, z]);
    }

    // 2. Crossway Avenue Streetlamps (East-West, flanking both sides)
    for (let x = -110; x <= 110; x += 18) {
      if (Math.abs(x) > 18) {
        coords.push([x, 0.6, -26]);
        coords.push([x, 0.6, 2]);
      }
    }

    // 3. Central Plaza / Commercial perimeter illumination
    const plazaRadius = 26;
    for (let i = 0; i < 8; i++) {
      const angle = (i / 8) * Math.PI * 2;
      coords.push([Math.cos(angle) * plazaRadius, 0.6, Math.sin(angle) * plazaRadius]);
    }

    return coords;
  }, []);

  // Aviation Spire Flashing Beacons on top of Skyscraper Spires
  const beaconPositions = useMemo(() => {
    return [
      [0, 68.5, 0],       // Central Monolith Apex
      [-22, 54.0, -18],   // West Financial Tower Spire
      [24, 58.0, 16],     // East Corporate Spire
      [-36, 46.0, 32],    // South-West High-Rise Crown
      [38, 52.0, -35],    // North-East Spire
      [-15, 62.0, 48],    // Southern Observation Needle
      [18, 48.0, -52],    // Northern Communications Mast
    ] as [number, number, number][];
  }, []);

  const lampMeshRef = useRef<THREE.InstancedMesh>(null);
  const beaconMeshRef = useRef<THREE.InstancedMesh>(null);
  const beaconMaterialRef = useRef<THREE.MeshBasicMaterial>(null);

  // Initialize static transforms for street lamps
  React.useEffect(() => {
    if (!lampMeshRef.current) return;
    const dummy = new THREE.Object3D();
    lampPositions.forEach((pos, i) => {
      dummy.position.set(...pos);
      dummy.scale.set(0.4, 0.8, 0.4);
      dummy.updateMatrix();
      lampMeshRef.current!.setMatrixAt(i, dummy.matrix);
    });
    lampMeshRef.current.instanceMatrix.needsUpdate = true;
  }, [lampPositions]);

  // Initialize static transforms for spire aviation beacons
  React.useEffect(() => {
    if (!beaconMeshRef.current) return;
    const dummy = new THREE.Object3D();
    beaconPositions.forEach((pos, i) => {
      dummy.position.set(...pos);
      dummy.scale.set(0.8, 0.8, 0.8);
      dummy.updateMatrix();
      beaconMeshRef.current!.setMatrixAt(i, dummy.matrix);
    });
    beaconMeshRef.current.instanceMatrix.needsUpdate = true;
  }, [beaconPositions]);

  // Periodic aviation strobe blink (double pulse every 1.5 seconds)
  useFrame(({ clock }) => {
    if (beaconMaterialRef.current && isDark) {
      const t = (clock.getElapsedTime() * 1.8) % 1.0;
      // Double strobe flash characteristic of high-altitude aviation towers
      const flash = (t > 0.0 && t < 0.08) || (t > 0.16 && t < 0.24) ? 1.0 : 0.12;
      beaconMaterialRef.current.opacity = flash;
    }
  });

  return (
    <group>
      {/* Ground Street Level Lanterns (Warm Golden Amber Luminance) */}
      <instancedMesh ref={lampMeshRef} args={[undefined, undefined, lampPositions.length]}>
        <sphereGeometry args={[0.4, 8, 8]} />
        <meshBasicMaterial 
          color={isDark ? '#fef08a' : '#cbd5e1'} 
          transparent 
          opacity={isDark ? 0.95 : 0.6} 
        />
      </instancedMesh>

      {/* Skyscraper Spire Aviation Strobe Beacons (Visible in Night Mode) */}
      {isDark && (
        <instancedMesh ref={beaconMeshRef} args={[undefined, undefined, beaconPositions.length]}>
          <sphereGeometry args={[0.6, 8, 8]} />
          <meshBasicMaterial
            ref={beaconMaterialRef}
            color="#ef4444"
            transparent
            opacity={1.0}
            blending={THREE.AdditiveBlending}
          />
        </instancedMesh>
      )}
    </group>
  );
};
