import * as THREE from 'three';

export interface InputState {
  forward: boolean;
  backward: boolean;
  left: boolean;
  right: boolean;
  jump: boolean;
}

export interface PositionSnapshot {
  time: number;
  x: number;
  y: number;
  z: number;
  rot: number;
  vx: number;
  vy: number;
  vz: number;
}

export interface Player {
  id: string;
  name: string;
  color: number;
  mesh: THREE.Group;
  bodyMesh: THREE.Mesh;
  eyeGroup: THREE.Group;
  customModel?: THREE.Group;
  hatMesh?: THREE.Group;
  headBone?: THREE.Object3D;
  activeHat?: string;
  modelType?: string;
  height?: number;
  mixer?: THREE.AnimationMixer;
  animations?: {
    idle?: THREE.AnimationAction;
    walk?: THREE.AnimationAction;
    run?: THREE.AnimationAction;
    jump?: THREE.AnimationAction;
    sit?: THREE.AnimationAction;
    [key: string]: THREE.AnimationAction | undefined;
  };
  currentAnim?: string;
  position: THREE.Vector3;
  targetPosition: THREE.Vector3;
  velocity: THREE.Vector3;
  remoteVelocity: THREE.Vector3;
  lastPacketTime: number;
  snapshotBuffer: PositionSnapshot[];
  rotation: number;
  targetRotation: number;
  isGrounded: boolean;
  walkCycle: number;
  currentAction: string;
  jitter: number;
  prevRenderPos: THREE.Vector3;
  speechTimeout?: number;
  bubbleElement?: HTMLDivElement;
  nameTagElement?: HTMLDivElement;
}

export interface NetworkPacket {
  type: 'init' | 'join' | 'leave' | 'sync' | 'chat' | 'move' | 'emote' | 'typing' | 'pong';
  player?: {
    id: string;
    name: string;
    color: number;
    x: number;
    y: number;
    z: number;
    vx?: number;
    vy?: number;
    vz?: number;
    rot: number;
    isMoving: boolean;
    action?: string;
    time?: number;
  };
  players?: Array<{
    id: string;
    name: string;
    color: number;
    x: number;
    y: number;
    z: number;
    vx?: number;
    vy?: number;
    vz?: number;
    rot: number;
    isMoving: boolean;
    action?: string;
    time?: number;
  }>;
  chat?: {
    playerId: string;
    message: string;
  };
  emote?: {
    playerId: string;
    action: string;
  };
}

export interface UserProfile {
  id: string;
  username: string;
  color: number;
  activeHat: string;
  coins: number;
  activeTitle?: string;
  activeTrail?: string;
  activePet?: string;
  activeAvatar?: string; // 'default' or 'char_women'
  bio?: string;
  sessionToken?: string;
}

export interface ShopItem {
  id: string;
  name: string;
  category: 'badge' | 'fashion' | 'pet' | 'avatar' | 'hat' | 'title' | 'trail';
  emoji: string;
  price: number;
  description: string;
  unavailable?: boolean;
}

export interface InventoryItem {
  id: number;
  userId: string;
  itemId: string;
  itemType: string;
  quantity: number;
  name: string;
  emoji: string;
  description: string;
}

