'use client';

import React, { useEffect, useState } from 'react';
import * as THREE from 'three';
import { FBXLoader } from 'three/examples/jsm/loaders/FBXLoader.js';

// MotherboardModelLoader — Loads and renders:
// "apps/web/public/models/Motherboard.fbx"
// Normalized scale, centered, with rich metallic PBR materials & cyber lighting
export const MotherboardModelLoader: React.FC = () => {
  const [model, setModel] = useState<THREE.Group | null>(null);

  useEffect(() => {
    const loader = new FBXLoader();
    loader.load(
      '/models/Motherboard.fbx',
      (fbx) => {
        // Calculate bounding box for normalization
        const box = new THREE.Box3().setFromObject(fbx);
        const size = new THREE.Vector3();
        box.getSize(size);
        const center = new THREE.Vector3();
        box.getCenter(center);

        // Center model at origin
        fbx.position.x = -center.x;
        fbx.position.y = -box.min.y; // Sit directly on floor plane
        fbx.position.z = -center.z;

        // Apply dark cyber metallic materials with PBR specular highlights
        fbx.traverse((child) => {
          if ((child as THREE.Mesh).isMesh) {
            const mesh = child as THREE.Mesh;
            mesh.castShadow = true;
            mesh.receiveShadow = true;

            // Give realistic dark gunmetal / obsidian finish with specular reflections
            mesh.material = new THREE.MeshStandardMaterial({
              color: new THREE.Color(0x182030),
              roughness: 0.28,
              metalness: 0.82,
            });
          }
        });

        const wrapper = new THREE.Group();
        wrapper.add(fbx);

        // Normalize to standard 36 units footprint
        const maxDim = Math.max(size.x, size.z);
        const targetScale = 36.0 / (maxDim || 1.0);
        wrapper.scale.set(targetScale, targetScale, targetScale);

        setModel(wrapper);
      },
      undefined,
      (err) => {
        console.error('Failed to load Motherboard.fbx:', err);
      }
    );
  }, []);

  return (
    <group position={[0, 0, 0]}>
      {model && <primitive object={model} />}

      {/* Radiant Orange Underglow Beacon under the CPU Socket */}
      <pointLight position={[3.0, 3.5, 1.6]} intensity={5.0} color="#ff5500" distance={25} decay={1.7} />

      {/* Edge Lightstrip Accent */}
      <mesh position={[18.0, 0.4, 0]}>
        <boxGeometry args={[0.2, 0.2, 34.0]} />
        <meshStandardMaterial color="#00f0ff" emissive="#00f0ff" emissiveIntensity={3.2} roughness={0.1} />
      </mesh>
    </group>
  );
};
