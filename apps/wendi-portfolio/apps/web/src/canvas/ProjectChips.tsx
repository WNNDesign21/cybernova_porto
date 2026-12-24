'use client';

import React, { useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';

// PCB chip module for a single project card
interface ChipModuleProps {
  position: [number, number, number];
  label: string;
  rotY?: number;
}

const ChipModule: React.FC<ChipModuleProps> = ({ position, rotY = 0 }) => {
  const groupRef = useRef<THREE.Group>(null!);
  const emRef    = useRef<THREE.MeshStandardMaterial>(null!);

  useFrame(({ clock }) => {
    const t = clock.getElapsedTime();
    if (emRef.current) {
      emRef.current.emissiveIntensity = 0.6 + Math.sin(t * 1.2 + position[0]) * 0.3;
    }
    if (groupRef.current) {
      // Very slow bob
      groupRef.current.position.y = position[1] + Math.sin(t * 0.5 + position[0] * 0.5) * 0.08;
    }
  });

  // IC chip positions on the PCB
  const ics: [number, number][] = [
    [-0.8, -0.4], [0.0, -0.4], [0.8, -0.4],
    [-0.8,  0.4], [0.2,  0.4], [0.9,  0.4],
  ];

  // Capacitor positions
  const caps: [number, number][] = [
    [-1.2, 0.0], [-1.2, 0.6], [-1.2, -0.6],
    [1.2,  0.0], [ 1.2, 0.6], [ 1.2, -0.6],
  ];

  // Trace lines on PCB surface
  const traceSegs: { x: number; z: number; sx: number; sz: number }[] = [
    { x: -0.4, z: 0.0, sx: 1.2, sz: 0.012 },
    { x:  0.1, z: 0.5, sx: 0.8, sz: 0.012 },
    { x:  0.0, z: -0.5, sx: 1.4, sz: 0.012 },
    { x: -0.6, z: 0.2, sx: 0.012, sz: 0.6 },
    { x:  0.6, z: -0.2, sx: 0.012, sz: 0.8 },
  ];

  return (
    <group ref={groupRef} position={position} rotation={[0, rotY, 0]}>
      {/* PCB Board */}
      <mesh receiveShadow castShadow>
        <boxGeometry args={[3.2, 0.12, 2.2]} />
        <meshStandardMaterial color="#08101a" roughness={0.7} metalness={0.4} />
      </mesh>

      {/* PCB surface traces — glowing gold & cyan bus lines */}
      {traceSegs.map((tr, i) => (
        <mesh key={i} position={[tr.x, 0.065, tr.z]}>
          <boxGeometry args={[tr.sx, 0.008, tr.sz]} />
          <meshStandardMaterial
            ref={i === 0 ? emRef : undefined}
            color={i % 2 === 0 ? "#00f0ff" : "#ffb703"}
            emissive={i % 2 === 0 ? "#00e5ff" : "#ffa200"}
            emissiveIntensity={1.6}
            roughness={0.2}
            metalness={0.8}
          />
        </mesh>
      ))}

      {/* IC chips */}
      {ics.map(([ix, iz], i) => (
        <mesh key={i} position={[ix, 0.16, iz]} castShadow>
          <boxGeometry args={[0.52, 0.12, 0.38]} />
          <meshStandardMaterial color="#1a2233" roughness={0.4} metalness={0.6} />
        </mesh>
      ))}

      {/* Capacitors */}
      {caps.map(([cx, cz], i) => (
        <mesh key={i} position={[cx, 0.28, cz]} castShadow>
          <boxGeometry args={[0.1, 0.32, 0.1]} />
          <meshStandardMaterial color="#2d2212" emissive="#d49a16" emissiveIntensity={0.3} roughness={0.5} metalness={0.7} />
        </mesh>
      ))}

      {/* Edge connector pads — real gold contacts */}
      {Array.from({ length: 12 }, (_, i) => (
        <mesh key={i} position={[(-1.4 + i * 0.26), -0.062, 1.05]}>
          <boxGeometry args={[0.14, 0.004, 0.22]} />
          <meshStandardMaterial color="#ffc300" emissive="#ffaa00" emissiveIntensity={0.6} roughness={0.1} metalness={0.98} />
        </mesh>
      ))}
    </group>
  );
};

// Three project chip displays
const PROJECT_CHIPS = [
  { position: [-12, 1.5, 30] as [number, number, number], label: 'Monolith API Engine', rotY: 0.3 },
  { position: [0,   1.5, 34] as [number, number, number], label: 'CyberNova Platform',  rotY: 0.0 },
  { position: [12,  1.5, 30] as [number, number, number], label: 'Neural Grid System',  rotY: -0.3 },
];

export const ProjectChips: React.FC = () => (
  <group>
    {/* Raised platform for chips */}
    <mesh position={[0, 0.5, 31]} receiveShadow>
      <boxGeometry args={[36, 1.0, 12]} />
      <meshStandardMaterial color="#0c121e" roughness={0.7} metalness={0.3} />
    </mesh>
    {/* Platform trace edge — neon cyan border */}
    <mesh position={[0, 1.01, 25.5]}>
      <boxGeometry args={[36, 0.03, 0.12]} />
      <meshStandardMaterial color="#00f0ff" emissive="#00e5ff" emissiveIntensity={2.2} roughness={0.1} metalness={0.9} />
    </mesh>
    <mesh position={[0, 1.01, 36.5]}>
      <boxGeometry args={[36, 0.03, 0.12]} />
      <meshStandardMaterial color="#00f0ff" emissive="#00e5ff" emissiveIntensity={2.2} roughness={0.1} metalness={0.9} />
    </mesh>

    {PROJECT_CHIPS.map((chip, i) => (
      <ChipModule key={i} position={chip.position} label={chip.label} rotY={chip.rotY} />
    ))}
  </group>
);
