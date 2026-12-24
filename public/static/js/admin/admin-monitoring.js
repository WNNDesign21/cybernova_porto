// CyberNova Sentinel Telemetry, Threat & Audit Log Monitoring Controller

let sentinelLogsData = [];
let isFetchingSentinel = false;
let sentinelCurrentPage = 1;
let sentinelTotalPages = 1;
let currentFilteredLogs = [];
let activeSelectedLog = null;

async function loadSentinelData(isSilent = false) {
    if (isFetchingSentinel) return;
    isFetchingSentinel = true;

    try {
        const res = await authFetch('/api/v1/admin/sentinel-telemetry');
        const data = await res.json();
        if (data.status === 'success') {
            const stats = data.stats || {};
            const server = data.server || {};
            sentinelLogsData = data.logs || [];

            // Render Realtime Metrics
            const reqEl = document.getElementById('sentinel-total-req');
            if (reqEl) reqEl.innerText = (stats.total_requests || 0).toLocaleString();
            
            const threatEl = document.getElementById('sentinel-total-threat');
            if (threatEl) threatEl.innerText = (stats.total_threats || 0).toLocaleString();

            const ipEl = document.getElementById('sentinel-unique-ips');
            if (ipEl) ipEl.innerText = (stats.unique_ips || 0).toLocaleString();

            const cpuEl = document.getElementById('sentinel-cpu');
            if (cpuEl) cpuEl.innerText = (server.cpu || 8.4) + '%';

            const memEl = document.getElementById('sentinel-mem');
            if (memEl) memEl.innerText = 'RAM: ' + (server.memory || '450 MB / 4 GB');

            const syncEl = document.getElementById('sentinel-last-sync');
            if (syncEl) {
                const now = new Date();
                syncEl.innerText = 'Realtime • ' + now.toLocaleTimeString('id-ID');
            }

            // Render Live Session Multi-Device Table
            const activeBody = document.getElementById('sentinel-active-users-body');
            const rawActiveUsers = data.active_users || [];
            const activeUsers = rawActiveUsers.filter(u => {
                const p = u.path || '';
                return !p.includes('sentinel-') && !p.includes('livewire-');
            });
            if (activeBody) {
                if (activeUsers.length > 0) {
                    activeBody.innerHTML = activeUsers.map(u => {
                        const isERP = (u.domain === 'erp.cybernovadev.my.id');
                        const domBadge = isERP 
                            ? '<span class="px-2 py-0.5 rounded text-[9px] font-black bg-indigo-100 text-indigo-800 border border-indigo-200">ERP Subdomain</span>'
                            : '<span class="px-2 py-0.5 rounded text-[9px] font-black bg-blue-100 text-blue-800 border border-blue-200">Domain Utama</span>';

                        const userEmail = (u.email && u.email !== '-') ? `<span class="text-[10px] text-slate-400 block">${u.email}</span>` : '';

                        const isThreatPath = /config\.json|\.env|\.git|wp-admin|phpmyadmin|\.bak|\.sqlite|\.aws/i.test(u.path || '');
                        const userLabel = isThreatPath 
                            ? '<span class="font-extrabold text-rose-600 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span> ⚠️ Bot Scanner (Exploit Probe)</span>'
                            : `<span class="font-extrabold text-slate-900 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span> ${u.user || 'Tamu Pengunjung'}</span>`;

                        return `
                            <tr class="hover:bg-slate-50 transition-colors ${isThreatPath ? 'bg-rose-50/30' : ''}">
                                <td class="py-3">
                                    <div>${userLabel}</div>
                                    ${userEmail}
                                    <div class="mt-0.5 flex items-center gap-1.5">
                                        ${domBadge}
                                        <span class="text-[10px] text-slate-400 font-medium">${u.last_seen || 'Aktif Sekarang'}</span>
                                    </div>
                                </td>
                                <td class="py-3 font-mono font-bold text-blue-600">${u.ip || '127.0.0.1'}</td>
                                <td class="py-3 font-bold text-slate-700">📍 ${u.city || 'Indonesia'}</td>
                                <td class="py-3 font-mono ${isThreatPath ? 'text-rose-700 font-black' : 'text-slate-700'} text-[11px] font-semibold">${u.path || '/'}</td>
                                <td class="py-3 text-slate-600 text-[11px]">
                                    <span class="font-bold block">${u.device || 'Desktop'}</span>
                                    <span class="text-[9px] font-mono text-slate-400">ID: ${u.session_id ? u.session_id.substring(0, 8) : 'sess'}</span>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    activeBody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-slate-400">Tidak ada sesi aktif</td></tr>';
                }
            }

            // Polling real-time riwayat audit log lengkap secara silent
            if (document.activeElement?.tagName !== 'INPUT' || document.activeElement?.id !== 'filter-search-query') {
                fetchFilteredSentinelLogs(sentinelCurrentPage, true);
            }
        }
    } catch (err) {
        if (!isSilent) {
            console.warn('Gagal memuat telemetri sentinel:', err);
        }
    } finally {
        isFetchingSentinel = false;
    }
}

// Fetch Logs with Multi-Criteria Filters from Server
async function fetchFilteredSentinelLogs(page = 1) {
    sentinelCurrentPage = page;

    const domain = document.getElementById('filter-domain-select')?.value || 'all';
    const action = document.getElementById('filter-action-select')?.value || 'ALL';
    const date = document.getElementById('filter-date-input')?.value || '';
    const search = document.getElementById('filter-search-query')?.value || '';

    const params = new URLSearchParams({
        page: page.toString(),
        limit: '25',
        domain: domain,
        action: action,
        date: date,
        search: search
    });

    try {
        const res = await authFetch(`/api/v1/admin/sentinel-logs?${params.toString()}`);
        const data = await res.json();
        if (data.status === 'success') {
            currentFilteredLogs = data.logs || [];
            sentinelTotalPages = data.total_pages || 1;
            
            const badge = document.getElementById('sentinel-filtered-total-badge');
            if (badge) badge.innerText = `${(data.total || 0).toLocaleString()} Rekaman Log`;

            const currPageEl = document.getElementById('sentinel-current-page');
            if (currPageEl) currPageEl.innerText = data.page || 1;

            const totalPageEl = document.getElementById('sentinel-total-pages');
            if (totalPageEl) totalPageEl.innerText = sentinelTotalPages;

            const btnPrev = document.getElementById('btn-page-prev');
            if (btnPrev) btnPrev.disabled = (sentinelCurrentPage <= 1);

            const btnNext = document.getElementById('btn-page-next');
            if (btnNext) btnNext.disabled = (sentinelCurrentPage >= sentinelTotalPages);

            renderSentinelLogsTable(currentFilteredLogs);
        }
    } catch (err) {
        console.error('Error fetching filtered logs:', err);
    }
}

function renderSentinelLogsTable(logs) {
    const tbody = document.getElementById('sentinel-logs-body');
    if (!tbody) return;

    const cleanLogs = (logs || []).filter(l => {
        const p = l.path || '';
        return !p.includes('sentinel-logs') && !p.includes('sentinel-telemetry') && !(p.includes('sentinel-ping') && !l.action);
    });

    if (cleanLogs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-slate-400 font-bold">Tidak ada riwayat log yang cocok dengan kriteria filter saat ini.</td></tr>';
        return;
    }

    tbody.innerHTML = cleanLogs.map((l, idx) => {
        const isThreat = l.is_threat ? true : false;
        const status = l.status || 200;
        let statusBadge = 'bg-emerald-100 text-emerald-800 border-emerald-200';
        if (status >= 400 && status < 500) statusBadge = 'bg-amber-100 text-amber-800 border-amber-200';
        else if (status >= 500 || isThreat) statusBadge = 'bg-rose-100 text-rose-800 border-rose-200';

        const dt = l.datetime ? new Date(l.datetime).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'medium' }) : '-';
        const isERP = (l.domain === 'erp.cybernovadev.my.id') || 
                      (l.path && (l.path.startsWith('/owner') || l.path.startsWith('/manager') || l.path.startsWith('/employee') || l.path.startsWith('/finance')));
        const isPOS = (l.domain === 'pos.cybernovadev.my.id') ||
                      (l.path && (l.path.startsWith('/pos') || l.path.startsWith('/transactions') || l.path.startsWith('/inventory') || l.path.startsWith('/categories') || l.path.startsWith('/stock')));
        const isDirectIP = !isERP && !isPOS && /^[0-9.]+$/.test(l.domain || '');
        let domBadge = 'bg-cyan-600 text-white';
        let domLabel = 'Domain Utama';
        if (isERP) { domBadge = 'bg-indigo-600 text-white'; domLabel = 'ERP Subdomain'; }
        else if (isPOS) { domBadge = 'bg-cyan-500 text-slate-950 font-black'; domLabel = 'POS Subdomain'; }
        else if (isDirectIP) { domBadge = 'bg-amber-500 text-white animate-pulse'; domLabel = 'Direct IP'; }

        const act = l.action || 'VIEW';
        let actBadge = 'bg-slate-100 text-slate-700 border-slate-200';
        if (act === 'CREATE') actBadge = 'bg-emerald-100 text-emerald-800 border-emerald-300 font-black';
        else if (act === 'UPDATE') actBadge = 'bg-blue-100 text-blue-800 border-blue-300 font-black';
        else if (act === 'DELETE') actBadge = 'bg-rose-100 text-rose-800 border-rose-300 font-black';
        else if (act === 'TRANSACTION') actBadge = 'bg-purple-100 text-purple-800 border-purple-300 font-black';
        else if (act === 'LOGIN_SSO') actBadge = 'bg-amber-100 text-amber-800 border-amber-300 font-black';

        let userDisplay = '<span class="text-slate-400 font-medium">Tamu (Guest)</span>';
        if (l.user) {
            const usrName = l.user.name || 'User';
            const usrEmail = l.user.email ? `<span class="text-[10px] text-slate-400 block">${l.user.email}</span>` : '';
            const providerBadge = l.user.provider ? `<span class="text-[9px] font-black uppercase text-indigo-600 bg-indigo-50 px-1 py-0.2 rounded border border-indigo-100">${l.user.provider} SSO</span>` : '';
            userDisplay = `
                <div>
                    <span class="font-extrabold text-slate-900 block">${usrName}</span>
                    ${usrEmail}
                    ${providerBadge}
                </div>
            `;
        }

        let summaryText = l.summary || '-';
        if (summaryText === '-' && l.path) {
            summaryText = `Mengakses halaman ${l.path}`;
        }

        return `
            <tr class="hover:bg-slate-50/80 transition-colors ${isThreat ? 'bg-rose-50/40' : ''}">
                <td class="p-4 font-mono text-[11px] text-slate-500 whitespace-nowrap">${dt}</td>
                <td class="p-4">${userDisplay}</td>
                <td class="p-4">
                    <span class="px-2 py-0.5 rounded text-[9px] uppercase font-black tracking-wider ${domBadge}">
                        ${domLabel}
                    </span>
                    <div class="font-mono text-slate-800 font-bold mt-1 text-[11px]">
                        <span class="text-[9px] px-1.5 py-0.5 rounded font-extrabold bg-slate-100 text-slate-600">${l.method || 'GET'}</span>
                        <span>${l.path || '/'}</span>
                    </div>
                </td>
                <td class="p-4">
                    <span class="px-2 py-0.5 rounded text-[10px] uppercase border ${actBadge}">
                        ${act}
                    </span>
                </td>
                <td class="p-4">
                    <div class="text-slate-800 font-medium text-[11px] line-clamp-2 max-w-xs">
                        ${summaryText}
                    </div>
                    ${l.model ? `<span class="text-[9px] font-bold text-slate-400 block uppercase">Modul: ${l.model}</span>` : ''}
                </td>
                <td class="p-4">
                    <div class="font-mono font-bold text-blue-600 text-[11px]">${l.ip || '127.0.0.1'}</div>
                    <div class="text-[10px] text-slate-500">📍 ${(l.location && l.location.city) ? l.location.city : 'Jakarta'}, ${(l.location && l.location.country_code) ? l.location.country_code : 'ID'}</div>
                </td>
                <td class="p-4 text-right">
                    <button onclick="openAuditModalByIndex(${idx})" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 font-bold text-[10px] uppercase tracking-wider transition-all cursor-pointer shadow-sm">
                        🔍 Detail
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function handleFilterSearchKey(e) {
    if (e.key === 'Enter') {
        fetchFilteredSentinelLogs(1);
    }
}

function changeSentinelPage(delta) {
    const nextP = sentinelCurrentPage + delta;
    if (nextP >= 1 && nextP <= sentinelTotalPages) {
        fetchFilteredSentinelLogs(nextP);
    }
}

function setFilterPeriod(type) {
    const dateInput = document.getElementById('filter-date-input');
    const now = new Date();
    if (type === 'today') {
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        if (dateInput) dateInput.value = `${yyyy}-${mm}-${dd}`;
    } else if (type === 'all-month' || type === 'all-year') {
        if (dateInput) dateInput.value = '';
    }
    fetchFilteredSentinelLogs(1);
}

function resetSentinelFilters() {
    const searchInput = document.getElementById('filter-search-query');
    if (searchInput) searchInput.value = '';
    const domainSelect = document.getElementById('filter-domain-select');
    if (domainSelect) domainSelect.value = 'all';
    const actionSelect = document.getElementById('filter-action-select');
    if (actionSelect) actionSelect.value = 'ALL';
    const dateInput = document.getElementById('filter-date-input');
    if (dateInput) dateInput.value = '';

    fetchFilteredSentinelLogs(1);
}

function openAuditModalByIndex(idx) {
    if (!currentFilteredLogs || !currentFilteredLogs[idx]) return;
    const log = currentFilteredLogs[idx];
    activeSelectedLog = log;

    const modal = document.getElementById('audit-inspector-modal');
    if (!modal) return;

    document.getElementById('audit-modal-timestamp').innerText = log.datetime ? new Date(log.datetime).toLocaleString('id-ID', { dateStyle: 'full', timeStyle: 'long' }) : '-';
    
    const usrName = (log.user && log.user.name) ? log.user.name : 'Tamu Pengunjung (Guest)';
    const usrEmail = (log.user && log.user.email) ? log.user.email : 'Tidak terautentikasi';
    document.getElementById('audit-modal-user').innerText = usrName;
    document.getElementById('audit-modal-email').innerText = usrEmail;

    document.getElementById('audit-modal-domain').innerText = `${log.domain || 'cybernovadev.my.id'} • ${log.path || '/'}`;
    const city = (log.location && log.location.city) ? log.location.city : 'Jakarta';
    const country = (log.location && log.location.country) ? log.location.country : 'Indonesia';
    document.getElementById('audit-modal-geo').innerText = `📍 ${city}, ${country} • IP: ${log.ip || '127.0.0.1'}`;

    const badge = document.getElementById('audit-modal-action-badge');
    if (badge) badge.innerText = log.action || 'VIEW';

    const diffPre = document.getElementById('audit-modal-diff-content');
    if (diffPre) {
        const payload = {
            event_id: log.id,
            action: log.action || 'VIEW',
            model: log.model || 'System',
            summary: log.summary || `Akses URL ${log.path}`,
            device_fingerprint: log.user_agent || {},
            changes_before_after: log.changes || { note: "Tidak ada mutasi state lokal (Read-only View)" }
        };
        diffPre.innerText = JSON.stringify(payload, null, 2);
    }

    modal.classList.remove('hidden');
}

function closeAuditModal() {
    const modal = document.getElementById('audit-inspector-modal');
    if (modal) modal.classList.add('hidden');
}

function exportSentinelLogsCSV() {
    if (!currentFilteredLogs || currentFilteredLogs.length === 0) {
        alert('Tidak ada rekaman log untuk diekspor.');
        return;
    }

    let csv = 'Timestamp,Domain,Path,Action,User,Email,IP,City,Summary\n';
    currentFilteredLogs.forEach(l => {
        const ts = l.datetime || '';
        const dom = l.domain || '';
        const path = l.path || '';
        const act = l.action || 'VIEW';
        const usr = (l.user && l.user.name) ? l.user.name : 'Tamu';
        const email = (l.user && l.user.email) ? l.user.email : '-';
        const ip = l.ip || '';
        const city = (l.location && l.location.city) ? l.location.city : '';
        const summary = `"${(l.summary || '').replace(/"/g, '""')}"`;
        csv += `${ts},${dom},${path},${act},"${usr}",${email},${ip},"${city}",${summary}\n`;
    });

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `sentinel_audit_logs_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// ==========================================
// SUBDOMAIN KILL SWITCH & TOTAL LOCKDOWN CONTROLLER
// ==========================================

let subdomainStatuses = {
    'erp.cybernovadev.my.id': { is_lockdown: false },
    'pos.cybernovadev.my.id': { is_lockdown: false }
};

async function loadSubdomainStatuses() {
    try {
        const res = await authFetch('/api/v1/admin/subdomains');
        const json = await res.json();
        if (json.status === 'success' && json.data) {
            subdomainStatuses = json.data;
            renderSubdomainStatuses();
        }
    } catch (e) {
        console.warn('Gagal memuat status subdomain:', e);
    }
}

function renderSubdomainStatuses() {
    // 1. ERP Subdomain
    const erp = subdomainStatuses['erp.cybernovadev.my.id'];
    const erpCard = document.getElementById('card-subdomain-erp');
    const erpBadge = document.getElementById('badge-subdomain-erp');
    const erpBtn = document.getElementById('btn-toggle-erp');

    if (erp && erpBadge && erpBtn && erpCard) {
        if (erp.is_lockdown) {
            erpBadge.className = 'px-2 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-800 border border-rose-300 animate-pulse';
            erpBadge.innerText = 'LOCKDOWN (DROP)';
            erpBtn.className = 'px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-black transition-all flex items-center gap-1 shadow-sm';
            erpBtn.innerHTML = '<span>🔓 Pulihkan Akses</span>';
            erpCard.classList.add('bg-rose-50/60', 'border-rose-300');
            erpCard.classList.remove('bg-slate-50', 'border-slate-200/80');
        } else {
            erpBadge.className = 'px-2 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800';
            erpBadge.innerText = 'AKTIF';
            erpBtn.className = 'px-2.5 py-1 rounded-lg bg-slate-200 hover:bg-rose-600 hover:text-white text-slate-700 text-[10px] font-black transition-all flex items-center gap-1 shadow-sm';
            erpBtn.innerHTML = '<span>🔒 Lockdown</span>';
            erpCard.classList.remove('bg-rose-50/60', 'border-rose-300');
            erpCard.classList.add('bg-slate-50', 'border-slate-200/80');
        }
    }

    // 2. POS Subdomain
    const pos = subdomainStatuses['pos.cybernovadev.my.id'];
    const posCard = document.getElementById('card-subdomain-pos');
    const posBadge = document.getElementById('badge-subdomain-pos');
    const posBtn = document.getElementById('btn-toggle-pos');

    if (pos && posBadge && posBtn && posCard) {
        if (pos.is_lockdown) {
            posBadge.className = 'px-2 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-800 border border-rose-300 animate-pulse';
            posBadge.innerText = 'LOCKDOWN (DROP)';
            posBtn.className = 'px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-black transition-all flex items-center gap-1 shadow-sm';
            posBtn.innerHTML = '<span>🔓 Pulihkan Akses</span>';
            posCard.classList.add('bg-rose-50/60', 'border-rose-300');
            posCard.classList.remove('bg-slate-50', 'border-slate-200/80');
        } else {
            posBadge.className = 'px-2 py-0.5 rounded text-[9px] font-black bg-cyan-100 text-cyan-800';
            posBadge.innerText = 'AKTIF';
            posBtn.className = 'px-2.5 py-1 rounded-lg bg-slate-200 hover:bg-rose-600 hover:text-white text-slate-700 text-[10px] font-black transition-all flex items-center gap-1 shadow-sm';
            posBtn.innerHTML = '<span>🔒 Lockdown</span>';
            posCard.classList.remove('bg-rose-50/60', 'border-rose-300');
            posCard.classList.add('bg-slate-50', 'border-slate-200/80');
        }
    }
}

async function toggleSubdomainLockdownModal(subdomain) {
    const subObj = subdomainStatuses[subdomain] || { is_lockdown: false };
    const willLockdown = !subObj.is_lockdown;

    const actionText = willLockdown ? 'LOCKDOWN TOTAL (MATIKAN TOTAL)' : 'PULIHKAN & AKTIFKAN KEMBALI';
    const warningMsg = willLockdown 
        ? `⚠️ PERINGATAN PROTOKOL KEAMANAN TERTINGGI!\n\nAnda akan me-LOCKDOWN subdomain [${subdomain}].\n\nEfek:\n1. Server Nginx akan seketika MEMUTUS SELURUH KONEKSI (HTTP 444 No Response).\n2. Subdomain sama sekali tidak bisa dibuka oleh siapapun, termasuk hacker/scanner/VPN/browser.\n3. Port internal diisolasi total.\n\nApakah Anda yakin ingin mengeksekusi KILL SWITCH sekarang?`
        : `Konfirmasi Pemulihan:\n\nAktifkan kembali subdomain [${subdomain}] agar dapat diakses normal kembali?`;

    if (!confirm(warningMsg)) {
        return;
    }

    try {
        const payload = {
            subdomain: subdomain,
            action: willLockdown ? 'LOCKDOWN' : 'RESTORE'
        };

        const res = await authFetch('/api/v1/admin/subdomains/toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const json = await res.json();
        if (json.status === 'success') {
            alert(`✅ SUKSES!\n\n${json.message}`);
            await loadSubdomainStatuses();
        } else {
            alert(`❌ GAGAL: ${json.message}`);
        }
    } catch (err) {
        alert(`❌ Kesalahan Jaringan: ${err.message}`);
    }
}

// Hook loadSubdomainStatuses into periodic dashboard polling
setInterval(loadSubdomainStatuses, 8000);
document.addEventListener('DOMContentLoaded', loadSubdomainStatuses);

