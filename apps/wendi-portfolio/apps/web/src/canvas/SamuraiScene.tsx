'use client';

import React, { Suspense, useEffect, useRef, useState, useMemo } from 'react';
import * as THREE from 'three';
import { Canvas, useFrame, useLoader } from '@react-three/fiber';
import { OrbitControls, Environment, MeshReflectorMaterial } from '@react-three/drei';
import { FBXLoader } from 'three/examples/jsm/loaders/FBXLoader.js';

function lerpAngle(from: number, to: number, step: number): number {
  let diff = (to - from) % (Math.PI * 2);
  if (diff < -Math.PI) diff += Math.PI * 2;
  if (diff > Math.PI) diff -= Math.PI * 2;
  return from + diff * step;
}

interface SamuraiCharacterProps {
  onLoaded?: () => void;
  onCycleComplete?: () => void;
  lightFactorRef: React.MutableRefObject<number>;
  introProgressRef: React.MutableRefObject<number>;
  targetScene: 0 | 1;
  transitionTrigger: number;
  punchTrigger: number;
  onReactionComplete?: (targetScene: 0 | 1) => void;
  moveInputRef: React.MutableRefObject<{ x: number; y: number; isMoving: boolean }>;
  characterPosRef: React.MutableRefObject<THREE.Vector3>;
  characterRotRef: React.MutableRefObject<number>;
  fistPosRef: React.MutableRefObject<THREE.Vector3>;
  punchStateRef: React.MutableRefObject<{ active: boolean; startTime: number }>;
}

function SamuraiModel({
  onLoaded,
  onCycleComplete,
  lightFactorRef,
  introProgressRef,
  targetScene,
  transitionTrigger,
  punchTrigger,
  onReactionComplete,
  moveInputRef,
  characterPosRef,
  characterRotRef,
  fistPosRef,
  punchStateRef,
}: SamuraiCharacterProps) {
  // Load base samurai mesh and animations
  const fbx = useLoader(FBXLoader, '/models/samurai/samurai.fbx');
  const walkAnim = useLoader(FBXLoader, '/models/samurai/Samurai-Walking1.fbx');
  const idleAnim = useLoader(FBXLoader, '/models/samurai/Samurai-Idle2.fbx');
  const strikeAnim = useLoader(FBXLoader, '/models/samurai/Samurai-Kick1.fbx');
  const punchAnim = useLoader(FBXLoader, '/models/samurai/Samurai-Punching1.fbx');

  const onLoadedRef = useRef(onLoaded);
  onLoadedRef.current = onLoaded;
  const onCycleCompleteRef = useRef(onCycleComplete);
  onCycleCompleteRef.current = onCycleComplete;
  const onReactionCompleteRef = useRef(onReactionComplete);
  onReactionCompleteRef.current = onReactionComplete;

  const mixerRef = useRef<THREE.AnimationMixer | null>(null);
  const samuraiGroupRef = useRef<THREE.Group>(null);
  const actionsRef = useRef<{ [key: string]: THREE.AnimationAction }>({});
  const currentActionRef = useRef<THREE.AnimationAction | null>(null);
  const walkFinishedRef = useRef(false);
  const isReactingRef = useRef(false);
  const lastTriggerRef = useRef(0);

  // Load PBR Textures once
  const textureLoader = useMemo(() => new THREE.TextureLoader(), []);
  const textures = useMemo(() => {
    const baseColor = textureLoader.load('/models/samurai/obj/texture_pbr_20250901.png');
    baseColor.colorSpace = THREE.SRGBColorSpace;

    const normalMap = textureLoader.load('/models/samurai/obj/texture_pbr_20250901_normal.png');
    const roughnessMap = textureLoader.load('/models/samurai/obj/texture_pbr_20250901_roughness.png');
    const metalnessMap = textureLoader.load('/models/samurai/obj/texture_pbr_20250901_metallic.png');

    return { baseColor, normalMap, roughnessMap, metalnessMap };
  }, [textureLoader]);

  const rightHandBoneRef = useRef<THREE.Object3D | null>(null);

  useEffect(() => {
    if (!fbx) return;

    rightHandBoneRef.current = null;

    // Apply optimized PBR material and locate exact RightHand / Knuckle bone
    let foundBone: THREE.Object3D | null = null;
    fbx.traverse((child) => {
      const name = child.name;
      if (name.includes('RightHandMiddle') || name.includes('RightHandIndex')) {
        foundBone = child;
      } else if (!foundBone && name.endsWith('RightHand')) {
        foundBone = child;
      } else if (!foundBone && name.includes('RightHand')) {
        foundBone = child;
      }

      if ((child as THREE.Mesh).isMesh) {
        const mesh = child as THREE.Mesh;
        mesh.material = new THREE.MeshStandardMaterial({
          map: textures.baseColor,
          normalMap: textures.normalMap,
          normalScale: new THREE.Vector2(1.0, 1.0),
          roughnessMap: textures.roughnessMap,
          metalnessMap: textures.metalnessMap,
          roughness: 0.25,
          metalness: 0.85,
          envMapIntensity: 1.2,
        });
      }
    });

    rightHandBoneRef.current = foundBone;

    if (mixerRef.current) {
      mixerRef.current.stopAllAction();
    }
    const mixer = new THREE.AnimationMixer(fbx);
    mixerRef.current = mixer;

    // Strip hip/root translation so character stays in place
    const sanitizeClip = (clip: THREE.AnimationClip | undefined) => {
      if (!clip) return undefined;
      const cloned = clip.clone();

      cloned.tracks = cloned.tracks.filter((track) => {
        if (track.name.endsWith('.position') && (track.name.includes('Hips') || track.name.includes('Root'))) {
          return false;
        }
        return true;
      });

      return cloned;
    };

    const walkClip = sanitizeClip(walkAnim?.animations?.[0]);
    const idleClip = idleAnim?.animations?.[0] || fbx.animations?.[0]; // 100% Pure Original Samurai-Idle2
    const strikeClip = sanitizeClip(strikeAnim?.animations?.[0]);
    const punchClip = sanitizeClip(punchAnim?.animations?.[0]);

    if (walkClip && idleClip) {
      const walkAction = mixer.clipAction(walkClip);
      const idleAction = mixer.clipAction(idleClip);

      walkAction.setLoop(THREE.LoopOnce, 1);
      walkAction.clampWhenFinished = true;
      walkAction.reset();

      idleAction.setLoop(THREE.LoopRepeat, Infinity);
      idleAction.clampWhenFinished = false;

      actionsRef.current = { walk: walkAction, idle: idleAction };

      if (strikeClip) {
        const strikeAction = mixer.clipAction(strikeClip);
        strikeAction.setLoop(THREE.LoopOnce, 1);
        strikeAction.clampWhenFinished = true;
        actionsRef.current.strike = strikeAction;
      }

      if (punchClip) {
        const punchAction = mixer.clipAction(punchClip);
        punchAction.setLoop(THREE.LoopOnce, 1);
        punchAction.clampWhenFinished = true;
        actionsRef.current.punch = punchAction;
      }

      walkAction.play();
      currentActionRef.current = walkAction;

      const triggerTransitionToIdle = () => {
        if (walkFinishedRef.current) return;
        walkFinishedRef.current = true;

        // Switch walkAction to repeating for interactive player walking
        walkAction.setLoop(THREE.LoopRepeat, Infinity);
        walkAction.clampWhenFinished = false;

        idleAction.reset();
        idleAction.setEffectiveTimeScale(1);
        idleAction.setEffectiveWeight(1);
        idleAction.play();

        walkAction.crossFadeTo(idleAction, 0.75, true);
        currentActionRef.current = idleAction;

        if (onCycleCompleteRef.current) {
          onCycleCompleteRef.current();
        }
      };

      const walkDuration = walkClip.duration;
      const fadeStartTime = Math.max(0.2, walkDuration - 0.75);

      const checkCrossfade = () => {
        if (!walkFinishedRef.current) {
          if (walkAction.time >= fadeStartTime) {
            triggerTransitionToIdle();
          }
        }
      };

      const onFinished = (e: any) => {
        if (e.action === walkAction && !walkFinishedRef.current) {
          triggerTransitionToIdle();
        } else if (e.action === actionsRef.current.strike) {
          isReactingRef.current = false;
          idleAction.reset();
          idleAction.play();
          actionsRef.current.strike.crossFadeTo(idleAction, 0.4, true);
          currentActionRef.current = idleAction;
        } else if (e.action === actionsRef.current.punch) {
          isReactingRef.current = false;
          punchStateRef.current = { active: false, startTime: 0 };
          const { isMoving } = moveInputRef.current;
          const nextAction = isMoving && actionsRef.current.walk ? actionsRef.current.walk : idleAction;
          nextAction.reset();
          nextAction.play();
          actionsRef.current.punch.crossFadeTo(nextAction, 0.2, true);
          currentActionRef.current = nextAction;
        }
      };

      mixer.addEventListener('finished', onFinished);
      (mixer as any)._checkCrossfade = checkCrossfade;
    }

    const fixedScale = 2.2;
    fbx.scale.set(fixedScale, fixedScale, fixedScale);
    // Directly align base with the water surface plane (Y = -1.15)
    fbx.position.set(0, -1.15, 0);

    if (onLoadedRef.current) onLoadedRef.current();

    return () => {
      if (mixerRef.current) {
        mixerRef.current.stopAllAction();
      }
    };
  }, [fbx, walkAnim, idleAnim, strikeAnim, punchAnim, textures]);

  const targetSceneRef = useRef(targetScene);
  targetSceneRef.current = targetScene;

  // Watch transitionTrigger to react with kick animation
  useEffect(() => {
    if (transitionTrigger === 0 || !walkFinishedRef.current) return;

    // Reset reaction state cleanly
    isReactingRef.current = true;
    const strikeAction = actionsRef.current.strike;
    const idleAction = actionsRef.current.idle;

    if (strikeAction && idleAction) {
      strikeAction.reset();
      strikeAction.setEffectiveTimeScale(1.15);
      strikeAction.setEffectiveWeight(1);
      strikeAction.play();

      if (currentActionRef.current) {
        currentActionRef.current.crossFadeTo(strikeAction, 0.2, true);
      }
      currentActionRef.current = strikeAction;

      const clipDuration = strikeAction.getClip().duration;
      const kickDurationMs = (clipDuration / 1.15) * 1000;

      // 1. Trigger scene transition right at the kick landing (near end of clip)
      const reactionTimer = setTimeout(() => {
        if (onReactionCompleteRef.current) {
          onReactionCompleteRef.current(targetSceneRef.current);
        }
      }, Math.max(500, kickDurationMs - 150));

      // 2. Crossfade back to idle
      const idleTimer = setTimeout(() => {
        isReactingRef.current = false;
        idleAction.reset();
        idleAction.play();
        strikeAction.crossFadeTo(idleAction, 0.4, true);
        currentActionRef.current = idleAction;
      }, kickDurationMs);

      return () => {
        clearTimeout(reactionTimer);
        clearTimeout(idleTimer);
      };
    } else {
      if (onReactionCompleteRef.current) {
        onReactionCompleteRef.current(targetSceneRef.current);
      }
      isReactingRef.current = false;
    }
  }, [transitionTrigger]);

  // Watch punchTrigger to react with punch animation (Space bar or Mobile Hit button)
  useEffect(() => {
    if (punchTrigger === 0 || !walkFinishedRef.current || isReactingRef.current) return;

    isReactingRef.current = true;
    punchStateRef.current = { active: true, startTime: performance.now() };

    const punchAction = actionsRef.current.punch;
    const idleAction = actionsRef.current.idle;

    if (punchAction && idleAction) {
      punchAction.reset();
      punchAction.setEffectiveTimeScale(1.0);
      punchAction.setEffectiveWeight(1);
      punchAction.play();

      if (currentActionRef.current) {
        currentActionRef.current.crossFadeTo(punchAction, 0.12, true);
      }
      currentActionRef.current = punchAction;

      // Realistic timing accounting for dramatic extended slow-mo bullet-time curve (~2.55s total)
      const punchTimer = setTimeout(() => {
        isReactingRef.current = false;
        punchStateRef.current = { active: false, startTime: 0 };
        const { isMoving } = moveInputRef.current;
        const nextAction = isMoving && actionsRef.current.walk ? actionsRef.current.walk : idleAction;
        nextAction.reset();
        nextAction.play();
        punchAction.crossFadeTo(nextAction, 0.25, true);
        currentActionRef.current = nextAction;
      }, 2550);

      return () => {
        clearTimeout(punchTimer);
      };
    } else {
      isReactingRef.current = false;
      punchStateRef.current = { active: false, startTime: 0 };
    }
  }, [punchTrigger]);

  useFrame((state, delta) => {
    // Dynamic bullet-time slow motion for punch directly on animation mixer
    let effectiveDelta = delta;
    if (punchStateRef.current.active && actionsRef.current.punch) {
      const elapsed = (performance.now() - punchStateRef.current.startTime) / 1000;
      let timeMultiplier = 1.0;
      if (elapsed < 1.85) {
        // SLOW MOTION DARI DETIK PERTAMA (0.00s - 1.85s)!
        // Tarikan saat mengumpulkan tenaga pukulan (wind-up) hingga tinju meluncur ke depan
        // terlihat sangat lambat, dramatis, dan bertenaga penuh.
        timeMultiplier = 0.15;
      } else if (elapsed < 2.45) {
        // Snappy power recoil & follow-through
        timeMultiplier = 1.35;
      } else {
        timeMultiplier = 1.0;
      }
      effectiveDelta = delta * timeMultiplier;
    }

    if (mixerRef.current) {
      mixerRef.current.update(effectiveDelta);
      if ((mixerRef.current as any)._checkCrossfade) {
        (mixerRef.current as any)._checkCrossfade();
      }
    }

    // Update real-time 3D world coordinates of Right Hand / Fist from evaluated animation skeleton
    if (rightHandBoneRef.current) {
      rightHandBoneRef.current.updateWorldMatrix(true, false);
      rightHandBoneRef.current.getWorldPosition(fistPosRef.current);
    }

    if (samuraiGroupRef.current) {
      characterRotRef.current = samuraiGroupRef.current.rotation.y;
      if (!walkFinishedRef.current) {
        // Cinematic entrance intro interpolation
        const p = introProgressRef.current;
        const targetZ = THREE.MathUtils.lerp(-1.35, -0.55, p);
        samuraiGroupRef.current.position.z = THREE.MathUtils.lerp(
          samuraiGroupRef.current.position.z,
          targetZ,
          0.08
        );
        characterPosRef.current.copy(samuraiGroupRef.current.position);
      } else if (!isReactingRef.current) {
        // Interactive Gameplay Locomotion (Joystick + Keyboard WASD / Arrows)
        const { x, y, isMoving } = moveInputRef.current;
        const walkAction = actionsRef.current.walk;
        const idleAction = actionsRef.current.idle;

        if (isMoving && (Math.abs(x) > 0.05 || Math.abs(y) > 0.05)) {
          // Crossfade to walk if not already in walk state
          if (currentActionRef.current !== walkAction && walkAction) {
            walkAction.reset();
            walkAction.setEffectiveTimeScale(1.0);
            walkAction.setEffectiveWeight(1.0);
            walkAction.play();
            if (currentActionRef.current) {
              currentActionRef.current.crossFadeTo(walkAction, 0.2, true);
            }
            currentActionRef.current = walkAction;
          }

          // Camera-relative direction computation
          const cam = state.camera;
          const camForward = new THREE.Vector3();
          cam.getWorldDirection(camForward);
          camForward.y = 0;
          camForward.normalize();

          const camRight = new THREE.Vector3();
          camRight.crossVectors(camForward, new THREE.Vector3(0, 1, 0)).normalize();

          const moveVec = new THREE.Vector3()
            .addScaledVector(camForward, y)
            .addScaledVector(camRight, x);

          if (moveVec.lengthSq() > 0.001) {
            moveVec.normalize();

            const walkSpeed = 2.4 * delta;
            samuraiGroupRef.current.position.x += moveVec.x * walkSpeed;
            samuraiGroupRef.current.position.z += moveVec.z * walkSpeed;

            // Clamp within vast lake mirror boundaries
            samuraiGroupRef.current.position.x = THREE.MathUtils.clamp(
              samuraiGroupRef.current.position.x,
              -25,
              25
            );
            samuraiGroupRef.current.position.z = THREE.MathUtils.clamp(
              samuraiGroupRef.current.position.z,
              -35,
              10
            );

            characterPosRef.current.copy(samuraiGroupRef.current.position);

            const targetRotY = Math.atan2(moveVec.x, moveVec.z);
            samuraiGroupRef.current.rotation.y = lerpAngle(
              samuraiGroupRef.current.rotation.y,
              targetRotY,
              0.16
            );
          }
        } else {
          // Return to idle stance when movement ceases
          if (currentActionRef.current === walkAction && idleAction) {
            idleAction.reset();
            idleAction.setEffectiveTimeScale(1.0);
            idleAction.setEffectiveWeight(1.0);
            idleAction.play();
            walkAction.crossFadeTo(idleAction, 0.25, true);
            currentActionRef.current = idleAction;
          }
        }
      }
    }
  });

  return (
    <group ref={samuraiGroupRef} position={[0, 0, -1.35]}>
      <primitive object={fbx} />
    </group>
  );
}

// Ultra-Realistic 3D Desert/Snow Environment with Real Photographic Lunar Craters & Rock Textures
function DesertEnvironment3D({
  lightFactorRef,
  transitionFactorRef,
  isMobile = false,
}: {
  lightFactorRef: React.MutableRefObject<number>;
  transitionFactorRef: React.MutableRefObject<number>;
  isMobile?: boolean;
}) {
  const moonRef = useRef<THREE.Group>(null);
  const moonMeshRef = useRef<THREE.Mesh>(null);
  const moonLightRef = useRef<THREE.PointLight>(null);
  const waterRef = useRef<THREE.Mesh>(null);

  // High-Resolution Astronomical Lunar Surface Texture
  const textureLoader = useMemo(() => new THREE.TextureLoader(), []);
  const textures = useMemo(() => {
    const moonTex = textureLoader.load('/models/samurai/moon_texture.jpg');
    moonTex.colorSpace = THREE.SRGBColorSpace;
    return { moonTex };
  }, [textureLoader]);

  // Procedural Natural Water Distortion & Dynamic Wave Harmonics Normal Map (Organic & Rich)
  const [waterNormal1, waterNormal2] = useMemo(() => {
    const createWaterCanvas = (seed: number) => {
      const canvas = document.createElement('canvas');
      canvas.width = 512;
      canvas.height = 512;
      const ctx = canvas.getContext('2d')!;
      const imgData = ctx.createImageData(512, 512);
      const d = imgData.data;

      for (let y = 0; y < 512; y++) {
        for (let x = 0; x < 512; x++) {
          const u = (x / 512) * Math.PI * 8 + seed;
          const v = (y / 512) * Math.PI * 8 + seed;

          // Multi-frequency wave synthesis for rich, natural liquid ripples
          const w1 = Math.sin(u * 1.8 + v * 1.2) * 0.40;
          const w2 = Math.cos(u * 1.2 - v * 2.4) * 0.35;
          const w3 = Math.sin(u * 4.2 + Math.cos(v * 3.1) * 1.6) * 0.25;
          const w4 = Math.sin(Math.sqrt(u * u + v * v) * 3.5) * 0.20;

          // Surface gradient calculation for vivid normal refraction & reflection perturbation
          const dX = (
            Math.cos(u * 1.8 + v * 1.2) * 0.40 * 1.8 +
            Math.cos(u * 4.2) * 0.25 * 4.2 +
            Math.cos(Math.sqrt(u * u + v * v) * 3.5) * 0.20 * 2.0
          );
          const dY = (
            Math.sin(u * 1.2 - v * 2.4) * 0.35 * 2.4 -
            Math.sin(v * 3.1) * 0.25 * 3.1 +
            Math.sin(Math.sqrt(u * u + v * v) * 3.5) * 0.20 * 2.0
          );

          const idx = (y * 512 + x) * 4;
          d[idx] = Math.floor(Math.min(255, Math.max(0, 128 + dX * 90)));     // R (Normal X)
          d[idx + 1] = Math.floor(Math.min(255, Math.max(0, 128 + dY * 90))); // G (Normal Y)
          d[idx + 2] = 255;                                                  // B (Normal Z)
          d[idx + 3] = 255;
        }
      }
      ctx.putImageData(imgData, 0, 0);
      const tex = new THREE.CanvasTexture(canvas);
      tex.wrapS = THREE.RepeatWrapping;
      tex.wrapT = THREE.RepeatWrapping;
      tex.repeat.set(20, 20);
      return tex;
    };

    return [createWaterCanvas(0.0), createWaterCanvas(2.4)];
  }, []);

  // Dual Moon Glow: Red Corona (Scene 1) & Pale Silver Corona (Scene 2)
  const [moonGlowRed, moonGlowBlue] = useMemo(() => {
    // Red Corona
    const c1 = document.createElement('canvas');
    c1.width = 256;
    c1.height = 256;
    const ctx1 = c1.getContext('2d')!;
    const g1 = ctx1.createRadialGradient(128, 128, 30, 128, 128, 128);
    g1.addColorStop(0, 'rgba(255, 35, 20, 1.0)');
    g1.addColorStop(0.3, 'rgba(240, 20, 10, 0.75)');
    g1.addColorStop(0.65, 'rgba(180, 10, 10, 0.25)');
    g1.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx1.fillStyle = g1;
    ctx1.fillRect(0, 0, 256, 256);

    // Pale Frost Blue / Silver Corona
    const c2 = document.createElement('canvas');
    c2.width = 256;
    c2.height = 256;
    const ctx2 = c2.getContext('2d')!;
    const g2 = ctx2.createRadialGradient(128, 128, 30, 128, 128, 128);
    g2.addColorStop(0, 'rgba(220, 240, 255, 1.0)');
    g2.addColorStop(0.3, 'rgba(160, 215, 255, 0.7)');
    g2.addColorStop(0.65, 'rgba(100, 180, 250, 0.2)');
    g2.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx2.fillStyle = g2;
    ctx2.fillRect(0, 0, 256, 256);

    return [new THREE.CanvasTexture(c1), new THREE.CanvasTexture(c2)];
  }, []);

  const cMoonColorRed = useMemo(() => new THREE.Color('#ff3322'), []);
  const cMoonColorBlue = useMemo(() => new THREE.Color('#dbeafe'), []);
  const cMoonEmissiveRed = useMemo(() => new THREE.Color('#ee1808'), []);
  const cMoonEmissiveBlue = useMemo(() => new THREE.Color('#60a5fa'), []);
  const cLightRed = useMemo(() => new THREE.Color('#ff2211'), []);
  const cLightBlue = useMemo(() => new THREE.Color('#93c5fd'), []);

  const redCoronaRef = useRef<THREE.Sprite>(null);
  const blueCoronaRef = useRef<THREE.Sprite>(null);

  useFrame((state) => {
    const f = lightFactorRef.current;
    const s = transitionFactorRef.current; // 0.0 (Inferno) -> 1.0 (Snow/Zen)
    const t = state.clock.getElapsedTime();

    // Infinite Water Dual-Flow Ripples Animation (Active, glassy liquid wave motion)
    if (waterNormal1 && waterNormal2) {
      waterNormal1.offset.x = (t * 0.012) % 1;
      waterNormal1.offset.y = (t * 0.018) % 1;
      waterNormal2.offset.x = (-t * 0.010) % 1;
      waterNormal2.offset.y = (t * 0.015) % 1;
    }

    if (moonRef.current) {
      // Celestial Moon sitting right on the horizon water mirror line (Y ≈ 30 with radius 65)
      // Transition subtly shifts the elevation
      moonRef.current.position.y = THREE.MathUtils.lerp(28.0, 32.0, f);
      moonRef.current.rotation.y += 0.0003;
    }

    if (moonMeshRef.current) {
      const mat = moonMeshRef.current.material as THREE.MeshStandardMaterial;
      if (mat) {
        mat.color.lerpColors(cMoonColorRed, cMoonColorBlue, s);
        mat.emissive.lerpColors(cMoonEmissiveRed, cMoonEmissiveBlue, s);
        mat.emissiveIntensity = THREE.MathUtils.lerp(3.2, 2.5, s);
      }
    }

    if (moonLightRef.current) {
      moonLightRef.current.color.lerpColors(cLightRed, cLightBlue, s);
      moonLightRef.current.intensity = THREE.MathUtils.lerp(9.0, 7.0, s);
    }

    // Zero-recompile corona crossfade
    if (redCoronaRef.current) {
      (redCoronaRef.current.material as THREE.SpriteMaterial).opacity = 0.85 * (1 - s);
    }
    if (blueCoronaRef.current) {
      (blueCoronaRef.current.material as THREE.SpriteMaterial).opacity = 0.85 * s;
    }
  });

  return (
    <group position={[0, -1.15, 0]}>
      {/* 1. Seamless Infinite Uyuni Mirror Water Surface (Crisp real-time character & moon reflections) */}
      <mesh ref={waterRef} rotation={[-Math.PI / 2, 0, 0]} position={[0, 0.0, -350]}>
        <planeGeometry args={[1800, 1800]} />
        <MeshReflectorMaterial
          mirror={1.0}
          blur={[0, 0]}
          resolution={isMobile ? 256 : 1024}
          mixBlur={0.0}
          mixStrength={isMobile ? 5.5 : 6.5}
          roughness={0.005}
          depthScale={0}
          minDepthThreshold={0}
          maxDepthThreshold={isMobile ? 160 : 2000}
          color="#25222b"
          metalness={0.5}
          normalMap={waterNormal1}
          normalScale={new THREE.Vector2(0.008, 0.008)}
        />
      </mesh>

      {/* 2. Celestial Moon: Touching horizon water line (Z=-420, Y=30, Radius=97.5) */}
      {/* Bottom of moon sphere is submerged into the water, while top extends into the sky! */}
      <group ref={moonRef} position={[0.2, 30.0, -420.0]}>
        <mesh ref={moonMeshRef}>
          <sphereGeometry args={[97.5, isMobile ? 32 : 64, isMobile ? 32 : 64]} />
          <meshStandardMaterial
            map={textures.moonTex}
            color="#ff3322"
            emissive="#ee1808"
            emissiveMap={textures.moonTex}
            emissiveIntensity={3.2}
            roughness={0.5}
            metalness={0.1}
          />
        </mesh>

        {/* Red Corona Sprite */}
        <sprite ref={redCoronaRef} scale={[510.0, 510.0, 1]}>
          <spriteMaterial
            map={moonGlowRed}
            transparent
            blending={THREE.AdditiveBlending}
            opacity={0.85}
            depthWrite={false}
          />
        </sprite>

        {/* Blue Corona Sprite */}
        <sprite ref={blueCoronaRef} scale={[510.0, 510.0, 1]}>
          <spriteMaterial
            map={moonGlowBlue}
            transparent
            blending={THREE.AdditiveBlending}
            opacity={0.0}
            depthWrite={false}
          />
        </sprite>

        <pointLight
          ref={moonLightRef}
          color="#ff2211"
          intensity={9.0}
          distance={750}
          decay={1.2}
        />
      </group>
    </group>
  );
}



// Particle textures: Fiery Needle Sparks (Scene 1) and Snowflake Crystals (Scene 2)
function useParticleTextures() {
  return useMemo(() => {
    // 1. Fiery Needle Spark
    const c1 = document.createElement('canvas');
    c1.width = 16;
    c1.height = 64;
    const ctx1 = c1.getContext('2d')!;
    const g1 = ctx1.createLinearGradient(8, 0, 8, 64);
    g1.addColorStop(0, 'rgba(255, 255, 255, 0)');
    g1.addColorStop(0.2, 'rgba(255, 240, 240, 0.95)');
    g1.addColorStop(0.4, 'rgba(255, 120, 80, 1)');
    g1.addColorStop(0.65, 'rgba(235, 45, 20, 0.95)');
    g1.addColorStop(0.9, 'rgba(160, 20, 5, 0.4)');
    g1.addColorStop(1, 'rgba(80, 0, 0, 0)');
    ctx1.fillStyle = g1;
    ctx1.beginPath();
    ctx1.moveTo(8, 2);
    ctx1.lineTo(11, 28);
    ctx1.lineTo(9, 62);
    ctx1.lineTo(7, 62);
    ctx1.lineTo(5, 28);
    ctx1.closePath();
    ctx1.fill();
    const sparkTex = new THREE.CanvasTexture(c1);
    sparkTex.premultiplyAlpha = true;

    // 2. Soft Hexagonal Snowflake / Frost Crystal
    const c2 = document.createElement('canvas');
    c2.width = 32;
    c2.height = 32;
    const ctx2 = c2.getContext('2d')!;
    const g2 = ctx2.createRadialGradient(16, 16, 0, 16, 16, 16);
    g2.addColorStop(0, 'rgba(255, 255, 255, 1.0)');
    g2.addColorStop(0.35, 'rgba(220, 240, 255, 0.85)');
    g2.addColorStop(0.7, 'rgba(180, 220, 255, 0.35)');
    g2.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx2.fillStyle = g2;
    ctx2.fillRect(0, 0, 32, 32);
    const snowTex = new THREE.CanvasTexture(c2);
    snowTex.premultiplyAlpha = true;

    return { sparkTex, snowTex };
  }, []);
}

// Atmospheric Particles (Embers & Snowflakes)
function AtmosphericParticles({
  transitionFactorRef,
  isMobile = false,
}: {
  transitionFactorRef: React.MutableRefObject<number>;
  isMobile?: boolean;
}) {
  const embersRef = useRef<THREE.Points>(null);
  const snowRef = useRef<THREE.Points>(null);
  const { sparkTex, snowTex } = useParticleTextures();

  // Vast atmospheric field covering foreground, Ronin, and distant landscape
  const count = isMobile ? 90 : 280;
  const [emberPos, emberOff] = useMemo(() => {
    const pos = new Float32Array(count * 3);
    const off = new Float32Array(count);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 48.0;
      pos[i * 3 + 1] = Math.random() * 9.0 - 1.0;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 44.0 - 16.0;
      off[i] = Math.random() * Math.PI * 2;
    }
    return [pos, off];
  }, []);

  const [snowPos, snowOff] = useMemo(() => {
    const pos = new Float32Array(count * 3);
    const off = new Float32Array(count);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 48.0;
      pos[i * 3 + 1] = Math.random() * 9.0 - 1.0;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 44.0 - 16.0;
      off[i] = Math.random() * Math.PI * 2;
    }
    return [pos, off];
  }, []);

  useFrame((state) => {
    const t = state.clock.getElapsedTime();
    const s = transitionFactorRef.current; // 0 (Fire) -> 1 (Snow)

    // 2. Embers (Scene 1)
    if (embersRef.current) {
      const emberMat = embersRef.current.material as THREE.PointsMaterial;
      emberMat.opacity = 0.95 * Math.max(0, 1 - s * 1.5);
      embersRef.current.visible = emberMat.opacity > 0.01;

      if (embersRef.current.visible) {
        const p = embersRef.current.geometry.attributes.position.array as Float32Array;
        for (let i = 0; i < count; i++) {
          const idx = i * 3;
          p[idx + 1] += 0.014 + (i % 6) * 0.003;
          p[idx] += Math.sin(t * 1.6 + emberOff[i]) * 0.005;
          p[idx + 2] += Math.cos(t * 1.3 + emberOff[i]) * 0.004;
          if (p[idx + 1] > 9.0) {
            p[idx + 1] = -1.0;
            p[idx] = (Math.random() - 0.5) * 48.0;
            p[idx + 2] = (Math.random() - 0.5) * 44.0 - 16.0;
          }
        }
        embersRef.current.geometry.attributes.position.needsUpdate = true;
      }
    }

    // 3. Snowflakes (Scene 2)
    if (snowRef.current) {
      const snowMat = snowRef.current.material as THREE.PointsMaterial;
      snowMat.opacity = 0.88 * Math.min(1, s * 1.5);
      snowRef.current.visible = snowMat.opacity > 0.01;

      if (snowRef.current.visible) {
        const p = snowRef.current.geometry.attributes.position.array as Float32Array;
        for (let i = 0; i < count; i++) {
          const idx = i * 3;
          p[idx + 1] -= 0.008 + (i % 5) * 0.002;
          p[idx] += Math.sin(t * 1.1 + snowOff[i]) * 0.006;
          p[idx + 2] += Math.cos(t * 0.9 + snowOff[i]) * 0.005;
          if (p[idx + 1] < -1.0) {
            p[idx + 1] = 9.0;
            p[idx] = (Math.random() - 0.5) * 48.0;
            p[idx + 2] = (Math.random() - 0.5) * 44.0 - 16.0;
          }
        }
        snowRef.current.geometry.attributes.position.needsUpdate = true;
      }
    }
  });

  return (
    <>
      <points ref={embersRef}>
        <bufferGeometry>
          <bufferAttribute attach="attributes-position" args={[emberPos, 3]} />
        </bufferGeometry>
        <pointsMaterial
          map={sparkTex}
          size={0.16}
          sizeAttenuation={true}
          transparent={true}
          opacity={0.95}
          blending={THREE.AdditiveBlending}
          depthWrite={false}
        />
      </points>

      <points ref={snowRef}>
        <bufferGeometry>
          <bufferAttribute attach="attributes-position" args={[snowPos, 3]} />
        </bufferGeometry>
        <pointsMaterial
          map={snowTex}
          size={0.20}
          sizeAttenuation={true}
          transparent={true}
          opacity={0.0}
          blending={THREE.AdditiveBlending}
          depthWrite={false}
        />
      </points>
    </>
  );
}

// Lighting Rig: Morphs from Fire Ember Flicker to Serene Moonlight & Frost Accents
function CinematicLighting({
  lightFactorRef,
  transitionFactorRef,
  isMobile = false,
}: {
  lightFactorRef: React.MutableRefObject<number>;
  transitionFactorRef: React.MutableRefObject<number>;
  isMobile?: boolean;
}) {
  const ambientRef = useRef<THREE.AmbientLight>(null);
  const keyLightRef = useRef<THREE.DirectionalLight>(null);
  const rimLightRef = useRef<THREE.DirectionalLight>(null);
  const warmLightRef = useRef<THREE.DirectionalLight>(null);
  const moonRimLightRef = useRef<THREE.DirectionalLight>(null);

  const sparkLight1Ref = useRef<THREE.PointLight>(null);
  const sparkLight2Ref = useRef<THREE.PointLight>(null);
  const sparkLight3Ref = useRef<THREE.PointLight>(null);

  const cAmbientRed = useMemo(() => new THREE.Color('#331111'), []);
  const cAmbientSnow = useMemo(() => new THREE.Color('#1e293b'), []);
  const cKeyRed = useMemo(() => new THREE.Color('#f8fafc'), []);
  const cKeySnow = useMemo(() => new THREE.Color('#e0f2fe'), []);
  const cWarmRed = useMemo(() => new THREE.Color('#f59e0b'), []);
  const cWarmSnow = useMemo(() => new THREE.Color('#38bdf8'), []);
  const cMoonRimRed = useMemo(() => new THREE.Color('#ff2211'), []);
  const cMoonRimSnow = useMemo(() => new THREE.Color('#7dd3fc'), []);

  const cSpark1Red = useMemo(() => new THREE.Color('#ff7b1a'), []);
  const cSpark1Snow = useMemo(() => new THREE.Color('#38bdf8'), []);
  const cSpark2Red = useMemo(() => new THREE.Color('#ffa33a'), []);
  const cSpark2Snow = useMemo(() => new THREE.Color('#bae6fd'), []);
  const cSpark3Red = useMemo(() => new THREE.Color('#ff5500'), []);
  const cSpark3Snow = useMemo(() => new THREE.Color('#0284c7'), []);

  useFrame((state) => {
    const f = lightFactorRef.current;
    const s = transitionFactorRef.current;
    const t = state.clock.getElapsedTime();

    if (ambientRef.current) {
      ambientRef.current.color.lerpColors(cAmbientRed, cAmbientSnow, s);
      ambientRef.current.intensity = THREE.MathUtils.lerp(0, THREE.MathUtils.lerp(0.7, 0.9, s), f);
    }
    if (keyLightRef.current) {
      keyLightRef.current.color.lerpColors(cKeyRed, cKeySnow, s);
      keyLightRef.current.intensity = THREE.MathUtils.lerp(0, THREE.MathUtils.lerp(3.4, 2.9, s), f);
    }
    if (rimLightRef.current) {
      rimLightRef.current.intensity = THREE.MathUtils.lerp(0, THREE.MathUtils.lerp(4.2, 4.8, s), f);
    }
    if (warmLightRef.current) {
      warmLightRef.current.color.lerpColors(cWarmRed, cWarmSnow, s);
      warmLightRef.current.intensity = THREE.MathUtils.lerp(0, THREE.MathUtils.lerp(2.4, 2.8, s), f);
    }
    if (moonRimLightRef.current) {
      moonRimLightRef.current.color.lerpColors(cMoonRimRed, cMoonRimSnow, s);
      moonRimLightRef.current.intensity = THREE.MathUtils.lerp(3.6, 3.2, s);
    }

    // Moving dynamic glints only on desktop GPU (Skipped on mobile to save fragment shading ALU)
    if (!isMobile) {
      if (sparkLight1Ref.current) {
        sparkLight1Ref.current.color.lerpColors(cSpark1Red, cSpark1Snow, s);
        sparkLight1Ref.current.position.set(
          Math.sin(t * 1.5) * 0.7 + 0.4,
          Math.cos(t * 1.8) * 0.4 + 0.2,
          Math.sin(t * 1.2) * 0.6 - 0.4
        );
        const fireFlicker = 0.8 + Math.sin(t * 12.0) * 0.25 + Math.cos(t * 22.0) * 0.15;
        const snowGlint = 0.9 + Math.sin(t * 3.0) * 0.2;
        const flicker = THREE.MathUtils.lerp(fireFlicker, snowGlint, s);
        sparkLight1Ref.current.intensity = f * THREE.MathUtils.lerp(3.5, 2.2, s) * flicker;
      }

      if (sparkLight2Ref.current) {
        sparkLight2Ref.current.color.lerpColors(cSpark2Red, cSpark2Snow, s);
        sparkLight2Ref.current.position.set(
          Math.cos(t * 1.3) * 0.8 - 0.5,
          Math.sin(t * 1.7) * 0.5 + 0.5,
          Math.cos(t * 1.4) * 0.5 - 0.3
        );
        const fireFlicker = 0.85 + Math.sin(t * 14.0 + 1.2) * 0.2;
        const snowGlint = 0.9 + Math.sin(t * 2.5 + 1.0) * 0.18;
        const flicker2 = THREE.MathUtils.lerp(fireFlicker, snowGlint, s);
        sparkLight2Ref.current.intensity = f * THREE.MathUtils.lerp(3.0, 2.0, s) * flicker2;
      }

      if (sparkLight3Ref.current) {
        sparkLight3Ref.current.color.lerpColors(cSpark3Red, cSpark3Snow, s);
        sparkLight3Ref.current.position.set(
          0.55 + Math.sin(t * 2.1) * 0.2,
          -0.25 + Math.cos(t * 2.4) * 0.2,
          -0.45 + Math.sin(t * 1.9) * 0.25
        );
        const fireFlicker = 0.9 + Math.sin(t * 18.0 + 2.5) * 0.25;
        const snowGlint = 0.95 + Math.sin(t * 3.5 + 2.0) * 0.15;
        const flicker3 = THREE.MathUtils.lerp(fireFlicker, snowGlint, s);
        sparkLight3Ref.current.intensity = f * THREE.MathUtils.lerp(4.0, 2.5, s) * flicker3;
      }
    }
  });

  return (
    <>
      <ambientLight ref={ambientRef} intensity={0} color="#e0f2fe" />
      <directionalLight
        ref={keyLightRef}
        position={[2.0, 3.5, 3.0]}
        intensity={0}
        color="#f8fafc"
      />
      <directionalLight
        ref={rimLightRef}
        position={[-3.0, 2.0, -2.5]}
        intensity={0}
        color="#38bdf8"
      />
      <directionalLight
        ref={warmLightRef}
        position={[2.0, 1.5, -2.0]}
        intensity={0}
        color="#f59e0b"
      />
      <directionalLight
        ref={moonRimLightRef}
        position={[0, 4.0, -3.5]}
        intensity={2.8}
        color="#ff2211"
      />

      {!isMobile && (
        <>
          <pointLight ref={sparkLight1Ref} color="#ff7b1a" distance={2.2} decay={2} intensity={0} />
          <pointLight ref={sparkLight2Ref} color="#ffa33a" distance={2.4} decay={2} intensity={0} />
          <pointLight ref={sparkLight3Ref} color="#ff5500" distance={1.8} decay={2} intensity={0} />
        </>
      )}
    </>
  );
}

// Cinematic Camera Rig
function CinematicCameraController({
  introProgressRef,
  cycleDone,
  transitionFactorRef,
  characterPosRef,
  characterRotRef,
  fistPosRef,
  punchStateRef,
  isMobile = false,
}: {
  introProgressRef: React.MutableRefObject<number>;
  cycleDone: boolean;
  transitionFactorRef: React.MutableRefObject<number>;
  characterPosRef: React.MutableRefObject<THREE.Vector3>;
  characterRotRef: React.MutableRefObject<number>;
  fistPosRef: React.MutableRefObject<THREE.Vector3>;
  punchStateRef: React.MutableRefObject<{ active: boolean; startTime: number }>;
  isMobile?: boolean;
}) {
  const controlsRef = useRef<any>(null);
  const punchCamProgressRef = useRef(0);
  const defaultFov = isMobile ? 48 : 42;

  // Store pre-punch exact camera pose so we return 100% back to where user was
  const prePunchCamPosRef = useRef(new THREE.Vector3());
  const prePunchTargetRef = useRef(new THREE.Vector3());
  const wasPunchActiveRef = useRef(false);
  const smoothedFistTargetRef = useRef(new THREE.Vector3());

  useFrame(({ camera }) => {
    const s = transitionFactorRef.current;
    const isPerspectiveCam = (camera as THREE.PerspectiveCamera).isPerspectiveCamera;

    if (!cycleDone) {
      const p = introProgressRef.current;
      const currentSamuraiZ = THREE.MathUtils.lerp(-1.35, -0.55, p);
      const headY = 0.45;

      // Camera starts closer and aligned directly on the central X-axis (x = 0)
      // This prevents the reflection from being skewed to the right
      const maxDistance = isMobile ? 5.2 : 4.2;
      const cameraDistance = THREE.MathUtils.lerp(1.65, maxDistance, Math.pow(p, 1.4));
      const cameraHeight = THREE.MathUtils.lerp(headY + 0.05, isMobile ? 0.28 : 0.2, p);

      camera.position.x = 0; // Pure centerline alignment
      camera.position.y = cameraHeight;
      camera.position.z = currentSamuraiZ + cameraDistance;

      const targetLookY = THREE.MathUtils.lerp(headY, isMobile ? -0.1 : -0.2, p);
      camera.lookAt(0, targetLookY, currentSamuraiZ);

      if (controlsRef.current) {
        controlsRef.current.target.set(0, targetLookY, currentSamuraiZ);
        controlsRef.current.update();
      }
    } else {
      if (controlsRef.current) {
        const charPos = characterPosRef.current;
        const targetElevation = THREE.MathUtils.lerp(
          isMobile ? -0.1 : -0.2,
          isMobile ? -0.05 : -0.15,
          s
        );

        // Capture exact pre-punch camera state at the very first moment punch is triggered
        if (punchStateRef.current.active && !wasPunchActiveRef.current) {
          wasPunchActiveRef.current = true;
          prePunchCamPosRef.current.copy(camera.position);
          prePunchTargetRef.current.copy(controlsRef.current.target);
          smoothedFistTargetRef.current.copy(controlsRef.current.target);
        } else if (!punchStateRef.current.active && wasPunchActiveRef.current) {
          if (punchCamProgressRef.current < 0.01) {
            wasPunchActiveRef.current = false;
          }
        }

        // Calculate smooth punch progress factor (0 -> 1 -> 0) synchronized with bullet-time
        let targetPunchP = 0;
        if (punchStateRef.current.active) {
          const elapsedPunch = (performance.now() - punchStateRef.current.startTime) / 1000;
          if (elapsedPunch < 0.30) {
            // Silky smooth cinematic zoom in during wind-up
            const t = elapsedPunch / 0.30;
            targetPunchP = t * t * (3 - 2 * t); // Smoothstep easing
          } else if (elapsedPunch < 1.90) {
            // Extended bullet-time hold during the majestic slow motion wind-up & fist drive
            targetPunchP = 1.0;
          } else if (elapsedPunch < 2.55) {
            // Velvet-smooth glide back to original pre-punch orbital perspective
            const t = (elapsedPunch - 1.90) / (2.55 - 1.90);
            targetPunchP = 1.0 - t * t * (3 - 2 * t);
          } else {
            targetPunchP = 0;
          }
        }

        punchCamProgressRef.current = THREE.MathUtils.lerp(
          punchCamProgressRef.current,
          targetPunchP,
          targetPunchP > punchCamProgressRef.current ? 0.14 : 0.08
        );
        const pp = Math.max(0, Math.min(1, punchCamProgressRef.current));

        // Disable user orbital drag during the cinematic punch sequence
        if (pp > 0.05) {
          controlsRef.current.enabled = false;
        } else {
          controlsRef.current.enabled = true;
        }

        // Normal camera orbit target follow when not punching
        if (pp <= 0.001) {
          const prevTargetX = controlsRef.current.target.x;
          const prevTargetZ = controlsRef.current.target.z;

          controlsRef.current.target.x = THREE.MathUtils.lerp(prevTargetX, charPos.x, 0.08);
          controlsRef.current.target.z = THREE.MathUtils.lerp(prevTargetZ, charPos.z, 0.08);
          if (!controlsRef.current.state?.isDragging) {
            controlsRef.current.target.y = THREE.MathUtils.lerp(controlsRef.current.target.y, targetElevation, 0.04);
          }

          const deltaX = controlsRef.current.target.x - prevTargetX;
          const deltaZ = controlsRef.current.target.z - prevTargetZ;

          // Smoothly translate camera position along with character locomotion
          camera.position.x += deltaX;
          camera.position.z += deltaZ;
        }

        // --- DRAMATIC PUNCH CINEMATIC CAMERA SYSTEM ---
        if (pp > 0.001) {
          const rotY = characterRotRef.current;
          const fwdX = Math.sin(rotY);
          const fwdZ = Math.cos(rotY);
          const rightX = Math.cos(rotY);
          const rightZ = -Math.sin(rotY);

          // Real-time right hand / fist position from bone tracking
          const bonePos = fistPosRef.current;
          const hasBone = bonePos && bonePos.lengthSq() > 0.01;

          // Raw fist target coordinate in 3D world space
          const rawFistX = hasBone ? bonePos.x : (charPos.x + fwdX * 0.55 + rightX * 0.25);
          const rawFistY = hasBone ? bonePos.y : (targetElevation + 0.55);
          const rawFistZ = hasBone ? bonePos.z : (charPos.z + fwdZ * 0.55 + rightZ * 0.25);

          // Low-pass exponential smoothing on fist target to eliminate micro-jitter and frame hitches
          smoothedFistTargetRef.current.x = THREE.MathUtils.lerp(smoothedFistTargetRef.current.x, rawFistX, 0.20);
          smoothedFistTargetRef.current.y = THREE.MathUtils.lerp(smoothedFistTargetRef.current.y, rawFistY, 0.20);
          smoothedFistTargetRef.current.z = THREE.MathUtils.lerp(smoothedFistTargetRef.current.z, rawFistZ, 0.20);

          const fistTargetX = smoothedFistTargetRef.current.x;
          const fistTargetY = smoothedFistTargetRef.current.y;
          const fistTargetZ = smoothedFistTargetRef.current.z;

          // Direction from fist back towards the user's camera position
          const dirFromFist = new THREE.Vector3()
            .subVectors(prePunchCamPosRef.current, new THREE.Vector3(fistTargetX, fistTargetY, fistTargetZ));
          
          if (dirFromFist.lengthSq() < 0.001) {
            dirFromFist.set(0, 0.3, 1);
          }
          dirFromFist.normalize();

          // Camera close-up distance (1.60m on desktop, 2.0m on mobile)
          // Positioned along user line-of-sight directly level with the fist (Rock-solid stability)
          const closeDist = isMobile ? 2.0 : 1.60;
          const camCloseX = fistTargetX + dirFromFist.x * closeDist;
          const camCloseY = fistTargetY + Math.max(-0.10, Math.min(0.20, dirFromFist.y * closeDist * 0.4));
          const camCloseZ = fistTargetZ + dirFromFist.z * closeDist;

          // Directly lock orbit target on the flying fist with velvet smoothness
          controlsRef.current.target.x = THREE.MathUtils.lerp(prePunchTargetRef.current.x, fistTargetX, pp);
          controlsRef.current.target.y = THREE.MathUtils.lerp(prePunchTargetRef.current.y, fistTargetY, pp);
          controlsRef.current.target.z = THREE.MathUtils.lerp(prePunchTargetRef.current.z, fistTargetZ, pp);

          // Smoothly blend camera position: Pre-punch Camera Position <---> Close-up directly on fist line-of-sight
          camera.position.x = THREE.MathUtils.lerp(prePunchCamPosRef.current.x, camCloseX, pp);
          camera.position.y = THREE.MathUtils.lerp(prePunchCamPosRef.current.y, camCloseY, pp);
          camera.position.z = THREE.MathUtils.lerp(prePunchCamPosRef.current.z, camCloseZ, pp);

          // Bullet-time lens compression (FOV zoom pinch from 42° -> 31° desktop, 48° -> 36° mobile)
          if (isPerspectiveCam) {
            const punchFov = isMobile ? 36 : 31;
            (camera as THREE.PerspectiveCamera).fov = THREE.MathUtils.lerp(defaultFov, punchFov, pp);
            (camera as THREE.PerspectiveCamera).updateProjectionMatrix();
          }
        } else if (isPerspectiveCam && (camera as THREE.PerspectiveCamera).fov !== defaultFov) {
          (camera as THREE.PerspectiveCamera).fov = THREE.MathUtils.lerp((camera as THREE.PerspectiveCamera).fov, defaultFov, 0.1);
          (camera as THREE.PerspectiveCamera).updateProjectionMatrix();
        }
      }
    }
  });

  return (
    <OrbitControls
      ref={controlsRef}
      target={[0, isMobile ? -0.1 : -0.2, -0.6]}
      enableZoom={true}
      enablePan={false}
      minDistance={2.2}
      maxDistance={7.5}
      minPolarAngle={Math.PI / 4}
      maxPolarAngle={Math.PI / 2.05}
      autoRotate={false}
      dampingFactor={0.06}
      rotateSpeed={0.8}
      enabled={cycleDone}
    />
  );
}

// Interactive Cyberpunk/Zen Touch & Mouse Virtual Joystick
function VirtualJoystick({
  onMove,
  onStop,
  currentScene,
}: {
  onMove: (x: number, y: number) => void;
  onStop: () => void;
  currentScene: 0 | 1;
}) {
  const [knobPos, setKnobPos] = useState({ x: 0, y: 0 });
  const [isActive, setIsActive] = useState(false);
  const maxRadius = 36;

  const handlePointerDown = (e: React.PointerEvent<HTMLDivElement>) => {
    e.stopPropagation();
    const target = e.currentTarget;
    try {
      target.setPointerCapture(e.pointerId);
    } catch (_) {}
    setIsActive(true);

    const rect = target.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;

    const dx = e.clientX - centerX;
    const dy = e.clientY - centerY;
    const dist = Math.hypot(dx, dy);
    const clampedDist = Math.min(dist, maxRadius);
    const angle = Math.atan2(dy, dx);

    const kx = Math.cos(angle) * clampedDist;
    const ky = Math.sin(angle) * clampedDist;

    setKnobPos({ x: kx, y: ky });
    onMove(kx / maxRadius, -ky / maxRadius);
  };

  const handlePointerMove = (e: React.PointerEvent<HTMLDivElement>) => {
    if (!isActive) return;
    e.stopPropagation();

    const target = e.currentTarget;
    const rect = target.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;

    const dx = e.clientX - centerX;
    const dy = e.clientY - centerY;
    const dist = Math.hypot(dx, dy);
    const clampedDist = Math.min(dist, maxRadius);
    const angle = Math.atan2(dy, dx);

    const kx = Math.cos(angle) * clampedDist;
    const ky = Math.sin(angle) * clampedDist;

    setKnobPos({ x: kx, y: ky });
    onMove(kx / maxRadius, -ky / maxRadius);
  };

  const handlePointerUp = (e: React.PointerEvent<HTMLDivElement>) => {
    e.stopPropagation();
    setIsActive(false);
    setKnobPos({ x: 0, y: 0 });
    onStop();
  };

  return (
    <div
      onPointerDown={handlePointerDown}
      onPointerMove={handlePointerMove}
      onPointerUp={handlePointerUp}
      onPointerCancel={handlePointerUp}
      className={`relative w-24 h-24 sm:w-28 sm:h-28 rounded-full flex items-center justify-center cursor-grab active:cursor-grabbing touch-none select-none backdrop-blur-md transition-colors duration-500 border ${
        currentScene === 0
          ? 'bg-amber-950/30 border-amber-500/35 shadow-[0_0_25px_rgba(245,158,11,0.2)]'
          : 'bg-sky-950/30 border-sky-400/35 shadow-[0_0_25px_rgba(56,189,248,0.2)]'
      }`}
    >
      {/* Direction Crosshairs */}
      <div className="absolute inset-0 flex items-center justify-center pointer-events-none opacity-25">
        <div className="w-full h-[1px] bg-white/40" />
        <div className="absolute h-full w-[1px] bg-white/40" />
      </div>

      {/* Inner ring */}
      <div className="w-12 h-12 sm:w-14 sm:h-14 rounded-full border border-white/10 pointer-events-none" />

      {/* Draggable Knob */}
      <div
        style={{
          transform: `translate3d(${knobPos.x}px, ${knobPos.y}px, 0)`,
          transition: isActive ? 'none' : 'transform 0.2s cubic-bezier(0.2, 0.9, 0.3, 1.2)',
        }}
        className={`absolute w-10 h-10 sm:w-11 sm:h-11 rounded-full pointer-events-none flex items-center justify-center shadow-lg border transition-all ${
          currentScene === 0
            ? 'bg-gradient-to-b from-amber-400/90 to-amber-600/90 border-amber-200/90 shadow-amber-500/40'
            : 'bg-gradient-to-b from-sky-300/90 to-sky-500/90 border-sky-100/90 shadow-sky-400/40'
        } ${isActive ? 'scale-110 ring-4 ring-white/20' : 'scale-100'}`}
      >
        <div className="w-2.5 h-2.5 rounded-full bg-white shadow-sm" />
      </div>
    </div>
  );
}

export const SamuraiScene: React.FC = () => {
  const [modelLoaded, setModelLoaded] = useState(false);
  const [cycleDone, setCycleDone] = useState(false);
  const [showText, setShowText] = useState(false);
  const [currentScene, setCurrentScene] = useState<0 | 1>(0); // 0 = Inferno, 1 = Snow
  const [isMobile, setIsMobile] = useState(false);

  const [punchTrigger, setPunchTrigger] = useState(0);

  const triggerPunch = () => {
    if (!cycleDone) return;
    setPunchTrigger((prev) => prev + 1);
  };

  const moveInputRef = useRef({ x: 0, y: 0, isMoving: false });
  const characterPosRef = useRef(new THREE.Vector3(0, 0, -0.55));
  const characterRotRef = useRef(0);
  const fistPosRef = useRef(new THREE.Vector3(0, 0, 0));
  const punchStateRef = useRef<{ active: boolean; startTime: number }>({ active: false, startTime: 0 });
  const isJoystickActiveRef = useRef(false);

  useEffect(() => {
    const checkMobile = () => {
      const mobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
      const smallScreen = typeof window !== 'undefined' && window.innerWidth <= 768;
      const touchCapable = typeof navigator !== 'undefined' && (navigator.maxTouchPoints > 0 || (navigator as any).msMaxTouchPoints > 0);
      setIsMobile(mobileUA || (smallScreen && touchCapable));
    };
    checkMobile();
    window.addEventListener('resize', checkMobile);
    return () => window.removeEventListener('resize', checkMobile);
  }, []);

  // Keyboard controls listener (WASD, Arrow keys, and Space to punch)
  useEffect(() => {
    if (!cycleDone) return;

    const activeKeys = new Set<string>();

    const updateFromKeyboard = () => {
      let kx = 0;
      let ky = 0;

      if (activeKeys.has('KeyW') || activeKeys.has('ArrowUp')) ky += 1;
      if (activeKeys.has('KeyS') || activeKeys.has('ArrowDown')) ky -= 1;
      if (activeKeys.has('KeyA') || activeKeys.has('ArrowLeft')) kx -= 1;
      if (activeKeys.has('KeyD') || activeKeys.has('ArrowRight')) kx += 1;

      if (kx !== 0 || ky !== 0) {
        const len = Math.hypot(kx, ky);
        moveInputRef.current = {
          x: kx / len,
          y: ky / len,
          isMoving: true,
        };
      } else if (!isJoystickActiveRef.current) {
        moveInputRef.current = { x: 0, y: 0, isMoving: false };
      }
    };

    const onKeyDown = (e: KeyboardEvent) => {
      if (e.code === 'Space') {
        e.preventDefault();
        triggerPunch();
        return;
      }
      if (['KeyW', 'KeyS', 'KeyA', 'KeyD', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.code)) {
        activeKeys.add(e.code);
        updateFromKeyboard();
      }
    };

    const onKeyUp = (e: KeyboardEvent) => {
      if (activeKeys.has(e.code)) {
        activeKeys.delete(e.code);
        updateFromKeyboard();
      }
    };

    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);

    return () => {
      window.removeEventListener('keydown', onKeyDown);
      window.removeEventListener('keyup', onKeyUp);
    };
  }, [cycleDone]);

  const lightFactorRef = useRef(0);
  const introProgressRef = useRef(0);
  const transitionFactorRef = useRef(0); // 0.0 (Inferno) -> 1.0 (Snow)
  const targetTransitionRef = useRef(0);
  const transitionTriggerRef = useRef(0); // Trigger counter to signal Ronin reaction
  const rendererRef = useRef<THREE.WebGLRenderer | null>(null);

  // Safe GPU Memory Cleanup when unmounting SamuraiScene
  useEffect(() => {
    return () => {
      if (rendererRef.current) {
        try {
          rendererRef.current.dispose();
        } catch (e) {
          // ignore cleanup errors
        }
      }
    };
  }, []);

  // Cinematic dolly-out sequence on load
  useEffect(() => {
    if (!modelLoaded) return;

    let startTime: number | null = null;
    const duration = 3600;

    const step = (now: number) => {
      if (!startTime) startTime = now;
      const elapsed = now - startTime;
      const t = Math.min(1, elapsed / duration);
      const eased = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
      lightFactorRef.current = Math.min(1, t * 1.6);
      introProgressRef.current = eased;

      if (t < 1) {
        requestAnimationFrame(step);
      }
    };

    const animFrame = requestAnimationFrame(step);
    return () => cancelAnimationFrame(animFrame);
  }, [modelLoaded]);

  // Entrance text trigger
  useEffect(() => {
    if (cycleDone) {
      const timer = setTimeout(() => {
        setShowText(true);
      }, 350);
      return () => clearTimeout(timer);
    }
  }, [cycleDone]);

  // Smooth continuous lerp loop for scene transition (60fps without react re-renders)
  useEffect(() => {
    let animId: number;
    const updateTransition = () => {
      const current = transitionFactorRef.current;
      const target = targetTransitionRef.current;
      const diff = target - current;

      if (Math.abs(diff) > 0.001) {
        transitionFactorRef.current += diff * 0.045; // Silk-smooth organic damping
      } else {
        transitionFactorRef.current = target;
      }
      animId = requestAnimationFrame(updateTransition);
    };
    animId = requestAnimationFrame(updateTransition);
    return () => cancelAnimationFrame(animId);
  }, []);

  const [pendingTargetScene, setPendingTargetScene] = useState<0 | 1>(0);
  const [transitionTrigger, setTransitionTrigger] = useState(0);
  const isTransitioningRef = useRef(false);
  const currentSceneRef = useRef(currentScene);
  currentSceneRef.current = currentScene;

  // Orchestrated Choreography:
  // 1. Text smoothly disappears with luxury fade-out & lift
  // 2. Ronin executes powerful kick action
  // 3. After kick finishes, 3D world transforms seamlessly (Flame <-> Frost)
  // 4. Text luxuriously re-emerges in the new scene theme
  const triggerSceneTransition = (sceneIndex: 0 | 1) => {
    if (sceneIndex === currentSceneRef.current || isTransitioningRef.current) return;
    isTransitioningRef.current = true;
    setPendingTargetScene(sceneIndex);

    // Step 1: Text disappears from screen luxuriously
    setShowText(false);

    // Step 2: After text departs (450ms), trigger Ronin kick reaction
    setTimeout(() => {
      setTransitionTrigger((prev) => prev + 1);
    }, 450);
  };

  // Step 3 & 4: Called when Ronin's kick finishes
  const handleReactionComplete = (targetScene: 0 | 1) => {
    // 3D Scene morphs smoothly into new scene (Flame: 0, Frost: 1)
    targetTransitionRef.current = targetScene;
    setCurrentScene(targetScene);
    currentSceneRef.current = targetScene;

    // Step 4: After scene morph begins settling (600ms), text luxuriously re-emerges!
    setTimeout(() => {
      setShowText(true);
      isTransitioningRef.current = false;
    }, 600);
  };

  // Wheel / Touch gesture transition handler
  useEffect(() => {
    let touchStartY = 0;

    const handleWheel = (e: WheelEvent) => {
      if (!cycleDone) return;
      if (Math.abs(e.deltaY) > 25) {
        if (e.deltaY > 0 && currentScene === 0) {
          triggerSceneTransition(1);
        } else if (e.deltaY < 0 && currentScene === 1) {
          triggerSceneTransition(0);
        }
      }
    };

    const handleTouchStart = (e: TouchEvent) => {
      touchStartY = e.touches[0].clientY;
    };

    const handleTouchEnd = (e: TouchEvent) => {
      if (!cycleDone) return;
      const deltaY = touchStartY - e.changedTouches[0].clientY;
      if (Math.abs(deltaY) > 50) {
        if (deltaY > 0 && currentScene === 0) {
          triggerSceneTransition(1);
        } else if (deltaY < 0 && currentScene === 1) {
          triggerSceneTransition(0);
        }
      }
    };

    window.addEventListener('wheel', handleWheel, { passive: true });
    window.addEventListener('touchstart', handleTouchStart, { passive: true });
    window.addEventListener('touchend', handleTouchEnd, { passive: true });

    return () => {
      window.removeEventListener('wheel', handleWheel);
      window.removeEventListener('touchstart', handleTouchStart);
      window.removeEventListener('touchend', handleTouchEnd);
    };
  }, [cycleDone, currentScene]);

  const toggleScene = (sceneIndex: 0 | 1) => {
    triggerSceneTransition(sceneIndex);
  };

  return (
    <div className="fixed inset-0 w-screen h-screen bg-[#010204] z-0 select-none overflow-hidden font-sans">
      <Canvas
        camera={{ position: [0, isMobile ? 0.65 : 0.55, isMobile ? 1.6 : 1.3], fov: isMobile ? 48 : 42, near: 0.1, far: 2000 }}
        gl={{
          antialias: !isMobile,
          powerPreference: 'default',
          toneMapping: 1,
          toneMappingExposure: 1.25,
          precision: 'mediump',
          failIfMajorPerformanceCaveat: false,
        }}
        dpr={isMobile ? 1 : [1, 1.25]}
        style={{ width: '100vw', height: '100vh', display: 'block' }}
        onCreated={({ gl }) => {
          rendererRef.current = gl;
          gl.domElement.addEventListener('webglcontextlost', (e) => {
            e.preventDefault();
            console.warn('[SamuraiScene] WebGL context lost by browser. Waiting for restore...');
          }, false);
        }}
      >
        <color attach="background" args={['#030102']} />

        {/* 3D Procedural Environment: Morphs between Crimson Inferno & Snow/Zen */}
        <Suspense fallback={null}>
          <DesertEnvironment3D
            lightFactorRef={lightFactorRef}
            transitionFactorRef={transitionFactorRef}
            isMobile={isMobile}
          />
        </Suspense>

        <Environment preset="night" environmentIntensity={0.85} />

        {/* Cinematic Dynamic Lighting with Fire <-> Frost Lerp */}
        <CinematicLighting
          lightFactorRef={lightFactorRef}
          transitionFactorRef={transitionFactorRef}
          isMobile={isMobile}
        />

        {/* Dual Atmospheric Particles: Fiery Needles <-> Falling Snowflakes */}
        <AtmosphericParticles transitionFactorRef={transitionFactorRef} isMobile={isMobile} />

        <Suspense fallback={null}>
          <SamuraiModel
            onLoaded={() => setModelLoaded(true)}
            onCycleComplete={() => setCycleDone(true)}
            lightFactorRef={lightFactorRef}
            introProgressRef={introProgressRef}
            targetScene={pendingTargetScene}
            transitionTrigger={transitionTrigger}
            punchTrigger={punchTrigger}
            onReactionComplete={handleReactionComplete}
            moveInputRef={moveInputRef}
            characterPosRef={characterPosRef}
            characterRotRef={characterRotRef}
            fistPosRef={fistPosRef}
            punchStateRef={punchStateRef}
          />
        </Suspense>

        <CinematicCameraController
          introProgressRef={introProgressRef}
          cycleDone={cycleDone}
          transitionFactorRef={transitionFactorRef}
          characterPosRef={characterPosRef}
          characterRotRef={characterRotRef}
          fistPosRef={fistPosRef}
          punchStateRef={punchStateRef}
          isMobile={isMobile}
        />
      </Canvas>

      {/* Interactive Locomotion HUD: Virtual Joystick + Keyboard Hint (Bottom-Left) */}
      <div
        className={`fixed bottom-36 xs:bottom-40 left-6 xs:left-7 sm:bottom-7 sm:left-9 z-30 transition-all duration-700 pointer-events-auto select-none flex items-center gap-3.5 ${
          cycleDone ? 'opacity-100 translate-y-0 scale-100' : 'opacity-0 translate-y-6 scale-95 pointer-events-none'
        }`}
      >
        <VirtualJoystick
          currentScene={currentScene}
          onMove={(x, y) => {
            isJoystickActiveRef.current = true;
            moveInputRef.current = { x, y, isMoving: true };
          }}
          onStop={() => {
            isJoystickActiveRef.current = false;
            moveInputRef.current = { x: 0, y: 0, isMoving: false };
          }}
        />

        {/* Keyboard hint badge (Hidden on mobile touch devices, shown on sm+) */}
        <div className="hidden sm:flex flex-col gap-1 text-[9px] tracking-[0.16em] uppercase text-white/50 font-mono">
          <div className="flex items-center gap-1">
            <span className="w-5 h-5 flex items-center justify-center rounded bg-white/10 border border-white/20 text-white font-bold text-[9px] shadow-sm">W</span>
            <span className="w-5 h-5 flex items-center justify-center rounded bg-white/10 border border-white/20 text-white font-bold text-[9px] shadow-sm">A</span>
            <span className="w-5 h-5 flex items-center justify-center rounded bg-white/10 border border-white/20 text-white font-bold text-[9px] shadow-sm">S</span>
            <span className="w-5 h-5 flex items-center justify-center rounded bg-white/10 border border-white/20 text-white font-bold text-[9px] shadow-sm">D</span>
            <button
              onClick={triggerPunch}
              className="ml-2 px-2 h-5 flex items-center justify-center rounded bg-amber-500/20 hover:bg-amber-500/40 border border-amber-400/40 text-amber-300 font-bold text-[8.5px] shadow-sm tracking-wider cursor-pointer active:scale-95 transition-all"
            >
              SPACE: PUNCH 👊
            </button>
          </div>
          <span className="text-[8px] text-white/40 tracking-wider">Walk & Attack</span>
        </div>
      </div>

      {/* Mobile Punch Action Button (Right side, comfortable thumb reach) */}
      <div
        className={`sm:hidden fixed bottom-36 xs:bottom-40 right-6 z-30 transition-all duration-700 pointer-events-auto select-none ${
          cycleDone ? 'opacity-100 translate-y-0 scale-100' : 'opacity-0 translate-y-6 scale-95 pointer-events-none'
        }`}
      >
        <button
          onClick={triggerPunch}
          className={`w-14 h-14 rounded-full flex flex-col items-center justify-center backdrop-blur-md border shadow-lg active:scale-90 transition-all ${
            currentScene === 0
              ? 'bg-amber-950/45 border-amber-500/50 text-amber-400 shadow-[0_0_20px_rgba(245,158,11,0.25)]'
              : 'bg-sky-950/45 border-sky-400/50 text-sky-300 shadow-[0_0_20px_rgba(56,189,248,0.25)]'
          }`}
        >
          <span className="text-xl leading-none">👊</span>
          <span className="text-[7.5px] font-black tracking-widest uppercase mt-0.5">HIT</span>
        </button>
      </div>

      {/* Cinematic Vignette */}
      <div
        className="pointer-events-none absolute inset-0 z-5"
        style={{
          background:
            'radial-gradient(ellipse at center, transparent 45%, rgba(1, 2, 4, 0.85) 100%)',
        }}
      />

      {/* Split Editorial Overlay: Pure Typography (Zero cards, Zero text-shadow) */}
      <div
        className={`pointer-events-none absolute inset-0 z-10 flex flex-col justify-between p-4 xs:p-5 sm:p-10 md:p-12 pb-14 xs:pb-16 sm:pb-10 md:pb-12 transition-all duration-700 ease-in-out ${
          showText ? 'opacity-100 translate-y-0 scale-100 blur-none' : 'opacity-0 -translate-y-3 scale-[0.98] blur-[1px]'
        }`}
        style={{
          paddingBottom: 'max(env(safe-area-inset-bottom, 0px) + 3.5rem, 3.5rem)',
        }}
      >
        {/* Main Content Area */}
        <div className="flex flex-col justify-between h-full">
          {/* Top-Left: Full Name in Katana Style */}
          <div className="pointer-events-auto select-none max-w-[70vw] sm:max-w-md pt-1 sm:pt-0">
            <div
              className={`text-[8.5px] xs:text-[9px] sm:text-[10px] font-bold tracking-[0.2em] sm:tracking-[0.25em] uppercase mb-0.5 sm:mb-1 transition-colors duration-700 ${
                currentScene === 0 ? 'text-amber-500' : 'text-sky-400'
              }`}
            >
              {currentScene === 0 ? 'ACT I // INFERNO' : 'ACT II // FROST & ZEN'}
            </div>
            <h1 className="text-base xs:text-lg sm:text-2xl md:text-3xl font-normal text-white tracking-[0.12em] sm:tracking-[0.14em] uppercase leading-[1.2] sm:leading-[1.25] font-katakana break-words">
              WENDI NUGRAHA <br />
              <span className="text-white/90">NURRAHMANSYAH</span>
            </h1>
          </div>

          {/* Bottom-Right: Dynamic Seamless Philosophy Statement */}
          <div className="flex items-end justify-end w-full">
            <div className="pointer-events-auto select-none max-w-[82vw] sm:max-w-sm text-right pr-2.5 sm:pr-3.5 py-0.5 sm:py-1 relative ml-auto">
              {/* Act I Text (Inferno) */}
              <div
                className={`transition-all duration-700 ease-out border-r-2 ${
                  currentScene === 0
                    ? 'opacity-100 translate-x-0 border-amber-500/80'
                    : 'opacity-0 translate-x-4 pointer-events-none absolute right-0 bottom-0'
                }`}
              >
                <p className="text-[9.5px] xs:text-[10.5px] sm:text-xs text-slate-200 leading-[1.4] sm:leading-relaxed font-normal break-words">
                  Standar saya tinggi dan saya tidak pernah menurunkan kualitas demi kenyamanan. Anda datang ke sini bukan untuk kompromi, Anda datang untuk hasil yang sempurna.
                </p>
              </div>

              {/* Act II Text (Frost & Zen) */}
              <div
                className={`transition-all duration-700 ease-out border-r-2 ${
                  currentScene === 1
                    ? 'opacity-100 translate-x-0 border-sky-400/80'
                    : 'opacity-0 translate-x-4 pointer-events-none absolute right-0 bottom-0'
                }`}
              >
                <p className="text-[9.5px] xs:text-[10.5px] sm:text-xs text-slate-200 leading-[1.4] sm:leading-relaxed font-normal break-words">
                  Ketenangan sejati bukan ketiadaan badai, melainkan ketajaman pikiran di tengah keheningan salju. Setiap baris kode ditempa dengan presisi tanpa celah.
                </p>
              </div>
            </div>
          </div>
        </div>

        {/* Dedicated Right-Center Scene Switcher (Wajib di Kanan Tengah Layar - Desktop & Mobile) */}
        <div className="fixed right-5 sm:right-8 top-1/2 -translate-y-1/2 z-30 pointer-events-auto select-none flex flex-col items-end gap-3 text-[10px] sm:text-xs tracking-[0.2em] uppercase font-medium">
          <div className="text-[8px] sm:text-[9px] tracking-[0.25em] text-white/30 uppercase mb-1">
            Realm //
          </div>

          <button
            onClick={() => toggleScene(0)}
            className={`transition-all duration-700 py-1.5 px-2 sm:px-3 border-r-2 text-right cursor-pointer flex items-center gap-2 group ${
              currentScene === 0
                ? 'text-amber-400 border-amber-400 font-bold bg-amber-500/10'
                : 'text-white/40 border-white/20 hover:text-white/90 hover:border-white/50'
            }`}
          >
            <span className={`transition-transform duration-500 ${currentScene === 0 ? 'scale-110' : 'group-hover:translate-x-[-2px]'}`}>
              01 火 Flame
            </span>
          </button>

          <button
            onClick={() => toggleScene(1)}
            className={`transition-all duration-700 py-1.5 px-2 sm:px-3 border-r-2 text-right cursor-pointer flex items-center gap-2 group ${
              currentScene === 1
                ? 'text-sky-300 border-sky-300 font-bold bg-sky-500/10'
                : 'text-white/40 border-white/20 hover:text-white/90 hover:border-white/50'
            }`}
          >
            <span className={`transition-transform duration-500 ${currentScene === 1 ? 'scale-110' : 'group-hover:translate-x-[-2px]'}`}>
              02 雪 Frost
            </span>
          </button>
        </div>
      </div>
    </div>
  );
};
