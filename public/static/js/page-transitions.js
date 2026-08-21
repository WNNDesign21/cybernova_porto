// CyberNova Ultra-Clean Seamless Smooth Fade Transition Engine
(function() {
    // 1. Inject Styles for Subtle, Clean, and Fluid Page Transition
    const style = document.createElement('style');
    style.id = 'cybernova-transition-styles';
    style.textContent = `
        /* Top Luxury Ambient Progress Bar */
        #page-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0%;
            background: linear-gradient(90deg, #2563eb, #6366f1, #f43f5e);
            background-size: 200% 100%;
            z-index: 999999;
            pointer-events: none;
            transition: width 0.28s cubic-bezier(0.25, 1, 0.5, 1), opacity 0.25s ease;
            box-shadow: 0 0 10px rgba(99, 102, 241, 0.5);
        }

        /* Clean, Invisible Blur Curtain - Completely Plain, Zero Distractions */
        #page-curtain {
            position: fixed;
            inset: 0;
            background: rgba(250, 251, 253, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            z-index: 999998;
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.28s cubic-bezier(0.16, 1, 0.3, 1);
        }

        #page-curtain.loaded {
            opacity: 0;
            pointer-events: none;
        }

        #page-curtain.exiting {
            opacity: 1;
            pointer-events: auto;
        }
    `;
    document.head.appendChild(style);

    // Create Minimal Nodes (Top Progress Line + Plain Clean Fade Veil)
    const progressBar = document.createElement('div');
    progressBar.id = 'page-progress-bar';
    document.body.appendChild(progressBar);

    const curtain = document.createElement('div');
    curtain.id = 'page-curtain';
    document.body.appendChild(curtain);

    // Smooth Page In on Load
    function enterPage() {
        progressBar.style.width = '75%';
        requestAnimationFrame(() => {
            progressBar.style.width = '100%';
            curtain.classList.add('loaded');
            setTimeout(() => {
                progressBar.style.opacity = '0';
                setTimeout(() => {
                    progressBar.style.width = '0%';
                }, 200);
            }, 180);
        });
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        enterPage();
    } else {
        window.addEventListener('DOMContentLoaded', enterPage);
    }

    // Intercept internal page navigation for Smooth Soft Exit
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (!link) return;

        const href = link.getAttribute('href');
        const target = link.getAttribute('target');

        // Check if internal navigation
        if (
            href && 
            !href.startsWith('#') && 
            !href.startsWith('javascript:') && 
            !href.startsWith('mailto:') && 
            !href.startsWith('tel:') && 
            (!target || target === '_self') &&
            !e.ctrlKey && 
            !e.metaKey && 
            !e.shiftKey
        ) {
            const currentOrigin = window.location.origin;
            const targetUrl = new URL(href, window.location.href);

            if (targetUrl.origin === currentOrigin && targetUrl.pathname !== window.location.pathname) {
                e.preventDefault();
                
                progressBar.style.opacity = '1';
                progressBar.style.width = '60%';
                curtain.classList.remove('loaded');
                curtain.classList.add('exiting');

                setTimeout(() => {
                    progressBar.style.width = '95%';
                    window.location.href = href;
                }, 180);
            }
        }
    });

    // Initialize Mobile Navigation Controller Globally Across All Pages
    function initGlobalMobileNav() {
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileDropdown = document.getElementById('mobile-menu-dropdown');
        const line1 = document.getElementById('hamburger-line-1');
        const line2 = document.getElementById('hamburger-line-2');
        const line3 = document.getElementById('hamburger-line-3');

        if (!mobileMenuBtn || !mobileDropdown) return;

        let isMobileMenuOpen = false;

        mobileMenuBtn.onclick = function(e) {
            e.stopPropagation();
            isMobileMenuOpen = !isMobileMenuOpen;

            if (isMobileMenuOpen) {
                mobileDropdown.classList.remove('max-h-0', 'opacity-0', 'pointer-events-none');
                mobileDropdown.classList.add('max-h-96', 'opacity-100', 'pointer-events-auto');
                if (line1 && line2 && line3) {
                    line1.style.transform = 'rotate(45deg) translate(2.5px, 2.5px)';
                    line2.style.opacity = '0';
                    line3.style.transform = 'rotate(-45deg) translate(2.5px, -2.5px)';
                }
            } else {
                mobileDropdown.classList.add('max-h-0', 'opacity-0', 'pointer-events-none');
                mobileDropdown.classList.remove('max-h-96', 'opacity-100', 'pointer-events-auto');
                if (line1 && line2 && line3) {
                    line1.style.transform = 'none';
                    line2.style.opacity = '1';
                    line3.style.transform = 'none';
                }
            }
        };

        // Close on click outside
        document.addEventListener('click', function(e) {
            if (isMobileMenuOpen && !mobileDropdown.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                isMobileMenuOpen = false;
                mobileDropdown.classList.add('max-h-0', 'opacity-0', 'pointer-events-none');
                mobileDropdown.classList.remove('max-h-96', 'opacity-100', 'pointer-events-auto');
                if (line1 && line2 && line3) {
                    line1.style.transform = 'none';
                    line2.style.opacity = '1';
                    line3.style.transform = 'none';
                }
            }
        });
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        initGlobalMobileNav();
    } else {
        window.addEventListener('DOMContentLoaded', initGlobalMobileNav);
    }

    // Real-Time Sentinel Visitor Heartbeat & Telemetry Beacon (Only for Public Visitor Pages)
    function sendSentinelPing() {
        try {
            // Jangan kirim ping jika sedang di halaman admin panel
            if (window.location.pathname.startsWith('/admin')) {
                return;
            }

            const beaconData = {
                path: window.location.pathname,
                referrer: document.referrer || '',
                title: document.title || '',
                width: window.innerWidth,
                height: window.innerHeight
            };
            
            if (navigator.sendBeacon) {
                const blob = new Blob([JSON.stringify(beaconData)], { type: 'application/json' });
                navigator.sendBeacon('/api/v1/sentinel-ping', blob);
            } else {
                fetch('/api/v1/sentinel-ping', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(beaconData),
                    keepalive: true
                }).catch(() => {});
            }
        } catch(e) {}
    }

    // Trigger on immediate page load
    sendSentinelPing();

    // Trigger heartbeat periodic ping while visitor stays on page (every 20s)
    setInterval(sendSentinelPing, 20000);

    // Handle browser Back/Forward cache (bfcache)
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            curtain.classList.add('loaded');
            curtain.classList.remove('exiting');
            progressBar.style.opacity = '0';
            progressBar.style.width = '0%';
            sendSentinelPing();
        }
    });
})();
