import { InputState } from '../types';

export interface InputManagerCallbacks {
  onJump?: () => void;
  onSitToggle?: () => void;
  onPointerLockToggle?: () => void;
  onCameraDelta?: (deltaYaw: number, deltaPitch: number) => void;
  onCameraZoom?: (deltaDist: number) => void;
}

export class InputManager {
  public inputs: InputState = {
    forward: false,
    backward: false,
    left: false,
    right: false,
    jump: false,
  };

  private callbacks: InputManagerCallbacks;
  private isMobile: boolean;

  // Touch tracking
  private moveTouchId: number | null = null;
  private lookTouchId: number | null = null;
  private joystickOrigin = { x: 0, y: 0 };
  private lookPrevX = 0;
  private lookPrevY = 0;

  // Mouse tracking
  private isMouseDragging = false;
  private mousePrevX = 0;
  private mousePrevY = 0;

  constructor(callbacks: InputManagerCallbacks, domElement: HTMLElement) {
    this.callbacks = callbacks;
    this.isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) || window.innerWidth < 800;

    this.setupKeyboard();
    this.setupMouse(domElement);
    if (this.isMobile) {
      this.setupTouch();
    }
  }

  private setupKeyboard(): void {
    window.addEventListener('keydown', (e) => {
      if (document.activeElement?.tagName === 'INPUT') return;

      if (e.code === 'KeyE') {
        this.callbacks.onSitToggle?.();
        return;
      }

      if (e.code === 'KeyQ') {
        e.preventDefault();
        this.callbacks.onPointerLockToggle?.();
        return;
      }

      if (['KeyW', 'KeyS', 'KeyA', 'KeyD', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Space'].includes(e.code)) {
        e.preventDefault();
      }

      switch (e.code) {
        case 'KeyW':
        case 'ArrowUp':
          this.inputs.forward = true;
          break;
        case 'KeyS':
        case 'ArrowDown':
          this.inputs.backward = true;
          break;
        case 'KeyA':
        case 'ArrowLeft':
          this.inputs.left = true;
          break;
        case 'KeyD':
        case 'ArrowRight':
          this.inputs.right = true;
          break;
        case 'Space':
          this.callbacks.onJump?.();
          break;
      }
    });

    window.addEventListener('keyup', (e) => {
      switch (e.code) {
        case 'KeyW':
        case 'ArrowUp':
          this.inputs.forward = false;
          break;
        case 'KeyS':
        case 'ArrowDown':
          this.inputs.backward = false;
          break;
        case 'KeyA':
        case 'ArrowLeft':
          this.inputs.left = false;
          break;
        case 'KeyD':
        case 'ArrowRight':
          this.inputs.right = false;
          break;
      }
    });
  }

  private setupMouse(domElement: HTMLElement): void {
    domElement.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'mouse') return;
      if (document.pointerLockElement) return;
      if ((e.target as HTMLElement).closest('#ui-layer, .modal-backdrop, #interact-menu, button, input')) return;

      this.isMouseDragging = true;
      this.mousePrevX = e.clientX;
      this.mousePrevY = e.clientY;
      try {
        domElement.setPointerCapture(e.pointerId);
      } catch (_) {}
    });

    window.addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;

      if (document.pointerLockElement) {
        const mx = e.movementX ?? (e as any).mozMovementX ?? 0;
        const my = e.movementY ?? (e as any).mozMovementY ?? 0;
        this.callbacks.onCameraDelta?.(-mx * 0.0035, my * 0.0028);
        return;
      }

      if (this.isMouseDragging || (e.buttons & 1)) {
        if (!this.isMouseDragging) {
          this.isMouseDragging = true;
          this.mousePrevX = e.clientX;
          this.mousePrevY = e.clientY;
          return;
        }
        const dx = e.clientX - this.mousePrevX;
        const dy = e.clientY - this.mousePrevY;
        this.mousePrevX = e.clientX;
        this.mousePrevY = e.clientY;

        if (dx !== 0 || dy !== 0) {
          this.callbacks.onCameraDelta?.(-dx * 0.0055, dy * 0.0035);
        }
      }
    });

    const releasePointer = (e: PointerEvent) => {
      if (e.pointerType !== 'mouse') return;
      this.isMouseDragging = false;
      try {
        if (domElement.hasPointerCapture(e.pointerId)) {
          domElement.releasePointerCapture(e.pointerId);
        }
      } catch (_) {}
    };

    window.addEventListener('pointerup', releasePointer);
    window.addEventListener('pointercancel', releasePointer);

    window.addEventListener('wheel', (e) => {
      if ((e.target as HTMLElement).closest('.modal-backdrop, .friend-list')) return;
      this.callbacks.onCameraZoom?.(e.deltaY * 0.004);
    }, { passive: true });
  }

  private setupTouch(): void {
    const mobileControlsLayer = document.getElementById('mobile-controls-layer');
    const touchJoystickZone = document.getElementById('touch-joystick-zone');
    const touchJoystickKnob = document.getElementById('touch-joystick-knob');
    const mobileJumpBtn = document.getElementById('mobile-jump-btn');

    if (mobileControlsLayer && touchJoystickZone && touchJoystickKnob) {
      mobileControlsLayer.style.display = 'block';

      const halfScreenWidth = () => window.innerWidth * 0.5;

      window.addEventListener('touchstart', (e) => {
        for (let i = 0; i < e.changedTouches.length; i++) {
          const touch = e.changedTouches[i];
          const targetEl = touch.target as HTMLElement;
          if (targetEl.closest('#ui-layer button, #ui-layer input, .modal-backdrop, #interact-menu')) continue;

          if (touch.clientX < halfScreenWidth() && this.moveTouchId === null) {
            this.moveTouchId = touch.identifier;
            this.joystickOrigin = { x: touch.clientX, y: touch.clientY };

            touchJoystickZone.style.display = 'block';
            touchJoystickZone.style.left = `${touch.clientX}px`;
            touchJoystickZone.style.top = `${touch.clientY}px`;
            touchJoystickKnob.style.transform = 'translate(-50%, -50%)';
          } else if (touch.clientX >= halfScreenWidth() && this.lookTouchId === null) {
            if (targetEl.closest('#mobile-jump-btn')) continue;
            this.lookTouchId = touch.identifier;
            this.lookPrevX = touch.clientX;
            this.lookPrevY = touch.clientY;
          }
        }
      }, { passive: false });

      window.addEventListener('touchmove', (e) => {
        for (let i = 0; i < e.changedTouches.length; i++) {
          const touch = e.changedTouches[i];

          if (touch.identifier === this.moveTouchId) {
            e.preventDefault();
            const dx = touch.clientX - this.joystickOrigin.x;
            const dy = touch.clientY - this.joystickOrigin.y;
            const dist = Math.hypot(dx, dy);
            const maxRadius = 50;

            const angle = Math.atan2(dy, dx);
            const clampedDist = Math.min(dist, maxRadius);
            const knobX = Math.cos(angle) * clampedDist;
            const knobY = Math.sin(angle) * clampedDist;

            touchJoystickKnob.style.transform = `translate(calc(-50% + ${knobX}px), calc(-50% + ${knobY}px))`;

            const deadzone = 10;
            this.inputs.forward = dy < -deadzone;
            this.inputs.backward = dy > deadzone;
            this.inputs.left = dx < -deadzone;
            this.inputs.right = dx > deadzone;
          } else if (touch.identifier === this.lookTouchId) {
            e.preventDefault();
            const rawDx = touch.clientX - this.lookPrevX;
            const rawDy = touch.clientY - this.lookPrevY;
            this.lookPrevX = touch.clientX;
            this.lookPrevY = touch.clientY;

            // Clamping single-frame spikes
            const dx = Math.max(-80, Math.min(80, rawDx));
            const dy = Math.max(-80, Math.min(80, rawDy));
            this.callbacks.onCameraDelta?.(-dx * 0.005, dy * 0.0035);
          }
        }
      }, { passive: false });

      const handleTouchEnd = (e: TouchEvent) => {
        for (let i = 0; i < e.changedTouches.length; i++) {
          const touch = e.changedTouches[i];
          if (touch.identifier === this.moveTouchId) {
            this.moveTouchId = null;
            this.inputs.forward = false;
            this.inputs.backward = false;
            this.inputs.left = false;
            this.inputs.right = false;
            touchJoystickZone.style.display = 'none';
          } else if (touch.identifier === this.lookTouchId) {
            this.lookTouchId = null;
          }
        }
      };

      window.addEventListener('touchend', handleTouchEnd);
      window.addEventListener('touchcancel', handleTouchEnd);

      if (mobileJumpBtn) {
        mobileJumpBtn.addEventListener('touchstart', (e) => {
          e.stopPropagation();
          this.callbacks.onJump?.();
        }, { passive: true });
      }
    }
  }
}
