import { Player } from '../types';

export class RemotePlayerManager {
  /**
   * Pushes a new snapshot with dead-reckoning velocity and updates adaptive jitter.
   */
  public static onPacketReceived(
    player: Player,
    x: number,
    y: number,
    z: number,
    rot: number,
    vx: number,
    vy: number,
    vz: number,
    action: string,
    now: number
  ): void {
    // 1. Adaptive Jitter Tracking (fluctuation against nominal 50ms)
    if (player.lastPacketTime > 0) {
      const interval = now - player.lastPacketTime;
      if (interval < 150) {
        const dev = Math.abs(interval - 50);
        player.jitter = player.jitter * 0.85 + dev * 0.15;
      }
    }

    player.targetPosition.set(x, y, z);
    player.targetRotation = rot;
    player.remoteVelocity.set(vx, vy, vz);
    player.currentAction = action;
    player.lastPacketTime = now;

    // 2. Snapshot buffer push
    player.snapshotBuffer.push({
      time: now,
      x,
      y,
      z,
      rot,
      vx,
      vy,
      vz,
    });

    if (player.snapshotBuffer.length > 20) {
      player.snapshotBuffer.splice(0, player.snapshotBuffer.length - 20);
    }
  }

  /**
   * Updates remote player interpolation, dead reckoning, and exponential smoothing.
   * Zero heap allocations: Reuses player.prevRenderPos and module scratch vectors.
   */
  public static update(player: Player, delta: number, nowMs: number): boolean {
    // Save previous position to check movement without new Vector3
    player.prevRenderPos.copy(player.position);
    const buf = player.snapshotBuffer;

    // Adaptive Jitter Cushioning: Dynamic delay between 55ms and 85ms
    const dynamicDelay = Math.min(85, Math.max(55, 55 + (player.jitter || 0) * 1.5));
    const renderTime = nowMs - dynamicDelay;

    if (buf.length >= 2) {
      let s0 = buf[0];
      let s1 = buf[buf.length - 1];

      if (renderTime <= s0.time) {
        player.targetPosition.set(s0.x, s0.y, s0.z);
        player.targetRotation = s0.rot;
      } else if (renderTime >= s1.time) {
        // Continuous Dead Reckoning along motion vector (bounded to max 100ms)
        const extraMs = Math.min(100, Math.max(0, renderTime - s1.time));
        const extraSec = extraMs / 1000;

        let vx = s1.vx;
        let vy = s1.vy;
        let vz = s1.vz;
        if (Math.abs(vx) < 0.0001 && Math.abs(vz) < 0.0001) {
          const sPrev = buf.length >= 2 ? buf[buf.length - 2] : s1;
          const dt = (s1.time - sPrev.time) / 1000;
          if (dt > 0.001) {
            vx = (s1.x - sPrev.x) / dt;
            vy = (s1.y - sPrev.y) / dt;
            vz = (s1.z - sPrev.z) / dt;
          }
        }

        player.targetPosition.set(
          s1.x + vx * extraSec,
          s1.y + vy * extraSec,
          s1.z + vz * extraSec
        );
        player.targetRotation = s1.rot;
      } else {
        // Interpolate between two surrounding snapshots
        for (let i = 0; i < buf.length - 1; i++) {
          if (buf[i].time <= renderTime && renderTime <= buf[i + 1].time) {
            s0 = buf[i];
            s1 = buf[i + 1];
            break;
          }
        }
        const tSpan = s1.time - s0.time;
        const rawAlpha = tSpan > 0.0001 ? (renderTime - s0.time) / tSpan : 0;
        const alpha = Math.min(Math.max(rawAlpha, 0), 1);

        player.targetPosition.set(
          s0.x + (s1.x - s0.x) * alpha,
          s0.y + (s1.y - s0.y) * alpha,
          s0.z + (s1.z - s0.z) * alpha
        );

        let aDiff = s1.rot - s0.rot;
        while (aDiff < -Math.PI) aDiff += Math.PI * 2;
        while (aDiff > Math.PI) aDiff -= Math.PI * 2;
        player.targetRotation = s0.rot + aDiff * alpha;
      }
    }

    const distToTarget = player.position.distanceTo(player.targetPosition);

    // Hard snap only if large map warp (> 25m) to eliminate rubberbanding
    if (distToTarget > 25.0) {
      player.position.copy(player.targetPosition);
    } else {
      // Exponential smoothing: 1 - Math.exp(-22 * dt)
      const posLerpFactor = 1.0 - Math.exp(-22.0 * delta);
      player.position.lerp(player.targetPosition, posLerpFactor);
    }
    player.mesh.position.copy(player.position);

    // Rotation damping: 1 - Math.exp(-22 * dt)
    const remoteRotLerp = 1.0 - Math.exp(-22.0 * delta);
    let rDiff = player.targetRotation - player.rotation;
    while (rDiff < -Math.PI) rDiff += Math.PI * 2;
    while (rDiff > Math.PI) rDiff -= Math.PI * 2;
    player.rotation += rDiff * remoteRotLerp;
    player.mesh.rotation.y = player.rotation;

    // Movement detection for animations (Zero-Allocation using player.prevRenderPos)
    const isMoving = distToTarget > 0.04 || player.prevRenderPos.distanceTo(player.position) > 0.004;
    return isMoving;
  }
}
