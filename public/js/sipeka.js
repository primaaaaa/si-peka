/**
 * SiPeka – Executive Frontend Client Engine
 * Clean, modular JavaScript for Dashboard, Live FastAPI Integration, Predictions, Big Data Simulation, and CRUD UI
 * Authors: Radith, Prima, Dandi, Arya
 */

// --- Global State ---
let currentRole = 'petugas'; // 'petugas' or 'admin'
let currentTimeframe = 'daily'; // 'daily' (7 hari), 'weekly' (4 pekan), 'monthly' (6 bulan)
let selR = 'Semua';
let selM = 'Pusat';
let fastApiOnline = false;
function resolveSipekaConfig() {
    const dataEl = document.getElementById('sipeka-ml-data');
    if (dataEl && dataEl.textContent) {
        try {
            return JSON.parse(dataEl.textContent);
        } catch (e) {
            console.warn('Gagal membaca data konfigurasi sipeka-ml-data:', e);
        }
    }
    return window.SIPEKA_ML || {};
}
const SIPEKA_ML_CFG = resolveSipekaConfig();
window.SIPEKA_ML = SIPEKA_ML_CFG;
const mlDailyCache = {};
const mlSummaryCache = {};

function parseIsoDateLocal(isoStr) {
    const parts = String(isoStr || '').slice(0, 10).split('-').map(Number);
    if (parts.length === 3 && parts[0] && parts[1] && parts[2]) {
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }
    return new Date();
}

function mapApiDailyPayload(payload) {
    if (!payload || !Array.isArray(payload.data) || payload.data.length === 0) return null;
    return payload.data.map(item => ({
        d: parseIsoDateLocal(item.tanggal),
        v: Number(item.is_prediksi ? item.volume_prediksi : item.volume_aktual) || 0,
        lo: item.batas_bawah !== null && item.batas_bawah !== undefined ? Number(item.batas_bawah) : null,
        hi: item.batas_atas !== null && item.batas_atas !== undefined ? Number(item.batas_atas) : null,
        pred: Boolean(item.is_prediksi)
    }));
}

if (SIPEKA_ML_CFG.initialDaily) {
    const mapped = mapApiDailyPayload(SIPEKA_ML_CFG.initialDaily);
    if (mapped) mlDailyCache['Semua|daily'] = mapped;
}
if (Array.isArray(SIPEKA_ML_CFG.initialSummary) && SIPEKA_ML_CFG.initialSummary.length > 0) {
    mlSummaryCache['daily'] = SIPEKA_ML_CFG.initialSummary;
}

const WIL = { Pusat: 1050, Utara: 1280, Barat: 1520, Selatan: 1490, Timur: 1760 };
const KEYS = ['Semua', ...Object.keys(WIL)];
const SEAS = [1.06, .96, .98, 1, 1.01, 1.03, 1.07];
const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const DAYS_FULL = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const LAST = new Date();

// Math helper for pseudo-random noise
const fr = x => { x = Math.sin(x * 12.9898) * 43758.5453; return x - Math.floor(x); };

// Number and date formatters
const f0 = n => Math.round(n).toLocaleString('id-ID');
const dFmt = (d, o) => d.toLocaleDateString('id-ID', o || { day: 'numeric', month: 'short' });
const trk = t => Math.max(1, Math.ceil(t / 16));

// Helper for clean relative API endpoints (works seamlessly across localhost, 127.0.0.1, or Laragon virtual hosts)
function getEndpoint(name, fallback) {
    const raw = (SIPEKA_ML_CFG.endpoints && SIPEKA_ML_CFG.endpoints[name]) || fallback;
    return String(raw).replace(/^https?:\/\/[^\/]+/, '');
}

// --- ML Engine / FastAPI Auto-Detection ---
async function checkFastApiConnection() {
    const healthUrl = getEndpoint('health', '/ml/health');
    try {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 6000);
        const res = await fetch(healthUrl, { signal: controller.signal });
        clearTimeout(timeoutId);

        if (res.ok) {
            const data = await res.json();
            fastApiOnline = Boolean(data.ml_model_loaded);
            const modeLabel = data.bridge_mode === 'fastapi'
                ? `FastAPI ML Aktif (${data.model_version || 'v2'})`
                : `Model ML Lokal Aktif (${data.model_version || 'v2'})`;
            updateFastApiUI(fastApiOnline, modeLabel);
            return;
        }
    } catch (e) {
        // Bridge / FastAPI tidak merespons
    }

    fastApiOnline = false;
    updateFastApiUI(false, 'Mode Simulasi');
}

async function fetchDailySeries(k, timeframe = 'daily') {
    const cacheKey = `${k}|${timeframe}`;
    if (mlDailyCache[cacheKey]) return mlDailyCache[cacheKey];

    const baseUrl = getEndpoint('daily', '/ml/predict/daily');
    try {
        const res = await fetch(`${baseUrl}?wilayah=${encodeURIComponent(k)}&timeframe=${encodeURIComponent(timeframe)}`);
        if (res.ok) {
            const payload = await res.json();
            const mapped = mapApiDailyPayload(payload);
            if (mapped) {
                mlDailyCache[cacheKey] = mapped;
                return mapped;
            }
        }
    } catch (e) {
        // Gunakan fallback lokal jika jaringan terputus
    }
    return series(k, timeframe);
}

async function fetchPredictionSummary(timeframe = 'daily') {
    if (mlSummaryCache[timeframe]) return mlSummaryCache[timeframe];

    const baseUrl = getEndpoint('summary', '/ml/predict/summary');
    try {
        const res = await fetch(`${baseUrl}?timeframe=${encodeURIComponent(timeframe)}`);
        if (res.ok) {
            const payload = await res.json();
            if (Array.isArray(payload) && payload.length > 0) {
                mlSummaryCache[timeframe] = payload;
                return payload;
            }
        }
    } catch (e) {
        // Gunakan fallback lokal jika jaringan terputus
    }
    return null;
}

function updateFastApiUI(online, label) {
    const indicator = document.getElementById('fastApiIndicator');
    const title = document.getElementById('fastApiTitle');
    const badge = document.getElementById('fastApiBadge');
    const desc = document.getElementById('fastApiDesc');

    if (!indicator || !title || !badge) return;

    if (online) {
        indicator.innerHTML = `
            <span class="inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
        `;
        title.textContent = 'FastAPI Online';
        badge.className = 'text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20';
        badge.textContent = 'Connected';
        if (desc) desc.textContent = 'Terhubung langsung ke model machine learning Dandi & FastAPI server.';
    } else {
        indicator.innerHTML = `
            <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
        `;
        title.textContent = 'FastAPI: Standby';
        badge.className = 'text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-500/10 text-amber-600 border border-amber-500/20';
        badge.textContent = 'Simulasi';
        if (desc) desc.textContent = 'Mesin estimasi terkalibrasi aktif. Siap terhubung saat FastAPI dijalankan.';
    }
}

// --- Time Series Generator (Calibrated Big Data Model Engine) ---
function series(k, timeframe = 'daily') {
    const names = k === 'Semua' ? Object.keys(WIL) : [k];
    const out = [];

    if (timeframe === 'daily') {
        for (let i = 0; i < 37; i++) {
            const d = new Date(LAST);
            d.setDate(d.getDate() + i - 29);
            let v = 0;
            names.forEach((n, j) => {
                const b = WIL[n];
                const noise = i < 30 ? (fr(i * 7 + j * 3) - .5) * .05 : 0;
                v += b * SEAS[d.getDay()] * (1 + .012 * Math.sin(i / 4 + j) + i * .0007 + noise);
            });
            out.push({ d, v, pred: i >= 30 });
        }
    } else if (timeframe === 'weekly') {
        for (let i = 0; i < 12; i++) {
            const d = new Date(LAST);
            d.setDate(d.getDate() + (i - 8) * 7);
            let v = 0;
            names.forEach((n, j) => {
                const b = WIL[n] * 7;
                const noise = i < 8 ? (fr(i * 11 + j * 5) - .5) * .04 : 0;
                v += b * (1 + .015 * Math.sin(i / 2 + j) + i * .001 + noise);
            });
            out.push({ d, v, pred: i >= 8 });
        }
    } else if (timeframe === 'monthly') {
        for (let i = 0; i < 11; i++) {
            const d = new Date(LAST.getFullYear(), LAST.getMonth() - 5 + i, 1);
            let v = 0;
            names.forEach((n, j) => {
                const b = WIL[n] * 30;
                v += b * (1 + .02 * Math.sin(i + j) + i * .002);
            });
            out.push({ d, v, pred: i >= 5 });
        }
    }
    return out;
}

// --- Navigation & Role Management ---
function go(t) {
    const validTabs = ['ringkasan', 'prediksi', 'titik-pantau', 'cek-rute', 'laporan', 'master-lokasi', 'data-laporan', 'master-petugas'];
    if (!validTabs.includes(t)) t = currentRole === 'admin' ? 'master-lokasi' : 'ringkasan';

    document.querySelectorAll('.view').forEach(v => {
        v.classList.remove('on');
    });

    const activeView = document.getElementById('v-' + t);
    if (activeView) {
        activeView.classList.add('on');
    }

    document.querySelectorAll('.navb').forEach(b => {
        b.classList.toggle('on', b.dataset.t === t);
    });

    if (location.hash !== '#' + t) {
        history.replaceState(null, '', '#' + t);
    }

    window.scrollTo(0, 0);

    if (t !== 'titik-pantau') {
        mapFilterIsFloating = false;
        mapFilterPinnedOpen = false;
        syncMapFilterFloatingUI();
        spotListFilterIsFloating = false;
        spotListFilterPinnedOpen = false;
        syncSpotListFloatingUI();
    }

    if (t === 'ringkasan') drawR();
    if (t === 'prediksi') drawP();
    if (t === 'titik-pantau') {
        ensureAllSpotsLoaded();
        initSpotListFloatingObserver();
        // Tab titik-pantau menggunakan lazy loading. Titik awal (12 titik) sudah di-render oleh Blade.
        // Hanya muat jika grid kosong (misal setelah reset filter).
        const grid = document.getElementById('spotCardsGrid');
        if (grid && grid.children.length === 0) {
            fetchAndResetSpotGrid();
        }
        if (spotActiveTab === 'map') {
            initOrUpdateKedaruratanMap();
            setTimeout(() => kedaruratanMap?.invalidateSize(), 60);
        }
    }
    if (t === 'master-lokasi') {
        if (SIPEKA_ALL_SPOTS.length > 0) {
            renderAdminSpotsPage();
        } else {
            ensureAllSpotsLoaded().then(() => renderAdminSpotsPage());
        }
    }
    if (t === 'laporan') ensureAllSpotsLoaded().then(() => populateSpotSelects('lap'));
    if (t === 'cek-rute') ensureAllSpotsLoaded().then(() => renderCekRuteSpotList());
}

function setRole(role) {
    currentRole = role;
    closeModal('loginModal');

    const navPetugas = document.getElementById('navGroupPetugas');
    const navAdmin = document.getElementById('navGroupAdmin');
    const roleAvatar = document.getElementById('roleAvatar');
    const roleLabel = document.getElementById('roleLabel');
    const roleCode = document.getElementById('roleCode');
    const mobileBadge = document.getElementById('mobileRoleBadge');
    const mobileRoleBtn = document.getElementById('mobileRoleBtn');

    if (role === 'admin') {
        if (navPetugas) navPetugas.classList.add('hidden');
        if (navAdmin) navAdmin.classList.remove('hidden');
        if (roleAvatar) roleAvatar.textContent = 'AD';
        if (roleLabel) roleLabel.textContent = 'Administrator';
        if (roleCode) roleCode.textContent = 'Admin Data';
        if (mobileBadge) mobileBadge.textContent = 'Administrator';
        if (mobileRoleBtn) mobileRoleBtn.textContent = 'Admin';
        renderBottomNav('admin');
        go('master-lokasi');
        showToast('Beralih ke Sesi Administrator', 'check');
    } else {
        if (navAdmin) navAdmin.classList.add('hidden');
        if (navPetugas) navPetugas.classList.remove('hidden');
        if (roleAvatar) roleAvatar.textContent = 'BA';
        if (roleLabel) roleLabel.textContent = 'Petugas Lapangan';
        if (roleCode) roleCode.textContent = 'Petugas UPK BA';
        if (mobileBadge) mobileBadge.textContent = 'Petugas UPK';
        if (mobileRoleBtn) mobileRoleBtn.textContent = 'Petugas';
        renderBottomNav('petugas');
        go('ringkasan');
        showToast('Beralih ke Sesi Petugas UPK BA', 'check');
    }
}

function renderBottomNav(role) {
    const nav = document.getElementById('botNav');
    if (!nav) return;

    if (role === 'admin') {
        nav.className = 'lg:hidden fixed bottom-0 inset-x-0 z-40 bg-panel/95 backdrop-blur-md border-t border-line grid grid-cols-4 gap-1 px-2 pt-1.5 select-none shadow-lg';
        nav.innerHTML = `
            <button data-t="master-lokasi" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/></svg>
                Master
            </button>
            <button data-t="data-laporan" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg>
                Laporan
            </button>
            <button data-t="master-petugas" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                Petugas
            </button>
            <button onclick="openLoginModal()" class="flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-acc">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sesi
            </button>
        `;
    } else {
        nav.className = 'lg:hidden fixed bottom-0 inset-x-0 z-40 bg-panel border-t border-line grid grid-cols-5 gap-1 px-1.5 pt-1.5 select-none shadow-lg';
        nav.innerHTML = `
            <button data-t="ringkasan" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                Ringkasan
            </button>
            <button data-t="prediksi" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/></svg>
                Prediksi
            </button>
            <button data-t="titik-pantau" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/></svg>
                Titik
            </button>
            <button data-t="cek-rute" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/></svg>
                Rute
            </button>
            <button data-t="laporan" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                Lapor
            </button>
        `;
    }
}

// --- Instant Fast Counter (Zero-Latency Rendering) ---
function count(id, to) {
    const el = document.getElementById(id);
    if (el) el.textContent = f0(to);
}

// --- View: Ringkasan ---
let drawRSeq = 0;
function renderRingkasanData(S, wilayah) {
    if (!S || S.length < 32) return;
    const yest = S[28].v, today = S[29].v, tom = S[30].v;
    const dt = today > 0 ? (tom / today - 1) * 100 : 0;
    const tm = S[30].d || new Date();

    const heroDate = document.getElementById('heroDate');
    if (heroDate) heroDate.textContent = dFmt(tm, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + ' · ' + (wilayah === 'Semua' ? 'Seluruh DKI Jakarta' : 'Jakarta ' + wilayah);

    const heroH = document.getElementById('heroH');
    if (heroH) heroH.innerHTML = `Besok diperkirakan <span class="text-acc underline decoration-acc/30 underline-offset-4">${f0(tom)} m³</span> sampah diangkut, ${dt >= 0 ? 'naik' : 'turun'} ${Math.abs(dt).toFixed(1).replace('.', ',')}% dibanding hari ini.`;

    count('k1', yest);
    count('k2', tom);
    count('k3', trk(tom));
    count('k4', trk(tom) * 3);

    const todayM = document.getElementById('todayM');
    if (todayM) todayM.textContent = dFmt(S[29].d || new Date(), { day: 'numeric', month: 'short', year: 'numeric' });

    chart(S);
    week(S);
}

function drawR() {
    const chipsEl = document.getElementById('chipsR');
    if (chipsEl) {
        chipsEl.innerHTML = KEYS.map(k => {
            const active = k === selR;
            return `<button type="button" class="chip px-4 py-2 rounded-2xl text-xs font-bold transition-all duration-200 active:scale-95 whitespace-nowrap ${active ? 'on bg-acc text-white shadow-md shadow-acc/25' : 'bg-surface/80 text-mut border border-line hover:border-ink hover:text-ink'}" data-k="${k}">${k === 'Semua' ? 'Seluruh DKI' : 'Jakarta ' + k}</button>`;
        }).join('');
        chipsEl.onclick = e => {
            const b = e.target.closest('.chip');
            if (b && b.dataset.k) {
                selR = b.dataset.k;
                drawR();
            }
        };
    }

    const reqId = ++drawRSeq;
    const activeRegion = selR;
    const cached = mlDailyCache[`${activeRegion}|daily`];

    // Responsive: render immediately with cached or calibrated series
    const instantData = cached || series(activeRegion, 'daily');
    renderRingkasanData(instantData, activeRegion);

    if (!cached) {
        fetchDailySeries(activeRegion, 'daily').then(S => {
            if (reqId === drawRSeq && selR === activeRegion && S) {
                renderRingkasanData(S, activeRegion);
            }
        });
    }
}

function chart(S) {
    const chartEl = document.getElementById('chart');
    if (!chartEl) return;

    const W = 720, H = 280, L = 46, R = 12, T = 16, B = 32;
    const vals = S.map(s => s.v);
    let mn = Math.min(...vals) * .94, mx = Math.max(...vals) * 1.06;
    const x = i => L + i * (W - L - R) / 36;
    const y = v => T + (1 - (v - mn) / (mx - mn)) * (H - T - B);

    const hist = S.slice(0, 30), pred = S.slice(29);
    const path = (a, o) => a.map((s, i) => (i ? 'L' : 'M') + x(i + o).toFixed(1) + ' ' + y(s.v).toFixed(1)).join('');
    const up = pred.map((s, i) => [x(i + 29), y(s.hi !== null && s.hi !== undefined ? s.hi : s.v * (1 + .02 * i / 2 + .015 * (i > 0)))]);
    const lo = pred.map((s, i) => [x(i + 29), y(s.lo !== null && s.lo !== undefined ? s.lo : s.v * (1 - .02 * i / 2 - .015 * (i > 0)))]);
    const band = up.map(p => p.join(' ')).join('L') + 'L' + lo.reverse().map(p => p.join(' ')).join('L') + 'Z';

    // SVG Defs for modern gradient area fill
    let defs = `
        <defs>
            <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="var(--grn)" stop-opacity="0.22" />
                <stop offset="100%" stop-color="var(--grn)" stop-opacity="0.01" />
            </linearGradient>
            <linearGradient id="bandGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="var(--acc)" stop-opacity="0.25" />
                <stop offset="100%" stop-color="var(--acc)" stop-opacity="0.04" />
            </linearGradient>
        </defs>
    `;

    // Horizontal grid lines
    let g = defs;
    for (let k = 0; k <= 4; k++) {
        const v = mn + (mx - mn) * k / 4, yy = y(v);
        g += `<line x1="${L}" x2="${W - R}" y1="${yy}" y2="${yy}" stroke="var(--line)" stroke-dasharray="3 5"/><text x="${L - 8}" y="${yy + 4}" text-anchor="end" font-size="11" font-weight="600" fill="var(--mut)">${f0(v)}</text>`;
    }

    // X-axis date labels
    [0, 7, 14, 21, 29, 36].forEach(i => {
        g += `<text x="${x(i)}" y="${H - 8}" text-anchor="middle" font-size="11" font-weight="600" fill="var(--mut)">${dFmt(S[i].d)}</text>`;
    });

    // Area path for historical data
    const histArea = path(hist, 0) + ` L${x(29)} ${H - B} L${x(0)} ${H - B} Z`;

    chartEl.innerHTML = g +
        `<path d="${histArea}" fill="url(#areaGrad)"/>` +
        `<line x1="${x(29.5)}" x2="${x(29.5)}" y1="${T}" y2="${H - B}" stroke="var(--mut)" stroke-width="1.5" stroke-dasharray="3 4"/><text x="${x(29.5) + 6}" y="${T + 12}" font-size="11" fill="var(--mut)" font-weight="700">Hari ini</text>` +
        `<path class="fade-p" d="${band}" fill="url(#bandGrad)"/>` +
        `<path class="line-h" pathLength="1" d="${path(hist, 0)}" fill="none" stroke="var(--grn)" stroke-width="2.8" stroke-linejoin="round" stroke-linecap="round"/>` +
        `<path class="fade-p" d="${path(pred, 29)}" fill="none" stroke="var(--acc)" stroke-width="2.8" stroke-dasharray="6 5" stroke-linecap="round"/>` +
        `<circle id="dot" r="6" cx="-20" cy="-20" fill="var(--panel)" stroke="var(--acc)" stroke-width="3"/>`;

    // Tooltip interaction
    const tip = document.getElementById('tip'), dot = document.getElementById('dot');
    const mv = ev => {
        const r = chartEl.getBoundingClientRect(), px = (ev.clientX - r.left) / r.width * W;
        const i = Math.max(0, Math.min(36, Math.round((px - L) / ((W - L - R) / 36))));
        const s = S[i];
        if (!s) return;
        dot.setAttribute('cx', x(i));
        dot.setAttribute('cy', y(s.v));
        tip.innerHTML = `
            <div class="text-[10px] text-mut font-semibold mb-0.5">${DAYS_FULL[s.d.getDay()]}, ${dFmt(s.d)} · ${s.pred ? 'Prediksi Model ML' : 'Baseline Model'}</div>
            <div class="font-extrabold text-sm text-bg flex items-center gap-1.5 num">
                <span class="w-2 h-2 rounded-full ${s.pred ? 'bg-acc' : 'bg-emerald-500'}"></span>
                ${f0(s.v)} m³
                <span class="text-[10px] text-mut font-normal">(${trk(s.v)} armada)</span>
            </div>
        `;
        tip.style.left = Math.max(70, Math.min(r.width - 70, x(i) / W * r.width)) + 'px';
        tip.style.top = Math.max(6, y(s.v) / H * r.height - 62) + 'px';
        tip.classList.remove('hidden');
    };

    chartEl.onpointermove = mv;
    chartEl.onpointerdown = mv;
    chartEl.onpointerleave = () => {
        if (tip) tip.classList.add('hidden');
        if (dot) dot.setAttribute('cx', -20);
    };
}

function week(S) {
    const el = document.getElementById('week');
    if (!el) return;

    const sum = Array(7).fill(0), n = Array(7).fill(0);
    S.slice(0, 30).forEach(s => { sum[s.d.getDay()] += s.v; n[s.d.getDay()]++; });
    const avg = sum.map((s, i) => s / n[i]), mx = Math.max(...avg), mn = Math.min(...avg);
    const order = [1, 2, 3, 4, 5, 6, 0];

    el.innerHTML = order.map(i => {
        const isMax = avg[i] === mx;
        const barHeight = Math.max(6, Math.round(((avg[i] - mn * .8) / (mx - mn * .8) * 100) * 0.78));
        return `
            <div class="flex-1 flex flex-col items-center justify-end h-full gap-2 group">
                <span class="text-[10px] text-mut num font-bold opacity-80 group-hover:opacity-100">${f0(avg[i])}</span>
                <div class="bar w-full rounded-t-xl shadow-xs" style="height:${barHeight}%;background:${isMax ? 'var(--acc)' : 'var(--grn)'};opacity:${isMax ? 1 : .65}"></div>
                <span class="text-xs font-bold ${isMax ? 'text-acc' : 'text-mut'}">${DAYS[i]}</span>
            </div>
        `;
    }).join('');

    const top = DAYS_FULL[avg.indexOf(mx)];
    const noteEl = document.getElementById('weekNote');
    if (noteEl) noteEl.innerHTML = `Lonjakan ritase tertinggi rutin terjadi pada hari <strong>${top}</strong>. Disarankan menyiagakan armada truk cadangan dan rotasi personil ekstra di posko pada hari tersebut.`;
}

// --- View: Prediksi ---
let predSelRegion = 'Semua';
let predCurrentRows = [];
const PRED_COLORS = {
    'Semua': '#E8590C',
    'Pusat': '#2563EB',
    'Utara': '#0891B2',
    'Barat': '#D97706',
    'Selatan': '#059669',
    'Timur': '#7C3AED'
};

function getPredLabels(tf, length = 7) {
    const labels = [];
    const fullLabels = [];
    const now = new Date();
    if (tf === 'daily') {
        for (let j = 0; j < length; j++) {
            const d = new Date(now);
            d.setDate(d.getDate() + 1 + j);
            labels.push(d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }));
            fullLabels.push(`${DAYS_FULL[d.getDay()]}, ${d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })} (H+${j + 1})`);
        }
    } else if (tf === 'weekly') {
        for (let j = 0; j < length; j++) {
            labels.push(`Pekan ${j + 1}`);
            fullLabels.push(`Pekan ${j + 1} Proyeksi (Hari ke-${j * 7 + 1} s/d ke-${(j + 1) * 7})`);
        }
    } else {
        for (let j = 0; j < length; j++) {
            const d = new Date(now.getFullYear(), now.getMonth() + 1 + j, 1);
            labels.push(d.toLocaleDateString('id-ID', { month: 'short', year: '2-digit' }));
            fullLabels.push(d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }));
        }
    }
    return { short: labels, full: fullLabels };
}

function selectPredRegion(k) {
    predSelRegion = k;
    if (predCurrentRows && predCurrentRows.length > 0) {
        renderPrediksiChart(predCurrentRows, currentTimeframe, predSelRegion);
        renderPrediksiTable(predCurrentRows);
    }
}

function renderPrediksiChart(rows, tf, selRegion) {
    const chartSvg = document.getElementById('predChartSvg');
    if (!chartSvg || !rows || rows.length === 0) return;

    const chartTitleEl = document.getElementById('predChartTitle');
    const chartSubEl = document.getElementById('predChartSubtitle');
    if (chartTitleEl) {
        chartTitleEl.textContent = tf === 'daily'
            ? 'Grafik Tren Proyeksi Volume Harian (7 Hari ke Depan)'
            : (tf === 'weekly' ? 'Grafik Tren Proyeksi Volume Mingguan (4 Pekan ke Depan)' : 'Grafik Tren Proyeksi Volume Bulanan (6 Bulan ke Depan)');
    }
    if (chartSubEl) {
        chartSubEl.textContent = tf === 'daily'
            ? 'Estimasi volume sampah harian (m³/hari) mulai besok per wilayah kota dan agregat seluruh DKI Jakarta.'
            : (tf === 'weekly' ? 'Akumulasi volume sampah per pekan (m³/pekan) untuk proyeksi kebutuhan armada truk.' : 'Estimasi proyeksi volume sampah per bulan (m³/bulan) untuk perencanaan jangka menengah.');
    }

    const chipsEl = document.getElementById('predRegionChips');
    if (chipsEl) {
        const list = ['Semua', ...rows.map(r => r.k)];
        chipsEl.innerHTML = list.map(k => {
            const active = k === selRegion;
            const col = PRED_COLORS[k] || 'var(--acc)';
            const label = k === 'Semua' ? 'Seluruh DKI' : 'Jakarta ' + k;
            return `<button type="button" onclick="selectPredRegion('${k}')" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-200 active:scale-95 whitespace-nowrap ${active ? 'bg-acc text-white shadow-md shadow-acc/25 scale-[1.02]' : 'bg-surface/70 text-mut border border-line/60 hover:bg-surface hover:text-ink hover:border-line'}" style="${active && k !== 'Semua' ? `background-color:${col}; border-color:${col}; color:#fff;` : ''}">
                <span class="inline-block w-2 h-2 rounded-full mr-1.5" style="background-color:${active && k !== 'Semua' ? '#fff' : col}"></span>${label}
            </button>`;
        }).join('');
    }

    const W = 760, H = 280, L = 56, R = 20, T = 20, B = 36;
    const N = Math.max(...rows.map(r => r.p.length), 1);
    const dateMeta = getPredLabels(tf, N);

    const x = i => L + (N > 1 ? (i * (W - L - R) / (N - 1)) : (W - L - R) / 2);
    const totals = Array.from({ length: N }, (_, i) => rows.reduce((acc, r) => acc + (r.p[i] || 0), 0));

    let minV, maxV;
    if (selRegion === 'Semua') {
        const allV = [...totals, ...rows.flatMap(r => r.p)];
        minV = Math.min(...allV) * 0.85;
        maxV = Math.max(...allV) * 1.08;
    } else {
        const targetRow = rows.find(r => r.k === selRegion);
        const targetV = targetRow ? targetRow.p : [100];
        minV = Math.min(...targetV) * 0.88;
        maxV = Math.max(...targetV) * 1.12;
    }
    if (minV === maxV) { minV -= 10; maxV += 10; }

    const y = v => T + (1 - (v - minV) / (maxV - minV)) * (H - T - B);

    let svgContent = `
        <defs>
            <linearGradient id="predAreaGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="${PRED_COLORS[selRegion] || 'var(--acc)'}" stop-opacity="0.28"/>
                <stop offset="100%" stop-color="${PRED_COLORS[selRegion] || 'var(--acc)'}" stop-opacity="0.02"/>
            </linearGradient>
            <linearGradient id="totalAreaGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="var(--acc)" stop-opacity="0.20"/>
                <stop offset="100%" stop-color="var(--acc)" stop-opacity="0.01"/>
            </linearGradient>
            <filter id="glowFilter" x="-20%" y="-20%" width="140%" height="140%">
                <feDropShadow dx="0" dy="2" stdDeviation="3" flood-opacity="0.25"/>
            </filter>
        </defs>
    `;

    // Horizontal Grid Lines
    for (let k = 0; k <= 4; k++) {
        const val = minV + (maxV - minV) * k / 4;
        const yy = y(val);
        svgContent += `
            <line x1="${L}" x2="${W - R}" y1="${yy}" y2="${yy}" stroke="var(--line)" stroke-dasharray="3 5" opacity="0.8"/>
            <text x="${L - 8}" y="${yy + 4}" text-anchor="end" font-size="11" font-weight="600" fill="var(--mut)">${f0(val)}</text>
        `;
    }

    // X-axis labels
    for (let i = 0; i < N; i++) {
        svgContent += `
            <text x="${x(i)}" y="${H - 10}" text-anchor="middle" font-size="11" font-weight="600" fill="var(--mut)">${dateMeta.short[i] || ''}</text>
        `;
    }

    const buildPath = (pts) => pts.map((v, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1)).join(' ');

    if (selRegion === 'Semua') {
        // Individual regional lines
        rows.forEach(r => {
            const col = PRED_COLORS[r.k] || 'var(--acc)';
            const dPath = buildPath(r.p);
            svgContent += `
                <path d="${dPath}" fill="none" stroke="${col}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" opacity="0.75" class="transition-all hover:opacity-100 hover:stroke-[3.2]"/>
            `;
            r.p.forEach((v, i) => {
                svgContent += `<circle cx="${x(i).toFixed(1)}" cy="${y(v).toFixed(1)}" r="3" fill="var(--panel)" stroke="${col}" stroke-width="2"/>`;
            });
        });

        // Total DKI line
        const totalPath = buildPath(totals);
        const totalArea = totalPath + ` L${x(N - 1).toFixed(1)} ${H - B} L${x(0).toFixed(1)} ${H - B} Z`;
        svgContent += `
            <path d="${totalArea}" fill="url(#totalAreaGrad)"/>
            <path d="${totalPath}" fill="none" stroke="var(--acc)" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" filter="url(#glowFilter)"/>
        `;
        totals.forEach((v, i) => {
            svgContent += `<circle cx="${x(i).toFixed(1)}" cy="${y(v).toFixed(1)}" r="4.5" fill="var(--panel)" stroke="var(--acc)" stroke-width="2.5"/>`;
        });
    } else {
        // Single focused region
        const targetRow = rows.find(r => r.k === selRegion);
        if (targetRow) {
            const col = PRED_COLORS[targetRow.k] || 'var(--acc)';
            rows.filter(r => r.k !== selRegion).forEach(r => {
                const otherCol = PRED_COLORS[r.k] || 'var(--line)';
                svgContent += `
                    <path d="${buildPath(r.p)}" fill="none" stroke="${otherCol}" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity="0.22"/>
                `;
            });

            const targetPath = buildPath(targetRow.p);
            const targetArea = targetPath + ` L${x(N - 1).toFixed(1)} ${H - B} L${x(0).toFixed(1)} ${H - B} Z`;
            svgContent += `
                <path d="${targetArea}" fill="url(#predAreaGrad)"/>
                <path d="${targetPath}" fill="none" stroke="${col}" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" filter="url(#glowFilter)"/>
            `;
            targetRow.p.forEach((v, i) => {
                svgContent += `<circle cx="${x(i).toFixed(1)}" cy="${y(v).toFixed(1)}" r="5" fill="var(--panel)" stroke="${col}" stroke-width="3"/>`;
            });
        }
    }

    svgContent += `
        <line id="predGuideLine" x1="-20" x2="-20" y1="${T}" y2="${H - B}" stroke="var(--mut)" stroke-width="1.5" stroke-dasharray="3 4" opacity="0"/>
        <circle id="predHoverDot" cx="-20" cy="-20" r="6" fill="var(--panel)" stroke="var(--acc)" stroke-width="3" opacity="0"/>
    `;

    chartSvg.innerHTML = svgContent;

    const tip = document.getElementById('predTip');
    const guide = document.getElementById('predGuideLine');
    const hoverDot = document.getElementById('predHoverDot');

    const handlePointer = (ev) => {
        const b = chartSvg.getBoundingClientRect();
        const px = (ev.clientX - b.left) / b.width * W;
        let bestIdx = 0, bestDist = Infinity;
        for (let i = 0; i < N; i++) {
            const dist = Math.abs(px - x(i));
            if (dist < bestDist) {
                bestDist = dist;
                bestIdx = i;
            }
        }
        const activeX = x(bestIdx);
        if (guide) {
            guide.setAttribute('x1', activeX);
            guide.setAttribute('x2', activeX);
            guide.setAttribute('opacity', '0.8');
        }

        const dateHeader = dateMeta.full[bestIdx] || dateMeta.short[bestIdx];

        if (selRegion === 'Semua') {
            const totVal = totals[bestIdx] || 0;
            if (hoverDot) {
                hoverDot.setAttribute('cx', activeX);
                hoverDot.setAttribute('cy', y(totVal));
                hoverDot.setAttribute('stroke', 'var(--acc)');
                hoverDot.setAttribute('opacity', '1');
            }
            if (tip) {
                const rowsList = rows.map(r => {
                    const val = r.p[bestIdx] || 0;
                    const col = PRED_COLORS[r.k] || 'var(--acc)';
                    return `
                        <div class="flex items-center justify-between gap-4 py-0.5">
                            <span class="flex items-center gap-1.5 text-mut">
                                <span class="w-2 h-2 rounded-full" style="background-color:${col}"></span>
                                Jakarta ${r.k}
                            </span>
                            <span class="font-extrabold text-bg num">${f0(val)} m³</span>
                        </div>
                    `;
                }).join('');

                tip.innerHTML = `
                    <div class="text-[11px] text-mut font-semibold mb-1 pb-1 border-b border-line/20">${dateHeader}</div>
                    <div class="space-y-0.5 text-xs">${rowsList}</div>
                    <div class="mt-1.5 pt-1.5 border-t border-line/20 flex items-center justify-between gap-3 text-xs">
                        <span class="font-bold text-acc">Total DKI:</span>
                        <span class="font-extrabold text-bg num">${f0(totVal)} m³ (${trk(totVal)} truk)</span>
                    </div>
                `;
            }
        } else {
            const targetRow = rows.find(r => r.k === selRegion);
            const val = targetRow ? (targetRow.p[bestIdx] || 0) : 0;
            const col = PRED_COLORS[selRegion] || 'var(--acc)';
            if (hoverDot) {
                hoverDot.setAttribute('cx', activeX);
                hoverDot.setAttribute('cy', y(val));
                hoverDot.setAttribute('stroke', col);
                hoverDot.setAttribute('opacity', '1');
            }
            if (tip) {
                const trukCount = trk(val);
                tip.innerHTML = `
                    <div class="text-[11px] text-mut font-semibold mb-0.5">${dateHeader}</div>
                    <div class="text-xs font-bold text-mut mb-1">Jakarta ${selRegion}</div>
                    <div class="font-extrabold text-sm text-bg flex items-center gap-2 num">
                        <span class="w-2 h-2 rounded-full" style="background-color:${col}"></span>
                        ${f0(val)} m³
                        <span class="text-[11px] text-mut font-normal">(${trukCount} truk · ${trukCount * 3} kru)</span>
                    </div>
                `;
            }
        }

        if (tip) {
            tip.style.left = Math.max(90, Math.min(b.width - 90, activeX / W * b.width)) + 'px';
            tip.style.top = Math.max(6, (selRegion === 'Semua' ? y(totals[bestIdx]) : y(rows.find(r => r.k === selRegion)?.p[bestIdx] || minV)) / H * b.height - 70) + 'px';
            tip.classList.remove('hidden');
        }
    };

    chartSvg.onpointermove = handlePointer;
    chartSvg.onpointerdown = handlePointer;
    chartSvg.onpointerleave = () => {
        if (tip) tip.classList.add('hidden');
        if (guide) guide.setAttribute('opacity', '0');
        if (hoverDot) hoverDot.setAttribute('opacity', '0');
    };

    const legendEl = document.getElementById('predChartLegend');
    if (legendEl) {
        legendEl.innerHTML = [
            ...(selRegion === 'Semua' ? [{ k: 'Semua', label: 'Total Seluruh DKI', col: 'var(--acc)' }] : []),
            ...rows.map(r => ({ k: r.k, label: `Jakarta ${r.k}`, col: PRED_COLORS[r.k] || 'var(--acc)' }))
        ].map(item => `
            <button type="button" onclick="selectPredRegion('${item.k}')" class="flex items-center gap-1.5 transition-all hover:scale-105 active:scale-95 ${item.k === selRegion ? 'text-ink font-bold ring-1 ring-line rounded-lg px-2 py-0.5 bg-surface/50' : 'text-mut font-medium'}">
                <span class="w-2.5 h-2.5 rounded-full inline-block shrink-0" style="background-color:${item.col}"></span>
                <span>${item.label}</span>
            </button>
        `).join('');
    }
}

function setTimeframe(tf) {
    currentTimeframe = tf;
    document.querySelectorAll('.tf-btn').forEach(btn => {
        const active = btn.dataset.tf === tf;
        btn.classList.toggle('on', active);
        btn.classList.toggle('bg-acc', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('shadow-md', active);
        btn.classList.toggle('shadow-acc/25', active);
        btn.classList.toggle('scale-[1.02]', active);

        btn.classList.toggle('bg-surface/70', !active);
        btn.classList.toggle('text-mut', !active);
        btn.classList.toggle('border', !active);
        btn.classList.toggle('border-line/60', !active);

        const badge = btn.querySelector('.tf-badge');
        if (badge) {
            badge.className = `tf-badge text-[10px] font-semibold px-1.5 py-0.5 rounded-md transition ${active ? 'bg-white/20 text-white opacity-95' : 'bg-ink/5 text-mut opacity-80'}`;
        }
    });

    const thAvg = document.getElementById('thAvg');
    if (thAvg) {
        thAvg.textContent = tf === 'daily' ? 'Rata-rata (m³/hari)' : (tf === 'weekly' ? 'Rata-rata (m³/pekan)' : 'Rata-rata (m³/bulan)');
    }
    drawP();
}

let drawPSeq = 0;
function renderPrediksiTable(rows) {
    const tbody = document.getElementById('tbodyPrediksi');
    if (!tbody) return;

    predCurrentRows = rows;
    const tf = currentTimeframe;
    const N = Math.max(...rows.map(r => r.p.length), 1);
    const dateMeta = getPredLabels(tf, N);

    tbody.innerHTML = rows.map((r, rowIdx) => {
        const mn = Math.min(...r.p), mx = Math.max(...r.p);
        const wSpark = 100, hSpark = 28;
        const pts = r.p.map((v, j) => `${(j * wSpark / Math.max(1, r.p.length - 1)).toFixed(0)},${(hSpark - 4 - (v - mn) / (mx - mn || 1) * (hSpark - 8)).toFixed(1)}`).join(' ');
        const polyArea = pts + ` ${wSpark},${hSpark} 0,${hSpark}`;
        const isSiaga = r.status === 'Siaga' || r.ch > 2.0;
        const isWaspada = !isSiaga && (r.status === 'Waspada' || r.ch > 0.5);
        const statusLabel = isSiaga ? 'Siaga' : (isWaspada ? 'Waspada' : 'Normal');
        const statusColor = isSiaga ? 'var(--acc)' : (isWaspada ? '#D97706' : 'var(--grn)');
        const regColor = PRED_COLORS[r.k] || statusColor;
        const isSelected = r.k === predSelRegion;

        const dots = r.p.map((v, j) => {
            const cx = (j * wSpark / Math.max(1, r.p.length - 1)).toFixed(0);
            const cy = (hSpark - 4 - (v - mn) / (mx - mn || 1) * (hSpark - 8)).toFixed(1);
            const tipText = `${dateMeta.short[j] || ('T' + (j + 1))}: ${f0(v)} m³`;
            return `<circle cx="${cx}" cy="${cy}" r="2.5" fill="var(--panel)" stroke="${regColor}" stroke-width="1.8"><title>${tipText}</title></circle>`;
        }).join('');

        return `
            <tr class="row-hover border-b border-line last:border-0 cursor-pointer ${isSelected ? 'bg-acc/[0.05] ring-1 ring-acc/30' : ''}" onclick="selectPredRegion('${r.k}')">
                <td class="p-4 font-bold text-ink">
                    <span class="inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color:${regColor}"></span>
                        <span>${r.label || ('Jakarta ' + r.k)}</span>
                    </span>
                </td>
                <td class="p-4">
                    <div class="inline-flex items-center gap-2 group/spark" title="Klik baris untuk sorot pada grafik tren utama">
                        <svg width="${wSpark}" height="${hSpark}" viewBox="0 0 ${wSpark} ${hSpark}" class="overflow-visible">
                            <defs>
                                <linearGradient id="spkGrad_${rowIdx}" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="${regColor}" stop-opacity="0.30"/>
                                    <stop offset="100%" stop-color="${regColor}" stop-opacity="0.02"/>
                                </linearGradient>
                            </defs>
                            <polygon points="${polyArea}" fill="url(#spkGrad_${rowIdx})"/>
                            <polyline points="${pts}" fill="none" stroke="${regColor}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            ${dots}
                        </svg>
                    </div>
                </td>
                <td class="p-4 text-right num font-extrabold text-ink">${f0(r.avg)}</td>
                <td class="p-4 text-right num font-bold" style="color:${r.ch >= 0 ? 'var(--acc)' : 'var(--grn)'}">
                    ${r.ch >= 0 ? '+' : ''}${r.ch.toFixed(1).replace('.', ',')}%
                </td>
                <td class="p-4 text-right num font-extrabold text-ink">${r.t} unit</td>
                <td class="p-4 text-right num text-mut font-semibold">${r.pCount || (r.t * 3)} orang</td>
                <td class="p-4">
                    <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-1 rounded-full border" style="background:color-mix(in srgb, ${statusColor} 12%, transparent); color:${statusColor}; border-color:${statusColor}">
                        ${statusLabel}
                    </span>
                </td>
            </tr>
        `;
    }).join('');

    const tot = rows.reduce((a, r) => a + r.t, 0);
    const hi = rows.reduce((a, b) => a.ch > b.ch ? a : b);
    const metrikTest = (SIPEKA_ML_CFG.meta && SIPEKA_ML_CFG.meta.metrik_test) || {};
    const maeVal = metrikTest.mae !== undefined ? Number(metrikTest.mae).toFixed(3).replace('.', ',') : '-';
    const rmseVal = metrikTest.rmse !== undefined ? Number(metrikTest.rmse).toFixed(3).replace('.', ',') : '-';
    const modelVer = (SIPEKA_ML_CFG.meta && SIPEKA_ML_CFG.meta.model_version) || 'LinearRegression v2';

    const recs = document.getElementById('recsPrediksi');
    if (recs) {
        recs.innerHTML = [
            ['Total Kebutuhan Armada', `${f0(tot)} Truk`, `Serta ${f0(tot * 3)} personil UPK BA siap operasional untuk mengcover seluruh titik aliran badan air.`],
            ['Fokus Prioritas Wilayah', hi.label || `Jakarta ${hi.k}`, `Perubahan volume ${hi.ch >= 0 ? '+' : ''}${hi.ch.toFixed(1).replace('.', ',')}% dibanding baseline. Siagakan unit ponton / mini excavator.`],
            ['Evaluasi Model Terlatih', `MAE ${maeVal} m³`, `RMSE test ${rmseVal} m³ · Model ${modelVer} (.pkl & .h5) terkalibrasi pada data historis DKI Jakarta.`]
        ].map(([a, b, c]) => `
            <div class="card-lift rounded-3xl bg-panel border border-line p-5 sm:p-6 shadow-subtle flex flex-col justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-mut mb-1">${a}</div>
                    <div class="font-head font-extrabold text-2xl sm:text-3xl text-ink tracking-tight mb-1">${b}</div>
                    <p class="text-xs sm:text-sm text-mut leading-relaxed">${c}</p>
                </div>
            </div>
        `).join('');
    }
}

function drawP() {
    const reqId = ++drawPSeq;
    const tf = currentTimeframe;

    const mapApiSummary = (items) => items.map(item => ({
        k: String(item.wilayah || '').replace('Jakarta ', ''),
        label: item.wilayah,
        p: Array.isArray(item.sparkline) && item.sparkline.length > 0 ? item.sparkline : [item.volume_rata_rata],
        avg: Number(item.volume_rata_rata) || 0,
        ch: Number(item.perubahan_persen) || 0,
        t: Number(item.kebutuhan_truk) || 1,
        pCount: Number(item.kebutuhan_petugas) || 3,
        status: item.status_kedaruratan || 'Normal'
    }));

    const renderAll = (rows) => {
        predCurrentRows = rows;
        renderPrediksiChart(rows, tf, predSelRegion);
        renderPrediksiTable(rows);
    };

    if (mlSummaryCache[tf]) {
        renderAll(mapApiSummary(mlSummaryCache[tf]));
        return;
    }

    fetchPredictionSummary(tf).then(items => {
        if (reqId !== drawPSeq || currentTimeframe !== tf) return;
        if (items) {
            renderAll(mapApiSummary(items));
            return;
        }
        const multiplier = tf === 'weekly' ? 7 : (tf === 'monthly' ? 30 : 1);
        const rows = Object.keys(WIL).map(k => {
            const S = series(k, tf);
            const splitIdx = tf === 'daily' ? 30 : (tf === 'weekly' ? 8 : 5);
            const p = S.slice(splitIdx).map(s => s.v);
            const h = S.slice(0, splitIdx).map(s => s.v);
            const avg = p.reduce((a, b) => a + b, 0) / (p.length || 1);
            const base = h.slice(-3).reduce((a, b) => a + b, 0) / 3;
            const ch = ((avg / (base || 1)) - 1) * 100;
            const dailyVol = avg / multiplier;
            return { k, label: `Jakarta ${k}`, p, avg, ch, t: trk(dailyVol), pCount: trk(dailyVol) * 3, status: ch > 2.0 ? 'Siaga' : 'Normal' };
        });
        renderAll(rows);
    });
}

// --- Modal Helper Functions ---
function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;

    // Teleport modal directly to document.body so it is never trapped inside
    // transformed, overflow-hidden, or tall scrollable view sections
    if (el.parentElement !== document.body) {
        document.body.appendChild(el);
    }

    el.classList.remove('opacity-0', 'pointer-events-none');
    el.classList.add('opacity-100', 'pointer-events-auto');

    const box = el.querySelector('#' + id + '-box') || el.children[0];
    if (box) {
        box.classList.remove('scale-95');
        box.classList.add('scale-100');
    }

    document.body.style.overflow = 'hidden';

    if (id === 'modalTambahPantau') {
        ensureAllSpotsLoaded().then(() => populateSpotSelects('tambah'));
    }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;

    el.classList.add('opacity-0', 'pointer-events-none');
    el.classList.remove('opacity-100', 'pointer-events-auto');

    const box = el.querySelector('#' + id + '-box') || el.children[0];
    if (box) {
        box.classList.add('scale-95');
        box.classList.remove('scale-100');
    }

    // Check if any other modal is still visible
    const openModals = document.querySelectorAll('.modal-backdrop.opacity-100');
    if (openModals.length === 0) {
        document.body.style.overflow = '';
    }
}

// Global escape key handler to dismiss any open modal
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const openBackdrop = document.querySelector('.modal-backdrop.opacity-100');
        if (openBackdrop && openBackdrop.id) {
            closeModal(openBackdrop.id);
        }
    }
});

function openLoginModal() {
    openModal('loginModal');
}

// Safe event trigger helpers using data attributes
function triggerCekSpot(btn) {
    if (!btn) return;
    const d = btn.dataset;
    cekKedaruratanModal(d.name || '', d.statusLabel || '', d.statusKedaruratan || '', d.volume || '0', d.truk || '0', d.lat || '', d.lng || '', d.koord || '');
}

function triggerEditSpot(btn) {
    if (!btn) return;
    const d = btn.dataset;
    editMasterLokasiModal(d.id, d.lps, d.kode, d.wilayah, d.kab, d.kec, d.kel, d.statusLahan, d.luas, d.alat, d.truk, d.koord, d.lat, d.lng);
}

function triggerHapusSpot(btn) {
    if (!btn) return;
    const d = btn.dataset;
    hapusMasterLokasiModal(d.id, d.lps);
}

function triggerEditLaporan(btn) {
    if (!btn) return;
    const d = btn.dataset;
    editLaporanModal(d.id, d.titik, d.tonase, d.ritase, d.catatan);
}

function triggerAdminEditLaporan(btn) {
    if (!btn) return;
    const d = btn.dataset;
    adminEditLaporanModal(d.id, d.spot, d.tonase, d.ritase, d.status, d.catatan);
}

function triggerEditPetugas(btn) {
    if (!btn) return;
    const d = btn.dataset;
    editPetugasModal(d.id, d.nama, d.wilayah, d.posko, d.telp, d.status, d.tugas);
}

function triggerHapusPetugas(btn) {
    if (!btn) return;
    const d = btn.dataset;
    hapusPetugasModal(d.id, d.nama);
}

// --- Toast Feedback ---
function showToast(msg, icon = 'info') {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMsg');
    const toastIcon = document.getElementById('toastIcon');
    if (!toast) return;

    toastMsg.textContent = msg;
    toastIcon.innerHTML = icon === 'check'
        ? '<svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
        : '<svg class="w-5 h-5 text-acc" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';

    toast.classList.remove('opacity-0', 'translate-y-12', 'pointer-events-none');
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-12', 'pointer-events-none');
    }, 3200);
}

// --- Interactive: Titik Pantau (Server-Side Paginated Lazy Loading & Instant Client Cache) ---
let SIPEKA_ALL_SPOTS = Array.isArray(SIPEKA_ML_CFG.spots) ? SIPEKA_ML_CFG.spots : [];
let spotsLoadPromise = null;
const spotQueryCache = new Map();
const SPOT_PAGE_STEP = 24;
let spotLoadedCount = Array.isArray(SIPEKA_ML_CFG.spots) ? SIPEKA_ML_CFG.spots.length : 12;
let spotTotalAvailable = Number(SIPEKA_ML_CFG.totalSpots || 974);
let spotActiveWilayah = 'SEMUA';
let spotSearchQuery = '';
let spotIsFetching = false;
let spotHasMore = true;
let spotSearchTimer = null;
let spotIntersectionObserver = null;

function getFilteredSpotsInMemory(wil, query) {
    if (!Array.isArray(SIPEKA_ALL_SPOTS) || SIPEKA_ALL_SPOTS.length === 0) return [];
    const q = (query || '').toLowerCase().trim();
    return SIPEKA_ALL_SPOTS.filter(s => {
        if (!isWilayahMatch(s.wilayah_grup || s.kab, wil)) return false;
        if (q) {
            const haystack = `${s.lps || ''} ${s.kel || ''} ${s.kec || ''} ${s.kab || ''} ${s.nama_koordinator || ''}`.toLowerCase();
            if (!haystack.includes(q)) return false;
        }
        return true;
    });
}

function ensureAllSpotsLoaded() {
    if (SIPEKA_ALL_SPOTS.length > 50) return Promise.resolve(SIPEKA_ALL_SPOTS);
    if (spotsLoadPromise) return spotsLoadPromise;

    const spotsUrl = getEndpoint('spots', '/ml/spots') + '?all=true';
    spotsLoadPromise = fetch(spotsUrl)
        .then(res => (res.ok ? res.json() : null))
        .then(payload => {
            if (payload && Array.isArray(payload.data)) {
                SIPEKA_ALL_SPOTS = payload.data;
            }
            return SIPEKA_ALL_SPOTS;
        })
        .catch(() => SIPEKA_ALL_SPOTS);
    return spotsLoadPromise;
}

function normalizeWilayah(str) {
    if (!str) return '';
    return String(str)
        .toUpperCase()
        .replace(/KOTA\s+ADM(INISTRASI)?\.?\s*/gi, '')
        .replace(/JAKARTA\s*/gi, '')
        .replace(/DKI\s*/gi, '')
        .trim();
}

function isWilayahMatch(spotWilayah, targetWilayah) {
    if (!targetWilayah || targetWilayah === 'SEMUA') return true;
    const targetNorm = normalizeWilayah(targetWilayah);
    if (!targetNorm || targetNorm === 'SEMUA') return true;
    const spotNorm = normalizeWilayah(spotWilayah);
    return spotNorm.includes(targetNorm) || targetNorm.includes(spotNorm);
}

function cleanKoordMeta(rawKoord) {
    const raw = rawKoord || 'Tim UPK BA';
    const splitKoord = String(raw).split(/[-–]|(?:\bno\s*tlp\b)/i);
    let clean = (splitKoord[0] || 'Tim UPK BA').trim();
    if (!clean || ['tidak ada', 'null', '-'].includes(clean.toLowerCase())) {
        clean = 'Tim UPK BA';
    } else {
        clean = clean.toLowerCase().replace(/\b\w/g, l => l.toUpperCase());
    }
    return { raw, clean, initial: clean.charAt(0).toUpperCase() };
}

function escapeHtmlAttr(val) {
    return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function buildSpotCardHtml(spot) {
    const status = spot.ml_status || 'normal';
    const statusLabel = status === 'siaga' ? 'Siaga Lonjakan' : (status === 'waspada' ? 'Waspada' : 'Normal');
    const predM3 = Number(spot.ml_prediksi_m3 ?? 1.1);
    const truk = Number(spot.ml_truk ?? Math.max(1, Math.ceil(predM3 / 16)));
    const beban = Number(spot.ml_beban_persen ?? 28);
    const bebanText = status === 'siaga' ? 'Tinggi' : (status === 'waspada' ? 'Sedang' : 'Lancar');
    const badgeCls = status === 'siaga'
        ? 'bg-acc/15 text-acc border-acc/25'
        : (status === 'waspada' ? 'bg-amber-500/15 text-amber-600 border-amber-500/25' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20');
    const dotCls = status === 'siaga' ? 'bg-acc' : (status === 'waspada' ? 'bg-amber-500' : 'bg-emerald-500');
    const textCls = status === 'siaga' ? 'text-acc font-bold' : (status === 'waspada' ? 'text-amber-500 font-bold' : 'text-emerald-600');
    const koordInfo = cleanKoordMeta(spot.nama_koordinator);

    return `
        <div class="spot-card card-lift rounded-3xl bg-panel border border-line p-5 sm:p-6 flex flex-col justify-between shadow-subtle"
             data-name="${escapeHtmlAttr(String(spot.lps || '').toLowerCase())}"
             data-wil="${escapeHtmlAttr(String(spot.wilayah_grup || '').toUpperCase())}"
             data-kec="${escapeHtmlAttr(String(spot.kec || '').toLowerCase())}">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="text-[11px] font-bold text-mut px-2.5 py-1 rounded-lg bg-surface border border-line font-mono">
                        #${spot.id_spot} · ${escapeHtmlAttr(spot.kec || spot.wilayah_grup)}
                    </span>
                    <span class="inline-flex items-center text-xs font-bold px-2.5 py-0.5 rounded-full border ${badgeCls}">
                        ${statusLabel}
                    </span>
                </div>
                <h3 class="font-head font-extrabold text-base text-ink mb-1 line-clamp-1 tracking-tight" title="${escapeHtmlAttr(spot.lps)}">
                    ${escapeHtmlAttr(spot.lps)}
                </h3>
                <p class="text-xs text-mut mb-4 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-mut shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span class="truncate">${escapeHtmlAttr(spot.kel || spot.kec || '-')}, ${escapeHtmlAttr(spot.kab || spot.wilayah_grup)}</span>
                </p>
                <div class="p-3.5 rounded-2xl bg-surface border border-line text-xs mb-4 space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-mut text-[10px] block font-medium">Prediksi Sampah:</span>
                            <span class="font-extrabold text-ink num text-sm">${predM3} m³</span>
                        </div>
                        <div>
                            <span class="text-mut text-[10px] block font-medium">Armada Truk:</span>
                            <span class="font-extrabold text-ink num text-sm">${truk} unit</span>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between items-center text-[10px] text-mut mb-1 font-semibold">
                            <span>Beban Kapasitas Aliran</span>
                            <span class="${textCls}">${beban}% (${bebanText})</span>
                        </div>
                        <div class="w-full bg-line/60 h-1.5 rounded-full overflow-hidden">
                            <div class="h-full rounded-full ${dotCls}" style="width: ${beban}%"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pt-3.5 border-t border-line flex items-center justify-between gap-2.5 text-xs">
                <div class="flex items-center gap-2 min-w-0" title="Koordinator: ${escapeHtmlAttr(koordInfo.raw)}">
                    <div class="w-7 h-7 rounded-full bg-acc/10 text-acc flex items-center justify-center font-bold text-[11px] shrink-0 border border-acc/20 shadow-2xs">
                        ${koordInfo.initial}
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] text-mut block font-semibold leading-none">Koordinator</span>
                        <span class="text-ink font-bold text-xs truncate block mt-0.5 max-w-[130px] sm:max-w-[150px]">
                            ${escapeHtmlAttr(koordInfo.clean)}
                        </span>
                    </div>
                </div>
                <button type="button"
                    onclick="triggerCekSpot(this)"
                    data-name="${escapeHtmlAttr(spot.lps)}"
                    data-status-label="${statusLabel}"
                    data-status-kedaruratan="${status}"
                    data-volume="${predM3}"
                    data-truk="${truk}"
                    data-lat="${spot.lat ?? ''}"
                    data-lng="${spot.lng ?? ''}"
                    data-koord="${escapeHtmlAttr(koordInfo.raw)}"
                    class="shrink-0 px-3 py-1.5 rounded-xl bg-acc/10 hover:bg-acc text-acc hover:text-white font-bold text-xs transition-all active:scale-95 flex items-center gap-1.5 shadow-2xs">
                    <span>Detail</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>
    `;
}

function updateSpotPaginationUI(loaded, total, hasMore) {
    const infoEl = document.getElementById('spotPaginationInfo');
    const btnMore = document.getElementById('btnLoadMoreSpots');
    const btnAll = document.getElementById('btnShowAllSpots');
    const totalCountEl = document.getElementById('totalSpotsCount');

    if (totalCountEl && total !== undefined) {
        const filterNote = (spotActiveWilayah && spotActiveWilayah !== 'SEMUA') ? ' (' + spotActiveWilayah + ')' : '';
        totalCountEl.textContent = total + ' titik' + filterNote;
    }

    if (infoEl) {
        const filterNote = (spotActiveWilayah && spotActiveWilayah !== 'SEMUA') ? ' (' + spotActiveWilayah + ')' : '';
        infoEl.textContent = 'Menampilkan ' + loaded + ' dari ' + total + ' titik' + filterNote;
    }

    if (btnMore) {
        btnMore.style.display = hasMore ? '' : 'none';
        btnMore.disabled = spotIsFetching;
        btnMore.innerHTML = spotIsFetching
            ? '<span class="inline-flex items-center gap-2"><svg class="w-3.5 h-3.5 animate-spin text-acc" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Memuat titik...</span>'
            : 'Muat ' + Math.min(SPOT_PAGE_STEP, Math.max(1, total - loaded)) + ' Titik Lagi';
    }

    if (btnAll) {
        btnAll.style.display = hasMore ? '' : 'none';
        btnAll.disabled = spotIsFetching;
    }
}

async function loadMoreSpots(step = SPOT_PAGE_STEP) {
    if (spotIsFetching || !spotHasMore) return;

    // 1. INSTAN DARI MEMORI: Jika data lengkap sudah tersedia di browser (0ms)
    if (SIPEKA_ALL_SPOTS.length > 50) {
        const allFiltered = getFilteredSpotsInMemory(spotActiveWilayah, spotSearchQuery);
        const nextSlice = allFiltered.slice(spotLoadedCount, spotLoadedCount + step);
        if (nextSlice.length > 0) {
            const grid = document.getElementById('spotCardsGrid');
            if (grid) {
                grid.insertAdjacentHTML('beforeend', nextSlice.map(buildSpotCardHtml).join(''));
            }
            spotLoadedCount += nextSlice.length;
            spotHasMore = spotLoadedCount < allFiltered.length;
        } else {
            spotHasMore = false;
        }
        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
        return;
    }

    spotIsFetching = true;
    updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);

    const baseUrl = getEndpoint('spots', '/ml/spots');
    const params = new URLSearchParams({
        offset: spotLoadedCount,
        limit: step,
    });
    if (spotActiveWilayah && spotActiveWilayah !== 'SEMUA') {
        params.set('wilayah', spotActiveWilayah);
    }
    if (spotSearchQuery) {
        params.set('q', spotSearchQuery);
    }

    try {
        const res = await fetch(baseUrl + '?' + params.toString());
        if (!res.ok) throw new Error('Gagal memuat titik pantau');
        const payload = await res.json();

        if (payload && Array.isArray(payload.data) && payload.data.length > 0) {
            const grid = document.getElementById('spotCardsGrid');
            if (grid) {
                grid.insertAdjacentHTML('beforeend', payload.data.map(buildSpotCardHtml).join(''));
            }
            spotLoadedCount += payload.data.length;
            spotTotalAvailable = payload.total ?? spotTotalAvailable;
            spotHasMore = Boolean(payload.has_more);
        } else {
            spotHasMore = false;
        }
    } catch (err) {
        console.warn('Error lazy loading spots:', err);
    } finally {
        spotIsFetching = false;
        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
    }
}

async function loadAllSpots() {
    if (spotIsFetching || !spotHasMore) return;
    const btnAll = document.getElementById('btnShowAllSpots');
    if (btnAll) btnAll.disabled = true;

    // Muat bertahap per 48 titik agar browser tidak nge-freeze
    while (spotHasMore && !document.hidden) {
        await loadMoreSpots(48);
        await new Promise(r => setTimeout(r, 60));
        const currentTab = location.hash.slice(1) || 'ringkasan';
        if (currentTab !== 'titik-pantau') break;
    }

    if (btnAll) btnAll.disabled = false;
}

function filterSpotCards(val = null) {
    const inputMain = document.getElementById('searchSpotInput');
    const inputFloat = document.getElementById('searchSpotInputFloat');
    if (val !== null) {
        if (inputMain && inputMain.value !== val) inputMain.value = val;
        if (inputFloat && inputFloat.value !== val) inputFloat.value = val;
    }
    clearTimeout(spotSearchTimer);
    spotSearchTimer = setTimeout(() => {
        const raw = val !== null ? val : (inputMain?.value || inputFloat?.value || '');
        spotSearchQuery = String(raw).trim().toLowerCase();
        fetchAndResetSpotGrid();
    }, 150);
}

function filterByWilayah(wil) {
    if (spotActiveWilayah === wil && spotLoadedCount > 0) return;
    spotActiveWilayah = wil;

    // Update active styles chip filter seketika tanpa lag
    document.querySelectorAll('.spot-filter-chip').forEach(c => {
        const chipWil = c.dataset.wil || '';
        const active = chipWil === wil || isWilayahMatch(chipWil, wil);
        c.className = 'spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 whitespace-nowrap ' +
            (active
                ? 'bg-acc text-white border border-acc shadow-2xs'
                : 'bg-surface text-mut border border-line hover:border-ink hover:text-ink');
    });

    syncSpotListFloatingUI();
    fetchAndResetSpotGrid();
}

async function fetchAndResetSpotGrid() {
    const grid = document.getElementById('spotCardsGrid');
    if (!grid) return;

    // 1. FILTER INSTAN DI MEMORI: Jika SIPEKA_ALL_SPOTS sudah tersedia (0ms, 60fps)
    if (SIPEKA_ALL_SPOTS.length > 50) {
        spotIsFetching = false;
        const allFiltered = getFilteredSpotsInMemory(spotActiveWilayah, spotSearchQuery);
        spotTotalAvailable = allFiltered.length;
        spotLoadedCount = Math.min(SPOT_PAGE_STEP, allFiltered.length);
        spotHasMore = spotLoadedCount < spotTotalAvailable;

        if (allFiltered.length > 0) {
            const paged = allFiltered.slice(0, spotLoadedCount);
            grid.innerHTML = paged.map(buildSpotCardHtml).join('');
        } else {
            grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 p-8 text-center rounded-3xl bg-panel border border-line text-sm text-mut">Tidak ada titik saluran yang sesuai dengan kriteria filter atau pencarian.</div>';
        }

        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
        return;
    }

    // 2. CEK CLIENT CACHE QUERY
    const cacheKey = spotActiveWilayah + '|' + spotSearchQuery + '|0|' + SPOT_PAGE_STEP;
    if (spotQueryCache.has(cacheKey)) {
        const payload = spotQueryCache.get(cacheKey);
        spotIsFetching = false;
        if (payload && Array.isArray(payload.data) && payload.data.length > 0) {
            grid.innerHTML = payload.data.map(buildSpotCardHtml).join('');
            spotLoadedCount = payload.data.length;
            spotTotalAvailable = payload.total ?? payload.data.length;
            spotHasMore = Boolean(payload.has_more);
        } else {
            grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 p-8 text-center rounded-3xl bg-panel border border-line text-sm text-mut">Tidak ada titik saluran yang sesuai dengan kriteria filter atau pencarian.</div>';
            spotLoadedCount = 0;
            spotTotalAvailable = 0;
            spotHasMore = false;
        }
        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
        return;
    }

    // 3. Fallback jika data belum ada di client
    spotIsFetching = true;
    spotLoadedCount = 0;
    spotHasMore = true;

    grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 py-12 text-center text-mut text-xs sm:text-sm flex flex-col items-center justify-center gap-3">' +
        '<svg class="w-6 h-6 animate-spin text-acc" viewBox="0 0 24 24" fill="none" stroke="currentColor">' +
        '<circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle>' +
        '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
        '</svg>' +
        '<span class="font-medium">Memuat titik pantau ' + (spotActiveWilayah !== 'SEMUA' ? spotActiveWilayah : '') + '...</span>' +
        '</div>';

    updateSpotPaginationUI(0, spotTotalAvailable, true);

    const baseUrl = getEndpoint('spots', '/ml/spots');
    const params = new URLSearchParams({
        offset: 0,
        limit: SPOT_PAGE_STEP,
    });
    if (spotActiveWilayah && spotActiveWilayah !== 'SEMUA') {
        params.set('wilayah', spotActiveWilayah);
    }
    if (spotSearchQuery) {
        params.set('q', spotSearchQuery);
    }

    try {
        const res = await fetch(baseUrl + '?' + params.toString());
        if (!res.ok) throw new Error('Gagal memuat titik pantau');
        const payload = await res.json();

        spotQueryCache.set(cacheKey, payload);

        if (payload && Array.isArray(payload.data) && payload.data.length > 0) {
            grid.innerHTML = payload.data.map(buildSpotCardHtml).join('');
            spotLoadedCount = payload.data.length;
            spotTotalAvailable = payload.total ?? payload.data.length;
            spotHasMore = Boolean(payload.has_more);
        } else {
            grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 p-8 text-center rounded-3xl bg-panel border border-line text-sm text-mut">Tidak ada titik saluran yang sesuai dengan kriteria filter atau pencarian.</div>';
            spotLoadedCount = 0;
            spotTotalAvailable = 0;
            spotHasMore = false;
        }
    } catch (err) {
        grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 p-8 text-center rounded-3xl bg-panel border border-line text-sm text-acc">Terjadi kendala saat memuat titik saluran. Silakan coba kembali.</div>';
        spotHasMore = false;
    } finally {
        spotIsFetching = false;
        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
    }

    // Pastikan data lengkap tetap dimuat asinkron di latar belakang
    if (SIPEKA_ALL_SPOTS.length <= 50) {
        ensureAllSpotsLoaded();
    }
}

function initSpotInfiniteScroll() {
    const sentinel = document.getElementById('spotLazySentinel');
    if (!sentinel || typeof IntersectionObserver === 'undefined') return;

    if (spotIntersectionObserver) {
        spotIntersectionObserver.disconnect();
    }

    spotIntersectionObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            const currentTab = location.hash.slice(1) || 'ringkasan';
            if (currentTab === 'titik-pantau' && entry.isIntersecting && spotHasMore && !spotIsFetching) {
                loadMoreSpots();
            }
        });
    }, {
        root: null,
        rootMargin: '250px',
        threshold: 0.1,
    });

    spotIntersectionObserver.observe(sentinel);
}

// --- Interactive: Tab Peta Kedaruratan (Leaflet GIS Map & Kabupaten Filter) ---
let spotActiveTab = 'list';
let mapActiveKab = 'SEMUA';
let mapActiveStatus = 'darurat';
let mapShowBoundaries = true;
let mapFilterIsFloating = false;
let mapFilterPinnedOpen = false;
let mapFilterObserver = null;
let isMapInteracting = false;
let sharedRegionTooltip = null;
let sharedSpotTooltip = null;
let kedaruratanMap = null;
let kedaruratanLayerGroup = null;
let kedaruratanMarkerRenderer = null;
let jakartaBoundaryLayer = null;
let jakartaBoundaryRenderer = null;
let jakartaGeoJsonCache = null;
let jakartaGeoJsonPromise = null;

const KAB_CLUSTER_CENTERS = [
    { key: 'JAKARTA PUSAT', short: 'Pusat', color: '#2563EB', center: [-6.1825, 106.8340] },
    { key: 'JAKARTA UTARA', short: 'Utara', color: '#0D9488', center: [-6.1250, 106.8850] },
    { key: 'JAKARTA BARAT', short: 'Barat', color: '#9333EA', center: [-6.1650, 106.7520] },
    { key: 'JAKARTA SELATAN', short: 'Selatan', color: '#DB2777', center: [-6.2650, 106.8100] },
    { key: 'JAKARTA TIMUR', short: 'Timur', color: '#92400E', center: [-6.2350, 106.9050] },
];

const KAB_BOUNDARY_META = {
    '31.71': { color: '#2563EB', label: 'Kota Adm. Jakarta Pusat' },
    '31.72': { color: '#0D9488', label: 'Kota Adm. Jakarta Utara' },
    '31.73': { color: '#9333EA', label: 'Kota Adm. Jakarta Barat' },
    '31.74': { color: '#DB2777', label: 'Kota Adm. Jakarta Selatan' },
    '31.75': { color: '#92400E', label: 'Kota Adm. Jakarta Timur' },
};

function getBoundaryMeta(props = {}) {
    if (props.kdpkab && KAB_BOUNDARY_META[props.kdpkab]) {
        return KAB_BOUNDARY_META[props.kdpkab];
    }
    const norm = normalizeWilayah(props.kab || '');
    if (norm.includes('PUSAT')) return KAB_BOUNDARY_META['31.71'];
    if (norm.includes('UTARA')) return KAB_BOUNDARY_META['31.72'];
    if (norm.includes('BARAT')) return KAB_BOUNDARY_META['31.73'];
    if (norm.includes('SELATAN')) return KAB_BOUNDARY_META['31.74'];
    return KAB_BOUNDARY_META['31.75'];
}

function getBoundaryStyle(feature) {
    const props = (feature && feature.properties) || {};
    const meta = getBoundaryMeta(props);
    const isAll = !mapActiveKab || mapActiveKab === 'SEMUA';
    const isSelected = !isAll && isWilayahMatch(props.kab || '', mapActiveKab);

    if (isAll) {
        return {
            color: meta.color,
            weight: 1.5,
            opacity: 0.85,
            fillColor: meta.color,
            fillOpacity: 0.22,
        };
    }

    return isSelected
        ? {
            color: meta.color,
            weight: 2.5,
            opacity: 0.95,
            fillColor: meta.color,
            fillOpacity: 0.30,
        }
        : {
            color: meta.color,
            weight: 0.8,
            opacity: 0.28,
            fillColor: meta.color,
            fillOpacity: 0.05,
        };
}

function loadJakartaBoundariesLayer() {
    if (!kedaruratanMap) return Promise.resolve(null);
    if (jakartaBoundaryLayer) {
        if (mapShowBoundaries && !kedaruratanMap.hasLayer(jakartaBoundaryLayer)) {
            jakartaBoundaryLayer.addTo(kedaruratanMap);
        }
        jakartaBoundaryLayer.setStyle(getBoundaryStyle);
        return Promise.resolve(jakartaBoundaryLayer);
    }

    if (!jakartaGeoJsonPromise) {
        const boundariesUrl = getEndpoint('boundaries', '/geo/jakarta_boundaries.geojson');
        jakartaGeoJsonPromise = fetch(boundariesUrl)
            .then(res => {
                if (res.ok) return res.json();
                if (boundariesUrl !== '/geo/jakarta_boundaries.geojson') {
                    return fetch('/geo/jakarta_boundaries.geojson').then(r => (r.ok ? r.json() : null));
                }
                return null;
            })
            .then(data => {
                jakartaGeoJsonCache = data;
                if (!data) jakartaGeoJsonPromise = null;
                return data;
            })
            .catch(() => {
                jakartaGeoJsonPromise = null;
                return null;
            });
    }

    return jakartaGeoJsonPromise.then(geoData => {
        if (!geoData || !kedaruratanMap || jakartaBoundaryLayer) return jakartaBoundaryLayer;

        if (!kedaruratanMap.getPane('boundaryPane')) {
            const pane = kedaruratanMap.createPane('boundaryPane');
            pane.style.zIndex = '320';
        }
        if (!jakartaBoundaryRenderer) {
            jakartaBoundaryRenderer = L.canvas({ pane: 'boundaryPane', padding: 0.5 });
        }

        jakartaBoundaryLayer = L.geoJSON(geoData, {
            pane: 'boundaryPane',
            renderer: jakartaBoundaryRenderer,
            smoothFactor: 2.0,
            style: getBoundaryStyle,
            onEachFeature: (feature, layer) => {
                const props = feature.properties || {};
                const meta = getBoundaryMeta(props);
                const areaTxt = Number(props.luas_km2 || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                layer.on({
                    mouseover: (e) => {
                        if (isMapInteracting) return;
                        const target = e.target;
                        target.setStyle({
                            color: '#14211C',
                            weight: 2.8,
                            opacity: 1,
                            fillColor: meta.color,
                            fillOpacity: 0.42,
                        });
                        if (sharedRegionTooltip && kedaruratanMap) {
                            sharedRegionTooltip
                                .setLatLng(e.latlng)
                                .setContent(`<strong>Kec. ${escapeHtmlAttr(props.kec || '-')}</strong><br><span style="opacity:.8;font-size:11px">${escapeHtmlAttr(props.kab || meta.label)} · ${areaTxt} km²</span>`)
                                .openOn(kedaruratanMap);
                        }
                    },
                    mouseout: (e) => {
                        if (jakartaBoundaryLayer) {
                            jakartaBoundaryLayer.resetStyle(e.target);
                        }
                        if (sharedRegionTooltip && kedaruratanMap) {
                            kedaruratanMap.closeTooltip(sharedRegionTooltip);
                        }
                    },
                    click: (e) => {
                        if (kedaruratanMap && e.target.getBounds) {
                            kedaruratanMap.fitBounds(e.target.getBounds(), {
                                padding: [32, 32],
                                maxZoom: 14,
                                animate: false,
                            });
                        }
                    },
                });
            },
        });

        if (mapShowBoundaries) {
            jakartaBoundaryLayer.addTo(kedaruratanMap);
            kedaruratanMap.invalidateSize();
        }
        return jakartaBoundaryLayer;
    });
}

function toggleMapBoundaries() {
    mapShowBoundaries = !mapShowBoundaries;
    const btn = document.getElementById('btnToggleBoundaries');

    if (btn) {
        btn.textContent = mapShowBoundaries ? 'Batas Wilayah: Aktif' : 'Batas Wilayah: Nonaktif';
        btn.className = 'px-3 py-1.5 rounded-xl text-xs font-bold transition active:scale-95 ' +
            (mapShowBoundaries
                ? 'bg-acc/10 border border-acc/30 text-acc'
                : 'bg-panel border border-line text-mut hover:text-ink');
    }

    if (!kedaruratanMap) return;
    if (mapShowBoundaries) {
        loadJakartaBoundariesLayer();
    } else if (jakartaBoundaryLayer && kedaruratanMap.hasLayer(jakartaBoundaryLayer)) {
        kedaruratanMap.removeLayer(jakartaBoundaryLayer);
    }
}

let mapFilterScrollTicking = false;
let spotListFilterIsFloating = false;
let spotListFilterPinnedOpen = false;
let spotListFilterObserver = false;
let spotListScrollTicking = false;

function updateSpotListFloatingState() {
    const viewActive = document.getElementById('v-titik-pantau')?.classList.contains('on');
    if (!viewActive || spotActiveTab !== 'list') {
        if (spotListFilterIsFloating) {
            spotListFilterIsFloating = false;
            spotListFilterPinnedOpen = false;
            syncSpotListFloatingUI();
        }
        return;
    }
    const card = document.getElementById('spotListFilterCard');
    if (!card) return;

    const topThreshold = window.innerWidth >= 1024 ? 12 : 70;
    const rect = card.getBoundingClientRect();
    const shouldFloat = rect.top < topThreshold;

    if (shouldFloat !== spotListFilterIsFloating) {
        spotListFilterIsFloating = shouldFloat;
        if (!shouldFloat) {
            spotListFilterPinnedOpen = false;
        }
        syncSpotListFloatingUI();
    }
}

function initSpotListFloatingObserver() {
    if (!spotListFilterObserver) {
        const onScrollOrResize = () => {
            if (spotListScrollTicking) return;
            spotListScrollTicking = true;
            requestAnimationFrame(() => {
                spotListScrollTicking = false;
                updateSpotListFloatingState();
            });
        };
        window.addEventListener('scroll', onScrollOrResize, { passive: true });
        window.addEventListener('resize', onScrollOrResize, { passive: true });
        spotListFilterObserver = true;
    }
    updateSpotListFloatingState();
}

function syncSpotListFloatingUI() {
    const card = document.getElementById('spotListFilterCard');
    const overlay = document.getElementById('spotListFloatingOverlay');
    const expanded = document.getElementById('spotListFloatingExpanded');
    const btnLabel = document.getElementById('btnToggleSpotListFilterLabel');
    const btnIcon = document.getElementById('btnToggleSpotListFilterIcon');
    const sumWil = document.getElementById('spotListFilterSummaryWil');

    if (sumWil) {
        const wilLabelMap = {
            'SEMUA': 'Semua Wilayah',
            'JAKARTA PUSAT': 'Jakarta Pusat',
            'JAKARTA UTARA': 'Jakarta Utara',
            'JAKARTA BARAT': 'Jakarta Barat',
            'JAKARTA SELATAN': 'Jakarta Selatan',
            'JAKARTA TIMUR': 'Jakarta Timur',
        };
        sumWil.textContent = wilLabelMap[spotActiveWilayah] || spotActiveWilayah || 'Semua Wilayah';
    }

    const viewActive = document.getElementById('v-titik-pantau')?.classList.contains('on');
    const showOverlay = Boolean(viewActive && spotActiveTab === 'list' && spotListFilterIsFloating);
    if (card) {
        card.classList.toggle('opacity-0', showOverlay);
        card.classList.toggle('pointer-events-none', showOverlay);
    }
    if (overlay) overlay.classList.toggle('hidden', !showOverlay);
    if (expanded) expanded.classList.toggle('hidden', !(showOverlay && spotListFilterPinnedOpen));
    if (btnLabel) btnLabel.textContent = spotListFilterPinnedOpen ? 'Tutup' : 'Filter';
    if (btnIcon) btnIcon.classList.toggle('rotate-180', spotListFilterPinnedOpen);
}

function toggleSpotListFilterExpand() {
    spotListFilterPinnedOpen = !spotListFilterPinnedOpen;
    syncSpotListFloatingUI();
}

function updateMapFilterFloatingState() {
    const viewActive = document.getElementById('v-titik-pantau')?.classList.contains('on');
    if (!viewActive || spotActiveTab !== 'map') {
        if (mapFilterIsFloating) {
            mapFilterIsFloating = false;
            mapFilterPinnedOpen = false;
            syncMapFilterFloatingUI();
        }
        return;
    }
    const card = document.getElementById('mapFilterCard');
    if (!card) return;

    const topThreshold = window.innerWidth >= 1024 ? 12 : 70;
    const rect = card.getBoundingClientRect();
    const shouldFloat = rect.top < topThreshold;

    if (shouldFloat !== mapFilterIsFloating) {
        mapFilterIsFloating = shouldFloat;
        if (!shouldFloat) {
            mapFilterPinnedOpen = false;
        }
        syncMapFilterFloatingUI();
    }
}

function initMapFilterFloatingObserver() {
    if (!mapFilterObserver) {
        const onScrollOrResize = () => {
            if (mapFilterScrollTicking) return;
            mapFilterScrollTicking = true;
            requestAnimationFrame(() => {
                mapFilterScrollTicking = false;
                updateMapFilterFloatingState();
            });
        };
        window.addEventListener('scroll', onScrollOrResize, { passive: true });
        window.addEventListener('resize', onScrollOrResize, { passive: true });
        mapFilterObserver = true;
    }
    updateMapFilterFloatingState();
}

function syncMapFilterFloatingUI(visibleCount = null) {
    const card = document.getElementById('mapFilterCard');
    const overlay = document.getElementById('mapFilterFloatingOverlay');
    const expanded = document.getElementById('mapFilterFloatingExpanded');
    const btnLabel = document.getElementById('btnToggleMapFilterExpandLabel');
    const btnIcon = document.getElementById('btnToggleMapFilterExpandIcon');
    const sumStatus = document.getElementById('mapFilterSummaryStatus');
    const sumKab = document.getElementById('mapFilterSummaryKab');
    const sumCount = document.getElementById('mapFilterSummaryCount');

    if (sumStatus) {
        sumStatus.textContent = mapActiveStatus === 'darurat'
            ? 'Darurat (Siaga)'
            : (mapActiveStatus === 'siaga_waspada' ? 'Siaga & Waspada' : 'Semua Titik');
    }
    if (sumKab) {
        const kabMatch = KAB_CLUSTER_CENTERS.find(c => isWilayahMatch(c.key, mapActiveKab));
        sumKab.textContent = (!mapActiveKab || mapActiveKab === 'SEMUA')
            ? 'Semua Kabupaten'
            : (kabMatch ? `Jakarta ${kabMatch.short}` : mapActiveKab);
    }
    if (sumCount) {
        const countVal = visibleCount !== null
            ? visibleCount
            : (document.getElementById('mapSpotsCount')?.textContent || '0');
        sumCount.textContent = `${countVal} titik`;
    }

    const showOverlay = spotActiveTab === 'map' && mapFilterIsFloating;
    if (card) {
        card.classList.toggle('opacity-0', showOverlay);
        card.classList.toggle('pointer-events-none', showOverlay);
    }
    if (overlay) overlay.classList.toggle('hidden', !showOverlay);
    if (expanded) expanded.classList.toggle('hidden', !(showOverlay && mapFilterPinnedOpen));
    if (btnLabel) btnLabel.textContent = mapFilterPinnedOpen ? 'Tutup' : 'Buka Filter';
    if (btnIcon) btnIcon.classList.toggle('rotate-180', mapFilterPinnedOpen);
}

function toggleMapFilterExpand() {
    mapFilterPinnedOpen = !mapFilterPinnedOpen;
    syncMapFilterFloatingUI();
}

function switchSpotTab(tab) {
    spotActiveTab = tab === 'map' ? 'map' : 'list';
    const listWrap = document.getElementById('spotTabList');
    const mapWrap = document.getElementById('spotTabMap');

    if (listWrap) listWrap.classList.toggle('hidden', spotActiveTab !== 'list');
    if (mapWrap) mapWrap.classList.toggle('hidden', spotActiveTab !== 'map');

    document.querySelectorAll('.spot-tab-btn').forEach(btn => {
        const active = btn.dataset.spotTab === spotActiveTab;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.className = 'spot-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 ' +
            (active
                ? 'bg-acc text-white shadow-md shadow-acc/25'
                : 'bg-surface/70 text-mut border border-line/60 hover:bg-surface hover:text-ink hover:border-line');
    });

    if (spotActiveTab === 'map') {
        spotListFilterIsFloating = false;
        spotListFilterPinnedOpen = false;
        initMapFilterFloatingObserver();
        initOrUpdateKedaruratanMap();
        setTimeout(() => kedaruratanMap?.invalidateSize(), 60);
    } else {
        mapFilterIsFloating = false;
        mapFilterPinnedOpen = false;
        initSpotListFloatingObserver();
    }
    syncMapFilterFloatingUI();
    syncSpotListFloatingUI();
}

function filterMapByKabupaten(kab) {
    mapActiveKab = kab || 'SEMUA';
    document.querySelectorAll('.spot-map-kab-badge').forEach(badge => {
        const target = badge.dataset.mapKab || '';
        const active = target === mapActiveKab || isWilayahMatch(target, mapActiveKab);
        badge.className = 'spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 whitespace-nowrap ' +
            (active
                ? 'bg-acc text-white border border-acc shadow-2xs'
                : 'bg-surface text-mut border border-line hover:border-ink hover:text-ink');
        const dotEl = badge.querySelector('.map-kab-dot');
        if (dotEl) {
            dotEl.classList.toggle('ring-2', active);
            dotEl.classList.toggle('ring-white/80', active);
        }
        const countEl = badge.querySelector('.map-kab-count');
        if (countEl) {
            countEl.className = 'map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold ' +
                (active ? 'bg-white/20 text-white' : 'bg-ink/10 text-ink');
        }
    });

    if (jakartaBoundaryLayer) {
        jakartaBoundaryLayer.setStyle(getBoundaryStyle);
    }
    renderKedaruratanMapMarkers();
}

function filterMapByStatus(status) {
    mapActiveStatus = status || 'darurat';
    document.querySelectorAll('.spot-map-status-btn').forEach(btn => {
        const active = btn.dataset.mapStatus === mapActiveStatus;
        btn.className = 'spot-map-status-btn px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 whitespace-nowrap ' +
            (active
                ? 'bg-acc text-white border border-acc shadow-2xs'
                : 'bg-surface text-mut border border-line hover:border-ink hover:text-ink');
    });

    renderKedaruratanMapMarkers();
}

function spotMatchesMapStatus(spot, statusMode) {
    const st = String(spot.ml_status || 'normal').toLowerCase();
    if (statusMode === 'darurat') return st === 'siaga';
    if (statusMode === 'siaga_waspada') return st === 'siaga' || st === 'waspada';
    return true;
}

function updateMapKabCounts(statusSpots) {
    document.querySelectorAll('.spot-map-kab-badge').forEach(badge => {
        const kab = badge.dataset.mapKab || 'SEMUA';
        const countEl = badge.querySelector('.map-kab-count');
        if (!countEl) return;
        const count = kab === 'SEMUA'
            ? statusSpots.length
            : statusSpots.filter(s => isWilayahMatch(s.kab || s.wilayah_grup, kab)).length;
        countEl.textContent = count;
    });
}

function initOrUpdateKedaruratanMap() {
    const mapEl = document.getElementById('kedaruratanMap');
    const loadingEl = document.getElementById('kedaruratanMapLoading');
    if (!mapEl) return;

    if (typeof L === 'undefined') {
        if (loadingEl) {
            loadingEl.classList.remove('hidden');
            loadingEl.innerHTML = '<span class="text-acc font-bold">Pustaka peta (Leaflet) tidak tersedia saat offline.</span>';
        }
        return;
    }

    if (!kedaruratanMap) {
        const jakartaBounds = L.latLngBounds([-6.42, 106.64], [-6.03, 107.02]);
        kedaruratanMap = L.map(mapEl, {
            center: [-6.2088, 106.8456],
            zoom: 11,
            minZoom: 11,
            maxZoom: 17,
            maxBounds: jakartaBounds,
            maxBoundsViscosity: 1.0,
            bounceAtZoomLimits: false,
            zoomAnimation: false,
            fadeAnimation: false,
            markerZoomAnimation: false,
            zoomControl: true,
            scrollWheelZoom: true,
            preferCanvas: true,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            minZoom: 11,
            maxZoom: 17,
            updateWhenIdle: true,
            updateWhenZooming: false,
            keepBuffer: 4,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(kedaruratanMap);

        sharedRegionTooltip = L.tooltip({ direction: 'top', offset: [0, -8], className: 'sipeka-map-tip' });
        sharedSpotTooltip = L.tooltip({ direction: 'top', offset: [0, -8], className: 'sipeka-map-tip' });

        kedaruratanMap.on('movestart zoomstart dragstart', () => {
            isMapInteracting = true;
            if (sharedRegionTooltip) kedaruratanMap.closeTooltip(sharedRegionTooltip);
            if (sharedSpotTooltip) kedaruratanMap.closeTooltip(sharedSpotTooltip);
        });
        kedaruratanMap.on('moveend zoomend dragend', () => {
            isMapInteracting = false;
        });

        kedaruratanMarkerRenderer = L.canvas({ padding: 0.5 });
        kedaruratanLayerGroup = L.layerGroup().addTo(kedaruratanMap);
        loadJakartaBoundariesLayer();
    }

    if (SIPEKA_ALL_SPOTS.length <= 50) {
        if (loadingEl) loadingEl.classList.remove('hidden');
        ensureAllSpotsLoaded().then(() => {
            if (loadingEl) loadingEl.classList.add('hidden');
            renderKedaruratanMapMarkers();
        });
    } else {
        if (loadingEl) loadingEl.classList.add('hidden');
        renderKedaruratanMapMarkers();
    }
}

function buildMapPopupHtml(spot) {
    const status = String(spot.ml_status || 'normal').toLowerCase();
    const statusLabel = status === 'siaga' ? 'Siaga Lonjakan' : (status === 'waspada' ? 'Waspada' : 'Normal');
    const badgeCls = status === 'siaga'
        ? 'bg-acc/15 text-acc border-acc/25'
        : (status === 'waspada' ? 'bg-amber-500/15 text-amber-600 border-amber-500/25' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20');
    const predM3 = Number(spot.ml_prediksi_m3 ?? 1.1);
    const truk = Number(spot.ml_truk ?? Math.max(1, Math.ceil(predM3 / 16)));
    const koordInfo = cleanKoordMeta(spot.nama_koordinator);

    return `
        <div class="p-2 min-w-[230px] max-w-[270px] space-y-2.5 text-ink">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold text-mut px-2 py-0.5 rounded-md bg-surface border border-line font-mono">#${spot.id_spot}</span>
                <span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeCls}">${statusLabel}</span>
            </div>
            <div>
                <div class="font-head font-extrabold text-sm leading-snug text-ink">${escapeHtmlAttr(spot.lps)}</div>
                <div class="text-[11px] text-mut mt-0.5">${escapeHtmlAttr(spot.kel || spot.kec || '-')}, ${escapeHtmlAttr(spot.kab || spot.wilayah_grup)}</div>
            </div>
            <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-surface border border-line text-xs">
                <div>
                    <span class="text-[10px] text-mut block">Prediksi</span>
                    <strong class="font-extrabold text-ink num">${predM3} m³</strong>
                </div>
                <div>
                    <span class="text-[10px] text-mut block">Armada</span>
                    <strong class="font-extrabold text-ink num">${truk} unit</strong>
                </div>
            </div>
            <button type="button"
                onclick="triggerCekSpot(this)"
                data-name="${escapeHtmlAttr(spot.lps)}"
                data-status-label="${statusLabel}"
                data-status-kedaruratan="${status}"
                data-volume="${predM3}"
                data-truk="${truk}"
                data-lat="${spot.lat ?? ''}"
                data-lng="${spot.lng ?? ''}"
                data-koord="${escapeHtmlAttr(koordInfo.raw)}"
                class="w-full py-1.5 px-3 rounded-xl bg-acc hover:bg-acc/90 text-white font-bold text-xs transition text-center">
                Detail Lengkap
            </button>
        </div>
    `;
}

function renderKedaruratanMapMarkers() {
    if (!kedaruratanMap || !kedaruratanLayerGroup) return;

    kedaruratanLayerGroup.clearLayers();

    const validSpots = SIPEKA_ALL_SPOTS.filter(s => {
        const lat = Number(s.lat);
        const lng = Number(s.lng);
        return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
    });

    const statusMatched = validSpots.filter(s => spotMatchesMapStatus(s, mapActiveStatus));
    updateMapKabCounts(statusMatched);

    const visibleSpots = statusMatched.filter(s => isWilayahMatch(s.kab || s.wilayah_grup, mapActiveKab));

    const countEl = document.getElementById('mapSpotsCount');
    if (countEl) countEl.textContent = visibleSpots.length;
    syncMapFilterFloatingUI(visibleSpots.length);

    const emptyEl = document.getElementById('kedaruratanMapEmpty');
    if (emptyEl) emptyEl.classList.toggle('hidden', visibleSpots.length > 0);

    if (visibleSpots.length === 0) {
        if (jakartaBoundaryLayer && mapActiveKab && mapActiveKab !== 'SEMUA') {
            const matchedBounds = L.latLngBounds([]);
            jakartaBoundaryLayer.eachLayer(layer => {
                const kabName = layer.feature?.properties?.kab || '';
                if (isWilayahMatch(kabName, mapActiveKab) && layer.getBounds) {
                    matchedBounds.extend(layer.getBounds());
                }
            });
            if (matchedBounds.isValid()) {
                kedaruratanMap.fitBounds(matchedBounds, { padding: [36, 36], maxZoom: 13, animate: true });
            }
        }
        return;
    }

    const latLngs = [];
    // Urutkan rendering agar titik Siaga (merah) berada di lapisan paling atas
    const orderedSpots = [...visibleSpots].sort((a, b) => {
        const rank = s => (s.ml_status === 'siaga' ? 2 : (s.ml_status === 'waspada' ? 1 : 0));
        return rank(a) - rank(b);
    });

    orderedSpots.forEach(spot => {
        const lat = Number(spot.lat);
        const lng = Number(spot.lng);
        const st = String(spot.ml_status || 'normal').toLowerCase();
        const color = st === 'siaga' ? '#DC2626' : (st === 'waspada' ? '#EAB308' : '#16A34A');
        const strokeColor = st === 'waspada' ? '#713F12' : '#FFFFFF';
        const radius = st === 'siaga' ? 9 : (st === 'waspada' ? 6.5 : 5.5);

        const marker = L.circleMarker([lat, lng], {
            renderer: kedaruratanMarkerRenderer,
            radius,
            color: strokeColor,
            weight: st === 'siaga' ? 2.2 : 1.5,
            fillColor: color,
            fillOpacity: st === 'siaga' ? 0.95 : 0.85,
        });

        marker.on('mouseover', () => {
            if (isMapInteracting || !sharedSpotTooltip || !kedaruratanMap) return;
            sharedSpotTooltip
                .setLatLng([lat, lng])
                .setContent(`<strong>${escapeHtmlAttr(spot.lps)}</strong><br><span style="opacity:.8;font-size:11px">${Number(spot.ml_prediksi_m3 ?? 1.1)} m³</span>`)
                .openOn(kedaruratanMap);
        });
        marker.on('mouseout', () => {
            if (sharedSpotTooltip && kedaruratanMap) {
                kedaruratanMap.closeTooltip(sharedSpotTooltip);
            }
        });
        marker.on('click', () => {
            if (!marker.getPopup()) {
                marker.bindPopup(buildMapPopupHtml(spot));
            }
            marker.openPopup();
        });
        marker.addTo(kedaruratanLayerGroup);
        latLngs.push([lat, lng]);
    });

    if (latLngs.length > 0) {
        kedaruratanMap.fitBounds(L.latLngBounds(latLngs), {
            padding: [36, 36],
            maxZoom: 14,
            animate: false,
        });
    }
}

function resetKedaruratanMapView() {
    if (!kedaruratanMap) return;
    const layers = kedaruratanLayerGroup ? kedaruratanLayerGroup.getLayers() : [];
    if (layers.length > 0) {
        const bounds = L.latLngBounds(layers.map(l => l.getLatLng()));
        kedaruratanMap.fitBounds(bounds, { padding: [36, 36], maxZoom: 14, animate: false });
    } else {
        kedaruratanMap.setView([-6.2088, 106.8456], 11, { animate: false });
    }
}

function cekKedaruratanModal(nama, statusLabel, statusKedaruratan, volume, truk, lat, lng, koord = '') {
    const elNama = document.getElementById('cekNamaTitik');
    if (elNama) elNama.textContent = nama || '-';
    const elVol = document.getElementById('cekVolume');
    if (elVol) elVol.textContent = (volume || '0') + ' m³';
    const elTruk = document.getElementById('cekTruk');
    if (elTruk) elTruk.textContent = (truk || '0') + ' Truk';
    const elKoord = document.getElementById('cekKoordinat');
    if (elKoord) elKoord.textContent = (lat && lng) ? `${lat}, ${lng}` : '-6.2088, 106.8456';
    const elKoordPetugas = document.getElementById('cekKoordinator');
    if (elKoordPetugas) elKoordPetugas.textContent = koord || 'Tim UPK Badan Air';

    const badgeClass = statusKedaruratan === 'siaga' ? 'bg-acc/15 text-acc border-acc/25' : (statusKedaruratan === 'waspada' ? 'bg-amber-500/15 text-amber-500 border-amber-500/25' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/25');
    const dotClass = statusKedaruratan === 'siaga' ? 'bg-acc' : (statusKedaruratan === 'waspada' ? 'bg-amber-500' : 'bg-emerald-500');

    const elBadge = document.getElementById('cekBadgeStatus');
    if (elBadge) {
        elBadge.innerHTML = `
            <span class="inline-flex items-center text-xs font-bold px-3 py-1 rounded-full border ${badgeClass}">
                ${statusLabel || 'Aman'}
            </span>
        `;
    }

    openModal('modalDetailKedaruratan');
}

async function handleTambahTitikPantau(e) {
    e.preventDefault();
    const select = document.getElementById('tambah_spot_id');
    const selectedOpt = select.options[select.selectedIndex];
    if (!selectedOpt || !selectedOpt.value) return;

    const id = selectedOpt.value;
    const spotObj = SIPEKA_ALL_SPOTS.find(s => String(s.id_spot) === String(id)) || {};
    const spotName = selectedOpt.dataset.lps || spotObj.lps || selectedOpt.text;
    const wil = selectedOpt.dataset.wil || spotObj.wilayah_grup || 'DKI JAKARTA';
    const kec = selectedOpt.dataset.kec || spotObj.kec || wil;
    const koord = selectedOpt.dataset.koord || spotObj.nama_koordinator || 'Tim UPK BA';
    const lat = selectedOpt.dataset.lat || spotObj.lat || '-6.2088';
    const lng = selectedOpt.dataset.lng || spotObj.lng || '106.8456';

    let volumeNum = 1.1;
    try {
        const titikUrl = (SIPEKA_ML_CFG.endpoints && SIPEKA_ML_CFG.endpoints.titik) || '/ml/predict/titik';
        const res = await fetch(`${titikUrl}?titik=${encodeURIComponent(spotName)}`);
        if (res.ok) {
            const predData = await res.json();
            if (predData.prediksi_m3 !== undefined) {
                volumeNum = Number(predData.prediksi_m3);
            }
        }
    } catch {
        // Fallback default jika endpoint tidak terjangkau
    }

    const volume = volumeNum.toFixed(2);
    const truk = Math.max(1, Math.ceil(volumeNum / 16));
    const statusKedaruratan = volumeNum >= 2.2 ? 'siaga' : (volumeNum >= 1.5 ? 'waspada' : 'normal');
    const statusLabel = statusKedaruratan === 'siaga' ? 'Siaga Lonjakan' : (statusKedaruratan === 'waspada' ? 'Waspada' : 'Normal');
    const bebanPersen = Math.min(98, Math.max(12, Math.round((volumeNum / 4.0) * 100)));
    const bebanText = statusKedaruratan === 'siaga' ? 'Tinggi' : (statusKedaruratan === 'waspada' ? 'Sedang' : 'Lancar');
    const badgeCls = statusKedaruratan === 'siaga' ? 'bg-acc/15 text-acc border-acc/25' : (statusKedaruratan === 'waspada' ? 'bg-amber-500/15 text-amber-600 border-amber-500/25' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20');
    const dotCls = statusKedaruratan === 'siaga' ? 'bg-acc' : (statusKedaruratan === 'waspada' ? 'bg-amber-500' : 'bg-emerald-500');
    const textCls = statusKedaruratan === 'siaga' ? 'text-acc font-bold' : (statusKedaruratan === 'waspada' ? 'text-amber-500 font-bold' : 'text-emerald-600 font-bold');

    const rawKoord = koord || 'Tim UPK BA';
    const splitKoord = rawKoord.split(/[-–]|(?:\bno\s*tlp\b)/i);
    let cleanKoordName = (splitKoord[0] || 'Tim UPK BA').trim();
    if (!cleanKoordName || ['tidak ada', 'null', '-'].includes(cleanKoordName.toLowerCase())) {
        cleanKoordName = 'Tim UPK BA';
    } else {
        cleanKoordName = cleanKoordName.toLowerCase().replace(/\b\w/g, l => l.toUpperCase());
    }
    const initialKoord = cleanKoordName.charAt(0).toUpperCase();

    const newSpotObj = {
        id_spot: id,
        wilayah_grup: wil,
        lps: spotName,
        kab: wil,
        kec: kec,
        kel: spotObj.kel || kec,
        nama_koordinator: rawKoord,
        lat: lat,
        lng: lng,
        ml_prediksi_m3: Number(volume),
        ml_status: statusKedaruratan,
        ml_truk: truk,
        ml_beban_persen: bebanPersen,
    };

    if (SIPEKA_ALL_SPOTS.length > 0 && !SIPEKA_ALL_SPOTS.some(s => String(s.id_spot) === String(id))) {
        SIPEKA_ALL_SPOTS.unshift(newSpotObj);
    }

    const grid = document.getElementById('spotCardsGrid');
    if (grid) {
        grid.insertAdjacentHTML('afterbegin', buildSpotCardHtml(newSpotObj));
        spotLoadedCount++;
        spotTotalAvailable++;
        updateSpotPaginationUI(spotLoadedCount, spotTotalAvailable, spotHasMore);
        const countEl = document.getElementById('totalSpotsCount');
        if (countEl) countEl.textContent = spotTotalAvailable + ' titik';
    }

    closeModal('modalTambahPantau');
    showToast(`Titik "${spotName}" (${volume} m³/hari) ditambahkan ke pemantauan ML!`, 'check');
    e.target.reset();
}

// --- CSRF Token Helper ---
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function getLaporanBadgeHtml(status) {
    const st = String(status || 'Pending');
    const stLower = st.toLowerCase();
    const cls = stLower === 'siaga'
        ? 'bg-acc/12 text-acc border-acc/25 shadow-xs'
        : (stLower === 'pending' ? 'bg-blue-500/15 text-blue-600 border-blue-500/25' : 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25');
    return `<span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${cls}">${escapeHtmlAttr(st)}</span>`;
}

// --- Interactive: Laporan Lapangan Petugas (FR03 & FR04) ---
let nextLaporanId = 200;

function handleSimpanLaporan(e) {
    e.preventDefault();
    const inputTitik = document.getElementById('lap_titik');
    const titik = (inputTitik?.value || '').trim();
    if (!titik) {
        showToast('Pilih nama kali / saluran PHB terlebih dahulu!', 'warn');
        toggleLapTitikDropdown(true);
        return;
    }
    const idVal = document.getElementById('lap_titik_id')?.value;
    const idSpot = idVal ? Number(idVal) : null;
    const wilayah = document.getElementById('lap_titik_wil')?.value || 'DKI Jakarta';
    const tonase = document.getElementById('lap_tonase').value;
    const ritase = document.getElementById('lap_ritase').value;
    const petugas = (document.getElementById('lap_petugas')?.value || '').trim();
    if (!petugas) {
        showToast('Pilih atau ketik nama petugas pelapor terlebih dahulu!', 'warn');
        toggleLapPetugasDropdown(true);
        return;
    }
    const kondisi = document.getElementById('lap_kondisi')?.value || 'Normal';
    const catatan = document.getElementById('lap_catatan')?.value || 'Observasi rutin badan air';

    const id = ++nextLaporanId;
    const nowStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ' ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    const tbody = document.getElementById('tbodyLaporanPetugas');
    let newRow = null;
    if (tbody) {
        newRow = document.createElement('tr');
        newRow.className = 'row-hover border-b border-line last:border-0 bg-acc/[0.08] transition-all';
        newRow.id = `row-laporan-${id}`;
        newRow.innerHTML = `
            <td class="py-3 px-3">
                <div class="font-bold text-ink line-clamp-1 text-xs sm:text-sm">${escapeHtmlAttr(titik)}</div>
                <div class="text-[11px] text-mut">${escapeHtmlAttr(nowStr)} · ${escapeHtmlAttr(wilayah)}</div>
            </td>
            <td class="py-3 px-2 text-xs text-ink font-medium hidden sm:table-cell whitespace-nowrap">${escapeHtmlAttr(petugas)}</td>
            <td class="py-3 px-2 whitespace-nowrap text-right sm:text-left">
                <div class="font-extrabold text-ink num text-xs sm:text-sm">${escapeHtmlAttr(tonase)} ton</div>
                <div class="text-[11px] text-mut num font-medium">${escapeHtmlAttr(ritase)} rit</div>
            </td>
            <td class="py-3 px-2 whitespace-nowrap">${getLaporanBadgeHtml('Pending')}</td>
            <td class="py-3 px-2 text-right whitespace-nowrap">
                <button type="button"
                    onclick="triggerEditLaporan(this)"
                    data-id="${id}"
                    data-titik="${escapeHtmlAttr(titik)}"
                    data-tonase="${escapeHtmlAttr(tonase)}"
                    data-ritase="${escapeHtmlAttr(ritase)}"
                    data-catatan="${escapeHtmlAttr(catatan)}"
                    class="px-2.5 py-1 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs">
                    Edit
                </button>
                <button type="button"
                    onclick="hapusLaporanPetugas(${id})"
                    class="ml-1 px-2.5 py-1 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                    Hapus
                </button>
            </td>
        `;
        tbody.prepend(newRow);
        setTimeout(() => newRow.classList.remove('bg-acc/[0.08]'), 400);

        const countEl = document.getElementById('countLaporan');
        if (countEl) {
            const cur = parseInt(countEl.textContent) || 0;
            countEl.textContent = (cur + 1) + ' laporan';
        }
    }

    // Sinkronisasi langsung ke tabel Admin (Data Laporan) tanpa reload
    const tbodyAdmin = document.getElementById('tbodyAdminLaporan');
    let newAdminRow = null;
    if (tbodyAdmin) {
        newAdminRow = document.createElement('tr');
        newAdminRow.className = 'admin-rep-row row-hover border-b border-line last:border-0 bg-acc/[0.06] transition-all';
        newAdminRow.id = `admin-rep-row-${id}`;
        newAdminRow.dataset.search = `${titik.toLowerCase()} ${petugas.toLowerCase()} ${wilayah.toLowerCase()}`;
        newAdminRow.dataset.status = 'pending';
        newAdminRow.innerHTML = `
            <td class="p-4 font-mono text-xs text-mut font-bold">#LAP-${id}</td>
            <td class="p-4">
                <div class="font-bold text-ink">${escapeHtmlAttr(titik)}</div>
                <div class="text-[11px] text-mut">${escapeHtmlAttr(nowStr)} · ${escapeHtmlAttr(wilayah)}</div>
            </td>
            <td class="p-4 text-xs text-ink font-semibold">${escapeHtmlAttr(petugas)}</td>
            <td class="p-4 text-right font-extrabold text-ink num">${escapeHtmlAttr(tonase)} ton</td>
            <td class="p-4 text-right num text-mut font-semibold">${escapeHtmlAttr(ritase)} rit</td>
            <td class="p-4">${getLaporanBadgeHtml('Pending')}</td>
            <td class="p-4 text-right whitespace-nowrap">
                <button type="button" onclick="adminVerifikasiLaporan('${id}')" class="px-3 py-1.5 text-xs rounded-xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 hover:bg-emerald-600 hover:text-white font-bold transition active:scale-95 shadow-2xs mr-1.5">
                    Verifikasi
                </button>
                <button type="button"
                    onclick="triggerAdminEditLaporan(this)"
                    data-id="${id}"
                    data-spot="${escapeHtmlAttr(titik)}"
                    data-tonase="${escapeHtmlAttr(tonase)}"
                    data-ritase="${escapeHtmlAttr(ritase)}"
                    data-status="Pending"
                    data-catatan="${escapeHtmlAttr(catatan)}"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                    Koreksi
                </button>
                <button type="button"
                    onclick="adminHapusLaporan('${id}')"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                    Hapus
                </button>
            </td>
        `;
        tbodyAdmin.prepend(newAdminRow);
        setTimeout(() => newAdminRow.classList.remove('bg-acc/[0.06]'), 400);
    }

    // Asynchronous persistence to MySQL Database
    fetch('/laporan', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            id_spot: idSpot,
            spot_name: titik,
            wilayah: wilayah,
            volume_ton: tonase,
            ritase: ritase,
            petugas: petugas,
            kondisi: kondisi,
            catatan: catatan
        })
    }).then(r => r.json()).then(res => {
        if (res && res.data && res.data.id) {
            const realId = res.data.id;
            if (newRow) {
                newRow.id = `row-laporan-${realId}`;
                const editBtn = newRow.querySelector('button[onclick*="triggerEditLaporan"]');
                if (editBtn) editBtn.dataset.id = realId;
                const delBtn = newRow.querySelector('button[onclick*="hapusLaporanPetugas"]');
                if (delBtn) delBtn.setAttribute('onclick', `hapusLaporanPetugas(${realId})`);
            }
            if (newAdminRow) {
                newAdminRow.id = `admin-rep-row-${realId}`;
                if (newAdminRow.children[0]) newAdminRow.children[0].textContent = `#LAP-${realId}`;
                const verifBtn = newAdminRow.querySelector('button[onclick*="adminVerifikasiLaporan"]');
                if (verifBtn) verifBtn.setAttribute('onclick', `adminVerifikasiLaporan('${realId}')`);
                const editAdmBtn = newAdminRow.querySelector('button[onclick*="triggerAdminEditLaporan"]');
                if (editAdmBtn) editAdmBtn.dataset.id = realId;
                const delAdmBtn = newAdminRow.querySelector('button[onclick*="adminHapusLaporan"]');
                if (delAdmBtn) delAdmBtn.setAttribute('onclick', `adminHapusLaporan('${realId}')`);
            }
        }
    }).catch(() => { });

    e.target.reset();
    if (typeof clearLapSpotSelection === 'function') clearLapSpotSelection();
    if (typeof clearLapPetugasSelection === 'function') clearLapPetugasSelection();
    if (typeof onLapKotaChange === 'function') onLapKotaChange();
    showToast('Laporan observasi berhasil dikirim dan tersimpan!', 'check');
}

function hapusLaporanPetugas(id) {
    const row = document.getElementById(`row-laporan-${id}`);
    if (row) {
        row.style.transition = 'all 0.35s ease';
        row.style.opacity = '0';
        row.style.transform = 'translateX(-25px)';
        setTimeout(() => {
            row.remove();
            const countEl = document.getElementById('countLaporan');
            if (countEl) {
                const cur = parseInt(countEl.textContent) || 1;
                countEl.textContent = Math.max(0, cur - 1) + ' laporan';
            }
        }, 350);

        const adminRow = document.getElementById(`admin-rep-row-${id}`);
        if (adminRow) adminRow.remove();

        // Delete from database
        fetch(`/laporan/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        }).catch(() => { });

        showToast(`Laporan #LAP-${id} berhasil dihapus!`, 'check');
    }
}

function editLaporanModal(id, titik, tonase, ritase, catatan) {
    const setVal = (elmId, val) => {
        const el = document.getElementById(elmId);
        if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };
    setVal('edit_lap_id', id);
    setVal('edit_lap_titik', titik);
    setVal('edit_lap_tonase', tonase);
    setVal('edit_lap_ritase', ritase);
    setVal('edit_lap_catatan', catatan);
    openModal('modalEditLaporan');
}

function handleUpdateLaporan(e) {
    e.preventDefault();
    const id = document.getElementById('edit_lap_id').value;
    const tonase = document.getElementById('edit_lap_tonase').value;
    const ritase = document.getElementById('edit_lap_ritase').value;
    const catatan = document.getElementById('edit_lap_catatan')?.value || '';

    const row = document.getElementById(`row-laporan-${id}`);
    if (row) {
        if (row.children[2]) {
            row.children[2].innerHTML = `
                <div class="font-extrabold text-ink num text-xs sm:text-sm">${escapeHtmlAttr(tonase)} ton</div>
                <div class="text-[11px] text-mut num font-medium">${escapeHtmlAttr(ritase)} rit</div>
            `;
        }

        // Update dataset on button
        const btn = row.querySelector('button[onclick*="triggerEditLaporan"]');
        if (btn) {
            btn.dataset.tonase = tonase;
            btn.dataset.ritase = ritase;
            btn.dataset.catatan = catatan;
        }

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 400);
    }

    // Sinkronkan juga ke tabel Admin jika ada
    const adminRow = document.getElementById(`admin-rep-row-${id}`);
    if (adminRow) {
        if (adminRow.children[3]) adminRow.children[3].textContent = `${tonase} ton`;
        if (adminRow.children[4]) adminRow.children[4].textContent = `${ritase} rit`;
        const admBtn = adminRow.querySelector('button[onclick*="triggerAdminEditLaporan"]');
        if (admBtn) {
            admBtn.dataset.tonase = tonase;
            admBtn.dataset.ritase = ritase;
            admBtn.dataset.catatan = catatan;
        }
    }

    // Persist update to database
    fetch(`/laporan/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            volume_ton: tonase,
            ritase: ritase,
            catatan: catatan
        })
    }).catch(() => { });

    closeModal('modalEditLaporan');
    showToast(`Laporan #${id} berhasil diperbarui!`, 'check');
}

// --- Interactive Admin: Master Lokasi (Full 974 Spots + Pagination) ---
let nextAdminSpotId = 1000;
const ADMIN_SPOT_PAGE_STEP = 24;
let adminSpotVisibleLimit = 12;

function getMergedAdminSpots() {
    const deleted = new Set(getLocalDeletedSpots().map(String));
    const edited = getLocalEditedSpots();
    const added = getLocalAddedSpots();

    const baseList = SIPEKA_ALL_SPOTS
        .filter(s => !deleted.has(String(s.id_spot)))
        .map(s => {
            const ed = edited[String(s.id_spot)];
            if (ed) {
                return {
                    id: s.id_spot,
                    nama: ed.nama,
                    wil: ed.wil,
                    kec: ed.kec,
                    kel: ed.kel,
                    statusLahan: ed.statusLahan,
                    luas: ed.luas,
                    alat: ed.alat,
                    koord: ed.koord,
                    lat: ed.lat,
                    lng: ed.lng,
                };
            }
            return {
                id: s.id_spot,
                nama: s.lps,
                wil: s.wilayah_grup,
                kec: s.kec,
                kel: s.kel,
                statusLahan: s.status_lahan || 'Pemda',
                luas: s.luas_lahan || 0,
                alat: s.alat_berat || 'Tidak',
                koord: s.nama_koordinator || '-',
                lat: s.lat,
                lng: s.lng,
            };
        });

    const addedFiltered = added.filter(s => !deleted.has(String(s.id)));
    return [...addedFiltered, ...baseList];
}

function buildAdminSpotRowHtml(s, isNew = false) {
    const badgeClass = s.statusLahan === 'Pemda'
        ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25'
        : 'bg-blue-500/15 text-blue-600 border-blue-500/25';

    const hasAlat = s.alat && !['tidak', 'tidak ada', '-', 'none'].includes(String(s.alat).toLowerCase());
    const alatBadge = hasAlat
        ? `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-700 border border-amber-500/25 shadow-2xs">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            ${escapeHtmlAttr(s.alat)}
        </span>`
        : `<span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
            Tidak Ada
        </span>`;

    return `
        <tr class="admin-spot-row row-hover border-b border-line last:border-0 ${isNew ? 'bg-acc/[0.08]' : ''} transition-all"
            id="admin-row-spot-${s.id}"
            data-name="${escapeHtmlAttr(`${(s.nama || '').toLowerCase()} ${(s.kel || '').toLowerCase()} ${(s.koord || '').toLowerCase()}`)}"
            data-wil="${escapeHtmlAttr((s.wil || '').toUpperCase())}">
            <td class="p-4 font-mono text-xs text-mut font-bold">#${s.id}</td>
            <td class="p-4 font-bold text-ink">
                <div>${escapeHtmlAttr(s.nama)}</div>
                <div class="text-[11px] text-mut font-mono font-normal">${s.lat ?? '-'}, ${s.lng ?? '-'}</div>
            </td>
            <td class="p-4 text-xs">
                <div class="text-ink font-bold">${escapeHtmlAttr(s.wil)}</div>
                <div class="text-mut">${escapeHtmlAttr(s.kec || '-')}, ${escapeHtmlAttr(s.kel || '-')}</div>
            </td>
            <td class="p-4">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}">
                    ${escapeHtmlAttr(s.statusLahan)}
                </span>
            </td>
            <td class="p-4 text-right num text-ink font-bold">${s.luas ? Number(s.luas).toLocaleString('id-ID') : '-'}</td>
            <td class="p-4 whitespace-nowrap">${alatBadge}</td>
            <td class="p-4 text-xs text-ink font-semibold">${escapeHtmlAttr(s.koord || '-')}</td>
            <td class="p-4 text-right whitespace-nowrap">
                <button type="button"
                    onclick="triggerEditSpot(this)"
                    data-id="${s.id}"
                    data-lps="${escapeHtmlAttr(s.nama)}"
                    data-kode="JKT"
                    data-wilayah="${escapeHtmlAttr(s.wil)}"
                    data-kab="${escapeHtmlAttr(s.wil)}"
                    data-kec="${escapeHtmlAttr(s.kec || '')}"
                    data-kel="${escapeHtmlAttr(s.kel || '')}"
                    data-status-lahan="${escapeHtmlAttr(s.statusLahan)}"
                    data-luas="${escapeHtmlAttr(s.luas)}"
                    data-alat="${escapeHtmlAttr(s.alat)}"
                    data-truk="Armada Dinas"
                    data-koord="${escapeHtmlAttr(s.koord || '')}"
                    data-lat="${s.lat ?? ''}"
                    data-lng="${s.lng ?? ''}"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                    Edit
                </button>
                <button type="button"
                    onclick="triggerHapusSpot(this)"
                    data-id="${s.id}"
                    data-lps="${escapeHtmlAttr(s.nama)}"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                    Hapus
                </button>
            </td>
        </tr>
    `;
}

function renderAdminSpotsPage() {
    const tbody = document.getElementById('tbodyAdminSpots');
    if (!tbody || SIPEKA_ALL_SPOTS.length === 0) return;

    const q = document.getElementById('adminSearchSpot')?.value.toLowerCase().trim() || '';
    const wil = document.getElementById('adminWilFilter')?.value || '';
    const allMerged = getMergedAdminSpots();

    const filtered = allMerged.filter(s => {
        const name = `${(s.nama || '').toLowerCase()} ${(s.kel || '').toLowerCase()} ${(s.koord || '').toLowerCase()}`;
        const rowWil = String(s.wil || '').toUpperCase();
        return (!q || name.includes(q)) && (!wil || rowWil.includes(wil));
    });

    const visible = filtered.slice(0, adminSpotVisibleLimit);
    tbody.innerHTML = visible.length > 0
        ? visible.map(s => buildAdminSpotRowHtml(s, false)).join('')
        : '<tr><td colspan="8" class="p-8 text-center text-sm text-mut">Tidak ada lokasi yang cocok dengan filter.</td></tr>';

    const infoEl = document.getElementById('adminSpotPaginationInfo');
    const btnMore = document.getElementById('btnLoadMoreAdminSpots');
    const btnAll = document.getElementById('btnShowAllAdminSpots');
    const remaining = Math.max(0, filtered.length - visible.length);

    if (infoEl) {
        infoEl.textContent = `Menampilkan ${visible.length} dari ${filtered.length} titik` + (filtered.length !== allMerged.length ? ` (total ${allMerged.length} titik)` : '');
    }
    if (btnMore) {
        btnMore.style.display = remaining > 0 ? '' : 'none';
        btnMore.textContent = `Muat ${Math.min(ADMIN_SPOT_PAGE_STEP, remaining)} Titik Lagi`;
    }
    if (btnAll) {
        btnAll.style.display = remaining > 0 ? '' : 'none';
    }

    const totalEl = document.getElementById('adminTotalSpots');
    if (totalEl) totalEl.textContent = `${allMerged.length} titik`;
}

function loadMoreAdminSpots() {
    ensureAllSpotsLoaded().then(() => {
        adminSpotVisibleLimit += ADMIN_SPOT_PAGE_STEP;
        renderAdminSpotsPage();
    });
}

function loadAllAdminSpots() {
    ensureAllSpotsLoaded().then(() => {
        adminSpotVisibleLimit = Math.max(ADMIN_SPOT_PAGE_STEP, SIPEKA_ALL_SPOTS.length + 100);
        renderAdminSpotsPage();
    });
}

function adminFilterSpots() {
    adminSpotVisibleLimit = ADMIN_SPOT_PAGE_STEP;
    ensureAllSpotsLoaded().then(() => renderAdminSpotsPage());
}

// --- Default Coordinates Autocompletion for Modal Tambah ---
function updateDefaultCoords(wil) {
    const coordsMap = {
        'KOTA ADM. JAKARTA PUSAT': { lat: '-6.1854', lng: '106.8361', kec: 'Gambir', kel: 'Cideng' },
        'KOTA ADM. JAKARTA UTARA': { lat: '-6.1384', lng: '106.8640', kec: 'Penjaringan', kel: 'Pluit' },
        'KOTA ADM. JAKARTA BARAT': { lat: '-6.1683', lng: '106.7588', kec: 'Palmerah', kel: 'Slipi' },
        'KOTA ADM. JAKARTA SELATAN': { lat: '-6.2615', lng: '106.8106', kec: 'Kebayoran Baru', kel: 'Melawai' },
        'KOTA ADM. JAKARTA TIMUR': { lat: '-6.2250', lng: '106.9004', kec: 'Jatinegara', kel: 'Bidara Cina' },
    };

    const target = coordsMap[wil] || coordsMap['KOTA ADM. JAKARTA PUSAT'];
    const latEl = document.getElementById('ml_lat');
    const lngEl = document.getElementById('ml_lng');
    const kecEl = document.getElementById('ml_kec');
    const kelEl = document.getElementById('ml_kel');

    if (latEl) latEl.value = target.lat;
    if (lngEl) lngEl.value = target.lng;
    if (kecEl && !kecEl.value) kecEl.placeholder = `Contoh: ${target.kec}`;
    if (kelEl && !kelEl.value) kelEl.placeholder = `Contoh: ${target.kel}`;
}

// --- Local Storage Persistence for Master Data & Pantau Spots ---
const STORAGE_ADDED_SPOTS_KEY = 'sipeka_local_added_spots';
const STORAGE_DELETED_SPOTS_KEY = 'sipeka_local_deleted_spots';
const STORAGE_EDITED_SPOTS_KEY = 'sipeka_local_edited_spots';

function getLocalAddedSpots() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_ADDED_SPOTS_KEY) || '[]');
    } catch {
        return [];
    }
}

function saveLocalAddedSpot(spot) {
    const list = getLocalAddedSpots();
    list.unshift(spot);
    localStorage.setItem(STORAGE_ADDED_SPOTS_KEY, JSON.stringify(list));
}

function getLocalDeletedSpots() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_DELETED_SPOTS_KEY) || '[]');
    } catch {
        return [];
    }
}

function addLocalDeletedSpot(id) {
    let added = getLocalAddedSpots();
    added = added.filter(s => String(s.id) !== String(id));
    localStorage.setItem(STORAGE_ADDED_SPOTS_KEY, JSON.stringify(added));

    const list = getLocalDeletedSpots();
    if (!list.includes(String(id))) {
        list.push(String(id));
        localStorage.setItem(STORAGE_DELETED_SPOTS_KEY, JSON.stringify(list));
    }
}

function getLocalEditedSpots() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_EDITED_SPOTS_KEY) || '{}');
    } catch {
        return {};
    }
}

function saveLocalEditedSpot(id, data) {
    const map = getLocalEditedSpots();
    map[String(id)] = data;
    localStorage.setItem(STORAGE_EDITED_SPOTS_KEY, JSON.stringify(map));
}

function insertAdminSpotRow(s, isNew = false) {
    const tbody = document.getElementById('tbodyAdminSpots');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.className = `admin-spot-row row-hover border-b border-line last:border-0 ${isNew ? 'bg-acc/[0.08]' : ''} transition-all`;
    tr.id = `admin-row-spot-${s.id}`;
    tr.dataset.name = `${(s.nama || '').toLowerCase()} ${(s.kel || '').toLowerCase()} ${(s.koord || '').toLowerCase()}`;
    tr.dataset.wil = (s.wil || '').toUpperCase();

    const badgeClass = s.statusLahan === 'Pemda'
        ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25'
        : 'bg-blue-500/15 text-blue-600 border-blue-500/25';

    const hasAlat = s.alat && !['tidak', 'tidak ada', '-', 'none'].includes(String(s.alat).toLowerCase());
    const alatBadge = hasAlat
        ? `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-700 border border-amber-500/25 shadow-2xs">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            ${s.alat}
        </span>`
        : `<span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
            Tidak Ada
        </span>`;

    tr.innerHTML = `
        <td class="p-4 font-mono text-xs text-mut font-bold">#${s.id}</td>
        <td class="p-4 font-bold text-ink">
            <div>${s.nama}</div>
            <div class="text-[11px] text-mut font-mono font-normal">${s.lat}, ${s.lng}</div>
        </td>
        <td class="p-4 text-xs">
            <div class="text-ink font-bold">${s.wil}</div>
            <div class="text-mut">${s.kec || '-'}, ${s.kel || '-'}</div>
        </td>
        <td class="p-4">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}">
                ${s.statusLahan}
            </span>
        </td>
        <td class="p-4 text-right num text-ink font-bold">${Number(s.luas || 0).toLocaleString('id-ID')}</td>
        <td class="p-4 whitespace-nowrap">
            ${alatBadge}
        </td>
        <td class="p-4 text-xs text-ink font-semibold">${s.koord || '-'}</td>
        <td class="p-4 text-right whitespace-nowrap">
            <button type="button"
                onclick="triggerEditSpot(this)"
                data-id="${s.id}"
                data-lps="${(s.nama || '').replace(/"/g, '&quot;')}"
                data-kode="JKT"
                data-wilayah="${(s.wil || '').replace(/"/g, '&quot;')}"
                data-kab="${(s.wil || '').replace(/"/g, '&quot;')}"
                data-kec="${(s.kec || '').replace(/"/g, '&quot;')}"
                data-kel="${(s.kel || '').replace(/"/g, '&quot;')}"
                data-status-lahan="${s.statusLahan}"
                data-luas="${s.luas}"
                data-alat="${s.alat}"
                data-truk="Armada Dinas"
                data-koord="${(s.koord || '').replace(/"/g, '&quot;')}"
                data-lat="${s.lat}"
                data-lng="${s.lng}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                Edit
            </button>
            <button type="button"
                onclick="triggerHapusSpot(this)"
                data-id="${s.id}"
                data-lps="${(s.nama || '').replace(/"/g, '&quot;')}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                Hapus
            </button>
        </td>
    `;
    tbody.prepend(tr);

    if (isNew) {
        setTimeout(() => tr.classList.remove('bg-acc/[0.08]'), 400);
    }
}

function restoreLocalMasterSpots() {
    const deleted = getLocalDeletedSpots();
    const edited = getLocalEditedSpots();
    const added = getLocalAddedSpots();
    if (added.length === 0 && deleted.length === 0 && Object.keys(edited).length === 0) {
        return;
    }

    if (SIPEKA_ALL_SPOTS.length > 0) {
        renderAdminSpotsPage();
        return;
    }
    deleted.forEach(id => {
        const row = document.getElementById(`admin-row-spot-${id}`);
        if (row) row.remove();
    });

    Object.keys(edited).forEach(id => {
        const data = edited[id];
        const row = document.getElementById(`admin-row-spot-${id}`);
        if (row) {
            row.children[1].innerHTML = `<div>${data.nama}</div><div class="text-[11px] text-mut font-mono font-normal">${data.lat}, ${data.lng}</div>`;
            row.children[2].innerHTML = `<div class="text-ink font-bold">${data.wil}</div><div class="text-mut">${data.kec}, ${data.kel}</div>`;
            row.children[3].innerHTML = `<span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${data.statusLahan === 'Pemda' ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25' : 'bg-blue-500/15 text-blue-600 border-blue-500/25'}">${data.statusLahan}</span>`;
            row.children[4].textContent = Number(data.luas || 0).toLocaleString('id-ID');
            row.children[5].innerHTML = `<span class="px-2.5 py-1 rounded-lg bg-surface border border-line font-medium text-xs text-mut">${data.alat}</span>`;
            row.children[6].textContent = data.koord;
        }
    });

    if (added.length > 0) {
        added.forEach(s => {
            if (!document.getElementById(`admin-row-spot-${s.id}`)) {
                insertAdminSpotRow(s, false);
            }
        });
    }

    const totalEl = document.getElementById('adminTotalSpots');
    if (totalEl) {
        const base = 974;
        const currentCount = base + added.length - deleted.length;
        totalEl.textContent = currentCount + ' titik';
    }
}

function handleAdminTambahLokasi(e) {
    e.preventDefault();
    const nama = document.getElementById('ml_nama')?.value.trim() || 'Titik Baru';
    const wil = document.getElementById('ml_wilayah')?.value || 'KOTA ADM. JAKARTA PUSAT';
    const kec = document.getElementById('ml_kec')?.value.trim() || 'Gambir';
    const kel = document.getElementById('ml_kel')?.value.trim() || 'Cideng';
    const rawStatus = document.getElementById('ml_status_lahan')?.value || 'Pemda';
    const statusLahan = rawStatus === 'Pemda' ? 'Pemda' : 'Pengembang';
    const luas = document.getElementById('ml_luas')?.value || '350';
    const alat = document.getElementById('ml_alat_berat')?.value || 'Tidak';
    const koord = document.getElementById('ml_koord')?.value.trim() || 'Tim UPK BA';
    const lat = document.getElementById('ml_lat')?.value.trim() || '-6.1854';
    const lng = document.getElementById('ml_lng')?.value.trim() || '106.8361';

    const id = ++nextAdminSpotId;
    const spotObj = { id, nama, wil, kec, kel, statusLahan, luas, alat, koord, lat, lng };

    insertAdminSpotRow(spotObj, true);
    saveLocalAddedSpot(spotObj);

    const newAllSpot = {
        id_spot: id,
        lps: nama,
        wilayah_grup: wil,
        kab: wil,
        kec: kec,
        kel: kel,
        status_lahan: statusLahan,
        luas_lahan: parseInt(luas) || 0,
        alat_berat: alat,
        truk: 'Tidak Diketahui',
        nama_koordinator: koord,
        lat: parseFloat(lat) || -6.2088,
        lng: parseFloat(lng) || 106.8361,
        ml_prediksi_m3: 1.1,
        ml_status: 'normal',
        ml_truk: 1,
        ml_beban_persen: 28,
    };
    if (SIPEKA_ALL_SPOTS.length > 0) {
        SIPEKA_ALL_SPOTS.unshift(newAllSpot);
    }

    // Persist to MySQL database
    fetch('/admin/spots', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            lps: nama,
            wilayah_grup: wil,
            kab: wil,
            kec: kec,
            kel: kel,
            status_lahan: statusLahan,
            luas_lahan: parseInt(luas) || 0,
            alat_berat: alat,
            nama_koordinator: koord,
            lat: parseFloat(lat) || -6.2088,
            lng: parseFloat(lng) || 106.8361
        })
    }).then(async r => {
        if (!r.ok) return null;
        return r.json();
    }).then(res => {
        if (res && res.data && res.data.id_spot) {
            const realId = res.data.id_spot;
            newAllSpot.id_spot = realId;
            if (realId !== id) {
                const oldRow = document.getElementById(`admin-row-spot-${id}`);
                if (oldRow) {
                    oldRow.id = `admin-row-spot-${realId}`;
                    if (oldRow.children[0]) oldRow.children[0].textContent = '#' + realId;
                    const editBtn = oldRow.querySelector('button[onclick*="triggerEditSpot"]');
                    if (editBtn) editBtn.dataset.id = realId;
                    const delBtn = oldRow.querySelector('button[onclick*="triggerHapusSpot"]');
                    if (delBtn) delBtn.dataset.id = realId;
                }
                const list = getLocalAddedSpots().map(s => String(s.id) === String(id) ? { ...s, id: realId } : s);
                localStorage.setItem(STORAGE_ADDED_SPOTS_KEY, JSON.stringify(list));
            }
        }
    }).catch(() => { });

    // Update total counter
    const totalEl = document.getElementById('adminTotalSpots');
    if (totalEl) {
        const added = getLocalAddedSpots();
        const deleted = getLocalDeletedSpots();
        totalEl.textContent = (974 + added.length - deleted.length) + ' titik';
    }

    // Synchronize into Titik Pantau & Laporan dropdowns
    const select = document.getElementById('tambah_spot_id');
    if (select) {
        const opt = document.createElement('option');
        opt.value = id;
        opt.dataset.lps = nama;
        opt.dataset.wil = wil;
        opt.dataset.kec = kec;
        opt.dataset.koord = koord;
        opt.dataset.lat = lat;
        opt.dataset.lng = lng;
        opt.textContent = `${nama} (${wil})`;
        select.add(opt, 1);
    }

    closeModal('modalTambahLokasi');
    showToast(`Master lokasi "${nama}" berhasil ditambahkan dan disimpan!`, 'check');
    e.target.reset();
}

function editMasterLokasiModal(id, lps, kodeKab, wilayah, kab, kec, kel, statusLahan, luas, alat, truk, koord, lat, lng) {
    const setVal = (elmId, val) => {
        const el = document.getElementById(elmId);
        if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };

    const normStatus = (statusLahan && statusLahan.toLowerCase().includes('pemda')) ? 'Pemda' : (statusLahan ? 'Pengembang' : 'Pemda');

    setVal('edit_ml_id', id);
    setVal('edit_ml_nama', lps);
    setVal('edit_ml_wilayah', wilayah);
    setVal('edit_ml_kec', kec);
    setVal('edit_ml_kel', kel);
    setVal('edit_ml_status_lahan', normStatus);
    setVal('edit_ml_luas', luas || '');
    setVal('edit_ml_alat_berat', alat || 'Tidak');
    setVal('edit_ml_truk', ['Ya', 'Tidak', 'Tidak Diketahui'].includes(truk) ? truk : 'Tidak Diketahui');
    setVal('edit_ml_koord', koord);
    setVal('edit_ml_lat', lat);
    setVal('edit_ml_lng', lng);

    openModal('modalEditLokasi');
}

function handleAdminUpdateLokasi(e) {
    e.preventDefault();
    const id = document.getElementById('edit_ml_id')?.value;
    const nama = document.getElementById('edit_ml_nama')?.value.trim();
    const wil = document.getElementById('edit_ml_wilayah')?.value;
    const kec = document.getElementById('edit_ml_kec')?.value.trim();
    const kel = document.getElementById('edit_ml_kel')?.value.trim();
    const rawStatus = document.getElementById('edit_ml_status_lahan')?.value || 'Pemda';
    const statusLahan = rawStatus === 'Pemda' ? 'Pemda' : 'Pengembang';
    const luas = document.getElementById('edit_ml_luas')?.value;
    const alat = document.getElementById('edit_ml_alat_berat')?.value || 'Tidak';
    const truk = document.getElementById('edit_ml_truk')?.value || 'Tidak Diketahui';
    const koord = document.getElementById('edit_ml_koord')?.value.trim();
    const lat = document.getElementById('edit_ml_lat')?.value.trim();
    const lng = document.getElementById('edit_ml_lng')?.value.trim();

    const row = document.getElementById(`admin-row-spot-${id}`);
    if (row) {
        const badgeClass = statusLahan === 'Pemda'
            ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25'
            : 'bg-blue-500/15 text-blue-600 border-blue-500/25';

        const hasAlat = alat && !['tidak', 'tidak ada', '-', 'none', 'tidak diketahui'].includes(String(alat).toLowerCase());
        const alatBadge = hasAlat
            ? `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-700 border border-amber-500/25 shadow-2xs">
                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                ${escapeHtmlAttr(alat)}
            </span>`
            : `<span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
                ${escapeHtmlAttr(alat === 'Tidak Diketahui' ? 'Tidak Diketahui' : 'Tidak Ada')}
            </span>`;

        row.children[1].innerHTML = `<div>${escapeHtmlAttr(nama)}</div><div class="text-[11px] text-mut font-mono font-normal">${escapeHtmlAttr(lat)}, ${escapeHtmlAttr(lng)}</div>`;
        row.children[2].innerHTML = `<div class="text-ink font-bold">${escapeHtmlAttr(wil)}</div><div class="text-mut">${escapeHtmlAttr(kec)}, ${escapeHtmlAttr(kel)}</div>`;
        row.children[3].innerHTML = `<span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}">${escapeHtmlAttr(statusLahan)}</span>`;
        row.children[4].textContent = Number(luas || 0).toLocaleString('id-ID');
        row.children[5].className = 'p-4 whitespace-nowrap';
        row.children[5].innerHTML = alatBadge;
        row.children[6].textContent = koord || '-';

        const editBtn = row.querySelector('button[onclick*="triggerEditSpot"]');
        if (editBtn) {
            editBtn.dataset.lps = nama;
            editBtn.dataset.wilayah = wil;
            editBtn.dataset.kec = kec;
            editBtn.dataset.kel = kel;
            editBtn.dataset.statusLahan = statusLahan;
            editBtn.dataset.luas = luas;
            editBtn.dataset.alat = alat;
            editBtn.dataset.truk = truk;
            editBtn.dataset.koord = koord;
            editBtn.dataset.lat = lat;
            editBtn.dataset.lng = lng;
        }

        saveLocalEditedSpot(id, { nama, wil, kec, kel, statusLahan, luas, alat, koord, lat, lng });

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 400);
    }

    const memSpot = SIPEKA_ALL_SPOTS.find(s => String(s.id_spot) === String(id));
    if (memSpot) {
        memSpot.lps = nama;
        memSpot.wilayah_grup = wil;
        memSpot.kec = kec;
        memSpot.kel = kel;
        memSpot.status_lahan = statusLahan;
        memSpot.luas_lahan = parseInt(luas) || 0;
        memSpot.alat_berat = alat;
        memSpot.truk = truk;
        memSpot.nama_koordinator = koord;
        memSpot.lat = lat;
        memSpot.lng = lng;
    }

    // Persist update to database
    fetch(`/admin/spots/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            lps: nama,
            wilayah_grup: wil,
            kab: wil,
            kec: kec,
            kel: kel,
            status_lahan: statusLahan,
            luas_lahan: parseInt(luas) || 0,
            alat_berat: alat,
            truk: truk,
            nama_koordinator: koord,
            lat: parseFloat(lat) || -6.2088,
            lng: parseFloat(lng) || 106.8361
        })
    }).catch(() => { });

    closeModal('modalEditLokasi');
    showToast(`Data lokasi #${id} "${nama}" berhasil diupdate!`, 'check');
}

let deleteSpotId = null;
function hapusMasterLokasiModal(id, nama) {
    deleteSpotId = id;
    const elId = document.getElementById('hapus_ml_id');
    if (elId) elId.textContent = id;
    const elNama = document.getElementById('hapus_ml_nama');
    if (elNama) elNama.textContent = nama;
    openModal('modalHapusLokasi');
}

function executeHapusMasterLokasi() {
    if (deleteSpotId) {
        const row = document.getElementById(`admin-row-spot-${deleteSpotId}`);
        if (row) {
            row.style.transition = 'all 0.35s ease';
            row.style.opacity = '0';
            row.style.transform = 'translateX(-30px)';
            setTimeout(() => {
                row.remove();
                addLocalDeletedSpot(deleteSpotId);
                const totalEl = document.getElementById('adminTotalSpots');
                if (totalEl) {
                    const added = getLocalAddedSpots();
                    const deleted = getLocalDeletedSpots();
                    totalEl.textContent = (974 + added.length - deleted.length) + ' titik';
                }
            }, 350);
        }

        // Delete from database
        fetch(`/admin/spots/${deleteSpotId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        }).catch(() => { });

        closeModal('modalHapusLokasi');
        showToast(`Lokasi #${deleteSpotId} berhasil dihapus dari master data!`, 'check');
        deleteSpotId = null;
    }
}

// --- Interactive Admin: Verifikasi & Koreksi Laporan (FR15 & FR16) ---
function adminVerifikasiLaporan(id) {
    const row = document.getElementById(`admin-rep-row-${id}`);
    if (row) {
        if (row.children[5]) {
            row.children[5].innerHTML = getLaporanBadgeHtml('Terverifikasi');
        }
        row.dataset.status = 'terverifikasi';
        const verifBtn = row.querySelector('button[onclick*="adminVerifikasiLaporan"]');
        if (verifBtn) verifBtn.remove();
        const editBtn = row.querySelector('button[onclick*="triggerAdminEditLaporan"]');
        if (editBtn) editBtn.dataset.status = 'Terverifikasi';

        row.classList.add('bg-emerald-500/[0.08]', 'transition-all');
        setTimeout(() => row.classList.remove('bg-emerald-500/[0.08]'), 400);
    }

    const petRow = document.getElementById(`row-laporan-${id}`);
    if (petRow && petRow.children[3]) {
        petRow.children[3].innerHTML = getLaporanBadgeHtml('Terverifikasi');
    }

    // Persist verification to database
    fetch(`/laporan/${id}/verifikasi`, {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        }
    }).catch(() => { });

    showToast(`Laporan #LAP-${id} telah diverifikasi Admin!`, 'check');
}

function adminEditLaporanModal(id, spot, tonase, ritase, status, catatan) {
    const setVal = (elmId, val) => {
        const el = document.getElementById(elmId);
        if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };
    setVal('adm_edit_lap_id', id);
    setVal('adm_edit_lap_titik', spot);
    setVal('adm_edit_lap_tonase', tonase);
    setVal('adm_edit_lap_ritase', ritase);
    setVal('adm_edit_lap_status', status);
    setVal('adm_edit_lap_catatan', catatan);
    openModal('modalAdminEditLaporan');
}

function handleAdminUpdateLaporan(e) {
    e.preventDefault();
    const id = document.getElementById('adm_edit_lap_id')?.value;
    const tonase = document.getElementById('adm_edit_lap_tonase')?.value;
    const ritase = document.getElementById('adm_edit_lap_ritase')?.value;
    const status = document.getElementById('adm_edit_lap_status')?.value;
    const catatan = document.getElementById('adm_edit_lap_catatan')?.value || '';

    const row = document.getElementById(`admin-rep-row-${id}`);
    if (row) {
        if (row.children[3]) row.children[3].textContent = `${tonase} ton`;
        if (row.children[4]) row.children[4].textContent = `${ritase} rit`;
        if (row.children[5]) row.children[5].innerHTML = getLaporanBadgeHtml(status);
        row.dataset.status = (status || '').toLowerCase();

        const btn = row.querySelector('button[onclick*="triggerAdminEditLaporan"]');
        if (btn) {
            btn.dataset.tonase = tonase;
            btn.dataset.ritase = ritase;
            btn.dataset.status = status;
            btn.dataset.catatan = catatan;
        }
        if (String(status).toLowerCase() === 'terverifikasi') {
            const verifBtn = row.querySelector('button[onclick*="adminVerifikasiLaporan"]');
            if (verifBtn) verifBtn.remove();
        }

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 400);
    }

    // Sinkronkan juga ke tabel Laporan Petugas
    const petRow = document.getElementById(`row-laporan-${id}`);
    if (petRow) {
        if (petRow.children[2]) {
            petRow.children[2].innerHTML = `
                <div class="font-extrabold text-ink num text-xs sm:text-sm">${escapeHtmlAttr(tonase)} ton</div>
                <div class="text-[11px] text-mut num font-medium">${escapeHtmlAttr(ritase)} rit</div>
            `;
        }
        if (petRow.children[3]) petRow.children[3].innerHTML = getLaporanBadgeHtml(status);
        const petBtn = petRow.querySelector('button[onclick*="triggerEditLaporan"]');
        if (petBtn) {
            petBtn.dataset.tonase = tonase;
            petBtn.dataset.ritase = ritase;
            petBtn.dataset.catatan = catatan;
        }
    }

    // Persist update to database
    fetch(`/laporan/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            volume_ton: tonase,
            ritase: ritase,
            status: status,
            catatan: catatan
        })
    }).catch(() => { });

    closeModal('modalAdminEditLaporan');
    showToast(`Koreksi data laporan #LAP-${id} berhasil disimpan!`, 'check');
}

function adminHapusLaporan(id) {
    const row = document.getElementById(`admin-rep-row-${id}`);
    if (row) {
        row.style.transition = 'all 0.35s ease';
        row.style.opacity = '0';
        row.style.transform = 'translateX(-25px)';
        setTimeout(() => row.remove(), 350);

        const petRow = document.getElementById(`row-laporan-${id}`);
        if (petRow) {
            petRow.remove();
            const countEl = document.getElementById('countLaporan');
            if (countEl) {
                const cur = parseInt(countEl.textContent) || 1;
                countEl.textContent = Math.max(0, cur - 1) + ' laporan';
            }
        }

        // Delete from database
        fetch(`/laporan/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        }).catch(() => { });

        showToast(`Laporan #LAP-${id} berhasil dihapus oleh Admin!`, 'check');
    }
}

function adminFilterLaporan() {
    const q = document.getElementById('adminSearchLaporan')?.value.toLowerCase().trim() || '';
    const status = document.getElementById('adminStatusLaporanFilter')?.value.toLowerCase().trim() || '';

    document.querySelectorAll('.admin-rep-row').forEach(row => {
        const search = row.dataset.search || '';
        const rowStatus = row.dataset.status || '';
        const matchQ = !q || search.includes(q);
        const matchStatus = !status || rowStatus === status;
        row.style.display = (matchQ && matchStatus) ? '' : 'none';
    });
}

// --- Interactive Admin: Master Petugas (FR17, FR18, FR19, FR20) ---
const STORAGE_ADDED_PETUGAS_KEY = 'sipeka_local_added_petugas';
const STORAGE_EDITED_PETUGAS_KEY = 'sipeka_local_edited_petugas';
const STORAGE_DELETED_PETUGAS_KEY = 'sipeka_local_deleted_petugas';

function getLocalAddedPetugas() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_ADDED_PETUGAS_KEY) || '[]');
    } catch {
        return [];
    }
}

function saveLocalAddedPetugas(pet) {
    const list = getLocalAddedPetugas();
    list.unshift(pet);
    localStorage.setItem(STORAGE_ADDED_PETUGAS_KEY, JSON.stringify(list));
}

function getLocalDeletedPetugas() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_DELETED_PETUGAS_KEY) || '[]');
    } catch {
        return [];
    }
}

function addLocalDeletedPetugas(id) {
    let added = getLocalAddedPetugas();
    added = added.filter(p => String(p.id) !== String(id));
    localStorage.setItem(STORAGE_ADDED_PETUGAS_KEY, JSON.stringify(added));

    const list = getLocalDeletedPetugas();
    if (!list.includes(String(id))) {
        list.push(String(id));
        localStorage.setItem(STORAGE_DELETED_PETUGAS_KEY, JSON.stringify(list));
    }
}

function getLocalEditedPetugas() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_EDITED_PETUGAS_KEY) || '{}');
    } catch {
        return {};
    }
}

function saveLocalEditedPetugas(id, data) {
    const map = getLocalEditedPetugas();
    map[String(id)] = data;
    localStorage.setItem(STORAGE_EDITED_PETUGAS_KEY, JSON.stringify(map));
}

function getNextPetugasId() {
    let maxNum = 5;
    document.querySelectorAll('#tbodyAdminPetugas tr').forEach(tr => {
        const idText = tr.id || '';
        const match = idText.match(/row-petugas-P-(\d+)/i) || tr.children[0]?.textContent?.match(/P-(\d+)/i);
        if (match) {
            const num = parseInt(match[1], 10);
            if (!isNaN(num) && num > maxNum) maxNum = num;
        }
    });
    const localAdded = getLocalAddedPetugas();
    localAdded.forEach(p => {
        const match = String(p.id).match(/P-(\d+)/i);
        if (match) {
            const num = parseInt(match[1], 10);
            if (!isNaN(num) && num > maxNum) maxNum = num;
        }
    });
    return 'P-' + String(maxNum + 1).padStart(3, '0');
}

function getPetugasBadgeHtml(status) {
    const st = String(status || 'Aktif');
    const cls = st === 'Aktif'
        ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25'
        : (st === 'Cuti' ? 'bg-amber-500/15 text-amber-700 border-amber-500/25' : 'bg-mut/10 text-mut border-line');
    return `<span class="inline-flex items-center text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${cls}">${escapeHtmlAttr(st)}</span>`;
}

function insertPetugasRow(p, isNew = false) {
    const tbody = document.getElementById('tbodyAdminPetugas');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.className = `admin-petugas-row row-hover border-b border-line last:border-0 ${isNew ? 'bg-acc/[0.06]' : ''} transition-all`;
    tr.id = `row-petugas-${p.id}`;
    tr.dataset.search = `${(p.nama || '').toLowerCase()} ${(p.posko || '').toLowerCase()} ${(p.wilayah || '').toLowerCase()} ${(p.tugas || '').toLowerCase()}`;
    tr.dataset.status = (p.status || 'aktif').toLowerCase();
    tr.innerHTML = `
        <td class="p-4 font-mono text-xs text-mut font-bold">${escapeHtmlAttr(p.id)}</td>
        <td class="p-4 font-bold text-ink">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-surface border border-line flex items-center justify-center text-xs font-bold text-ink shadow-2xs shrink-0">
                    ${escapeHtmlAttr((p.nama || 'P').charAt(0).toUpperCase())}
                </div>
                <span>${escapeHtmlAttr(p.nama)}</span>
            </div>
        </td>
        <td class="p-4 text-xs">
            <div class="text-ink font-bold">${escapeHtmlAttr(p.posko)}</div>
            <div class="text-mut">${escapeHtmlAttr(p.wilayah)}</div>
        </td>
        <td class="p-4 text-xs font-mono text-mut font-semibold">${escapeHtmlAttr(p.telp)}</td>
        <td class="p-4 text-xs text-ink font-bold">${escapeHtmlAttr(p.tugas)}</td>
        <td class="p-4">${getPetugasBadgeHtml(p.status || 'Aktif')}</td>
        <td class="p-4 text-right whitespace-nowrap">
            <button type="button"
                onclick="triggerEditPetugas(this)"
                data-id="${escapeHtmlAttr(p.id)}"
                data-nama="${escapeHtmlAttr(p.nama || '')}"
                data-wilayah="${escapeHtmlAttr(p.wilayah || '')}"
                data-posko="${escapeHtmlAttr(p.posko || '')}"
                data-telp="${escapeHtmlAttr(p.telp)}"
                data-status="${escapeHtmlAttr(p.status || 'Aktif')}"
                data-tugas="${escapeHtmlAttr(p.tugas || '')}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                Edit
            </button>
            <button type="button"
                onclick="triggerHapusPetugas(this)"
                data-id="${escapeHtmlAttr(p.id)}"
                data-nama="${escapeHtmlAttr(p.nama || '')}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                Hapus
            </button>
        </td>
    `;
    tbody.prepend(tr);
    if (isNew) {
        setTimeout(() => tr.classList.remove('bg-acc/[0.06]'), 400);
    }
}

function adminFilterPetugas() {
    const q = document.getElementById('adminSearchPetugas')?.value.toLowerCase().trim() || '';
    const status = document.getElementById('adminStatusPetugasFilter')?.value.toLowerCase().trim() || '';

    document.querySelectorAll('.admin-petugas-row').forEach(row => {
        const search = row.dataset.search || '';
        const rowStatus = row.dataset.status || '';
        const matchQ = !q || search.includes(q);
        const matchStatus = !status || rowStatus === status;
        row.style.display = (matchQ && matchStatus) ? '' : 'none';
    });
}

let SIPEKA_LAP_PETUGAS_LIST = null;

function getLapPetugasData() {
    if (SIPEKA_LAP_PETUGAS_LIST === null) {
        const listEl = document.getElementById('lap_petugas_list');
        if (listEl) {
            SIPEKA_LAP_PETUGAS_LIST = Array.from(listEl.querySelectorAll('.lap-petugas-opt')).map(btn => ({
                nama: btn.dataset.nama || '',
                posko: btn.dataset.posko || 'Posko UPK BA',
            })).filter(p => p.nama);
        } else {
            SIPEKA_LAP_PETUGAS_LIST = [];
        }
    }
    return SIPEKA_LAP_PETUGAS_LIST;
}

function toggleLapPetugasDropdown(forceOpen = null) {
    const dropdown = document.getElementById('lap_petugas_dropdown');
    const trigger = document.getElementById('lap_petugas_trigger');
    const chevron = document.getElementById('lap_petugas_chevron');
    const searchEl = document.getElementById('lap_petugas_search');
    if (!dropdown) return;

    const isCurrentlyOpen = !dropdown.classList.contains('hidden');
    const nextOpen = forceOpen !== null ? Boolean(forceOpen) : !isCurrentlyOpen;

    dropdown.classList.toggle('hidden', !nextOpen);
    if (trigger) trigger.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
    if (chevron) chevron.classList.toggle('rotate-180', nextOpen);

    if (nextOpen) {
        filterLapPetugasOptions();
        setTimeout(() => searchEl?.focus(), 20);
    }
}

function selectLapPetugasOption(nama) {
    const inputPetugas = document.getElementById('lap_petugas');
    const displayEl = document.getElementById('lap_petugas_display');
    const cleanNama = (nama || '').trim();

    if (inputPetugas) inputPetugas.value = cleanNama;
    if (displayEl) {
        displayEl.textContent = cleanNama || '-- Pilih atau Ketik Nama Petugas --';
        displayEl.classList.toggle('text-mut', !cleanNama);
        displayEl.classList.toggle('text-ink', Boolean(cleanNama));
        displayEl.classList.toggle('font-semibold', Boolean(cleanNama));
    }
    toggleLapPetugasDropdown(false);
}

function clearLapPetugasSelection() {
    selectLapPetugasOption('');
    const searchEl = document.getElementById('lap_petugas_search');
    if (searchEl) searchEl.value = '';
}

function handleLapPetugasSearchKeydown(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const qRaw = (e.target?.value || '').trim();
    if (!qRaw) return;

    const data = getLapPetugasData();
    const qLower = qRaw.toLowerCase();
    const exactMatch = data.find(p => p.nama.toLowerCase() === qLower);
    if (exactMatch) {
        selectLapPetugasOption(exactMatch.nama);
        return;
    }

    const filtered = data.filter(p => `${p.nama} ${p.posko}`.toLowerCase().includes(qLower));
    if (filtered.length === 1) {
        selectLapPetugasOption(filtered[0].nama);
    } else {
        selectLapPetugasOption(qRaw);
    }
}

function filterLapPetugasOptions() {
    const searchEl = document.getElementById('lap_petugas_search');
    const listEl = document.getElementById('lap_petugas_list');
    const currentVal = document.getElementById('lap_petugas')?.value || '';
    if (!listEl) return;

    const data = getLapPetugasData();
    const qRaw = (searchEl ? searchEl.value : '').trim();
    const qLower = qRaw.toLowerCase();

    const filtered = qLower
        ? data.filter(p => `${p.nama} ${p.posko}`.toLowerCase().includes(qLower))
        : data;

    listEl.innerHTML = '';
    const frag = document.createDocumentFragment();

    const hasExact = qRaw && data.some(p => p.nama.toLowerCase() === qLower);
    if (qRaw && !hasExact) {
        const customBtn = document.createElement('button');
        customBtn.type = 'button';
        customBtn.className = 'w-full text-left px-3.5 py-2.5 bg-acc/8 hover:bg-acc/15 transition flex items-center justify-between gap-2';
        customBtn.onclick = () => selectLapPetugasOption(qRaw);

        const left = document.createElement('span');
        left.className = 'text-xs font-bold text-acc truncate';
        left.textContent = `+ Gunakan nama: "${qRaw}"`;

        const hint = document.createElement('span');
        hint.className = 'text-[10px] font-bold text-acc/80 px-2 py-0.5 rounded-full bg-acc/10 shrink-0';
        hint.textContent = 'Enter';

        customBtn.appendChild(left);
        customBtn.appendChild(hint);
        frag.appendChild(customBtn);
    }

    if (filtered.length === 0 && !qRaw) {
        const emptyEl = document.createElement('div');
        emptyEl.className = 'px-4 py-4 text-center text-xs text-mut';
        emptyEl.textContent = 'Belum ada daftar petugas. Ketik nama lalu tekan Enter.';
        frag.appendChild(emptyEl);
    } else {
        filtered.forEach(p => {
            const isSelected = currentVal && p.nama === currentVal;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'lap-petugas-opt w-full text-left px-3.5 py-2.5 transition flex flex-col gap-0.5 ' +
                (isSelected ? 'bg-acc/10 text-acc' : 'hover:bg-surface text-ink');
            btn.dataset.nama = p.nama;
            btn.dataset.posko = p.posko;
            btn.onclick = () => selectLapPetugasOption(p.nama);

            const title = document.createElement('span');
            title.className = 'text-xs font-bold ' + (isSelected ? 'text-acc' : 'text-ink');
            title.textContent = p.nama;

            const sub = document.createElement('span');
            sub.className = 'text-[11px] text-mut';
            sub.textContent = p.posko;

            btn.appendChild(title);
            btn.appendChild(sub);
            frag.appendChild(btn);
        });
    }

    listEl.appendChild(frag);
}

function syncLapPetugasSelect(nama, posko, action = 'add', oldNama = null) {
    const data = getLapPetugasData();
    if (action === 'add' && nama) {
        if (!data.some(p => p.nama === nama)) {
            data.push({ nama, posko: posko || 'Posko UPK BA' });
        }
    } else if (action === 'update' && oldNama) {
        const target = data.find(p => p.nama === oldNama);
        if (target) {
            target.nama = nama;
            target.posko = posko || 'Posko UPK BA';
        }
    } else if (action === 'delete' && nama) {
        SIPEKA_LAP_PETUGAS_LIST = data.filter(p => p.nama !== nama);
    }
    filterLapPetugasOptions();
}

function handleAdminTambahPetugas(e) {
    e.preventDefault();
    const nama = document.getElementById('pet_nama')?.value.trim() || 'Petugas Baru';
    const wil = document.getElementById('pet_wilayah')?.value || 'Jakarta Pusat';
    const telp = document.getElementById('pet_telp')?.value.trim() || '0812-0000-0000';
    const posko = document.getElementById('pet_posko')?.value.trim() || 'Posko UPK BA';
    const tugas = document.getElementById('pet_tugas')?.value.trim() || 'Sungai Utan Kayu';

    const id = getNextPetugasId();
    const petObj = { id, nama, wil: wil, wilayah: wil, telp, posko, tugas, status: 'Aktif' };

    insertPetugasRow(petObj, true);
    saveLocalAddedPetugas(petObj);
    syncLapPetugasSelect(nama, posko, 'add');

    // Persist to MySQL database
    fetch('/petugas', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            id: id,
            nama: nama,
            wilayah: wil,
            posko: posko,
            telepon: telp,
            tugas_aktif: tugas
        })
    }).then(r => r.json()).then(res => {
        if (res && res.data && res.data.id) {
            const realId = res.data.id;
            if (realId !== id) {
                const oldRow = document.getElementById(`row-petugas-${id}`);
                if (oldRow) {
                    oldRow.id = `row-petugas-${realId}`;
                    if (oldRow.children[0]) oldRow.children[0].textContent = realId;
                    const editBtn = oldRow.querySelector('button[onclick*="triggerEditPetugas"]');
                    if (editBtn) editBtn.dataset.id = realId;
                    const delBtn = oldRow.querySelector('button[onclick*="triggerHapusPetugas"]');
                    if (delBtn) delBtn.dataset.id = realId;
                }
            }
        }
    }).catch(() => { });

    closeModal('modalTambahPetugas');
    showToast(`Petugas baru "${nama}" (${id}) berhasil ditambahkan!`, 'check');
    e.target.reset();
}

function editPetugasModal(id, nama, wilayah, posko, telp, status, tugas) {
    const setVal = (elmId, val) => {
        const el = document.getElementById(elmId);
        if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };
    setVal('edit_pet_id', id);
    setVal('edit_pet_nama', nama);
    setVal('edit_pet_wilayah', wilayah);
    setVal('edit_pet_posko', posko);
    setVal('edit_pet_telp', telp);
    setVal('edit_pet_status', status);
    setVal('edit_pet_tugas', tugas);
    openModal('modalEditPetugas');
}

function handleAdminUpdatePetugas(e) {
    e.preventDefault();
    const id = document.getElementById('edit_pet_id')?.value;
    const nama = document.getElementById('edit_pet_nama')?.value;
    const wil = document.getElementById('edit_pet_wilayah')?.value;
    const posko = document.getElementById('edit_pet_posko')?.value;
    const telp = document.getElementById('edit_pet_telp')?.value;
    const status = document.getElementById('edit_pet_status')?.value;
    const tugas = document.getElementById('edit_pet_tugas')?.value;

    const row = document.getElementById(`row-petugas-${id}`);
    let oldNama = null;
    if (row) {
        const nameSpan = row.children[1].querySelector('span');
        oldNama = nameSpan?.textContent;
        if (nameSpan) nameSpan.textContent = nama;
        const avatarEl = row.children[1].querySelector('div > div');
        if (avatarEl) avatarEl.textContent = (nama || 'P').charAt(0).toUpperCase();
        row.children[2].innerHTML = `<div class="text-ink font-bold">${escapeHtmlAttr(posko)}</div><div class="text-mut">${escapeHtmlAttr(wil)}</div>`;
        row.children[3].textContent = telp;
        row.children[4].textContent = tugas;
        row.children[5].innerHTML = getPetugasBadgeHtml(status);

        const editBtn = row.querySelector('button[onclick*="triggerEditPetugas"]');
        if (editBtn) {
            editBtn.dataset.nama = nama;
            editBtn.dataset.wilayah = wil;
            editBtn.dataset.posko = posko;
            editBtn.dataset.telp = telp;
            editBtn.dataset.status = status;
            editBtn.dataset.tugas = tugas;
        }
        const delBtn = row.querySelector('button[onclick*="triggerHapusPetugas"]');
        if (delBtn) delBtn.dataset.nama = nama;

        row.dataset.search = `${(nama || '').toLowerCase()} ${(posko || '').toLowerCase()} ${(wil || '').toLowerCase()} ${(tugas || '').toLowerCase()}`;
        row.dataset.status = (status || 'aktif').toLowerCase();

        saveLocalEditedPetugas(id, { nama, wil, posko, telp, status, tugas });

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 400);
    }
    syncLapPetugasSelect(nama, posko, 'update', oldNama || nama);

    // Persist update to database
    fetch(`/petugas/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            nama: nama,
            wilayah: wil,
            posko: posko,
            telepon: telp,
            status: status,
            tugas_aktif: tugas
        })
    }).catch(() => { });

    closeModal('modalEditPetugas');
    showToast(`Data petugas "${nama}" (${id}) berhasil diupdate!`, 'check');
}

let deletePetugasId = null;
function hapusPetugasModal(id, nama) {
    deletePetugasId = id;
    const elId = document.getElementById('hapus_pet_id');
    if (elId) elId.textContent = id;
    const elNama = document.getElementById('hapus_pet_nama');
    if (elNama) elNama.textContent = nama;
    openModal('modalHapusPetugas');
}

function executeHapusPetugas() {
    if (deletePetugasId) {
        const row = document.getElementById(`row-petugas-${deletePetugasId}`);
        const deletedNama = row?.querySelector('td:nth-child(2) span')?.textContent || null;
        if (row) {
            row.style.transition = 'all 0.35s ease';
            row.style.opacity = '0';
            row.style.transform = 'translateX(-30px)';
            setTimeout(() => row.remove(), 350);
        }
        if (deletedNama) syncLapPetugasSelect(deletedNama, '', 'delete');

        // Delete from database
        fetch(`/petugas/${deletePetugasId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        }).catch(() => { });

        addLocalDeletedPetugas(deletePetugasId);
        closeModal('modalHapusPetugas');
        showToast(`Petugas ${deletePetugasId} berhasil dihapus!`, 'check');
        deletePetugasId = null;
    }
}

function restoreLocalPetugas() {
    const deleted = getLocalDeletedPetugas();
    deleted.forEach(id => {
        const row = document.getElementById(`row-petugas-${id}`);
        if (row) row.remove();
    });

    const added = getLocalAddedPetugas();
    if (added.length > 0) {
        added.forEach(p => {
            if (!document.getElementById(`row-petugas-${p.id}`)) {
                insertPetugasRow(p, false);
            }
        });
    }

    const edited = getLocalEditedPetugas();
    Object.entries(edited).forEach(([id, data]) => {
        const row = document.getElementById(`row-petugas-${id}`);
        if (row) {
            const nameSpan = row.children[1].querySelector('span');
            if (nameSpan) nameSpan.textContent = data.nama;
            row.children[2].innerHTML = `<div class="text-ink font-bold">${escapeHtmlAttr(data.posko)}</div><div class="text-mut">${escapeHtmlAttr(data.wil)}</div>`;
            row.children[3].textContent = data.telp;
            row.children[4].textContent = data.tugas;
            row.children[5].innerHTML = getPetugasBadgeHtml(data.status);

            const editBtn = row.querySelector('button[onclick*="triggerEditPetugas"]');
            if (editBtn) {
                editBtn.dataset.nama = data.nama;
                editBtn.dataset.wilayah = data.wil;
                editBtn.dataset.posko = data.posko;
                editBtn.dataset.telp = data.telp;
                editBtn.dataset.status = data.status;
                editBtn.dataset.tugas = data.tugas;
            }
        }
    });
}

function populateSpotSelects(target = 'all') {
    if (SIPEKA_ALL_SPOTS.length === 0) return;

    if (target === 'all' || target === 'tambah') {
        const selTambah = document.getElementById('tambah_spot_id');
        if (selTambah && selTambah.options.length <= 1) {
            const frag = document.createDocumentFragment();
            SIPEKA_ALL_SPOTS.forEach(spot => {
                const opt = document.createElement('option');
                opt.value = spot.id_spot;
                opt.textContent = `${spot.lps} (${spot.wilayah_grup})`;
                frag.appendChild(opt);
            });
            selTambah.appendChild(frag);
        }
    }

    if (target === 'all' || target === 'lap') {
        onLapKotaChange();
    }
}

function onLapKotaChange() {
    const selKota = document.getElementById('lap_kota');
    const selKec = document.getElementById('lap_kecamatan');
    if (!selKec) return;

    const kota = selKota ? selKota.value : '';
    if (!kota) {
        selKec.disabled = true;
        selKec.innerHTML = '<option value="">-- Pilih Kota Terlebih Dahulu --</option>';
        filterLapSpotOptions();
        return;
    }

    selKec.disabled = false;
    const kecSet = new Set();
    SIPEKA_ALL_SPOTS.forEach(spot => {
        if (!isWilayahMatch(spot.kab || spot.wilayah_grup, kota)) return;
        const kec = String(spot.kec || '').trim();
        if (kec) kecSet.add(kec.toUpperCase());
    });

    const sortedKecs = Array.from(kecSet).sort();
    selKec.innerHTML = '<option value="">-- Semua Kecamatan --</option>';
    const frag = document.createDocumentFragment();
    sortedKecs.forEach(k => {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
        frag.appendChild(opt);
    });
    selKec.appendChild(frag);

    filterLapSpotOptions();
}

function onLapKecamatanChange() {
    filterLapSpotOptions();
}

function toggleLapTitikDropdown(forceOpen = null) {
    const dropdown = document.getElementById('lap_titik_dropdown');
    const trigger = document.getElementById('lap_titik_trigger');
    const chevron = document.getElementById('lap_titik_chevron');
    const searchEl = document.getElementById('lap_titik_search');
    if (!dropdown) return;

    const isCurrentlyOpen = !dropdown.classList.contains('hidden');
    const nextOpen = forceOpen !== null ? Boolean(forceOpen) : !isCurrentlyOpen;

    dropdown.classList.toggle('hidden', !nextOpen);
    if (trigger) trigger.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
    if (chevron) chevron.classList.toggle('rotate-180', nextOpen);

    if (nextOpen) {
        filterLapSpotOptions();
        setTimeout(() => searchEl?.focus(), 20);
    }
}

function selectLapSpotOption(lps, idSpot = '', wilayah = 'DKI Jakarta') {
    const inputTitik = document.getElementById('lap_titik');
    const inputId = document.getElementById('lap_titik_id');
    const inputWil = document.getElementById('lap_titik_wil');
    const displayEl = document.getElementById('lap_titik_display');

    if (inputTitik) inputTitik.value = lps || '';
    if (inputId) inputId.value = idSpot || '';
    if (inputWil) inputWil.value = wilayah || 'DKI Jakarta';
    if (displayEl) {
        displayEl.textContent = lps || '-- Pilih Nama Kali / Saluran PHB --';
        displayEl.classList.toggle('text-mut', !lps);
        displayEl.classList.toggle('text-ink', Boolean(lps));
        displayEl.classList.toggle('font-semibold', Boolean(lps));
    }
    toggleLapTitikDropdown(false);
}

function clearLapSpotSelection() {
    selectLapSpotOption('', '', '');
    const searchEl = document.getElementById('lap_titik_search');
    if (searchEl) searchEl.value = '';
}

function filterLapSpotOptions() {
    const selKota = document.getElementById('lap_kota');
    const selKec = document.getElementById('lap_kecamatan');
    const searchEl = document.getElementById('lap_titik_search');
    const listEl = document.getElementById('lap_titik_list');
    const countEl = document.getElementById('lap_titik_count');
    const currentVal = document.getElementById('lap_titik')?.value || '';
    if (!listEl || SIPEKA_ALL_SPOTS.length === 0) return;

    const kota = selKota ? selKota.value : '';
    const kec = selKec ? selKec.value.toUpperCase() : '';
    const q = (searchEl ? searchEl.value : '').trim().toLowerCase();

    const filtered = SIPEKA_ALL_SPOTS.filter(spot => {
        if (kota && !isWilayahMatch(spot.kab || spot.wilayah_grup, kota)) return false;
        if (kec && String(spot.kec || '').trim().toUpperCase() !== kec) return false;
        if (q) {
            const haystack = `${spot.lps || ''} ${spot.kel || ''} ${spot.kec || ''} ${spot.kab || ''}`.toLowerCase();
            if (!haystack.includes(q)) return false;
        }
        return true;
    });

    if (countEl) countEl.textContent = `${filtered.length} titik`;

    if (currentVal && !filtered.some(s => s.lps === currentVal) && !q) {
        clearLapSpotSelection();
    }

    listEl.innerHTML = '';
    if (filtered.length === 0) {
        const emptyEl = document.createElement('div');
        emptyEl.className = 'px-4 py-5 text-center text-xs text-mut';
        emptyEl.textContent = 'Tidak ada nama kali / saluran PHB yang cocok.';
        listEl.appendChild(emptyEl);
        return;
    }

    const frag = document.createDocumentFragment();
    filtered.forEach(spot => {
        const isSelected = currentVal && spot.lps === currentVal;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'w-full text-left px-3.5 py-2.5 transition flex flex-col gap-0.5 ' +
            (isSelected ? 'bg-acc/10 text-acc' : 'hover:bg-surface text-ink');
        btn.onclick = () => selectLapSpotOption(spot.lps, spot.id_spot, spot.wilayah_grup || spot.kab || 'DKI Jakarta');

        const title = document.createElement('span');
        title.className = 'text-xs font-bold ' + (isSelected ? 'text-acc' : 'text-ink');
        title.textContent = spot.lps;

        const sub = document.createElement('span');
        sub.className = 'text-[11px] text-mut';
        const kecTxt = spot.kec ? `${spot.kec} · ` : '';
        sub.textContent = `${kecTxt}${spot.kab || spot.wilayah_grup || ''}`;

        btn.appendChild(title);
        btn.appendChild(sub);
        frag.appendChild(btn);
    });
    listEl.appendChild(frag);
}

// --- Initialization on Page Load ---
document.addEventListener('DOMContentLoaded', () => {
    // Teleport any existing modals directly to body on startup
    document.querySelectorAll('.modal-backdrop').forEach(modal => {
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
    });

    // Nav Click Handlers
    document.addEventListener('click', e => {
        const b = e.target.closest('.navb');
        if (b && b.dataset.t) {
            go(b.dataset.t);
        }
    });

    window.addEventListener('hashchange', () => {
        go(location.hash.slice(1));
    });

    // Check FastAPI Server Connection
    checkFastApiConnection();
    // Re-check every 30 seconds seamlessly (skip if tab hidden)
    setInterval(() => {
        if (!document.hidden) checkFastApiConnection();
    }, 30000);

    // Initial render
    renderBottomNav('petugas');
    go(location.hash.slice(1) || 'ringkasan');

    // Restore local edits only if present in localStorage
    restoreLocalMasterSpots();
    restoreLocalPetugas();

    // Inisialisasi IntersectionObserver untuk Auto Scroll Lazy Loading Titik Pantau
    initSpotInfiniteScroll();

    // Preload semua titik secara non-blocking di background agar filter wilayah & pencarian langsung instan (0ms)
    setTimeout(() => ensureAllSpotsLoaded(), 200);

    // Tutup dropdown PHB & Petugas saat klik di luar combobox atau tekan Escape
    document.addEventListener('click', e => {
        const spotCombobox = document.getElementById('lap_titik_combobox');
        if (spotCombobox && !spotCombobox.contains(e.target)) {
            toggleLapTitikDropdown(false);
        }
        const petugasCombobox = document.getElementById('lap_petugas_combobox');
        if (petugasCombobox && !petugasCombobox.contains(e.target)) {
            toggleLapPetugasDropdown(false);
        }
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            toggleLapTitikDropdown(false);
            toggleLapPetugasDropdown(false);
        }
    });
});

// --- View: Cek Rute Kunjungan ---
const cekRuteSelectedIds = new Set();

function updateCekRuteCounterUI() {
    const count = cekRuteSelectedIds.size;
    const counterEl = document.getElementById('ruteSelectedCounter');
    const submitBtn = document.getElementById('btnSubmitCekRute');
    const resetBtn = document.getElementById('btnResetCekRute');

    if (counterEl) counterEl.textContent = `${count} dipilih`;
    if (submitBtn) submitBtn.textContent = count > 0 ? `Cek Status Rute (${count} titik)` : 'Cek Status Rute';
    if (resetBtn) resetBtn.classList.toggle('hidden', count === 0);
}

function renderCekRuteSpotList() {
    const listEl = document.getElementById('ruteSpotList');
    if (!listEl) return;

    if (!Array.isArray(SIPEKA_ALL_SPOTS) || SIPEKA_ALL_SPOTS.length === 0) {
        listEl.innerHTML = '<div class="px-4 py-6 text-center text-xs text-mut">Memuat daftar titik...</div>';
        return;
    }

    const kota = document.getElementById('ruteKotaFilter')?.value || '';
    const q = (document.getElementById('ruteSearchInput')?.value || '').trim().toLowerCase();

    const filtered = SIPEKA_ALL_SPOTS.filter(spot => {
        if (kota && !isWilayahMatch(spot.kab || spot.wilayah_grup, kota)) return false;
        if (q) {
            const hay = `${spot.lps || ''} ${spot.kel || ''} ${spot.kec || ''} ${spot.kab || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    updateCekRuteCounterUI();

    if (filtered.length === 0) {
        listEl.innerHTML = '<div class="px-4 py-6 text-center text-xs text-mut">Tidak ada titik yang cocok dengan pencarian.</div>';
        return;
    }

    const frag = document.createDocumentFragment();
    filtered.forEach(spot => {
        const idStr = String(spot.id_spot);
        const checked = cekRuteSelectedIds.has(idStr);

        const label = document.createElement('label');
        label.className = 'flex items-start gap-3 px-3.5 py-2.5 cursor-pointer transition select-none ' +
            (checked ? 'bg-acc/10' : 'hover:bg-panel');

        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = checked;
        cb.className = 'mt-0.5 w-4 h-4 rounded border-line text-acc accent-acc focus:ring-acc shrink-0 cursor-pointer';
        cb.style.accentColor = 'var(--acc)';
        cb.onchange = () => toggleCekRuteSpot(idStr);

        const info = document.createElement('div');
        info.className = 'min-w-0 flex-1';

        const title = document.createElement('div');
        title.className = 'text-xs font-bold text-ink truncate';
        title.textContent = spot.lps || '-';

        const sub = document.createElement('div');
        sub.className = 'text-[11px] text-mut truncate';
        const kecTxt = spot.kec ? `${spot.kec} · ` : '';
        sub.textContent = `${kecTxt}${spot.kab || spot.wilayah_grup || ''}`;

        info.appendChild(title);
        info.appendChild(sub);
        label.appendChild(cb);
        label.appendChild(info);
        frag.appendChild(label);
    });

    listEl.innerHTML = '';
    listEl.appendChild(frag);
}

function toggleCekRuteSpot(idSpot) {
    const idStr = String(idSpot);
    if (cekRuteSelectedIds.has(idStr)) {
        cekRuteSelectedIds.delete(idStr);
    } else {
        cekRuteSelectedIds.add(idStr);
    }
    updateCekRuteCounterUI();
    renderCekRuteSpotList();
}

function resetCekRuteSelection() {
    cekRuteSelectedIds.clear();
    const searchEl = document.getElementById('ruteSearchInput');
    if (searchEl) searchEl.value = '';
    updateCekRuteCounterUI();
    renderCekRuteSpotList();

    document.getElementById('ruteResultEmpty')?.classList.remove('hidden');
    document.getElementById('ruteResultContent')?.classList.add('hidden');
    const subEl = document.getElementById('ruteResultSubtitle');
    if (subEl) subEl.textContent = 'Daftar titik yang dipilih akan muncul di sini.';
}

function handleSubmitCekRute() {
    if (cekRuteSelectedIds.size === 0) {
        showToast('Pilih minimal 1 titik untuk dicek rutenya.', 'warn');
        return;
    }

    const selectedSpots = SIPEKA_ALL_SPOTS.filter(s => cekRuteSelectedIds.has(String(s.id_spot)));
    const priorityRank = { siaga: 0, waspada: 1, normal: 2 };
    selectedSpots.sort((a, b) => {
        const ra = priorityRank[a.ml_status || 'normal'] ?? 2;
        const rb = priorityRank[b.ml_status || 'normal'] ?? 2;
        if (ra !== rb) return ra - rb;
        return Number(b.ml_prediksi_m3 ?? 0) - Number(a.ml_prediksi_m3 ?? 0);
    });

    let countSiaga = 0;
    let countWaspada = 0;
    let totalVol = 0;

    selectedSpots.forEach(s => {
        const st = s.ml_status || 'normal';
        if (st === 'siaga') countSiaga++;
        else if (st === 'waspada') countWaspada++;
        totalVol += Number(s.ml_prediksi_m3 ?? 0);
    });

    const elTotal = document.getElementById('ruteSumTotal');
    const elSiaga = document.getElementById('ruteSumSiaga');
    const elWaspada = document.getElementById('ruteSumWaspada');
    const elVol = document.getElementById('ruteSumVolume');
    const subEl = document.getElementById('ruteResultSubtitle');

    if (elTotal) elTotal.textContent = String(selectedSpots.length);
    if (elSiaga) elSiaga.textContent = String(countSiaga);
    if (elWaspada) elWaspada.textContent = String(countWaspada);
    if (elVol) elVol.textContent = `${totalVol.toFixed(1)} m³`;
    if (subEl) {
        subEl.textContent = `Menampilkan ${selectedSpots.length} titik rute (diurutkan dari status paling darurat).`;
    }

    const resultList = document.getElementById('ruteResultList');
    if (resultList) {
        resultList.innerHTML = selectedSpots.map((spot, idx) => {
            const st = spot.ml_status || 'normal';
            const statusLabel = st === 'siaga' ? 'Siaga Lonjakan' : (st === 'waspada' ? 'Waspada' : 'Normal');
            const badgeCls = st === 'siaga'
                ? 'bg-[#DC2626]/10 text-[#DC2626] border-[#DC2626]/25'
                : (st === 'waspada'
                    ? 'bg-amber-500/10 text-amber-700 border-amber-500/25'
                    : 'bg-emerald-500/10 text-emerald-700 border-emerald-500/20');
            const vol = Number(spot.ml_prediksi_m3 ?? 0).toFixed(1);
            const loc = [spot.kel, spot.kec, spot.kab || spot.wilayah_grup].filter(Boolean).join(', ');

            return `
                <div class="px-4 py-3 flex items-center justify-between gap-3 bg-surface">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="text-xs font-bold text-mut num w-5 shrink-0 pt-0.5">${idx + 1}.</span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold text-ink truncate">${escapeHtmlAttr(spot.lps || '-')}</div>
                            <div class="text-[11px] text-mut truncate">${escapeHtmlAttr(loc)}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="text-xs font-bold text-ink num">${vol} m³</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${badgeCls} whitespace-nowrap">${statusLabel}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    document.getElementById('ruteResultEmpty')?.classList.add('hidden');
    document.getElementById('ruteResultContent')?.classList.remove('hidden');
}

// --- Explicit Global Exports for Inline HTML Handlers ---
window.filterByWilayah = filterByWilayah;
window.filterSpotCards = filterSpotCards;
window.loadMoreSpots = loadMoreSpots;
window.loadAllSpots = loadAllSpots;
window.switchSpotTab = switchSpotTab;
window.filterMapByKabupaten = filterMapByKabupaten;
window.filterMapByStatus = filterMapByStatus;
window.resetKedaruratanMapView = resetKedaruratanMapView;
window.toggleMapBoundaries = toggleMapBoundaries;
window.toggleMapFilterExpand = toggleMapFilterExpand;
window.toggleSpotListFilterExpand = toggleSpotListFilterExpand;
window.onLapKotaChange = onLapKotaChange;
window.onLapKecamatanChange = onLapKecamatanChange;
window.filterLapSpotOptions = filterLapSpotOptions;
window.toggleLapTitikDropdown = toggleLapTitikDropdown;
window.renderCekRuteSpotList = renderCekRuteSpotList;
window.toggleCekRuteSpot = toggleCekRuteSpot;
window.resetCekRuteSelection = resetCekRuteSelection;
window.handleSubmitCekRute = handleSubmitCekRute;
window.selectLapSpotOption = selectLapSpotOption;
window.clearLapSpotSelection = clearLapSpotSelection;
window.toggleLapPetugasDropdown = toggleLapPetugasDropdown;
window.selectLapPetugasOption = selectLapPetugasOption;
window.clearLapPetugasSelection = clearLapPetugasSelection;
window.filterLapPetugasOptions = filterLapPetugasOptions;
window.handleLapPetugasSearchKeydown = handleLapPetugasSearchKeydown;
window.drawR = drawR;
window.drawP = drawP;
window.go = go;
window.setRole = setRole;
window.setTimeframe = setTimeframe;
window.selectPredRegion = selectPredRegion;
window.renderPrediksiChart = renderPrediksiChart;
window.adminFilterSpots = adminFilterSpots;
window.normalizeWilayah = normalizeWilayah;
window.isWilayahMatch = isWilayahMatch;

