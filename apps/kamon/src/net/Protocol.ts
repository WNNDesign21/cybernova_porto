// Binary Protocol Specification (38 bytes)
// [0]: Packet Type (0x01 = Move)
// [1..8]: Player ID ASCII (padded with 0)
// [9..12]: X (Float32 LE)
// [13..16]: Y (Float32 LE)
// [17..20]: Z (Float32 LE)
// [21..24]: Rot (Float32 LE)
// [25..28]: Vx (Float32 LE)
// [29..32]: Vy (Float32 LE)
// [33..36]: Vz (Float32 LE)
// [37]: Flags: bit 0 = isMoving, bits 1..3 = actionCode

export const PACKET_TYPE_MOVE = 0x01;
export const PACKET_SIZE_38 = 38;
export const PACKET_SIZE_26 = 26;

export const ACTION_ENUM_MAP: Record<string, number> = {
  idle: 0,
  sit: 1,
  dance: 2,
  wave: 3,
  clap: 4,
  sleep: 5,
};

export const ACTION_REV_MAP = ['idle', 'sit', 'dance', 'wave', 'clap', 'sleep'];

export interface ParsedMovePacket {
  playerId: string;
  x: number;
  y: number;
  z: number;
  rot: number;
  vx: number;
  vy: number;
  vz: number;
  isMoving: boolean;
  action: string;
}

// Reusable Static Parser Helpers (Zero-Allocation)
export function parseBinaryMove(buf: ArrayBuffer, view: DataView): ParsedMovePacket | null {
  if (buf.byteLength < PACKET_SIZE_26) return null;
  const pktType = view.getUint8(0);
  if (pktType !== PACKET_TYPE_MOVE) return null;

  // Zero-allocation ID decode using Uint8Array view
  const idView = new Uint8Array(buf, 1, 8);
  let playerId = '';
  for (let i = 0; i < 8; i++) {
    const b = idView[i];
    if (b === 0) break;
    playerId += String.fromCharCode(b);
  }
  if (!playerId) return null;

  const x = view.getFloat32(9, true);
  const y = view.getFloat32(13, true);
  const z = view.getFloat32(17, true);
  const rot = view.getFloat32(21, true);

  let vx = 0;
  let vy = 0;
  let vz = 0;
  let flags = 0;

  if (buf.byteLength >= PACKET_SIZE_38) {
    vx = view.getFloat32(25, true);
    vy = view.getFloat32(29, true);
    vz = view.getFloat32(33, true);
    flags = view.getUint8(37);
  } else {
    flags = view.getUint8(25);
  }

  const isMoving = (flags & 0x01) === 1;
  const actCode = (flags >> 1) & 0x07;
  const action = ACTION_REV_MAP[actCode] || 'idle';

  return {
    playerId,
    x,
    y,
    z,
    rot,
    vx,
    vy,
    vz,
    isMoving,
    action,
  };
}
