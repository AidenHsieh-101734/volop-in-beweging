(() => {
    const qs = (s) => document.querySelector(s);
    const qsa = (s) => Array.from(document.querySelectorAll(s));
    const weekList = qs('#week-stats');
    const weekSummary = qs('#week-summary');
    const weekPrev = qs('#week-prev');
    const weekNext = qs('#week-next');
    const weekSelect = qs('#week-select');
    const todayList = qs('#today-list');
    const todayDateLabel = qs('#today-date-label');
    const todayTitle = qs('#today-title');
    const sum = { kcal: qs('#sum-kcal'), protein: qs('#sum-protein'), carbs: qs('#sum-carbs'), fat: qs('#sum-fat') };
    const goal = { kcal: qs('#goal-kcal'), protein: qs('#goal-protein'), carbs: qs('#goal-carbs'), fat: qs('#goal-fat') };
    const pct = { kcal: qs('#pct-kcal'), protein: qs('#pct-protein'), carbs: qs('#pct-carbs'), fat: qs('#pct-fat') };
    const circles = { kcal: qs('#circle-kcal'), protein: qs('#circle-protein'), carbs: qs('#circle-carbs'), fat: qs('#circle-fat') };
    let weekOffset = 0;
    let selectedDate = '';
    const asUserId = Number(window.__coachUserId || 0) || 0;

    async function api(path) {
        const res = await fetch(`food_api.php${path}`, { credentials: 'same-origin' });
        if (!res.ok) throw new Error('Request failed');
        return res.json();
    }

    function isoWeekNumber(date) {
        const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
        const dayNum = d.getUTCDay() || 7;
        d.setUTCDate(d.getUTCDate() + 4 - dayNum);
        const yearStart = new Date(Date.UTC(d.getUTCFullYear(),0,1));
        return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    }

    function labelForDate(dateStr) {
        const t = new Date();
        const today = t.toISOString().slice(0,10);
        const y = new Date(t.getTime() - 24*60*60*1000);
        const yesterday = y.toISOString().slice(0,10);
        if (dateStr === today) return 'Vandaag';
        if (dateStr === yesterday) return 'Gisteren';
        return `${dateStr}`;
    }

    async function loadGoals() {
        try {
            const data = await api(`?action=get_goals&as_user_id=${encodeURIComponent(String(asUserId))}`);
            if (data && data.goals) {
                goal.kcal.textContent = data.goals.kcal;
                goal.protein.textContent = data.goals.protein;
                goal.carbs.textContent = data.goals.carbs;
                goal.fat.textContent = data.goals.fat;
            }
        } catch (e) {}
    }

    async function refreshToday() {
        try {
            const dateVal = selectedDate || (new Date()).toISOString().slice(0,10);
            const data = await api(`?action=today&date=${encodeURIComponent(dateVal)}&as_user_id=${encodeURIComponent(String(asUserId))}`);
            if (todayDateLabel) todayDateLabel.textContent = labelForDate(dateVal);
            if (todayTitle) todayTitle.textContent = labelForDate(dateVal);
            sum.kcal.textContent = Math.round(data.totals.kcal);
            sum.protein.textContent = (data.totals.protein).toFixed(1);
            sum.carbs.textContent = (data.totals.carbs).toFixed(1);
            sum.fat.textContent = (data.totals.fat).toFixed(1);
            goal.kcal.textContent = data.goals?.kcal ?? '-';
            goal.protein.textContent = data.goals?.protein ?? '-';
            goal.carbs.textContent = data.goals?.carbs ?? '-';
            goal.fat.textContent = data.goals?.fat ?? '-';
            const rawK = data.goals?.kcal ? (data.totals.kcal / data.goals.kcal) * 100 : 0;
            const rawP = data.goals?.protein ? (data.totals.protein / data.goals.protein) * 100 : 0;
            const rawC = data.goals?.carbs ? (data.totals.carbs / data.goals.carbs) * 100 : 0;
            const rawF = data.goals?.fat ? (data.totals.fat / data.goals.fat) * 100 : 0;
            pct.kcal && (pct.kcal.textContent = `${Math.round(rawK)}%`);
            pct.protein && (pct.protein.textContent = `${Math.round(rawP)}%`);
            pct.carbs && (pct.carbs.textContent = `${Math.round(rawC)}%`);
            pct.fat && (pct.fat.textContent = `${Math.round(rawF)}%`);
            const circ = 408.4;
            if (circles.kcal) { circles.kcal.style.strokeDasharray = String(circ); circles.kcal.style.strokeDashoffset = String(circ * (1 - Math.min(100, rawK) / 100)); }
            if (circles.protein) { circles.protein.style.strokeDasharray = String(circ); circles.protein.style.strokeDashoffset = String(circ * (1 - Math.min(100, rawP) / 100)); }
            if (circles.carbs) { circles.carbs.style.strokeDasharray = String(circ); circles.carbs.style.strokeDashoffset = String(circ * (1 - Math.min(100, rawC) / 100)); }
            if (circles.fat) { circles.fat.style.strokeDasharray = String(circ); circles.fat.style.strokeDashoffset = String(circ * (1 - Math.min(100, rawF) / 100)); }
            todayList.innerHTML = '';
            for (const it of data.items) {
                const li = document.createElement('li');
                li.className = 'item';
                li.innerHTML = `<div class="grid cols-2" style="align-items:center"><div><strong>${it.food_name}</strong> <span class="small">• ${it.grams} g</span></div><div style="justify-self:end" class="small">${it.kcal} kcal</div></div>`;
                todayList.appendChild(li);
            }
        } catch (e) {}
    }

    async function refreshWeek() {
        try {
            const data = await api(`?action=week_stats&offset=${encodeURIComponent(String(weekOffset))}&as_user_id=${encodeURIComponent(String(asUserId))}`);
            if (weekSummary) {
                const end = new Date();
                end.setDate(end.getDate() + weekOffset * 7);
                const wk = isoWeekNumber(end);
                const wkLabel = weekOffset === 0 ? `Week ${wk} (huidig)` : `Week ${wk}`;
                weekSummary.textContent = `${wkLabel} — Doel gehaald: ${data.summary.metDays}/${data.summary.totalDays} dagen (${data.summary.percentMet}%)`;
            }
            if (weekList) {
                weekList.innerHTML = '';
                const days = Array.isArray(data.days) ? data.days.slice().sort((a,b) => String(b.date).localeCompare(String(a.date))) : [];
                for (const d of days) {
                    const li = document.createElement('li');
                    li.className = 'item clickable';
                    li.innerHTML = `<div class="grid" style="grid-template-columns: 1fr auto; gap:8px"><div><strong>${labelForDate(d.date)}</strong><div class="small">${d.kcal} kcal • E:${d.protein.toFixed(0)}g</div></div><div style="justify-self:end" class="small">${d.met ? '✔️ Doel' : d.pctOfKcal+'%'} </div></div>`;
                    li.addEventListener('click', async () => {
                        selectedDate = d.date;
                        qsa('#week-stats li.item.clickable').forEach(x => x.classList.remove('selected'));
                        li.classList.add('selected');
                        await refreshToday();
                    });
                    weekList.appendChild(li);
                }
            }
        } catch (e) {}
    }

    function populateWeekSelect() {
        if (!weekSelect) return;
        weekSelect.innerHTML = '';
        const today = new Date();
        const currentWeek = isoWeekNumber(today);
        for (let off = 0; off >= -12; off--) {
            const end = new Date();
            end.setDate(end.getDate() + off * 7);
            const wk = isoWeekNumber(end);
            const opt = document.createElement('option');
            opt.value = String(off);
            opt.textContent = off === 0 ? `Week ${wk} (huidig)` : `Week ${wk}`;
            if (off === weekOffset) opt.selected = true;
            weekSelect.appendChild(opt);
        }
    }

    weekPrev?.addEventListener('click', async () => {
        weekOffset = Math.max(-12, weekOffset - 1);
        populateWeekSelect();
        if (weekSelect) weekSelect.value = String(weekOffset);
        await refreshWeek();
    });

    weekNext?.addEventListener('click', async () => {
        weekOffset = Math.min(0, weekOffset + 1);
        populateWeekSelect();
        if (weekSelect) weekSelect.value = String(weekOffset);
        await refreshWeek();
    });

    weekSelect?.addEventListener('change', async () => {
        weekOffset = parseInt(weekSelect.value || '0', 10) || 0;
        await refreshWeek();
    });

    (async function init() {
        const circ = 408.4;
        if (circles.kcal) { circles.kcal.style.strokeDasharray = String(circ); circles.kcal.style.strokeDashoffset = String(circ); }
        if (circles.protein) { circles.protein.style.strokeDasharray = String(circ); circles.protein.style.strokeDashoffset = String(circ); }
        if (circles.carbs) { circles.carbs.style.strokeDasharray = String(circ); circles.carbs.style.strokeDashoffset = String(circ); }
        if (circles.fat) { circles.fat.style.strokeDasharray = String(circ); circles.fat.style.strokeDashoffset = String(circ); }
        populateWeekSelect();
        await loadGoals();
        await refreshWeek();
        await refreshToday();
    })();
})();

