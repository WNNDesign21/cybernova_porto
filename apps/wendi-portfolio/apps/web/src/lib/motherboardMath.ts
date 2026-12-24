// Precision Motherboard Mathematical Topology Engine
// Computes exact non-overlapping bounding boxes (AABB), clearances, and multi-lane 45° mitered bus tracks.

export interface ComponentBox {
  id: string;
  name: string;
  x: number;   // Center X
  z: number;   // Center Z
  w: number;   // Width (X span)
  d: number;   // Depth (Z span)
  h: number;   // Height (Y elevation)
  yOffset?: number;
}

// Check for zero-collision between any two component boxes
export function checkCollision(a: ComponentBox, b: ComponentBox, minClearance = 0.4): boolean {
  const overlapX = Math.abs(a.x - b.x) < (a.w / 2 + b.w / 2 + minClearance);
  const overlapZ = Math.abs(a.z - b.z) < (a.d / 2 + b.d / 2 + minClearance);
  return overlapX && overlapZ;
}

// ── 1. MATHEMATICAL PLACEMENT COORDINATES (ATX STANDARD RATIO) ──────
// CPU Socket Origin = [0, -3.0]
export const MOTHERBOARD_COMPONENTS = {
  // Central Processing Subsystem
  cpuSocket:      { id: 'cpu',       name: 'LGA CPU Socket',      x: 0,     z: -3.0,  w: 8.8, d: 8.8, h: 0.8 },
  cpuBracket:     { id: 'bracket',   name: 'ILM Steel Bracket',   x: 0,     z: -3.0,  w: 7.8, d: 7.8, h: 0.15 },
  cpuIhs:         { id: 'ihs',       name: 'Silicon Die IHS',     x: 0,     z: -3.0,  w: 6.2, d: 6.2, h: 0.4 },

  // VRM Heatsink Blocks (L-Shape around CPU with safety clearance)
  vrmLeftHeatsink:{ id: 'vrm_left',  name: 'Left VRM Fin Block',  x: -9.6,  z: -2.8,  w: 3.2, d: 11.2, h: 3.2 },
  vrmTopHeatsink: { id: 'vrm_top',   name: 'Top VRM Fin Block',   x: 0,     z: -12.4, w: 12.0, d: 3.0, h: 3.2 },
  eps8PinDual:    { id: 'eps_pwr',   name: 'Dual EPS 8-Pin',      x: -12.4, z: -12.4, w: 4.2, d: 2.4, h: 1.6 },

  // Memory Subsystem (Right of CPU, exact DDR5 4-channel pitch: gap = 1.65)
  ramSlots: [
    { id: 'ram_0', name: 'DIMM_A1', x: 7.6,  z: -3.0, w: 0.6, d: 13.6, h: 2.8 },
    { id: 'ram_1', name: 'DIMM_A2', x: 9.3,  z: -3.0, w: 0.6, d: 13.6, h: 2.8 },
    { id: 'ram_2', name: 'DIMM_B1', x: 11.0, z: -3.0, w: 0.6, d: 13.6, h: 2.8 },
    { id: 'ram_3', name: 'DIMM_B2', x: 12.7, z: -3.0, w: 0.6, d: 13.6, h: 2.8 },
  ],

  // Storage & Expansion (Vertical cascade below CPU)
  nvme1Armor:     { id: 'm2_1',      name: 'Primary M.2 Armor',   x: 0,     z: 4.5,   w: 4.2, d: 10.2, h: 0.7 },
  pcieSlot1:      { id: 'pcie_1',    name: 'PCIe 5.0 x16 Steel',  x: -2.0,  z: 11.6,  w: 19.5, d: 1.5, h: 0.9 },
  nvme2Armor:     { id: 'm2_2',      name: 'Secondary M.2 Armor', x: 0,     z: 17.5,  w: 4.2, d: 9.4, h: 0.7 },
  pcieSlot2:      { id: 'pcie_2',    name: 'PCIe 4.0 x16 Steel',  x: -2.0,  z: 23.5,  w: 19.5, d: 1.5, h: 0.9 },
  pcieSlot3:      { id: 'pcie_3',    name: 'PCIe x1 Expansion',   x: -7.0,  z: 27.2,  w: 6.5, d: 1.3, h: 0.8 },

  // Peripheral Controllers
  wifiModule:     { id: 'wifi',      name: 'M.2 Wi-Fi E-Key',     x: -18.2, z: 18.0,  w: 4.0, d: 5.2, h: 0.6 },
  cmosBattery:    { id: 'cmos',      name: 'CR2032 Coin Cell',    x: -8.5,  z: 19.2,  w: 3.2, d: 3.2, h: 0.5 },
  biosSpiRom:     { id: 'bios',      name: 'SPI Flash BIOS ROM',  x: -6.0,  z: 14.5,  w: 1.0, d: 1.2, h: 0.4 },
  rtcCrystal:     { id: 'crystal',   name: 'Quartz RTC Crystal',  x: -4.5,  z: 14.5,  w: 0.6, d: 1.0, h: 0.5 },

  // Chipset & Board Power (Right Quadrant)
  chipsetPch:     { id: 'pch',       name: 'Southbridge Heatsink',x: 14.2,  z: 17.5,  w: 8.4, d: 8.4, h: 1.4 },
  atx24Pin:       { id: 'atx24',     name: 'ATX 24-Pin Power',    x: 18.4,  z: -2.2,  w: 2.8, d: 9.6, h: 1.6 },
  sataPorts:      { id: 'sata',      name: '6x SATA Stack',       x: 18.4,  z: 17.5,  w: 2.6, d: 9.0, h: 1.4 },

  // Audio Codec Island (Bottom-Left Shielded Region)
  audioCodec:     { id: 'audio',     name: 'SupremeFX Audio Can', x: -18.5, z: 10.5,  w: 4.2, d: 4.8, h: 0.8 },
  rearIoCover:    { id: 'rear_io',   name: 'Rear I/O Shield Armor',x:-18.8, z: -5.5,  w: 4.6, d: 16.5, h: 5.0 },

  // Diagnostics
  debugDisplay:   { id: 'debug7seg', name: '7-Segment POST LED',  x: 14.0,  z: 27.0,  w: 2.4, d: 1.5, h: 0.7 },
  qLedGroup:      { id: 'qled',      name: '4x Q-LED Array',      x: 15.5,  z: -12.0, w: 2.6, d: 0.8, h: 0.3 },
};

// ── 2. MATHEMATICAL BUS TRACE GENERATOR (45° MITERED MULTI-LANE) ────
export interface CircuitTrace {
  x1: number; z1: number;
  x2: number; z2: number;
  width: number;
  glowIntensity: number; // For glowing orange/gold trace shader
  colorType: number;     // 0: Intense Orange Glow (#ff5500/#ff8800), 1: Pure Gold, 2: Platinum Silver, 3: Electric Cyan
}

export function generateMathematicalPcbTraces(): CircuitTrace[] {
  const traces: CircuitTrace[] = [];

  const addMiteredTrack = (
    startX: number, startZ: number,
    endX: number, endZ: number,
    width = 0.16,
    colorType = 0,
    glow = 1.0
  ) => {
    const dx = endX - startX;
    const dz = endZ - startZ;
    const absX = Math.abs(dx);
    const absZ = Math.abs(dz);

    if (absX < 0.05 || absZ < 0.05) {
      // Direct orthogonal run
      traces.push({ x1: startX, z1: startZ, x2: endX, z2: endZ, width, colorType, glowIntensity: glow });
      return;
    }

    // Standard 45° angle miter
    if (absX >= absZ) {
      const cornerX = startX + Math.sign(dx) * (absX - absZ);
      traces.push({ x1: startX, z1: startZ, x2: cornerX, z2: startZ, width, colorType, glowIntensity: glow });
      traces.push({ x1: cornerX, z1: startZ, x2: endX, z2: endZ, width, colorType, glowIntensity: glow });
    } else {
      const cornerZ = startZ + Math.sign(dz) * (absZ - absX);
      traces.push({ x1: startX, z1: startZ, x2: startX, z2: cornerZ, width, colorType, glowIntensity: glow });
      traces.push({ x1: startX, z1: cornerZ, x2: endX, z2: endZ, width, colorType, glowIntensity: glow });
    }
  };

  // A. CPU to DDR5 Memory Bus: 12 tightly coupled parallel golden serpentine tracks
  for (let i = 0; i < 12; i++) {
    const laneOffset = -5.0 + i * 0.9;
    const cpuX = 4.4;
    const cpuZ = -3.0 + laneOffset * 0.7;
    const ramX = 7.3;
    const ramZ = -3.0 + laneOffset * 1.1;
    addMiteredTrack(cpuX, cpuZ, ramX, ramZ, 0.14, 0, 1.8); // Glowing orange/gold
  }

  // B. Glowing Power Bus Channels Hugging CPU Socket Perimeter (Matching Reference Photo 1 & 2)
  // Double-line glowing orange channel running along the lower perimeter of CPU
  const lowerRibbonY = 0.04;
  const ribbonOffsets = [-0.35, 0, 0.35];
  ribbonOffsets.forEach(off => {
    // Left corridor to CPU bottom
    addMiteredTrack(-7.0, -1.0 + off, -4.8, 1.8 + off, 0.22, 0, 2.5);
    // Across CPU bottom
    addMiteredTrack(-4.8, 1.8 + off, 4.8, 1.8 + off, 0.22, 0, 2.5);
    // Up into RAM corridor
    addMiteredTrack(4.8, 1.8 + off, 6.8, -1.0 + off, 0.22, 0, 2.5);
  });

  // C. CPU to PCIe 5.0 x16 Slot: 16 High-Speed Differential Pairs
  for (let lane = -7; lane <= 7; lane++) {
    const startX = lane * 0.45;
    const startZ = 1.6;
    const pcieX  = -2.0 + lane * 1.1;
    const pcieZ  = 10.8;
    addMiteredTrack(startX, startZ, pcieX, pcieZ, 0.12, 1, 1.2); // Platinum silver & gold
  }

  // D. CPU to M.2 NVMe SSD 1 (Direct 4-Lane Gen 5 Bus)
  for (let lane = -1.5; lane <= 1.5; lane += 1.0) {
    traces.push({ x1: lane * 0.8, z1: 1.5, x2: lane * 0.8, z2: 4.2, width: 0.18, colorType: 0, glowIntensity: 2.2 });
  }

  // E. Chipset Southbridge to SATA Ports (6 Parallel Storage Channels)
  for (let i = 0; i < 6; i++) {
    const cz = 14.5 + i * 1.4;
    addMiteredTrack(17.0, cz, 18.2, cz, 0.2, 1, 1.0);
  }

  // F. Chipset to PCIe 2 & Wi-Fi Module
  addMiteredTrack(10.0, 18.0, -16.0, 18.0, 0.24, 0, 1.5);
  addMiteredTrack(10.0, 20.0, -2.0, 22.5, 0.22, 1, 1.2);

  // G. Audio Moat Neon Cyan Isolation Trench (Encircling Audio Codec)
  const audioMoatPoints = [
    [-15.5, 7.0], [-21.5, 7.0], [-21.5, 14.0], [-15.5, 14.0]
  ];
  for (let i = 0; i < audioMoatPoints.length - 1; i++) {
    traces.push({
      x1: audioMoatPoints[i][0], z1: audioMoatPoints[i][1],
      x2: audioMoatPoints[i+1][0], z2: audioMoatPoints[i+1][1],
      width: 0.28, colorType: 3, glowIntensity: 3.2 // Neon Cyan
    });
  }

  return traces;
}
