 import * as THREE from 'three';

export interface PetInstance {
  id: string; // e.g. "pet_kucing" or "pet_anjing"
  name: string;
  emoji: string;
  mesh: THREE.Group;
  tagElement: HTMLDivElement;
  ownerId: string;
  targetPos: THREE.Vector3;
  currentVelocity: THREE.Vector3;
  walkCycle: number;
}

export class PetManager {
  private scene: THREE.Scene;
  private camera: THREE.Camera;
  private pets = new Map<string, PetInstance>(); // key = ownerId
  private static _scratchScreenPos = new THREE.Vector3();

  constructor(scene: THREE.Scene, camera: THREE.Camera) {
    this.scene = scene;
    this.camera = camera;
  }

  /**
   * Spawns or updates a 3D pet companion for a player (local or remote)
   */
  public setPlayerPet(ownerId: string, ownerName: string, petId: string, ownerPos: THREE.Vector3): void {
    if (!petId || petId === 'none') {
      this.removePlayerPet(ownerId);
      return;
    }

    let existing = this.pets.get(ownerId);
    if (existing) {
      if (existing.id === petId) return; // already active
      this.removePlayerPet(ownerId);
    }

    const isCat = petId.includes('kucing');
    const petEmoji = isCat ? '🐱' : '🐶';
    const petLabel = isCat ? 'Kucing Nongkrong' : 'Anjing Loyal';
    const petColor = isCat ? 0xf39c12 : 0x8b5a2b; // Ginger cat / Golden brown dog

    // 1. Build 3D Cute Low-Poly Pet Mesh
    const group = new THREE.Group();

    // Body (chubby cylinder/capsule)
    const bodyGeo = new THREE.CapsuleGeometry(0.22, 0.28, 4, 8);
    bodyGeo.rotateZ(Math.PI / 2);
    const bodyMat = new THREE.MeshStandardMaterial({
      color: petColor,
      roughness: 0.6,
      metalness: 0.1,
    });
    const bodyMesh = new THREE.Mesh(bodyGeo, bodyMat);
    bodyMesh.position.y = 0.22;
    group.add(bodyMesh);

    // Head
    const headGeo = new THREE.SphereGeometry(0.18, 8, 8);
    const headMesh = new THREE.Mesh(headGeo, bodyMat);
    headMesh.position.set(0.22, 0.32, 0);
    group.add(headMesh);

    // Ears
    if (isCat) {
      // Pointy cat ears
      const earGeo = new THREE.ConeGeometry(0.07, 0.12, 4);
      const earMat = new THREE.MeshStandardMaterial({ color: 0xd35400 });
      const leftEar = new THREE.Mesh(earGeo, earMat);
      leftEar.position.set(0.22, 0.48, 0.09);
      leftEar.rotation.x = 0.2;
      const rightEar = leftEar.clone();
      rightEar.position.z = -0.09;
      rightEar.rotation.x = -0.2;
      group.add(leftEar, rightEar);
    } else {
      // Floppy dog ears
      const earGeo = new THREE.BoxGeometry(0.08, 0.14, 0.05);
      const earMat = new THREE.MeshStandardMaterial({ color: 0x5c3a1e });
      const leftEar = new THREE.Mesh(earGeo, earMat);
      leftEar.position.set(0.18, 0.38, 0.14);
      leftEar.rotation.x = 0.3;
      const rightEar = leftEar.clone();
      rightEar.position.z = -0.14;
      rightEar.rotation.x = -0.3;
      group.add(leftEar, rightEar);
    }

    // Eyes
    const eyeGeo = new THREE.SphereGeometry(0.035, 6, 6);
    const eyeMat = new THREE.MeshBasicMaterial({ color: 0x111111 });
    const leftEye = new THREE.Mesh(eyeGeo, eyeMat);
    leftEye.position.set(0.35, 0.34, 0.07);
    const rightEye = leftEye.clone();
    rightEye.position.z = -0.07;
    group.add(leftEye, rightEye);

    // Snout / Nose
    const noseGeo = new THREE.SphereGeometry(0.04, 6, 6);
    const noseMat = new THREE.MeshBasicMaterial({ color: isCat ? 0xff9999 : 0x222222 });
    const nose = new THREE.Mesh(noseGeo, noseMat);
    nose.position.set(0.38, 0.3, 0);
    group.add(nose);

    // Tail (curled / wagging)
    const tailGeo = new THREE.CylinderGeometry(0.03, 0.04, 0.22, 5);
    const tailMesh = new THREE.Mesh(tailGeo, bodyMat);
    tailMesh.position.set(-0.25, 0.32, 0);
    tailMesh.rotation.z = -Math.PI / 3;
    tailMesh.name = 'tail';
    group.add(tailMesh);

    // Initial spawn near owner with slight randomized offset
    const spawnX = ownerPos.x + 1.2;
    const spawnZ = ownerPos.z + 0.8;
    group.position.set(spawnX, 0, spawnZ);
    this.scene.add(group);

    // 2. Pet Nametag DOM (mini badge)
    const tag = document.createElement('div');
    tag.className = 'nametag-3d pet-nametag';
    tag.style.fontSize = '0.68rem';
    tag.style.padding = '1px 7px';
    tag.style.background = 'rgba(26, 33, 48, 0.82)';
    tag.style.border = '1px solid rgba(243, 156, 18, 0.5)';
    tag.style.color = '#ffd700';
    tag.textContent = `${petEmoji} ${petLabel} (${ownerName})`;
    document.body.appendChild(tag);

    this.pets.set(ownerId, {
      id: petId,
      name: petLabel,
      emoji: petEmoji,
      mesh: group,
      tagElement: tag,
      ownerId,
      targetPos: new THREE.Vector3(spawnX, 0, spawnZ),
      currentVelocity: new THREE.Vector3(),
      walkCycle: 0,
    });
  }

  public removePlayerPet(ownerId: string): void {
    const pet = this.pets.get(ownerId);
    if (!pet) return;
    pet.tagElement.remove();
    this.scene.remove(pet.mesh);
    this.pets.delete(ownerId);
  }

  /**
   * Updates pet movement AI: follows owner within a companion radius
   */
  public update(ownerId: string, ownerPos: THREE.Vector3, ownerRot: number, _isOwnerMoving: boolean, dt: number): void {
    const pet = this.pets.get(ownerId);
    if (!pet) return;

    // Ideal follow spot: 1.2 units to the right/rear of the player based on player rotation
    const followOffsetX = Math.cos(ownerRot) * 1.1 + Math.sin(ownerRot) * 0.6;
    const followOffsetZ = -Math.sin(ownerRot) * 1.1 + Math.cos(ownerRot) * 0.6;

    const desiredX = ownerPos.x + followOffsetX;
    const desiredZ = ownerPos.z + followOffsetZ;
    const desiredY = 0; // ground level

    const dist = Math.hypot(desiredX - pet.mesh.position.x, desiredZ - pet.mesh.position.z);

    // If owner teleported / respawned far away (> 10m), snap pet immediately
    if (dist > 10) {
      pet.mesh.position.set(desiredX, desiredY, desiredZ);
    } else if (dist > 0.45) {
      // Move towards desired spot
      const speed = Math.min(8.0, dist * 3.5);
      const moveX = (desiredX - pet.mesh.position.x) / dist;
      const moveZ = (desiredZ - pet.mesh.position.z) / dist;

      pet.mesh.position.x += moveX * speed * dt;
      pet.mesh.position.z += moveZ * speed * dt;

      // Face direction of movement
      const targetAngle = Math.atan2(moveZ, moveX);
      pet.mesh.rotation.y = -targetAngle;

      // Walking bounce / waddle
      pet.walkCycle += dt * 14;
      pet.mesh.position.y = Math.abs(Math.sin(pet.walkCycle)) * 0.08;
    } else {
      // Idle: face same general direction as owner
      pet.mesh.position.y = 0;
      let rotDiff = ownerRot - pet.mesh.rotation.y;
      while (rotDiff < -Math.PI) rotDiff += Math.PI * 2;
      while (rotDiff > Math.PI) rotDiff -= Math.PI * 2;
      pet.mesh.rotation.y += rotDiff * (1.0 - Math.exp(-8.0 * dt));

      // Gentle tail wagging on idle
      const tail = pet.mesh.getObjectByName('tail');
      if (tail) {
        tail.rotation.y = Math.sin(performance.now() * 0.008) * 0.35;
      }
    }

    // Update 3D screen position of pet nametag
    PetManager._scratchScreenPos.set(pet.mesh.position.x, pet.mesh.position.y + 0.65, pet.mesh.position.z);
    PetManager._scratchScreenPos.project(this.camera);

    if (PetManager._scratchScreenPos.z > 1) {
      pet.tagElement.style.display = 'none';
    } else {
      pet.tagElement.style.display = 'block';
      const x = (PetManager._scratchScreenPos.x * 0.5 + 0.5) * window.innerWidth;
      const y = (-(PetManager._scratchScreenPos.y * 0.5) + 0.5) * window.innerHeight;
      pet.tagElement.style.left = `${x}px`;
      pet.tagElement.style.top = `${y}px`;
    }
  }

  public getPet(ownerId: string): PetInstance | undefined {
    return this.pets.get(ownerId);
  }

  public destroy(): void {
    this.pets.forEach((p) => {
      p.tagElement.remove();
      this.scene.remove(p.mesh);
    });
    this.pets.clear();
  }
}
