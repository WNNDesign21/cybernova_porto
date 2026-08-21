/**
 * CyberNova Holographic Text Matrix & Neural Constellation Engine
 * - Extra-large, airy, and elegant "CYBERNOVA" typography
 * - Wider point spacing (airy & not cramped)
 * - Richer ambient space constellation particles (more surrounding stars & nodes)
 * - Ultra-smooth 60FPS physics
 */
(function () {
    const canvas = document.createElement('canvas');
    canvas.id = 'neural-map-canvas';
    canvas.style.position = 'fixed';
    canvas.style.top = '0';
    canvas.style.left = '0';
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.pointerEvents = 'none';
    canvas.style.zIndex = '0';
    canvas.style.opacity = '0'; // Controlled reveal
    canvas.style.transition = 'opacity 1.4s cubic-bezier(0.16, 1, 0.3, 1)';

    document.body.insertBefore(canvas, document.body.firstChild);

    const ctx = canvas.getContext('2d', { alpha: true });
    let width, height;
    let particles = [];
    let pulses = [];
    let mouse = { x: -1000, y: -1000, currentX: -1000, currentY: -1000, radius: 150 };
    let time = 0;
    let isRunning = false;

    function resize() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
        initEngine();
    }

    // Generate large, spacious, and airy pixel target coordinates for "CYBERNOVA"
    function getCyberNovaTextPoints() {
        const offCanvas = document.createElement('canvas');
        const offCtx = offCanvas.getContext('2d');

        offCanvas.width = width;
        offCanvas.height = height;

        // Much larger, grand font size with generous letter spacing
        const fontSize = Math.min(width * 0.16, 175);
        offCtx.font = `900 ${fontSize}px "Plus Jakarta Sans", sans-serif`;
        offCtx.textAlign = 'center';
        offCtx.textBaseline = 'middle';
        offCtx.letterSpacing = '6px'; // Airy letter gaps
        offCtx.fillStyle = '#ffffff';

        // Render at hero center position
        const posX = width * 0.5;
        const posY = height * 0.38;
        offCtx.fillText('CYBERNOVA', posX, posY);

        const imgData = offCtx.getImageData(0, 0, width, height);
        const data = imgData.data;
        const points = [];

        // Larger sampling density step (airy, spacious, and not too dense/crowded)
        const density = width < 768 ? 14 : 20;

        for (let y = 0; y < height; y += density) {
            for (let x = 0; x < width; x += density) {
                const index = (y * width + x) * 4;
                const alpha = data[index + 3];

                if (alpha > 120) {
                    points.push({
                        x: x,
                        y: y,
                        isText: true
                    });
                }
            }
        }

        return points;
    }

    class TextNeuralParticle {
        constructor(tx, ty, isText = true, label = null) {
            this.baseX = tx;
            this.baseY = ty;
            this.isText = isText;
            this.label = label;

            // Initial scatter from outer galaxy
            const a = Math.random() * Math.PI * 2;
            const dist = Math.random() * 500 + 250;
            this.x = (width * 0.5) + Math.cos(a) * dist;
            this.y = (height * 0.38) + Math.sin(a) * dist;

            this.radius = isText ? (Math.random() * 1.2 + 2.0) : (Math.random() * 1.6 + 1.4);
            this.color = isText ? (Math.random() > 0.4 ? '#3b82f6' : (Math.random() > 0.5 ? '#6366f1' : '#06b6d4')) : (Math.random() > 0.5 ? '#60a5fa' : '#38bdf8');
            this.seed = Math.random() * 100;
            this.ease = 0.030 + Math.random() * 0.016;
            this.pulsePhase = Math.random() * Math.PI * 2;
        }

        update() {
            // Calm floating around coordinate
            const wobbleX = Math.cos(time * 0.4 + this.seed) * (this.isText ? 2.2 : 6.0);
            const wobbleY = Math.sin(time * 0.4 + this.seed) * (this.isText ? 2.2 : 6.0);
            const tx = this.baseX + wobbleX;
            const ty = this.baseY + wobbleY;

            // Smooth spring snap
            this.x += (tx - this.x) * this.ease;
            this.y += (ty - this.y) * this.ease;

            // Mouse magnetism / repulsion
            const dx = mouse.currentX - this.x;
            const dy = mouse.currentY - this.y;
            const distSq = dx * dx + dy * dy;
            const maxDistSq = mouse.radius * mouse.radius;

            if (distSq < maxDistSq) {
                const dist = Math.sqrt(distSq);
                const force = (1 - dist / mouse.radius) * 4.5;
                this.x -= (dx / dist) * force;
                this.y -= (dy / dist) * force;
            }

            this.pulsePhase += 0.03;
        }

        draw() {
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
            ctx.fillStyle = this.color;
            ctx.fill();

            // Regional Hub Labels
            if (this.label && width > 768) {
                ctx.font = '8px "JetBrains Mono", monospace';
                ctx.fillStyle = 'rgba(100, 116, 139, 0.65)';
                ctx.fillText(this.label, this.x + 8, this.y - 4);
            }
        }
    }

    class LightPulse {
        constructor(p1, p2) {
            this.p1 = p1;
            this.p2 = p2;
            this.progress = 0;
            this.speed = 0.012;
        }

        update() {
            this.progress += this.speed;
        }

        draw() {
            const x = this.p1.x + (this.p2.x - this.p1.x) * this.progress;
            const y = this.p1.y + (this.p2.y - this.p1.y) * this.progress;
            ctx.beginPath();
            ctx.arc(x, y, 2.2, 0, Math.PI * 2);
            ctx.fillStyle = '#38bdf8';
            ctx.fill();
        }
    }

    function initEngine() {
        particles = [];
        pulses = [];

        // 1. Get exact raster points for "CYBERNOVA" (Larger & Airy)
        const textPoints = getCyberNovaTextPoints();
        textPoints.forEach(pt => {
            particles.push(new TextNeuralParticle(pt.x, pt.y, true));
        });

        // 2. Add Strategic Regional Hubs around text
        const hubs = [
            { nx: 0.14, ny: 0.24, label: "NODE-SUMATRA" },
            { nx: 0.24, ny: 0.60, label: "HUB-JAVA" },
            { nx: 0.50, ny: 0.16, label: "GATEWAY-KALIMANTAN" },
            { nx: 0.68, ny: 0.58, label: "CLUSTER-BALI" },
            { nx: 0.78, ny: 0.22, label: "RELAY-SULAWESI" },
            { nx: 0.88, ny: 0.54, label: "SAT-PAPUA" }
        ];

        hubs.forEach(h => {
            particles.push(new TextNeuralParticle(h.nx * width, h.ny * height, false, h.label));
        });

        // 3. Richer surrounding space constellation particles (Increased density outside text)
        const ambientCount = width < 768 ? 35 : 65;
        for (let i = 0; i < ambientCount; i++) {
            const x = Math.random() * width;
            const y = Math.random() * height;
            particles.push(new TextNeuralParticle(x, y, false));
        }
    }

    function drawConnections() {
        const maxDist = width < 768 ? 50 : 62;
        const maxDistSq = maxDist * maxDist;

        ctx.beginPath();
        ctx.strokeStyle = 'rgba(59, 130, 246, 0.22)';
        ctx.lineWidth = 0.85;

        for (let i = 0; i < particles.length; i++) {
            const p1 = particles[i];
            for (let j = i + 1; j < particles.length; j++) {
                const p2 = particles[j];
                const dx = p1.x - p2.x;
                const dy = p1.y - p2.y;
                const distSq = dx * dx + dy * dy;

                if (distSq < maxDistSq) {
                    ctx.moveTo(p1.x, p1.y);
                    ctx.lineTo(p2.x, p2.y);

                    if (Math.random() < 0.0006 && pulses.length < 8) {
                        pulses.push(new LightPulse(p1, p2));
                    }
                }
            }
        }
        ctx.stroke();
    }

    function animate() {
        if (!isRunning) return;
        time += 0.014;
        ctx.clearRect(0, 0, width, height);

        mouse.currentX += (mouse.x - mouse.currentX) * 0.08;
        mouse.currentY += (mouse.y - mouse.currentY) * 0.08;

        // 1. Draw Synapse Connections between letters and nodes
        drawConnections();

        // 2. Draw & Update Assembling Letter Particles
        for (let i = 0; i < particles.length; i++) {
            particles[i].update();
            particles[i].draw();
        }

        // 3. Draw Data Pulses
        for (let i = pulses.length - 1; i >= 0; i--) {
            pulses[i].update();
            pulses[i].draw();
            if (pulses[i].progress >= 1) pulses.splice(i, 1);
        }

        requestAnimationFrame(animate);
    }

    // Exposed trigger to start Neural Map right as UI elements lock into place
    window.startNeuralMapAfterAssembly = function () {
        if (isRunning) return;
        isRunning = true;
        resize();
        animate();
        setTimeout(() => {
            canvas.style.opacity = '0.25';
        }, 80);
    };

    // Click Dispersion (Disperse letters and reassemble!)
    window.addEventListener('click', () => {
        if (!isRunning) return;
        for (let i = 0; i < particles.length; i++) {
            const a = Math.random() * Math.PI * 2;
            const blast = Math.random() * 120 + 50;
            particles[i].x += Math.cos(a) * blast;
            particles[i].y += Math.sin(a) * blast;
        }
    });

    window.addEventListener('mousemove', (e) => {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
    });

    window.addEventListener('mouseleave', () => {
        mouse.x = -1000;
        mouse.y = -1000;
    });

    window.addEventListener('resize', () => {
        if (isRunning) resize();
    });
})();
