// Procedural Sculptural Human Bust & Anatomical Facial Feature Generator
// Generates high-definition points for eyes, nose, lips, cheekbones, jawline, skull, and neck

export interface PointCloudData {
  positions: Float32Array;
  scales: Float32Array;
  randomness: Float32Array;
}

export function generateMonolithGeometry(count: number = 85000): PointCloudData {
  const positions = new Float32Array(count * 3);
  const scales = new Float32Array(count);
  const randomness = new Float32Array(count * 3);

  let pIdx = 0;

  function addPoint(x: number, y: number, z: number, scale: number, randAmp: number = 0.02) {
    if (pIdx >= count) return;
    const i3 = pIdx * 3;
    positions[i3] = x;
    positions[i3 + 1] = y;
    positions[i3 + 2] = z;
    scales[pIdx] = scale;
    randomness[i3] = (Math.random() - 0.5) * randAmp;
    randomness[i3 + 1] = (Math.random() - 0.5) * randAmp;
    randomness[i3 + 2] = (Math.random() - 0.5) * randAmp;
    pIdx++;
  }

  // 1. DENSE FACIAL FEATURES (Mata, Hidung, Bibir, Pipi, Rahang) -> ~45.000 titik
  const facePoints = Math.floor(count * 0.55);
  for (let i = 0; i < facePoints; i++) {
    // Generate parametrically over facial mask (u: -1 to 1 horizontal, v: -1 to 1 vertical)
    const u = (Math.random() - 0.5) * 2;
    const v = (Math.random() - 0.5) * 2;

    // Base head oval
    let y = v * 1.35;
    let x = u * 0.98 * Math.sqrt(Math.max(0.1, 1 - (y * y) / 4.0));
    let z = 0.95 * Math.sqrt(Math.max(0.01, 1 - (x * x) / 1.1 - (y * y) / 3.0));

    // A. Nose Bridge & Tip (v around 0.0 to 0.3)
    if (Math.abs(u) < 0.16 && v > -0.15 && v < 0.35) {
      const noseProg = (v + 0.15) / 0.5;
      const noseWidth = 0.06 + Math.sin(noseProg * Math.PI) * 0.08;
      if (Math.abs(u) < noseWidth) {
        z += 0.48 * (1.0 - Math.abs(u) / noseWidth) * Math.sin(noseProg * Math.PI);
        if (v < 0.0) z += 0.1; // Nose tip bulge
      }
    }

    // B. Eye Cavities & Eyebrow Ridge
    // Ridge
    if (Math.abs(u) > 0.18 && Math.abs(u) < 0.62 && v > 0.38 && v < 0.52) {
      z += 0.15 * Math.sin(((v - 0.38) / 0.14) * Math.PI);
    }
    // Eye Socket Indentation
    if (Math.abs(u) > 0.22 && Math.abs(u) < 0.58 && v > 0.20 && v < 0.36) {
      z -= 0.18 * (1.0 - Math.hypot(Math.abs(u) - 0.40, v - 0.28) / 0.2);
    }

    // C. Lips & Mouth (v around -0.38 to -0.18)
    if (Math.abs(u) < 0.32 && v > -0.42 && v < -0.18) {
      const mouthWidth = 0.26;
      if (Math.abs(u) < mouthWidth) {
        const lipDist = 1.0 - Math.abs(u) / mouthWidth;
        // Upper lip
        if (v > -0.28) {
          z += 0.14 * lipDist * Math.sin(((v + 0.28) / 0.1) * Math.PI);
        } else { // Lower lip
          z += 0.18 * lipDist * Math.sin(((-0.28 - v) / 0.14) * Math.PI);
        }
      }
    }

    // D. Chin Protrusion (v around -0.7 to -0.5)
    if (Math.abs(u) < 0.24 && v > -0.75 && v < -0.52) {
      z += 0.22 * (1.0 - Math.abs(u) / 0.24) * Math.sin(((v + 0.75) / 0.23) * Math.PI);
    }

    // E. Cheekbones / Zygomatic Arch
    if (Math.abs(u) > 0.45 && Math.abs(u) < 0.85 && v > 0.0 && v < 0.3) {
      z += 0.16 * (1.0 - Math.abs(u - 0.65) / 0.25);
    }

    // F. Jawline Taper
    if (v < -0.3) {
      const taper = 1.0 - Math.abs(v + 0.3) * 0.45;
      x *= taper;
    }

    addPoint(x * 1.6, y * 1.6, z * 1.6, 1.4, 0.015);
  }

  // 2. CRANIAL DOME & BACK OF HEAD (Tengkorak / Rambut Patung) -> ~20.000 titik
  const craniumPoints = Math.floor(count * 0.25);
  for (let i = 0; i < craniumPoints; i++) {
    const phi = Math.acos((Math.random() * 1.6) - 0.8); // Dome & side
    const theta = Math.PI * 0.45 + Math.random() * Math.PI * 1.1; // Back & top

    let r = 1.12;
    let y = r * Math.cos(phi) * 1.45;
    let x = r * Math.sin(phi) * Math.cos(theta) * 1.1;
    let z = r * Math.sin(phi) * Math.sin(theta) * 1.15;

    // Slight elongation of parietal / occipital bone
    if (z < 0) z *= 1.25;

    addPoint(x * 1.6, y * 1.6, z * 1.6, 1.1, 0.02);
  }

  // 3. SCULPTURAL NECK & PEDESTAL BUST -> ~10.000 titik
  const neckPoints = Math.floor(count * 0.15);
  for (let i = 0; i < neckPoints; i++) {
    const theta = Math.random() * Math.PI * 2;
    const v = Math.random(); // 0 = top of neck, 1 = clavicle / bust base
    const y = -1.1 - v * 1.2;

    // Neck flares out into shoulders
    const flare = 0.55 + Math.pow(v, 2.2) * 1.2;
    const x = Math.cos(theta) * flare * 1.4;
    const z = Math.sin(theta) * flare * 0.9;

    addPoint(x * 1.6, y * 1.6, z * 1.6, 1.2, 0.02);
  }

  // 4. Sisa titik: Micro-detail filler pada fitur wajah penting
  while (pIdx < count) {
    const theta = Math.random() * Math.PI * 2;
    const r = Math.random() * 0.25;
    // Tambah densitas di area hidung & mata
    addPoint(Math.cos(theta) * r * 1.6, (0.05 + Math.sin(theta) * r) * 1.6, 1.5, 1.3, 0.01);
  }

  return { positions, scales, randomness };
}

export function lerp(start: number, end: number, factor: number): number {
  return start + (end - start) * factor;
}
