import { NetworkPacket, UserProfile } from '../types';
import { ACTION_ENUM_MAP, PACKET_SIZE_38, parseBinaryMove, ParsedMovePacket } from './Protocol';

export interface NetworkManagerCallbacks {
  onBinaryMove: (data: ParsedMovePacket) => void;
  onJsonPacket: (packet: NetworkPacket) => void;
  onOpen?: () => void;
  onClose?: () => void;
}

export class NetworkManager {
  private socket: WebSocket | null = null;
  private wsUrl: string;
  private user: UserProfile;
  private callbacks: NetworkManagerCallbacks;
  private forceLoggedOut = false;

  // Zero-GC Reusable static send buffer & view
  private static sendBuffer = new ArrayBuffer(PACKET_SIZE_38);
  private static sendView = new DataView(NetworkManager.sendBuffer);
  private static sendBytes = new Uint8Array(NetworkManager.sendBuffer);

  // Zero-GC Reusable parsing view
  private static parseView: DataView | null = null;

  static {
    NetworkManager.sendBytes[0] = 0x01; // Move packet type
  }

  constructor(user: UserProfile, callbacks: NetworkManagerCallbacks) {
    this.user = user;
    this.callbacks = callbacks;

    const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    const wsHost = window.location.hostname;
    const wsPort = window.location.port === '3005' ? ':3006' : '';
    const token = user.sessionToken || '';
    this.wsUrl = `${wsProtocol}//${wsHost}${wsPort}/ws?id=${user.id}&name=${encodeURIComponent(user.username)}&color=${user.color}&token=${token}&x=0&y=0&z=4&rot=0`;
  }

  public connect(): void {
    if (this.forceLoggedOut) return;

    try {
      this.socket = new WebSocket(this.wsUrl);
      this.socket.binaryType = 'arraybuffer';

      this.socket.onopen = () => {
        console.log('✅ Connected to Kamon Go Multiplayer Server (Zero-GC Binary Engine Active)!');
        this.callbacks.onOpen?.();
      };

      this.socket.onmessage = (event) => {
        try {
          if (event.data instanceof ArrayBuffer) {
            const buf = event.data;
            if (!NetworkManager.parseView || NetworkManager.parseView.buffer !== buf) {
              NetworkManager.parseView = new DataView(buf);
            }
            const parsed = parseBinaryMove(buf, NetworkManager.parseView);
            if (parsed && parsed.playerId !== this.user.id) {
              this.callbacks.onBinaryMove(parsed);
            }
            return;
          }

          // JSON Packets
          const packet: NetworkPacket = JSON.parse(event.data);
          if ((packet as any).type === 'forceLogout') {
            this.forceLoggedOut = true;
            this.disconnect();
          }
          this.callbacks.onJsonPacket(packet);
        } catch (err) {
          console.error('WS packet error:', err);
        }
      };

      this.socket.onclose = () => {
        this.callbacks.onClose?.();
        if (this.forceLoggedOut) return;
        setTimeout(() => {
          if (!this.forceLoggedOut && (!this.socket || this.socket.readyState === WebSocket.CLOSED)) {
            this.connect();
          }
        }, 1500);
      };
    } catch (e) {
      console.error('WS init error:', e);
    }
  }

  public sendBinaryMove(
    x: number,
    y: number,
    z: number,
    rot: number,
    vx: number,
    vy: number,
    vz: number,
    isMoving: boolean,
    action: string
  ): void {
    if (!this.socket || this.socket.readyState !== WebSocket.OPEN) return;

    // Bytes 1..8: User ID ASCII (Zero-Allocation byte write)
    for (let i = 0; i < 8; i++) {
      NetworkManager.sendBytes[1 + i] = i < this.user.id.length ? this.user.id.charCodeAt(i) : 0;
    }

    // Little-endian floats: X, Y, Z, Rot, Vx, Vy, Vz
    NetworkManager.sendView.setFloat32(9, x, true);
    NetworkManager.sendView.setFloat32(13, y, true);
    NetworkManager.sendView.setFloat32(17, z, true);
    NetworkManager.sendView.setFloat32(21, rot, true);
    NetworkManager.sendView.setFloat32(25, vx, true);
    NetworkManager.sendView.setFloat32(29, vy, true);
    NetworkManager.sendView.setFloat32(33, vz, true);

    const actCode = ACTION_ENUM_MAP[action] || 0;
    const flags = (isMoving ? 1 : 0) | ((actCode & 0x07) << 1);
    NetworkManager.sendBytes[37] = flags;

    this.socket.send(NetworkManager.sendBuffer);
  }

  public sendJson(data: any): void {
    if (this.socket && this.socket.readyState === WebSocket.OPEN) {
      this.socket.send(JSON.stringify(data));
    }
  }

  public isConnected(): boolean {
    return this.socket !== null && this.socket.readyState === WebSocket.OPEN;
  }

  public disconnect(): void {
    if (this.socket) {
      this.socket.close();
      this.socket = null;
    }
  }
}
