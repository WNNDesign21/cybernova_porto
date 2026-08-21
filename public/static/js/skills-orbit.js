/**
 * CyberNova Portfolio - 3D Orbit Galaxy Interactive Canvas Engine
 * Highly optimized 60+ FPS isometric orbital rendering with smooth Zoom In / Zoom Out
 */

(function () {
    const TILT_INCLINATION = 0.36;
    const ROTATION_AXIS_TILT = -0.22;
    const COS_T = Math.cos(ROTATION_AXIS_TILT);
    const SIN_T = Math.sin(ROTATION_AXIS_TILT);
    const TRAIL_MAX = 8;

    let orbitCanvas = null;
    let ctx = null;
    let orbitCanvasInitialized = false;
    let animationFrameId = null;
    const PLANET_TRAILS = {};
    const RGBA_CACHE = {};

    // Interactive Zoom State (Smooth Interpolation)
    let orbitZoom = 1.0;
    let targetOrbitZoom = 1.0;
    const MIN_ZOOM = 0.45;
    const MAX_ZOOM = 6.0; // Support up to 600% Zoom In

    function setZoom(val) {
        targetOrbitZoom = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, val));
        updateZoomUI();
    }

    function updateZoomUI() {
        const textEl = document.getElementById('orbit-zoom-level-text');
        if (textEl) textEl.textContent = `${Math.round(targetOrbitZoom * 100)}%`;
    }

    function project3D(radius, angle, centerX, centerY, scale, isMobile) {
        const rawX = Math.cos(angle) * radius * scale;
        const rawY = Math.sin(angle) * radius * TILT_INCLINATION * scale;
        const rotX = rawX * COS_T - rawY * SIN_T;
        const rotY = rawX * SIN_T + rawY * COS_T;
        const zDepth = Math.sin(angle);
        const baseFactor = isMobile ? 0.48 : 0.72;
        const zoomScaleFactor = Math.min(2.4, Math.max(0.65, Math.pow(scale, 0.6)));
        const depthScale = (baseFactor + ((zDepth + 1) * (isMobile ? 0.22 : 0.28))) * zoomScaleFactor;
        return { x: centerX + rotX, y: centerY + rotY, zDepth, depthScale };
    }

    function colorToRgba(hex, alpha) {
        const key = hex + '_' + alpha;
        if (RGBA_CACHE[key]) return RGBA_CACHE[key];

        let c = String(hex || '#2563eb').replace('#', '');
        if (c.length === 3) c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2];
        if (c.length === 6) {
            const r = parseInt(c.substring(0, 2), 16);
            const g = parseInt(c.substring(2, 4), 16);
            const b = parseInt(c.substring(4, 6), 16);
            const res = `rgba(${r}, ${g}, ${b}, ${alpha})`;
            RGBA_CACHE[key] = res;
            return res;
        }
        return hex;
    }

    function resizeCanvas() {
        if (!orbitCanvas) return;
        // True unclipped infinite full-width & full-height canvas
        const w = window.innerWidth || document.documentElement.clientWidth || 1200;
        const h = Math.max(760, window.innerHeight || 800);
        
        orbitCanvas.width = w;
        orbitCanvas.height = h;
    }

    function handleCanvasClick(e) {
        if (!orbitCanvas || !window.getFilteredOrbitRoster) return;
        const rect = orbitCanvas.getBoundingClientRect();
        const clickX = e.clientX - rect.left;
        const clickY = e.clientY - rect.top;
        const W = orbitCanvas.width || 800;
        const H = orbitCanvas.height || 500;
        const isMobile = W < 640;
        const centerX = W / 2;
        const centerY = isMobile ? H * 0.38 : H / 2;
        const activeRoster = window.getFilteredOrbitRoster();
        if (!activeRoster || activeRoster.length === 0) return;

        const minR = isMobile ? 55 : 90;
        const maxR = isMobile ? Math.max(minR + 60, centerX - 25) : Math.max(minR + 100, centerX - 55);
        const currentTimestamp = performance.now();

        for (let idx = 0; idx < activeRoster.length; idx++) {
            const tech = activeRoster[idx];
            const dynamicRadius = activeRoster.length === 1 
                ? (minR + maxR) / 2 
                : minR + (idx * ((maxR - minR) / Math.max(1, activeRoster.length - 1)));
            const offsets = window.TECH_RANDOM_OFFSETS || {};
            const basePhase = offsets[tech.id] || (idx * (Math.PI * 2 / Math.max(1, activeRoster.length)));
            const currentAngle = basePhase + (currentTimestamp * 0.00015);
            const pos = project3D(dynamicRadius, currentAngle, centerX, centerY, orbitZoom, isMobile);
            const hitThreshold = Math.max(isMobile ? 24 : 28, 42 * pos.depthScale);
            if (Math.hypot(clickX - pos.x, clickY - pos.y) < hitThreshold) {
                if (window.selectHeroTech) window.selectHeroTech(tech.id);
                break;
            }
        }
    }

    // Touch Pinch Gesture Handlers (Blocks native browser page scaling, zooms only canvas)
    let initialPinchDist = null;
    let initialPinchZoom = 1.0;

    function handleTouchStart(e) {
        if (e.touches.length >= 2) {
            e.preventDefault();
            initialPinchDist = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
            );
            initialPinchZoom = targetOrbitZoom;
        }
    }

    function handleTouchMove(e) {
        if (e.touches.length >= 2 && initialPinchDist) {
            e.preventDefault();
            const currentDist = Math.hypot(
                e.touches[0].clientX - e.touches[1].clientX,
                e.touches[0].clientY - e.touches[1].clientY
            );
            const factor = currentDist / Math.max(1, initialPinchDist);
            setZoom(initialPinchZoom * factor);
        }
    }

    function handleTouchEnd(e) {
        if (e.touches.length < 2) {
            initialPinchDist = null;
        }
    }

    function renderOrbitFrame(timestamp) {
        if (!timestamp) timestamp = performance.now();

        const orbitView = document.getElementById('view-orbital-mode');
        if (!orbitView || orbitView.classList.contains('hidden')) {
            animationFrameId = requestAnimationFrame(renderOrbitFrame);
            return;
        }

        try {
            const W = orbitCanvas.width || 800;
            const H = orbitCanvas.height || 500;
            const isMobile = W < 640;
            const centerX = W / 2;
            const centerY = isMobile ? H * 0.38 : H / 2;

            // Smooth Zoom Interpolation (60 FPS Easing)
            orbitZoom += (targetOrbitZoom - orbitZoom) * 0.1;

            // 1. Transparent clean clear
            ctx.clearRect(0, 0, W, H);

            // 2. Central Pulsar Wave Ring
            const pPhase = (timestamp * 0.0004) % 1;
            const pRadius = pPhase * (centerX * (isMobile ? 0.7 : 0.8)) * orbitZoom;
            const pAlpha = (1 - pPhase) * 0.25;
            if (pAlpha > 0.01 && pRadius > 2) {
                ctx.save();
                ctx.translate(centerX, centerY);
                ctx.rotate(ROTATION_AXIS_TILT);
                ctx.beginPath();
                ctx.ellipse(0, 0, pRadius, pRadius * TILT_INCLINATION, 0, 0, Math.PI * 2);
                ctx.strokeStyle = `rgba(6, 182, 212, ${pAlpha.toFixed(2)})`;
                ctx.lineWidth = 1.2;
                ctx.stroke();
                ctx.restore();
            }

            const activeRoster = window.getFilteredOrbitRoster ? window.getFilteredOrbitRoster() : [];
            const minR = isMobile ? 55 : 90;
            const maxR = isMobile ? Math.max(minR + 60, centerX - 25) : Math.max(minR + 100, centerX - 55);
            const rosterLen = activeRoster.length;

            // 3. Render Orbit Ellipse Tracks
            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(ROTATION_AXIS_TILT);

            for (let idx = 0; idx < rosterLen; idx++) {
                const tech = activeRoster[idx];
                const dynamicRadius = (rosterLen === 1 
                    ? (minR + maxR) / 2 
                    : minR + (idx * ((maxR - minR) / Math.max(1, rosterLen - 1)))) * orbitZoom;
                
                ctx.beginPath();
                ctx.ellipse(0, 0, dynamicRadius, dynamicRadius * TILT_INCLINATION, 0, 0, Math.PI * 2);
                const isSelected = window.selectedTech && tech.id === window.selectedTech.id;
                ctx.strokeStyle = isSelected ? 'rgba(56, 189, 248, 0.85)' : 'rgba(148, 163, 184, 0.18)';
                ctx.lineWidth = isSelected ? 2 : 1;
                if (isSelected) ctx.setLineDash([6, 6]); else ctx.setLineDash([]);
                ctx.stroke();
            }
            ctx.restore();

            // 4. Calculate Planet Coordinates & Trails
            const planetNodes = [];
            for (let idx = 0; idx < rosterLen; idx++) {
                const tech = activeRoster[idx];
                const dynamicRadius = rosterLen === 1 
                    ? (minR + maxR) / 2 
                    : minR + (idx * ((maxR - minR) / Math.max(1, rosterLen - 1)));
                const offsets = window.TECH_RANDOM_OFFSETS || {};
                const basePhase = offsets[tech.id] || (idx * (Math.PI * 2 / Math.max(1, rosterLen)));
                const currentAngle = basePhase + (timestamp * 0.00015);
                const pos = project3D(dynamicRadius, currentAngle, centerX, centerY, orbitZoom, isMobile);
                
                if (!PLANET_TRAILS[tech.id]) PLANET_TRAILS[tech.id] = [];
                const tr = PLANET_TRAILS[tech.id];
                tr.push({ x: pos.x, y: pos.y });
                if (tr.length > TRAIL_MAX) tr.shift();
                
                planetNodes.push({ tech, x: pos.x, y: pos.y, zDepth: pos.zDepth, depthScale: pos.depthScale });
            }

            // 5. Comet Trails
            for (let idx = 0; idx < planetNodes.length; idx++) {
                const node = planetNodes[idx];
                const trail = PLANET_TRAILS[node.tech.id];
                if (!trail || trail.length < 2) continue;
                
                ctx.strokeStyle = colorToRgba(node.tech.color || '#38bdf8', 0.25);
                ctx.lineWidth = (isMobile ? 1.2 : 1.8) * Math.min(1.5, orbitZoom);
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(trail[0].x, trail[0].y);
                for (let i = 1; i < trail.length; i++) {
                    ctx.lineTo(trail[i].x, trail[i].y);
                }
                ctx.stroke();
            }

            // 6. Central Core Star
            const baseCore = isMobile ? 18 : 28;
            const coreRadius = Math.max(12, baseCore * Math.min(1.3, Math.max(0.6, orbitZoom)));
            const coreOrb = ctx.createRadialGradient(centerX - 3, centerY - 3, 2, centerX, centerY, coreRadius);
            coreOrb.addColorStop(0, '#ffffff');
            coreOrb.addColorStop(0.35, '#38bdf8');
            coreOrb.addColorStop(0.8, '#1d4ed8');
            coreOrb.addColorStop(1, '#0f172a');
            ctx.fillStyle = coreOrb;
            ctx.beginPath();
            ctx.arc(centerX, centerY, coreRadius, 0, Math.PI * 2);
            ctx.fill();

            if (coreRadius > 15) {
                ctx.fillStyle = '#ffffff';
                ctx.font = `bold ${isMobile ? 7.5 : 9}px Plus Jakarta Sans, sans-serif`;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('CYBERNOVA', centerX, centerY - 3);
                ctx.font = `bold ${isMobile ? 6 : 7}px monospace`;
                ctx.fillStyle = '#a5f3fc';
                const cat = window.orbitCategoryFilter || 'all';
                ctx.fillText(cat === 'all' ? 'GALAXY' : cat.toUpperCase(), centerX, centerY + (isMobile ? 6 : 8));
            }

            // 7. Planet Nodes (Z-Sorted)
            planetNodes.sort((a, b) => a.zDepth - b.zDepth);
            const iconImages = window.TECH_ICON_IMAGES || {};

            for (let idx = 0; idx < planetNodes.length; idx++) {
                const { tech, x, y, zDepth, depthScale } = planetNodes[idx];
                const baseRadius = isMobile ? 12 : 18;
                const nodeRadius = Math.max(isMobile ? 6 : 8, baseRadius * depthScale);
                const isSelected = window.selectedTech && tech.id === window.selectedTech.id;
                const depthOpacity = Math.max(0.45, 0.5 + ((zDepth + 1) * 0.25));

                // Planet sphere
                ctx.fillStyle = isSelected ? '#38bdf8' : (zDepth > 0 ? '#f8fafc' : '#cbd5e1');
                ctx.beginPath();
                ctx.arc(x, y, nodeRadius, 0, Math.PI * 2);
                ctx.fill();

                ctx.strokeStyle = isSelected ? '#38bdf8' : 'rgba(148, 163, 184, 0.6)';
                ctx.lineWidth = isSelected ? (isMobile ? 1.8 : 2.2) : 1;
                ctx.stroke();

                // Icon / text
                const iconImg = iconImages[tech.id];
                const iconDrawSize = nodeRadius * 1.3;
                if (iconImg && iconImg.complete && iconImg.naturalWidth !== 0) {
                    ctx.save();
                    ctx.globalAlpha = depthOpacity;
                    ctx.drawImage(iconImg, x - iconDrawSize / 2, y - iconDrawSize / 2, iconDrawSize, iconDrawSize);
                    ctx.restore();
                } else {
                    ctx.fillStyle = tech.color || '#2563eb';
                    ctx.font = `bold ${Math.max(5, (isMobile ? 7 : 9) * depthScale)}px monospace`;
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(tech.shortName ? tech.shortName.substring(0, 3) : 'TEC', x, y);
                }

                // Label badge
                const labelFontSize = Math.max(isMobile ? 6 : 7, (isMobile ? 7.5 : 9) * depthScale);
                ctx.font = `bold ${labelFontSize}px monospace`;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                const textWidth = ctx.measureText(tech.shortName || tech.name).width;
                const lH = (isMobile ? 10 : 12) * depthScale;
                const lX = x - textWidth / 2 - 3;
                const lY = y + nodeRadius + 3;

                ctx.fillStyle = isSelected ? '#0ea5e9' : 'rgba(15, 23, 42, 0.85)';
                ctx.fillRect(lX, lY, textWidth + 6, lH);

                ctx.fillStyle = '#ffffff';
                ctx.fillText(tech.shortName || tech.name, x, lY + lH / 2);
            }

        } catch (err) {
            console.error('Orbit canvas render loop error:', err);
        }

        animationFrameId = requestAnimationFrame(renderOrbitFrame);
    }

    function setupZoomControls() {
        const inBtn = document.getElementById('orbit-zoom-in-btn');
        const outBtn = document.getElementById('orbit-zoom-out-btn');
        const resetBtn = document.getElementById('orbit-zoom-reset-btn');

        if (inBtn) inBtn.onclick = () => setZoom(targetOrbitZoom + 0.25);
        if (outBtn) outBtn.onclick = () => setZoom(targetOrbitZoom - 0.25);
        if (resetBtn) resetBtn.onclick = () => setZoom(1.0);
    }

    function initOrbitCanvas() {
        orbitCanvas = document.getElementById('orbit-canvas');
        if (!orbitCanvas) return;
        ctx = orbitCanvas.getContext('2d', { alpha: true, desynchronized: true });

        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();
        setupZoomControls();

        if (!orbitCanvasInitialized) {
            orbitCanvas.addEventListener('click', handleCanvasClick);
            
            // Pasang gesture listener langsung pada window & canvas dengan passive: false
            const attachTouch = (el) => {
                el.addEventListener('touchstart', (e) => {
                    const isOrbit = document.body.classList.contains('orbit-active-mode');
                    if (isOrbit && e.touches.length >= 2) handleTouchStart(e);
                }, { passive: false });

                el.addEventListener('touchmove', (e) => {
                    const isOrbit = document.body.classList.contains('orbit-active-mode');
                    if (isOrbit && e.touches.length >= 2) handleTouchMove(e);
                }, { passive: false });

                el.addEventListener('touchend', handleTouchEnd, { passive: true });
            };

            attachTouch(orbitCanvas);
            attachTouch(window);

            // Tangkap Touchpad Pinch Zoom (Browser mentranslasikan touchpad pinch sebagai WheelEvent + ctrlKey: true)
            window.addEventListener('wheel', (e) => {
                const isOrbit = document.body.classList.contains('orbit-active-mode');
                if (isOrbit && e.ctrlKey) {
                    e.preventDefault();
                    // Nilai deltaY pada pinch touchpad: negatif saat expand (zoom in), positif saat pinch in (zoom out)
                    const zoomDelta = -e.deltaY * 0.01;
                    setZoom(targetOrbitZoom + zoomDelta);
                }
            }, { passive: false });

            // Tangkap keyboard Ctrl + / Ctrl - / Ctrl 0 zoom shortcuts dalam mode orbit
            window.addEventListener('keydown', (e) => {
                const isOrbit = document.body.classList.contains('orbit-active-mode');
                if (isOrbit && (e.ctrlKey || e.metaKey)) {
                    if (e.key === '+' || e.key === '=') {
                        e.preventDefault();
                        setZoom(targetOrbitZoom + 0.25);
                    } else if (e.key === '-' || e.key === '_') {
                        e.preventDefault();
                        setZoom(targetOrbitZoom - 0.25);
                    } else if (e.key === '0') {
                        e.preventDefault();
                        setZoom(1.0);
                    }
                }
            });

            // Blokir gesture Safari / iOS
            window.addEventListener('gesturestart', (e) => {
                if (document.body.classList.contains('orbit-active-mode')) e.preventDefault();
            }, { passive: false });
            window.addEventListener('gesturechange', (e) => {
                if (document.body.classList.contains('orbit-active-mode')) {
                    e.preventDefault();
                    if (e.scale) setZoom(targetOrbitZoom * e.scale);
                }
            }, { passive: false });

            orbitCanvasInitialized = true;
            if (animationFrameId) cancelAnimationFrame(animationFrameId);
            animationFrameId = requestAnimationFrame(renderOrbitFrame);
        }
    }

    window.initOrbitCanvas = initOrbitCanvas;
    window.resizeOrbitCanvas = resizeCanvas;
})();
