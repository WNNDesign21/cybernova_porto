'use client';

import React, { useRef, useMemo, useEffect } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { generateMotherboardLayout } from '../lib/motherboardLayout';

// MotherboardCore — Identical 3D replication of the reference photo:
// - Central Matte Obsidian Microchip with Chamfered Corners
// - Intense Amber/Gold Radiant Underglow (#ff7b00)
// - Row of 6 High-Intensity Luminous SMD Power Blocks
// - Two Solid Brushed Aluminum Cylindrical Capacitors
// - Row of 6 Metallic Capsule-shaped Inductors
// - Dual-tone Ceramic Capacitors, SMD Resistors, SOIC ICs, and Alignment Marks (+)
export const MotherboardCore: React.FC = () => {
  const layout = useMemo(() => generateMotherboardLayout(), []);

  // Main Chip ref for subtle breathing underglow
  const underglowLight = useRef<THREE.PointLight>(null!);
  const underglowMeshMat = useRef<THREE.MeshBasicMaterial>(null!);
  const luminousBlockMat = useRef<THREE.MeshStandardMaterial>(null!);

  const smdBodyRef   = useRef<THREE.InstancedMesh>(null!);
  const smdPinRef    = useRef<THREE.InstancedMesh>(null!);
  const viaRef       = useRef<THREE.InstancedMesh>(null!);
  const capRef       = useRef<THREE.InstancedMesh>(null!);
  const capsuleRef   = useRef<THREE.InstancedMesh>(null!);
  const luminousRef  = useRef<THREE.InstancedMesh>(null!);

  // Populate Instanced Meshes
  useEffect(() => {
    const dummy = new THREE.Object3D();

    // 1. SMD Bodies
    if (smdBodyRef.current) {
      const col = new THREE.Color();
      layout.smds.forEach((s, i) => {
        dummy.position.set(s.x, s.h / 2, s.z);
        dummy.rotation.set(0, s.rotY || 0, 0);
        dummy.scale.set(s.w * 0.7, s.h, s.d * 0.7);
        dummy.updateMatrix();
        smdBodyRef.current.setMatrixAt(i, dummy.matrix);

        // Ceramic is warm matte beige/brown, standard is dark graphite
        if (s.isCeramic) {
          col.set('#8c6b45');
        } else {
          col.set('#16181c');
        }
        smdBodyRef.current.setColorAt(i, col);
      });
      smdBodyRef.current.instanceMatrix.needsUpdate = true;
      if (smdBodyRef.current.instanceColor) {
        smdBodyRef.current.instanceColor.needsUpdate = true;
      }
    }

    // 2. SMD Silver Terminal Pins (both ends)
    if (smdPinRef.current) {
      let pi = 0;
      layout.smds.forEach(s => {
        // End 1
        dummy.position.set(s.x, s.h / 2, s.z + s.d * 0.38);
        dummy.rotation.set(0, s.rotY || 0, 0);
        dummy.scale.set(s.w * 0.74, s.h * 1.02, s.d * 0.22);
        dummy.updateMatrix();
        smdPinRef.current.setMatrixAt(pi++, dummy.matrix);

        // End 2
        dummy.position.set(s.x, s.h / 2, s.z - s.d * 0.38);
        dummy.rotation.set(0, s.rotY || 0, 0);
        dummy.scale.set(s.w * 0.74, s.h * 1.02, s.d * 0.22);
        dummy.updateMatrix();
        smdPinRef.current.setMatrixAt(pi++, dummy.matrix);
      });
      smdPinRef.current.instanceMatrix.needsUpdate = true;
    }

    // 3. Solder Vias (Gold/Silver micro dots)
    if (viaRef.current) {
      layout.vias.forEach((v, i) => {
        dummy.position.set(v.x, 0.02, v.z);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(v.radius * 2, 0.02, v.radius * 2);
        dummy.updateMatrix();
        viaRef.current.setMatrixAt(i, dummy.matrix);
      });
      viaRef.current.instanceMatrix.needsUpdate = true;
    }

    // 4. Solid Aluminum Cylindrical Capacitors
    if (capRef.current) {
      layout.cylindricalCaps.forEach((c, i) => {
        dummy.position.set(c.x, c.h / 2, c.z);
        dummy.rotation.set(0, 0, 0);
        dummy.scale.set(c.r, c.h, c.r);
        dummy.updateMatrix();
        capRef.current.setMatrixAt(i, dummy.matrix);
      });
      capRef.current.instanceMatrix.needsUpdate = true;
    }

    // 5. Capsule Inductors
    if (capsuleRef.current) {
      layout.capsuleInductors.forEach((cp, i) => {
        dummy.position.set(cp.x, cp.h / 2, cp.z);
        dummy.rotation.set(0, 0.45, 0);
        dummy.scale.set(cp.w, cp.h, cp.d);
        dummy.updateMatrix();
        capsuleRef.current.setMatrixAt(i, dummy.matrix);
      });
      capsuleRef.current.instanceMatrix.needsUpdate = true;
    }

    // 6. Luminous Power Blocks
    if (luminousRef.current) {
      layout.luminousBlocks.forEach((lb, i) => {
        dummy.position.set(lb.x, lb.h / 2, lb.z);
        dummy.rotation.set(0, 0.45, 0);
        dummy.scale.set(lb.w, lb.h, lb.d);
        dummy.updateMatrix();
        luminousRef.current.setMatrixAt(i, dummy.matrix);
      });
      luminousRef.current.instanceMatrix.needsUpdate = true;
    }
  }, [layout]);

  useFrame(({ clock }) => {
    const t = clock.getElapsedTime();
    // Warm organic breathing underglow
    const intensity = 3.8 + Math.sin(t * 1.5) * 0.6;
    if (underglowLight.current) {
      underglowLight.current.intensity = intensity;
    }
    if (underglowMeshMat.current) {
      underglowMeshMat.current.opacity = 0.85 + Math.sin(t * 1.5) * 0.15;
    }
    if (luminousBlockMat.current) {
      luminousBlockMat.current.emissiveIntensity = 2.4 + Math.sin(t * 2.0) * 0.4;
    }
  });

  return (
    <group position={[0, 0, 0]}>
      {/* ── PCB SUBSTRATE FLOOR ───────────────────────────── */}
      {/* Dark charcoal matte PCB with subtle milling layers */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, -0.01, 0]} receiveShadow>
        <planeGeometry args={[60, 60]} />
        <meshStandardMaterial color="#0c0e12" roughness={0.68} metalness={0.25} />
      </mesh>

      {/* PCB Raised Copper Milled Zones */}
      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[-3.2, 0.005, 0.8]}>
        <planeGeometry args={[14, 12]} />
        <meshStandardMaterial color="#13161c" roughness={0.6} metalness={0.4} />
      </mesh>

      <mesh rotation={[-Math.PI / 2, 0, 0]} position={[4.5, 0.005, 1.2]}>
        <planeGeometry args={[10, 14]} />
        <meshStandardMaterial color="#101318" roughness={0.65} metalness={0.35} />
      </mesh>

      {/* ── CENTRAL MAIN MICROCHIP ────────────────────────── */}
      <group position={[0, 0, 0]}>
        {/* Intense Amber/Orange Underglow Pointlight */}
        <pointLight
          ref={underglowLight}
          position={[0, 0.12, 0]}
          intensity={4.2}
          color="#ff7300"
          distance={10}
          decay={1.8}
        />

        {/* Diffused Underglow Ring/Plane directly beneath the chip */}
        <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, 0.03, 0]}>
          <planeGeometry args={[5.8, 5.8]} />
          <meshBasicMaterial
            ref={underglowMeshMat}
            color="#ff7b00"
            transparent
            opacity={0.9}
            blending={THREE.AdditiveBlending}
          />
        </mesh>

        {/* Silicon Interposer Base (Gold-accented edge) */}
        <mesh position={[0, 0.12, 0]} receiveShadow castShadow>
          <boxGeometry args={[4.9, 0.18, 4.9]} />
          <meshStandardMaterial color="#1c160e" roughness={0.35} metalness={0.7} />
        </mesh>

        {/* Main Chip Die — Chamfered rounded matte black obsidian silicon */}
        <mesh position={[0, 0.38, 0]} castShadow receiveShadow>
          <boxGeometry args={[4.5, 0.38, 4.5]} />
          <meshStandardMaterial
            color="#121418"
            roughness={0.32}
            metalness={0.4}
          />
        </mesh>

        {/* Milled silicon edge border */}
        <mesh position={[0, 0.58, 0]}>
          <boxGeometry args={[4.35, 0.04, 4.35]} />
          <meshStandardMaterial
            color="#08090b"
            roughness={0.25}
            metalness={0.6}
          />
        </mesh>
      </group>

      {/* ── 6 LUMINOUS SMD POWER BLOCKS (Top-Left of Chip) ── */}
      <instancedMesh
        ref={luminousRef}
        args={[undefined, undefined, layout.luminousBlocks.length]}
        castShadow
      >
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial
          ref={luminousBlockMat}
          color="#fff5db"
          emissive="#ffcc44"
          emissiveIntensity={2.8}
          roughness={0.15}
          metalness={0.8}
        />
      </instancedMesh>

      {/* ── 2 SOLID ALUMINUM CAPACITORS (Left) ────────────── */}
      <instancedMesh
        ref={capRef}
        args={[undefined, undefined, layout.cylindricalCaps.length]}
        castShadow
        receiveShadow
      >
        <cylinderGeometry args={[1, 1, 1, 32]} />
        <meshStandardMaterial
          color="#d2d6dc"
          roughness={0.22}
          metalness={0.92}
        />
      </instancedMesh>

      {/* Capacitor Square Mounting Plastic Bases */}
      {layout.cylindricalCaps.map((c, i) => (
        <mesh key={i} position={[c.x, 0.06, c.z]}>
          <boxGeometry args={[c.r * 2.2, 0.12, c.r * 2.2]} />
          <meshStandardMaterial color="#0c0e11" roughness={0.8} metalness={0.2} />
        </mesh>
      ))}

      {/* ── 6 CAPSULE INDUCTORS (Right) ───────────────────── */}
      <instancedMesh
        ref={capsuleRef}
        args={[undefined, undefined, layout.capsuleInductors.length]}
        castShadow
        receiveShadow
      >
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial
          color="#646c78"
          roughness={0.25}
          metalness={0.88}
        />
      </instancedMesh>

      {/* ── SMD RESISTORS & CERAMIC CAPACITORS ────────────── */}
      <instancedMesh
        ref={smdBodyRef}
        args={[undefined, undefined, layout.smds.length]}
        castShadow
        receiveShadow
      >
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial roughness={0.55} metalness={0.35} />
      </instancedMesh>

      <instancedMesh
        ref={smdPinRef}
        args={[undefined, undefined, layout.smds.length * 2]}
      >
        <boxGeometry args={[1, 1, 1]} />
        <meshStandardMaterial
          color="#e0e4eb"
          roughness={0.18}
          metalness={0.95}
        />
      </instancedMesh>

      {/* ── IC PACKAGES WITH SOLDER PINS ─────────────────── */}
      {layout.ics.map((ic, i) => (
        <group key={i} position={[ic.x, ic.h / 2, ic.z]} rotation={[0, ic.rotY || 0, 0]}>
          {/* IC Body */}
          <mesh castShadow receiveShadow>
            <boxGeometry args={[ic.w, ic.h, ic.d]} />
            <meshStandardMaterial color="#15171c" roughness={0.65} metalness={0.3} />
          </mesh>
          {/* Pin 1 dot */}
          <mesh position={[-ic.w * 0.35, ic.h * 0.52, -ic.d * 0.38]}>
            <cylinderGeometry args={[0.06, 0.06, 0.04, 16]} />
            <meshStandardMaterial color="#0a0b0d" roughness={0.9} />
          </mesh>
        </group>
      ))}

      {/* ── SOLDER VIAS (Golden / Silver Micro Dots) ──────── */}
      <instancedMesh
        ref={viaRef}
        args={[undefined, undefined, layout.vias.length]}
      >
        <cylinderGeometry args={[1, 1, 1, 12]} />
        <meshStandardMaterial
          color="#ffd166"
          emissive="#d49a16"
          emissiveIntensity={0.6}
          roughness={0.2}
          metalness={0.9}
        />
      </instancedMesh>

      {/* ── SILK-SCREEN ALIGNMENT CROSSES (+) ─────────────── */}
      {layout.marks.map((m, i) => (
        <group key={i} position={[m.x, 0.025, m.z]} rotation={[-Math.PI / 2, 0, 0]}>
          {/* Horizontal bar of cross */}
          <mesh>
            <planeGeometry args={[m.size, 0.08]} />
            <meshBasicMaterial color="#ffffff" transparent opacity={0.88} />
          </mesh>
          {/* Vertical bar of cross */}
          <mesh>
            <planeGeometry args={[0.08, m.size]} />
            <meshBasicMaterial color="#ffffff" transparent opacity={0.88} />
          </mesh>
        </group>
      ))}

      {/* ── ILLUMINATED ORANGE CIRCUIT TRACES ─────────────── */}
      {/* Trace flowing out from right of chip */}
      <mesh position={[2.6, 0.025, 0.5]} rotation={[-Math.PI / 2, 0, 0]}>
        <planeGeometry args={[1.4, 0.06]} />
        <meshBasicMaterial color="#ff7b00" />
      </mesh>
      <mesh position={[3.2, 0.025, 1.1]} rotation={[-Math.PI / 2, 0, -0.785]}>
        <planeGeometry args={[1.2, 0.06]} />
        <meshBasicMaterial color="#ff7b00" />
      </mesh>
      <mesh position={[2.6, 0.025, -0.6]} rotation={[-Math.PI / 2, 0, 0]}>
        <planeGeometry args={[1.2, 0.06]} />
        <meshBasicMaterial color="#ff7b00" />
      </mesh>
    </group>
  );
};
