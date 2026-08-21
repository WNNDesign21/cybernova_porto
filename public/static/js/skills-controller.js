/**
 * CyberNova Portfolio - Skills & Hero Matrix Controller
 * State management, data loading, and interactive inspector UI
 */

window.TECH_HERO_ROSTER = [];
window.selectedTech = null;
window.currentFilter = 'all';
window.orbitCategoryFilter = 'all';
window.TECH_ICON_IMAGES = {};
window.TECH_RANDOM_OFFSETS = {};

function updateTechIcons() {
    window.TECH_HERO_ROSTER.forEach((tech, i) => {
        const idStr = String(tech.id);
        const code = idStr.charCodeAt(0) || i;
        window.TECH_RANDOM_OFFSETS[tech.id] = (i * 2.399963 + (code * 0.73)) % (Math.PI * 2);

        if (tech.iconImage) {
            const img = new Image();
            img.src = tech.iconImage;
            window.TECH_ICON_IMAGES[tech.id] = img;
        } else if (tech.icon) {
            let svgStr = tech.icon;
            if (!svgStr.includes('xmlns=')) {
                svgStr = svgStr.replace('<svg ', '<svg xmlns="http://www.w3.org/2000/svg" ');
            }
            if (!svgStr.includes('width=')) {
                svgStr = svgStr.replace('<svg ', '<svg width="64" height="64" ');
            }
            const encodedSvg = encodeURIComponent(svgStr)
                .replace(/'/g, '%27')
                .replace(/"/g, '%22');
            const dataUri = `data:image/svg+xml;utf8,${encodedSvg}`;
            const img = new Image();
            img.src = dataUri;
            window.TECH_ICON_IMAGES[tech.id] = img;
        }
    });
}

function renderHeroRoster() {
    const rosterGrid = document.getElementById('hero-roster-grid');
    if (!rosterGrid) return;
    let filtered = window.TECH_HERO_ROSTER;
    if (window.currentFilter !== 'all') {
        filtered = filtered.filter(t => t.category === window.currentFilter);
    }

    rosterGrid.innerHTML = filtered.map(tech => {
        let iconDisplay = '';
        if (tech.iconImage) {
            iconDisplay = `<img src="${tech.iconImage}" class="w-full h-full object-contain">`;
        } else if (tech.icon) {
            iconDisplay = tech.icon;
        } else {
            iconDisplay = `<span class="font-black text-xs text-blue-600">${tech.shortName.substring(0,3)}</span>`;
        }

        return `
            <div class="hero-slot-card p-3.5 rounded-2xl flex flex-col items-center justify-between text-center relative ${window.selectedTech && tech.id === window.selectedTech.id ? 'active-selected' : ''}" onclick="selectHeroTech('${tech.id}')">
                <div class="w-12 h-12 mb-2 flex items-center justify-center p-2 rounded-xl bg-slate-50 border border-slate-100">
                    ${iconDisplay}
                </div>
                <span class="text-xs font-black text-slate-900 leading-tight block mb-1">${tech.name}</span>
                <span class="text-[10px] font-mono font-extrabold text-blue-600">${tech.proficiency}%</span>
            </div>
        `;
    }).join('');
}

function selectHeroTech(id) {
    const found = window.TECH_HERO_ROSTER.find(t => t.id === id);
    if (!found) return;
    window.selectedTech = found;

    let iconDisplay = '';
    if (found.iconImage) {
        iconDisplay = `<img src="${found.iconImage}" class="w-full h-full object-contain p-1">`;
    } else if (found.icon) {
        iconDisplay = found.icon;
    } else {
        iconDisplay = `<span class="font-black text-base text-blue-600">${found.shortName.substring(0,3)}</span>`;
    }

    // Hero Inspector updates
    const inspIcon = document.getElementById('inspector-icon-container');
    if (inspIcon) inspIcon.innerHTML = iconDisplay;
    const inspBadge = document.getElementById('inspector-category-badge');
    if (inspBadge) inspBadge.innerText = found.categoryLabel || found.category.toUpperCase();
    const inspName = document.getElementById('inspector-name');
    if (inspName) inspName.innerText = found.name;
    const inspRole = document.getElementById('inspector-role');
    if (inspRole) inspRole.innerText = found.role;
    const inspProfText = document.getElementById('inspector-proficiency-text');
    if (inspProfText) inspProfText.innerText = found.proficiency + '%';
    const inspBar = document.getElementById('inspector-progress-bar');
    if (inspBar) inspBar.style.width = found.proficiency + '%';
    
    const s1 = document.getElementById('inspector-stat-1');
    const s2 = document.getElementById('inspector-stat-2');
    const s3 = document.getElementById('inspector-stat-3');
    if (s1) s1.innerText = found.stats ? found.stats.stability : '99.9%';
    if (s2) s2.innerText = found.stats ? found.stats.throughput : 'High';
    if (s3) s3.innerText = found.stats ? found.stats.concurrency : 'Async';
    
    const inspDesc = document.getElementById('inspector-desc');
    if (inspDesc) inspDesc.innerText = found.desc;
    const inspRepo = document.getElementById('inspector-repo');
    if (inspRepo) inspRepo.innerText = '📦 ' + (found.repo || 'CyberNova Production Core');

    // Orbit HUD updates
    const orbitIcon = document.getElementById('orbit-hud-icon');
    if (orbitIcon) orbitIcon.innerHTML = iconDisplay;
    const orbitName = document.getElementById('orbit-hud-name');
    if (orbitName) orbitName.innerText = found.name;
    const orbitCat = document.getElementById('orbit-hud-category');
    if (orbitCat) orbitCat.innerText = found.categoryLabel || found.category.toUpperCase();
    const orbitDesc = document.getElementById('orbit-hud-desc');
    if (orbitDesc) orbitDesc.innerText = found.desc;
    const orbitMastery = document.getElementById('orbit-hud-mastery');
    if (orbitMastery) orbitMastery.innerText = found.proficiency + '%';
    const orbitStability = document.getElementById('orbit-hud-stability');
    if (orbitStability) orbitStability.innerText = found.stats ? found.stats.stability : '99.9%';
    const orbitRepo = document.getElementById('orbit-hud-repo');
    if (orbitRepo) orbitRepo.innerText = found.repo || '-';

    renderHeroRoster();
}

window.selectHeroTech = selectHeroTech;

window.getFilteredOrbitRoster = function () {
    if (window.orbitCategoryFilter === 'all') {
        return window.TECH_HERO_ROSTER;
    }
    return window.TECH_HERO_ROSTER.filter(t => t.category === window.orbitCategoryFilter);
};

let isSwitchingMode = false;

function switchMode(mode) {
    if (isSwitchingMode) return;
    isSwitchingMode = true;

    const heroView = document.getElementById('view-hero-selection');
    const orbitView = document.getElementById('view-orbital-mode');
    const modeHeroBtn = document.getElementById('mode-hero-btn');
    const modeOrbitBtn = document.getElementById('mode-orbit-btn');
    const heroTitleSection = document.getElementById('hero-title-section');
    const sectionCompetencies = document.getElementById('section-competencies');
    const siteFooter = document.getElementById('site-footer');

    if (mode === 'hero') {
        // 1. Fade out Orbit Mode smoothly with subtle blur & scale
        orbitView.classList.add('mode-fade-out');
        orbitView.classList.remove('mode-fade-in');

        setTimeout(() => {
            document.body.classList.remove('orbit-active-mode');
            orbitView.classList.add('hidden');
            heroView.classList.remove('hidden');
            if (heroTitleSection) heroTitleSection.classList.remove('hidden');
            if (sectionCompetencies) sectionCompetencies.classList.remove('hidden');
            if (siteFooter) siteFooter.classList.remove('hidden');

            modeHeroBtn.classList.add('active', 'bg-blue-600', 'text-white');
            modeHeroBtn.classList.remove('text-slate-600', 'text-slate-300');
            modeOrbitBtn.classList.remove('active', 'bg-blue-600', 'text-white');
            modeOrbitBtn.classList.add('text-slate-600');
            modeOrbitBtn.classList.remove('text-slate-300');

            // 2. Fade in Hero Selection with ease
            requestAnimationFrame(() => {
                heroView.classList.remove('mode-fade-out');
                heroView.classList.add('mode-fade-in');
                if (heroTitleSection) heroTitleSection.classList.remove('mode-fade-out');
                if (sectionCompetencies) sectionCompetencies.classList.remove('mode-fade-out');
                if (siteFooter) siteFooter.classList.remove('mode-fade-out');
                isSwitchingMode = false;
            });
        }, 320);

    } else {
        // 1. Fade out Hero elements
        heroView.classList.add('mode-fade-out');
        if (heroTitleSection) heroTitleSection.classList.add('mode-fade-out');
        if (sectionCompetencies) sectionCompetencies.classList.add('mode-fade-out');
        if (siteFooter) siteFooter.classList.add('mode-fade-out');

        // Cinematic hyperspace burst if available
        if (window.triggerHyperspaceBurst) window.triggerHyperspaceBurst();

        setTimeout(() => {
            document.body.classList.add('orbit-active-mode');
            heroView.classList.add('hidden');
            if (heroTitleSection) heroTitleSection.classList.add('hidden');
            if (sectionCompetencies) sectionCompetencies.classList.add('hidden');
            if (siteFooter) siteFooter.classList.add('hidden');

            orbitView.classList.remove('hidden');
            orbitView.classList.add('mode-fade-out');

            modeOrbitBtn.classList.add('active', 'bg-blue-600', 'text-white');
            modeOrbitBtn.classList.remove('text-slate-600', 'text-slate-300');
            modeHeroBtn.classList.remove('active', 'bg-blue-600', 'text-white');
            modeHeroBtn.classList.add('text-slate-300');
            modeHeroBtn.classList.remove('text-slate-600');

            if (window.initOrbitCanvas) window.initOrbitCanvas();
            if (window.resizeOrbitCanvas) window.resizeOrbitCanvas();

            // 2. Cinematic reveal of 3D Orbit Galaxy
            requestAnimationFrame(() => {
                orbitView.classList.remove('mode-fade-out');
                orbitView.classList.add('mode-fade-in');
                setTimeout(() => { isSwitchingMode = false; }, 400);
            });
        }, 320);
    }
}

async function loadDynamicTechData() {
    try {
        const res = await fetch('/api/v1/skills');
        const data = await res.json();
        if (data && data.data && data.data.length > 0) {
            window.TECH_HERO_ROSTER = data.data.map(item => ({
                id: item.slug || String(item.id),
                name: item.name,
                shortName: item.short_name || item.name,
                category: item.category,
                categoryLabel: item.category_label || item.category.toUpperCase(),
                role: item.role,
                proficiency: item.proficiency || 90,
                stats: {
                    stability: item.stability || '99.9%',
                    throughput: item.throughput || 'High',
                    concurrency: item.concurrency || 'Async'
                },
                color: item.color || '#2563EB',
                orbitSpeed: 0.01, // Arah rotasi seragam searah untuk semua orbit
                icon: item.icon_svg || '',
                iconImage: item.icon_image || '',
                desc: item.description || '',
                repo: item.repo || ''
            }));
        }
    } catch (err) {
        console.error('Failed to fetch skills from API:', err);
    }

    if (window.TECH_HERO_ROSTER.length > 0) {
        updateTechIcons();
        selectHeroTech(window.TECH_HERO_ROSTER[0].id);
        renderHeroRoster();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Mode Buttons
    const modeHeroBtn = document.getElementById('mode-hero-btn');
    const modeOrbitBtn = document.getElementById('mode-orbit-btn');
    if (modeHeroBtn) modeHeroBtn.addEventListener('click', () => switchMode('hero'));
    if (modeOrbitBtn) modeOrbitBtn.addEventListener('click', () => switchMode('orbit'));

    const deepInspectBtn = document.getElementById('orbit-inspect-deep-btn');
    if (deepInspectBtn) deepInspectBtn.addEventListener('click', () => switchMode('hero'));

    // Hero Filters
    document.querySelectorAll('.hero-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.hero-filter-btn').forEach(b => {
                b.classList.remove('active', 'bg-blue-600', 'text-white');
                b.classList.add('text-slate-600', 'bg-white');
            });
            btn.classList.add('active', 'bg-blue-600', 'text-white');
            btn.classList.remove('text-slate-600', 'bg-white');
            window.currentFilter = btn.getAttribute('data-category');
            renderHeroRoster();
        });
    });

    // Orbit Filters
    document.querySelectorAll('.orbit-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.orbit-filter-btn').forEach(b => {
                b.classList.remove('active', 'bg-blue-600', 'text-white', 'shadow-sm');
                b.classList.add('text-slate-600');
            });
            btn.classList.add('active', 'bg-blue-600', 'text-white', 'shadow-sm');
            btn.classList.remove('text-slate-600');

            window.orbitCategoryFilter = btn.getAttribute('data-category');
            const filtered = window.getFilteredOrbitRoster();
            if (filtered.length > 0 && window.selectedTech && !filtered.some(t => t.id === window.selectedTech.id)) {
                selectHeroTech(filtered[0].id);
            }
        });
    });

    loadDynamicTechData();
    if (window.initOrbitCanvas) window.initOrbitCanvas();
});
