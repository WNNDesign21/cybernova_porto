// City Layout Math — Authentic Motherboard Topology & Realistic Component Layout
// Generates interconnected gold/silver PCB trace highways, component architecture, and data paths

export type BuildingType = 'skyscraper' | 'datacenter' | 'cluster' | 'array';

export interface BuildingData {
  x: number;
  z: number;
  w: number;
  d: number;
  h: number;
  type: BuildingType;
  districtIdx: number;
}

export interface TraceLine {
  x1: number; z1: number;
  x2: number; z2: number;
  isMain: boolean;
  colorType: number; // 0: Pure Gold (#ffd700), 1: Platinum Silver (#e2e8f0), 2: Glowing Cyan (#00f0ff), 3: Electric Amber (#ffaa00)
}

export interface DataFlowPath {
  points: [number, number, number][];
  colorIdx: number;
}

// Key Component Anchors on the Authentic Motherboard:
// - CPU: (0, 0)
// - VRM Left: (-10, 0), VRM Top: (0, -12)
// - 4x RAM: (10, -2)
// - NVMe M.2 #1: (0, 10), NVMe M.2 #2: (0, 22)
// - PCIe x16 Slot 1: (-2, 16), PCIe x16 Slot 2: (-2, 28)
// - Wi-Fi M.2 E-Key: (-18, 20)
// - Chipset (Southbridge): (14, 24)
// - ATX 24-Pin Power: (24, -4)
// - Audio Codec Island: (-24, 26)
// - SATA Ports: (24, 18)
// - 4x Datacenter Hubs: ([-75, -75], [75, -75], [-75, 75], [75, 75])

function mkRng(seed: number) {
  let s = seed;
  return () => {
    s = (s * 9301 + 49297) % 233280;
    return s / 233280;
  };
}

// 16 Tech Districts arranged around the peripheral zones (so motherboard core remains clean & visible)
export const DISTRICTS = [
  { name: 'Go / Golang',           cx: -85, cz: -85 },
  { name: 'TypeScript / Node.js',  cx: -35, cz: -85 },
  { name: 'React / Next.js',       cx:  35, cz: -85 },
  { name: 'Rust / Systems',        cx:  85, cz: -85 },
  { name: 'Docker / Kubernetes',   cx: -85, cz: -35 },
  { name: 'MySQL / PostgreSQL',    cx: -55, cz: -15 },
  { name: 'Redis / Cache',         cx:  55, cz: -15 },
  { name: 'Kafka / Messaging',     cx:  85, cz: -35 },
  { name: 'WebGL / Three.js',      cx: -85, cz:  35 },
  { name: 'Linux / Systems',       cx: -55, cz:  45 },
  { name: 'GraphQL / APIs',        cx:  55, cz:  45 },
  { name: 'Cloud / AWS',           cx:  85, cz:  35 },
  { name: 'Security / ZeroTrust',  cx: -85, cz:  85 },
  { name: 'Microservices Mesh',    cx: -35, cz:  85 },
  { name: 'Distributed Storage',   cx:  35, cz:  85 },
  { name: 'Edge AI / Neural',      cx:  85, cz:  85 },
];

export function generateBuildings(): BuildingData[] {
  const buildings: BuildingData[] = [];
  const rand = mkRng(0xBEEF);
  const HALF = 22;

  DISTRICTS.forEach((d, dIdx) => {
    const count = 45 + Math.floor(rand() * 15);
    for (let k = 0; k < count; k++) {
      const typeRoll = rand();
      let type: BuildingType;
      let h: number;

      if (typeRoll < 0.18) {
        type = 'skyscraper'; h = 16 + rand() * 36;
      } else if (typeRoll < 0.45) {
        type = 'datacenter'; h = 5 + rand() * 12;
      } else if (typeRoll < 0.75) {
        type = 'cluster';    h = 2.5 + rand() * 5.5;
      } else {
        type = 'array';      h = 1.0 + rand() * 2.2;
      }

      const ox = (rand() - 0.5) * HALF * 2;
      const oz = (rand() - 0.5) * HALF * 2;
      const bx = d.cx + ox;
      const bz = d.cz + oz;

      // Keep central motherboard zone clear for authentic hardware layout
      if (Math.abs(bx) < 32 && bz > -20 && bz < 42) continue;

      buildings.push({
        x: bx,
        z: bz,
        w: 0.8 + rand() * (type === 'datacenter' ? 4.5 : 2.0),
        d: 0.8 + rand() * (type === 'datacenter' ? 4.0 : 2.0),
        h,
        type,
        districtIdx: dIdx,
      });
    }
  });

  return buildings;
}

// Generate Highly Complex Gold & Silver PCB Trace Highways connecting EVERY component
export function generateTraces(): TraceLine[] {
  const traces: TraceLine[] = [];

  // Helper to add a 45-degree mitered trace between two points
  const addRoute = (
    x1: number, z1: number,
    x2: number, z2: number,
    colorType: number,
    isMain: boolean = true
  ) => {
    const dx = x2 - x1;
    const dz = z2 - z1;
    // 45 degree dog-leg elbow
    if (Math.abs(dx) > Math.abs(dz)) {
      const midX = x1 + Math.sign(dx) * Math.abs(dz);
      traces.push({ x1, z1, x2: midX, z2: z2, isMain, colorType });
      traces.push({ x1: midX, z1: z2, x2, z2, isMain, colorType });
    } else {
      const midZ = z1 + Math.sign(dz) * Math.abs(dx);
      traces.push({ x1, z1, x2, z2: midZ, isMain, colorType });
      traces.push({ x1, z1: midZ, x2, z2, isMain, colorType });
    }
  };

  // 1. CPU <--> 4x RAM MULTI-LANE PARALLEL BUS (DDR5 Memory Channels) - PURE GOLD
  for (let lane = -4; lane <= 4; lane += 1.0) {
    const startX = 4.0;
    const startZ = -4.0 + lane * 0.8;
    const endX = 7.5;
    const endZ = -4.0 + lane * 1.2;
    addRoute(startX, startZ, endX, endZ, 0, true); // Gold
  }

  // 2. CPU <--> VRM POWER RAILS & MOSFETS (High-Current Silver & Gold Traces)
  for (let i = 0; i < 8; i++) {
    // Left VRM to CPU
    traces.push({ x1: -7.5, z1: -7.0 + i * 1.2, x2: -4.2, z2: -7.0 + i * 1.2, isMain: true, colorType: 1 }); // Silver
    // Top VRM to CPU
    traces.push({ x1: -4.0 + i * 1.2, z1: -9.5, x2: -4.0 + i * 1.2, z2: -6.5, isMain: true, colorType: 0 }); // Gold
  }

  // 3. CPU <--> PCIe x16 SLOT 1 & SLOT 2 (High-Speed Differential Pairs) - SILVER & GOLD
  for (let lane = -6; lane <= 6; lane += 1.5) {
    const color = Math.abs(lane) % 2 === 0 ? 0 : 1;
    // CPU to PCIe 1
    addRoute(lane * 0.5, 0.5, -2 + lane, 16.5, color, true);
    // PCIe 1 to PCIe 2 bypass bus
    addRoute(-2 + lane, 17.5, -2 + lane, 26.5, color, false);
  }

  // 4. CPU <--> M.2 NVMe SSD SLOTS (Direct PCIe 5.0 Lanes)
  for (let p = -1.5; p <= 1.5; p += 1.0) {
    traces.push({ x1: p, z1: 0.8, x2: p, z2: 6.5, isMain: true, colorType: 0 });
    traces.push({ x1: p, z1: 13.5, x2: p, z2: 16.2, isMain: true, colorType: 1 });
  }

  // 5. CHIPSET (Southbridge: 14, 24) INTERCONNECT HIGHWAYS
  // Chipset to PCIe Slots
  for (let k = 0; k < 4; k++) {
    addRoute(14, 22 + k * 1.2, 7.0, 17 + k * 2.5, 0, true);
  }
  // Chipset to SATA / Storage Ports
  for (let k = 0; k < 6; k++) {
    addRoute(16, 22 + k * 1.0, 24, 18 + k * 1.2, 1, false);
  }
  // Chipset to ATX 24-Pin Power (Right Edge)
  addRoute(16, 20, 24, -4, 0, true);

  // 6. AUDIO CODEC ISOLATION TRACE LINE (Isolated audio island trace - Glowing Cyan)
  const audioLine = [
    [-20, 14], [-26, 14], [-26, 36], [-18, 36]
  ];
  for (let i = 0; i < audioLine.length - 1; i++) {
    traces.push({
      x1: audioLine[i][0], z1: audioLine[i][1],
      x2: audioLine[i + 1][0], z2: audioLine[i + 1][1],
      isMain: true,
      colorType: 2, // Glowing Cyan
    });
  }

  // 7. M.2 WI-FI / WIRELESS TO CPU & CHIPSET
  addRoute(-16.5, 17, -4.5, 0.5, 1, true); // Silver
  addRoute(-16.5, 21, 14, 24, 0, false);   // Gold to chipset

  // 8. HIGH-CAPACITY SPINAL TRUNKS TO PERIPHERAL DATACENTER HUBS
  const HUBS = [
    { x: -75, z: -75, col: 0 },
    { x:  75, z: -75, col: 1 },
    { x: -75, z:  75, col: 0 },
    { x:  75, z:  75, col: 1 },
  ];
  HUBS.forEach(h => {
    // 3-lane parallel artery
    [-1.2, 0, 1.2].forEach(offset => {
      addRoute(offset, offset, h.x + offset, h.z + offset, h.col, true);
    });
  });

  return traces;
}

// Data flow streams along the realistic PCB routes
export function generateDataFlowPaths(): DataFlowPath[] {
  const paths: DataFlowPath[] = [];
  const Y = 0.22;

  // RAM Memory Bus data pulse
  for (let i = 0; i < 4; i++) {
    paths.push({
      points: [[4.0, Y, -4 + i], [7.5, Y, -4 + i * 1.5], [12.0, Y, -4 + i * 1.5]],
      colorIdx: 1, // Gold
    });
  }

  // NVMe SSD data pulse
  paths.push({
    points: [[0, Y, 0.5], [0, Y, 7.5], [0, Y, 13.5]],
    colorIdx: 0, // Cyan
  });

  // PCIe Graphics bus pulse
  paths.push({
    points: [[0, Y, 0.5], [-2, Y, 16.5], [8, Y, 16.5]],
    colorIdx: 1, // Gold
  });

  // Chipset to Storage pulse
  paths.push({
    points: [[14, Y, 24], [24, Y, 18]],
    colorIdx: 3, // Emerald
  });

  // Datacenter Trunk lines
  const HUBS = [[-75, -75], [75, -75], [-75, 75], [75, 75]];
  HUBS.forEach(([hx, hz], idx) => {
    paths.push({
      points: [[0, Y, 0], [hx * 0.45, Y, hz * 0.45], [hx, Y, hz]],
      colorIdx: idx % 4,
    });
  });

  return paths;
}
