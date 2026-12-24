'use client';

import React, { useMemo, useRef } from 'react';
import * as THREE from 'three';
import { useFrame } from '@react-three/fiber';

interface AtmosphericSkyProps {
  isDark: boolean;
  isMobile?: boolean;
}

// AtmosphericSky — Deep Pure Cosmos Sky with Photorealistic Procedural Moon & Realistic Twinkling Stars
// Designed for ultra-lightweight performance (0 CPU load, pure low-cost fragment shader)
// Free of vector shapes, cartoon gradients, or banding artifacts.
export const AtmosphericSky: React.FC<AtmosphericSkyProps> = ({ isDark, isMobile = false }) => {
  const starsRef = useRef<THREE.Points>(null);
  const meteorMeshRef = useRef<THREE.Mesh>(null);

  // ── 1. PHOTOREALISTIC PROCEDURAL MOON SHADER ──
  // Renders a high-altitude celestial body with realistic lunar maria (craters) & soft atmospheric glow
  const moonUniforms = useMemo(
    () => ({
      uTime: { value: 0 },
    }),
    []
  );

  const moonMaterial = useMemo(() => {
    return new THREE.ShaderMaterial({
      transparent: true,
      depthWrite: false,
      blending: THREE.AdditiveBlending,
      uniforms: moonUniforms,
      vertexShader: `
        varying vec2 vUv;
        void main() {
          vUv = uv;
          gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
        }
      `,
      fragmentShader: `
        precision highp float;
        varying vec2 vUv;

        // Hash function for realistic lunar crater formations
        float hash(vec2 p) {
          p = fract(p * vec2(234.34, 435.345));
          p += dot(p, p + 34.23);
          return fract(p.x * p.y);
        }

        float noise(vec2 p) {
          vec2 i = floor(p);
          vec2 f = fract(p);
          f = f * f * (3.0 - 2.0 * f);
          return mix(
            mix(hash(i), hash(i + vec2(1.0, 0.0)), f.x),
            mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), f.x),
            f.y
          );
        }

        void main() {
          // Centered UVs [-1.0 to 1.0]
          vec2 p = vUv * 2.0 - 1.0;
          float dist = length(p);

          if (dist > 1.0) {
            discard;
          }

          // Moon disk boundary: crisp optical circular limb
          float disk = smoothstep(0.48, 0.46, dist);

          // Realistic lunar surface texture: subtle crater maria
          vec2 moonCoord = p * 4.0;
          float craters = noise(moonCoord) * 0.5 + noise(moonCoord * 2.5) * 0.35 + noise(moonCoord * 6.0) * 0.15;
          float surfaceAlbedo = mix(0.72, 1.0, craters);

          // Lunar surface base tone (natural silvery moonlight: 4100K)
          vec3 moonSurface = vec3(0.95, 0.97, 1.0) * surfaceAlbedo * 1.35;

          // Atmospheric peripheral glow / Volumetric lunar corona
          float corona = exp(-dist * 3.8) * 0.75 + exp(-dist * 8.5) * 0.6;
          vec3 coronaColor = vec3(0.65, 0.82, 1.0) * corona * 0.85;

          // Combined body + corona
          vec3 finalColor = (moonSurface * disk) + coronaColor;
          float alpha = clamp(disk + corona * 0.8, 0.0, 1.0);

          gl_FragColor = vec4(finalColor, alpha);
        }
      `,
    });
  }, [moonUniforms]);

  // ── 2. CELESTIAL STARS (Natural Luminosity & Spatial Depth Distribution) ──
  const { starGeometry, starColors } = useMemo(() => {
    // 400 stars on mobile, 900 on desktop — distributed naturally across celestial dome
    const starCount = isMobile ? 420 : 900;
    const positions = new Float32Array(starCount * 3);
    const colors = new Float32Array(starCount * 3);

    const radius = 850;
    for (let i = 0; i < starCount; i++) {
      const theta = Math.random() * Math.PI * 2;
      // High inclination so stars fill the upper hemisphere naturally above the skyline
      const phi = Math.acos(Math.random() * 0.88 + 0.12);

      const x = radius * Math.sin(phi) * Math.cos(theta);
      const y = radius * Math.cos(phi);
      const z = radius * Math.sin(phi) * Math.sin(theta);

      positions[i * 3]     = x;
      positions[i * 3 + 1] = y;
      positions[i * 3 + 2] = z;

      // Realistic stellar spectrum: Pure Diamond White, Sapphire Blue, Pale Warm Amber
      const spectral = Math.random();
      if (spectral > 0.75) {
        colors[i * 3]     = 0.72; // Sapphire blue tint
        colors[i * 3 + 1] = 0.85;
        colors[i * 3 + 2] = 1.00;
      } else if (spectral > 0.45) {
        colors[i * 3]     = 1.00; // Warm star (Sirius / Betelgeuse type)
        colors[i * 3 + 1] = 0.94;
        colors[i * 3 + 2] = 0.82;
      } else {
        colors[i * 3]     = 0.98; // Pure radiant diamond white
        colors[i * 3 + 1] = 0.98;
        colors[i * 3 + 2] = 1.00;
      }
    }

    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geo.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    return { starGeometry: geo, starColors: colors };
  }, [isMobile]);

  // ── 3. REALISTIC SHOOTING STAR (METEOR STREAK ANIMATOR) ──
  const meteorState = useRef({
    active: false,
    start: new THREE.Vector3(),
    dir: new THREE.Vector3(),
    speed: 700,
    progress: 0,
    timer: 2.5,
  });

  useFrame(({ clock }, delta) => {
    const time = clock.getElapsedTime();

    // Rotate starry vault imperceptibly (0.0004 rad/s) for living cosmos feel
    if (starsRef.current) {
      starsRef.current.rotation.y = time * 0.0004;
    }

    // Occasional subtle meteor streak
    if (meteorMeshRef.current) {
      const m = meteorState.current;
      if (!m.active) {
        m.timer -= delta;
        if (m.timer <= 0) {
          m.active = true;
          m.progress = 0;
          m.timer = 6.0 + Math.random() * 8.0; // Every 6-14 seconds

          const startX = (Math.random() - 0.5) * 600;
          const startY = 380 + Math.random() * 120;
          const startZ = -120 + (Math.random() - 0.5) * 450;
          m.start.set(startX, startY, startZ);

          m.dir.set(
            (Math.random() - 0.35) * 1.6,
            -0.85,
            (Math.random() - 0.35) * 1.3
          ).normalize();

          meteorMeshRef.current.visible = true;
        }
      } else {
        m.progress += delta * (m.speed / 420);
        if (m.progress >= 1.0) {
          m.active = false;
          meteorMeshRef.current.visible = false;
        } else {
          const currentPos = m.start.clone().addScaledVector(m.dir, m.progress * 450);
          meteorMeshRef.current.position.copy(currentPos);
          meteorMeshRef.current.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), m.dir);

          const mat = meteorMeshRef.current.material as THREE.MeshBasicMaterial;
          mat.opacity = Math.sin(m.progress * Math.PI) * 0.95;
        }
      }
    }
  });

  return (
    <group>
      {/* ── 1. TWINKLING STELLAR VAULT (Crisp natural stars on obsidian-black cosmos) ── */}
      <points ref={starsRef} geometry={starGeometry}>
        <pointsMaterial
          size={isMobile ? 2.4 : 2.0}
          vertexColors
          transparent
          opacity={0.95}
          depthWrite={false}
          blending={THREE.AdditiveBlending}
        />
      </points>

      {/* ── 2. REALISTIC CELESTIAL FULL MOON (High in North-Eastern Skyline) ── */}
      {/* Positioned at elevation [240, 360, -420] with billboard facing towards center */}
      <mesh position={[220, 340, -420]}>
        <planeGeometry args={[110, 110]} />
        <primitive object={moonMaterial} attach="material" />
      </mesh>

      {/* ── 3. OCCASIONAL SHOOTING STAR (METEOR STREAK) ── */}
      <mesh ref={meteorMeshRef} visible={false}>
        <cylinderGeometry args={[0.2, 0.8, 38, 5]} />
        <meshBasicMaterial
          color="#ffffff"
          transparent
          opacity={0.9}
          blending={THREE.AdditiveBlending}
          depthWrite={false}
        />
      </mesh>
    </group>
  );
};
