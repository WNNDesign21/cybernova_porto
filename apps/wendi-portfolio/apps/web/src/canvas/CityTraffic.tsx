'use client';

import React, { useMemo, useRef } from 'react';
import * as THREE from 'three';
import { useFrame } from '@react-three/fiber';

// CityTraffic — Dynamic Vehicular Traffic Light Trails
// Renders dual-lane streaming car headlights (warm white/gold) and taillights (ruby red)
// along primary metropolis thoroughfares and elevated skyways.
// Implemented via GPU InstancedMesh for zero garbage collection and 60 FPS lock.

interface LaneConfig {
  start: [number, number, number];
  end: [number, number, number];
  count: number;
  speed: number;
  isHeadlight: boolean;
}

export const CityTraffic: React.FC = () => {
  const lanes: LaneConfig[] = useMemo(
    () => [
      // 1. South-to-North Central Boulevard (West Lane - Headlights melintasi Selatan ke Utara)
      { start: [-8, 0.4, -220], end: [-8, 0.4, 210], count: 20, speed: 28, isHeadlight: true },
      // 2. North-to-South Central Boulevard (East Lane - Taillights melintasi Utara ke Selatan)
      { start: [8, 0.4, 210], end: [8, 0.4, -220], count: 20, speed: 30, isHeadlight: false },

      // 3. West-to-East Crossway Avenue (South Lane - Headlights melintasi Barat ke Timur)
      { start: [-210, 0.4, -18], end: [210, 0.4, -18], count: 18, speed: 24, isHeadlight: true },
      // 4. East-to-West Crossway Avenue (North Lane - Taillights melintasi Timur ke Barat)
      { start: [210, 0.4, -6], end: [-210, 0.4, -6], count: 18, speed: 26, isHeadlight: false },

      // 5. Far-North Transverse Expressway (Headlights)
      { start: [-180, 0.4, 60], end: [180, 0.4, 60], count: 14, speed: 35, isHeadlight: true },
      // 6. Far-North Transverse Expressway (Taillights)
      { start: [180, 0.4, 70], end: [-180, 0.4, 70], count: 14, speed: 32, isHeadlight: false },
    ],
    []
  );

  // Group particles into Headlights and Taillights instanced meshes
  const { headCount, tailCount, headLanes, tailLanes } = useMemo(() => {
    let hCount = 0;
    let tCount = 0;
    const hLanes: LaneConfig[] = [];
    const tLanes: LaneConfig[] = [];

    lanes.forEach((l) => {
      if (l.isHeadlight) {
        hCount += l.count;
        hLanes.push(l);
      } else {
        tCount += l.count;
        tLanes.push(l);
      }
    });

    return { headCount: hCount, tailCount: tCount, headLanes: hLanes, tailLanes: tLanes };
  }, [lanes]);

  const headMeshRef = useRef<THREE.InstancedMesh>(null);
  const tailMeshRef = useRef<THREE.InstancedMesh>(null);
  const dummy = useMemo(() => new THREE.Object3D(), []);

  // Compute vehicle positions over time
  useFrame(({ clock }) => {
    const time = clock.getElapsedTime();

    // 1. Update Headlights (Warm White / Cyan Cyber Streaks)
    if (headMeshRef.current) {
      let idx = 0;
      headLanes.forEach((lane) => {
        const dx = lane.end[0] - lane.start[0];
        const dy = lane.end[1] - lane.start[1];
        const dz = lane.end[2] - lane.start[2];
        const angle = Math.atan2(dx, dz);

        for (let i = 0; i < lane.count; i++) {
          const offset = (i / lane.count + (time * lane.speed) / 200) % 1;
          const px = lane.start[0] + dx * offset;
          const py = lane.start[1] + dy * offset;
          const pz = lane.start[2] + dz * offset;

          dummy.position.set(px, py, pz);
          dummy.rotation.set(0, angle, 0);
          dummy.scale.set(0.35, 0.25, 2.6); // Stretched streak line
          dummy.updateMatrix();
          headMeshRef.current!.setMatrixAt(idx++, dummy.matrix);
        }
      });
      headMeshRef.current.instanceMatrix.needsUpdate = true;
    }

    // 2. Update Taillights (Ruby Red / Neon Crimson Streaks)
    if (tailMeshRef.current) {
      let idx = 0;
      tailLanes.forEach((lane) => {
        const dx = lane.end[0] - lane.start[0];
        const dy = lane.end[1] - lane.start[1];
        const dz = lane.end[2] - lane.start[2];
        const angle = Math.atan2(dx, dz);

        for (let i = 0; i < lane.count; i++) {
          const offset = (i / lane.count + (time * lane.speed) / 200) % 1;
          const px = lane.start[0] + dx * offset;
          const py = lane.start[1] + dy * offset;
          const pz = lane.start[2] + dz * offset;

          dummy.position.set(px, py, pz);
          dummy.rotation.set(0, angle, 0);
          dummy.scale.set(0.35, 0.25, 2.4);
          dummy.updateMatrix();
          tailMeshRef.current!.setMatrixAt(idx++, dummy.matrix);
        }
      });
      tailMeshRef.current.instanceMatrix.needsUpdate = true;
    }
  });

  return (
    <group>
      {/* Headlights Instanced Stream */}
      <instancedMesh ref={headMeshRef} args={[undefined, undefined, headCount]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshBasicMaterial color="#fef08a" />
      </instancedMesh>

      {/* Taillights Instanced Stream */}
      <instancedMesh ref={tailMeshRef} args={[undefined, undefined, tailCount]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshBasicMaterial color="#f43f5e" />
      </instancedMesh>
    </group>
  );
};
