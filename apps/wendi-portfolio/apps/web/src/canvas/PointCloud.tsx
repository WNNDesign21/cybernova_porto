'use client';

import React, { useState, useEffect, useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { sampleImagePointCloud, ImagePointCloudData } from '../lib/imageSampler';
import { generateCinematicSectors, SectorTargets } from '../lib/cinematicSectors';
import { vertexShader, fragmentShader } from '../shaders/shaders';

interface PointCloudProps {
  particleCount?: number;
  particleSize?: number;
  noiseIntensity?: number;
  displacementScale?: number;
  gypsumRoughness?: number;
  scrollProgress?: number;
}

export const PointCloud: React.FC<PointCloudProps> = ({
  particleSize = 1.0,
  noiseIntensity = 0.25,
  displacementScale = 0.6,
  scrollProgress = 0,
}) => {
  const pointsRef = useRef<THREE.Points>(null!);
  const materialRef = useRef<THREE.ShaderMaterial>(null!);
  const [geoData, setGeoData] = useState<ImagePointCloudData | null>(null);
  const [sectors, setSectors] = useState<SectorTargets | null>(null);

  useEffect(() => {
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.src = '/wendi.png';
    img.onload = () => {
      const data = sampleImagePointCloud(img, 12);
      const totalPoints = data.positions.length / 3;
      const secData = generateCinematicSectors(totalPoints);
      setGeoData(data);
      setSectors(secData);
    };
  }, []);

  const uniforms = useRef({
    uTime: { value: 0 },
    uParticleSize: { value: particleSize },
    uNoiseIntensity: { value: noiseIntensity },
    uDisplacementScale: { value: displacementScale },
    uScrollProgress: { value: scrollProgress },
  });

  useEffect(() => {
    if (materialRef.current) {
      materialRef.current.uniforms.uParticleSize.value = particleSize;
      materialRef.current.uniforms.uNoiseIntensity.value = noiseIntensity;
      materialRef.current.uniforms.uDisplacementScale.value = displacementScale;
      materialRef.current.uniforms.uScrollProgress.value = scrollProgress;
    }
  }, [particleSize, noiseIntensity, displacementScale, scrollProgress]);

  useFrame((_, delta) => {
    if (materialRef.current) {
      materialRef.current.uniforms.uTime.value += delta;
      materialRef.current.uniforms.uScrollProgress.value = THREE.MathUtils.lerp(
        materialRef.current.uniforms.uScrollProgress.value,
        scrollProgress,
        0.08
      );
    }
    if (pointsRef.current) {
      // Dynamic rotational trajectory adapted to sector
      const p = scrollProgress;
      if (p >= 0.20 && p < 0.48) {
        // Sector 2: Supernova Galaxy & Planet Horizon swoop (Tilts to expose 3D surface depth)
        pointsRef.current.rotation.y += delta * 0.18;
        pointsRef.current.rotation.x = THREE.MathUtils.lerp(pointsRef.current.rotation.x, -0.42, 0.06);
        pointsRef.current.rotation.z = THREE.MathUtils.lerp(pointsRef.current.rotation.z, 0.12, 0.06);
      } else if (p >= 0.48 && p < 0.72) {
        // Sector 3: Cybenrovadev Insignia in 3D Isometric View
        pointsRef.current.rotation.x = THREE.MathUtils.lerp(pointsRef.current.rotation.x, 0.18, 0.06);
        pointsRef.current.rotation.y = THREE.MathUtils.lerp(pointsRef.current.rotation.y, -0.32, 0.06);
        pointsRef.current.rotation.z = THREE.MathUtils.lerp(pointsRef.current.rotation.z, -0.05, 0.06);
      } else if (p >= 0.72 && p < 0.88) {
        // Sector 4: Blackhole extreme relativistic accretion vortex spin & gravitational whirlpool
        pointsRef.current.rotation.z += delta * 1.6; // High-speed relativistic whirlpool
        pointsRef.current.rotation.x = THREE.MathUtils.lerp(pointsRef.current.rotation.x, 0.55, 0.08); // Tilt accretion disk
        pointsRef.current.rotation.y += delta * 0.5;
      } else {
        // Sector 1 & 5: Face gentle 3D orbit
        pointsRef.current.rotation.x = THREE.MathUtils.lerp(pointsRef.current.rotation.x, 0.0, 0.05);
        pointsRef.current.rotation.z = THREE.MathUtils.lerp(pointsRef.current.rotation.z, 0.0, 0.05);
        const targetRotY = (p - 0.5) * 0.7;
        pointsRef.current.rotation.y = THREE.MathUtils.lerp(pointsRef.current.rotation.y, targetRotY, 0.05);
      }
    }
  });

  if (!geoData || !sectors || geoData.positions.length === 0) return null;

  return (
    <points ref={pointsRef}>
      <bufferGeometry>
        {/* Base Sector 1: User Face Positions & Colors */}
        <bufferAttribute
          attach="attributes-position"
          count={geoData.positions.length / 3}
          array={geoData.positions}
          itemSize={3}
        />
        <bufferAttribute
          attach="attributes-aColor"
          count={geoData.colors.length / 3}
          array={geoData.colors}
          itemSize={3}
        />
        <bufferAttribute
          attach="attributes-aScale"
          count={geoData.scales.length}
          array={geoData.scales}
          itemSize={1}
        />
        <bufferAttribute
          attach="attributes-aRandomness"
          count={geoData.randomness.length / 3}
          array={geoData.randomness}
          itemSize={3}
        />

        {/* Sector 2: Supernova Galaxy & Planet Curve */}
        <bufferAttribute
          attach="attributes-aGalaxyPos"
          count={sectors.galaxyPos.length / 3}
          array={sectors.galaxyPos}
          itemSize={3}
        />
        <bufferAttribute
          attach="attributes-aGalaxyColor"
          count={sectors.galaxyColors.length / 3}
          array={sectors.galaxyColors}
          itemSize={3}
        />

        {/* Sector 3: Cybenrovadev 3D Slanted Stripes Icon */}
        <bufferAttribute
          attach="attributes-aIconPos"
          count={sectors.iconPos.length / 3}
          array={sectors.iconPos}
          itemSize={3}
        />
        <bufferAttribute
          attach="attributes-aIconColor"
          count={sectors.iconColors.length / 3}
          array={sectors.iconColors}
          itemSize={3}
        />

        {/* Sector 4: Blackhole Singularity Vortex */}
        <bufferAttribute
          attach="attributes-aBlackholePos"
          count={sectors.blackholePos.length / 3}
          array={sectors.blackholePos}
          itemSize={3}
        />
        <bufferAttribute
          attach="attributes-aBlackholeColor"
          count={sectors.blackholeColors.length / 3}
          array={sectors.blackholeColors}
          itemSize={3}
        />
      </bufferGeometry>
      <shaderMaterial
        ref={materialRef}
        vertexShader={vertexShader}
        fragmentShader={fragmentShader}
        uniforms={uniforms.current}
        transparent={true}
        depthWrite={false}
        blending={THREE.AdditiveBlending}
      />
    </points>
  );
};
