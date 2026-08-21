/**
 * CyberNova Portfolio - Ultra Lightweight High-Performance Cosmic Space Background
 * Rendered with batched draws and zero CPU memory reallocation for locked 60+ FPS
 */

(function () {
    let canvas = null;
    let ctx = null;
    let stars = [];
    let shootingStars = [];
    let animationId = null;
    let lastMeteorTime = 0;
    let isOrbitMode = false;

    function initStars(w, h) {
        stars = [];
        // Max 90 stars is visually rich yet almost zero CPU/GPU overhead
        const count = Math.min(90, Math.floor((w * h) / 9000));
        for (let i = 0; i < count; i++) {
            stars.push({
                x: Math.random() * w,
                y: Math.random() * h,
                r: Math.random() * 1.1 + 0.4,
                phase: Math.random() * Math.PI * 2,
                speed: Math.random() * 0.6 + 0.4,
                hue: Math.random() > 0.85 ? 200 : 0
            });
        }
    }

    function createShootingStar(w, h) {
        if (shootingStars.length >= 2) return; // Limit concurrent meteors
        const startX = Math.random() * (w * 0.7);
        const startY = Math.random() * (h * 0.35);
        const length = Math.random() * 80 + 60;
        const speed = Math.random() * 6 + 5;
        const angle = (Math.PI / 4) + (Math.random() * 0.15 - 0.075);

        shootingStars.push({
            x: startX,
            y: startY,
            dx: Math.cos(angle) * speed,
            dy: Math.sin(angle) * speed,
            length: length,
            life: 1,
            decay: 0.02
        });
    }

    function resizeGlobalCanvas() {
        if (!canvas) return;
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        initStars(canvas.width, canvas.height);
    }

    function renderGlobalCosmic(timestamp) {
        if (!timestamp) timestamp = performance.now();
        if (!canvas || !ctx) return;

        const W = canvas.width;
        const H = canvas.height;
        isOrbitMode = document.body.classList.contains('orbit-active-mode');

        // Clear canvas
        ctx.clearRect(0, 0, W, H);

        // Render Starfield
        for (let i = 0; i < stars.length; i++) {
            const s = stars[i];
            const twinkle = 0.5 + 0.5 * Math.sin(timestamp * 0.0012 * s.speed + s.phase);
            const alpha = twinkle * (isOrbitMode ? (s.r > 1 ? 0.85 : 0.5) : (s.r > 1 ? 0.35 : 0.18));

            ctx.fillStyle = isOrbitMode 
                ? (s.hue ? `rgba(186, 230, 253, ${alpha.toFixed(2)})` : `rgba(255, 255, 255, ${alpha.toFixed(2)})`)
                : `rgba(59, 130, 246, ${alpha.toFixed(2)})`;

            ctx.beginPath();
            ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
            ctx.fill();
        }

        // Render Shooting Meteors in Orbit Mode
        if (isOrbitMode) {
            if (timestamp - lastMeteorTime > 4500 && Math.random() > 0.6) {
                createShootingStar(W, H);
                lastMeteorTime = timestamp;
            }

            for (let i = shootingStars.length - 1; i >= 0; i--) {
                const m = shootingStars[i];
                m.x += m.dx;
                m.y += m.dy;
                m.life -= m.decay;

                if (m.life <= 0 || m.x > W || m.y > H) {
                    shootingStars.splice(i, 1);
                    continue;
                }

                const tailX = m.x - (m.dx / 7) * m.length * m.life;
                const tailY = m.y - (m.dy / 7) * m.length * m.life;

                ctx.strokeStyle = `rgba(255, 255, 255, ${(m.life * 0.75).toFixed(2)})`;
                ctx.lineWidth = 1.4;
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(tailX, tailY);
                ctx.lineTo(m.x, m.y);
                ctx.stroke();
            }
        }

        animationId = requestAnimationFrame(renderGlobalCosmic);
    }

    function initGlobalSpaceCanvas() {
        canvas = document.getElementById('global-space-canvas');
        if (!canvas) return;
        ctx = canvas.getContext('2d', { alpha: true, desynchronized: true });

        window.addEventListener('resize', resizeGlobalCanvas);
        resizeGlobalCanvas();

        if (animationId) cancelAnimationFrame(animationId);
        animationId = requestAnimationFrame(renderGlobalCosmic);
    }

    document.addEventListener('DOMContentLoaded', initGlobalSpaceCanvas);
})();
