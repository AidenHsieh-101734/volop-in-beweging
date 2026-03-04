(() => {
	const qs = (s) => document.querySelector(s);
	const qsa = (s) => Array.from(document.querySelectorAll(s));

	const searchInput = qs('#food-search');
	const resultsEl = qs('#search-results');
	const dateEl = qs('#log-date');
	const toggleCustomFormBtn = qs('#toggle-custom-form');
	const cfModal = qs('#custom-food-modal');
	const cfForm = qs('#custom-food-form');
	const cfClose = qs('#cf-close');
	const cfName = qs('#cf-name');
	const cfBrand = qs('#cf-brand');
	const cfKcal = qs('#cf-kcal');
	const cfProtein = qs('#cf-protein');
	const cfCarbs = qs('#cf-carbs');
	const cfFat = qs('#cf-fat');
	const cfSave = qs('#cf-save');

	const sum = {
		kcal: qs('#sum-kcal'), protein: qs('#sum-protein'), carbs: qs('#sum-carbs'), fat: qs('#sum-fat')
	};
	const goal = {
		kcal: qs('#goal-kcal'), protein: qs('#goal-protein'), carbs: qs('#goal-carbs'), fat: qs('#goal-fat')
	};
	const bars = {
		kcal: qs('#bar-kcal'), protein: qs('#bar-protein'), carbs: qs('#bar-carbs'), fat: qs('#bar-fat')
	};
	const pct = {
		kcal: qs('#pct-kcal'), protein: qs('#pct-protein'), carbs: qs('#pct-carbs'), fat: qs('#pct-fat')
	};
	const circles = {
		kcal: qs('#circle-kcal'), protein: qs('#circle-protein'), carbs: qs('#circle-carbs'), fat: qs('#circle-fat')
	};
	const todayList = qs('#today-list');
	const mobileTabs = Array.from(document.querySelectorAll('#ft-mobile-tabs .mobile-tab'));

	const calcBtn = qs('#calc-btn');
	const genderEl = qs('#gender');
	const ageEl = qs('#age');
	const heightEl = qs('#height');
	const weightEl = qs('#weight');
	const activityEl = qs('#activity');
	const goalSel = qs('#goal');
	const proteinPerKgEl = qs('#protein-per-kg');
	const fatPercentEl = qs('#fat-percent');
	const outKcal = qs('#out-kcal');
	const outProtein = qs('#out-protein');
	const outCarbs = qs('#out-carbs');
	const outFat = qs('#out-fat');
	const calcBody = qs('#calc-body');
	const calcToggle = qs('#calc-toggle');

	const weekList = qs('#week-stats');
	const weekSummary = qs('#week-summary');
	const todayDateLabel = qs('#today-date-label');
	const todayTitle = qs('#today-title');
	const todayAddedTitle = qs('#today-added-title');
	const weekChart = qs('#week-chart');
	const weekToggleList = qs('#week-toggle-list');
	const weekToggleChart = qs('#week-toggle-chart');
	const weekPrev = qs('#week-prev');
	const weekNext = qs('#week-next');
	const weekSelect = qs('#week-select');
	let weekOffset = 0;
	let lastWeekDays = [];
	let selectedDate = '';
	const coachSelIdEl = qs('#coach-selected-user-id');
	const coachSelNameEl = qs('#coach-selected-user-name');
	const selfActions = qs('#self-actions');
	const coachModeOn = qs('#coach-mode-on');
	const coachModeOff = qs('#coach-mode-off');
	const coachModeLabel = qs('#coach-mode-label');
	const coachOverview = qs('#coach-overview');
	const coachOverviewList = qs('#coach-overview-list');
	const coachOverviewSearch = qs('#coach-overview-search');
	const coachOverviewCount = qs('#coach-overview-count');
	const coachSelectedName = qs('#coach-selected-name');

	const coachClearSelBtn = qs('#coach-clear-selection');

	function updateSelectedLabel() {
		if (!coachSelectedName) return;
		const uid = getCoachUserId();
		const data = Array.isArray(window.__coachOverview) ? window.__coachOverview : [];
		const row = data.find((c) => Number(c.id) === Number(uid));
		coachSelectedName.textContent = row ? String(row.name || '—') : '—';
		if (coachClearSelBtn) {
			coachClearSelBtn.style.display = (uid > 0) ? 'inline-block' : 'none';
		}
	}

	if (coachClearSelBtn) {
		coachClearSelBtn.addEventListener('click', async () => {
			if (coachSelIdEl) coachSelIdEl.value = '0';
			window.__coachSelectedUserId = 0;
			localStorage.setItem('ftMode', 'normal'); // Switch to normal view of own tracker
			updateSelectedLabel();
			updateCoachModeUI();
			await refreshAllSelected();
		});
	}

	async function refreshAllSelected() {
		try { await loadGoals(); } catch (_) { }
		try { await refreshToday(); } catch (_) { }
		try { await refreshWeek(); } catch (_) { }
	}

	function debounce(fn, ms) {
		let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
	}

	function isSmall() { return window.matchMedia('(max-width:760px)').matches; }

	function setActiveTab(key) {
		localStorage.setItem('ftTab', key);
		for (const btn of mobileTabs) {
			const tgt = btn.dataset.target;
			if (tgt === key) { btn.classList.add('active'); } else { btn.classList.remove('active'); }
		}
		const ids = ['today-card', 'today-added-card', 'week-card', 'search-card', 'calc-card'];
		for (const id of ids) {
			const el = document.getElementById(id);
			if (!el) continue;
			if (isSmall()) {
				el.style.display = (id === key) ? '' : 'none';
			} else {
				el.style.display = '';
			}
		}
		if (key === 'week-card' && weekChart && weekChart.style.display !== 'none') {
			renderWeekChart(lastWeekDays || []);
		}
	}

	mobileTabs.forEach((btn) => {
		btn.addEventListener('click', () => setActiveTab(btn.dataset.target));
	});

	function getCoachUserId() {
		if (coachSelIdEl) {
			const v = parseInt(coachSelIdEl.value || '0', 10);
			return isNaN(v) ? 0 : v;
		}
		const w = typeof window.__coachSelectedUserId === 'number' ? window.__coachSelectedUserId : 0;
		return isNaN(w) ? 0 : w;
	}
	function asUserParam() {
		const uid = getCoachUserId();
		return uid ? `&as_user_id=${uid}` : '';
	}
	function blockIfViewingOther() {
		return getCoachUserId() > 0;
	}

	function updateCoachModeUI() {
		const mode = localStorage.getItem('ftMode') || 'normal';
		const coachActive = (mode === 'coach');
		if (coachModeLabel) coachModeLabel.textContent = coachActive ? 'Coach' : 'Normaal';

		const isCoach = !!(typeof window.__isCoach !== 'undefined' && window.__isCoach);

		if (isCoach) {
			if (selfActions) selfActions.style.display = coachActive ? 'none' : 'block';
			if (coachOverview) coachOverview.style.display = coachActive ? 'block' : 'none';
		} else {
			if (selfActions) selfActions.style.display = 'block';
			if (coachOverview) coachOverview.style.display = 'none';
		}
	}

	function renderCoachOverview() {
		if (!coachOverviewList) return;
		const term = (coachOverviewSearch?.value || '').toLowerCase().trim();
		const data = Array.isArray(window.__coachOverview) ? window.__coachOverview : [];
		const filtered = term ? data.filter((c) => String(c.name || '').toLowerCase().includes(term)) : data;
		if (coachOverviewCount) coachOverviewCount.textContent = `${filtered.length} gebruikers`;
		coachOverviewList.innerHTML = '';
		if (!filtered.length) { coachOverviewList.innerHTML = '<li class="item small">Geen gebruikers gevonden.</li>'; return; }
		for (const c of filtered) {
			const li = document.createElement('li');
			li.className = 'item clickable';
			li.dataset.id = String(c.id);
			li.dataset.name = String(c.name);
			li.innerHTML = `<div class="grid" style="grid-template-columns: 1fr auto; gap:8px; align-items:center;">
				<div>
					<strong>${c.name}</strong>
					<div class="small" style="margin-top:4px">
						<span><strong style="color:#f59e0b">Kcal</strong>: ${c.kcal_today}${c.goal_kcal ? ' / ' + c.goal_kcal : ''}${c.goal_kcal ? ' (' + c.pct_kcal + '%)' : ''}</span>
						•
						<span><strong style="color:#22c55e">Eiwit</strong>: ${c.protein_today}g${c.goal_protein ? ' / ' + c.goal_protein + 'g' : ''}${c.goal_protein ? ' (' + c.pct_protein + '%)' : ''}</span>
					</div>
				</div>
				<div class="small" style="justify-self:end">Details</div>
			</div>`;
			if (typeof window.__coachSelectedUserId === 'number' && window.__coachSelectedUserId === c.id) {
				li.classList.add('selected');
			}
			coachOverviewList.appendChild(li);
		}
		updateSelectedLabel();
	}


	coachOverviewList?.addEventListener('click', async (e) => {
		const li = e.target.closest('li.item.clickable');
		if (!li) return;
		const uid = parseInt(li.dataset.id || '0', 10);
		const name = String(li.dataset.name || '');
		if (coachSelIdEl) coachSelIdEl.value = String(uid);
		else window.__coachSelectedUserId = uid;
		if (coachSelectedName) coachSelectedName.textContent = name || '—';
		Array.from(coachOverviewList.querySelectorAll('li.item.clickable')).forEach(x => x.classList.remove('selected'));
		li.classList.add('selected');
		localStorage.setItem('ftMode', 'coach');
		renderCoachOverview();
		updateCoachModeUI();
		await refreshAllSelected();
	});

	coachModeOff?.addEventListener('click', async () => {
		localStorage.setItem('ftMode', 'normal');
		updateCoachModeUI();
		await refreshAllSelected();
	});

	coachModeOn?.addEventListener('click', () => {
		localStorage.setItem('ftMode', 'coach');
		updateCoachModeUI();
		renderCoachOverview();
		coachOverviewSearch?.focus();
	});


	async function api(path, opts = {}) {
		const res = await fetch(`food_api.php${path}`, {
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json' },
			...opts
		});
		if (!res.ok) {
			let errData;
			try { errData = await res.json(); } catch (e) { errData = { error: res.statusText }; }
			console.error('API Error:', errData);
			throw new Error(errData.msg || errData.error || 'Request failed');
		}
		return res.json();
	}

	function renderResults(items) {
		resultsEl.innerHTML = '';
		if (!items.length) {
			resultsEl.innerHTML = '<li class="item small">Geen resultaten.</li>';
			return;
		}
		for (const it of items) {
			const li = document.createElement('li');
			li.className = 'item';
			li.innerHTML = `
				<div class="grid cols-3" style="align-items:center;gap:8px;">
					<div>
						<strong>${it.name}</strong>
						<div class="small">${it.brand ? it.brand + ' • ' : ''}${it.kcal_per_100g} kcal / 100g • E:${it.protein_per_100g}g K:${it.carbs_per_100g}g V:${it.fat_per_100g}g ${it.source ? '• ' + it.source : ''}</div>
					</div>
					<div>
						<label class="small">Gram</label>
						<input type="number" min="1" value="100" style="width:100%" />
					</div>
					<div style="justify-self:end">
						<button class="btn add-btn" data-id="${it.id ?? ''}" data-source="${it.source ?? 'local'}" data-name="${encodeURIComponent(it.name)}" data-kcal="${it.kcal_per_100g}" data-protein="${it.protein_per_100g}" data-carbs="${it.carbs_per_100g}" data-fat="${it.fat_per_100g}">Toevoegen</button>
					</div>
				</div>
			`;
			resultsEl.appendChild(li);
		}
	}

	const doSearch = debounce(async () => {
		const q = (searchInput.value || '').trim();
		if (!q) { resultsEl.innerHTML = ''; return; }
		try {
			const data = await api(`?action=search&q=${encodeURIComponent(q)}`);
			renderResults(data.items || []);
		} catch (e) {
			resultsEl.innerHTML = '<li class="item small">Fout bij zoeken.</li>';
		}
	}, 250);

	resultsEl.addEventListener('click', async (e) => {
		const btn = e.target.closest('.add-btn');
		if (!btn) return;
		const li = btn.closest('li');
		const gramsInput = li.querySelector('input[type="number"]');
		const grams = Math.max(1, parseInt(gramsInput.value || '100', 10));
		btn.disabled = true;
		try {
			if (blockIfViewingOther()) {
				return;
			}
			const source = btn.dataset.source || 'local';
			if (source === 'local' || source === 'user') {
				const idVal = parseInt(btn.dataset.id || '0', 10);
				await api('', { method: 'POST', body: JSON.stringify({ action: 'add_log', food_source: source, food_id: idVal, grams, log_date: dateEl.value }) });
			} else {
				const name = decodeURIComponent(btn.dataset.name || 'Product');
				const kcal = parseInt(btn.dataset.kcal || '0', 10);
				const protein = parseFloat(btn.dataset.protein || '0');
				const carbs = parseFloat(btn.dataset.carbs || '0');
				const fat = parseFloat(btn.dataset.fat || '0');
				await api('', { method: 'POST', body: JSON.stringify({ action: 'add_log', food_source: 'api', grams, log_date: dateEl.value, food: { name, kcal_per_100g: kcal, protein_per_100g: protein, carbs_per_100g: carbs, fat_per_100g: fat } }) });
			}
			await refreshToday();
			await refreshWeek();
		} catch (err) {
			btn.disabled = false;
		} finally {
			btn.disabled = false;
		}
	});

	toggleCustomFormBtn?.addEventListener('click', () => {
		if (!cfModal) return;
		const shown = cfModal.classList.contains('show');
		if (shown) {
			cfModal.classList.remove('show');
			cfModal.style.display = 'none';
			document.body.classList.remove('overlay-open');
		} else {
			cfModal.classList.add('show');
			cfModal.style.display = '';
			document.body.classList.add('overlay-open');
		}
	});

	cfClose?.addEventListener('click', () => {
		if (cfModal) { cfModal.classList.remove('show'); cfModal.style.display = 'none'; }
		document.body.classList.remove('overlay-open');
	});

	cfModal?.addEventListener('click', (e) => {
		if (e.target === cfModal) { cfModal.classList.remove('show'); cfModal.style.display = 'none'; document.body.classList.remove('overlay-open'); }
	});

	const cfGrams = qs('#cf-grams');

	cfSave?.addEventListener('click', async () => {
		const name = (cfName?.value || '').trim();
		const brand = (cfBrand?.value || '').trim();
		const kcal = parseInt(cfKcal?.value || '0', 10);
		const protein = parseFloat(cfProtein?.value || '0');
		const carbs = parseFloat(cfCarbs?.value || '0');
		const fat = parseFloat(cfFat?.value || '0');
		const grams = parseInt(cfGrams?.value || '100', 10);

		if (!name) return;
		cfSave.disabled = true;
		try {
			const res = await api('', { method: 'POST', body: JSON.stringify({ action: 'add_custom_food', name, brand, kcal_per_100g: kcal, protein_per_100g: protein, carbs_per_100g: carbs, fat_per_100g: fat }) });

			if (res && res.ok && res.id) {
				if (!blockIfViewingOther()) {
					await api('', {
						method: 'POST',
						body: JSON.stringify({
							action: 'add_user_food_log',
							food_id: res.id,
							grams: grams,
							log_date: dateEl.value
						})
					});
				}
			}

			if (cfModal) { cfModal.classList.remove('show'); cfModal.style.display = 'none'; document.body.classList.remove('overlay-open'); }
			if (searchInput?.value) { await doSearch(); }
			cfName.value = ''; cfBrand.value = ''; cfKcal.value = '0'; cfProtein.value = '0'; cfCarbs.value = '0'; cfFat.value = '0';
			if (cfGrams) cfGrams.value = '100';

			await refreshToday();
			await refreshWeek();

		} catch (e) {
			console.error('Custom food save failed:', e);
		} finally {
			cfSave.disabled = false;
		}
	});

	async function refreshToday() {
		try {
			const dateVal = (dateEl && dateEl.value) ? dateEl.value : (new Date()).toISOString().slice(0, 10);
			const data = await api(`?action=today&date=${encodeURIComponent(dateVal)}${asUserParam()}`);
			if (todayDateLabel) todayDateLabel.textContent = labelForDate(dateVal);
			if (todayTitle) todayTitle.textContent = labelForDate(dateVal);
			if (todayAddedTitle) todayAddedTitle.textContent = addedTitleForDate(dateVal);
			sum.kcal.textContent = Math.round(data.totals.kcal);
			sum.protein.textContent = (data.totals.protein).toFixed(1);
			sum.carbs.textContent = (data.totals.carbs).toFixed(1);
			sum.fat.textContent = (data.totals.fat).toFixed(1);

			goal.kcal.textContent = data.goals?.kcal ?? '-';
			goal.protein.textContent = data.goals?.protein ?? '-';
			goal.carbs.textContent = data.goals?.carbs ?? '-';
			goal.fat.textContent = data.goals?.fat ?? '-';

			const rawK = (data.goals?.kcal > 0) ? (data.totals.kcal / data.goals.kcal) * 100 : 0;
			const rawP = (data.goals?.protein > 0) ? (data.totals.protein / data.goals.protein) * 100 : 0;
			const rawC = (data.goals?.carbs > 0) ? (data.totals.carbs / data.goals.carbs) * 100 : 0;
			const rawF = (data.goals?.fat > 0) ? (data.totals.fat / data.goals.fat) * 100 : 0;
			const drawK = Math.min(100, Math.max(0, rawK || 0));
			const drawP = Math.min(100, Math.max(0, rawP || 0));
			const drawC = Math.min(100, Math.max(0, rawC || 0));
			const drawF = Math.min(100, Math.max(0, rawF || 0));
			if (bars.kcal) {
				bars.kcal.style.width = `${drawK}%`;
				bars.protein.style.width = `${drawP}%`;
				bars.carbs.style.width = `${drawC}%`;
				bars.fat.style.width = `${drawF}%`;
			}

			pct.kcal && (pct.kcal.textContent = `${Math.round(rawK)}%`);
			pct.protein && (pct.protein.textContent = `${Math.round(rawP)}%`);
			pct.carbs && (pct.carbs.textContent = `${Math.round(rawC)}%`);
			pct.fat && (pct.fat.textContent = `${Math.round(rawF)}%`);

			const circ = 408.4;
			if (circles.kcal) { circles.kcal.style.strokeDasharray = String(circ); circles.kcal.style.strokeDashoffset = String(circ * (1 - drawK / 100)); }
			if (circles.protein) { circles.protein.style.strokeDasharray = String(circ); circles.protein.style.strokeDashoffset = String(circ * (1 - drawP / 100)); }
			if (circles.carbs) { circles.carbs.style.strokeDasharray = String(circ); circles.carbs.style.strokeDashoffset = String(circ * (1 - drawC / 100)); }
			if (circles.fat) { circles.fat.style.strokeDasharray = String(circ); circles.fat.style.strokeDashoffset = String(circ * (1 - drawF / 100)); }

			todayList.innerHTML = '';
			for (const it of data.items) {
				const li = document.createElement('li');
				li.className = 'item';
				li.title = `${Math.round(it.kcal)} kcal\nEiwit: ${it.protein}g\nKoolh: ${it.carbs}g\nVet: ${it.fat}g`;
				const canEdit = !blockIfViewingOther();
				li.innerHTML = `<div class="grid cols-2" style="align-items:center">
                    <div>
                        <strong>${it.food_name}</strong> 
                        <div class="small">${it.grams} g • ${Math.round(it.kcal)} kcal</div>
                    </div>
                    <div style="justify-self:end;display:flex;gap:8px;align-items:center">
                        ${canEdit ? `<button class="btn danger del-entry" data-id="${it.id}">Verwijderen</button>` : ''}
                    </div>
                </div>`;
				todayList.appendChild(li);
			}
		} catch (e) {
			console.error('refreshToday failed:', e);
		}
	}

	async function refreshWeek() {
		try {
			const data = await api(`?action=week_stats&offset=${encodeURIComponent(String(weekOffset))}${asUserParam()}`);
			if (weekSummary) {
				const end = new Date();
				end.setDate(end.getDate() + weekOffset * 7);
				const wk = isoWeekNumber(end);
				const wkLabel = weekOffset === 0 ? `Week ${wk} (huidig)` : `Week ${wk}`;
				weekSummary.textContent = `${wkLabel} — Doel gehaald: ${data.summary.metDays}/${data.summary.totalDays} dagen (${data.summary.percentMet}%)`;
			}
			if (weekList) {
				weekList.innerHTML = '';
				const days = Array.isArray(data.days) ? data.days.slice().sort((a, b) => String(b.date).localeCompare(String(a.date))) : [];
				for (const d of days) {
					const li = document.createElement('li');
					li.className = 'item clickable';
					li.innerHTML = `<div class="grid" style="grid-template-columns: 1fr auto; gap:8px"><div><strong>${labelForDate(d.date)}</strong><div class="small">${d.kcal} kcal • E:${d.protein.toFixed(0)}g</div></div><div style="justify-self:end" class="small">${d.met ? '✔️ Doel' : d.pctOfKcal + '%'} </div></div>`;
					li.addEventListener('click', async () => {
						selectedDate = d.date;
						qsa('#week-stats li.item.clickable').forEach(x => x.classList.remove('selected'));
						li.classList.add('selected');
						if (dateEl) dateEl.value = d.date;
						if (todayDateLabel) todayDateLabel.textContent = labelForDate(d.date);
						if (todayTitle) todayTitle.textContent = labelForDate(d.date);
						if (todayAddedTitle) todayAddedTitle.textContent = addedTitleForDate(d.date);
						await refreshToday();
					});
					if (selectedDate && d.date === selectedDate) {
						li.classList.add('selected');
					}
					weekList.appendChild(li);
				}
			}
			if (weekChart) {
				lastWeekDays = data.days || [];
				renderWeekChart(lastWeekDays);
			}
		} catch (e) { }
	}

	function renderWeekChart(days) {
		if (!weekChart) return;
		weekChart.innerHTML = '';
		const sorted = days.slice().sort((a, b) => String(a.date).localeCompare(String(b.date)));
		const macroKcal = sorted.map(d => ({
			date: d.date,
			kcal: d.kcal || 0,
			pK: (d.protein || 0) * 4,
			cK: (d.carbs || 0) * 4,
			fK: (d.fat || 0) * 9,
		}));
		const maxTotal = Math.max(1, ...macroKcal.map(x => Math.max(x.kcal, x.pK + x.cK + x.fK)));
		const width = Math.max(320, weekChart.clientWidth || 720);
		const height = Math.max(200, Math.round(width * 0.33));
		const margin = 32;
		const plotW = width - margin * 2;
		const plotH = height - margin * 2;
		const barCount = macroKcal.length;
		const barGap = 8;
		const barW = Math.max(10, Math.floor((plotW - (barGap * (barCount - 1))) / barCount));
		const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
		svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
		const xAxis = document.createElementNS('http://www.w3.org/2000/svg', 'line');
		xAxis.setAttribute('x1', String(margin));
		xAxis.setAttribute('y1', String(height - margin));
		xAxis.setAttribute('x2', String(width - margin));
		xAxis.setAttribute('y2', String(height - margin));
		xAxis.setAttribute('class', 'chart-axis');
		svg.appendChild(xAxis);
		const yAxis = document.createElementNS('http://www.w3.org/2000/svg', 'line');
		yAxis.setAttribute('x1', String(margin));
		yAxis.setAttribute('y1', String(margin));
		yAxis.setAttribute('x2', String(margin));
		yAxis.setAttribute('y2', String(height - margin));
		yAxis.setAttribute('class', 'chart-axis');
		svg.appendChild(yAxis);
		const tickStep = 500;
		for (let v = 0; v <= maxTotal; v += tickStep) {
			const y = height - margin - (v / maxTotal) * plotH;
			const tick = document.createElementNS('http://www.w3.org/2000/svg', 'line');
			tick.setAttribute('x1', String(margin));
			tick.setAttribute('y1', String(y));
			tick.setAttribute('x2', String(width - margin));
			tick.setAttribute('y2', String(y));
			tick.setAttribute('class', 'chart-axis');
			tick.setAttribute('opacity', '0.2');
			svg.appendChild(tick);
			const label = document.createElementNS('http://www.w3.org/2000/svg', 'text');
			label.setAttribute('x', String(margin - 6));
			label.setAttribute('y', String(y - 2));
			label.setAttribute('text-anchor', 'end');
			label.setAttribute('class', 'chart-label');
			label.textContent = String(v);
			svg.appendChild(label);
		}
		macroKcal.forEach((x, i) => {
			const xPos = margin + i * (barW + barGap);
			const totalStack = Math.min(maxTotal, x.pK + x.cK + x.fK);
			const hStack = (totalStack / maxTotal) * plotH;
			const yStackTop = height - margin - hStack;
			const segs = [
				{ h: (x.pK / maxTotal) * plotH, cls: 'protein' },
				{ h: (x.cK / maxTotal) * plotH, cls: 'carbs' },
				{ h: (x.fK / maxTotal) * plotH, cls: 'fat' },
			];
			let yCursor = height - margin;
			let lastRect = null;
			for (const s of segs) {
				const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
				rect.setAttribute('x', String(xPos));
				rect.setAttribute('width', String(barW));
				rect.setAttribute('y', String(yCursor - s.h));
				rect.setAttribute('height', String(s.h));
				rect.setAttribute('class', `chart-bar chart-seg ${s.cls}`);
				svg.appendChild(rect);
				yCursor -= s.h;
				lastRect = rect;
			}
			const lbl = document.createElementNS('http://www.w3.org/2000/svg', 'text');
			lbl.setAttribute('x', String(xPos + barW / 2));
			lbl.setAttribute('y', String(height - margin + 14));
			lbl.setAttribute('text-anchor', 'middle');
			lbl.setAttribute('class', 'chart-label');
			lbl.textContent = labelForDate(x.date);
			svg.appendChild(lbl);
			const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
			title.textContent = `${x.date}: ${Math.round(x.kcal)} kcal (P:${Math.round(x.pK)} C:${Math.round(x.cK)} F:${Math.round(x.fK)})`;
			if (lastRect) lastRect.appendChild(title);
		});
		weekChart.appendChild(svg);
	}

	async function loadGoals() {
		try {
			const data = await api(`?action=get_goals${asUserParam()}`);
			if (data && data.goals) {
				goal.kcal.textContent = data.goals.kcal;
				goal.protein.textContent = data.goals.protein;
				goal.carbs.textContent = data.goals.carbs;
				goal.fat.textContent = data.goals.fat;
				outKcal.textContent = data.goals.kcal;
				outProtein.textContent = data.goals.protein;
				outCarbs.textContent = data.goals.carbs;
				outFat.textContent = data.goals.fat;
			}
		} catch (e) { }
	}

	function computeGoals() {
		const gender = genderEl.value;
		const age = parseInt(ageEl.value || '0', 10);
		const height = parseInt(heightEl.value || '0', 10);
		const weight = parseFloat(weightEl.value || '0');
		const activity = parseFloat(activityEl.value || '1.2');
		const proteinPerKg = parseFloat(proteinPerKgEl.value || '2.0');
		const fatPct = Math.max(10, Math.min(60, parseFloat(fatPercentEl.value || '25')));
		if (!age || !height || !weight) return null;
		const bmr = (gender === 'm') ? (10 * weight + 6.25 * height - 5 * age + 5) : (10 * weight + 6.25 * height - 5 * age - 161);
		let tdee = bmr * activity;
		switch (goalSel.value) {
			case 'cut': tdee *= 0.8; break;
			case 'bulk': tdee *= 1.1; break;
			default: break;
		}
		const targetProtein = Math.round(proteinPerKg * weight);
		const kcalFromProtein = targetProtein * 4;
		const targetFat = Math.round((fatPct / 100) * tdee / 9);
		const kcalFromFat = targetFat * 9;
		const remainingKcal = Math.max(0, tdee - kcalFromProtein - kcalFromFat);
		const targetCarbs = Math.round(remainingKcal / 4);
		return {
			kcal: Math.round(tdee),
			protein: targetProtein,
			carbs: targetCarbs,
			fat: targetFat
		};
	}

	calcBtn?.addEventListener('click', async () => {
		const goals = computeGoals();
		if (!goals) return;
		outKcal.textContent = goals.kcal;
		outProtein.textContent = goals.protein;
		outCarbs.textContent = goals.carbs;
		outFat.textContent = goals.fat;
		try {
			await api('', { method: 'POST', body: JSON.stringify({ action: 'save_goals', goals }) });
			await refreshToday();
		} catch (e) { }
	});

	searchInput?.addEventListener('input', doSearch);
	dateEl?.addEventListener('change', refreshToday);
	todayList?.addEventListener('click', async (e) => {
		const btn = e.target.closest('.del-entry');
		if (!btn) return;
		if (blockIfViewingOther()) { return; }
		btn.disabled = true;
		try {
			await api('', { method: 'POST', body: JSON.stringify({ action: 'delete_entry', entry_id: parseInt(btn.dataset.id, 10) }) });
			await refreshToday();
			await refreshWeek();
		} catch (err) {
			btn.disabled = false;
		} finally {
			btn.disabled = false;
		}
	});

	calcToggle?.addEventListener('click', () => {
		const expanded = calcToggle.getAttribute('aria-expanded') === 'true';
		if (expanded) {
			calcBody.style.display = 'none';
			calcToggle.textContent = 'Uitklappen';
			calcToggle.setAttribute('aria-expanded', 'false');
		} else {
			calcBody.style.display = '';
			calcToggle.textContent = 'Inklappen';
			calcToggle.setAttribute('aria-expanded', 'true');
		}
	});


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

	window.addEventListener('resize', debounce(() => {
		if (isSmall()) {
			const key = localStorage.getItem('ftTab') || 'today-card';
			setActiveTab(key);
		} else {
			setActiveTab('today-card');
		}
	}, 150));

	function isoWeekNumber(date) {
		const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
		const dayNum = d.getUTCDay() || 7;
		d.setUTCDate(d.getUTCDate() + 4 - dayNum);
		const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
		return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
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

	weekSelect?.addEventListener('change', async () => {
		weekOffset = parseInt(weekSelect.value || '0', 10) || 0;
		await refreshWeek();
	});

	(async function init() {
		const initialUid = coachSelIdEl ? parseInt(coachSelIdEl.value || '0', 10) : (typeof window.__coachSelectedUserId === 'number' ? window.__coachSelectedUserId : 0);
		if (initialUid > 0) {
			window.__coachSelectedUserId = initialUid;
		}

		let savedMode = localStorage.getItem('ftMode');
		if (!savedMode) {
			savedMode = (initialUid > 0) ? 'coach' : 'normal';
			localStorage.setItem('ftMode', savedMode);
		}

		if (!(typeof window.__isCoach !== 'undefined' && window.__isCoach)) {
			savedMode = 'normal';
			localStorage.setItem('ftMode', 'normal');
		}
		updateCoachModeUI();
		renderCoachOverview();
		updateSelectedLabel();
		const circ = 408.4;
		if (circles.kcal) {
			circles.kcal.style.strokeDasharray = String(circ);
			circles.kcal.style.strokeDashoffset = String(circ);
		}
		if (circles.protein) {
			circles.protein.style.strokeDasharray = String(circ);
			circles.protein.style.strokeDashoffset = String(circ);
		}
		if (circles.carbs) {
			circles.carbs.style.strokeDasharray = String(circ);
			circles.carbs.style.strokeDashoffset = String(circ);
		}
		if (circles.fat) {
			circles.fat.style.strokeDasharray = String(circ);
			circles.fat.style.strokeDashoffset = String(circ);
		}
		populateWeekSelect();
		await refreshAllSelected();
		if (isSmall()) {
			const key = localStorage.getItem('ftTab') || 'today-card';
			setActiveTab(key);
		} else {
			setActiveTab('today-card');
		}
	})();
	coachOverviewSearch?.addEventListener('input', renderCoachOverview);
})();
function labelForDate(dateStr) {
	const t = new Date();
	const today = t.toISOString().slice(0, 10);
	const y = new Date(t.getTime() - 24 * 60 * 60 * 1000);
	const yesterday = y.toISOString().slice(0, 10);
	if (dateStr === today) return 'Vandaag';
	if (dateStr === yesterday) return 'Gisteren';
	return `${dateStr}`;
}

function addedTitleForDate(dateStr) {
	const t = new Date();
	const today = t.toISOString().slice(0, 10);
	const y = new Date(t.getTime() - 24 * 60 * 60 * 1000);
	const yesterday = y.toISOString().slice(0, 10);
	if (dateStr === today) return 'Vandaag toegevoegd';
	if (dateStr === yesterday) return 'Gisteren toegevoegd';
	return `Toegevoegd: ${dateStr}`;
}
