'use client';

import React, { useRef, useMemo, useEffect } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { generateBuildings, BuildingData } from '../lib/cityGeometry';
import { windowVert, windowFrag } from '../shaders/cityShaders';

// BuildingGrid — Dense procedural cyber metropolis with multi-colored accents & reflective bevels
export const BuildingGrid: React.FC = () => {
  const buildings = useMemo(() => generateBuildings(), []);

  const bodyRef   = useRef<THREE.InstancedMesh>(null!);
  const winRef    = useRef<THREE.InstancedMesh>(null!);
  const capRef    = useRef<THREE.InstancedMesh>(null!);
  const winMatRef = useRef<THREE.ShaderMaterial>(null!);

  const winUniforms = useRef({
    uTime:    { value: 0 },
    uFlicker: { value: 1.0 },
  });

  useEffect(() => {
    if (!bodyRef.current) return;
    const dummy = new THREE.Object3D();
    const col   = new THREE.Color();
    const capCol = new THREE.Color();

    buildings.forEach((b: BuildingData, i: number) => {
      dummy.position.set(b.x, b.h / 2, b.z);
      dummy.rotation.set(0, 0, 0);
      dummy.scale.set(b.w, b.h, b.d);
      dummy.updateMatrix();
      bodyRef.current.setMatrixAt(i, dummy.matrix);

      // Chassis metallic color variation
      const shade = 0.04 + (b.districtIdx % 5) * 0.015;
      col.setRGB(shade, shade * 1.1, shade * 1.3);
      bodyRef.current.setColorAt(i, col);
    });
    bodyRef.current.instanceMatrix.needsUpdate = true;
    if (bodyRef.current.instanceColor) {
      bodyRef.current.instanceColor.needsUpdate = true;
    }

    // Windows
    if (winRef.current) {
      buildings.forEach((b: BuildingData, i: number) => {
        dummy.position.set(b.x, b.h / 2, b.z + b.d / 2 + 0.02);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(b.w * 0.94, b.h * 0.94, 1);
        dummy.updateMatrix();
        winRef.current.setMatrixAt(i, dummy.matrix);
      });
      winRef.current.instanceMatrix.needsUpdate = true;
    }

    // Multi-colored Roof Cap Halos
    if (capRef.current) {
      buildings.forEach((b: BuildingData, i: number) => {
        dummy.position.set(b.x, b.h + 0.04, b.z);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(b.w + 0.08, 0.08, b.d + 0.08);
        dummy.updateMatrix();
        capRef.current.setMatrixAt(i, dummy.matrix);

        // Assign district-based neon halo colors
        const cIdx = b.districtIdx % 4;
        if (cIdx === 0) capCol.set('#00f0ff');      // Cyan
        else if (cIdx === 1) capCol.set('#ffb703'); // Gold/Amber
        else if (cIdx === 2) capCol.set('#c77dff'); // Neon Violet
        else capCol.set('#00f5d4');                 // Emerald Teal
        capRef.current.setColorAt(i, capCol);
      });
      capRef.current.instanceMatrix.needsUpdate = true;
      if (capRef.current.instanceColor) {
        capRef.current.instanceColor.needsUpdate = true;
      }
    }
  }, [buildings]);

  useFrame(({ clock }) => {
    if (winMatRef.current) {
      winMatRef.current.uniforms.uTime.value = clock.getElapsedTime();
    }
  });

  return (
    <group>
      {/* Metallic Gunmetal Tower Chassis with PBR specular reflectance */}
      <instancedMesh ref={bodyRef} args={[undefined, undefined, buildings.length]} castShadow receiveShadow>
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial roughness={0.32} metalness={0.78} />
      </instancedMesh>

      {/* Multi-colored Window Arrays */}
      <instancedMesh ref={winRef} args={[undefined, undefined, buildings.length]}>
        <planeGeometry args={[1, 1]} />
        <shaderMaterial
          ref={winMatRef}
          vertexShader={windowVert}
          fragmentShader={windowFrag}
          uniforms={winUniforms.current}
          transparent
          depthWrite={false}
          blending={THREE.AdditiveBlending}
        />
      </instancedMesh>

      {/* Roof Halos with Multi-Colored Emissive Glow */}
      <instancedMesh ref={capRef} args={[undefined, undefined, buildings.length]}>
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial
          roughness={0.15}
          metalness={0.9}
          emissive="#ffffff"
          emissiveIntensity={0.8}
        />
      </instancedMesh>
    </group>
  );
};
