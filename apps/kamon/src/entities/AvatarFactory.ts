import * as THREE from 'three';
import { FBXLoader } from 'three/examples/jsm/loaders/FBXLoader.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import * as SkeletonUtils from 'three/examples/jsm/utils/SkeletonUtils.js';
import { Player } from '../types';

export class AvatarFactory {
  private scene: THREE.Scene;
  private isMobile: boolean;
  private fbxLoader = new FBXLoader();
  private gltfLoader = new GLTFLoader();
  private loadedBaseModel: THREE.Group | null = null;
  private loadedWomenModel: THREE.Group | null = null;
  private loadedWomenClips: { idle?: THREE.AnimationClip; walk?: THREE.AnimationClip } = {};
  private loadedBoyModel: THREE.Group | null = null;
  private loadedBoyClips: { idle?: THREE.AnimationClip; walk?: THREE.AnimationClip; run?: THREE.AnimationClip; sit?: THREE.AnimationClip } = {};
  private loadedClips: { idle?: THREE.AnimationClip; walk?: THREE.AnimationClip; jump?: THREE.AnimationClip } = {};
  private onModelLoadedCallbacks: Array<() => void> = [];

  constructor(scene: THREE.Scene, isMobile: boolean) {
    this.scene = scene;
    this.isMobile = isMobile;
    this.loadCharacterAssets();
    this.loadCharWomenAsset();
    this.loadCharBoyAsset();
  }

  private loadCharacterAssets(): void {
    this.fbxLoader.load('/models/Char-BreathingIdle.fbx', (fbx) => {
      if (fbx.animations && fbx.animations.length > 0) {
        this.loadedClips.idle = fbx.animations[0];
        this.loadedClips.idle.name = 'idle';
      }
      // Load walking after idle clip is registered
      this.loadWalkingModel();
    }, undefined, (err) => {
      console.log('FBX Idle load info:', err);
      this.loadWalkingModel();
    });

    this.fbxLoader.load('/models/Char-Jumping1.fbx', (fbx) => {
      if (fbx.animations && fbx.animations.length > 0) {
        const clip = fbx.animations[0];
        clip.name = 'jump';
        clip.tracks.forEach((track) => {
          if (track.name.endsWith('.position')) {
            const initX = track.values[0];
            const initZ = track.values[2];
            for (let i = 0; i < track.values.length; i += 3) {
              track.values[i] = initX;
              track.values[i + 2] = initZ;
            }
          }
        });
        this.loadedClips.jump = clip;
      }
    }, undefined, (err) => console.log('FBX Jump load info:', err));
  }

  private loadWalkingModel(): void {
    const textureLoader = new THREE.TextureLoader();
    const charTexture = textureLoader.load('/models/char_texture.png');
    charTexture.flipY = true;
    charTexture.colorSpace = THREE.SRGBColorSpace;

    this.fbxLoader.load('/models/Char-Walking1.fbx', (fbx) => {
      this.loadedBaseModel = fbx;
      this.loadedBaseModel.scale.set(1.7, 1.7, 1.7);
      this.loadedBaseModel.traverse((child) => {
        if ((child as THREE.SkinnedMesh).isSkinnedMesh) {
          const sm = child as THREE.SkinnedMesh;
          sm.castShadow = !this.isMobile;
          sm.receiveShadow = !this.isMobile;
          sm.material = new THREE.MeshStandardMaterial({
            map: charTexture,
            roughness: 0.5,
            metalness: 0.1,
          });
        }
      });

      if (fbx.animations && fbx.animations.length > 0) {
        const clip = fbx.animations[0];
        clip.name = 'walk';
        clip.tracks.forEach((track) => {
          if (track.name.endsWith('.position')) {
            const initX = track.values[0];
            const initZ = track.values[2];
            for (let i = 0; i < track.values.length; i += 3) {
              track.values[i] = initX;
              track.values[i + 2] = initZ;
            }
          }
        });
        this.loadedClips.walk = clip;
      }

      this.onModelLoadedCallbacks.forEach((cb) => cb());
    }, undefined, (err) => console.log('FBX Walking load info:', err));
  }

  private loadCharWomenAsset(): void {
    this.gltfLoader.load(
      '/models/CharWomen.glb',
      (gltf) => {
        const model = gltf.scene;
        model.traverse((child) => {
          if ((child as THREE.Mesh).isMesh) {
            child.castShadow = !this.isMobile;
            child.receiveShadow = !this.isMobile;
          }
        });
        model.scale.set(2.2, 2.2, 2.2);
        this.loadedWomenModel = model;

        if (gltf.animations && gltf.animations.length > 0) {
          gltf.animations.forEach((anim) => {
            const lower = anim.name.toLowerCase();
            if (lower.includes('walk') || lower.includes('run')) {
              this.loadedWomenClips.walk = anim;
            } else {
              this.loadedWomenClips.idle = anim;
            }
          });
        }
        console.log('✅ CharWomen.glb loaded successfully');
        this.onModelLoadedCallbacks.forEach((cb) => cb());
      },
      undefined,
      (err) => console.log('Error loading CharWomen.glb:', err)
    );
  }

  private loadCharBoyAsset(): void {
    // 1. Load Boy Base Model & Idle Animation from Breathing Idle.glb
    this.gltfLoader.load(
      '/models/boyChar/Breathing Idle.glb',
      (gltf) => {
        const model = gltf.scene;
        model.traverse((child) => {
          if ((child as THREE.SkinnedMesh).isSkinnedMesh || (child as THREE.Mesh).isMesh) {
            child.castShadow = !this.isMobile;
            child.receiveShadow = !this.isMobile;
          }
        });
        // Model height is ~1.9m, scaled at 1.05 to match game scale perfectly
        model.scale.set(1.05, 1.05, 1.05);
        this.loadedBoyModel = model;

        if (gltf.animations && gltf.animations.length > 0) {
          const idleClip = gltf.animations[0];
          idleClip.name = 'idle';
          this.loadedBoyClips.idle = idleClip;
        }

        // 2. Load Walking Animation
        this.gltfLoader.load('/models/boyChar/Walking.glb', (walkGltf) => {
          if (walkGltf.animations && walkGltf.animations.length > 0) {
            const walkClip = walkGltf.animations[0];
            walkClip.name = 'walk';
            // Retain stationary in-place root motion
            walkClip.tracks.forEach((track) => {
              if (track.name.endsWith('.position')) {
                const initX = track.values[0];
                const initZ = track.values[2];
                for (let i = 0; i < track.values.length; i += 3) {
                  track.values[i] = initX;
                  track.values[i + 2] = initZ;
                }
              }
            });
            this.loadedBoyClips.walk = walkClip;
          }
        });

        // 3. Load Running Animation
        this.gltfLoader.load('/models/boyChar/Running.glb', (runGltf) => {
          if (runGltf.animations && runGltf.animations.length > 0) {
            const runClip = runGltf.animations[0];
            runClip.name = 'run';
            runClip.tracks.forEach((track) => {
              if (track.name.endsWith('.position')) {
                const initX = track.values[0];
                const initZ = track.values[2];
                for (let i = 0; i < track.values.length; i += 3) {
                  track.values[i] = initX;
                  track.values[i + 2] = initZ;
                }
              }
            });
            this.loadedBoyClips.run = runClip;
          }
        });

        // 4. Load Sitting Animation
        this.gltfLoader.load('/models/boyChar/Sitting.glb', (sitGltf) => {
          if (sitGltf.animations && sitGltf.animations.length > 0) {
            const sitClip = sitGltf.animations[0];
            sitClip.name = 'sit';
            this.loadedBoyClips.sit = sitClip;
          }
        });

        console.log('✅ boyChar assets loaded successfully');
        this.onModelLoadedCallbacks.forEach((cb) => cb());
      },
      undefined,
      (err) => console.log('Error loading boyChar:', err)
    );
  }

  public createAvatar(id: string, name: string, hexColor: number, avatarModel: string = 'default'): Player {
    const group = new THREE.Group();
    group.userData = { playerId: id, playerName: name };

    const bodyGeo = new THREE.CapsuleGeometry(0.55, 0.7, 8, 16);
    const bodyMat = new THREE.MeshStandardMaterial({ color: hexColor, roughness: 0.4, metalness: 0.1 });
    const bodyMesh = new THREE.Mesh(bodyGeo, bodyMat);
    bodyMesh.position.y = 0.9;
    bodyMesh.castShadow = !this.isMobile;
    bodyMesh.userData = { playerId: id };
    group.add(bodyMesh);

    const eyeGroup = new THREE.Group();
    const visorGeo = new THREE.SphereGeometry(0.32, 12, 12);
    visorGeo.scale(1.2, 0.6, 0.5);
    const visorMesh = new THREE.Mesh(visorGeo, new THREE.MeshStandardMaterial({ color: 0x111625, roughness: 0.2, metalness: 0.8 }));
    visorMesh.position.set(0, 1.1, 0.42);
    eyeGroup.add(visorMesh);

    const eyeDotGeo = new THREE.SphereGeometry(0.06, 8, 8);
    const eyeDotMat = new THREE.MeshBasicMaterial({ color: 0x00f3ff });
    const leftEye = new THREE.Mesh(eyeDotGeo, eyeDotMat);
    leftEye.position.set(-0.14, 1.1, 0.57);
    const rightEye = leftEye.clone();
    rightEye.position.x = 0.14;
    eyeGroup.add(leftEye, rightEye);
    group.add(eyeGroup);

    // Nametag DOM
    const nameTag = document.createElement('div');
    nameTag.className = 'nametag-3d';
    nameTag.textContent = `${name} #${id}`;
    document.body.appendChild(nameTag);

    this.scene.add(group);

    const player: Player = {
      id,
      name,
      color: hexColor,
      mesh: group,
      bodyMesh,
      eyeGroup,
      position: new THREE.Vector3(0, 0, 4),
      targetPosition: new THREE.Vector3(0, 0, 4),
      velocity: new THREE.Vector3(),
      remoteVelocity: new THREE.Vector3(),
      lastPacketTime: performance.now(),
      snapshotBuffer: [],
      rotation: 0,
      targetRotation: 0,
      isGrounded: true,
      walkCycle: 0,
      currentAction: 'idle',
      jitter: 0,
      prevRenderPos: new THREE.Vector3(0, 0, 4),
      nameTagElement: nameTag,
      modelType: avatarModel,
      height: avatarModel === 'char_women' ? 2.4 : 1.9,
    };

    this.setAvatarModel(player, avatarModel);

    return player;
  }

  public setAvatarModel(player: Player, modelType: string): void {
    player.modelType = modelType;
    if (modelType === 'char_women') {
      player.height = 2.4;
    } else if (modelType === 'char_boy') {
      player.height = 2.0;
    } else {
      player.height = 1.9;
    }

    // 1. Remove old custom model & mixer if any
    if (player.customModel) {
      player.mesh.remove(player.customModel);
      player.customModel = undefined;
    }
    if (player.mixer) {
      player.mixer.stopAllAction();
      player.mixer = undefined;
      player.animations = undefined;
    }

    if (modelType === 'char_women') {
      if (this.loadedWomenModel) {
        this.setupWomenModel(player);
      } else {
        const onLoaded = () => {
          if (this.loadedWomenModel && !player.customModel) {
            this.setupWomenModel(player);
          }
        };
        this.onModelLoadedCallbacks.push(onLoaded);
      }
    } else if (modelType === 'char_boy') {
      if (this.loadedBoyModel) {
        this.setupBoyModel(player);
      } else {
        const onLoaded = () => {
          if (this.loadedBoyModel && !player.customModel) {
            this.setupBoyModel(player);
          }
        };
        this.onModelLoadedCallbacks.push(onLoaded);
      }
    } else {
      // Default Base Model (Acorn Guy)
      if (this.loadedBaseModel) {
        this.setupCustomModel(player);
      } else {
        const onLoaded = () => {
          if (this.loadedBaseModel && !player.customModel) {
            this.setupCustomModel(player);
          }
        };
        this.onModelLoadedCallbacks.push(onLoaded);
      }
    }

    // Refresh hat placement to match the newly selected character's height
    if (player.activeHat && player.activeHat !== 'none') {
      this.setAvatarHat(player, player.activeHat);
    }
  }

  public setupBoyModel(player: Player): void {
    if (player.customModel || !this.loadedBoyModel) return;
    const cloned = SkeletonUtils.clone(this.loadedBoyModel) as THREE.Group;
    cloned.position.set(0, 0, 0);
    player.mesh.add(cloned);
    player.customModel = cloned;

    player.bodyMesh.visible = false;
    player.eyeGroup.visible = false;

    // Find Head Bone in the skeleton for dynamic hat attachment
    let headBone: THREE.Object3D | undefined;
    player.customModel.traverse((child) => {
      if ((child as THREE.Bone).isBone) {
        const lowerName = child.name.toLowerCase();
        if (lowerName.includes('head')) {
          headBone = child;
        }
      }
    });
    player.headBone = headBone;

    // Check animations on boy model
    if (!player.mixer) {
      player.mixer = new THREE.AnimationMixer(player.customModel);
    }
    player.animations = player.animations || {};

    const idleClip = this.loadedBoyClips.idle;
    if (idleClip) {
      const act = player.mixer.clipAction(idleClip);
      act.setEffectiveWeight(1.0);
      act.play();
      player.animations.idle = act;
      player.currentAnim = 'idle';
    }

    if (this.loadedBoyClips.walk) {
      player.animations.walk = player.mixer.clipAction(this.loadedBoyClips.walk);
    }
    if (this.loadedBoyClips.run) {
      player.animations.run = player.mixer.clipAction(this.loadedBoyClips.run);
    }
    if (this.loadedBoyClips.sit) {
      player.animations.sit = player.mixer.clipAction(this.loadedBoyClips.sit);
    }

    // Refresh hat position once model finishes loading
    if (player.activeHat && player.activeHat !== 'none') {
      this.setAvatarHat(player, player.activeHat);
    }
  }

  public setupWomenModel(player: Player): void {
    if (player.customModel || !this.loadedWomenModel) return;
    const cloned = SkeletonUtils.clone(this.loadedWomenModel) as THREE.Group;
    cloned.position.set(0, 0, 0);
    player.mesh.add(cloned);
    player.customModel = cloned;

    player.bodyMesh.visible = false;
    player.eyeGroup.visible = false;

    // Find Head Bone in the skeleton for dynamic hat attachment
    let headBone: THREE.Object3D | undefined;
    player.customModel.traverse((child) => {
      if ((child as THREE.Bone).isBone) {
        const lowerName = child.name.toLowerCase();
        if (lowerName.includes('head') || lowerName.includes('kepala')) {
          headBone = child;
        }
      }
    });
    player.headBone = headBone;

    // Check animations on women model
    if (!player.mixer) {
      player.mixer = new THREE.AnimationMixer(player.customModel);
    }
    player.animations = player.animations || {};

    const idleClip = this.loadedWomenClips.idle || this.loadedClips.idle;
    if (idleClip) {
      const act = player.mixer.clipAction(idleClip);
      act.setEffectiveWeight(1.0);
      act.play();
      player.animations.idle = act;
      player.currentAnim = 'idle';
    }

    const walkClip = this.loadedWomenClips.walk || this.loadedClips.walk;
    if (walkClip) {
      const act = player.mixer.clipAction(walkClip);
      player.animations.walk = act;
    }

    // Refresh hat position once model finishes loading
    if (player.activeHat && player.activeHat !== 'none') {
      this.setAvatarHat(player, player.activeHat);
    }
  }

  public setupCustomModel(player: Player): void {
    if (player.customModel || !this.loadedBaseModel) return;
    const cloned = SkeletonUtils.clone(this.loadedBaseModel) as THREE.Group;
    cloned.position.set(0, 0, 0);
    player.mesh.add(cloned);
    player.customModel = cloned;

    player.bodyMesh.visible = false;
    player.eyeGroup.visible = false;

    this.attachAnimations(player);

    // Refresh hat position once base model finishes loading
    if (player.activeHat && player.activeHat !== 'none') {
      this.setAvatarHat(player, player.activeHat);
    }
  }

  public attachAnimations(player: Player): void {
    if (!player.customModel) return;
    if (!player.mixer) {
      player.mixer = new THREE.AnimationMixer(player.customModel);
      player.animations = {};
    }

    if (this.loadedClips.idle && !player.animations?.idle) {
      const act = player.mixer.clipAction(this.loadedClips.idle);
      act.setEffectiveWeight(1.0);
      act.play();
      player.animations = player.animations || {};
      player.animations.idle = act;
      player.currentAnim = 'idle';
    }

    if (this.loadedClips.walk && !player.animations?.walk) {
      const act = player.mixer.clipAction(this.loadedClips.walk);
      player.animations = player.animations || {};
      player.animations.walk = act;
    }

    if (this.loadedClips.jump && !player.animations?.jump) {
      const act = player.mixer.clipAction(this.loadedClips.jump);
      act.setLoop(THREE.LoopOnce, 1);
      act.clampWhenFinished = true;
      player.animations = player.animations || {};
      player.animations.jump = act;
    }
  }

  public switchAnimation(player: Player, animName: 'idle' | 'walk' | 'run' | 'jump' | 'sit' | string): void {
    if (!player.mixer || !player.animations || player.currentAnim === animName) return;

    const current = player.currentAnim ? (player.animations as any)[player.currentAnim] : null;
    const next = (player.animations as any)[animName];
    if (!next) return;

    if (current) current.fadeOut(0.2);
    next.reset();
    next.fadeIn(0.2);
    next.play();
    player.currentAnim = animName;
  }

  public setAvatarHat(player: Player, hatId: string): void {
    player.activeHat = hatId;

    // 1. Remove existing hat if any
    if (player.hatMesh) {
      if (player.hatMesh.parent) {
        player.hatMesh.parent.remove(player.hatMesh);
      } else {
        player.mesh.remove(player.hatMesh);
      }
      player.hatMesh = undefined;
    }

    if (!hatId || hatId === 'none') return;

    // 2. Build 3D Hat Mesh
    const hatGroup = new THREE.Group();
    hatGroup.name = 'hatMesh';

    // Base head attach height & offset dynamically adjusted for CharWomen vs default Acorn
    const isWomen = player.modelType === 'char_women';
    const headY = isWomen ? 1.95 : 1.62;
    const headZ = isWomen ? -0.04 : 0;
    if (isWomen) {
      hatGroup.scale.set(0.65, 0.65, 0.65); // Proportionate fit for human head
    }

    if (hatId === 'crown') {
      // Golden Crown 👑
      const goldMat = new THREE.MeshStandardMaterial({
        color: 0xffd700,
        metalness: 0.85,
        roughness: 0.2,
      });
      // Crown ring
      const ringGeo = new THREE.CylinderGeometry(0.24, 0.22, 0.12, 16, 1, true);
      const ring = new THREE.Mesh(ringGeo, goldMat);
      hatGroup.add(ring);

      // Crown spikes (5 pointed spikes)
      const spikeGeo = new THREE.ConeGeometry(0.045, 0.14, 4);
      const numSpikes = 5;
      for (let i = 0; i < numSpikes; i++) {
        const angle = (i / numSpikes) * Math.PI * 2;
        const spike = new THREE.Mesh(spikeGeo, goldMat);
        spike.position.set(Math.cos(angle) * 0.23, 0.11, Math.sin(angle) * 0.23);
        hatGroup.add(spike);

        // Gem on each spike tip
        const gemGeo = new THREE.SphereGeometry(0.02, 6, 6);
        const gemMat = new THREE.MeshBasicMaterial({ color: i % 2 === 0 ? 0xff0044 : 0x00d2ff });
        const gem = new THREE.Mesh(gemGeo, gemMat);
        gem.position.set(Math.cos(angle) * 0.23, 0.18, Math.sin(angle) * 0.23);
        hatGroup.add(gem);
      }
    } else if (hatId === 'straw_hat') {
      // Straw Hat 👒
      const strawMat = new THREE.MeshStandardMaterial({
        color: 0xe6b87d,
        roughness: 0.8,
        metalness: 0.05,
      });
      const ribbonMat = new THREE.MeshStandardMaterial({
        color: 0xd63031,
        roughness: 0.4,
      });

      // Wide brim
      const brimGeo = new THREE.CylinderGeometry(0.48, 0.50, 0.03, 20);
      const brim = new THREE.Mesh(brimGeo, strawMat);
      hatGroup.add(brim);

      // Crown dome
      const domeGeo = new THREE.CylinderGeometry(0.22, 0.24, 0.15, 16);
      const dome = new THREE.Mesh(domeGeo, strawMat);
      dome.position.y = 0.08;
      hatGroup.add(dome);

      // Red ribbon around dome
      const ribbonGeo = new THREE.CylinderGeometry(0.242, 0.242, 0.04, 16, 1, true);
      const ribbon = new THREE.Mesh(ribbonGeo, ribbonMat);
      ribbon.position.y = 0.04;
      hatGroup.add(ribbon);
    } else if (hatId === 'cap') {
      // Sporty Cap 🧢
      const capMat = new THREE.MeshStandardMaterial({ color: 0x0984e3, roughness: 0.5 });
      const domeGeo = new THREE.SphereGeometry(0.25, 12, 12, 0, Math.PI * 2, 0, Math.PI * 0.5);
      const dome = new THREE.Mesh(domeGeo, capMat);
      hatGroup.add(dome);

      // Visor bill
      const billGeo = new THREE.BoxGeometry(0.3, 0.02, 0.22);
      const bill = new THREE.Mesh(billGeo, capMat);
      bill.position.set(0, 0.02, 0.22);
      bill.rotation.x = -0.15;
      hatGroup.add(bill);
    } else if (hatId === 'wizard_hat') {
      // Wizard Hat 🎩
      const wizMat = new THREE.MeshStandardMaterial({ color: 0x2d3436, roughness: 0.6 });
      const goldRingMat = new THREE.MeshStandardMaterial({ color: 0xffd700, metalness: 0.7 });

      const brimGeo = new THREE.CylinderGeometry(0.46, 0.48, 0.03, 18);
      const brim = new THREE.Mesh(brimGeo, wizMat);
      hatGroup.add(brim);

      const coneGeo = new THREE.ConeGeometry(0.22, 0.45, 14);
      const cone = new THREE.Mesh(coneGeo, wizMat);
      cone.position.set(0, 0.23, -0.05);
      cone.rotation.x = -0.12;
      hatGroup.add(cone);

      const bandGeo = new THREE.CylinderGeometry(0.225, 0.225, 0.04, 16, 1, true);
      const band = new THREE.Mesh(bandGeo, goldRingMat);
      band.position.y = 0.04;
      hatGroup.add(band);
    } else if (hatId === 'santa_hat') {
      // Santa Hat 🎅
      const redMat = new THREE.MeshStandardMaterial({ color: 0xd63031, roughness: 0.7 });
      const whiteMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.9 });

      // White fluffy rim
      const rimGeo = new THREE.TorusGeometry(0.24, 0.05, 8, 20);
      rimGeo.rotateX(Math.PI / 2);
      const rim = new THREE.Mesh(rimGeo, whiteMat);
      hatGroup.add(rim);

      // Red curved cone
      const coneGeo = new THREE.ConeGeometry(0.23, 0.38, 12);
      const cone = new THREE.Mesh(coneGeo, redMat);
      cone.position.set(0, 0.19, -0.06);
      cone.rotation.x = -0.25;
      hatGroup.add(cone);

      // White pom-pom
      const pomGeo = new THREE.SphereGeometry(0.06, 8, 8);
      const pom = new THREE.Mesh(pomGeo, whiteMat);
      pom.position.set(0, 0.32, -0.16);
      hatGroup.add(pom);
    } else if (hatId === 'cowboy_hat') {
      // Cowboy Hat 🤠
      const leatherMat = new THREE.MeshStandardMaterial({ color: 0x5c3a1e, roughness: 0.7 });
      const brimGeo = new THREE.CylinderGeometry(0.44, 0.46, 0.03, 18);
      const brim = new THREE.Mesh(brimGeo, leatherMat);
      brim.scale.set(1.1, 1, 1.25);
      hatGroup.add(brim);

      const topGeo = new THREE.CylinderGeometry(0.18, 0.22, 0.18, 14);
      const top = new THREE.Mesh(topGeo, leatherMat);
      top.position.y = 0.09;
      hatGroup.add(top);
    }

    // Dynamic Hat Placement:
    let attachX = 0;
    let attachY = headY;
    let attachZ = headZ;

    if (isWomen) {
      // Exact vertex-analyzed head crown position for CharWomen.glb:
      // Head top Y = 2.27, Head center X = 0.04, Head center Z = 0.24
      attachX = 0.04;
      attachY = 2.18; // Sits snugly right on the crown of the hood
      attachZ = 0.24;
      hatGroup.scale.set(0.68, 0.68, 0.68);
    } else if (player.modelType === 'char_boy') {
      // CharBoy has rigged mixamorig:Head bone
      if (player.headBone) {
        hatGroup.scale.set(0.75, 0.75, 0.75);
        hatGroup.position.set(0, 0.16, 0.02);
        player.headBone.add(hatGroup);
        player.hatMesh = hatGroup;
        return;
      }
      attachX = 0;
      attachY = 1.95;
      attachZ = 0;
      hatGroup.scale.set(0.75, 0.75, 0.75);
    } else {
      // Default Acorn Character
      attachX = 0;
      attachY = 1.62;
      attachZ = 0;
    }

    hatGroup.position.set(attachX, attachY, attachZ);
    player.mesh.add(hatGroup);
    player.hatMesh = hatGroup;
  }
}

