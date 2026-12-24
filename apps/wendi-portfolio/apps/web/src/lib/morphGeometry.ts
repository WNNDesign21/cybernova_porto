// Procedural 3D Geometric Morph Targets Generator
// Target A: Monolith Geometric Core (Cyber Tesseract / Hexagonal Obelisk)
// Target B: Kinetic W Monogram / Fibonacci Hyper-Sphere

export function generateMorphTargetPositions(
  count: number,
  type: 'MONOLITH' | 'MONOGRAM'
): Float32Array {
  const positions = new Float32Array(count * 3);

  if (type === 'MONOLITH') {
    // Generates points along the surface of an imposing faceted monolithic obelisk
    for (let i = 0; i < count; i++) {
      const i3 = i * 3;
      const t = i / count;
      const y = (t - 0.5) * 4.5; // Vertical height

      // Tapered hexagonal prism with beveled central core
      const angle = (i % 6) * (Math.PI / 3) + Math.sin(y * 2.0) * 0.1;
      const taper = 1.0 - Math.abs(y) * 0.12;
      const radius = 0.9 * taper + ((i * 17) % 100) * 0.003;

      positions[i3] = Math.cos(angle) * radius;
      positions[i3 + 1] = y;
      positions[i3 + 2] = Math.sin(angle) * radius;
    }
  } else {
    // Generates dynamic 3D 'W' Monogram structure
    const segments = 4;
    const pointsPerSeg = Math.floor(count / segments);

    for (let i = 0; i < count; i++) {
      const i3 = i * 3;
      const segIndex = Math.min(3, Math.floor(i / pointsPerSeg));
      const segT = (i % pointsPerSeg) / pointsPerSeg; // 0 to 1

      let startX = -1.6, startY = 1.2, endX = -0.8, endY = -1.2;
      if (segIndex === 1) {
        startX = -0.8; startY = -1.2; endX = 0.0; endY = 0.4;
      } else if (segIndex === 2) {
        startX = 0.0; startY = 0.4; endX = 0.8; endY = -1.2;
      } else if (segIndex === 3) {
        startX = 0.8; startY = -1.2; endX = 1.6; endY = 1.2;
      }

      const x = startX + (endX - startX) * segT;
      const y = startY + (endY - startY) * segT;
      // Spread into 3D extrusion volume
      const spreadZ = ((i * 31) % 100) / 100 - 0.5;
      const spreadX = ((i * 13) % 100) / 100 - 0.5;

      positions[i3] = x + spreadX * 0.25;
      positions[i3 + 1] = y;
      positions[i3 + 2] = spreadZ * 0.6;
    }
  }

  return positions;
}
