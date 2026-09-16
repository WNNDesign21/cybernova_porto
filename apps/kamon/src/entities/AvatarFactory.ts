import * as THREE from 'three';
import { FBXLoader } from 'three/examples/jsm/loaders/FBXLoader.js';
import * as SkeletonUtils from 'three/examples/jsm/utils/SkeletonUtils.js';
import { Player } from '../types';

export class AvatarFactory {
  private scene: THREE.Scene;
  private isMobile: boolean;
  private fbxLoader = new FBXLoader();
  private loadedBaseModel: THREE.Group | null = null;
  private loadedClips: { idle?: THREE.AnimationClip; walk?: THREE.AnimationClip; jump?: THREE.AnimationClip } = {};
  private onModelLoadedCallbacks: Array<(model: THREE.Group) => void> = [];

  constructor(scene: THREE.Scene, isMobile: boolean) {
    this.scene = scene;
    this.isMobile = isMobile;
    this.loadCharacterAssets();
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

      this.onModelLoadedCallbacks.forEach((cb) => cb(this.loadedBaseModel!));
    }, undefined, (err) => console.log('FBX Walking load info:', err));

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

  public createAvatar(id: string, name: string, hexColor: number): Player {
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

    const shadowGeo = new THREE.CircleGeometry(0.55, 16);
    const shadowMat = new THREE.MeshBasicMaterial({ color: 0x000000, transparent: true, opacity: 0.35 });
    const shadowMesh = new THREE.Mesh(shadowGeo, shadowMat);
    shadowMesh.rotation.x = -Math.PI / 2;
    shadowMesh.position.y = 0.02;
    group.add(shadowMesh);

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
    };

    if (this.loadedBaseModel) {
      this.setupCustomModel(player);
    } else {
      this.onModelLoadedCallbacks.push(() => this.setupCustomModel(player));
    }

    return player;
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

  public switchAnimation(player: Player, animName: 'idle' | 'walk' | 'jump'): void {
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
}
