// 5-Sector Cinematic Space & Morph Target Engine
// Sector 1: User 3D Facial Lattice
// Sector 2: Big Bang Primordial Expansion, Local Galaxy (Sparse Close Planet) & Deep Cosmic Web
// Sector 3: Cybenrovadev 3D Slanted Stripes Icon
// Sector 4: Blackhole Gravitational Accretion Vortex
// Sector 5: Reconstructed 3D Facial Lattice

export interface SectorTargets {
  galaxyPos: Float32Array;
  galaxyColors: Float32Array;
  iconPos: Float32Array;
  iconColors: Float32Array;
  blackholePos: Float32Array;
  blackholeColors: Float32Array;
}

export function generateCinematicSectors(count: number): SectorTargets {
  const galaxyPos = new Float32Array(count * 3);
  const galaxyColors = new Float32Array(count * 3);

  const iconPos = new Float32Array(count * 3);
  const iconColors = new Float32Array(count * 3);

  const blackholePos = new Float32Array(count * 3);
  const blackholeColors = new Float32Array(count * 3);

  // --------------------------------------------------------------------------
  // SECTOR 2: BIG BANG EXPANSION + LOCAL GALAXY DUALITY
  // 1. FOREGROUND (Close Planet / Local Atmosphere): Very sparse, wide spacing (~20% points)
  // 2. MIDGROUND (Local Spiral Galaxy Disk): Medium density (~35% points)
  // 3. DEEP BACKGROUND (Big Bang Cosmic Web & Distant Neighbor Galaxies): Massive dense points (~45% points)
  // --------------------------------------------------------------------------
  const closePlanetCount = Math.floor(count * 0.22);
  const localDiskCount = Math.floor(count * 0.35);

  for (let i = 0; i < count; i++) {
    const i3 = i * 3;

    if (i < closePlanetCount) {
      // 1. SUPER CLOSE FOREGROUND PLANET:
      // Spanning right in front of camera at Z = +1.5 to +3.5 with very wide sparse grid
      // Curved sphere segment with large gaps between dots
      const phi = Math.acos((Math.random() * 0.9) - 0.45); // Hemisphere facing viewer
      const theta = (Math.random() - 0.5) * Math.PI * 1.2;
      const R = 3.6; // Large close planetary body

      // Center of planet placed slightly to the lower-left so camera grazes its horizon
      const cx = -1.2, cy = -2.8, cz = 1.0;
      const px = cx + R * Math.sin(phi) * Math.sin(theta);
      const py = cy + R * Math.cos(phi);
      const pz = cz + R * Math.sin(phi) * Math.cos(theta);

      galaxyPos[i3] = px;
      galaxyPos[i3 + 1] = py;
      galaxyPos[i3 + 2] = pz;

      // Atmospheric limb glow (luminous ozone cyan & emerald horizon)
      const altitude = py - cy;
      const limbShine = Math.max(0, (altitude - 1.5) / 2.0);
      galaxyColors[i3] = 0.2 + limbShine * 0.75;
      galaxyColors[i3 + 1] = 0.85 + limbShine * 0.15;
      galaxyColors[i3 + 2] = 0.95;
    } else if (i < closePlanetCount + localDiskCount) {
      // 2. LOCAL SPIRAL GALAXY DISK (We are inside this galaxy):
      // Spiraling arms rotating around local galactic center at Z = -2.5
      const armIdx = i % 3;
      const armOffset = (armIdx * Math.PI * 2) / 3;
      const r = 1.5 + Math.pow(Math.random(), 1.4) * 6.0;
      const spiralTheta = r * 1.6 + armOffset + (Math.random() - 0.5) * 0.35;

      const gx = Math.cos(spiralTheta) * r;
      const gy = (Math.random() - 0.5) * (0.4 + r * 0.12); // Thin galactic disc
      const gz = Math.sin(spiralTheta) * r - 2.8;

      galaxyPos[i3] = gx;
      galaxyPos[i3 + 1] = gy;
      galaxyPos[i3 + 2] = gz;

      // Star disc colors: brilliant blue stars, warm gold galactic core
      if (r < 2.5) {
        galaxyColors[i3] = 1.0; galaxyColors[i3 + 1] = 0.88; galaxyColors[i3 + 2] = 0.5; // Core bulge
      } else {
        galaxyColors[i3] = 0.55; galaxyColors[i3 + 1] = 0.78; galaxyColors[i3 + 2] = 1.0; // Young blue spiral arms
      }
    } else {
      // 3. DEEP BACKGROUND: BIG BANG EXPLOSION & DISTANT NEIGHBOR GALAXIES
      // Massive dense constellation spreading from singularity explosion at Z = -8.0 to -16.0
      // Clustered into 5 distinct miniature galaxies in the deep backdrop
      const cluster = i % 5;
      let clusterCenterX = 0, clusterCenterY = 0, clusterCenterZ = -9.0;
      if (cluster === 0) { clusterCenterX = -4.5; clusterCenterY = 2.5; clusterCenterZ = -11.0; }
      else if (cluster === 1) { clusterCenterX = 4.2; clusterCenterY = 3.0; clusterCenterZ = -12.5; }
      else if (cluster === 2) { clusterCenterX = -3.8; clusterCenterY = -2.8; clusterCenterZ = -10.0; }
      else if (cluster === 3) { clusterCenterX = 3.5; clusterCenterY = -2.5; clusterCenterZ = -13.0; }
      else { clusterCenterX = 0.0; clusterCenterY = 4.2; clusterCenterZ = -14.0; } // Big bang core

      // Mini spiral cluster within each distant galaxy
      const clusterR = Math.pow(Math.random(), 1.8) * 2.2;
      const clusterTheta = clusterR * 3.0 + Math.random() * Math.PI * 2;

      galaxyPos[i3] = clusterCenterX + Math.cos(clusterTheta) * clusterR;
      galaxyPos[i3 + 1] = clusterCenterY + Math.sin(clusterTheta) * clusterR * 0.7;
      galaxyPos[i3 + 2] = clusterCenterZ + (Math.random() - 0.5) * 1.5;

      // Primordial cosmic microwave & nebula burst glow (magenta, violet, gold)
      const burstType = (i + cluster) % 3;
      if (burstType === 0) {
        galaxyColors[i3] = 0.95; galaxyColors[i3 + 1] = 0.40; galaxyColors[i3 + 2] = 0.85; // Primordial hydrogen
      } else if (burstType === 1) {
        galaxyColors[i3] = 1.00; galaxyColors[i3 + 1] = 0.75; galaxyColors[i3 + 2] = 0.35; // Stellar nursery gold
      } else {
        galaxyColors[i3] = 0.45; galaxyColors[i3 + 1] = 0.65; galaxyColors[i3 + 2] = 1.00; // Cosmic starlight
      }
    }
  }

  // --------------------------------------------------------------------------
  // SECTOR 3: CYBENROVADEV 3D SLANTED STRIPES ICON
  // Real 3D thickness with front/back face extrusion (Z from -0.6 to +0.6)
  // --------------------------------------------------------------------------
  for (let i = 0; i < count; i++) {
    const i3 = i * 3;
    const stripe = i % 3;

    const tY = (Math.random() - 0.5) * 3.0;
    const slantX = tY * 0.45;
    const depthZ = (Math.random() - 0.5) * 1.2;

    let baseX = 0;
    let isRed = true;

    if (stripe === 0) {
      baseX = -1.45 + (Math.random() - 0.5) * 0.48;
      isRed = true;
    } else if (stripe === 1) {
      baseX = -0.70 + (Math.random() - 0.5) * 0.48;
      isRed = true;
    } else {
      baseX = 0.60 + (Math.random() - 0.5) * 0.60;
      isRed = false;
    }

    iconPos[i3] = baseX + slantX;
    iconPos[i3 + 1] = tY;
    iconPos[i3 + 2] = depthZ;

    const shade = 0.75 + (depthZ + 0.6) / 2.4;
    if (isRed) {
      iconColors[i3] = 1.0 * shade;
      iconColors[i3 + 1] = 0.20 * shade;
      iconColors[i3 + 2] = 0.20 * shade;
    } else {
      iconColors[i3] = 0.10 * shade;
      iconColors[i3 + 1] = 0.22 * shade;
      iconColors[i3 + 2] = 1.0 * shade;
    }
  }

  // --------------------------------------------------------------------------
  // SECTOR 4: RELATIVISTIC BLACKHOLE WITH EINSTEIN RING & GRAVITATIONAL FUNNEL
  // --------------------------------------------------------------------------
  for (let i = 0; i < count; i++) {
    const i3 = i * 3;
    const theta = Math.random() * Math.PI * 2;
    const radius = 0.35 + Math.pow(Math.random(), 2.5) * 5.5;

    const spiralAngle = theta + radius * 4.2;
    const wellDepth = -Math.pow(Math.max(0, 4.2 - radius), 1.9) * 0.65;

    blackholePos[i3] = Math.cos(spiralAngle) * radius;
    blackholePos[i3 + 1] = Math.sin(spiralAngle) * radius * 0.65 + wellDepth * 0.35;
    blackholePos[i3 + 2] = wellDepth;

    const isApproaching = Math.cos(spiralAngle) > 0;
    if (radius < 1.1) {
      blackholeColors[i3] = 1.0; blackholeColors[i3 + 1] = 0.95; blackholeColors[i3 + 2] = 0.90;
    } else if (isApproaching) {
      blackholeColors[i3] = 0.6; blackholeColors[i3 + 1] = 0.85; blackholeColors[i3 + 2] = 1.0;
    } else {
      blackholeColors[i3] = 1.0; blackholeColors[i3 + 1] = 0.35; blackholeColors[i3 + 2] = 0.15;
    }
  }

  return {
    galaxyPos,
    galaxyColors,
    iconPos,
    iconColors,
    blackholePos,
    blackholeColors,
  };
}
