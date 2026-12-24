'use client';

import React, { useMemo } from 'react';
import * as THREE from 'three';

interface CityRoadFloorProps {
  isDark?: boolean;
}

// CityRoadFloor â€” Monumental Architectural Large Square Slabs (Lempeng Persegi Mewah)
// Renders expansive large square architectural plaza slabs with deep recessed bevel seams,
// subtle natural stone micro-texture, and luxurious tone variations.
export const CityRoadFloor: React.FC<CityRoadFloorProps> = ({ isDark = false }) => {
  const uniforms = useMemo(
    () => ({
      uIsDark: { value: isDark ? 1.0 : 0.0 },
      // Day Mode: Luxury light concrete / polished sandstone square slabs
      uSlabLightA: { value: new THREE.Color('#f1f5f9') },
      uSlabLightB: { value: new THREE.Color('#e2e8f0') },
      uSeamLight:  { value: new THREE.Color('#94a3b8') },
      // Night Mode: Deep graphite & obsidian monolithic slabs with dark steel seams
      uSlabDarkA:  { value: new THREE.Color('#0b0f19') },
      uSlabDarkB:  { value: new THREE.Color('#111827') },
      uSeamDark:   { value: new THREE.Color('#030712') },
    }),
    []
  );

  React.useEffect(() => {
    uniforms.uIsDark.value = isDark ? 1.0 : 0.0;
  }, [isDark, uniforms]);

  const slabShader = useMemo(() => {
    return {
      vertexShader: `
        varying vec2 vWorldCoord;
        varying vec3 vWorldPos;
        void main() {
          vec4 worldPos = modelMatrix * vec4(position, 1.0);
          vWorldCoord = worldPos.xz;
          vWorldPos = worldPos.xyz;
          gl_Position = projectionMatrix * viewMatrix * worldPos;
        }
      `,
      fragmentShader: `
        uniform float uIsDark;
        uniform vec3 uSlabLightA;
        uniform vec3 uSlabLightB;
        uniform vec3 uSeamLight;
        uniform vec3 uSlabDarkA;
        uniform vec3 uSlabDarkB;
        uniform vec3 uSeamDark;
        varying vec2 vWorldCoord;
        varying vec3 vWorldPos;

        // Clean high-definition hash
        float hash(vec2 p) {
          p = fract(p * vec2(127.1, 311.7));
          p += dot(p, p + 23.45);
          return fract(p.x * p.y);
        }

        // Fine stone micro-grain
        float stoneNoise(vec2 p) {
          vec2 i = floor(p);
          vec2 f = fract(p);
          f = f * f * (3.0 - 2.0 * f);
          float a = hash(i);
          float b = hash(i + vec2(1.0, 0.0));
          float c = hash(i + vec2(0.0, 1.0));
          float d = hash(i + vec2(1.0, 1.0));
          return mix(mix(a, b, f.x), mix(c, d, f.x), f.y);
        }

        void main() {
          vec2 pos = vWorldCoord;

          // 1. Large Monumental Square Grid (Slab Size: 12.0 x 12.0 units)
          float slabSize = 12.0;
          vec2 cellId = floor(pos / slabSize);
          vec2 cellUv = fract(pos / slabSize);

          // 2. Crisp Recessed Seam Grooves
          float seamWidth = 0.025;
          vec2 distToEdge = min(cellUv, 1.0 - cellUv);
          float minEdge = min(distToEdge.x, distToEdge.y);

          // Beveled edge transition
          float slabMask = smoothstep(0.0, seamWidth, minEdge);

          // 3. Subtle Luxury Stone Texture
          float rand = hash(cellId);
          float grain = stoneNoise(vWorldCoord * 4.0) * 0.08 + stoneNoise(vWorldCoord * 16.0) * 0.04;

          // Color Palettes
          vec3 slabBaseA = mix(uSlabLightA, uSlabDarkA, uIsDark);
          vec3 slabBaseB = mix(uSlabLightB, uSlabDarkB, uIsDark);
          vec3 seamColor = mix(uSeamLight,  uSeamDark,  uIsDark);

          // Alternating architectural slab tones
          vec3 slabColor = mix(slabBaseA, slabBaseB, rand * 0.6);
          slabColor *= (0.94 + grain);

          // Subtle ambient occlusion shadow inside seam grooves
          float innerShadow = smoothstep(seamWidth * 0.8, seamWidth * 2.8, minEdge);
          slabColor = mix(slabColor * 0.82, slabColor, innerShadow);

          // Combine Slabs with Seam Grooves (Sangat ringan, zero overhead GPU)
          vec3 finalSurface = mix(seamColor, slabColor, slabMask);

          gl_FragColor = vec4(finalSurface, 1.0);
        }
      `,
    };
  }, []);

  // Expansive solid floor footprint: width 1200, depth 1200 centered at [0, 0.0, 35.0]
  // Completely covers all vistas, avenues, and sightlines with zero void / see-through holes
  return (
    <group position={[0, 0.0, 35.0]}>
      {/* 1. Main Architectural Plaza Slabs */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, 0.0, 0]}>
        <planeGeometry args={[1200, 1200]} />
        <shaderMaterial
          vertexShader={slabShader.vertexShader}
          fragmentShader={slabShader.fragmentShader}
          uniforms={uniforms}
          depthWrite={true}
        />
      </mesh>

      {/* 2. Solid Underside Ground Foundation (Mencegah tembus pandang atau lubang di bawah kota) */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, -0.05, 0]}>
        <planeGeometry args={[1400, 1400]} />
        <meshBasicMaterial color={isDark ? '#05070f' : '#cbd5e1'} depthWrite={true} />
      </mesh>
    </group>
  );
};

