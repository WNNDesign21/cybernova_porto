// Multi-chromatic Cyber Circuit & Data Highway Shaders
// Features: Cyan/Teal (#00f0ff), Amber/Gold (#ffaa00), Neon Violet (#c77dff), and Emerald Green (#00f5d4)

export const dataFlowVert = `
  uniform float uTime;
  attribute float aProgress;
  attribute float aSpeed;
  attribute float aSize;
  attribute float aColorIdx;
  varying float vAlpha;
  varying float vDepth;
  varying float vColorIdx;

  void main() {
    float p = mod(aProgress + uTime * aSpeed, 1.0);
    float fadeIn  = smoothstep(0.0,  0.15, p);
    float fadeOut = smoothstep(1.0,  0.85, p);
    vAlpha = fadeIn * fadeOut;
    vColorIdx = aColorIdx;

    vec4 mvPos = modelViewMatrix * vec4(position, 1.0);
    vDepth = clamp(-mvPos.z / 180.0, 0.0, 1.0);

    float sz = aSize * (1.0 - vDepth * 0.5);
    gl_PointSize = clamp((sz * 380.0) / -mvPos.z, 2.0, 22.0);
    gl_Position  = projectionMatrix * mvPos;
  }
`;

export const dataFlowFrag = `
  varying float vAlpha;
  varying float vDepth;
  varying float vColorIdx;

  void main() {
    vec2  uv   = gl_PointCoord - 0.5;
    float dist = length(uv);
    if (dist > 0.5) discard;

    float glow  = pow(max(0.0, 1.0 - dist * 2.0), 1.3);
    float alpha = vAlpha * glow * (1.0 - vDepth * 0.4);
    
    // Multi-color palette based on route
    vec3 col;
    if (vColorIdx < 0.5) {
      col = vec3(0.0, 0.94, 1.0);       // Cyan (#00f0ff)
    } else if (vColorIdx < 1.5) {
      col = vec3(1.0, 0.72, 0.0);       // Amber Gold (#ffb703)
    } else if (vColorIdx < 2.5) {
      col = vec3(0.78, 0.49, 1.0);      // Neon Violet (#c77dff)
    } else {
      col = vec3(0.0, 0.96, 0.83);      // Emerald Teal (#00f5d4)
    }

    vec3 finalCol = mix(col, vec3(1.0, 1.0, 1.0), glow * 0.8);
    gl_FragColor = vec4(finalCol * (glow * 2.2), alpha);
  }
`;

// --- INTERCONNECT HIGHWAY PULSE SHADER ---
export const tracePulseVert = `
  attribute float aColorType;
  varying vec2  vUv;
  varying float vColorType;

  void main() {
    vUv = uv;
    vColorType = aColorType;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`;

export const tracePulseFrag = `
  uniform float uTime;
  varying vec2  vUv;
  varying float vColorType;

  void main() {
    float wave   = sin(vUv.x * 32.0 - uTime * 4.5) * 0.5 + 0.5;
    float center = 1.0 - abs(vUv.y - 0.5) * 2.0;
    center = pow(max(0.0, center), 0.45);
    
    vec3 baseCol;
    vec3 pulseCol;

    if (vColorType < 0.5) {
      baseCol  = vec3(0.0, 0.35, 0.55);
      pulseCol = vec3(0.0, 0.95, 1.0);  // Cyan
    } else if (vColorType < 1.5) {
      baseCol  = vec3(0.5, 0.30, 0.0);
      pulseCol = vec3(1.0, 0.78, 0.1);  // Gold
    } else if (vColorType < 2.5) {
      baseCol  = vec3(0.35, 0.15, 0.55);
      pulseCol = vec3(0.85, 0.55, 1.0); // Violet
    } else {
      baseCol  = vec3(0.0, 0.4, 0.3);
      pulseCol = vec3(0.1, 1.0, 0.8);   // Emerald
    }

    vec3 col = mix(baseCol, pulseCol, wave);
    float brightness = (0.55 + wave * 0.85) * center;
    gl_FragColor = vec4(col * brightness * 2.0, center * 0.95);
  }
`;

export const windowVert = `
  varying vec2 vUv;
  void main() {
    vUv = uv;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`;

export const windowFrag = `
  uniform float uTime;
  uniform float uFlicker;
  varying vec2 vUv;

  float rand(vec2 co) {
    return fract(sin(dot(co, vec2(12.9898, 78.233))) * 43758.5453);
  }

  void main() {
    vec2  tile = fract(vUv * vec2(6.0, 12.0));
    vec2  tileId = floor(vUv * vec2(6.0, 12.0));
    float rnd  = rand(tileId);
    float on = step(0.30, rnd);
    float flicker = step(0.96, rnd) * step(0.5, sin(uTime * (1.5 + rnd * 4.0)));
    on = max(on - flicker * uFlicker, 0.0);
    float gapU = step(0.85, tile.x);
    float gapV = step(0.88, tile.y);
    float window = (1.0 - gapU) * (1.0 - gapV) * on;
    
    // Distinct window glow colors
    vec3 winColor;
    if (rnd < 0.4) {
      winColor = vec3(0.1, 0.8, 1.0); // Ice Blue
    } else if (rnd < 0.75) {
      winColor = vec3(1.0, 0.9, 0.7); // Warm White
    } else {
      winColor = vec3(1.0, 0.75, 0.2); // Amber
    }

    gl_FragColor = vec4(winColor * window * 1.5, window * 0.92);
  }
`;
