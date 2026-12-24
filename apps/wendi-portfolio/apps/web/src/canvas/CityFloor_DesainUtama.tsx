'use client';

import React, { useRef, useMemo, useEffect } from 'react';
import * as THREE from 'three';
import { generateCadTraces, RealCadTrace } from '../lib/cadTopology';

// CityFloor — CAD-accurate reflective dark metallic motherboard substrate
// with multi-lane mitered copper, glowing orange bus ribbons, and pure gold traces
export const CityFloor: React.FC = () => {
  const traces = useMemo(() => generateCadTraces(), []);

  const orangeRibbonRef = useRef<THREE.InstancedMesh>(null!);
  const goldTraceRef    = useRef<THREE.InstancedMesh>(null!);
  const silverTraceRef  = useRef<THREE.InstancedMesh>(null!);
  const cyanMoatRef     = useRef<THREE.InstancedMesh>(null!);

  const orangeTraces = useMemo(() => traces.filter(t => t.colorType === 0), [traces]);
  const goldTraces   = useMemo(() => traces.filter(t => t.colorType === 1), [traces]);
  const silverTraces = useMemo(() => traces.filter(t => t.colorType === 2), [traces]);
  const cyanTraces   = useMemo(() => traces.filter(t => t.colorType === 3), [traces]);

  const populateTraceMesh = (mesh: THREE.InstancedMesh, list: RealCadTrace[], elevation: number) => {
    const dummy = new THREE.Object3D();
    list.forEach((t: RealCadTrace, i: number) => {
      const dx = t.x2 - t.x1;
      const dz = t.z2 - t.z1;
      const len = Math.sqrt(dx * dx + dz * dz);
      const cx  = (t.x1 + t.x2) / 2;
      const cz  = (t.z1 + t.z2) / 2;

      dummy.position.set(cx, elevation, cz);
      dummy.rotation.set(0, -Math.atan2(dz, dx), 0);
      dummy.scale.set(len, 0.05, t.width);
      dummy.updateMatrix();
      mesh.setMatrixAt(i, dummy.matrix);
    });
    mesh.instanceMatrix.needsUpdate = true;
  };

  useEffect(() => {
    if (orangeRibbonRef.current && orangeTraces.length > 0) {
      populateTraceMesh(orangeRibbonRef.current, orangeTraces, 0.045);
    }
    if (goldTraceRef.current && goldTraces.length > 0) {
      populateTraceMesh(goldTraceRef.current, goldTraces, 0.04);
    }
    if (silverTraceRef.current && silverTraces.length > 0) {
      populateTraceMesh(silverTraceRef.current, silverTraces, 0.04);
    }
    if (cyanMoatRef.current && cyanTraces.length > 0) {
      populateTraceMesh(cyanMoatRef.current, cyanTraces, 0.05);
    }
  }, [orangeTraces, goldTraces, silverTraces, cyanTraces]);

  return (
    <group>
      {/* ── 1. CHARCOAL METALLIC PCB SUBSTRATE FLOOR ────────── */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} receiveShadow position={[0, -0.02, 0]}>
        <planeGeometry args={[1200, 1200]} />
        <meshStandardMaterial
          color="#060910"
          roughness={0.22}
          metalness={0.78}
        />
      </mesh>

      {/* ── 2. GLOWING ORANGE/AMBER BUS RIBBONS (Ref 1 & 2) ─── */}
      {orangeTraces.length > 0 && (
        <instancedMesh
          ref={orangeRibbonRef}
          args={[undefined, undefined, orangeTraces.length]}
          castShadow
        >
          <boxGeometry args={[1, 1, 1]} />
          <meshStandardMaterial
            color="#ff5500"
            emissive="#ff6600"
            emissiveIntensity={3.5}
            roughness={0.1}
            metalness={0.8}
          />
        </instancedMesh>
      )}

      {/* ── 3. PURE GOLD DDR5 MEMORY BUS (Ref 4) ────────────── */}
      {goldTraces.length > 0 && (
        <instancedMesh
          ref={goldTraceRef}
          args={[undefined, undefined, goldTraces.length]}
          castShadow
          receiveShadow
        >
          <boxGeometry args={[1, 1, 1]} />
          <meshStandardMaterial
            color="#ffd700"
            emissive="#d49a16"
            emissiveIntensity={0.8}
            roughness={0.18}
            metalness={0.96}
          />
        </instancedMesh>
      )}

      {/* ── 4. PLATINUM SILVER HIGH-SPEED PCIE TRACKS ───────── */}
      {silverTraces.length > 0 && (
        <instancedMesh
          ref={silverTraceRef}
          args={[undefined, undefined, silverTraces.length]}
          castShadow
          receiveShadow
        >
          <boxGeometry args={[1, 1, 1]} />
          <meshStandardMaterial
            color="#f1f5f9"
            emissive="#cbd5e1"
            emissiveIntensity={0.6}
            roughness={0.15}
            metalness={0.98}
          />
        </instancedMesh>
      )}

      {/* ── 5. CYAN AUDIO ISOLATION MOAT ─────────────────────── */}
      {cyanTraces.length > 0 && (
        <instancedMesh
          ref={cyanMoatRef}
          args={[undefined, undefined, cyanTraces.length]}
        >
          <boxGeometry args={[1, 1, 1]} />
          <meshStandardMaterial
            color="#00f0ff"
            emissive="#00f0ff"
            emissiveIntensity={2.8}
            roughness={0.1}
            metalness={0.9}
          />
        </instancedMesh>
      )}
    </group>
  );
};
