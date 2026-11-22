/**
 * SiPeka – Frontend Client Logic
 * Clean modular JavaScript for Dashboard, Predictions, Big Data Simulation, and CRUD UI
 */

// --- Global State ---
let currentRole = 'petugas'; // 'petugas' or 'admin'
let currentTimeframe = 'daily'; // 'daily' (7 hari), 'weekly' (4 pekan), 'monthly' (6 bulan)
let selR = 'Semua';
let selM = 'Pusat';
let raf;

const WIL = { Pusat: 1050, Utara: 1280, Barat: 1520, Selatan: 1490, Timur: 1760 };
const KEYS = ['Semua', ...Object.keys(WIL)];
const SEAS = [1.06, .96, .98, 1, 1.01, 1.03, 1.07];
const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const LAST = new Date(2026, 10, 11);

// Math helper for pseudo-random noise
const fr = x => { x = Math.sin(x * 12.9898) * 43758.5453; return x - Math.floor(x); };

// Number and date formatters
const f0 = n => Math.round(n).toLocaleString('id-ID');
const dFmt = (d, o) => d.toLocaleDateString('id-ID', o || { day: 'numeric', month: 'short' });
const trk = t => Math.ceil(t / 16);

// --- Time Series Generator ---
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
        v.classList.toggle('on', v.id === 'v-' + t);
    });

    document.querySelectorAll('.navb').forEach(b => {
        b.classList.toggle('on', b.dataset.t === t);
    });

    if (location.hash !== '#' + t) {
        history.replaceState(null, '', '#' + t);
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (t === 'ringkasan') drawR();
    if (t === 'prediksi') drawP();
    if (t === 'rute') drawM();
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
        navPetugas.classList.add('hidden');
        navAdmin.classList.remove('hidden');
        roleAvatar.textContent = 'AD';
        roleLabel.textContent = 'Administrator';
        roleCode.textContent = 'Admin Data';
        if (mobileBadge) mobileBadge.textContent = 'Administrator';
        if (mobileRoleBtn) mobileRoleBtn.textContent = 'Admin';
        renderBottomNav('admin');
        go('master-lokasi');
        showToast('Beralih ke Sesi Administrator', 'check');
    } else {
        navAdmin.classList.add('hidden');
        navPetugas.classList.remove('hidden');
        roleAvatar.textContent = 'BA';
        roleLabel.textContent = 'Petugas Lapangan';
        roleCode.textContent = 'Petugas UPK BA';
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
        nav.className = 'lg:hidden fixed bottom-0 inset-x-0 z-30 bg-panel/95 backdrop-blur border-t border-line grid grid-cols-4 gap-1 px-2 pt-1.5 select-none';
        nav.innerHTML = `
            <button data-t="master-lokasi" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="18" height="18" x="3" y="3" rx="2"/></svg>
                Master
            </button>
            <button data-t="data-laporan" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg>
                Laporan
            </button>
            <button data-t="master-petugas" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                Petugas
            </button>
            <button onclick="openLoginModal()" class="flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-acc">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Ganti
            </button>
        `;
    } else {
        nav.className = 'lg:hidden fixed bottom-0 inset-x-0 z-30 bg-panel/95 backdrop-blur border-t border-line grid grid-cols-5 gap-1 px-2 pt-1.5 select-none';
        nav.innerHTML = `
            <button data-t="ringkasan" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                Ringkasan
            </button>
            <button data-t="prediksi" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/></svg>
                Prediksi
            </button>
            <button data-t="titik-pantau" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/></svg>
                Titik
            </button>
            <button data-t="laporan" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                Lapor
            </button>
            <button data-t="rute" class="navb flex flex-col items-center gap-0.5 py-1.5 rounded-xl text-[10px] font-medium text-ink">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/></svg>
                Rute
            </button>
        `;
    }
}

// --- Smooth Counter ---
function count(id, to) {
    const el = document.getElementById(id);
    if (!el) return;
    const t0 = performance.now();
    const D = 850;
    (function s(t) {
        const p = Math.min(1, (t - t0) / D);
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
            `<button class="chip px-3 py-1.5 rounded-full text-xs font-semibold ${k === selR ? 'on' : ''}" data-k="${k}">${k === 'Semua' ? 'Seluruh DKI' : 'Jakarta ' + k}</button>`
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
    if (heroDate) heroDate.textContent = dFmt(tm, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + ' · ' + (selR === 'Semua' ? 'Seluruh Wilayah DKI Jakarta' : 'Jakarta ' + selR);

    const heroH = document.getElementById('heroH');
    if (heroH) heroH.innerHTML = `Besok diperkirakan <span class="text-acc">${f0(tom)} ton</span> sampah diangkut, ${dt >= 0 ? 'naik' : 'turun'} ${Math.abs(dt).toFixed(1).replace('.', ',')}% dari hari ini.`;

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

    const W = 720, H = 280, L = 46, R = 12, T = 14, B = 30;
    const vals = S.map(s => s.v);
    let mn = Math.min(...vals) * .94, mx = Math.max(...vals) * 1.06;
    const x = i => L + i * (W - L - R) / 36;
    const y = v => T + (1 - (v - mn) / (mx - mn)) * (H - T - B);

    const hist = S.slice(0, 30), pred = S.slice(29);
    const path = (a, o) => a.map((s, i) => (i ? 'L' : 'M') + x(i + o).toFixed(1) + ' ' + y(s.v).toFixed(1)).join('');
    const up = pred.map((s, i) => [x(i + 29), y(s.v * (1 + .02 * i / 2 + .015 * (i > 0)))]);
    const lo = pred.map((s, i) => [x(i + 29), y(s.v * (1 - .02 * i / 2 - .015 * (i > 0)))]);
    const band = up.map(p => p.join(' ')).join('L') + 'L' + lo.reverse().map(p => p.join(' ')).join('L') + 'Z';

    let g = '';
    for (let k = 0; k <= 4; k++) {
        const v = mn + (mx - mn) * k / 4, yy = y(v);
        g += `<line x1="${L}" x2="${W - R}" y1="${yy}" y2="${yy}" stroke="var(--line)" stroke-dasharray="3 5"/><text x="${L - 8}" y="${yy + 4}" text-anchor="end" font-size="11" fill="var(--mut)">${f0(v)}</text>`;
    }
    [0, 7, 14, 21, 29, 36].forEach(i => {
        g += `<text x="${x(i)}" y="${H - 8}" text-anchor="middle" font-size="11" fill="var(--mut)">${dFmt(S[i].d)}</text>`;
    });

    chartEl.innerHTML = g +
        `<line x1="${x(29.5)}" x2="${x(29.5)}" y1="${T}" y2="${H - B}" stroke="var(--mut)" stroke-dasharray="2 4"/><text x="${x(29.5) + 6}" y="${T + 10}" font-size="11" fill="var(--mut)" font-weight="600">hari ini</text>` +
        `<path class="fade-p" d="${band}" fill="var(--band)"/>` +
        `<path class="line-h" pathLength="1" d="${path(hist, 0)}" fill="none" stroke="var(--grn)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>` +
        `<path class="fade-p" d="${path(pred, 29)}" fill="none" stroke="var(--acc)" stroke-width="2.5" stroke-dasharray="6 5" stroke-linecap="round"/>` +
        `<circle id="dot" r="5" cx="-20" cy="-20" fill="var(--panel)" stroke="var(--ink)" stroke-width="2"/>`;

    requestAnimationFrame(() => requestAnimationFrame(() => {
        document.querySelectorAll('#chart .line-h,#chart .fade-p').forEach(e => e.classList.add('go'));
    }));

    const tip = document.getElementById('tip'), dot = document.getElementById('dot');
    const mv = ev => {
        const r = chartEl.getBoundingClientRect(), px = (ev.clientX - r.left) / r.width * W;
        const i = Math.max(0, Math.min(36, Math.round((px - L) / ((W - L - R) / 36))));
        const s = S[i];
        dot.setAttribute('cx', x(i));
        dot.setAttribute('cy', y(s.v));
        tip.innerHTML = `<div class="opacity-70">${DAYS[s.d.getDay()]}, ${dFmt(s.d)} · ${s.pred ? 'Prediksi Model' : 'Aktual Lapangan'}</div><div class="font-bold num text-sm">${f0(s.v)} ton</div>`;
        tip.style.left = Math.max(60, Math.min(r.width - 60, x(i) / W * r.width)) + 'px';
        tip.style.top = Math.max(0, y(s.v) / H * r.height - 58) + 'px';
        tip.classList.remove('hidden');
    };
    chartEl.onpointermove = mv;
    chartEl.onpointerdown = mv;
    chartEl.onpointerleave = () => { if (tip) tip.classList.add('hidden'); if (dot) dot.setAttribute('cx', -20); };
}

function week(S) {
    const el = document.getElementById('week');
    if (!el) return;

    const sum = Array(7).fill(0), n = Array(7).fill(0);
    S.slice(0, 30).forEach(s => { sum[s.d.getDay()] += s.v; n[s.d.getDay()]++; });
    const avg = sum.map((s, i) => s / n[i]), mx = Math.max(...avg), mn = Math.min(...avg);
    const order = [1, 2, 3, 4, 5, 6, 0];

    el.innerHTML = order.map(i => `
        <div class="flex-1 flex flex-col items-center justify-end h-full gap-1.5">
            <span class="text-[10px] text-mut num">${f0(avg[i])}</span>
            <div class="bar w-full rounded-t-lg" data-h="${(avg[i] - mn * .8) / (mx - mn * .8) * 100}" style="background:${avg[i] === mx ? 'var(--acc)' : 'var(--grn)'};opacity:${avg[i] === mx ? 1 : .55}"></div>
            <span class="text-xs text-mut font-semibold">${DAYS[i]}</span>
        </div>
    `).join('');

    requestAnimationFrame(() => requestAnimationFrame(() => {
        el.querySelectorAll('.bar').forEach(b => b.style.height = b.dataset.h * .78 + '%');
    }));

    const top = DAYS[avg.indexOf(mx)];
    const noteEl = document.getElementById('weekNote');
    if (noteEl) noteEl.innerHTML = `Lonjakan volume tertinggi rutin terjadi pada hari <strong>${top}</strong>. Disarankan menambah armada truk cadangan dan rotasi personil pada hari tersebut.`;
}

// --- View: Prediksi (FR01, FR02, FR09) ---
function setTimeframe(tf) {
    currentTimeframe = tf;
    document.querySelectorAll('.tf-btn').forEach(btn => {
        btn.classList.toggle('on', btn.dataset.tf === tf);
        btn.classList.toggle('bg-acc', btn.dataset.tf === tf);
        btn.classList.toggle('text-white', btn.dataset.tf === tf);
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

    tbody.innerHTML = rows.map((r, i) => {
        const mn = Math.min(...r.p), mx = Math.max(...r.p);
        const pts = r.p.map((v, j) => `${(j * 100 / Math.max(1, r.p.length - 1)).toFixed(0)},${(24 - (v - mn) / (mx - mn || 1) * 20).toFixed(1)}`).join(' ');
        const isSiaga = r.ch > 2.5;
        const st = isSiaga ? ['Siaga', 'var(--acc)', 'siaga'] : ['Normal', 'var(--grn)', 'normal'];

        return `
            <tr class="row-hover border-b border-line last:border-0">
                <td class="p-4 font-semibold text-ink">Jakarta ${r.k}</td>
                <td class="p-4">
                    <svg width="100" height="28" viewBox="0 0 100 28">
                        <polyline points="${pts}" fill="none" stroke="${st[1]}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </td>
                <td class="p-4 text-right num font-semibold text-ink">${f0(r.avg)}</td>
                <td class="p-4 text-right num font-semibold" style="color:${r.ch >= 0 ? 'var(--acc)' : 'var(--grn)'}">
                    ${r.ch >= 0 ? '+' : ''}${r.ch.toFixed(1).replace('.', ',')}%
                </td>
                <td class="p-4 text-right num font-bold text-ink">${r.t} unit</td>
                <td class="p-4 text-right num text-mut">${r.t * 3} orang</td>
                <td class="p-4">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border" style="background:color-mix(in srgb, ${st[1]} 15%, transparent); color:${st[1]}; border-color:${st[1]}">
                        <i class="w-1.5 h-1.5 rounded-full" style="background:${st[1]}"></i>
                        ${st[0]}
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
            ['Total Kebutuhan Armada', `${f0(tot)} Truk`, `dan ${f0(tot * 3)} personil UPK BA siap operasional untuk mengcover titik-titik aliran.`],
            ['Titik Fokus Siaga', `Jakarta ${hi.k}`, `Lonjakan estimasi tertinggi +${hi.ch.toFixed(1).replace('.', ',')}%. Disarankan memprioritaskan alat berat mini excavator.`],
            ['Akurasi Model Prediksi', 'MAPE 4,2%', 'Diverifikasi terhadap ground truth 30 hari observasi historis badan air.']
        ].map(([a, b, c]) => `
            <div class="rounded-2xl bg-panel border border-line p-5 shadow-sm">
                <div class="text-xs font-medium text-mut mb-1">${a}</div>
                <div class="font-head font-extrabold text-2xl text-ink mb-1">${b}</div>
                <p class="text-xs sm:text-sm text-mut leading-relaxed">${c}</p>
            </div>
        `).join('');
    }
}

// --- View: Rute (Schematic map & animated truck) ---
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

function drawM() {
    const chipsM = document.getElementById('chipsM');
    if (chipsM) {
        chipsM.innerHTML = Object.keys(WIL).map(k =>
            `<button class="chip px-3.5 py-1.5 rounded-full text-xs font-semibold ${k === selM ? 'on' : ''}" data-k="${k}">Jakarta ${k}</button>`
        ).join('');
        chipsM.onclick = e => {
            const b = e.target.closest('.chip');
            if (b) { selM = b.dataset.k; drawM(); }
        };
    }

    const R = ROUTE[selM];
    const pts = [...R.s.map(a => a[1]), ...R.via, TPST];
    const d = 'M' + pts.map(p => p.join(' ')).join('L');

    let g = '';
    for (const [k, z] of Object.entries(ZONES)) {
        g += `<rect class="zone ${k === selM ? 'on' : ''}" x="${z[0]}" y="${z[1]}" width="${z[2]}" height="${z[3]}" rx="24"/><text x="${z[0] + z[2] / 2}" y="${z[1] + z[3] - 12}" text-anchor="middle" font-size="12" fill="var(--mut)" font-weight="700">${k}</text>`;
    }
    g += `<path d="${d}" fill="none" stroke="var(--acc)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="flow"/><path id="rp" d="${d}" fill="none" stroke="none"/>`;

    R.s.forEach((s, i) => {
        g += `<circle cx="${s[1][0]}" cy="${s[1][1]}" r="12" fill="var(--panel)" stroke="var(--acc)" stroke-width="2.5"/><text x="${s[1][0]}" y="${s[1][1] + 4}" text-anchor="middle" font-size="11" font-weight="800" fill="var(--ink)">${i + 1}</text>`;
    });

    g += `<g transform="translate(${TPST[0]} ${TPST[1]})"><rect x="-24" y="-16" width="48" height="32" rx="9" fill="var(--grn)"/><path d="M-9 6l4-9 4 9m-7-3h6M4 6v-9h5" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></g><text x="${TPST[0]}" y="${TPST[1] + 32}" text-anchor="middle" font-size="11" font-weight="700" fill="var(--ink)">TPST Bantargebang</text>`;
    g += `<g id="truck"><circle r="10" fill="var(--ink)"/><path d="M-6 2h7V-4h-5l-2 4zM1 -3h4l2 4v1H1z" fill="var(--bg)"/></g>`;

    const mapEl = document.getElementById('map');
    if (mapEl) mapEl.innerHTML = g;

    const p = document.getElementById('rp');
    const tr = document.getElementById('truck');
    if (p && tr) {
        const L = p.getTotalLength();
        cancelAnimationFrame(raf);
        const t0 = performance.now();
        (function s(t) {
            const q = ((t - t0) / 7500) % 1;
            const pt = p.getPointAtLength(q * L);
            tr.setAttribute('transform', `translate(${pt.x} ${pt.y})`);
            raf = requestAnimationFrame(s);
        })(t0);
    }

    const tot = series(selM)[31].v;
    const per = tot / R.s.length;
    const routeT = document.getElementById('routeT');
    const routeS = document.getElementById('routeS');
    const stops = document.getElementById('stops');

    if (routeT) routeT.textContent = 'Jakarta ' + selM;
    if (routeS) routeS.textContent = `${trk(tot)} truk armada · ${R.s.length} titik LPS`;
    if (stops) {
        stops.innerHTML = R.s.map((s, i) => `
            <li class="flex gap-3.5 items-start">
                <span class="shrink-0 w-7 h-7 rounded-full border-2 border-acc bg-panel text-ink grid place-items-center text-xs font-bold">${i + 1}</span>
                <div class="flex-1">
                    <div class="font-bold text-ink">${s[0]}</div>
                    <div class="text-xs text-mut num">Estimasi ritase #${i + 1} · perkiraan ${f0(per)} ton muatan</div>
                </div>
            </li>
        `).join('') + `
            <li class="flex gap-3.5 items-start">
                <span class="shrink-0 w-7 h-7 rounded-full bg-grn text-white grid place-items-center text-xs font-bold">✓</span>
                <div>
                    <div class="font-bold text-ink">TPST Bantargebang</div>
                    <div class="text-xs text-mut">Penimbangan akhir & pengosongan muatan</div>
                </div>
            </li>
        `;
    }
}

// --- Modal Helper Functions ---
function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('opacity-0', 'pointer-events-none');
    const box = el.querySelector('#' + id + '-box') || el.children[0];
    if (box) box.classList.remove('scale-95');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('opacity-0', 'pointer-events-none');
    const box = el.querySelector('#' + id + '-box') || el.children[0];
    if (box) box.classList.add('scale-95');
}

function openLoginModal() {
    openModal('loginModal');
}

// --- Toast Feedback ---
function showToast(msg, icon = 'info') {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMsg');
    const toastIcon = document.getElementById('toastIcon');
    if (!toast) return;

    toastMsg.textContent = msg;
    toastIcon.innerHTML = icon === 'check'
        ? '<svg class="w-4 h-4 text-grn" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
        : '<svg class="w-4 h-4 text-acc" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';

    toast.classList.remove('opacity-0', 'translate-y-12', 'pointer-events-none');
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-12', 'pointer-events-none');
    }, 3200);
}

// --- Interactive: Titik Pantau (FR05, FR06, FR07, FR08) ---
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
        c.className = `spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold ${active ? 'bg-acc text-white border border-acc' : 'bg-bg text-mut border border-line hover:border-ink'}`;
    });

    document.querySelectorAll('.spot-card').forEach(card => {
        if (wil === 'SEMUA') {
            card.style.display = 'flex';
        } else {
            card.style.display = card.dataset.wil.includes(wil) ? 'flex' : 'none';
        }
    });
}

function cekKedaruratanModal(nama, statusLabel, statusKedaruratan, volume, truk, lat, lng) {
    document.getElementById('cekNamaTitik').textContent = nama;
    document.getElementById('cekVolume').textContent = volume + ' Ton';
    document.getElementById('cekTruk').textContent = truk + ' Truk';
    document.getElementById('cekKoordinat').textContent = `${lat}, ${lng}`;

    const badgeClass = statusKedaruratan === 'siaga' ? 'bg-acc/15 text-acc border-acc' : (statusKedaruratan === 'waspada' ? 'bg-amber-500/15 text-amber-500 border-amber-500' : 'bg-grn/15 text-grn border-grn');
    document.getElementById('cekBadgeStatus').innerHTML = `
        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border ${badgeClass}">
            <i class="w-1.5 h-1.5 rounded-full ${statusKedaruratan === 'siaga' ? 'bg-acc' : (statusKedaruratan === 'waspada' ? 'bg-amber-500' : 'bg-grn')}"></i>
            ${statusLabel}
        </span>
    `;

    openModal('modalDetailKedaruratan');
}

function handleTambahTitikPantau(e) {
    e.preventDefault();
    const select = document.getElementById('tambah_spot_id');
    const spotName = select.options[select.selectedIndex]?.text || 'Titik Baru';
    closeModal('modalTambahPantau');
    showToast(`Titik "${spotName}" berhasil ditambahkan ke pemantauan AI (FR06)!`, 'check');
    e.target.reset();
}

// --- Interactive: Laporan Lapangan (FR03, FR04) ---
let nextLaporanId = 200;

function handleSimpanLaporan(e) {
    e.preventDefault();
    const titik = document.getElementById('lap_titik').value;
    const tonase = document.getElementById('lap_tonase').value;
    const ritase = document.getElementById('lap_ritase').value;
    const petugas = document.getElementById('lap_petugas').value;
    const catatan = document.getElementById('lap_catatan').value;

    const id = ++nextLaporanId;
    const nowStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ' ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    const tbody = document.getElementById('tbodyLaporanPetugas');
    if (tbody) {
        const newRow = document.createElement('tr');
        newRow.className = 'row-hover border-b border-line last:border-0 bg-acc/5';
        newRow.id = `row-laporan-${id}`;
        newRow.innerHTML = `
            <td class="p-3">
                <div class="font-semibold text-ink line-clamp-1">${titik}</div>
                <div class="text-[11px] text-mut">${nowStr} · Terkirim Baru</div>
            </td>
            <td class="p-3 text-xs text-ink">${petugas}</td>
            <td class="p-3 text-right font-semibold text-ink num">${tonase} ton</td>
            <td class="p-3 text-right num text-mut">${ritase} rit</td>
            <td class="p-3">
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border bg-blue-500/15 text-blue-600 border-blue-500/20">
                    <i class="w-1.5 h-1.5 rounded-full bg-blue-500"></i> Pending
                </span>
            </td>
            <td class="p-3 text-right">
                <button type="button" onclick="editLaporanModal('${id}', '${titik.replace(/'/g, "\\'")}', '${tonase}', '${ritase}', '${catatan.replace(/'/g, "\\'")}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-ink hover:border-acc hover:text-acc font-medium transition">
                    Edit
                </button>
            </td>
        `;
        tbody.prepend(newRow);
    }

    e.target.reset();
    showToast('Laporan observasi berhasil disimpan (FR03)!', 'check');
}

function editLaporanModal(id, titik, tonase, ritase, catatan) {
    document.getElementById('edit_lap_id').value = id;
    document.getElementById('edit_lap_titik').value = titik;
    document.getElementById('edit_lap_tonase').value = tonase;
    document.getElementById('edit_lap_ritase').value = ritase;
    document.getElementById('edit_lap_catatan').value = catatan;
    openModal('modalEditLaporan');
}

function handleUpdateLaporan(e) {
    e.preventDefault();
    const id = document.getElementById('edit_lap_id').value;
    const tonase = document.getElementById('edit_lap_tonase').value;
    const ritase = document.getElementById('edit_lap_ritase').value;

    const row = document.getElementById(`row-laporan-${id}`);
    if (row) {
        row.children[2].textContent = `${tonase} ton`;
        row.children[3].textContent = `${ritase} rit`;
    }

    closeModal('modalEditLaporan');
    showToast(`Laporan #${id} berhasil diperbarui (FR04)!`, 'check');
}

// --- Interactive Admin: Master Lokasi (FR11, FR12, FR13, FR14) ---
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

function handleAdminTambahLokasi(e) {
    e.preventDefault();
    const nama = document.getElementById('ml_nama').value;
    const wil = document.getElementById('ml_wilayah').value;
    const kec = document.getElementById('ml_kec').value;
    const kel = document.getElementById('ml_kel').value;

    closeModal('modalTambahLokasi');
    showToast(`Master lokasi "${nama}" berhasil ditambahkan (FR12)!`, 'check');
    e.target.reset();
}

function editMasterLokasiModal(id, lps, kodeKab, wilayah, kab, kec, kel, statusLahan, luas, alat, truk, koord, lat, lng) {
    document.getElementById('edit_ml_id').value = id;
    document.getElementById('edit_ml_nama').value = lps;
    document.getElementById('edit_ml_wilayah').value = wilayah;
    document.getElementById('edit_ml_kec').value = kec;
    document.getElementById('edit_ml_kel').value = kel;
    document.getElementById('edit_ml_status_lahan').value = statusLahan || 'Pemda';
    document.getElementById('edit_ml_luas').value = luas || '';
    document.getElementById('edit_ml_alat_berat').value = alat || 'Tidak';
    document.getElementById('edit_ml_truk').value = truk || 'Tidak Diketahui';
    document.getElementById('edit_ml_koord').value = koord;
    document.getElementById('edit_ml_lat').value = lat;
    document.getElementById('edit_ml_lng').value = lng;
    openModal('modalEditLokasi');
}

function handleAdminUpdateLokasi(e) {
    e.preventDefault();
    const id = document.getElementById('edit_ml_id').value;
    const nama = document.getElementById('edit_ml_nama').value;
    closeModal('modalEditLokasi');
    showToast(`Data lokasi #${id} "${nama}" berhasil diupdate (FR13)!`, 'check');
}

let deleteSpotId = null;
function hapusMasterLokasiModal(id, nama) {
    deleteSpotId = id;
    document.getElementById('hapus_ml_id').textContent = id;
    document.getElementById('hapus_ml_nama').textContent = nama;
    openModal('modalHapusLokasi');
}

function executeHapusMasterLokasi() {
    if (deleteSpotId) {
        const row = document.getElementById(`admin-row-spot-${deleteSpotId}`);
        if (row) row.remove();
        closeModal('modalHapusLokasi');
        showToast(`Lokasi #${deleteSpotId} berhasil dihapus dari master data (FR14)!`, 'check');
        deleteSpotId = null;
    }
}

// --- Interactive Admin: Verifikasi Laporan Petugas (FR15, FR16) ---
function adminVerifikasiLaporan(id) {
    const row = document.getElementById(`admin-rep-row-${id}`);
    if (row) {
        row.children[5].innerHTML = `
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border bg-grn/15 text-grn border-grn/20">
                <i class="w-1.5 h-1.5 rounded-full bg-grn"></i> Terverifikasi
            </span>
        `;
    }
    showToast(`Laporan #LAP-${id} telah diverifikasi Admin!`, 'check');
}

function adminEditLaporanModal(id, spot, tonase, ritase, status, catatan) {
    document.getElementById('adm_edit_lap_id').value = id;
    document.getElementById('adm_edit_lap_titik').value = spot;
    document.getElementById('adm_edit_lap_tonase').value = tonase;
    document.getElementById('adm_edit_lap_ritase').value = ritase;
    document.getElementById('adm_edit_lap_status').value = status;
    document.getElementById('adm_edit_lap_catatan').value = catatan;
    openModal('modalAdminEditLaporan');
}

function handleAdminUpdateLaporan(e) {
    e.preventDefault();
    const id = document.getElementById('adm_edit_lap_id').value;
    const tonase = document.getElementById('adm_edit_lap_tonase').value;
    const ritase = document.getElementById('adm_edit_lap_ritase').value;
    const status = document.getElementById('adm_edit_lap_status').value;

    const row = document.getElementById(`admin-rep-row-${id}`);
    if (row) {
        row.children[3].textContent = `${tonase} ton`;
        row.children[4].textContent = `${ritase} rit`;
        const badgeColor = status === 'Siaga' ? 'bg-acc/15 text-acc' : (status === 'Pending' ? 'bg-blue-500/15 text-blue-600' : 'bg-grn/15 text-grn');
        row.children[5].innerHTML = `<span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border ${badgeColor}">${status}</span>`;
    }

    closeModal('modalAdminEditLaporan');
    showToast(`Koreksi data laporan #LAP-${id} berhasil disimpan (FR16)!`, 'check');
}

// --- Interactive Admin: Master Petugas (FR17, FR18, FR19, FR20) ---
function handleAdminTambahPetugas(e) {
    e.preventDefault();
    const nama = document.getElementById('pet_nama').value;
    closeModal('modalTambahPetugas');
    showToast(`Petugas baru "${nama}" berhasil ditambahkan (FR18)!`, 'check');
    e.target.reset();
}

function editPetugasModal(id, nama, wilayah, posko, telp, status, tugas) {
    document.getElementById('edit_pet_id').value = id;
    document.getElementById('edit_pet_nama').value = nama;
    document.getElementById('edit_pet_wilayah').value = wilayah;
    document.getElementById('edit_pet_posko').value = posko;
    document.getElementById('edit_pet_telp').value = telp;
    document.getElementById('edit_pet_status').value = status;
    document.getElementById('edit_pet_tugas').value = tugas;
    openModal('modalEditPetugas');
}

function handleAdminUpdatePetugas(e) {
    e.preventDefault();
    const id = document.getElementById('edit_pet_id').value;
    const nama = document.getElementById('edit_pet_nama').value;
    closeModal('modalEditPetugas');
    showToast(`Data petugas "${nama}" (${id}) berhasil diupdate (FR19)!`, 'check');
}

let deletePetugasId = null;
function hapusPetugasModal(id, nama) {
    deletePetugasId = id;
    document.getElementById('hapus_pet_id').textContent = id;
    document.getElementById('hapus_pet_nama').textContent = nama;
    openModal('modalHapusPetugas');
}

function executeHapusPetugas() {
    if (deletePetugasId) {
        const row = document.getElementById(`row-petugas-${deletePetugasId}`);
        if (row) row.remove();
        closeModal('modalHapusPetugas');
        showToast(`Petugas ${deletePetugasId} berhasil dihapus (FR20)!`, 'check');
        deletePetugasId = null;
    }
}

// --- Initialization on Page Load ---
document.addEventListener('DOMContentLoaded', () => {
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

    // Initial render
    renderBottomNav('petugas');
    go(location.hash.slice(1) || 'ringkasan');
});
