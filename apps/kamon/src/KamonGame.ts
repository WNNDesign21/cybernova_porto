import * as THREE from 'three';
import { UserProfile, Player, NetworkPacket } from './types';
import { buildWorld, WorldEnvironment } from './world/Environment';
import { AvatarFactory } from './entities/AvatarFactory';
import { RemotePlayerManager } from './entities/RemotePlayer';
import { NetworkManager } from './net/NetworkManager';
import { InputManager } from './core/InputManager';
import { GameLoop } from './core/GameLoop';
import { UIManager } from './ui/UIManager';
import { ParsedMovePacket } from './net/Protocol';
import { ShopUI } from './ui/ShopUI';
import { PetManager } from './entities/PetManager';

export class KamonGame {
  private user: UserProfile;
  private isMobile: boolean;
  private scene: THREE.Scene;
  private camera: THREE.PerspectiveCamera;
  private renderer: THREE.WebGLRenderer;
  private currentLookTarget = new THREE.Vector3(0, 1.3, 0);

  // Subsystems
  private env: WorldEnvironment;
  private avatarFactory: AvatarFactory;
  private network: NetworkManager;
  private input: InputManager;
  private ui: UIManager;
  private loop: GameLoop;
  private petManager: PetManager;

  // Players
  private localPlayer: Player;
  private remotePlayers = new Map<string, Player>();

  // Camera & Movement state
  private cameraYaw = Math.PI;
  private targetYaw = Math.PI;
  private cameraPitch = 0.42;
  private targetPitch = 0.42;
  private camDist = 6.2;
  private targetCamDist = 6.2;

  // Reusable static vectors for Zero-Allocation loop
  private static _scratchCamFwd = new THREE.Vector3();
  private static _scratchCamRight = new THREE.Vector3();
  private static _scratchMoveDir = new THREE.Vector3();
  private static _scratchTargetCamPos = new THREE.Vector3();
  private static _scratchRawLookTarget = new THREE.Vector3();

  // Physics constants
  private readonly moveSpeed = 4.2;
  private readonly gravity = 22;
  private readonly islandRadius = 35.5;

  // Network sync throttles
  private lastSendTime = 0;
  private lastWasMoving = false;
  private lastSentPos = new THREE.Vector3();
  private lastSentRot = 0;
  private pingStartTime = 0;

  // Sit & Bench mechanics
  private nearbyBench: WorldEnvironment['benchZones'][0] | null = null;
  private sitPromptBtn = document.getElementById('sit-prompt');

  constructor(user: UserProfile) {
    this.user = user;
    this.isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) || window.innerWidth < 800;

    // 1. Scene & Camera Setup
    const container = document.getElementById('canvas-container')!;
    this.scene = new THREE.Scene();
    this.scene.background = new THREE.Color(0x0e131f);
    this.scene.fog = new THREE.FogExp2(0x0e131f, 0.035);

    this.camera = new THREE.PerspectiveCamera(55, window.innerWidth / window.innerHeight, 0.1, 80);
    this.renderer = new THREE.WebGLRenderer({
      antialias: !this.isMobile,
      powerPreference: 'high-performance',
      precision: this.isMobile ? 'mediump' : 'highp',
    });
    this.renderer.setSize(window.innerWidth, window.innerHeight);
    this.renderer.setPixelRatio(this.isMobile ? Math.min(window.devicePixelRatio, 1.2) : Math.min(window.devicePixelRatio, 1.5));

    if (!this.isMobile) {
      this.renderer.shadowMap.enabled = true;
      this.renderer.shadowMap.type = THREE.BasicShadowMap;
    } else {
      this.renderer.shadowMap.enabled = false;
    }
    container.appendChild(this.renderer.domElement);

    // 2. Subsystems Initialization
    this.ui = new UIManager(this.camera);
    this.env = buildWorld(this.scene, this.isMobile);
    this.avatarFactory = new AvatarFactory(this.scene, this.isMobile);
    this.petManager = new PetManager(this.scene, this.camera);

    // Setup Lighting
    const ambientLight = new THREE.AmbientLight(0xdbe4ff, 0.9);
    this.scene.add(ambientLight);
    const moonLight = new THREE.DirectionalLight(0xffb26b, 1.2);
    moonLight.position.set(12, 18, 10);
    if (!this.isMobile) {
      moonLight.castShadow = true;
      moonLight.shadow.mapSize.width = 2048;
      moonLight.shadow.mapSize.height = 2048;
      moonLight.shadow.camera.near = 0.5;
      moonLight.shadow.camera.far = 120;
      moonLight.shadow.camera.left = -45;
      moonLight.shadow.camera.right = 45;
      moonLight.shadow.camera.top = 45;
      moonLight.shadow.camera.bottom = -45;
      moonLight.shadow.bias = -0.0005;
    } else {
      moonLight.castShadow = true;
      moonLight.shadow.mapSize.width = 512;
      moonLight.shadow.mapSize.height = 512;
      moonLight.shadow.camera.near = 0.5;
      moonLight.shadow.camera.far = 120;
      moonLight.shadow.camera.left = -45;
      moonLight.shadow.camera.right = 45;
      moonLight.shadow.camera.top = 45;
      moonLight.shadow.camera.bottom = -45;
    }
    this.scene.add(moonLight);

    // 3. Local Player Spawn
    this.localPlayer = this.avatarFactory.createAvatar(this.user.id, this.user.username, this.user.color, this.user.activeAvatar || 'default');
    this.localPlayer.position.set(0, 0, 4);
    this.localPlayer.targetPosition.set(0, 0, 4);
    this.updateLocalPlayerNametag();

    // Attach 3D Hat Mesh to head
    if (this.user.activeHat && this.user.activeHat !== 'none') {
      this.avatarFactory.setAvatarHat(this.localPlayer, this.user.activeHat);
    }

    // Spawn Pet if player has activePet
    if (this.user.activePet && this.user.activePet !== 'none') {
      this.petManager.setPlayerPet(this.user.id, this.user.username, this.user.activePet, this.localPlayer.position);
    }

    // Init Shop & Inventory System
    new ShopUI(this.user, (updatedUser) => {
      this.user = updatedUser;
      this.updateLocalPlayerNametag();

      // Update Avatar 3D Model Body
      this.avatarFactory.setAvatarModel(this.localPlayer, this.user.activeAvatar || 'default');

      // Update 3D Hat Mesh on character
      this.avatarFactory.setAvatarHat(this.localPlayer, this.user.activeHat || 'none');

      if (this.user.activePet && this.user.activePet !== 'none') {
        this.petManager.setPlayerPet(this.user.id, this.user.username, this.user.activePet, this.localPlayer.position);
      } else {
        this.petManager.removePlayerPet(this.user.id);
      }
    });

    // 4. Input Manager
    this.input = new InputManager({
      onJump: () => {
        if (this.localPlayer.isGrounded) {
          this.localPlayer.velocity.y = 8.5;
          this.localPlayer.isGrounded = false;
        }
      },
      onSitToggle: () => {
        if (this.localPlayer.currentAction === 'sit') {
          this.standUp();
        } else if (this.nearbyBench) {
          this.sitDownOnBench(this.nearbyBench);
        }
      },
      onPointerLockToggle: () => this.togglePointerLock(),
      onCameraDelta: (dyaw, dpitch) => {
        this.targetYaw += dyaw;
        this.targetPitch = Math.max(0.12, Math.min(1.15, this.targetPitch + dpitch));
      },
      onCameraZoom: (ddist) => {
        this.targetCamDist = Math.max(3.2, Math.min(14.0, this.targetCamDist + ddist));
      },
    }, this.renderer.domElement);

    // 5. Network Manager
    this.network = new NetworkManager(this.user, {
      onBinaryMove: (data) => this.handleRemoteBinaryMove(data),
      onJsonPacket: (pkt) => this.handleJsonPacket(pkt),
      onOpen: () => {
        this.ui.updateOnlineBadge(this.remotePlayers.size + 1);
        this.network.sendBinaryMove(
          this.localPlayer.position.x,
          this.localPlayer.position.y,
          this.localPlayer.position.z,
          this.localPlayer.rotation,
          0, 0, 0, false, this.localPlayer.currentAction
        );
      },
    });
    this.network.connect();

    // 6. GameLoop with fixed timestep accumulator
    this.loop = new GameLoop({
      update: (dt) => this.fixedUpdate(dt),
      render: (alpha, dt) => this.render(alpha, dt),
    }, 60);

    // Setup Window Events & UI Bindings
    this.setupWindowEvents();
    this.setupInteractionHandlers();
    this.startNetworkPingTimer();

    // Start Loop
    this.loop.start();
  }

  private fixedUpdate(dt: number): void {
    // 1. Gravity & Ground Check
    if (this.localPlayer.currentAction !== 'sit') {
      if (!this.localPlayer.isGrounded) {
        this.localPlayer.velocity.y -= this.gravity * dt;
        this.localPlayer.position.y += this.localPlayer.velocity.y * dt;
      }
    }

    const distFromCenter = Math.hypot(this.localPlayer.position.x, this.localPlayer.position.z);
    if (distFromCenter <= this.islandRadius && this.localPlayer.currentAction !== 'sit') {
      if (this.localPlayer.position.y <= 0) {
        this.localPlayer.position.y = 0;
        this.localPlayer.velocity.y = 0;
        this.localPlayer.isGrounded = true;
      }
    } else if (distFromCenter > this.islandRadius) {
      this.localPlayer.isGrounded = false;
    }

    // Respawn if fell
    if (this.localPlayer.position.y < -15) {
      this.localPlayer.position.set(0, 2, 4);
      this.localPlayer.velocity.set(0, 0, 0);
      this.localPlayer.isGrounded = false; // Allow gravity to settle character onto surface
      this.standUp();
    }

    // 2. Horizontal Movement (Smoothly aligned with Camera Yaw - Zero-Allocation)
    const forward = (this.input.inputs.forward ? 1 : 0) - (this.input.inputs.backward ? 1 : 0);
    const right = (this.input.inputs.right ? 1 : 0) - (this.input.inputs.left ? 1 : 0);

    KamonGame._scratchMoveDir.set(0, 0, 0);
    if (forward !== 0 || right !== 0) {
      KamonGame._scratchCamFwd.set(-Math.sin(this.cameraYaw), 0, -Math.cos(this.cameraYaw));
      KamonGame._scratchCamRight.set(Math.cos(this.cameraYaw), 0, -Math.sin(this.cameraYaw));
      KamonGame._scratchMoveDir.addScaledVector(KamonGame._scratchCamFwd, forward);
      KamonGame._scratchMoveDir.addScaledVector(KamonGame._scratchCamRight, right);
      KamonGame._scratchMoveDir.normalize();

      const targetRot = Math.atan2(KamonGame._scratchMoveDir.x, KamonGame._scratchMoveDir.z);
      let diff = targetRot - this.localPlayer.rotation;
      while (diff < -Math.PI) diff += Math.PI * 2;
      while (diff > Math.PI) diff -= Math.PI * 2;
      const rotFactor = 1.0 - Math.exp(-15.0 * dt);
      this.localPlayer.rotation += diff * rotFactor;

      this.localPlayer.position.addScaledVector(KamonGame._scratchMoveDir, this.moveSpeed * dt);
      this.localPlayer.velocity.x = KamonGame._scratchMoveDir.x * this.moveSpeed;
      this.localPlayer.velocity.z = KamonGame._scratchMoveDir.z * this.moveSpeed;

      this.localPlayer.walkCycle += dt * 14;
      this.localPlayer.bodyMesh.rotation.z = Math.sin(this.localPlayer.walkCycle) * 0.12;
      this.localPlayer.bodyMesh.position.y = 0.9 + Math.abs(Math.sin(this.localPlayer.walkCycle)) * 0.15;

      if (!this.localPlayer.isGrounded) {
        this.avatarFactory.switchAnimation(this.localPlayer, 'jump');
      } else {
        this.avatarFactory.switchAnimation(this.localPlayer, 'walk');
      }
    } else {
      this.localPlayer.velocity.x = 0;
      this.localPlayer.velocity.z = 0;
      this.localPlayer.bodyMesh.rotation.z *= 0.8;
      this.localPlayer.bodyMesh.position.y = 0.9 + Math.sin(performance.now() * 0.0035) * 0.04;

      if (!this.localPlayer.isGrounded) {
        this.avatarFactory.switchAnimation(this.localPlayer, 'jump');
      } else {
        this.avatarFactory.switchAnimation(this.localPlayer, 'idle');
      }
    }

    // 3. Bench Proximity Detection
    this.checkBenchProximity();

    // 4. Network Send Throttle (20Hz moving / 2Hz stationary)
    this.syncNetworkPosition();
  }

  private render(_alpha: number, dt: number): void {
    const time = performance.now() * 0.001;

    // Campfire Flicker
    this.env.fireLight.intensity = 2.4 + Math.sin(time * 12) * 0.4 + Math.cos(time * 19) * 0.3;
    this.env.fireMesh.scale.y = 1.0 + Math.sin(time * 15) * 0.15;

    // Camera Orbit Damping (Exponential smoothing)
    const angleDampFactor = 1.0 - Math.exp(-22.0 * dt);
    this.cameraYaw += (this.targetYaw - this.cameraYaw) * angleDampFactor;
    this.cameraPitch += (this.targetPitch - this.cameraPitch) * angleDampFactor;
    this.camDist += (this.targetCamDist - this.camDist) * angleDampFactor;

    // Update Local Player AnimationMixer
    if (this.localPlayer.mixer) {
      this.localPlayer.mixer.update(dt);
    }

    // Procedural Sitting / Emote check
    if (this.localPlayer.currentAction !== 'idle') {
      this.applyPlayerActionAnimation(this.localPlayer, time);
    } else if (this.localPlayer.customModel) {
      this.localPlayer.customModel.rotation.set(0, 0, 0);
      this.localPlayer.customModel.position.set(0, 0, 0);
    }

    this.localPlayer.mesh.position.copy(this.localPlayer.position);
    this.localPlayer.mesh.rotation.y = this.localPlayer.rotation;

    // Update Local Pet Companion Position & Behavior
    const isLocalMoving = this.input.inputs.forward || this.input.inputs.backward || this.input.inputs.left || this.input.inputs.right;
    this.petManager.update(this.user.id, this.localPlayer.position, this.localPlayer.rotation, isLocalMoving, dt);

    // Update Remote Players via RemotePlayerManager (Adaptive Jitter & Exponential Damping)
    const nowMs = performance.now();
    this.remotePlayers.forEach((remote) => {
      const isMoving = RemotePlayerManager.update(remote, dt, nowMs);

      if (isMoving) {
        if (remote.currentAction === 'sit' || remote.currentAction === 'sleep') {
          remote.currentAction = 'idle';
        }
        this.avatarFactory.switchAnimation(remote, 'walk');
      } else {
        this.avatarFactory.switchAnimation(remote, 'idle');
      }

      if (remote.mixer) remote.mixer.update(dt);

      if (!isMoving && remote.currentAction && remote.currentAction !== 'idle') {
        this.applyPlayerActionAnimation(remote, time);
      } else {
        remote.bodyMesh.position.y = 0.9 + Math.sin(time * 3.5 + Number(remote.id.charCodeAt(remote.id.length - 1))) * 0.04;
        remote.bodyMesh.rotation.z *= 0.8;
        remote.bodyMesh.rotation.x = 0;
        remote.bodyMesh.scale.set(1, 1, 1);
        remote.eyeGroup.position.y = 0;
        if (remote.customModel) {
          remote.customModel.rotation.set(0, 0, 0);
          remote.customModel.position.set(0, 0, 0);
        }
      }

      this.ui.updateScreenPositions(remote);
    });

    // Update Local Player Screen Positions (Nametag & Bubble)
    this.ui.updateScreenPositions(this.localPlayer);

    // Camera Follow with Smoothed LookTarget (Zero-Allocation)
    const eyeHeight = (this.localPlayer.height || 1.9) * 0.85;
    KamonGame._scratchTargetCamPos.set(
      this.localPlayer.position.x + Math.sin(this.cameraYaw) * this.camDist * Math.cos(this.cameraPitch),
      this.localPlayer.position.y + eyeHeight + Math.sin(this.cameraPitch) * this.camDist,
      this.localPlayer.position.z + Math.cos(this.cameraYaw) * this.camDist * Math.cos(this.cameraPitch)
    );
    const camLerpFactor = 1.0 - Math.exp(-14.0 * dt);
    this.camera.position.lerp(KamonGame._scratchTargetCamPos, camLerpFactor);

    KamonGame._scratchRawLookTarget.set(this.localPlayer.position.x, this.localPlayer.position.y + eyeHeight * 0.7, this.localPlayer.position.z);
    this.currentLookTarget.lerp(KamonGame._scratchRawLookTarget, camLerpFactor);
    this.camera.lookAt(this.currentLookTarget);

    this.ui.updateScreenPositions(this.localPlayer);
    this.renderer.render(this.scene, this.camera);
  }

  private syncNetworkPosition(): void {
    if (!this.network.isConnected()) return;

    const now = performance.now();
    const isMoving = this.input.inputs.forward || this.input.inputs.backward || this.input.inputs.left || this.input.inputs.right || !this.localPlayer.isGrounded;
    const intervalNeeded = isMoving || this.lastWasMoving ? 50 : 500;

    const distChanged = this.lastSentPos.distanceTo(this.localPlayer.position) > 0.01;
    const rotChanged = Math.abs(this.lastSentRot - this.localPlayer.rotation) > 0.02;

    if ((now - this.lastSendTime >= intervalNeeded) && (isMoving || this.lastWasMoving || distChanged || rotChanged)) {
      this.lastSendTime = now;
      this.lastWasMoving = isMoving;
      this.lastSentPos.copy(this.localPlayer.position);
      this.lastSentRot = this.localPlayer.rotation;

      this.network.sendBinaryMove(
        this.localPlayer.position.x,
        this.localPlayer.position.y,
        this.localPlayer.position.z,
        this.localPlayer.rotation,
        isMoving ? this.localPlayer.velocity.x : 0,
        this.localPlayer.velocity.y,
        isMoving ? this.localPlayer.velocity.z : 0,
        isMoving,
        this.localPlayer.currentAction
      );
    }
  }

  private handleRemoteBinaryMove(data: ParsedMovePacket): void {
    let remote = this.remotePlayers.get(data.playerId);
    if (!remote) {
      remote = this.avatarFactory.createAvatar(data.playerId, 'Kawan', 0x4a90e2);
      remote.position.set(data.x, data.y, data.z);
      remote.targetPosition.set(data.x, data.y, data.z);
      remote.prevRenderPos.set(data.x, data.y, data.z);
      this.remotePlayers.set(data.playerId, remote);
      this.ui.updateOnlineBadge(this.remotePlayers.size + 1);
    }

    RemotePlayerManager.onPacketReceived(
      remote,
      data.x, data.y, data.z, data.rot,
      data.vx, data.vy, data.vz,
      data.action,
      performance.now()
    );
  }

  private handleJsonPacket(packet: NetworkPacket): void {
    if (packet.type === 'init' && packet.players) {
      const activeIds = new Set<string>();
      packet.players.forEach((p) => {
        if (p.id === this.user.id) return;
        activeIds.add(p.id);
        let remote = this.remotePlayers.get(p.id);
        if (!remote) {
          remote = this.avatarFactory.createAvatar(p.id, p.name || 'Tamu', p.color || 0x4a90e2);
          remote.position.set(p.x, p.y, p.z);
          remote.targetPosition.set(p.x, p.y, p.z);
          remote.rotation = p.rot;
          remote.targetRotation = p.rot;
          remote.mesh.position.copy(remote.position);
          this.remotePlayers.set(p.id, remote);
        } else {
          remote.targetPosition.set(p.x, p.y, p.z);
          remote.targetRotation = p.rot;
        }
        if (p.action) remote.currentAction = p.action;
      });
      // Remove stale
      this.remotePlayers.forEach((p, id) => {
        if (!activeIds.has(id)) {
          if (p.bubbleElement) p.bubbleElement.remove();
          if (p.nameTagElement) p.nameTagElement.remove();
          this.scene.remove(p.mesh);
          this.remotePlayers.delete(id);
        }
      });
      this.ui.updateOnlineBadge(this.remotePlayers.size + 1);
    } else if (packet.type === 'join' && packet.player && packet.player.id !== this.user.id) {
      const p = packet.player;
      let remote = this.remotePlayers.get(p.id);
      if (!remote) {
        remote = this.avatarFactory.createAvatar(p.id, p.name || 'Tamu', p.color || 0x4a90e2);
        remote.position.set(p.x, p.y, p.z);
        remote.targetPosition.set(p.x, p.y, p.z);
        this.remotePlayers.set(p.id, remote);
        this.ui.showSpeechBubble(remote, 'Baru saja bergabung! 👋');
        this.ui.updateOnlineBadge(this.remotePlayers.size + 1);
      }
    } else if (packet.type === 'leave' && packet.player) {
      const remote = this.remotePlayers.get(packet.player.id);
      if (remote) {
        if (remote.bubbleElement) remote.bubbleElement.remove();
        if (remote.nameTagElement) remote.nameTagElement.remove();
        this.scene.remove(remote.mesh);
        this.remotePlayers.delete(packet.player.id);
        this.ui.updateOnlineBadge(this.remotePlayers.size + 1);
      }
    } else if (packet.type === 'chat' && packet.chat) {
      const target = packet.chat.playerId === this.user.id ? this.localPlayer : this.remotePlayers.get(packet.chat.playerId);
      if (target) this.ui.showSpeechBubble(target, packet.chat.message);
    } else if (packet.type === 'emote' && packet.emote) {
      const target = packet.emote.playerId === this.user.id ? this.localPlayer : this.remotePlayers.get(packet.emote.playerId);
      if (target) {
        target.currentAction = packet.emote.action;
        if (packet.emote.action === 'dance') this.ui.showSpeechBubble(target, '🕺 Joget santai!');
        else if (packet.emote.action === 'wave') this.ui.showSpeechBubble(target, '👋 Hai semuanya!');
        else if (packet.emote.action === 'clap') this.ui.showSpeechBubble(target, '👏 Hebat!');
        else if (packet.emote.action === 'sleep') this.ui.showSpeechBubble(target, '😴 Zzz... Istirahat');
      }
    } else if (packet.type === 'typing' && packet.chat) {
      if (packet.chat.playerId === this.user.id) return;
      const typingEl = document.getElementById('typing-indicator');
      if (typingEl) {
        typingEl.textContent = `✍️ ${packet.chat.message} sedang mengetik...`;
        typingEl.style.opacity = '1';
        clearTimeout((typingEl as any)._timer);
        (typingEl as any)._timer = setTimeout(() => { typingEl.style.opacity = '0'; }, 2500);
      }
    } else if ((packet as any).type === 'pong') {
      const clientTime = (packet as any).time;
      const ms = clientTime ? Math.max(1, Math.round(performance.now() - clientTime)) : Math.round(performance.now() - this.pingStartTime);
      this.ui.updatePingUI(ms);
    }
  }

  private checkBenchProximity(): void {
    this.nearbyBench = null;
    let minBenchDist = 999;
    for (const b of this.env.benchZones) {
      const d = Math.hypot(this.localPlayer.position.x - b.x, this.localPlayer.position.z - b.z);
      if (d < minBenchDist) {
        minBenchDist = d;
        if (d < 2.0) this.nearbyBench = b;
      }
    }

    if (this.sitPromptBtn) {
      if (this.localPlayer.currentAction === 'sit') {
        this.sitPromptBtn.style.display = 'block';
        this.sitPromptBtn.textContent = '🚶 Berdiri (W / Spasi)';
      } else if (this.nearbyBench) {
        this.sitPromptBtn.style.display = 'block';
        this.sitPromptBtn.textContent = '🪑 Duduk Santai (E)';
      } else {
        this.sitPromptBtn.style.display = 'none';
      }
    }
  }

  private standUp(): void {
    if (this.localPlayer.currentAction === 'sit') {
      this.localPlayer.currentAction = 'idle';
      this.localPlayer.bodyMesh.position.y = 0.9;
      this.localPlayer.bodyMesh.rotation.x = 0;
      this.localPlayer.bodyMesh.rotation.z = 0;
      this.avatarFactory.switchAnimation(this.localPlayer, 'idle');
      if (this.sitPromptBtn) this.sitPromptBtn.textContent = '🪑 Duduk Santai (E)';
      this.network.sendJson({ type: 'emote', emote: { playerId: this.user.id, action: 'idle' } });
    }
  }

  private sitDownOnBench(bench: WorldEnvironment['benchZones'][0]): void {
    this.localPlayer.currentAction = 'sit';
    this.localPlayer.position.set(bench.x, bench.seatY, bench.z);
    this.localPlayer.rotation = bench.rot;
    this.localPlayer.velocity.set(0, 0, 0);
    this.localPlayer.isGrounded = true;
    this.avatarFactory.switchAnimation(this.localPlayer, 'sit');
    if (this.sitPromptBtn) this.sitPromptBtn.textContent = '🚶 Berdiri (W/Spasi)';
    this.network.sendJson({ type: 'emote', emote: { playerId: this.user.id, action: 'sit' } });
  }

  private togglePointerLock(): void {
    if (document.pointerLockElement) {
      document.exitPointerLock();
    } else {
      const lockTarget = this.renderer.domElement || document.body;
      lockTarget.requestPointerLock?.();
    }
  }

  private startNetworkPingTimer(): void {
    setInterval(() => {
      if (this.network.isConnected()) {
        this.pingStartTime = performance.now();
        this.network.sendJson({ type: 'ping', time: this.pingStartTime });
      }
    }, 3000);
  }

  private setupWindowEvents(): void {
    window.addEventListener('resize', () => {
      this.camera.aspect = window.innerWidth / window.innerHeight;
      this.camera.updateProjectionMatrix();
      this.renderer.setSize(window.innerWidth, window.innerHeight);
    });

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden && !this.network.isConnected()) {
        this.network.connect();
      }
    });
  }

  private setupInteractionHandlers(): void {
    // Chat input
    const chatInput = document.getElementById('chat-input') as HTMLInputElement;
    const chatBtn = document.getElementById('chat-btn');
    const sendChat = () => {
      const text = chatInput?.value.trim();
      if (!text) return;
      this.network.sendJson({ type: 'chat', chat: { playerId: this.user.id, message: text } });
      this.ui.showSpeechBubble(this.localPlayer, text);
      if (chatInput) {
        chatInput.value = '';
        chatInput.blur();
      }
      if (this.localPlayer.isGrounded) {
        this.localPlayer.velocity.y = 5.0;
        this.localPlayer.isGrounded = false;
      }
    };

    chatBtn?.addEventListener('click', sendChat);
    chatInput?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') sendChat();
    });

    // Typing indicator — debounced send
    let typingTimer: number | null = null;
    chatInput?.addEventListener('input', () => {
      if (!this.network.isConnected() || typingTimer) return;
      this.network.sendJson({ type: 'typing', chat: { playerId: this.user.id, message: this.user.username } });
      typingTimer = window.setTimeout(() => { typingTimer = null; }, 2000);
    });

    // Emoji quick-pick
    document.querySelectorAll('.emoji-pick-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const emoji = (btn as HTMLElement).getAttribute('data-emoji') || '';
        if (chatInput) { chatInput.value += emoji; chatInput.focus(); }
      });
    });

    // Floating Emote Menu Toggle (Click & Keyboard Shortcut T)
    const emoteDockToggle = document.getElementById('btn-emote-dock-toggle');
    const emoteDockMenu = document.getElementById('emote-dock-menu');
    const toggleEmoteMenu = () => {
      if (!emoteDockMenu || !emoteDockToggle) return;
      const isOpen = emoteDockMenu.style.display === 'flex';
      emoteDockMenu.style.display = isOpen ? 'none' : 'flex';
      emoteDockToggle.classList.toggle('open', !isOpen);
    };

    emoteDockToggle?.addEventListener('click', (e) => {
      e.stopPropagation();
      toggleEmoteMenu();
    });

    window.addEventListener('keydown', (e) => {
      // Shortcut T to toggle emote wheel if not typing in chat
      if ((e.key === 't' || e.key === 'T') && document.activeElement !== chatInput) {
        toggleEmoteMenu();
      }
    });

    // Close emote menu on outside click
    document.addEventListener('click', (e) => {
      if (emoteDockMenu && emoteDockMenu.style.display === 'flex') {
        const target = e.target as HTMLElement;
        if (!emoteDockMenu.contains(target) && target !== emoteDockToggle) {
          emoteDockMenu.style.display = 'none';
          emoteDockToggle?.classList.remove('open');
        }
      }
    });

    // Emote buttons
    const emoteBtns = document.querySelectorAll('.emote-btn');
    emoteBtns.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const action = (btn as HTMLElement).getAttribute('data-action') || 'idle';
        if (this.localPlayer.currentAction === action) {
          this.localPlayer.currentAction = 'idle';
          btn.classList.remove('active');
          this.network.sendJson({ type: 'emote', emote: { playerId: this.user.id, action: 'idle' } });
        } else {
          emoteBtns.forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          this.localPlayer.currentAction = action;
          this.network.sendJson({ type: 'emote', emote: { playerId: this.user.id, action } });
          if (action === 'dance') this.ui.showSpeechBubble(this.localPlayer, '🕺 Asikkk!');
          else if (action === 'wave') this.ui.showSpeechBubble(this.localPlayer, '👋 Halo semuanya!');
          else if (action === 'clap') this.ui.showSpeechBubble(this.localPlayer, '👏 Mantap!');
          else if (action === 'sleep') this.ui.showSpeechBubble(this.localPlayer, '😴 Zzz... Rehat dulu');
        }
        // Auto close dock menu after choosing action
        if (emoteDockMenu) {
          emoteDockMenu.style.display = 'none';
          emoteDockToggle?.classList.remove('open');
        }
      });
    });

    if (this.sitPromptBtn) {
      this.sitPromptBtn.addEventListener('click', () => {
        if (this.localPlayer.currentAction === 'sit') {
          this.standUp();
        } else if (this.nearbyBench) {
          this.sitDownOnBench(this.nearbyBench);
        }
      });
    }
  }

  private applyPlayerActionAnimation(p: Player, t: number): void {
    if (p.currentAction === 'sit') {
      p.bodyMesh.position.y = 0.55;
      p.bodyMesh.rotation.x = -0.35;
      p.bodyMesh.rotation.z = 0;
      p.eyeGroup.position.y = -0.15;
      if (p.customModel) {
        if (p.animations?.sit) {
          // Model has built-in sitting animation clip, keep orientation natural
          p.customModel.position.set(0, 0, 0);
          p.customModel.rotation.set(0, 0, 0);
        } else {
          p.customModel.position.y = -0.3;
          p.customModel.rotation.x = -0.35;
        }
      }
    } else if (p.currentAction === 'dance') {
      p.bodyMesh.rotation.z = Math.sin(t * 12) * 0.35;
      p.bodyMesh.rotation.x = Math.cos(t * 8) * 0.15;
      p.bodyMesh.position.y = 0.9 + Math.abs(Math.sin(t * 10)) * 0.3;
      p.bodyMesh.scale.set(1.0 + Math.sin(t * 14) * 0.12, 1.0 - Math.sin(t * 14) * 0.12, 1.0);
      p.eyeGroup.position.y = 0;
      if (p.customModel) {
        p.customModel.rotation.z = Math.sin(t * 12) * 0.35;
        p.customModel.position.y = Math.abs(Math.sin(t * 10)) * 0.3;
      }
    } else if (p.currentAction === 'wave') {
      p.bodyMesh.rotation.z = Math.sin(t * 10) * 0.2;
      p.bodyMesh.rotation.x = 0;
      p.bodyMesh.position.y = 0.9 + Math.abs(Math.sin(t * 6)) * 0.1;
      p.bodyMesh.scale.set(1, 1, 1);
      p.eyeGroup.position.y = 0;
      if (p.customModel) {
        p.customModel.rotation.z = Math.sin(t * 10) * 0.2;
      }
    } else if (p.currentAction === 'clap') {
      p.bodyMesh.rotation.x = Math.sin(t * 14) * 0.15;
      p.bodyMesh.rotation.z = 0;
      p.bodyMesh.position.y = 0.9 + Math.abs(Math.sin(t * 14)) * 0.15;
      p.bodyMesh.scale.set(1.0 + Math.sin(t * 20) * 0.1, 1.0, 1.0);
      p.eyeGroup.position.y = 0;
    } else if (p.currentAction === 'sleep') {
      p.bodyMesh.rotation.x = 0;
      p.bodyMesh.rotation.z = Math.PI / 2;
      p.bodyMesh.position.y = 0.35;
      p.bodyMesh.scale.set(1, 1, 1);
      p.eyeGroup.position.y = -0.25;
      if (p.customModel) {
        p.customModel.rotation.z = Math.PI / 2;
        p.customModel.position.y = -0.5;
      }
    }
  }

  private updateLocalPlayerNametag(): void {
    if (!this.localPlayer?.nameTagElement) return;

    const hatEmojiMap: Record<string, string> = {
      straw_hat: '👒',
      crown: '👑',
      cap: '🧢',
      wizard_hat: '🎩',
      santa_hat: '🎅',
      cowboy_hat: '🤠',
    };

    const titleMap: Record<string, string> = {
      title_sultan: '⭐ Sultan',
      title_pantai: '🌴 Warga Pantai',
      title_veteran: '🔥 Veteran',
      title_santai: '😎 Santai Abis',
    };

    const hatEmoji = this.user.activeHat && this.user.activeHat !== 'none' ? (hatEmojiMap[this.user.activeHat] || '') : '';
    const titleText = this.user.activeTitle && this.user.activeTitle !== 'none' ? (titleMap[this.user.activeTitle] || '') : '';

    let tagStr = '';
    if (hatEmoji) tagStr += `${hatEmoji} `;
    if (titleText) tagStr += `[${titleText}] `;
    tagStr += `${this.user.username} #${this.user.id}`;

    this.localPlayer.nameTagElement.textContent = tagStr;

    // Special badge border & color styling (Clean matte look, no neon glow)
    if (this.user.activeTitle === 'title_sultan') {
      this.localPlayer.nameTagElement.style.border = '1px solid #ffd700';
      this.localPlayer.nameTagElement.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.4)';
    } else if (this.user.activeTitle === 'title_veteran') {
      this.localPlayer.nameTagElement.style.border = '1px solid #ff5722';
      this.localPlayer.nameTagElement.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.4)';
    } else if (this.user.activeTitle === 'title_pantai') {
      this.localPlayer.nameTagElement.style.border = '1px solid #2ecc71';
      this.localPlayer.nameTagElement.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.4)';
    } else {
      this.localPlayer.nameTagElement.style.border = '1px solid rgba(255, 255, 255, 0.15)';
      this.localPlayer.nameTagElement.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.3)';
    }
  }
}

