'use client';

import React, { useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';

interface CybenrovaIntroProps {
  scrollProgress: number;
}

export const CybenrovaIntro: React.FC<CybenrovaIntroProps> = ({ scrollProgress }) => {
  const masterGroup = useRef<THREE.Group>(null!);
  const bar1 = useRef<THREE.Mesh>(null!);
  const bar2 = useRef<THREE.Mesh>(null!);
  const bar3 = useRef<THREE.Mesh>(null!);

  const launchCone = useRef<THREE.Mesh>(null!);
  const launchRing = useRef<THREE.Mesh>(null!);
  const impactWave1 = useRef<THREE.Mesh>(null!);
  const impactWave2 = useRef<THREE.Mesh>(null!);
  const impactSphere = useRef<THREE.Mesh>(null!);
  const shockDust = useRef<THREE.Points>(null!);
  const trailPuff = useRef<THREE.Points>(null!);

  // Shockwave radial debris and hypersonic streak dust
  const { dustGeo, trailGeo } = React.useMemo(() => {
    // Ground shockwave debris
    const pts = new Float32Array(800 * 3);
    for (let i = 0; i < 800; i++) {
      const i3 = i * 3;
      const angle = Math.random() * Math.PI * 2;
      const r = 0.5 + Math.random() * 6.5;
      pts[i3] = Math.cos(angle) * r;
      pts[i3 + 1] = Math.random() * 0.8;
      pts[i3 + 2] = Math.sin(angle) * r;
    }
    const dGeo = new THREE.BufferGeometry();
    dGeo.setAttribute('position', new THREE.BufferAttribute(pts, 3));

    // Hypersonic speed stream trails
    const trailPts = new Float32Array(500 * 3);
    for (let i = 0; i < 500; i++) {
      const i3 = i * 3;
      trailPts[i3] = (Math.random() - 0.5) * 4.0;
      trailPts[i3 + 1] = (Math.random() - 0.5) * 3.0;
      trailPts[i3 + 2] = -Math.random() * 30.0;
    }
    const tGeo = new THREE.BufferGeometry();
    tGeo.setAttribute('position', new THREE.BufferAttribute(trailPts, 3));

    return { dustGeo: dGeo, trailGeo: tGeo };
  }, []);

  useFrame(({ clock }) => {
    const elapsed = clock.getElapsedTime(); // Detik sejak mount

    // TIMING PHASES (Total Intro Sequence >= 6.5 Detik):
    // 0.0s - 4.5s : Deep Space Supersonic Chase (Pengejaran dramatis kamera mengikuti 3 batang melesat, rotasi barel 3D, sonic vapor cone)
    // 4.5s - 5.5s : SUDDEN KINETIC DEAD STOP & EXPLOSIVE DUAL WAVEBOOM (Waveboom lantai meledak, shockwave sphere membesar seketika)
    // 5.5s - 6.8s : Perfect Docking & Snap ke lambang Cybenrovadev (-0.38 rad slant)
    // > 6.8s      : Sector 1 Hero State dengan interaktif 3D orbital rotation

    if (elapsed < 4.5) {
      // PHASE 1: HYPERSONIC DEEP SPACE PURSUIT (4.5 DETIK PENGEJARAN DRAMATIS)
      const t = elapsed / 4.5;
      // Exponential rocket trajectory curve
      const easeZ = Math.pow(t, 2.8);
      const currentZ = THREE.MathUtils.lerp(-45.0, 0.5, easeZ);

      // 3 Batang meluncur saling mengejar dengan dynamic twisting & barrel rolls
      const roll1 = t * Math.PI * 6.0;
      const roll2 = t * Math.PI * 6.0 + 0.5;
      const roll3 = t * Math.PI * 6.0 - 0.4;

      if (bar1.current) {
        bar1.current.position.set(
          -2.2 * Math.cos(t * Math.PI * 2),
          1.4 * Math.sin(t * Math.PI * 2),
          currentZ - 3.2
        );
        bar1.current.rotation.set(roll1, 0.4, -0.2);
      }
      if (bar2.current) {
        bar2.current.position.set(
          -0.3 + Math.sin(t * Math.PI * 4) * 0.8,
          0.3 + Math.cos(t * Math.PI * 3) * 0.6,
          currentZ - 1.6
        );
        bar2.current.rotation.set(roll2, -0.3, 0.1);
      }
      if (bar3.current) {
        bar3.current.position.set(
          2.0 * Math.sin(t * Math.PI * 2),
          -1.2 * Math.cos(t * Math.PI * 2),
          currentZ
        );
        bar3.current.rotation.set(roll3, 0.2, -0.4);
      }

      // Supersonic Vapor Cone & Waveboom Ring melesat di depan/sekeliling batang
      if (launchCone.current) {
        launchCone.current.position.set(0, 0, currentZ);
        const coneScale = 1.0 + Math.sin(elapsed * 18.0) * 0.2;
        launchCone.current.scale.set(coneScale, coneScale, 2.5);
        (launchCone.current.material as THREE.MeshBasicMaterial).opacity = 0.35 + Math.sin(elapsed * 25.0) * 0.2;
      }

      if (launchRing.current) {
        // Sonic pulse ripples periodic
        const pulse = (elapsed % 0.8) / 0.8;
        const rScale = pulse * 14.0;
        launchRing.current.position.set(0, 0, currentZ - pulse * 8.0);
        launchRing.current.scale.set(rScale, rScale, 1);
        (launchRing.current.material as THREE.MeshBasicMaterial).opacity = Math.max(0, 0.8 * (1.0 - pulse));
      }

      // Trail streak dust particles
      if (trailPuff.current) {
        trailPuff.current.position.z = currentZ - 5.0;
        (trailPuff.current.material as THREE.PointsMaterial).opacity = 0.7;
      }

      // Reset impact waves
      if (impactWave1.current) (impactWave1.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (impactWave2.current) (impactWave2.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (impactSphere.current) (impactSphere.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (shockDust.current) (shockDust.current.material as THREE.PointsMaterial).opacity = 0;

      // Ensure masterGroup neutral during flight so bar positions are absolute
      if (masterGroup.current) {
        masterGroup.current.position.set(0, 0, 0);
        masterGroup.current.rotation.set(0, 0, 0);
      }
    } else if (elapsed < 5.8) {
      // PHASE 2: WAVEBOOM SUDDEN STOP & MASSIVE EXPLOSIVE SHOCKWAVE (1.3 DETIK)
      const tBrake = (elapsed - 4.5) / 1.3;
      const easeBrake = 1 - Math.pow(1 - tBrake, 3); // Cubic deceleration

      if (masterGroup.current) {
        masterGroup.current.position.set(0, 0, 0);
        masterGroup.current.rotation.set(0, 0, 0);
      }

      // Hide launch artifacts
      if (launchCone.current) (launchCone.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (launchRing.current) (launchRing.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (trailPuff.current) (trailPuff.current.material as THREE.PointsMaterial).opacity = 0;

      // Snap kinetic dead stop into Cybenrovadev insignia positions
      if (bar1.current) {
        bar1.current.position.set(
          THREE.MathUtils.lerp(-2.2, -0.85, easeBrake),
          THREE.MathUtils.lerp(1.4, 0, easeBrake),
          THREE.MathUtils.lerp(0.5, 0, easeBrake)
        );
        bar1.current.rotation.set(0, 0, THREE.MathUtils.lerp(Math.PI, -0.38, easeBrake));
      }
      if (bar2.current) {
        bar2.current.position.set(
          THREE.MathUtils.lerp(-0.3, -0.32, easeBrake),
          THREE.MathUtils.lerp(0.3, 0, easeBrake),
          THREE.MathUtils.lerp(0.5, 0, easeBrake)
        );
        bar2.current.rotation.set(0, 0, THREE.MathUtils.lerp(-Math.PI * 0.5, -0.38, easeBrake));
      }
      if (bar3.current) {
        bar3.current.position.set(
          THREE.MathUtils.lerp(2.0, 0.55, easeBrake),
          THREE.MathUtils.lerp(-1.2, 0, easeBrake),
          THREE.MathUtils.lerp(0.5, 0, easeBrake)
        );
        bar3.current.rotation.set(0, 0, THREE.MathUtils.lerp(Math.PI * 0.8, -0.38, easeBrake));
      }

      // DRAMATIC EXPLODING WAVEBOOM 1: Glowing White/Cyan Floor Shockwave Ring
      if (impactWave1.current) {
        const ring1Scale = tBrake * 22.0; // Rapidly expands to 22 units!
        impactWave1.current.scale.set(ring1Scale, ring1Scale, 1);
        (impactWave1.current.material as THREE.MeshBasicMaterial).opacity = Math.max(0, 1.0 - tBrake * 1.0);
      }

      // DRAMATIC EXPLODING WAVEBOOM 2: Red/Crimson Secondary Outer Shockwave
      if (impactWave2.current) {
        const ring2Scale = Math.pow(tBrake, 0.7) * 28.0;
        impactWave2.current.scale.set(ring2Scale, ring2Scale, 1);
        (impactWave2.current.material as THREE.MeshBasicMaterial).opacity = Math.max(0, 0.85 - tBrake * 0.85);
      }

      // EXPLOSIVE SHOCKWAVE DOME SPHERE (3D Volumetric Waveboom Bubble)
      if (impactSphere.current) {
        const sphereScale = Math.pow(tBrake, 0.6) * 16.0;
        impactSphere.current.scale.set(sphereScale, sphereScale * 0.5, sphereScale);
        (impactSphere.current.material as THREE.MeshBasicMaterial).opacity = Math.max(0, 0.45 * (1.0 - tBrake));
      }

      // Radial dust blast
      if (shockDust.current) {
        const dustScale = 1.0 + tBrake * 4.0;
        shockDust.current.scale.set(dustScale, 1.0 + tBrake * 0.8, dustScale);
        (shockDust.current.material as THREE.PointsMaterial).opacity = Math.max(0, 0.8 - tBrake * 0.8);
      }

    } else {
      // PHASE 3: SECTOR 1 DOCKED STATE & INTERACTIVE 3D ROTATION
      const hoverY = Math.sin(elapsed * 2.0) * 0.05;
      if (masterGroup.current) {
        masterGroup.current.position.y = hoverY;
        // Continuous interactive 3D rotation responding to user and time
        masterGroup.current.rotation.y = (scrollProgress * Math.PI * 1.5) + (elapsed - 5.8) * 0.12;
      }

      if (bar1.current) {
        bar1.current.position.set(-0.85, 0, 0);
        bar1.current.rotation.set(0, 0, -0.38);
      }
      if (bar2.current) {
        bar2.current.position.set(-0.32, 0, 0);
        bar2.current.rotation.set(0, 0, -0.38);
      }
      if (bar3.current) {
        bar3.current.position.set(0.55, 0, 0);
        bar3.current.rotation.set(0, 0, -0.38);
      }

      if (impactWave1.current) (impactWave1.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (impactWave2.current) (impactWave2.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (impactSphere.current) (impactSphere.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (shockDust.current) (shockDust.current.material as THREE.PointsMaterial).opacity = 0;
      if (launchCone.current) (launchCone.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (launchRing.current) (launchRing.current.material as THREE.MeshBasicMaterial).opacity = 0;
      if (trailPuff.current) (trailPuff.current.material as THREE.PointsMaterial).opacity = 0;
    }
  });

  return (
    <group position={[0, 0.2, 0]}>
      {/* Master 3D Rotational Group */}
      <group ref={masterGroup}>
        {/* Bar 1: Left Red Parallelogram with Thick PBR Extrusion */}
        <mesh ref={bar1} castShadow receiveShadow>
          <boxGeometry args={[0.34, 2.3, 0.42]} />
          <meshStandardMaterial
            color="#FF1E1E"
            emissive="#FF0000"
            emissiveIntensity={0.65}
            roughness={0.15}
            metalness={0.85}
          />
        </mesh>

        {/* Bar 2: Middle Red Parallelogram */}
        <mesh ref={bar2} castShadow receiveShadow>
          <boxGeometry args={[0.34, 2.3, 0.42]} />
          <meshStandardMaterial
            color="#FF1E1E"
            emissive="#FF0000"
            emissiveIntensity={0.65}
            roughness={0.15}
            metalness={0.85}
          />
        </mesh>

        {/* Bar 3: Right Cobalt Blue Parallelogram */}
        <mesh ref={bar3} castShadow receiveShadow>
          <boxGeometry args={[0.44, 2.3, 0.42]} />
          <meshStandardMaterial
            color="#0038FF"
            emissive="#0022FF"
            emissiveIntensity={0.75}
            roughness={0.15}
            metalness={0.85}
          />
        </mesh>
      </group>

      {/* SUPERSONIC WAVEBOOM VAPOR CONE */}
      <mesh ref={launchCone} rotation={[Math.PI / 2, 0, 0]}>
        <coneGeometry args={[1.6, 3.5, 32, 1, true]} />
        <meshBasicMaterial color="#FFFFFF" transparent opacity={0} side={THREE.DoubleSide} wireframe />
      </mesh>

      {/* SUPERSONIC SPEED TRAIL PARTICLES */}
      <points ref={trailPuff} geometry={trailGeo}>
        <pointsMaterial size={0.08} color="#FF6666" transparent opacity={0} blending={THREE.AdditiveBlending} />
      </points>

      {/* SUPERSONIC LAUNCH WAVEBOOM EXPANDING RING */}
      <mesh ref={launchRing} rotation={[0, 0, 0]}>
        <ringGeometry args={[0.8, 1.2, 64]} />
        <meshBasicMaterial color="#FF3333" transparent opacity={0} side={THREE.DoubleSide} blending={THREE.AdditiveBlending} />
      </mesh>

      {/* SUDDEN BRAKE IMPACT WAVEBOOM 1: Primary Brilliant White Shockwave */}
      <mesh ref={impactWave1} rotation={[-Math.PI / 2, 0, 0]} position={[0, -1.78, 0]}>
        <ringGeometry args={[0.2, 1.5, 64]} />
        <meshBasicMaterial color="#FFFFFF" transparent opacity={0} side={THREE.DoubleSide} blending={THREE.AdditiveBlending} />
      </mesh>

      {/* SUDDEN BRAKE IMPACT WAVEBOOM 2: Secondary Crimson Blast Ring */}
      <mesh ref={impactWave2} rotation={[-Math.PI / 2, 0, 0]} position={[0, -1.77, 0]}>
        <ringGeometry args={[1.2, 2.4, 64]} />
        <meshBasicMaterial color="#FF2222" transparent opacity={0} side={THREE.DoubleSide} blending={THREE.AdditiveBlending} />
      </mesh>

      {/* 3D VOLUMETRIC WAVEBOOM EXPANDING DOME */}
      <mesh ref={impactSphere} position={[0, -1.78, 0]}>
        <sphereGeometry args={[1.0, 32, 16, 0, Math.PI * 2, 0, Math.PI * 0.5]} />
        <meshBasicMaterial color="#FF5555" transparent opacity={0} wireframe side={THREE.DoubleSide} blending={THREE.AdditiveBlending} />
      </mesh>

      {/* SHOCKWAVE RADIAL BLAST DUST */}
      <points ref={shockDust} geometry={dustGeo} position={[0, -1.75, 0]}>
        <pointsMaterial size={0.09} color="#FFAAAA" transparent opacity={0} blending={THREE.AdditiveBlending} />
      </points>
    </group>
  );
};
