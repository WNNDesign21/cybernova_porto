uniform float uGypsumRoughness;
varying vec3 vPosition;
varying float vDepth;
varying float vNoise;

void main() {
  // Convert square point to precise circular particle
  vec2 coord = gl_PointCoord - vec2(0.5);
  float dist = length(coord);

  if (dist > 0.5) {
    discard;
  }

  // Soft gypsum micro-falloff (monochrome chalk feel)
  float softAlpha = smoothstep(0.5, 0.15, dist);

  // Matte sculptural shading based on surface depth & micro-noise
  float light = clamp(dot(normalize(vPosition), vec3(0.3, 0.8, 0.5)), 0.1, 0.95);
  float chalkTone = mix(0.12, 0.93, light);

  // Strict monochrome: gypsum/chalk (#EDEDED) modulated by depth and roughness
  vec3 gypsumColor = vec3(0.929, 0.929, 0.929); // #EDEDED
  vec3 finalColor = gypsumColor * chalkTone * (1.0 - uGypsumRoughness * 0.15 + vNoise * 0.08);

  // Depth fade to blend into obsidian (#050505)
  float depthFade = clamp(1.0 - (vDepth - 3.0) / 12.0, 0.05, 1.0);

  gl_FragColor = vec4(finalColor, softAlpha * depthFade);
}
