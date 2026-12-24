'use client';

import React, { useRef, useEffect } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';

// MainframeTower — Central CPU Mainframe at city origin
// 3D procedural tower with heat-sink fins, VRM coil banks, and emissive cap
export const MainframeTower: React.FC = () => {
  const groupRef  = useRef<THREE.Group>(null!);
  const capMatRef = useRef<THREE.MeshStandardMaterial>(null!);
  const finRef    = useRef<THREE.InstancedMesh>(null!);
  const vrmRef    = useRef<THREE.InstancedMesh>(null!);
  const pinRef    = useRef<THREE.InstancedMesh>(null!);

  const FIN_COUNT  = 16;
  const VRM_COUNT  = 8;
  const PIN_COUNT  = 64;

  useEffect(() => {
    if (!finRef.current || !vrmRef.current || !pinRef.current) return;
    const dummy = new THREE.Object3D();

    // Heat-sink fins: thin tall slabs around tower perimeter
    for (let i = 0; i < FIN_COUNT; i++) {
      const angle = (i / FIN_COUNT) * Math.PI * 2;
      const r     = 2.0;
      dummy.position.set(Math.cos(angle) * r, 7.5, Math.sin(angle) * r);
      dummy.rotation.set(0, angle + Math.PI / 2, 0);
      dummy.scale.set(0.06, 12, 0.7);
      dummy.updateMatrix();
      finRef.current.setMatrixAt(i, dummy.matrix);
    }
    finRef.current.instanceMatrix.needsUpdate = true;

    // VRM coil banks: thick squat boxes around base
    for (let i = 0; i < VRM_COUNT; i++) {
      const angle = (i / VRM_COUNT) * Math.PI * 2;
      dummy.position.set(Math.cos(angle) * 2.4, 0.9, Math.sin(angle) * 2.4);
      dummy.rotation.set(0, angle, 0);
      dummy.scale.set(0.5, 1.8, 0.28);
      dummy.updateMatrix();
      vrmRef.current.setMatrixAt(i, dummy.matrix);
    }
    vrmRef.current.instanceMatrix.needsUpdate = true;

    // CPU socket pins: array at base
    const COLS = 8;
    const ROWS = 8;
    let pi = 0;
    for (let row = 0; row < ROWS; row++) {
      for (let col = 0; col < COLS; col++) {
        const px = (col - COLS / 2 + 0.5) * 0.28;
        const pz = (row - ROWS / 2 + 0.5) * 0.28;
        dummy.position.set(px, -0.3, pz);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(0.06, 0.6, 0.06);
        dummy.updateMatrix();
        pinRef.current.setMatrixAt(pi++, dummy.matrix);
      }
    }
    pinRef.current.instanceMatrix.needsUpdate = true;
  }, []);

  useFrame(({ clock }) => {
    const t = clock.getElapsedTime();
    // Slow continuous rotation of the entire tower
    if (groupRef.current) {
      groupRef.current.rotation.y = t * 0.04;
    }
    // Pulsing emissive on cap
    if (capMatRef.current) {
      capMatRef.current.emissiveIntensity = 1.2 + Math.sin(t * 1.8) * 0.6;
    }
  });

  return (
    <group ref={groupRef} position={[0, 0, 0]}>
      {/* Main body — tall dark processor die */}
      <mesh castShadow receiveShadow>
        <boxGeometry args={[1.8, 16, 1.8]} />
        <meshStandardMaterial color="#141822" roughness={0.4} metalness={0.7} />
      </mesh>

      {/* IHS lid (Integrated Heat Spreader) — brushed dark chrome top */}
      <mesh position={[0, 8.08, 0]} castShadow>
        <boxGeometry args={[2.1, 0.16, 2.1]} />
        <meshStandardMaterial color="#222b3d" roughness={0.2} metalness={0.9} />
      </mesh>

      {/* Emissive top cap — glowing gold/amber quantum core beacon */}
      <mesh position={[0, 8.28, 0]}>
        <boxGeometry args={[1.6, 0.05, 1.6]} />
        <meshStandardMaterial
          ref={capMatRef}
          color="#ffb703"
          emissive="#ff9e00"
          emissiveIntensity={2.8}
          roughness={0.1}
          metalness={0.8}
        />
      </mesh>

      {/* Horizontal striation bands — glowing cyan bus lanes */}
      {[2, 4, 6, 8, 10, 12].map((y, idx) => (
        <mesh key={y} position={[0, y, 0]}>
          <boxGeometry args={[1.85, 0.08, 1.85]} />
          <meshStandardMaterial
            color={idx % 2 === 0 ? "#00f0ff" : "#ffb703"}
            emissive={idx % 2 === 0 ? "#00e5ff" : "#ffa200"}
            emissiveIntensity={1.8}
            roughness={0.2}
            metalness={0.8}
          />
        </mesh>
      ))}

      {/* Heat-sink fins */}
      <instancedMesh ref={finRef} args={[undefined, undefined, FIN_COUNT]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial color="#1a202c" roughness={0.4} metalness={0.75} />
      </instancedMesh>

      {/* VRM coil banks */}
      <instancedMesh ref={vrmRef} args={[undefined, undefined, VRM_COUNT]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial color="#2d2212" emissive="#734b07" emissiveIntensity={0.5} roughness={0.5} metalness={0.6} />
      </instancedMesh>

      {/* CPU socket pins — glowing gold contact pads */}
      <instancedMesh ref={pinRef} args={[undefined, undefined, PIN_COUNT]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial color="#ffc300" emissive="#ffaa00" emissiveIntensity={1.2} roughness={0.2} metalness={0.95} />
      </instancedMesh>
    </group>
  );
};
