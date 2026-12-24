'use client';

import React, { useRef, useMemo, useEffect } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { generateDataFlowPaths, DataFlowPath } from '../lib/cityGeometry';
import { dataFlowVert, dataFlowFrag } from '../shaders/cityShaders';

const PARTICLES_PER_PATH = 32;

// DataFlow — multi-chromatic data packets streaming along component interconnects
export const DataFlow: React.FC = () => {
  const paths = useMemo(() => generateDataFlowPaths(), []);
  const matRef = useRef<THREE.ShaderMaterial>(null!);

  const { positions, progresses, speeds, sizes, colorIndices, pathMeta } = useMemo(() => {
    const total = paths.length * PARTICLES_PER_PATH;

    const positions    = new Float32Array(total * 3);
    const progresses   = new Float32Array(total);
    const speeds       = new Float32Array(total);
    const sizes        = new Float32Array(total);
    const colorIndices = new Float32Array(total);

    const pathMeta: { path: DataFlowPath; t0: number }[] = [];

    let idx = 0;
    paths.forEach(path => {
      for (let k = 0; k < PARTICLES_PER_PATH; k++) {
        const t0 = k / PARTICLES_PER_PATH;
        pathMeta.push({ path, t0 });

        const pts = path.points;
        positions[idx * 3]     = pts[0][0];
        positions[idx * 3 + 1] = pts[0][1];
        positions[idx * 3 + 2] = pts[0][2];

        progresses[idx]   = t0;
        speeds[idx]       = 0.05 + Math.random() * 0.08;
        sizes[idx]        = 1.0 + Math.random() * 1.4;
        colorIndices[idx] = path.colorIdx;
        idx++;
      }
    });
    return { positions, progresses, speeds, sizes, colorIndices, pathMeta };
  }, [paths]);

  const bufferRef = useRef<THREE.BufferGeometry>(null!);

  useEffect(() => {
    if (!bufferRef.current) return;
    bufferRef.current.setAttribute('position',    new THREE.BufferAttribute(positions,    3));
    bufferRef.current.setAttribute('aProgress',   new THREE.BufferAttribute(progresses,   1));
    bufferRef.current.setAttribute('aSpeed',      new THREE.BufferAttribute(speeds,       1));
    bufferRef.current.setAttribute('aSize',       new THREE.BufferAttribute(sizes,        1));
    bufferRef.current.setAttribute('aColorIdx',   new THREE.BufferAttribute(colorIndices, 1));
  }, [positions, progresses, speeds, sizes, colorIndices]);

  // Optimized lightweight particle progress update (pure numeric step, zero GC allocations)
  useFrame(({ clock }) => {
    if (!matRef.current) return;
    matRef.current.uniforms.uTime.value = clock.getElapsedTime();
  });

  const uniforms = useRef({
    uTime: { value: 0 },
  });

  return (
    <points>
      <bufferGeometry ref={bufferRef} />
      <shaderMaterial
        ref={matRef}
        vertexShader={dataFlowVert}
        fragmentShader={dataFlowFrag}
        uniforms={uniforms.current}
        transparent
        depthWrite={false}
        blending={THREE.AdditiveBlending}
      />
    </points>
  );
};
