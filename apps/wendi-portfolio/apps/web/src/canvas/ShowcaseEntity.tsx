'use client';

import React, { useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';

interface ShowcaseEntityProps {
  scrollProgress: number;
}

export const ShowcaseEntity: React.FC<ShowcaseEntityProps> = ({ scrollProgress }) => {
  const groupRef = useRef<THREE.Group>(null!);
  const logoGroupRef = useRef<THREE.Group>(null!);

  useFrame((_, delta) => {
    if (groupRef.current) {
      // Dynamic breathing hover on pedestal
      groupRef.current.position.y = Math.sin(Date.now() * 0.0018) * 0.08 + 0.1;
    }
    if (logoGroupRef.current) {
      // 360 continuous rotation during exploration
      logoGroupRef.current.rotation.y += delta * 0.5;
    }
  });

  return (
    <group ref={groupRef} position={[0, 0, 0]}>
      {/* 3D Realistic Cybenrovadev Solid Monolith Insignia */}
      <group ref={logoGroupRef} position={[0, 0.4, 0]}>
        {/* Stripe 1: Left Crimson Red */}
        <mesh position={[-0.85, 0, 0]} rotation={[0, 0, -0.38]}>
          <boxGeometry args={[0.32, 2.2, 0.35]} />
          <meshStandardMaterial
            color="#FF1A1A"
            emissive="#770000"
            roughness={0.2}
            metalness={0.7}
          />
        </mesh>

        {/* Stripe 2: Middle Crimson Red */}
        <mesh position={[-0.32, 0, 0]} rotation={[0, 0, -0.38]}>
          <boxGeometry args={[0.32, 2.2, 0.35]} />
          <meshStandardMaterial
            color="#FF1A1A"
            emissive="#770000"
            roughness={0.2}
            metalness={0.7}
          />
        </mesh>

        {/* Stripe 3: Right Cobalt Blue */}
        <mesh position={[0.55, 0, 0]} rotation={[0, 0, -0.38]}>
          <boxGeometry args={[0.42, 2.2, 0.35]} />
          <meshStandardMaterial
            color="#0022FF"
            emissive="#000D77"
            roughness={0.2}
            metalness={0.7}
          />
        </mesh>

        {/* Floating Halo Rings around the insignia */}
        <mesh rotation={[Math.PI / 2, 0, 0]} position={[0, -0.8, 0]}>
          <ringGeometry args={[1.5, 1.54, 64]} />
          <meshBasicMaterial color="#FFFFFF" transparent opacity={0.4} side={THREE.DoubleSide} />
        </mesh>
      </group>
    </group>
  );
};
