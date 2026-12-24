'use client';

import React, { useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';

interface FacialHUDProps {
  scrollProgress: number;
}

export const FacialHUD: React.FC<FacialHUDProps> = ({ scrollProgress }) => {
  const laserRef = useRef<THREE.Line>(null!);
  const ringRef1 = useRef<THREE.Line>(null!);
  const ringRef2 = useRef<THREE.Line>(null!);
  const groupRef = useRef<THREE.Group>(null!);

  // Generate circular reticle points
  const ringPoints1 = React.useMemo(() => {
    const pts = [];
    const segments = 64;
    for (let i = 0; i <= segments; i++) {
      const theta = (i / segments) * Math.PI * 2;
      pts.push(new THREE.Vector3(Math.cos(theta) * 1.5, Math.sin(theta) * 1.5, 0));
    }
    return new THREE.BufferGeometry().setFromPoints(pts);
  }, []);

  const ringPoints2 = React.useMemo(() => {
    const pts = [];
    const segments = 48;
    for (let i = 0; i <= segments; i++) {
      const theta = (i / segments) * Math.PI * 2;
      pts.push(new THREE.Vector3(Math.cos(theta) * 1.9, Math.sin(theta) * 1.9, 0));
    }
    return new THREE.BufferGeometry().setFromPoints(pts);
  }, []);

  // Scanning laser beam line geometry
  const laserGeometry = React.useMemo(() => {
    const pts = [
      new THREE.Vector3(-2.2, 0, 0.4),
      new THREE.Vector3(2.2, 0, 0.4),
    ];
    return new THREE.BufferGeometry().setFromPoints(pts);
  }, []);

  // Instances of Three.Line objects
  const laserLine = React.useMemo(() => {
    const mat = new THREE.LineBasicMaterial({ color: '#FF9E40', transparent: true, opacity: 0.65 });
    return new THREE.Line(laserGeometry, mat);
  }, [laserGeometry]);

  const ring1Line = React.useMemo(() => {
    const mat = new THREE.LineDashedMaterial({ color: '#90CAF9', transparent: true, opacity: 0.35, dashSize: 0.2, gapSize: 0.1 });
    const line = new THREE.Line(ringPoints1, mat);
    line.computeLineDistances();
    return line;
  }, [ringPoints1]);

  const ring2Line = React.useMemo(() => {
    const mat = new THREE.LineDashedMaterial({ color: '#FFE082', transparent: true, opacity: 0.25, dashSize: 0.4, gapSize: 0.3 });
    const line = new THREE.Line(ringPoints2, mat);
    line.computeLineDistances();
    return line;
  }, [ringPoints2]);

  useFrame(({ clock }) => {
    const t = clock.getElapsedTime();

    // Scanning laser sweep up & down the face
    laserLine.position.y = Math.sin(t * 1.8) * 1.4 + 0.1;

    // Rotating HUD target rings
    ring1Line.rotation.z = t * 0.45;
    ring2Line.rotation.z = -t * 0.3;

    // Fade out HUD when scrolling past Scene 1 into the Armory
    if (groupRef.current) {
      const hudAlpha = Math.max(0, 1.0 - scrollProgress * 3.0);
      groupRef.current.visible = hudAlpha > 0.05;
      groupRef.current.position.y = (scrollProgress - 0.5) * 0.2;
    }
  });

  return (
    <group ref={groupRef} position={[0, 0.1, 0.5]}>
      {/* Scanning Laser Beam */}
      <primitive object={laserLine} />

      {/* Target Reticle Outer Ring */}
      <primitive object={ring1Line} />

      {/* Target Reticle Segment Ring */}
      <primitive object={ring2Line} />
    </group>
  );
};
