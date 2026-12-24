export const vertexShader = `
uniform float uTime;
uniform float uNoiseIntensity;
uniform float uDisplacementScale;
uniform float uParticleSize;
uniform float uScrollProgress;

attribute float aScale;
attribute vec3 aRandomness;
attribute vec3 aColor;

// Morph target sectors
attribute vec3 aGalaxyPos;
attribute vec3 aGalaxyColor;
attribute vec3 aIconPos;
attribute vec3 aIconColor;
attribute vec3 aBlackholePos;
attribute vec3 aBlackholeColor;

varying vec3 vPosition;
varying float vDepth;
varying vec3 vColor;

vec3 mod289(vec3 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec4 mod289(vec4 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec4 permute(vec4 x) { return mod289(((x*34.0)+1.0)*x); }
vec4 taylorInvSqrt(vec4 r) { return 1.79284291400159 - 0.85373472095314 * r; }

float snoise(vec3 v) {
  const vec2 C = vec2(1.0/6.0, 1.0/3.0);
  const vec4 D = vec4(0.0, 0.5, 1.0, 2.0);
  vec3 i  = floor(v + dot(v, C.yyy));
  vec3 x0 = v - i + dot(i, C.xxx);
  vec3 g = step(x0.yzx, x0.xyz);
  vec3 l = 1.0 - g;
  vec3 i1 = min(g.xyz, l.zxy);
  vec3 i2 = max(g.xyz, l.zxy);
  vec3 x1 = x0 - i1 + C.xxx;
  vec3 x2 = x0 - i2 + C.yyy;
  vec3 x3 = x0 - D.yyy;
  i = mod289(i);
  vec4 p = permute(permute(permute(
             i.z + vec4(0.0, i1.z, i2.z, 1.0))
           + i.y + vec4(0.0, i1.y, i2.y, 1.0))
           + i.x + vec4(0.0, i1.x, i2.x, 1.0));
  float n_ = 0.142857142857;
  vec3  ns = n_ * D.wyz - D.xzx;
  vec4 j = p - 49.0 * floor(p * ns.z * ns.z);
  vec4 x_ = floor(j * ns.z);
  vec4 y_ = floor(j - 7.0 * x_);
  vec4 x = x_ *ns.x + ns.yyyy;
  vec4 y = y_ *ns.x + ns.yyyy;
  vec4 h = 1.0 - abs(x) - abs(y);
  vec4 b0 = vec4(x.xy, y.xy);
  vec4 b1 = vec4(x.zw, y.zw);
  vec4 s0 = floor(b0)*2.0 + 1.0;
  vec4 s1 = floor(b1)*2.0 + 1.0;
  vec4 sh = -step(h, vec4(0.0));
  vec4 a0 = b0.xzyw + s0.xzyw*sh.xxyy;
  vec4 a1 = b1.xzyw + s1.xzyw*sh.zzww;
  vec3 p0 = vec3(a0.xy, h.x);
  vec3 p1 = vec3(a0.zw, h.y);
  vec3 p2 = vec3(a1.xy, h.z);
  vec3 p3 = vec3(a1.zw, h.w);
  vec4 norm = taylorInvSqrt(vec4(dot(p0,p0), dot(p1,p1), dot(p2, p2), dot(p3,p3)));
  p0 *= norm.x;
  p1 *= norm.y;
  p2 *= norm.z;
  p3 *= norm.w;
  vec4 m = max(0.6 - vec4(dot(x0,x0), dot(x1,x1), dot(x2,x2), dot(x3,x3)), 0.0);
  m = m * m;
  return 42.0 * dot(m*m, vec4(dot(p0,x0), dot(p1,x1), dot(p2,x2), dot(p3,x3)));
}

// Hermite smooth interpolation for zero sudden jumps
float cubicEase(float edge0, float edge1, float x) {
  float t = clamp((x - edge0) / (edge1 - edge0), 0.0, 1.0);
  return t * t * (3.0 - 2.0 * t);
}

void main() {
  float p = clamp(uScrollProgress, 0.0, 1.0);

  vec3 targetPos = position;
  vec3 targetCol = aColor;
  float transitWarp = 0.0;

  // Ultra-smooth seamless hermite blended transitions between 5 sectors
  if (p <= 0.22) {
    // Sector 1 (Face) -> Sector 2 (Big Bang Expansion & Galaxy)
    float t = cubicEase(0.12, 0.22, p);
    // Smooth expansion pulse without sudden spike
    transitWarp = sin(t * 3.14159) * 2.2;
    targetPos = mix(position, aGalaxyPos, t);
    targetCol = mix(aColor, aGalaxyColor, t);
  } else if (p <= 0.48) {
    // Sector 2 (Galaxy & Planet) -> Sector 3 (Cybenrovadev Icon)
    float t = cubicEase(0.38, 0.48, p);
    transitWarp = sin(t * 3.14159) * 2.4;
    targetPos = mix(aGalaxyPos, aIconPos, t);
    targetCol = mix(aGalaxyColor, aIconColor, t);
  } else if (p <= 0.72) {
    // Sector 3 (Icon) -> Sector 4 (Blackhole Accretion Singularity)
    float t = cubicEase(0.62, 0.72, p);
    transitWarp = sin(t * 3.14159) * 3.0;
    targetPos = mix(aIconPos, aBlackholePos, t);
    targetCol = mix(aIconColor, aBlackholeColor, t);
  } else {
    // Sector 4 (Blackhole) -> Sector 5 (Reconstructed Face)
    float t = cubicEase(0.85, 0.95, p);
    transitWarp = sin(t * 3.14159) * 2.5;
    targetPos = mix(aBlackholePos, position, t);
    targetCol = mix(aBlackholeColor, aColor, t);
  }

  vec3 finalPos = targetPos + aRandomness * transitWarp;

  // Organic micro-cosmic noise
  float slowTime = uTime * 0.18;
  float n = snoise(finalPos * 0.2 + vec3(slowTime * 0.1));
  finalPos += vec3(0.0, 0.0, 1.0) * (n * uNoiseIntensity * uDisplacementScale * 0.08);

  vPosition = finalPos;
  vColor = targetCol;

  vec4 mvPosition = modelViewMatrix * vec4(finalPos, 1.0);
  gl_Position = projectionMatrix * mvPosition;
  vDepth = -mvPosition.z;

  // Proximity Spacing Rule: When near camera, particles maintain crisp readable size without blob merging
  gl_PointSize = (uParticleSize * aScale * 36.0) / vDepth;
  gl_PointSize = clamp(gl_PointSize, 1.6, 8.5);
}
`;

export const fragmentShader = `
varying vec3 vPosition;
varying float vDepth;
varying vec3 vColor;

void main() {
  vec2 coord = gl_PointCoord - vec2(0.5);
  float dist = length(coord);
  if (dist > 0.5) {
    discard;
  }

  float alpha = smoothstep(0.5, 0.38, dist);
  float light = clamp(dot(normalize(vPosition + vec3(0.0, 0.0, 4.0)), vec3(0.2, 0.35, 1.0)), 0.65, 1.25);

  vec3 dotColor = vColor * light;
  // Depth fade gracefully for deep celestial background
  float depthFade = clamp(1.0 - (vDepth - 3.0) / 16.0, 0.25, 1.0);

  gl_FragColor = vec4(dotColor, alpha * depthFade * 0.96);
}
`;
