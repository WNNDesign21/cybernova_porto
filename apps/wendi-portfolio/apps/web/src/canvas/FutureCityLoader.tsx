'use client';

import React, { useMemo } from 'react';
import * as THREE from 'three';
import { useGLTF } from '@react-three/drei';
import { useFrame } from '@react-three/fiber';

// FutureCityLoader — High-Tech Futuristic Metropolis (apps/web/public/models/Future-City)
// Loads future_city_baked.glb containing all 21 Skyscrapers, Spires, and Skywalks.
// Replicates and distributes architectural clusters around the perimeter & skyline
// to densely fill the entire canvas viewport and eliminate empty sky/void space.
interface FutureCityLoaderProps {
  onReady?: () => void;
  isDark?: boolean;
  isMobile?: boolean;
}

export const FutureCityLoader: React.FC<FutureCityLoaderProps> = ({ onReady, isDark = false, isMobile = false }) => {
  const gltf = useGLTF('/models/future_city_baked.glb');

  // Shared dynamic uniforms for city building materials
  const cityUniforms = useMemo(
    () => ({
      uTime: { value: 0 },
      uIsDark: { value: isDark ? 1.0 : 0.0 },
    }),
    []
  );

  React.useEffect(() => {
    cityUniforms.uIsDark.value = isDark ? 1.0 : 0.0;
  }, [isDark, cityUniforms]);

  // Hook into render loop to animate office windows and crown pulses
  useFrame(({ clock }) => {
    cityUniforms.uTime.value = clock.getElapsedTime();
  });

  const city = useMemo(() => {
    if (!gltf || !gltf.scene) return null;
    const root = gltf.scene.clone(true);

    // Calculate accurate bounding box of the pure urban metropolis
    const box = new THREE.Box3().setFromObject(root);
    const center = new THREE.Vector3();
    box.getCenter(center);
    const size = new THREE.Vector3();
    box.getSize(size);

    // Center urban metropolis at (0, 0, 0)
    root.position.x = -center.x;
    root.position.y = -box.min.y;
    root.position.z = -center.z;

    // Model span tepat 56.0 unit
    const maxDim = Math.max(size.x, size.z);
    const targetScale = 56.0 / (maxDim || 1.0);

    root.traverse((child) => {
      if ((child as THREE.Mesh).isMesh) {
        const mesh = child as THREE.Mesh;
        mesh.castShadow = false;
        mesh.receiveShadow = false;

        const mat = mesh.material as THREE.MeshStandardMaterial;
        if (mat && mat.name) {
          // 1. CyberGlass (Curtain walls, window facades, skybridges)
          if (mat.name === 'CyberGlass') {
            mat.roughness = 0.06;
            mat.metalness = 0.94;
            mat.onBeforeCompile = (shader) => {
              shader.uniforms.uTime = cityUniforms.uTime;
              shader.uniforms.uIsDark = cityUniforms.uIsDark;

              // Vertex: pass world position and world normal
              shader.vertexShader = `
                varying vec3 vWorldPosition;
                varying vec3 vWorldNormal;
                ${shader.vertexShader}
              `.replace(
                '#include <worldpos_vertex>',
                `#include <worldpos_vertex>
                 vWorldPosition = (modelMatrix * vec4(transformed, 1.0)).xyz;
                 vWorldNormal = normalize(mat3(modelMatrix) * normal);
                `
              );

              // Fragment: render crisp, architectural procedural lit office windows (Ultra-Optimized)
              shader.fragmentShader = `
                uniform float uTime;
                uniform float uIsDark;
                varying vec3 vWorldPosition;
                varying vec3 vWorldNormal;

                float hashWin(vec2 p) {
                  p = fract(p * vec2(123.34, 456.21));
                  p += dot(p, p + 45.32);
                  return fract(p.x * p.y);
                }

                ${shader.fragmentShader}
              `.replace(
                '#include <dithering_fragment>',
                `#include <dithering_fragment>
                if (uIsDark > 0.05 && vWorldPosition.y > 1.2) {
                  // Compute world-aligned window grid (Floor height 1.1, Window width 0.75)
                  vec2 winCoord = vec2(
                    abs(vWorldNormal.z) > 0.5 ? vWorldPosition.x : vWorldPosition.z,
                    vWorldPosition.y
                  );
                  vec2 winGrid = vec2(winCoord.x * 1.333, winCoord.y * 0.909);
                  vec2 cellId = floor(winGrid);
                  vec2 cellUv = fract(winGrid);

                  // Window aperture (80% window glass, 20% mullion framework)
                  float winAperture = step(0.12, cellUv.x) * step(cellUv.x, 0.88) *
                                      step(0.15, cellUv.y) * step(cellUv.y, 0.85);

                  float rnd = hashWin(cellId);
                  // 48% of windows lit at night
                  float isLit = step(0.52, rnd) * winAperture;

                  // Light Color: Warm honey incandescent (2700K) vs Ice-blue modern corporate
                  vec3 winColor = mix(vec3(1.0, 0.82, 0.45), vec3(0.45, 0.85, 1.0), step(0.78, rnd));

                  gl_FragColor.rgb += winColor * (isLit * 1.8 * uIsDark);
                }
                `
              );
            };
          }

          // 2. ArchitecturalGold (Crown Spires, Spire Needles, Apex Accents)
          if (mat.name === 'ArchitecturalGold') {
            mat.roughness = 0.22;
            mat.metalness = 0.85;
            mat.onBeforeCompile = (shader) => {
              shader.uniforms.uTime = cityUniforms.uTime;
              shader.uniforms.uIsDark = cityUniforms.uIsDark;

              shader.fragmentShader = `
                uniform float uTime;
                uniform float uIsDark;
                ${shader.fragmentShader}
              `.replace(
                '#include <dithering_fragment>',
                `#include <dithering_fragment>
                if (uIsDark > 0.05) {
                  // Luxurious golden architectural crown breathing pulse
                  float crownPulse = sin(uTime * 1.5) * 0.25 + 0.75;
                  vec3 goldGleam = vec3(1.0, 0.68, 0.12) * crownPulse * 1.6;
                  gl_FragColor.rgb = mix(gl_FragColor.rgb, gl_FragColor.rgb + goldGleam, uIsDark * 0.7);
                }
                `
              );
            };
          }

          // 3. NeoWhiteCeramic & BrushedTitanium (Exterior Structural Columns & Fins)
          if (mat.name === 'NeoWhiteCeramic' || mat.name === 'BrushedTitanium') {
            mat.roughness = 0.25;
            mat.metalness = 0.45;
          }
        }
      }
    });

    const wrapper = new THREE.Group();
    wrapper.add(root);
    wrapper.scale.set(targetScale, targetScale, targetScale);

    return wrapper;
  }, [gltf, cityUniforms]);

  // ── GRID MATRIKS: Desktop 5 x 5 (24 Replicas), Mobile 3 x 3 Ring (8 Replicas) ──
  // Menjaga siluet kota tetap rapat tanpa lubang, namun 3x lebih hemat draw-calls di GPU HP
  const replicas = useMemo(() => {
    if (!city) return [];

    const PITCH = 56.0;

    // Konfigurasi lengkap Desktop (24 replicas mengelilingi pusat r)
    const fullGrid = [
      // Baris 1: a, b, c, d, e (Z: +210)
      { id: 'a', c: -2, r: 3, rot: Math.PI * 0.5 },
      { id: 'b', c: -1, r: 3, rot: Math.PI * 1.0 },
      { id: 'c', c:  0, r: 3, rot: 0 },
      { id: 'd', c:  1, r: 3, rot: -Math.PI * 0.5 },
      { id: 'e', c:  2, r: 3, rot: Math.PI * 0.25 },

      // Baris 2: f, g, h, i, j (Z: +140)
      { id: 'f', c: -2, r: 2, rot: -Math.PI * 0.25 },
      { id: 'g', c: -1, r: 2, rot: Math.PI * 0.5 },
      { id: 'h', c:  0, r: 2, rot: Math.PI * 1.0 },
      { id: 'i', c:  1, r: 2, rot: -Math.PI * 0.5 },
      { id: 'j', c:  2, r: 2, rot: Math.PI * 0.75 },

      // Baris 3: k, l, m, n, o (Z: +70)
      { id: 'k', c: -2, r: 1, rot: Math.PI * 0.5 },
      { id: 'l', c: -1, r: 1, rot: 0 },
      { id: 'm', c:  0, r: 1, rot: Math.PI * 1.0 },
      { id: 'n', c:  1, r: 1, rot: -Math.PI * 0.5 },
      { id: 'o', c:  2, r: 1, rot: -Math.PI * 0.75 },

      // Baris 4: p, q, [r di pusat 0,0], s, t (Z: 0)
      { id: 'p', c: -2, r: 0, rot: Math.PI * 0.25 },
      { id: 'q', c: -1, r: 0, rot: Math.PI * 0.5 },
      { id: 's', c:  1, r: 0, rot: -Math.PI * 0.5 },
      { id: 't', c:  2, r: 0, rot: -Math.PI * 0.25 },

      // Baris 5: u, v, w, x, y (Z: -70)
      { id: 'u', c: -2, r: -1, rot: Math.PI * 0.75 },
      { id: 'v', c: -1, r: -1, rot: Math.PI * 0.5 },
      { id: 'w', c:  0, r: -1, rot: 0 },
      { id: 'x', c:  1, r: -1, rot: -Math.PI * 0.5 },
      { id: 'y', c:  2, r: -1, rot: -Math.PI * 0.75 },
    ];

    // Konfigurasi Mobile: 8 blok terdekat di sekeliling pusat kota r (Viewport HP tertutup sempurna tanpa drop FPS)
    const mobileGrid = [
      { id: 'l', c: -1, r: 1, rot: 0 },
      { id: 'm', c:  0, r: 1, rot: Math.PI * 1.0 },
      { id: 'n', c:  1, r: 1, rot: -Math.PI * 0.5 },
      { id: 'q', c: -1, r: 0, rot: Math.PI * 0.5 },
      { id: 's', c:  1, r: 0, rot: -Math.PI * 0.5 },
      { id: 'v', c: -1, r: -1, rot: Math.PI * 0.5 },
      { id: 'w', c:  0, r: -1, rot: 0 },
      { id: 'x', c:  1, r: -1, rot: -Math.PI * 0.5 },
    ];

    const activeGrid = isMobile ? mobileGrid : fullGrid;

    return activeGrid.map((cfg) => {
      const cloned = city.clone(true);
      cloned.traverse((child) => {
        if ((child as THREE.Mesh).isMesh) {
          child.castShadow = false;
          child.receiveShadow = false;
          child.frustumCulled = true;
        }
      });
      cloned.position.set(cfg.c * PITCH, 0, cfg.r * PITCH);
      cloned.rotation.y = cfg.rot;
      return cloned;
    });
  }, [city, isMobile]);

  React.useEffect(() => {
    if (city && onReady) {
      // Small delay ensuring WebGL shader compilation and buffer binding is complete
      const timer = setTimeout(() => {
        onReady();
      }, 50);
      return () => clearTimeout(timer);
    }
  }, [city, onReady]);

  if (!city) return null;

  return (
    <group position={[0, 0, 0]}>
      {/* ── CORE METROPOLIS (Renders Immediately) ── */}
      <primitive object={city} />

      {/* ── REPLICATED DENSE URBAN SKYLINE (Shared GPU instances) ── */}
      {replicas.map((rep, idx) => (
        <primitive key={`replica-cluster-${idx}`} object={rep} />
      ))}
    </group>
  );
};

useGLTF.preload('/models/future_city_baked.glb');
