export interface GameLoopCallbacks {
  update: (delta: number) => void;
  render: (interpolation: number, delta: number) => void;
}

export class GameLoop {
  private isRunning = false;
  private animFrameId: number | null = null;
  private lastTime = 0;
  private accumulator = 0;

  // Fixed timestep for physics and simulation: 60 ticks/second (~16.66ms)
  private readonly fixedTimestep: number;
  private readonly maxFrameTime: number;
  private callbacks: GameLoopCallbacks;

  constructor(callbacks: GameLoopCallbacks, fixedUpdatesPerSec = 60) {
    this.callbacks = callbacks;
    this.fixedTimestep = 1.0 / fixedUpdatesPerSec;
    this.maxFrameTime = 0.1; // Clamp spiral of death if tab is backgrounded
  }

  public start(): void {
    if (this.isRunning) return;
    this.isRunning = true;
    this.lastTime = performance.now();
    this.accumulator = 0;
    this.loop = this.loop.bind(this);
    this.animFrameId = requestAnimationFrame(this.loop);
  }

  public stop(): void {
    this.isRunning = false;
    if (this.animFrameId !== null) {
      cancelAnimationFrame(this.animFrameId);
      this.animFrameId = null;
    }
  }

  private loop(currentTime: number): void {
    if (!this.isRunning) return;

    let delta = (currentTime - this.lastTime) / 1000.0;
    this.lastTime = currentTime;

    // Guard against large frame delta (e.g. inactive tab wakeup)
    if (delta > this.maxFrameTime) {
      delta = this.maxFrameTime;
    }

    this.accumulator += delta;

    // Fixed timestep updates
    while (this.accumulator >= this.fixedTimestep) {
      this.callbacks.update(this.fixedTimestep);
      this.accumulator -= this.fixedTimestep;
    }

    // Render with remaining fraction for frame interpolation
    const alpha = this.accumulator / this.fixedTimestep;
    this.callbacks.render(alpha, delta);

    this.animFrameId = requestAnimationFrame(this.loop);
  }
}
