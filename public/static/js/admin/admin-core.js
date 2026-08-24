// CyberNova Admin Core State & Utilities
const token = localStorage.getItem('cybernova_admin_token') || '';

let projectsData = [];
let membersData = [];
let skillsData = [];
let usersData = [];
let currentAdminSkillFilter = 'all';

// Centralized auth error handler
function handleAuthError(res, context) {
    if (res && res.status === 401) {
        console.warn('Auth 401 on endpoint:', context);
        return true;
    }
    return false;
}

// Authenticated fetch helper
async function authFetch(url, options = {}) {
    const res = await fetch(url, {
        ...options,
        headers: {
            ...options.headers,
            'Authorization': 'Bearer ' + token
        }
    });
    if (res.status === 401) {
        handleAuthError(res, url);
    }
    return res;
}

// Upload file helper
async function uploadFileIfNeeded(fileInput, fallbackUrl) {
    if (fileInput && fileInput.files && fileInput.files[0]) {
        const formData = new FormData();
        formData.append('image', fileInput.files[0]);

        try {
            const res = await authFetch('/api/v1/admin/upload', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (res.ok && data.file_url) {
                return data.file_url;
            }
        } catch (err) {
            console.warn('Upload failed, using fallback:', err.message);
        }
    }
    return fallbackUrl;
}

// Tab Switching Controller
let sentinelPollInterval = null;

function switchTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    const target = document.getElementById('tab-' + tabId);
    if (target) target.classList.remove('hidden');

    const navs = ['overview', 'core-lead', 'projects', 'skills', 'members', 'monitoring', 'users'];
    navs.forEach(n => {
        const btn = document.getElementById('nav-' + n);
        if (btn) {
            if (n === tabId) {
                btn.className = "w-full flex items-center justify-between px-5 py-3.5 rounded-2xl text-xs font-extrabold transition-all text-white bg-blue-600 shadow-md shadow-blue-500/20";
            } else {
                btn.className = "w-full flex items-center justify-between px-5 py-3.5 rounded-2xl text-xs font-extrabold transition-all text-slate-600 hover:text-slate-900 hover:bg-slate-50";
            }
        }
    });

    if (sentinelPollInterval) {
        clearInterval(sentinelPollInterval);
        sentinelPollInterval = null;
    }

    if (tabId === 'monitoring') {
        loadSentinelData();
        sentinelPollInterval = setInterval(() => {
            loadSentinelData(true);
        }, 5000);
    }
}

// Logout Action
document.addEventListener('DOMContentLoaded', () => {
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
            try {
                await fetch('/api/v1/auth/logout', {
                    method: 'POST',
                    headers: { 'Authorization': 'Bearer ' + token }
                });
            } catch(e) {
                console.warn('Logout notification error:', e);
            }
            localStorage.removeItem('cybernova_admin_token');
            localStorage.removeItem('cybernova_admin_user');
            window.location.href = '/admin/login';
        });
    }

    const colorPicker = document.getElementById('skill-color-picker');
    const colorText = document.getElementById('skill-color');
    if (colorPicker && colorText) {
        colorPicker.addEventListener('input', (e) => colorText.value = e.target.value.toUpperCase());
        colorText.addEventListener('input', (e) => {
            if (/^#[0-9A-F]{6}$/i.test(e.target.value)) {
                colorPicker.value = e.target.value;
            }
        });
    }
});
