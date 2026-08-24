// CyberNova Admin CRUD Controller: Projects, Tech Stack Skills, Team Members, and Users

// Load Data Portofolio & Team
async function loadAdminData() {
    try {
        // 1. Fetch Projects
        const resProj = await fetch('/api/v1/projects');
        const dataProj = await resProj.json();
        projectsData = dataProj.projects || [];
        const projBody = document.getElementById('projects-table-body');
        document.getElementById('stat-projects').innerText = dataProj.count || 0;
        document.getElementById('badge-nav-projects').innerText = dataProj.count || 0;

        if (projectsData.length > 0) {
            projBody.innerHTML = projectsData.map(p => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="p-5"><img src="${p.image}" class="w-14 h-14 rounded-2xl object-cover border border-slate-200 shadow-sm"></td>
                    <td class="p-5 font-extrabold text-slate-900 text-base">${p.title}</td>
                    <td class="p-5"><span class="text-xs font-extrabold text-blue-700 bg-blue-50 px-3 py-1.5 rounded-xl border border-blue-200">${p.tech_stack}</span></td>
                    <td class="p-5">${p.featured ? '<span class="text-xs font-black text-amber-700 bg-amber-100/90 px-3 py-1.5 rounded-xl border border-amber-200 uppercase">Featured</span>' : '-'}</td>
                    <td class="p-5 text-right space-x-2">
                        <a href="${p.demo_url}" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-100 inline-flex items-center gap-1.5 shadow-sm">
                            👁️ Demo
                        </a>
                        <button onclick="editProject(${p.id})" class="px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold hover:bg-blue-100 shadow-sm">
                            ✏️ Edit
                        </button>
                        <button onclick="deleteProject(${p.id})" class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-100 shadow-sm">
                            🗑️ Hapus
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            projBody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-400 font-medium">Belum ada proyek</td></tr>';
        }

        // 2. Fetch Skills / Tech Stack
        const resSkills = await fetch('/api/v1/skills');
        const dataSkills = await resSkills.json();
        skillsData = dataSkills.data || [];
        document.getElementById('stat-skills').innerText = skillsData.length;
        document.getElementById('badge-nav-skills').innerText = skillsData.length;
        renderAdminSkillsTable();

        // 3. Fetch Members & Core Leads
        const resMem = await fetch('/api/v1/team');
        const dataMem = await resMem.json();
        membersData = dataMem.members || [];
        
        const coreLeads = membersData.filter(m => m.is_core_lead || m.role.toLowerCase().includes('architect') || m.role.toLowerCase().includes('lead'));

        document.getElementById('stat-core-leads').innerText = coreLeads.length;
        document.getElementById('badge-nav-core').innerText = coreLeads.length;
        document.getElementById('stat-members').innerText = membersData.length;
        document.getElementById('badge-nav-members').innerText = membersData.length;

        // Render Core Leads Container
        const coreContainer = document.getElementById('core-lead-container');
        if (coreContainer) {
            if (coreLeads.length > 0) {
                coreContainer.innerHTML = coreLeads.map(m => `
                    <div class="p-6 rounded-2xl bg-white border-2 border-amber-300 shadow-md flex items-start justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <img src="${m.avatar}" class="w-16 h-16 rounded-2xl object-cover border-2 border-amber-400 shadow-md">
                            <div>
                                <h4 class="text-lg font-black text-slate-900">${m.name}</h4>
                                <span class="text-xs font-bold text-amber-800 bg-amber-100 px-2.5 py-1 rounded-lg border border-amber-300 inline-block mt-1">${m.role}</span>
                                <p class="text-xs text-slate-600 font-medium mt-2 line-clamp-2">${m.bio}</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <button onclick="editMember(${m.id})" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white font-extrabold text-xs hover:bg-amber-600 shadow-sm">✏️ Edit</button>
                            <button onclick="deleteMember(${m.id})" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 font-bold text-xs hover:bg-rose-100">🗑️ Hapus</button>
                        </div>
                    </div>
                `).join('');
            } else {
                coreContainer.innerHTML = '<div class="col-span-2 p-8 text-center text-slate-400 font-medium bg-white rounded-2xl border border-amber-200">Belum ada Personil Pengembang Utama yang diset. Klik "+ Tambah Pengembang Utama" di atas.</div>';
            }
        }

        // Render Regular Members Table
        const memBody = document.getElementById('members-table-body');
        if (membersData.length > 0) {
            memBody.innerHTML = membersData.map(m => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="p-5"><img src="${m.avatar}" class="w-12 h-12 rounded-2xl object-cover border border-slate-200 shadow-sm"></td>
                    <td class="p-5 font-extrabold text-slate-900 text-base">${m.name} ${m.is_core_lead ? '<span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded">Core</span>' : ''}</td>
                    <td class="p-5"><span class="text-xs font-extrabold text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-200">${m.role}</span></td>
                    <td class="p-5 text-xs text-slate-600 max-w-sm truncate font-medium">${m.bio}</td>
                    <td class="p-5 text-right space-x-2">
                        <button onclick="viewMember(${m.id})" class="px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-200 inline-flex items-center gap-1.5 shadow-sm">
                            👁️ Detail
                        </button>
                        <button onclick="editMember(${m.id})" class="px-4 py-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold hover:bg-indigo-100 shadow-sm">
                            ✏️ Edit
                        </button>
                        <button onclick="deleteMember(${m.id})" class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-100 shadow-sm">
                            🗑️ Hapus
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            memBody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-400 font-medium">Belum ada personil</td></tr>';
        }

        // 4. Fetch Users (Kelola Pengguna)
        try {
            const resUsers = await authFetch('/api/v1/admin/users');
            const dataUsers = await resUsers.json();
            usersData = dataUsers.users || [];
            
            const statUsersEl = document.getElementById('stat-users');
            if (statUsersEl) statUsersEl.innerText = usersData.length;
            const badgeUsersEl = document.getElementById('badge-nav-users');
            if (badgeUsersEl) badgeUsersEl.innerText = usersData.length;

            const userBody = document.getElementById('users-table-body');
            if (userBody) {
                if (usersData.length > 0) {
                    userBody.innerHTML = usersData.map(u => {
                        const isSuper = u.role === 'superadmin' || u.username === 'superuser';
                        const roleBadge = isSuper 
                            ? '<span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 border border-amber-300 text-xs font-black">👑 Super Administrator</span>'
                            : (u.role === 'admin' 
                                ? '<span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-extrabold">🛡️ Administrator</span>'
                                : '<span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 text-xs font-bold">✍️ Editor Konten</span>');
                        
                        const statusBadge = u.is_active 
                            ? '<span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-extrabold flex items-center gap-1.5 w-fit"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Aktif</span>'
                            : '<span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold w-fit">🔴 Nonaktif</span>';

                        return `
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="p-5 font-mono text-xs font-bold text-slate-400">#${u.id}</td>
                                <td class="p-5 font-black text-slate-900 text-sm">
                                    @${u.username}
                                    ${isSuper ? '<span class="ml-1.5 text-[10px] font-black px-1.5 py-0.5 rounded bg-amber-500 text-white">ROOT</span>' : ''}
                                </td>
                                <td class="p-5">
                                    <div class="font-extrabold text-slate-900">${u.full_name || '-'}</div>
                                    <div class="text-xs text-slate-500 font-mono">${u.email}</div>
                                </td>
                                <td class="p-5">${roleBadge}</td>
                                <td class="p-5">${statusBadge}</td>
                                <td class="p-5 font-mono text-xs text-emerald-600 font-bold">
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200">BCrypt Hash (Secured)</span>
                                </td>
                                <td class="p-5 text-right space-x-2">
                                    <button onclick="editUser(${u.id})" class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-100 shadow-sm">
                                        ✏️ Edit / Password
                                    </button>
                                    ${!isSuper ? `
                                        <button onclick="deleteUser(${u.id}, '${u.username}')" class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-100 shadow-sm">
                                            🗑️ Hapus
                                        </button>
                                    ` : `
                                        <span class="text-xs text-slate-400 italic px-2">Dilindungi</span>
                                    `}
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    userBody.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-slate-400 font-medium">Belum ada pengguna terdaftar</td></tr>';
                }
            }
        } catch(uErr) {
            console.warn('Failed to load users:', uErr);
        }

    } catch (err) { console.error(err); }
}

// Tech Stack Table Filter & Render
function filterAdminSkills(cat) {
    currentAdminSkillFilter = cat;
    document.querySelectorAll('.admin-skill-filter-btn').forEach(b => {
        if (b.getAttribute('data-filter') === cat) {
            b.className = "admin-skill-filter-btn active px-4 py-2 rounded-xl text-xs font-black bg-blue-600 text-white shadow-sm";
        } else {
            b.className = "admin-skill-filter-btn px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200";
        }
    });
    renderAdminSkillsTable();
}

function renderAdminSkillsTable() {
    const tableBody = document.getElementById('skills-table-body');
    if (!tableBody) return;

    let filtered = skillsData;
    if (currentAdminSkillFilter !== 'all') {
        filtered = skillsData.filter(s => s.category === currentAdminSkillFilter);
    }

    if (filtered.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 font-medium">Belum ada modul teknologi pada kategori ini.</td></tr>';
        return;
    }

    tableBody.innerHTML = filtered.map(s => {
        let iconPreview = '';
        if (s.icon_image) {
            iconPreview = `<img src="${s.icon_image}" class="w-10 h-10 object-contain rounded-xl p-1 bg-white border border-slate-200 shadow-sm">`;
        } else if (s.icon_svg) {
            iconPreview = `<div class="w-10 h-10 rounded-xl p-1 bg-white border border-slate-200 flex items-center justify-center shadow-sm">${s.icon_svg}</div>`;
        } else {
            iconPreview = `<div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 font-black text-xs flex items-center justify-center">${s.short_name.substring(0,3)}</div>`;
        }

        return `
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="p-5">${iconPreview}</td>
                <td class="p-5">
                    <span class="font-black text-slate-900 text-base block">${s.name}</span>
                    <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200 mt-1 inline-block">${s.category}</span>
                </td>
                <td class="p-5">
                    <span class="text-xs font-extrabold text-slate-800 block">${s.role}</span>
                    <span class="text-[11px] text-slate-500 font-medium">${s.category_label || ''}</span>
                </td>
                <td class="p-5">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-3.5 h-3.5 rounded-full inline-block shadow-sm" style="background-color: ${s.color};"></span>
                        <span class="font-mono font-bold text-xs text-slate-700">${s.color}</span>
                    </div>
                    <span class="text-xs font-black text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded-lg border border-blue-200 font-mono">${s.proficiency}% Mastery</span>
                </td>
                <td class="p-5 text-xs text-slate-600 font-mono">${s.repo || '-'}</td>
                <td class="p-5 text-right space-x-2">
                    <button onclick="editSkill(${s.id})" class="px-4 py-2.5 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-800 text-xs font-bold hover:bg-cyan-100 shadow-sm">
                        ✏️ Edit
                    </button>
                    <button onclick="deleteSkill(${s.id})" class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-100 shadow-sm">
                        🗑️ Hapus
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

// Project Form Handlers
function openProjectModal() { 
    document.getElementById('proj-id').value = '';
    document.getElementById('project-form').reset();
    document.getElementById('proj-modal-title').innerText = 'Tambah Proyek Portofolio';
    document.getElementById('project-modal').classList.remove('hidden'); 
}
function closeProjectModal() { document.getElementById('project-modal').classList.add('hidden'); }

function editProject(id) {
    const p = projectsData.find(x => x.id === id);
    if (!p) return;
    document.getElementById('proj-id').value = p.id;
    document.getElementById('proj-title').value = p.title;
    document.getElementById('proj-slug').value = p.slug;
    document.getElementById('proj-desc').value = p.description;
    document.getElementById('proj-stack').value = p.tech_stack;
    document.getElementById('proj-demo').value = p.demo_url;
    document.getElementById('proj-image').value = p.image;
    document.getElementById('proj-featured').checked = p.featured;

    document.getElementById('proj-modal-title').innerText = 'Edit Proyek #' + id;
    document.getElementById('project-modal').classList.remove('hidden');
}

async function deleteProject(id) {
    if (confirm('Yakin ingin menghapus proyek ini?')) {
        await authFetch('/api/v1/admin/projects/' + id, { method: 'DELETE' });
        loadAdminData();
    }
}

// Tech Stack Form Handlers
function openSkillModal() {
    document.getElementById('skill-id').value = '';
    document.getElementById('skill-form').reset();
    document.getElementById('skill-color').value = '#00ADD8';
    document.getElementById('skill-color-picker').value = '#00ADD8';
    document.getElementById('skill-modal-title').innerText = 'Tambah Modul Teknologi';
    document.getElementById('skill-modal').classList.remove('hidden');
}
function closeSkillModal() { document.getElementById('skill-modal').classList.add('hidden'); }

function editSkill(id) {
    const s = skillsData.find(x => x.id === id);
    if (!s) return;
    document.getElementById('skill-id').value = s.id;
    document.getElementById('skill-name').value = s.name;
    document.getElementById('skill-short-name').value = s.short_name;
    document.getElementById('skill-slug').value = s.slug;
    document.getElementById('skill-category').value = s.category;
    document.getElementById('skill-category-label').value = s.category_label || '';
    document.getElementById('skill-role').value = s.role || '';
    document.getElementById('skill-proficiency').value = s.proficiency || 90;
    document.getElementById('skill-color').value = s.color || '#2563EB';
    document.getElementById('skill-color-picker').value = s.color || '#2563EB';
    document.getElementById('skill-order').value = s.order_seq || 1;
    document.getElementById('skill-icon-image').value = s.icon_image || '';
    document.getElementById('skill-icon-svg').value = s.icon_svg || '';
    document.getElementById('skill-desc').value = s.description || '';
    document.getElementById('skill-repo').value = s.repo || '';
    const stabEl = document.getElementById('skill-stability');
    const throughEl = document.getElementById('skill-throughput');
    const concEl = document.getElementById('skill-concurrency');
    if (stabEl) stabEl.value = s.stability || '99.9%';
    if (throughEl) throughEl.value = s.throughput || 'High';
    if (concEl) concEl.value = s.concurrency || 'Async';

    document.getElementById('skill-modal-title').innerText = 'Edit Modul: ' + s.name;
    document.getElementById('skill-modal').classList.remove('hidden');
}

async function deleteSkill(id) {
    if (confirm('Yakin ingin menghapus teknologi ini dari orbit & daftar skill?')) {
        await authFetch('/api/v1/admin/skills/' + id, { method: 'DELETE' });
        loadAdminData();
    }
}

// Team Member Form Handlers
function openCoreLeadModal() { openMemberModal(true); }
function openMemberModal(isCore = false) { 
    document.getElementById('mem-id').value = '';
    document.getElementById('member-form').reset();
    document.getElementById('mem-avatar').value = '';
    document.getElementById('mem-skills').value = '';
    const previewBox = document.getElementById('mem-avatar-preview-box');
    if (previewBox) previewBox.classList.add('hidden');
    
    document.getElementById('mem-core-lead').checked = isCore;
    document.getElementById('mem-modal-title').innerText = isCore ? '👑 Tambah Personil Pengembang Utama' : 'Tambah Personil Tim';
    document.getElementById('member-modal').classList.remove('hidden'); 
}
function closeMemberModal() { document.getElementById('member-modal').classList.add('hidden'); }

async function editMember(id) {
    const form = document.getElementById('member-form');
    if (form) form.reset();
    const skillsInput = document.getElementById('mem-skills');
    if (skillsInput) skillsInput.value = '';
    const previewBox = document.getElementById('mem-avatar-preview-box');
    if (previewBox) previewBox.classList.add('hidden');

    let m = null;
    try {
        const res = await fetch('/api/v1/team');
        const json = await res.json();
        if (json.members && json.members.length > 0) {
            membersData = json.members;
            m = json.members.find(x => Number(x.id) === Number(id));
        }
    } catch(e) {
        m = membersData.find(x => Number(x.id) === Number(id));
    }

    if (!m) {
        alert('Data personil tidak ditemukan!');
        return;
    }

    document.getElementById('mem-id').value = m.id;
    document.getElementById('mem-name').value = m.name || '';
    document.getElementById('mem-email').value = m.email || '';
    document.getElementById('mem-role').value = m.role || '';
    document.getElementById('mem-bio').value = m.bio || '';
    document.getElementById('mem-avatar').value = m.avatar || '';
    document.getElementById('mem-core-lead').checked = Boolean(m.is_core_lead);

    const previewImg = document.getElementById('mem-avatar-preview');
    if (previewBox && previewImg && m.avatar) {
        previewImg.src = m.avatar;
        previewBox.classList.remove('hidden');
    }

    let skillsText = '';
    if (m.skills && Array.isArray(m.skills)) {
        skillsText = m.skills.map(s => (s && s.name ? s.name : s)).filter(Boolean).join(', ');
    }
    
    document.getElementById('mem-modal-title').innerText = 'Edit Personil: ' + (m.name || ('#' + id));
    document.getElementById('member-modal').classList.remove('hidden');

    const applyValues = () => {
        const elSkills = document.getElementById('mem-skills');
        if (elSkills) {
            elSkills.value = skillsText;
            elSkills.defaultValue = skillsText;
        }
    };
    applyValues();
    setTimeout(applyValues, 50);
}

function viewMember(id) {
    const m = membersData.find(x => Number(x.id) === Number(id));
    if (!m) return;
    const skillsHtml = (m.skills && m.skills.length > 0) ? `
        <div class="mt-4 pt-3 border-t border-slate-100 text-left">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Keahlian Utama:</span>
            <div class="flex flex-wrap gap-1.5">
                ${m.skills.map(s => `<span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-100">${s.name}</span>`).join('')}
            </div>
        </div>
    ` : '';

    document.getElementById('view-modal-content').innerHTML = `
        <div class="text-center">
            <img src="${m.avatar}" class="w-24 h-24 rounded-3xl mx-auto object-cover border-2 border-amber-500 mb-4 shadow-lg">
            <h3 class="text-2xl font-black text-slate-900">${m.name}</h3>
            <span class="text-xs font-extrabold text-amber-900 bg-amber-100 px-3.5 py-1.5 rounded-full border border-amber-300 inline-block mt-2">${m.role} ${m.is_core_lead ? '(Core Lead)' : ''}</span>
            <p class="text-slate-600 text-sm mt-4 text-left leading-relaxed font-medium">${m.bio}</p>
            ${skillsHtml}
        </div>
    `;
    document.getElementById('view-modal').classList.remove('hidden');
}
function closeViewModal() { document.getElementById('view-modal').classList.add('hidden'); }

async function deleteMember(id) {
    if (confirm('Yakin ingin menghapus personil ini?')) {
        await authFetch('/api/v1/admin/members/' + id, { method: 'DELETE' });
        loadAdminData();
    }
}

// User Admin Management Handlers
function openUserModal() {
    document.getElementById('user-id').value = '';
    document.getElementById('user-form').reset();
    document.getElementById('user-password').required = true;
    document.getElementById('user-pass-hint').innerText = '(Wajib diisi untuk akun baru)';
    document.getElementById('user-modal-title').innerText = 'Tambah Pengguna Baru';
    document.getElementById('user-modal').classList.remove('hidden');
}
function closeUserModal() { document.getElementById('user-modal').classList.add('hidden'); }

function editUser(id) {
    const u = usersData.find(x => Number(x.id) === Number(id));
    if (!u) return;

    document.getElementById('user-id').value = u.id;
    document.getElementById('user-username').value = u.username || '';
    document.getElementById('user-fullname').value = u.full_name || '';
    document.getElementById('user-email').value = u.email || '';
    document.getElementById('user-password').value = '';
    document.getElementById('user-password').required = false;
    document.getElementById('user-pass-hint').innerText = '(Kosongkan jika tidak ingin mengganti kata sandi)';
    document.getElementById('user-role').value = u.role || 'admin';
    document.getElementById('user-active').value = String(Boolean(u.is_active));

    document.getElementById('user-modal-title').innerText = 'Edit Pengguna: @' + u.username;
    document.getElementById('user-modal').classList.remove('hidden');
}

async function deleteUser(id, username) {
    if (username === 'superuser') {
        alert('⚠️ Akun superuser utama dilindungi dan tidak dapat dihapus!');
        return;
    }
    if (confirm(`Yakin ingin menghapus pengguna @${username}?`)) {
        try {
            const res = await authFetch('/api/v1/admin/users/' + id, { method: 'DELETE' });
            const data = await res.json();
            if (res.ok) {
                loadAdminData();
            } else {
                alert('❌ Gagal: ' + (data.error || 'Tidak dapat menghapus user'));
            }
        } catch(err) {
            console.error('Error deleting user:', err);
        }
    }
}

// Bind Form Submits
document.addEventListener('DOMContentLoaded', () => {
    // Project Submit
    document.getElementById('project-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('proj-id').value;
        const fileInput = document.getElementById('proj-file-input');
        const fallbackUrl = document.getElementById('proj-image').value;
        const finalImageUrl = await uploadFileIfNeeded(fileInput, fallbackUrl);

        const payload = {
            title: document.getElementById('proj-title').value,
            slug: document.getElementById('proj-slug').value,
            description: document.getElementById('proj-desc').value,
            tech_stack: document.getElementById('proj-stack').value,
            demo_url: document.getElementById('proj-demo').value,
            image: finalImageUrl || 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800',
            featured: document.getElementById('proj-featured').checked
        };

        const url = id ? '/api/v1/admin/projects/' + id : '/api/v1/admin/projects';
        const method = id ? 'PUT' : 'POST';

        const res = await authFetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (res.ok) {
            closeProjectModal();
            loadAdminData();
        } else { alert('Gagal menyimpan proyek'); }
    });

    // Skill Submit
    document.getElementById('skill-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('skill-id').value;
        const fileInput = document.getElementById('skill-file-input');
        const fallbackUrl = document.getElementById('skill-icon-image').value;
        const finalIconUrl = await uploadFileIfNeeded(fileInput, fallbackUrl);

        const proficiencyVal = parseInt(document.getElementById('skill-proficiency').value, 10);
        const orderVal = parseInt(document.getElementById('skill-order').value, 10);

        const payload = {
            name: document.getElementById('skill-name').value,
            short_name: document.getElementById('skill-short-name').value || document.getElementById('skill-name').value,
            slug: document.getElementById('skill-slug').value,
            category: document.getElementById('skill-category').value,
            category_label: document.getElementById('skill-category-label').value,
            role: document.getElementById('skill-role').value,
            proficiency: isNaN(proficiencyVal) ? 90 : proficiencyVal,
            stability: document.getElementById('skill-stability') ? document.getElementById('skill-stability').value : '99.9%',
            throughput: document.getElementById('skill-throughput') ? document.getElementById('skill-throughput').value : 'High',
            concurrency: document.getElementById('skill-concurrency') ? document.getElementById('skill-concurrency').value : 'Async',
            color: document.getElementById('skill-color').value || '#2563EB',
            order_seq: isNaN(orderVal) ? 1 : orderVal,
            icon_image: finalIconUrl || '',
            icon_svg: document.getElementById('skill-icon-svg').value || '',
            description: document.getElementById('skill-desc').value || '',
            repo: document.getElementById('skill-repo').value || ''
        };

        const url = id ? '/api/v1/admin/skills/' + id : '/api/v1/admin/skills';
        const method = id ? 'PUT' : 'POST';

        try {
            const res = await authFetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            if (res.ok) {
                closeSkillModal();
                loadAdminData();
            } else {
                const errBody = await res.json().catch(() => ({ message: 'Unknown error' }));
                alert(`Gagal menyimpan modul teknologi\nStatus: ${res.status}\nDetail: ${errBody.message || JSON.stringify(errBody)}`);
            }
        } catch (err) {
            alert('Gagal menyimpan: ' + err.message);
        }
    });

    // Member Submit
    document.getElementById('member-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('mem-id').value;
        const fileInput = document.getElementById('mem-file-input');
        const fallbackUrl = document.getElementById('mem-avatar').value;
        const finalAvatarUrl = await uploadFileIfNeeded(fileInput, fallbackUrl);

        const payload = {
            name: document.getElementById('mem-name').value,
            email: document.getElementById('mem-email').value,
            role: document.getElementById('mem-role').value,
            bio: document.getElementById('mem-bio').value,
            skills_list: document.getElementById('mem-skills').value,
            is_core_lead: document.getElementById('mem-core-lead').checked,
            avatar: finalAvatarUrl || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=300'
        };

        const url = id ? '/api/v1/admin/members/' + id : '/api/v1/admin/members';
        const method = id ? 'PUT' : 'POST';

        const res = await authFetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (res.ok) {
            closeMemberModal();
            loadAdminData();
        } else { alert('Gagal menyimpan personil'); }
    });

    // User Submit
    document.getElementById('user-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('user-id').value;
        const payload = {
            username: document.getElementById('user-username').value,
            full_name: document.getElementById('user-fullname').value,
            email: document.getElementById('user-email').value,
            password: document.getElementById('user-password').value,
            role: document.getElementById('user-role').value,
            is_active: document.getElementById('user-active').value === 'true'
        };

        const url = id ? '/api/v1/admin/users/' + id : '/api/v1/admin/users';
        const method = id ? 'PUT' : 'POST';

        try {
            const res = await authFetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (res.ok) {
                closeUserModal();
                loadAdminData();
                alert(id ? '✅ Data pengguna berhasil diperbarui!' : '✅ Pengguna baru berhasil ditambahkan!');
            } else {
                alert('❌ Gagal: ' + (data.error || 'Terjadi kesalahan sistem'));
            }
        } catch (err) {
            console.error('Error saving user:', err);
        }
    });

    loadAdminData();
});
