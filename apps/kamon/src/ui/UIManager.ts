import * as THREE from 'three';
import { Player } from '../types';

export class UIManager {
  private camera: THREE.Camera;
  private static _scratchScreenPos = new THREE.Vector3();

  constructor(camera: THREE.Camera) {
    this.camera = camera;
  }

  public showToast(msg: string): void {
    const toastEl = document.getElementById('toast-msg');
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.style.display = 'block';
    setTimeout(() => {
      toastEl.style.display = 'none';
    }, 3500);
  }

  public showSpeechBubble(player: Player, message: string): void {
    if (player.bubbleElement) {
      player.bubbleElement.remove();
      if (player.speechTimeout) clearTimeout(player.speechTimeout);
    }

    const bubble = document.createElement('div');
    bubble.className = 'speech-bubble';
    bubble.textContent = message;
    document.body.appendChild(bubble);
    player.bubbleElement = bubble;

    player.speechTimeout = window.setTimeout(() => {
      bubble.style.opacity = '0';
      setTimeout(() => {
        bubble.remove();
        if (player.bubbleElement === bubble) player.bubbleElement = undefined;
      }, 300);
    }, 4500);
  }

  public updateScreenPositions(player: Player): void {
    const charHeight = player.height || 1.9;
    const isWomen = player.modelType === 'char_women';
    
    // Exact head offset in world coordinates
    let headWorldX = player.position.x;
    let headWorldZ = player.position.z;
    if (isWomen) {
      const offsetX = 0.04;
      const offsetZ = 0.24;
      const cos = Math.cos(player.rotation);
      const sin = Math.sin(player.rotation);
      headWorldX += offsetX * cos + offsetZ * sin;
      headWorldZ += -offsetX * sin + offsetZ * cos;
    }

    if (player.nameTagElement) {
      UIManager._scratchScreenPos.set(headWorldX, player.position.y + charHeight, headWorldZ);
      UIManager._scratchScreenPos.project(this.camera);
      if (UIManager._scratchScreenPos.z > 1) {
        player.nameTagElement.style.display = 'none';
      } else {
        player.nameTagElement.style.display = 'block';
        const x = (UIManager._scratchScreenPos.x * 0.5 + 0.5) * window.innerWidth;
        const y = (-(UIManager._scratchScreenPos.y * 0.5) + 0.5) * window.innerHeight;
        player.nameTagElement.style.left = `${x}px`;
        player.nameTagElement.style.top = `${y}px`;
      }
    }

    if (player.bubbleElement) {
      UIManager._scratchScreenPos.set(headWorldX, player.position.y + charHeight + 0.6, headWorldZ);
      UIManager._scratchScreenPos.project(this.camera);
      if (UIManager._scratchScreenPos.z > 1) {
        player.bubbleElement.style.display = 'none';
      } else {
        player.bubbleElement.style.display = 'block';
        const x = (UIManager._scratchScreenPos.x * 0.5 + 0.5) * window.innerWidth;
        const y = (-(UIManager._scratchScreenPos.y * 0.5) + 0.5) * window.innerHeight;
        player.bubbleElement.style.left = `${x}px`;
        player.bubbleElement.style.top = `${y}px`;
      }
    }
  }

  public updatePingUI(ms: number): void {
    const pingMsEl = document.getElementById('ping-ms');
    const pingBarsEl = document.getElementById('ping-bars');
    if (!pingMsEl || !pingBarsEl) return;

    pingMsEl.textContent = `${ms} ms`;
    let color: string;
    let filledBars: number;
    if (ms < 80) {
      color = '#2ecc71'; filledBars = 4;
    } else if (ms < 150) {
      color = '#f1c40f'; filledBars = 3;
    } else if (ms < 300) {
      color = '#e67e22'; filledBars = 2;
    } else {
      color = '#e74c3c'; filledBars = 1;
    }
    pingMsEl.style.color = color;
    const bars = pingBarsEl.querySelectorAll('span');
    bars.forEach((bar, i) => {
      (bar as HTMLElement).style.background = i < filledBars ? color : 'rgba(255,255,255,0.15)';
    });
  }

  public updateOnlineBadge(count: number): void {
    const playerCountEl = document.getElementById('player-count');
    if (playerCountEl) {
      playerCountEl.textContent = `${count}`;
    }
  }
}
