'use client';

import React from 'react';
import * as THREE from 'three';

export const StudioEnvironment: React.FC = () => {
  return (
    <group position={[0, -1.8, 0]}>
      {/* Reflective Dark Obsidian Wet Floor */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, 0, 0]} receiveShadow>
        <planeGeometry args={[60, 60]} />
        <meshStandardMaterial
          color="#060606"
          roughness={0.12}
          metalness={0.88}
        />
      </mesh>

      {/* Grid Floor Overlay for high-tech spatial perspective */}
      <gridHelper
        args={[50, 50, '#FF3333', '#1A1A1A']}
        position={[0, 0.01, 0]}
      />

      {/* Background Volumetric Neon Light Pillars (Like the Red/White light pillars in download.mp4) */}
      <group position={[0, 2.8, -3.5]}>
        {/* Left Vertical Crimson Pillar */}
        <mesh position={[-1.2, 0, 0]}>
          <boxGeometry args={[0.08, 6.0, 0.08]} />
          <meshBasicMaterial color="#FF2222" />
        </mesh>

        {/* Center Vertical White Neon Pillar */}
        <mesh position={[0, 0, -0.2]}>
          <boxGeometry args={[0.08, 6.0, 0.08]} />
          <meshBasicMaterial color="#FFFFFF" />
        </mesh>

        {/* Right Vertical Cobalt Blue Pillar */}
        <mesh position={[1.2, 0, 0]}>
          <boxGeometry args={[0.08, 6.0, 0.08]} />
          <meshBasicMaterial color="#0022FF" />
        </mesh>
      </group>

      {/* Studio Dramatic 3-Point Lighting */}
      <ambientLight intensity={0.4} />
      {/* Top rim spot */}
      <spotLight
        position={[0, 8, 2]}
        angle={0.6}
        penumbra={0.8}
        intensity={2.5}
        color="#FFFFFF"
      />
      {/* Red Key Light Left */}
      <pointLight position={[-4, 3, 2]} intensity={2.0} color="#FF3333" distance={15} />
      {/* Blue Fill Light Right */}
      <pointLight position={[4, 3, 2]} intensity={2.2} color="#0044FF" distance={15} />
      {/* Back Rim Light */}
      <pointLight position={[0, 4, -4]} intensity={3.0} color="#FFFFFF" distance={12} />
    </group>
  );
};
