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
let raf;
let currentMapMode = 'gis'; // 'gis' (Peta Nyata Leaflet) or 'schematic' (Skematik Vektor)
let leafletMap = null;
let gisMarkersGroup = null;
let gisTruckMarker = null;
let gisTruckRaf = null;
let gisStopMarkers = [];
let fastApiOnline = false;
const FASTAPI_BASE_URL = 'http://127.0.0.1:8000';

const WIL = { Pusat: 1050, Utara: 1280, Barat: 1520, Selatan: 1490, Timur: 1760 };
const KEYS = ['Semua', ...Object.keys(WIL)];
const SEAS = [1.06, .96, .98, 1, 1.01, 1.03, 1.07];
const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const DAYS_FULL = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const LAST = new Date(2026, 10, 22);

// Math helper for pseudo-random noise
const fr = x => { x = Math.sin(x * 12.9898) * 43758.5453; return x - Math.floor(x); };

// Number and date formatters
const f0 = n => Math.round(n).toLocaleString('id-ID');
const dFmt = (d, o) => d.toLocaleDateString('id-ID', o || { day: 'numeric', month: 'short' });
const trk = t => Math.ceil(t / 16);

// --- FastAPI Auto-Detection ---
async function checkFastApiConnection() {
    try {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 1200);
        const res = await fetch(`${FASTAPI_BASE_URL}/api/health`, { signal: controller.signal });
        clearTimeout(timeoutId);

        if (res.ok) {
            const data = await res.json();
            fastApiOnline = true;
            updateFastApiUI(true, data.ml_model_loaded ? 'Model ML Dandi Aktif' : 'FastAPI Connected (Siap Model Dandi)');
            return;
        }
    } catch (e) {
        // FastAPI belum berjalan (offline)
    }

    fastApiOnline = false;
    updateFastApiUI(false, 'Mode Simulasi (Menunggu Model Dandi)');
}

function updateFastApiUI(online, label) {
    const indicator = document.getElementById('fastApiIndicator');
    const title = document.getElementById('fastApiTitle');
    const badge = document.getElementById('fastApiBadge');
    const desc = document.getElementById('fastApiDesc');

    if (!indicator || !title || !badge) return;

    if (online) {
        indicator.innerHTML = `
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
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
        for (let i = 0; i < 8; i++) {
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
    const validTabs = ['ringkasan', 'prediksi', 'titik-pantau', 'laporan', 'rute', 'master-lokasi', 'data-laporan', 'master-petugas'];
    if (!validTabs.includes(t)) t = currentRole === 'admin' ? 'master-lokasi' : 'ringkasan';

    document.querySelectorAll('.view').forEach(v => {
        v.classList.remove('on');
    });

    const activeView = document.getElementById('v-' + t);
    if (activeView) {
        // Force DOM reflow so the cascading top-to-bottom animation plays fresh on every tab click
        void activeView.offsetWidth;
        activeView.classList.add('on');
    }

    document.querySelectorAll('.navb').forEach(b => {
        b.classList.toggle('on', b.dataset.t === t);
    });

    if (location.hash !== '#' + t) {
        history.replaceState(null, '', '#' + t);
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (t === 'ringkasan') drawR();
    if (t === 'prediksi') drawP();
    if (t === 'rute') {
        drawM();
        setTimeout(() => {
            if (currentMapMode === 'gis' && leafletMap) {
                leafletMap.invalidateSize();
            }
        }, 150);
    } else {
        if (gisTruckRaf) cancelAnimationFrame(gisTruckRaf);
        if (raf) cancelAnimationFrame(raf);
    }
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
        nav.className = 'lg:hidden fixed bottom-0 inset-x-0 z-40 bg-panel/95 backdrop-blur-md border-t border-line grid grid-cols-5 gap-1 px-2 pt-1.5 select-none shadow-lg';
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
            <button data-t="laporan" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                Lapor
            </button>
            <button data-t="rute" class="navb flex flex-col items-center gap-1 py-1.5 rounded-2xl text-[10px] font-bold text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/></svg>
                Rute
            </button>
        `;
    }
}

// --- Smooth Easing Counter ---
function count(id, to) {
    const el = document.getElementById(id);
    if (!el) return;
    const t0 = performance.now();
    const D = 700;
    (function s(t) {
        const p = Math.min(1, (t - t0) / D);
        // Cubic ease out curve
        const e = 1 - Math.pow(1 - p, 3);
        el.textContent = f0(to * e);
        if (p < 1) requestAnimationFrame(s);
    })(t0);
}

// --- View: Ringkasan ---
function drawR() {
    const chipsEl = document.getElementById('chipsR');
    if (chipsEl) {
        chipsEl.innerHTML = KEYS.map(k =>
            `<button class="chip px-3 sm:px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 ${k === selR ? 'on' : 'bg-surface text-mut'}" data-k="${k}">${k === 'Semua' ? 'Seluruh DKI' : 'Jakarta ' + k}</button>`
        ).join('');
        chipsEl.onclick = e => {
            const b = e.target.closest('.chip');
            if (b) { selR = b.dataset.k; drawR(); }
        };
    }

    const S = series(selR);
    const yest = S[29].v, tom = S[31].v, today = S[30].v;
    const dt = (tom / today - 1) * 100;
    const tm = new Date(LAST);
    tm.setDate(tm.getDate() + 2);

    const heroDate = document.getElementById('heroDate');
    if (heroDate) heroDate.textContent = dFmt(tm, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + ' · ' + (selR === 'Semua' ? 'Seluruh DKI Jakarta' : 'Jakarta ' + selR);

    const heroH = document.getElementById('heroH');
    if (heroH) heroH.innerHTML = `Besok diperkirakan <span class="text-acc underline decoration-acc/30 underline-offset-4">${f0(tom)} ton</span> sampah diangkut, ${dt >= 0 ? 'naik' : 'turun'} ${Math.abs(dt).toFixed(1).replace('.', ',')}% dibanding hari ini.`;

    count('k1', yest);
    count('k2', tom);
    count('k3', trk(tom));
    count('k4', trk(tom) * 3);

    const todayM = document.getElementById('todayM');
    if (todayM) todayM.textContent = dFmt(new Date(LAST.getTime() + 864e5), { day: 'numeric', month: 'short', year: 'numeric' });

    chart(S);
    week(S);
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
    const up = pred.map((s, i) => [x(i + 29), y(s.v * (1 + .02 * i / 2 + .015 * (i > 0)))]);
    const lo = pred.map((s, i) => [x(i + 29), y(s.v * (1 - .02 * i / 2 - .015 * (i > 0)))]);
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
        `<circle id="dot" r="6" cx="-20" cy="-20" fill="var(--panel)" stroke="var(--acc)" stroke-width="3" filter="drop-shadow(0 2px 6px rgba(234,88,12,0.4))"/>`;

    requestAnimationFrame(() => requestAnimationFrame(() => {
        document.querySelectorAll('#chart .line-h,#chart .fade-p').forEach(e => e.classList.add('go'));
    }));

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
            <div class="text-[10px] text-mut font-semibold mb-0.5">${DAYS_FULL[s.d.getDay()]}, ${dFmt(s.d)} · ${s.pred ? 'Prediksi Model AI' : 'Aktual Terangkut'}</div>
            <div class="font-extrabold text-sm text-bg flex items-center gap-1.5 num">
                <span class="w-2 h-2 rounded-full ${s.pred ? 'bg-acc' : 'bg-emerald-500'}"></span>
                ${f0(s.v)} ton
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
        return `
            <div class="flex-1 flex flex-col items-center justify-end h-full gap-2 group">
                <span class="text-[10px] text-mut num font-bold opacity-80 group-hover:opacity-100">${f0(avg[i])}</span>
                <div class="bar w-full rounded-t-xl transition-all shadow-xs" data-h="${(avg[i] - mn * .8) / (mx - mn * .8) * 100}" style="background:${isMax ? 'var(--acc)' : 'var(--grn)'};opacity:${isMax ? 1 : .65}"></div>
                <span class="text-xs font-bold ${isMax ? 'text-acc' : 'text-mut'}">${DAYS[i]}</span>
            </div>
        `;
    }).join('');

    requestAnimationFrame(() => requestAnimationFrame(() => {
        el.querySelectorAll('.bar').forEach(b => b.style.height = b.dataset.h * .78 + '%');
    }));

    const top = DAYS_FULL[avg.indexOf(mx)];
    const noteEl = document.getElementById('weekNote');
    if (noteEl) noteEl.innerHTML = `Lonjakan ritase tertinggi rutin terjadi pada hari <strong>${top}</strong>. Disarankan menyiagakan armada truk cadangan dan rotasi personil ekstra di posko pada hari tersebut.`;
}

// --- View: Prediksi ---
function setTimeframe(tf) {
    currentTimeframe = tf;
    document.querySelectorAll('.tf-btn').forEach(btn => {
        const active = btn.dataset.tf === tf;
        btn.classList.toggle('on', active);
        btn.classList.toggle('bg-acc', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('shadow-sm', active);
    });

    const thAvg = document.getElementById('thAvg');
    if (thAvg) {
        thAvg.textContent = tf === 'daily' ? 'Rata-rata (ton/hari)' : (tf === 'weekly' ? 'Rata-rata (ton/pekan)' : 'Rata-rata (ton/bulan)');
    }
    drawP();
}

function drawP() {
    const tbody = document.getElementById('tbodyPrediksi');
    if (!tbody) return;

    const multiplier = currentTimeframe === 'weekly' ? 7 : (currentTimeframe === 'monthly' ? 30 : 1);

    const rows = Object.keys(WIL).map(k => {
        const S = series(k, currentTimeframe);
        const splitIdx = currentTimeframe === 'daily' ? 30 : (currentTimeframe === 'weekly' ? 8 : 5);
        const p = S.slice(splitIdx).map(s => s.v);
        const h = S.slice(0, splitIdx).map(s => s.v);
        const avg = p.reduce((a, b) => a + b, 0) / (p.length || 1);
        const base = h.slice(-3).reduce((a, b) => a + b, 0) / 3;
        const ch = ((avg / (base || 1)) - 1) * 100;
        const dailyTons = avg / multiplier;
        return { k, p, avg, ch, t: trk(dailyTons) };
    });

    tbody.innerHTML = rows.map((r) => {
        const mn = Math.min(...r.p), mx = Math.max(...r.p);
        const pts = r.p.map((v, j) => `${(j * 100 / Math.max(1, r.p.length - 1)).toFixed(0)},${(24 - (v - mn) / (mx - mn || 1) * 20).toFixed(1)}`).join(' ');
        const isSiaga = r.ch > 2.5;
        const statusLabel = isSiaga ? 'Siaga' : 'Normal';
        const statusColor = isSiaga ? 'var(--acc)' : 'var(--grn)';

        return `
            <tr class="row-hover border-b border-line last:border-0">
                <td class="p-4 font-bold text-ink">Jakarta ${r.k}</td>
                <td class="p-4">
                    <svg width="100" height="28" viewBox="0 0 100 28" class="overflow-visible">
                        <polyline points="${pts}" fill="none" stroke="${statusColor}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </td>
                <td class="p-4 text-right num font-extrabold text-ink">${f0(r.avg)}</td>
                <td class="p-4 text-right num font-bold" style="color:${r.ch >= 0 ? 'var(--acc)' : 'var(--grn)'}">
                    ${r.ch >= 0 ? '+' : ''}${r.ch.toFixed(1).replace('.', ',')}%
                </td>
                <td class="p-4 text-right num font-extrabold text-ink">${r.t} unit</td>
                <td class="p-4 text-right num text-mut font-semibold">${r.t * 3} orang</td>
                <td class="p-4">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full border" style="background:color-mix(in srgb, ${statusColor} 12%, transparent); color:${statusColor}; border-color:${statusColor}">
                        <i class="w-1.5 h-1.5 rounded-full ${isSiaga ? 'radar-beacon' : ''}" style="background:${statusColor}"></i>
                        ${statusLabel}
                    </span>
                </td>
            </tr>
        `;
    }).join('');

    const tot = rows.reduce((a, r) => a + r.t, 0);
    const hi = rows.reduce((a, b) => a.ch > b.ch ? a : b);
    const recs = document.getElementById('recsPrediksi');
    if (recs) {
        recs.innerHTML = [
            ['Total Kebutuhan Armada', `${f0(tot)} Truk`, `Serta ${f0(tot * 3)} personil UPK BA siap operasional untuk mengcover seluruh titik aliran badan air.`],
            ['Fokus Prioritas Siaga', `Jakarta ${hi.k}`, `Estimasi lonjakan volume tertinggi +${hi.ch.toFixed(1).replace('.', ',')}%. Disarankan memprioritaskan unit ponton / mini excavator.`],
            ['Akurasi Model Prediksi', 'MAPE 4,2%', 'Diverifikasi terhadap ground truth 30 hari observasi historis badan air oleh tim data.']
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

// --- View: Rute (Leaflet GIS Real Map & Schematic Fallback) ---
const GIS_TPST = {
    name: 'TPST Bantargebang',
    lat: -6.34789,
    lng: 106.99246,
    desc: 'Tempat Pemrosesan Sampah Terpadu DKI Jakarta di Kota Bekasi'
};

const GIS_ROUTES = {
    Pusat: {
        stops: [
            { name: 'Sungai Utan Kayu Jl Pengayoman', lat: -6.191647, lng: 106.8676833, kec: 'Cempaka Putih', kel: 'Rawasari', koord: 'Hadistya Baskoro' },
            { name: 'Kali Ciliwung Pasar Baru', lat: -6.164800, lng: 106.833500, kec: 'Sawah Besar', kel: 'Pasar Baru', koord: 'Ahmad Syafii' },
            { name: 'Saluran PHB Menteng', lat: -6.197200, lng: 106.840100, kec: 'Menteng', kel: 'Pegangsaan', koord: 'Bambang Irawan' },
            { name: 'Waduk Melati', lat: -6.198902, lng: 106.819777, kec: 'Tanah Abang', kel: 'Kebon Melati', koord: 'Johan' }
        ],
        via: [
            [-6.2280, 106.8650], // Koridor Cawang / Tol Jagorawi
            [-6.2550, 106.9680], // Tol Jakarta - Cikampek KM 14
            [-6.3100, 106.9850]  // Arteri Bantar Gebang
        ]
    },
    Utara: {
        stops: [
            { name: 'Kali Sunter Kodamar', lat: -6.155400, lng: 106.892100, kec: 'Kelapa Gading', kel: 'Kelapa Gading Barat', koord: 'Supriono' },
            { name: 'Kali Karang Anyar', lat: -6.136200, lng: 106.828500, kec: 'Pademangan', kel: 'Ancol', koord: 'Hartono' },
            { name: 'Saluran PHB Boulevard Barat', lat: -6.151200, lng: 106.904500, kec: 'Koja', kel: 'Rawa Badak Selatan', koord: 'Ali' },
            { name: 'Kali Cilincing Marunda', lat: -6.110264, lng: 106.939519, kec: 'Cilincing', kel: 'Marunda', koord: 'Jenrin Tamba' }
        ],
        via: [
            [-6.1750, 106.9550], // Akses Tol Cakung / JORR
            [-6.2350, 106.9800], // Tol JORR Cikunir
            [-6.3050, 106.9880]  // Arteri Bantar Gebang
        ]
    },
    Barat: {
        stops: [
            { name: 'Kali Mookervart Jembatan Cengkareng', lat: -6.154514, lng: 106.735281, kec: 'Cengkareng', kel: 'Cengkareng Timur', koord: 'Rohmat' },
            { name: 'Kali Daan Mogot Pesakih', lat: -6.156750, lng: 106.721088, kec: 'Kalideres', kel: 'Duri Kosambi', koord: 'Mukhlidin Nur' },
            { name: 'Kali Grogol Tomang', lat: -6.167686, lng: 106.800491, kec: 'Grogol Petamburan', kel: 'Tomang', koord: 'Maryanto' },
            { name: 'Saluran PHB Kebon Jeruk', lat: -6.189500, lng: 106.772100, kec: 'Kebon Jeruk', kel: 'Kebon Jeruk', koord: 'Ujang Rohman' }
        ],
        via: [
            [-6.2050, 106.8200], // Tol Dalam Kota Slipi
            [-6.2450, 106.8900], // Tol Jakarta - Cikampek KM 4
            [-6.2750, 106.9750]  // Arteri Bekasi Barat
        ]
    },
    Selatan: {
        stops: [
            { name: 'Kali Krukut Patal Senayan', lat: -6.216440, lng: 106.793279, kec: 'Kebayoran Baru', kel: 'Grogol Utara', koord: 'Noufel Garafi' },
            { name: 'Saluran PHB Tebet Timur', lat: -6.234689, lng: 106.865726, kec: 'Tebet', kel: 'Tebet Timur', koord: 'Endang' },
            { name: 'Kali Ciliwung MT Haryono', lat: -6.242500, lng: 106.861200, kec: 'Pancoran', kel: 'Cikoko', koord: 'Hasan' },
            { name: 'Sodetan Kali Pesanggrahan Ciputat', lat: -6.260447, lng: 106.771258, kec: 'Kebayoran Lama', kel: 'Pondok Pinang', koord: 'Saifudin' }
        ],
        via: [
            [-6.2800, 106.8800], // Pasar Rebo / Tol JORR TB Simatupang
            [-6.3050, 106.9450], // JORR Jatiwarna
            [-6.3300, 106.9800]  // Pintu Masuk Bantargebang
        ]
    },
    Timur: {
        stops: [
            { name: 'Waduk Ria Rio', lat: -6.170206, lng: 106.878782, kec: 'Pulo Gadung', kel: 'Kayu Putih', koord: 'Amirudin' },
            { name: 'Kali Cipinang Lontar', lat: -6.211495, lng: 106.897201, kec: 'Jatinegara', kel: 'Cipinang Muara', koord: 'Kurniawan' },
            { name: 'Kali Buaran Raden Inten', lat: -6.229100, lng: 106.918400, kec: 'Duren Sawit', kel: 'Duren Sawit', koord: 'Subandi' },
            { name: 'PHB Kodam Jatiwaringin', lat: -6.256586, lng: 106.916042, kec: 'Makasar', kel: 'Cipinang Melayu', koord: 'Tarmizi' }
        ],
        via: [
            [-6.2650, 106.9550], // Kalimalang / Akses JORR
            [-6.2950, 106.9780], // Rawa Panjang Bekasi
            [-6.3250, 106.9880]  // Pangkalan 5 Bantargebang
        ]
    }
};

// Schematic Map Fallback Data
const TPST = [560, 345];
const ZONES = {
    Utara: [170, 25, 260, 85],
    Barat: [30, 125, 175, 140],
    Pusat: [222, 125, 150, 140],
    Timur: [390, 125, 175, 140],
    Selatan: [120, 282, 300, 80]
};
const ROUTE = {
    Pusat: { s: [['Sungai Utan Kayu', [262, 155]], ['Waduk Melati', [330, 168]], ['Kali Ciliwung Pasar Baru', [345, 215]], ['Saluran Menteng', [270, 240]]], via: [[420, 300]] },
    Utara: { s: [['Kali Sunter', [225, 55]], ['Kali Karang Anyar', [320, 85]], ['Saluran PHB Boulevard Barat', [400, 60]], ['Kali Cilincing', [470, 100]]], via: [[540, 200], [545, 290]] },
    Barat: { s: [['Kali Angke Cengkareng', [70, 155]], ['Kali Daan Mogot', [120, 215]], ['Kali Grogol', [165, 170]], ['Saluran Kebon Jeruk', [185, 245]]], via: [[230, 320], [430, 325]] },
    Selatan: { s: [['Kali Krukut Patal Senayan', [155, 310]], ['Saluran Tebet Timur', [240, 335]], ['Kali Ciliwung MT Haryono', [320, 305]], ['Kali Pesanggrahan', [390, 330]]], via: [[480, 335]] },
    Timur: { s: [['Kali Sunter Cipinang', [430, 150]], ['KBT Duren Sawit', [510, 160]], ['Saluran Cakung Drain', [500, 225]], ['Kali Buaran', [430, 235]]], via: [[520, 290]] }
};

// Switch between GIS Map and Schematic Map
function setMapMode(mode) {
    currentMapMode = mode;
    const btnGis = document.getElementById('btnModeGis');
    const btnSch = document.getElementById('btnModeSchematic');
    const gisCont = document.getElementById('gisMapContainer');
    const schCont = document.getElementById('schematicContainer');
    const hint = document.getElementById('mapHintText');

    if (btnGis && btnSch) {
        if (mode === 'gis') {
            btnGis.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 bg-panel text-ink shadow-xs border border-line/60';
            btnSch.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 text-mut hover:text-ink';
            if (gisCont) gisCont.classList.remove('hidden');
            if (schCont) {
                schCont.classList.add('hidden');
                schCont.classList.remove('flex');
            }
            if (hint) hint.textContent = '💡 Klik nomor pin di peta untuk info titik aliran sungai & ritase muatan';
            if (raf) cancelAnimationFrame(raf);
            drawGisMap();
            setTimeout(() => { if (leafletMap) leafletMap.invalidateSize(); }, 120);
        } else {
            btnSch.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 bg-panel text-ink shadow-xs border border-line/60';
            btnGis.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 text-mut hover:text-ink';
            if (gisCont) gisCont.classList.add('hidden');
            if (schCont) {
                schCont.classList.remove('hidden');
                schCont.classList.add('flex');
            }
            if (hint) hint.textContent = 'Indikator titik: 1 - 4 urutan pengambilan sampah skematik';
            if (gisTruckRaf) cancelAnimationFrame(gisTruckRaf);
            drawSchematicMap();
        }
    }
}

// Distance helper for smooth geospatial truck animation
function distBetweenPoints(p1, p2) {
    const dx = (p2[1] - p1[1]) * Math.cos((p1[0] + p2[0]) * Math.PI / 360);
    const dy = p2[0] - p1[0];
    return Math.sqrt(dx * dx + dy * dy);
}

// Focus on a specific stop from the timeline
function focusGisStop(idx) {
    if (currentMapMode !== 'gis' || !leafletMap) return;
    const r = GIS_ROUTES[selM];
    if (!r || !r.stops[idx]) return;
    const stop = r.stops[idx];
    leafletMap.flyTo([stop.lat, stop.lng], 14, { duration: 0.8 });
    if (gisStopMarkers && gisStopMarkers[idx]) {
        setTimeout(() => {
            gisStopMarkers[idx].openPopup();
        }, 600);
    }
}

// Render Leaflet GIS Real Map
function drawGisMap() {
    const mapEl = document.getElementById('leafletMap');
    if (!mapEl) return;

    if (typeof L === 'undefined') {
        setMapMode('schematic');
        return;
    }

    if (!leafletMap) {
        leafletMap = L.map('leafletMap', {
            zoomControl: true,
            attributionControl: true,
            maxZoom: 18,
            minZoom: 9
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>'
        }).addTo(leafletMap);

        gisMarkersGroup = L.layerGroup().addTo(leafletMap);
    } else {
        gisMarkersGroup.clearLayers();
    }

    if (gisTruckRaf) cancelAnimationFrame(gisTruckRaf);

    const r = GIS_ROUTES[selM] || GIS_ROUTES['Pusat'];
    const pathCoords = [
        ...r.stops.map(s => [s.lat, s.lng]),
        ...r.via,
        [GIS_TPST.lat, GIS_TPST.lng]
    ];

    const tot = series(selM)[31].v;
    const per = tot / r.stops.length;

    // Glowing corridor route line
    L.polyline(pathCoords, {
        color: '#E8590C',
        weight: 6,
        opacity: 0.28,
        lineCap: 'round',
        lineJoin: 'round'
    }).addTo(gisMarkersGroup);

    // Main dashed transport polyline
    const mainLine = L.polyline(pathCoords, {
        color: '#E8590C',
        weight: 3.5,
        opacity: 0.95,
        dashArray: '8, 8',
        lineCap: 'round',
        lineJoin: 'round'
    }).addTo(gisMarkersGroup);

    // Stops markers (1 to 4)
    gisStopMarkers = [];
    r.stops.forEach((s, i) => {
        const icon = L.divIcon({
            className: 'custom-stop-marker',
            html: `
                <div class="relative flex items-center justify-center cursor-pointer group">
                    <span class="w-8 h-8 rounded-full bg-white border-2 border-[#E8590C] text-[#14211C] font-extrabold text-xs flex items-center justify-center shadow-md group-hover:scale-110 transition-transform">${i + 1}</span>
                </div>
            `,
            iconSize: [32, 32],
            iconAnchor: [16, 16],
            popupAnchor: [0, -18]
        });

        const marker = L.marker([s.lat, s.lng], { icon }).addTo(gisMarkersGroup);
        gisStopMarkers.push(marker);
        marker.bindPopup(`
            <div class="p-2 space-y-1.5 text-xs font-sans min-w-[210px]">
                <div class="flex items-center gap-2 font-bold text-ink">
                    <span class="w-5 h-5 rounded-full bg-[#E8590C] text-white flex items-center justify-center text-[10px] shrink-0 font-extrabold">${i + 1}</span>
                    <span class="truncate">${s.name}</span>
                </div>
                <div class="text-mut text-[11px] leading-tight">Kec. ${s.kec} · Kel. ${s.kel}</div>
                <div class="pt-1.5 border-t border-line/60 flex items-center justify-between text-[11px]">
                    <span class="font-bold text-[#E8590C]">Ritase #${i + 1}: ~${f0(per)} Ton</span>
                    <span class="text-mut font-medium text-[10px] truncate max-w-[95px]">${s.koord}</span>
                </div>
            </div>
        `);
    });

    // TPST Bantargebang Marker
    const tpstIcon = L.divIcon({
        className: 'custom-tpst-marker',
        html: `
            <div class="relative flex items-center justify-center cursor-pointer">
                <span class="animate-ping absolute inline-flex h-8 w-8 rounded-full bg-emerald-400 opacity-60"></span>
                <span class="relative w-9 h-9 rounded-2xl bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shadow-lg border-2 border-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </span>
            </div>
        `,
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -20]
    });

    const tpstMarker = L.marker([GIS_TPST.lat, GIS_TPST.lng], { icon: tpstIcon }).addTo(gisMarkersGroup);
    tpstMarker.bindPopup(`
        <div class="p-2 space-y-1.5 text-xs font-sans min-w-[210px]">
            <div class="font-extrabold text-emerald-700 flex items-center gap-1.5 text-sm">
                <span>🏭</span> ${GIS_TPST.name}
            </div>
            <p class="text-mut text-[11px] leading-relaxed">${GIS_TPST.desc}</p>
            <div class="pt-1.5 border-t border-line/60 text-[11px] font-bold text-ink">
                ✓ Tempat Penimbangan & Pembongkaran Akhir
            </div>
        </div>
    `);

    // Animated truck marker moving along pathCoords
    const truckIcon = L.divIcon({
        className: 'custom-truck-marker',
        html: `
            <div class="w-8 h-8 rounded-full bg-[#14211C] text-white flex items-center justify-center shadow-xl border-2 border-white ring-2 ring-black/15">
                <svg class="w-4 h-4 fill-white" viewBox="0 0 24 24">
                    <path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-2 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                </svg>
            </div>
        `,
        iconSize: [32, 32],
        iconAnchor: [16, 16]
    });

    gisTruckMarker = L.marker(pathCoords[0], { icon: truckIcon }).addTo(gisMarkersGroup);

    // Calculate segment distances
    const cumDists = [0];
    let totalDist = 0;
    for (let i = 0; i < pathCoords.length - 1; i++) {
        const d = distBetweenPoints(pathCoords[i], pathCoords[i + 1]);
        totalDist += d;
        cumDists.push(totalDist);
    }

    const animDuration = 9500; // 9.5 seconds loop
    const t0 = performance.now();

    (function loopTruck(t) {
        if (!gisTruckMarker) return;
        const progress = ((t - t0) % animDuration) / animDuration;
        const curDist = progress * totalDist;

        let segIdx = 0;
        while (segIdx < cumDists.length - 1 && cumDists[segIdx + 1] < curDist) {
            segIdx++;
        }

        const p1 = pathCoords[segIdx];
        const p2 = pathCoords[segIdx + 1] || p1;
        const segStartDist = cumDists[segIdx];
        const segLen = (cumDists[segIdx + 1] || totalDist) - segStartDist;
        const ratio = segLen > 0 ? (curDist - segStartDist) / segLen : 0;

        const curLat = p1[0] + (p2[0] - p1[0]) * ratio;
        const curLng = p1[1] + (p2[1] - p1[1]) * ratio;

        gisTruckMarker.setLatLng([curLat, curLng]);
        gisTruckRaf = requestAnimationFrame(loopTruck);
    })(t0);

    // Fit map bounds cleanly with comfortable padding
    leafletMap.fitBounds(mainLine.getBounds(), {
        padding: [35, 35],
        maxZoom: 13
    });
}

// Render Schematic Vector Map (Fallback / Alternative View)
function drawSchematicMap() {
    const R = ROUTE[selM];
    const pts = [...R.s.map(a => a[1]), ...R.via, TPST];
    const d = 'M' + pts.map(p => p.join(' ')).join('L');

    let g = '';
    for (const [k, z] of Object.entries(ZONES)) {
        g += `<rect class="zone ${k === selM ? 'on' : ''}" x="${z[0]}" y="${z[1]}" width="${z[2]}" height="${z[3]}" rx="24"/><text x="${z[0] + z[2] / 2}" y="${z[1] + z[3] - 12}" text-anchor="middle" font-size="12" fill="var(--mut)" font-weight="800">${k}</text>`;
    }
    g += `<path d="${d}" fill="none" stroke="var(--acc)" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" class="flow"/><path id="rp" d="${d}" fill="none" stroke="none"/>`;

    R.s.forEach((s, i) => {
        g += `<circle cx="${s[1][0]}" cy="${s[1][1]}" r="13" fill="var(--panel)" stroke="var(--acc)" stroke-width="2.8"/><text x="${s[1][0]}" y="${s[1][1] + 4}" text-anchor="middle" font-size="11" font-weight="800" fill="var(--ink)">${i + 1}</text>`;
    });

    g += `<g transform="translate(${TPST[0]} ${TPST[1]})"><rect x="-24" y="-16" width="48" height="32" rx="10" fill="var(--grn)"/><path d="M-9 6l4-9 4 9m-7-3h6M4 6v-9h5" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></g><text x="${TPST[0]}" y="${TPST[1] + 32}" text-anchor="middle" font-size="11" font-weight="800" fill="var(--ink)">TPST Bantargebang</text>`;
    g += `<g id="truck"><circle r="12" fill="var(--ink)" filter="drop-shadow(0 2px 5px rgba(0,0,0,0.3))"/><path d="M-7 3h8V-4h-5l-3 4zM1 -3h4l2 4v2H1z" fill="var(--bg)"/></g>`;

    const mapEl = document.getElementById('map');
    if (mapEl) mapEl.innerHTML = g;

    const p = document.getElementById('rp');
    const tr = document.getElementById('truck');
    if (p && tr) {
        const L = p.getTotalLength();
        if (raf) cancelAnimationFrame(raf);
        const t0 = performance.now();
        (function s(t) {
            const q = ((t - t0) / 7500) % 1;
            const pt = p.getPointAtLength(q * L);
            tr.setAttribute('transform', `translate(${pt.x} ${pt.y})`);
            raf = requestAnimationFrame(s);
        })(t0);
    }
}

// Main View Router for Rute
function drawM() {
    const chipsM = document.getElementById('chipsM');
    if (chipsM) {
        chipsM.innerHTML = Object.keys(WIL).map(k =>
            `<button class="chip px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 ${k === selM ? 'on' : 'bg-surface text-mut'}" data-k="${k}">Jakarta ${k}</button>`
        ).join('');
        chipsM.onclick = e => {
            const b = e.target.closest('.chip');
            if (b) { selM = b.dataset.k; drawM(); }
        };
    }

    if (currentMapMode === 'gis') {
        drawGisMap();
    } else {
        drawSchematicMap();
    }

    const rGis = GIS_ROUTES[selM] || GIS_ROUTES['Pusat'];
    const tot = series(selM)[31].v;
    const per = tot / rGis.stops.length;
    const routeT = document.getElementById('routeT');
    const routeS = document.getElementById('routeS');
    const stops = document.getElementById('stops');

    if (routeT) routeT.textContent = 'Jakarta ' + selM;
    if (routeS) routeS.textContent = `${trk(tot)} truk armada · ${rGis.stops.length} titik LPS`;
    if (stops) {
        stops.innerHTML = rGis.stops.map((s, i) => `
            <li class="flex gap-3.5 items-start cursor-pointer group" onclick="focusGisStop(${i})">
                <span class="shrink-0 w-8 h-8 rounded-full border-2 border-acc bg-panel text-ink grid place-items-center text-xs font-extrabold shadow-xs group-hover:scale-110 group-hover:bg-acc group-hover:text-white transition-all">${i + 1}</span>
                <div class="flex-1">
                    <div class="font-bold text-ink group-hover:text-acc transition-colors">${s.name}</div>
                    <div class="text-xs text-mut num">Estimasi ritase #${i + 1} · perkiraan ${f0(per)} ton muatan (${s.kec})</div>
                </div>
            </li>
        `).join('') + `
            <li class="flex gap-3.5 items-start">
                <span class="shrink-0 w-8 h-8 rounded-full bg-emerald-600 text-white grid place-items-center text-xs font-bold shadow-xs">✓</span>
                <div>
                    <div class="font-bold text-ink">TPST Bantargebang</div>
                    <div class="text-xs text-mut">Penimbangan akhir & pengosongan muatan (Bekasi)</div>
                </div>
            </li>
        `;
    }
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
document.addEventListener('keydown', function(e) {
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

// --- Interactive: Titik Pantau ---
function filterSpotCards() {
    const query = document.getElementById('searchSpotInput')?.value.toLowerCase().trim() || '';
    document.querySelectorAll('.spot-card').forEach(card => {
        const name = card.dataset.name || '';
        const kec = card.dataset.kec || '';
        const match = name.includes(query) || kec.includes(query);
        card.style.display = match ? 'flex' : 'none';
    });
}

function filterByWilayah(wil) {
    document.querySelectorAll('.spot-filter-chip').forEach(c => {
        const active = c.dataset.wil === wil;
        c.className = `spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold transition active:scale-95 ${active ? 'bg-acc text-white border border-acc shadow-2xs' : 'bg-surface text-mut border border-line hover:border-ink'}`;
    });

    document.querySelectorAll('.spot-card').forEach(card => {
        if (wil === 'SEMUA') {
            card.style.display = 'flex';
        } else {
            card.style.display = card.dataset.wil.includes(wil) ? 'flex' : 'none';
        }
    });
}

function cekKedaruratanModal(nama, statusLabel, statusKedaruratan, volume, truk, lat, lng, koord = '') {
    const elNama = document.getElementById('cekNamaTitik');
    if (elNama) elNama.textContent = nama || '-';
    const elVol = document.getElementById('cekVolume');
    if (elVol) elVol.textContent = (volume || '0') + ' Ton';
    const elTruk = document.getElementById('cekTruk');
    if (elTruk) elTruk.textContent = (truk || '0') + ' Truk';
    const elKoord = document.getElementById('cekKoordinat');
    if (elKoord) elKoord.textContent = (lat && lng) ? `${lat}, ${lng}` : '-6.2088, 106.8456';
    const elKoordPetugas = document.getElementById('cekKoordinator');
    if (elKoordPetugas) elKoordPetugas.textContent = koord || 'Tim UPK Badan Air';

    const badgeClass = statusKedaruratan === 'siaga' ? 'bg-acc/15 text-acc border-acc/25' : (statusKedaruratan === 'waspada' ? 'bg-amber-500/15 text-amber-500 border-amber-500/25' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/25');
    const dotClass = statusKedaruratan === 'siaga' ? 'bg-acc radar-beacon' : (statusKedaruratan === 'waspada' ? 'bg-amber-500' : 'bg-emerald-500');

    const elBadge = document.getElementById('cekBadgeStatus');
    if (elBadge) {
        elBadge.innerHTML = `
            <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1 rounded-full border ${badgeClass}">
                <i class="w-2 h-2 rounded-full ${dotClass}"></i>
                ${statusLabel || 'Aman'}
            </span>
        `;
    }

    openModal('modalDetailKedaruratan');
}

function handleTambahTitikPantau(e) {
    e.preventDefault();
    const select = document.getElementById('tambah_spot_id');
    const selectedOpt = select.options[select.selectedIndex];
    if (!selectedOpt || !selectedOpt.value) return;

    const id = selectedOpt.value;
    const spotName = selectedOpt.dataset.lps || selectedOpt.text;
    const wil = selectedOpt.dataset.wil || 'DKI JAKARTA';
    const kec = selectedOpt.dataset.kec || wil;
    const koord = selectedOpt.dataset.koord || 'Tim UPK BA';
    const lat = selectedOpt.dataset.lat || '-6.2088';
    const lng = selectedOpt.dataset.lng || '106.8456';
    const volume = (15 + Math.floor(Math.random() * 25)).toFixed(1);
    const truk = Math.ceil(volume / 16);

    const rawKoord = koord || 'Tim UPK BA';
    const splitKoord = rawKoord.split(/[-–]|(?:\bno\s*tlp\b)/i);
    let cleanKoordName = (splitKoord[0] || 'Tim UPK BA').trim();
    if (!cleanKoordName || ['tidak ada', 'null', '-'].includes(cleanKoordName.toLowerCase())) {
        cleanKoordName = 'Tim UPK BA';
    } else {
        cleanKoordName = cleanKoordName.toLowerCase().replace(/\b\w/g, l => l.toUpperCase());
    }
    const initialKoord = cleanKoordName.charAt(0).toUpperCase();

    const grid = document.getElementById('spotCardsGrid');
    if (grid) {
        const newCard = document.createElement('div');
        newCard.className = 'spot-card card-lift rounded-3xl bg-panel border border-line p-5 sm:p-6 flex flex-col justify-between shadow-subtle animate-card-spawn';
        newCard.dataset.name = spotName.toLowerCase();
        newCard.dataset.wil = wil.toUpperCase();
        newCard.dataset.kec = kec.toLowerCase();
        newCard.innerHTML = `
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="text-[11px] font-bold text-mut px-2.5 py-1 rounded-lg bg-surface border border-line font-mono">
                        #${id} · ${kec}
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-0.5 rounded-full border bg-emerald-500/15 text-emerald-600 border-emerald-500/20">
                        <i class="w-1.5 h-1.5 rounded-full bg-emerald-500"></i> Normal
                    </span>
                </div>
                <h3 class="font-head font-extrabold text-base text-ink mb-1 line-clamp-1 tracking-tight" title="${spotName}">
                    ${spotName}
                </h3>
                <p class="text-xs text-mut flex items-center gap-1.5 mb-4">
                    <svg class="w-3.5 h-3.5 text-mut shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span class="truncate">${kec}, ${wil}</span>
                </p>
                <div class="p-3.5 rounded-2xl bg-surface border border-line text-xs mb-4 space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-mut text-[10px] block font-medium">Prediksi Sampah:</span>
                            <span class="font-extrabold text-ink num text-sm">${volume} ton</span>
                        </div>
                        <div>
                            <span class="text-mut text-[10px] block font-medium">Armada Truk:</span>
                            <span class="font-extrabold text-ink num text-sm">${truk} unit</span>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between items-center text-[10px] text-mut mb-1 font-semibold">
                            <span>Beban Kapasitas Aliran</span>
                            <span class="text-emerald-600 font-bold">32% (Lancar)</span>
                        </div>
                        <div class="w-full bg-line/60 h-1.5 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-500 w-[32%] transition-all duration-500"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="pt-3.5 border-t border-line flex items-center justify-between gap-2.5 text-xs">
                <div class="flex items-center gap-2 min-w-0" title="Koordinator: ${rawKoord}">
                    <div class="w-7 h-7 rounded-full bg-acc/10 text-acc flex items-center justify-center font-bold text-[11px] shrink-0 border border-acc/20 shadow-2xs">
                        ${initialKoord}
                    </div>
                    <div class="min-w-0">
                        <span class="text-[10px] text-mut block font-semibold leading-none">Koordinator</span>
                        <span class="text-ink font-bold text-xs truncate block mt-0.5 max-w-[130px] sm:max-w-[150px]">
                            ${cleanKoordName}
                        </span>
                    </div>
                </div>
                <button type="button"
                    onclick="triggerCekSpot(this)"
                    data-name="${spotName.replace(/"/g, '&quot;')}"
                    data-status-label="Normal"
                    data-status-kedaruratan="normal"
                    data-volume="${volume}"
                    data-truk="${truk}"
                    data-lat="${lat}"
                    data-lng="${lng}"
                    data-koord="${rawKoord.replace(/"/g, '&quot;')}"
                    class="shrink-0 px-3 py-1.5 rounded-xl bg-acc/10 hover:bg-acc text-acc hover:text-white font-bold text-xs transition-all active:scale-95 flex items-center gap-1.5 shadow-2xs">
                    <span>Detail</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        `;
        grid.prepend(newCard);

        const countEl = document.getElementById('totalSpotsCount');
        if (countEl) {
            const cur = parseInt(countEl.textContent) || 974;
            countEl.textContent = (cur + 1) + ' titik';
        }
    }

    closeModal('modalTambahPantau');
    showToast(`Titik "${spotName}" berhasil ditambahkan ke pemantauan AI!`, 'check');
    e.target.reset();
}

// --- Interactive: Laporan Lapangan Petugas (FR03 & FR04) ---
let nextLaporanId = 200;

function handleSimpanLaporan(e) {
    e.preventDefault();
    const titik = document.getElementById('lap_titik').value;
    const tonase = document.getElementById('lap_tonase').value;
    const ritase = document.getElementById('lap_ritase').value;
    const petugas = document.getElementById('lap_petugas').value;
    const catatan = document.getElementById('lap_catatan')?.value || 'Observasi rutin badan air';

    const id = ++nextLaporanId;
    const nowStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ' ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    const tbody = document.getElementById('tbodyLaporanPetugas');
    if (tbody) {
        const newRow = document.createElement('tr');
        newRow.className = 'row-hover border-b border-line last:border-0 bg-acc/[0.08] transition-all animate-card-spawn';
        newRow.id = `row-laporan-${id}`;
        newRow.innerHTML = `
            <td class="p-3.5">
                <div class="font-bold text-ink line-clamp-1">${titik}</div>
                <div class="text-[11px] text-mut">${nowStr} · Terkirim Baru</div>
            </td>
            <td class="p-3.5 text-xs text-ink font-medium">${petugas}</td>
            <td class="p-3.5 text-right font-extrabold text-ink num">${tonase} ton</td>
            <td class="p-3.5 text-right num text-mut">${ritase} rit</td>
            <td class="p-3.5">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border bg-blue-500/15 text-blue-600 border-blue-500/20">
                    <i class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></i> Pending
                </span>
            </td>
            <td class="p-3.5 text-right whitespace-nowrap">
                <button type="button"
                    onclick="triggerEditLaporan(this)"
                    data-id="${id}"
                    data-titik="${titik.replace(/"/g, '&quot;')}"
                    data-tonase="${tonase}"
                    data-ritase="${ritase}"
                    data-catatan="${catatan.replace(/"/g, '&quot;')}"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1">
                    Edit
                </button>
                <button type="button"
                    onclick="hapusLaporanPetugas(${id})"
                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                    Hapus
                </button>
            </td>
        `;
        tbody.prepend(newRow);
        setTimeout(() => newRow.classList.remove('bg-acc/[0.08]'), 2000);

        const countEl = document.getElementById('countLaporan');
        if (countEl) {
            const cur = parseInt(countEl.textContent) || 0;
            countEl.textContent = (cur + 1) + ' laporan';
        }
    }

    e.target.reset();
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
        if (row.children[2]) row.children[2].textContent = `${tonase} ton`;
        if (row.children[3]) row.children[3].textContent = `${ritase} rit`;

        // Update dataset on button
        const btn = row.querySelector('button[onclick*="triggerEditLaporan"]');
        if (btn) {
            btn.dataset.tonase = tonase;
            btn.dataset.ritase = ritase;
            btn.dataset.catatan = catatan;
        }

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 1800);
    }

    closeModal('modalEditLaporan');
    showToast(`Laporan #${id} berhasil diperbarui!`, 'check');
}

// --- Interactive Admin: Master Lokasi (FR11, FR12, FR13, FR14) ---
let nextAdminSpotId = 1000;

function adminFilterSpots() {
    const q = document.getElementById('adminSearchSpot')?.value.toLowerCase().trim() || '';
    const wil = document.getElementById('adminWilFilter')?.value || '';

    document.querySelectorAll('.admin-spot-row').forEach(row => {
        const name = row.dataset.name || '';
        const rowWil = row.dataset.wil || '';
        const matchQ = name.includes(q);
        const matchWil = !wil || rowWil.includes(wil);
        row.style.display = (matchQ && matchWil) ? '' : 'none';
    });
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
    tr.className = `admin-spot-row row-hover border-b border-line last:border-0 ${isNew ? 'bg-acc/[0.08] animate-card-spawn' : ''} transition-all`;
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
        : `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
            <i class="w-1.5 h-1.5 rounded-full bg-mut/40"></i> Tidak Ada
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
        setTimeout(() => tr.classList.remove('bg-acc/[0.08]'), 2000);
    }
}

function restoreLocalMasterSpots() {
    const deleted = getLocalDeletedSpots();
    deleted.forEach(id => {
        const row = document.getElementById(`admin-row-spot-${id}`);
        if (row) row.remove();
    });

    const edited = getLocalEditedSpots();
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

    const added = getLocalAddedSpots();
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
    const statusLahan = document.getElementById('ml_status_lahan')?.value || 'Pemda';
    const luas = document.getElementById('ml_luas')?.value || '350';
    const alat = document.getElementById('ml_alat_berat')?.value || 'Tidak Ada';
    const koord = document.getElementById('ml_koord')?.value.trim() || 'Tim UPK BA';
    const lat = document.getElementById('ml_lat')?.value.trim() || '-6.1854';
    const lng = document.getElementById('ml_lng')?.value.trim() || '106.8361';

    const id = ++nextAdminSpotId;
    const spotObj = { id, nama, wil, kec, kel, statusLahan, luas, alat, koord, lat, lng };

    insertAdminSpotRow(spotObj, true);
    saveLocalAddedSpot(spotObj);

    // Update total counter
    const totalEl = document.getElementById('adminTotalSpots');
    if (totalEl) {
        const added = getLocalAddedSpots();
        const deleted = getLocalDeletedSpots();
        totalEl.textContent = (974 + added.length - deleted.length) + ' titik';
    }

    // Synchronize into Titik Pantau selection dropdown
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
    showToast(`Master lokasi "${nama}" (#${id}) berhasil ditambahkan dan disimpan!`, 'check');
    e.target.reset();
}

function editMasterLokasiModal(id, lps, kodeKab, wilayah, kab, kec, kel, statusLahan, luas, alat, truk, koord, lat, lng) {
    const setVal = (elmId, val) => {
        const el = document.getElementById(elmId);
        if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };

    setVal('edit_ml_id', id);
    setVal('edit_ml_nama', lps);
    setVal('edit_ml_wilayah', wilayah);
    setVal('edit_ml_kec', kec);
    setVal('edit_ml_kel', kel);
    setVal('edit_ml_status_lahan', statusLahan || 'Pemda');
    setVal('edit_ml_luas', luas || '');
    setVal('edit_ml_alat_berat', alat || 'Tidak');
    setVal('edit_ml_truk', truk || 'Tidak Diketahui');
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
    const statusLahan = document.getElementById('edit_ml_status_lahan')?.value;
    const luas = document.getElementById('edit_ml_luas')?.value;
    const alat = document.getElementById('edit_ml_alat_berat')?.value;
    const koord = document.getElementById('edit_ml_koord')?.value.trim();
    const lat = document.getElementById('edit_ml_lat')?.value.trim();
    const lng = document.getElementById('edit_ml_lng')?.value.trim();

    const row = document.getElementById(`admin-row-spot-${id}`);
    if (row) {
        const badgeClass = statusLahan === 'Pemda'
            ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/25'
            : 'bg-blue-500/15 text-blue-600 border-blue-500/25';

        const hasAlat = alat && !['tidak', 'tidak ada', '-', 'none'].includes(String(alat).toLowerCase());
        const alatBadge = hasAlat
            ? `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-700 border border-amber-500/25 shadow-2xs">
                <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                ${alat}
            </span>`
            : `<span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
                <i class="w-1.5 h-1.5 rounded-full bg-mut/40"></i> Tidak Ada
            </span>`;

        row.children[1].innerHTML = `<div>${nama}</div><div class="text-[11px] text-mut font-mono font-normal">${lat}, ${lng}</div>`;
        row.children[2].innerHTML = `<div class="text-ink font-bold">${wil}</div><div class="text-mut">${kec}, ${kel}</div>`;
        row.children[3].innerHTML = `<span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}">${statusLahan}</span>`;
        row.children[4].textContent = Number(luas || 0).toLocaleString('id-ID');
        row.children[5].className = 'p-4 whitespace-nowrap';
        row.children[5].innerHTML = alatBadge;
        row.children[6].textContent = koord;

        const editBtn = row.querySelector('button[onclick*="triggerEditSpot"]');
        if (editBtn) {
            editBtn.dataset.lps = nama;
            editBtn.dataset.wilayah = wil;
            editBtn.dataset.kec = kec;
            editBtn.dataset.kel = kel;
            editBtn.dataset.statusLahan = statusLahan;
            editBtn.dataset.luas = luas;
            editBtn.dataset.alat = alat;
            editBtn.dataset.koord = koord;
            editBtn.dataset.lat = lat;
            editBtn.dataset.lng = lng;
        }

        saveLocalEditedSpot(id, { nama, wil, kec, kel, statusLahan, luas, alat, koord, lat, lng });

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 1800);
    }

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
            row.children[5].innerHTML = `
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border bg-emerald-500/15 text-emerald-600 border-emerald-500/20 animate-pulse">
                    <i class="w-1.5 h-1.5 rounded-full bg-emerald-500"></i> Terverifikasi
                </span>
            `;
        }
        const verifBtn = row.querySelector('button[onclick*="adminVerifikasiLaporan"]');
        if (verifBtn) verifBtn.remove();

        row.classList.add('bg-emerald-500/[0.08]', 'transition-all');
        setTimeout(() => row.classList.remove('bg-emerald-500/[0.08]'), 2000);
    }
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
        const badgeColor = status === 'Siaga' ? 'bg-acc/15 text-acc border-acc/25' : (status === 'Pending' ? 'bg-blue-500/15 text-blue-600 border-blue-500/20' : 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20');
        if (row.children[5]) row.children[5].innerHTML = `<span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ${badgeColor}">${status}</span>`;
        row.dataset.status = (status || '').toLowerCase();

        const btn = row.querySelector('button[onclick*="triggerAdminEditLaporan"]');
        if (btn) {
            btn.dataset.tonase = tonase;
            btn.dataset.ritase = ritase;
            btn.dataset.status = status;
            btn.dataset.catatan = catatan;
        }

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 1800);
    }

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

function insertPetugasRow(p, isNew = false) {
    const tbody = document.getElementById('tbodyAdminPetugas');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.className = `admin-petugas-row row-hover border-b border-line last:border-0 ${isNew ? 'bg-acc/[0.06] animate-card-spawn' : ''} transition-all`;
    tr.id = `row-petugas-${p.id}`;
    tr.dataset.search = `${(p.nama || '').toLowerCase()} ${(p.posko || '').toLowerCase()} ${(p.wilayah || '').toLowerCase()} ${(p.tugas || '').toLowerCase()}`;
    tr.dataset.status = (p.status || 'aktif').toLowerCase();
    tr.innerHTML = `
        <td class="p-4 font-mono text-xs text-mut font-bold">${p.id}</td>
        <td class="p-4 font-bold text-ink flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-surface border border-line flex items-center justify-center text-xs font-bold text-ink shadow-2xs">
                ${(p.nama || 'P').charAt(0).toUpperCase()}
            </div>
            <span>${p.nama}</span>
        </td>
        <td class="p-4 text-xs">
            <div class="text-ink font-bold">${p.posko}</div>
            <div class="text-mut">${p.wilayah}</div>
        </td>
        <td class="p-4 text-xs font-mono text-mut font-semibold">${p.telp}</td>
        <td class="p-4 text-xs text-ink font-bold">${p.tugas}</td>
        <td class="p-4">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-0.5 rounded-full border ${p.status === 'Aktif' ? 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20' : 'bg-surface text-mut border-line'}">
                <i class="w-1.5 h-1.5 rounded-full ${p.status === 'Aktif' ? 'bg-emerald-500 animate-pulse' : 'bg-mut'}"></i> ${p.status || 'Aktif'}
            </span>
        </td>
        <td class="p-4 text-right whitespace-nowrap">
            <button type="button"
                onclick="triggerEditPetugas(this)"
                data-id="${p.id}"
                data-nama="${(p.nama || '').replace(/"/g, '&quot;')}"
                data-wilayah="${(p.wilayah || '').replace(/"/g, '&quot;')}"
                data-posko="${(p.posko || '').replace(/"/g, '&quot;')}"
                data-telp="${p.telp}"
                data-status="${p.status || 'Aktif'}"
                data-tugas="${(p.tugas || '').replace(/"/g, '&quot;')}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                Edit
            </button>
            <button type="button"
                onclick="triggerHapusPetugas(this)"
                data-id="${p.id}"
                data-nama="${(p.nama || '').replace(/"/g, '&quot;')}"
                class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                Hapus
            </button>
        </td>
    `;
    tbody.prepend(tr);
    if (isNew) {
        setTimeout(() => tr.classList.remove('bg-acc/[0.06]'), 2000);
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
    if (row) {
        const nameSpan = row.children[1].querySelector('span');
        if (nameSpan) nameSpan.textContent = nama;
        row.children[2].innerHTML = `<div class="text-ink font-bold">${posko}</div><div class="text-mut">${wil}</div>`;
        row.children[3].textContent = telp;
        row.children[4].textContent = tugas;

        const badgeClass = status === 'Aktif' ? 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20' : 'bg-surface text-mut border-line';
        const dotClass = status === 'Aktif' ? 'bg-emerald-500' : 'bg-mut';
        row.children[5].innerHTML = `<span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}"><i class="w-1.5 h-1.5 rounded-full ${dotClass}"></i> ${status}</span>`;

        const editBtn = row.querySelector('button[onclick*="triggerEditPetugas"]');
        if (editBtn) {
            editBtn.dataset.nama = nama;
            editBtn.dataset.wilayah = wil;
            editBtn.dataset.posko = posko;
            editBtn.dataset.telp = telp;
            editBtn.dataset.status = status;
            editBtn.dataset.tugas = tugas;
        }

        row.dataset.search = `${(nama || '').toLowerCase()} ${(posko || '').toLowerCase()} ${(wil || '').toLowerCase()} ${(tugas || '').toLowerCase()}`;
        row.dataset.status = (status || 'aktif').toLowerCase();

        saveLocalEditedPetugas(id, { nama, wil, posko, telp, status, tugas });

        row.classList.add('bg-acc/15', 'transition-all');
        setTimeout(() => row.classList.remove('bg-acc/15'), 1800);
    }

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
        if (row) {
            row.style.transition = 'all 0.35s ease';
            row.style.opacity = '0';
            row.style.transform = 'translateX(-30px)';
            setTimeout(() => row.remove(), 350);
        }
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
            row.children[2].innerHTML = `<div class="text-ink font-bold">${data.posko}</div><div class="text-mut">${data.wil}</div>`;
            row.children[3].textContent = data.telp;
            row.children[4].textContent = data.tugas;

            const badgeClass = data.status === 'Aktif' ? 'bg-emerald-500/15 text-emerald-600 border-emerald-500/20' : 'bg-surface text-mut border-line';
            const dotClass = data.status === 'Aktif' ? 'bg-emerald-500' : 'bg-mut';
            row.children[5].innerHTML = `<span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-0.5 rounded-full border ${badgeClass}"><i class="w-1.5 h-1.5 rounded-full ${dotClass}"></i> ${data.status}</span>`;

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
    // Re-check every 30 seconds seamlessly
    setInterval(checkFastApiConnection, 30000);

    // Initial render
    renderBottomNav('petugas');
    go(location.hash.slice(1) || 'ringkasan');

    // Restore any locally added, edited, or deleted spots and petugas
    restoreLocalMasterSpots();
    restoreLocalPetugas();
});

// Ambient Radial Glow on Cards following cursor (from reference HTML)
document.addEventListener('pointermove', e => {
    const p = e.target.closest && e.target.closest('.panel, .card-lift, .spot-card');
    if (p) {
        const r = p.getBoundingClientRect();
        p.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        p.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }
}, { passive: true });
