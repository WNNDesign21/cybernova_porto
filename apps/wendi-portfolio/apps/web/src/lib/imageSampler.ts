// Full 360-Degree Shell & Sparse 3D Face Point Lattice Sampler
// Reconstructs the user's facial likeness on front and builds the entire 360 skull/neck volume
// into an artistic loose constellation lattice with distinct, non-crowded dots.

export interface ImagePointCloudData {
  positions: Float32Array;
  colors: Float32Array;
  scales: Float32Array;
  randomness: Float32Array;
}

export function sampleImagePointCloud(
  img: HTMLImageElement,
  stepSize: number = 3
): ImagePointCloudData {
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  if (!ctx) {
    return {
      positions: new Float32Array(0),
      colors: new Float32Array(0),
      scales: new Float32Array(0),
      randomness: new Float32Array(0),
    };
  }

  // Very low-resolution sampling for sparse, rough constellation look
  const width = 80;
  const height = Math.round((img.naturalHeight / img.naturalWidth) * width);
  canvas.width = width;
  canvas.height = height;

  ctx.drawImage(img, 0, 0, width, height);
  const imgData = ctx.getImageData(0, 0, width, height).data;

  const validPoints: { x: number; y: number; brightness: number }[] = [];
  const step = Math.max(2, Math.floor(stepSize));

  for (let y = 0; y < height; y += step) {
    for (let x = 0; x < width; x += step) {
      const idx = (y * width + x) * 4;
      const r = imgData[idx];
      const g = imgData[idx + 1];
      const b = imgData[idx + 2];
      const a = imgData[idx + 3];

      if (a > 50 && !(r > 235 && g > 235 && b > 235)) {
        const brightness = (0.299 * r + 0.587 * g + 0.114 * b) / 255.0;
        validPoints.push({ x, y, brightness });
      }
    }
  }

  const frontCount = validPoints.length;
  // Create 360 back-of-head shell points (~50% of front count)
  const backCount = Math.floor(frontCount * 0.55);
  const totalCount = frontCount + backCount;

  const positions = new Float32Array(totalCount * 3);
  const colors = new Float32Array(totalCount * 3);
  const scales = new Float32Array(totalCount);
  const randomness = new Float32Array(totalCount * 3);

  const aspect = width / height;
  const worldHeight = 4.4;
  const worldWidth = worldHeight * aspect;

  // 1. FRONT FACE SHELL (Sampled directly from user's photo)
  for (let i = 0; i < frontCount; i++) {
    const p = validPoints[i];
    const i3 = i * 3;

    const nx = p.x / width - 0.5;
    const ny = -(p.y / height - 0.5);

    const distSq = (nx * 2.2) * (nx * 2.2) + ((ny - 0.15) * 2.0) * ((ny - 0.15) * 2.0);
    const zCurvature = Math.sqrt(Math.max(0.01, 1.0 - Math.min(0.92, distSq))) * 0.7;
    const zRelief = (p.brightness - 0.4) * 0.25;

    positions[i3] = nx * worldWidth * 1.25;
    positions[i3 + 1] = (ny - 0.08) * worldHeight * 1.25;
    positions[i3 + 2] = zCurvature + zRelief;

    // Dual-tone color split (cyan left, amber right)
    const sideRatio = (nx + 0.25) / 0.5;
    const warmFactor = Math.max(0.0, Math.min(1.0, sideRatio));
    const lum = 0.5 + p.brightness * 0.5;

    colors[i3] = (0.75 * (1 - warmFactor) + 1.00 * warmFactor) * lum;
    colors[i3 + 1] = (0.90 * (1 - warmFactor) + 0.62 * warmFactor) * lum;
    colors[i3 + 2] = (1.00 * (1 - warmFactor) + 0.25 * warmFactor) * lum;

    scales[i] = 1.0 + p.brightness * 0.8;
    randomness[i3] = (Math.random() - 0.5) * 0.18;
    randomness[i3 + 1] = (Math.random() - 0.5) * 0.18;
    randomness[i3 + 2] = (Math.random() - 0.5) * 0.18;
  }

  // 2. BACK-OF-HEAD 360 SHELL (Parietal, Occipital, and Neck contour)
  for (let j = 0; j < backCount; j++) {
    const idx = frontCount + j;
    const i3 = idx * 3;

    // Distribute along back hemisphere
    const phi = Math.acos((Math.random() * 1.8) - 0.9);
    const theta = Math.PI * 0.5 + Math.random() * Math.PI; // -Z direction

    const r = 1.15;
    const bx = Math.sin(phi) * Math.cos(theta) * 0.85;
    const by = Math.cos(phi) * 1.25 + 0.25;
    const bz = -Math.abs(Math.sin(phi) * Math.sin(theta) * 0.95);

    positions[i3] = bx * 1.6;
    positions[i3 + 1] = by * 1.6;
    positions[i3 + 2] = bz * 1.6;

    // Subtle ambient cybernetic tint for back shell
    const sideRatio = (bx + 0.5) / 1.0;
    const warmFactor = Math.max(0.0, Math.min(1.0, sideRatio));
    colors[i3] = (0.35 * (1 - warmFactor) + 0.65 * warmFactor);
    colors[i3 + 1] = (0.45 * (1 - warmFactor) + 0.35 * warmFactor);
    colors[i3 + 2] = (0.60 * (1 - warmFactor) + 0.15 * warmFactor);

    scales[idx] = 0.85;
    randomness[i3] = (Math.random() - 0.5) * 0.02;
    randomness[i3 + 1] = (Math.random() - 0.5) * 0.02;
    randomness[i3 + 2] = (Math.random() - 0.5) * 0.02;
  }

  return { positions, colors, scales, randomness };
}
