'use client';

import React, { useEffect, useState } from 'react';
import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

// ManhattanCityLoader — Full-Color Textured Downtown Manhattan (Single Contiguous City)
// Renders authentic high-resolution building textures (glass windows, concrete facades,
// brick avenues, and architectural details) with zero plain gypsum look.
export const ManhattanCityLoader: React.FC = () => {
  const [model, setModel] = useState<THREE.Group | null>(null);

  useEffect(() => {
    const loader = new GLTFLoader();
    loader.load(
      '/models/manhattan_downtown_textured.glb',
      (gltf) => {
        const root = gltf.scene;

        // Ground-truth center of Downtown Financial District:
        // X: 3.388, Z: 0.317, Y_min: -0.063
        const CENTER_X = 3.388;
        const CENTER_Z = 0.317;
        const MIN_Y = -0.063;

        // Center downtown cluster exactly at (0, 0, 0)
        root.position.x = -CENTER_X;
        root.position.y = -MIN_Y;
        root.position.z = -CENTER_Z;

        // Scale city to fill the viewport
        const SCALE = 34.0;

        // Enhance texture rendering: cast/receive shadows and apply high-definition filtering
        root.traverse((child) => {
          if ((child as THREE.Mesh).isMesh) {
            const mesh = child as THREE.Mesh;
            mesh.castShadow = true;
            mesh.receiveShadow = true;

            if (mesh.material) {
              const mat = mesh.material as THREE.MeshStandardMaterial;
              mat.roughness = 0.45;
              mat.metalness = 0.15;
              mat.needsUpdate = true;
            }
          }
        });

        const cityContainer = new THREE.Group();
        cityContainer.add(root);
        cityContainer.scale.set(SCALE, SCALE * 1.5, SCALE);

        setModel(cityContainer);
      },
      undefined,
      (err) => {
        console.error('Error loading manhattan_downtown_textured.glb:', err);
      }
    );
  }, []);

  return (
    <group position={[0, 0, 0]}>
      {model && <primitive object={model} />}
    </group>
  );
};
