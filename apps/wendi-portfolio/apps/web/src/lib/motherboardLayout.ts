'use client';

import React, { useMemo } from 'react';
import * as THREE from 'three';

// Procedural PCB Component layout matching the high-end macro reference photo
export interface SmdCapacitor {
  x: number;
  z: number;
  w: number;
  h: number;
  d: number;
  rotY?: number;
  isCeramic?: boolean;
}

export interface ICChip {
  x: number;
  z: number;
  w: number;
  h: number;
  d: number;
  pins: number;
  rotY?: number;
}

export interface SolderVia {
  x: number;
  z: number;
  radius: number;
}

export interface AlignmentMark {
  x: number;
  z: number;
  size: number;
}

export interface MotherboardLayout {
  smds: SmdCapacitor[];
  ics: ICChip[];
  vias: SolderVia[];
  marks: AlignmentMark[];
  cylindricalCaps: { x: number; z: number; r: number; h: number }[];
  capsuleInductors: { x: number; z: number; w: number; h: number; d: number }[];
  luminousBlocks: { x: number; z: number; w: number; h: number; d: number }[];
}

export function generateMotherboardLayout(): MotherboardLayout {
  // 1. Two large solid aluminum capacitors on the left
  const cylindricalCaps = [
    { x: -5.2, z: -0.2, r: 0.95, h: 1.5 },
    { x: -5.4, z: 2.1,  r: 0.95, h: 1.5 },
  ];

  // 2. Six luminous power inductor blocks above-left of main chip
  const luminousBlocks = [
    { x: -3.8, z: -2.8, w: 0.52, h: 0.45, d: 0.52 },
    { x: -3.1, z: -3.3, w: 0.52, h: 0.45, d: 0.52 },
    { x: -2.4, z: -3.8, w: 0.52, h: 0.45, d: 0.52 },
    { x: -1.7, z: -4.3, w: 0.52, h: 0.45, d: 0.52 },
    { x: -1.0, z: -4.8, w: 0.52, h: 0.45, d: 0.52 },
    { x: -0.3, z: -5.3, w: 0.52, h: 0.45, d: 0.52 },
  ];

  // 3. Six pill/capsule-shaped metallic inductors on the right
  const capsuleInductors = [
    { x: 4.8, z: 0.8,  w: 0.65, h: 0.7, d: 1.4 },
    { x: 5.6, z: 1.4,  w: 0.65, h: 0.7, d: 1.4 },
    { x: 6.4, z: 2.0,  w: 0.65, h: 0.7, d: 1.4 },
    { x: 7.2, z: 2.6,  w: 0.65, h: 0.7, d: 1.4 },
    { x: 8.0, z: 3.2,  w: 0.65, h: 0.7, d: 1.4 },
    { x: 8.8, z: 3.8,  w: 0.65, h: 0.7, d: 1.4 },
  ];

  // 4. IC Chips with pins
  const ics: ICChip[] = [
    { x: 1.5,  z: -5.6, w: 1.4, h: 0.35, d: 2.8, pins: 16, rotY: 0.6 },
    { x: 5.2,  z: -4.2, w: 1.2, h: 0.32, d: 2.2, pins: 12, rotY: 0.6 },
    { x: 4.6,  z: -1.8, w: 1.8, h: 0.28, d: 1.6, pins: 16, rotY: 0.0 },
    { x: -6.2, z: -3.8, w: 1.1, h: 0.28, d: 1.8, pins: 8,  rotY: 0.4 },
    { x: -2.8, z: 4.8,  w: 1.5, h: 0.32, d: 1.0, pins: 8,  rotY: -0.2 },
    { x: -4.5, z: 5.6,  w: 1.2, h: 0.28, d: 0.9, pins: 6,  rotY: 0.1 },
    { x: 2.8,  z: 6.2,  w: 1.6, h: 0.35, d: 1.2, pins: 8,  rotY: 0.3 },
  ];

  // 5. SMD Capacitors & Resistors (dual-tone ceramic & black packages)
  const smds: SmdCapacitor[] = [
    // Surrounding main chip
    { x: -2.8, z: 1.5,  w: 0.55, h: 0.25, d: 0.9, isCeramic: true },
    { x: -2.1, z: 2.4,  w: 0.55, h: 0.25, d: 0.9, isCeramic: true },
    { x: -1.4, z: 3.2,  w: 0.55, h: 0.25, d: 0.9, isCeramic: true },
    { x: -0.6, z: 4.0,  w: 0.55, h: 0.25, d: 0.9, isCeramic: true },
    { x: 1.2,  z: 3.8,  w: 0.45, h: 0.22, d: 0.7, isCeramic: false },
    { x: 2.0,  z: 4.5,  w: 0.45, h: 0.22, d: 0.7, isCeramic: false },

    // Left cluster
    { x: -6.5, z: 0.2,  w: 0.75, h: 0.30, d: 1.2, isCeramic: true },
    { x: -6.5, z: 2.5,  w: 0.75, h: 0.30, d: 1.2, isCeramic: true },
    { x: -4.2, z: -1.8, w: 0.45, h: 0.20, d: 0.7, isCeramic: false },
    { x: -5.0, z: -2.4, w: 0.45, h: 0.20, d: 0.7, isCeramic: false },
    { x: -7.2, z: -1.5, w: 0.55, h: 0.22, d: 0.8, isCeramic: true },
    { x: -7.0, z: -3.0, w: 0.65, h: 0.26, d: 0.9, isCeramic: false },

    // Top cluster
    { x: 0.6,  z: -3.8, w: 0.48, h: 0.25, d: 0.8, isCeramic: false },
    { x: 1.4,  z: -3.2, w: 0.48, h: 0.25, d: 0.8, isCeramic: false },
    { x: 2.2,  z: -2.6, w: 0.48, h: 0.25, d: 0.8, isCeramic: false },
    { x: 3.0,  z: -2.0, w: 0.48, h: 0.25, d: 0.8, isCeramic: false },

    // Right and bottom mini SMDs
    { x: 3.8,  z: 1.8,  w: 0.35, h: 0.18, d: 0.5, isCeramic: true },
    { x: 4.2,  z: 2.6,  w: 0.35, h: 0.18, d: 0.5, isCeramic: true },
    { x: 4.8,  z: 4.6,  w: 0.55, h: 0.22, d: 0.8, isCeramic: false },
    { x: -0.2, z: 5.6,  w: 0.40, h: 0.18, d: 0.6, isCeramic: true },
    { x: 0.8,  z: 5.2,  w: 0.40, h: 0.18, d: 0.6, isCeramic: false },
  ];

  // 6. Solder Vias (micro circular dots array)
  const vias: SolderVia[] = [];
  // Grid pattern around right area like reference
  for (let r = 0; r < 7; r++) {
    for (let c = 0; c < 5; c++) {
      vias.push({
        x: 3.4 + c * 0.32,
        z: -0.8 + r * 0.35,
        radius: 0.05,
      });
    }
  }
  // Bottom right cluster
  for (let r = 0; r < 8; r++) {
    for (let c = 0; c < 6; c++) {
      vias.push({
        x: 2.2 + c * 0.28,
        z: 4.8 + r * 0.30,
        radius: 0.045,
      });
    }
  }

  // 7. Silk-screen Alignment Crosses ('+')
  const marks: AlignmentMark[] = [
    { x: -3.2, z: 0.8,  size: 0.35 },
    { x: -1.2, z: 2.6,  size: 0.35 },
    { x: 1.8,  z: 1.2,  size: 0.35 },
    { x: 0.4,  z: 3.2,  size: 0.35 },
    { x: -5.8, z: 3.8,  size: 0.40 },
    { x: -4.0, z: 3.4,  size: 0.35 },
    { x: 6.2,  z: 5.4,  size: 0.40 },
    { x: 3.2,  z: -2.8, size: 0.35 },
  ];

  return {
    smds,
    ics,
    vias,
    marks,
    cylindricalCaps,
    capsuleInductors,
    luminousBlocks,
  };
}
