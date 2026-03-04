<?php $title = 'Voedingstracker'; ?>
<!doctype html>
<html lang="nl">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="shared/css/style.css">
  <link rel="stylesheet" href="shared/css/animations.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script defer src="scripts/animations.js"></script>
  <script defer src="scripts/food_tracker.js?v=<?= time() ?>"></script>
</head>

<body>
  <div class="wrap">
    <nav class="nav">
      <a href="index.php">← Terug</a>
      <strong><?= h($title) ?></strong>
    </nav>
    <script>window.__isCoach = <?= isset($user) && is_coach($user) ? 'true' : 'false' ?>;</script>
    <?php if (isset($user) && is_coach($user)): ?>
      <section class="card" style="margin-bottom:12px;">
        <div class="grid cols-3" style="align-items:center;gap:12px;">
          <div class="small"><strong>Weergave</strong></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button id="coach-mode-off" class="btn sm" type="button">Normaal</button>
            <button id="coach-mode-on" class="btn sm" type="button">Coach</button>
          </div>
          <div style="justify-self:end" class="small"><span id="coach-mode-label">Normaal</span> • Geselecteerd: <span
              id="coach-selected-name">—</span> <button id="coach-clear-selection" type="button"
              style="background:none;border:none;color:#ef4444;cursor:pointer;font-weight:bold;display:none"
              title="Selectie wissen">✕</button></div>
        </div>
      </section>
      <section id="coach-overview" class="card" style="margin-bottom:12px;display:none;">
        <div class="grid cols-2" style="align-items:end;gap:12px;">
          <div>
            <label>Zoek gebruiker</label>
            <input id="coach-overview-search" type="text" placeholder="Bijv. Jan Jansen" />
          </div>
          <div style="justify-self:end" class="small" id="coach-overview-count"></div>
        </div>
        <ul id="coach-overview-list" class="clean" style="margin-top:8px;"></ul>
      </section>
      <script>
          window.__coachOverview = <?= json_encode(array_map(function ($c) {
            return [
              'id' => (int) $c['id'],
              'name' => $c['name'],
              'kcal_today' => (int) $c['kcal_today'],
              'goal_kcal' => isset($c['goal_kcal']) ? (int) $c['goal_kcal'] : null,
              'pct_kcal' => isset($c['pct_kcal']) ? (int) $c['pct_kcal'] : 0,
              'protein_today' => (int) $c['protein_today'],
              'goal_protein' => isset($c['goal_protein']) ? (int) $c['goal_protein'] : null,
              'pct_protein' => isset($c['pct_protein']) ? (int) $c['pct_protein'] : 0
            ];
          }, ($coach_overview ?? [])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
          window.__coachSelectedUserId = <?= isset($selected_client_id) ? (int) $selected_client_id : 0 ?>;
      </script>
    <?php endif; ?>
    <div id="ft-mobile-tabs" class="mobile-tabs">
      <button class="mobile-tab" data-target="today-card"><i class="fa-solid fa-calendar-day"></i> Vandaag</button>
      <button class="mobile-tab" data-target="today-added-card"><i class="fa-solid fa-plus"></i> Toegevoegd</button>
      <button class="mobile-tab" data-target="week-card"><i class="fa-solid fa-chart-column"></i> Week</button>
      <button class="mobile-tab" data-target="search-card"><i class="fa-solid fa-magnifying-glass"></i> Zoeken</button>
      <button class="mobile-tab" data-target="calc-card"><i class="fa-solid fa-calculator"></i> Calculator</button>
    </div>



    <div class="grid cols-3">
      <div>
        <section id="today-card" class="card">
          <h3 id="today-title" class="title"><i class="fa-solid fa-fire"></i> Vandaag</h3>
          <div id="today-circles" class="grid">
            <div class="circular-progress">
              <svg viewBox="0 0 160 160" preserveAspectRatio="xMidYMid meet">
                <defs>
                  <linearGradient id="grad-kcal" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fbbf24" />
                    <stop offset="100%" stop-color="#f59e0b" />
                  </linearGradient>
                </defs>
                <circle class="progress-bg" cx="80" cy="80" r="65" />
                <circle id="circle-kcal" class="progress-circle kcal" cx="80" cy="80" r="65" stroke="url(#grad-kcal)" />
              </svg>
              <div class="progress-text">
                <span class="progress-percentage" id="pct-kcal">0%</span>
                <span class="progress-label">Kcal</span>
                <div class="small"><span id="sum-kcal">0</span>/<span id="goal-kcal">-</span></div>
              </div>
            </div>
            <div class="circular-progress">
              <svg viewBox="0 0 160 160" preserveAspectRatio="xMidYMid meet">
                <defs>
                  <linearGradient id="grad-protein" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#86efac" />
                    <stop offset="100%" stop-color="#22c55e" />
                  </linearGradient>
                </defs>
                <circle class="progress-bg" cx="80" cy="80" r="65" />
                <circle id="circle-protein" class="progress-circle protein" cx="80" cy="80" r="65"
                  stroke="url(#grad-protein)" />
              </svg>
              <div class="progress-text">
                <span class="progress-percentage" id="pct-protein">0%</span>
                <span class="progress-label">Eiwit</span>
                <div class="small"><span id="sum-protein">0</span>g/<span id="goal-protein">-</span>g</div>
              </div>
            </div>
            <div class="circular-progress">
              <svg viewBox="0 0 160 160" preserveAspectRatio="xMidYMid meet">
                <defs>
                  <linearGradient id="grad-carbs" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#93c5fd" />
                    <stop offset="100%" stop-color="#3b82f6" />
                  </linearGradient>
                </defs>
                <circle class="progress-bg" cx="80" cy="80" r="65" />
                <circle id="circle-carbs" class="progress-circle carbs" cx="80" cy="80" r="65"
                  stroke="url(#grad-carbs)" />
              </svg>
              <div class="progress-text">
                <span class="progress-percentage" id="pct-carbs">0%</span>
                <span class="progress-label">Koolhydraten</span>
                <div class="small"><span id="sum-carbs">0</span>g/<span id="goal-carbs">-</span>g</div>
              </div>
            </div>
            <div class="circular-progress">
              <svg viewBox="0 0 160 160" preserveAspectRatio="xMidYMid meet">
                <defs>
                  <linearGradient id="grad-fat" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fca5a5" />
                    <stop offset="100%" stop-color="#ef4444" />
                  </linearGradient>
                </defs>
                <circle class="progress-bg" cx="80" cy="80" r="65" />
                <circle id="circle-fat" class="progress-circle fat" cx="80" cy="80" r="65" stroke="url(#grad-fat)" />
              </svg>
              <div class="progress-text">
                <span class="progress-percentage" id="pct-fat">0%</span>
                <span class="progress-label">Vet</span>
                <div class="small"><span id="sum-fat">0</span>g/<span id="goal-fat">-</span>g</div>
              </div>
            </div>
          </div>
        </section>

        <section id="today-added-card" class="card">
          <h3 id="today-added-title" class="title">Vandaag toegevoegd</h3>
          <div class="small" id="today-date-label"></div>
          <ul id="today-list" class="clean"></ul>
        </section>


      </div>
      <div>
        <section id="week-card" class="card">
          <div class="week-header"
            style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
            <h3 class="title" style="margin:0"><i class="fa-solid fa-chart-column"></i> Weekstatistiek</h3>
            <div class="week-controls" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div style="display:flex;align-items:center;gap:6px">
                <button id="week-prev" class="btn sm" type="button"><i class="fa-solid fa-chevron-left"></i></button>
                <select id="week-select" class="small"></select>
                <button id="week-next" class="btn sm" type="button"><i class="fa-solid fa-chevron-right"></i></button>
              </div>
            </div>
          </div>
          <div class="small" id="week-summary"></div>
          <ul id="week-stats" class="clean"></ul>
        </section>
      </div>
      <div id="self-actions">
        <section id="search-card" class="card">
          <div class="grid cols-2" style="align-items:center">
            <h3 class="title" style="margin:0"><i class="fa-solid fa-magnifying-glass"></i> Zoek voedsel</h3>
            <div style="justify-self:end"><button id="toggle-custom-form" class="btn" type="button">Eigen product
                toevoegen</button></div>
          </div>
          <div class="grid cols-2">
            <div>
              <label>Datum</label>
              <input id="log-date" type="date" value="<?= h(date('Y-m-d')) ?>">
            </div>
            <div>
              <label>Voedselnaam</label>
              <input id="food-search" type="text" placeholder="Bijv. Kipfilet, Havermout, Appel">
            </div>
            <div class="col-span-2">
              <div class="small" style="margin:6px 0 10px 0">Resultaten uit eigen producten, database en Open Food
                Facts.</div>
              <ul id="search-results" class="clean"></ul>
            </div>
          </div>
        </section>

        <section id="calc-card" class="card">
          <div class="grid cols-3" style="align-items:center">
            <h3 class="title" style="margin:0"><i class="fa-solid fa-calculator"></i> Doel & Calculator</h3>
            <div></div>
            <div style="justify-self:end"><button id="calc-toggle" class="btn" type="button"
                aria-expanded="true">Inklappen</button></div>
          </div>
          <div id="calc-body" class="grid cols-3">
            <div>
              <label>Geslacht</label>
              <select id="gender">
                <option value="m">Man</option>
                <option value="f">Vrouw</option>
              </select>
            </div>
            <div>
              <label>Leeftijd</label>
              <input id="age" type="number" min="10" max="100" placeholder="jaren">
            </div>
            <div>
              <label>Lengte</label>
              <input id="height" type="number" min="120" max="230" placeholder="cm">
            </div>
            <div>
              <label>Gewicht</label>
              <input id="weight" type="number" min="30" max="250" placeholder="kg">
            </div>
            <div>
              <label>Activiteit</label>
              <select id="activity">
                <option value="1.2">Weinig (1.2)</option>
                <option value="1.375">Licht (1.375)</option>
                <option value="1.55">Gemiddeld (1.55)</option>
                <option value="1.725">Zwaar (1.725)</option>
                <option value="1.9">Extreem (1.9)</option>
              </select>
            </div>
            <div>
              <label>Doel</label>
              <select id="goal">
                <option value="maintain">Onderhoud</option>
                <option value="cut">Cutten</option>
                <option value="bulk">Bulken</option>
              </select>
            </div>

            <div>
              <label>Eiwit (g/kg)</label>
              <input id="protein-per-kg" type="number" step="0.1" value="2.0">
              <div class="small">Aanbevolen 1.6–2.2 g per kg lichaamsgewicht. Eiwit ondersteunt spierbehoud/-opbouw.
              </div>
            </div>
            <div>
              <label>Vet (% kcal)</label>
              <input id="fat-percent" type="number" step="1" value="25">
              <div class="small">Percentage van totale calorieën. Typisch 20–35% voor hormonale en algemene gezondheid.
              </div>
            </div>
            <div style="align-self:end">
              <button id="calc-btn" class="btn" type="button">Bereken & Opslaan</button>
            </div>

            <div class="col-span-3 small">
              <p><strong>Doel kcal:</strong> <span id="out-kcal">-</span></p>
              <p><strong>Eiwit:</strong> <span id="out-protein">-</span> g, <strong>Koolhydraten:</strong> <span
                  id="out-carbs">-</span> g, <strong>Vet:</strong> <span id="out-fat">-</span> g</p>
            </div>
          </div>
        </section>
      </div>
    </div>

  </div>
  <div id="custom-food-modal" class="overlay-backdrop">
    <div class="overlay-panel">
      <div class="grid cols-2" style="gap:14px;">
        <div class="col-span-2" style="display:flex;justify-content:space-between;align-items:center">
          <h3 class="title" style="margin:0">Eigen product</h3>
          <button id="cf-close" class="btn" type="button">X</button>
        </div>
        <div>
          <label class="small">Naam</label>
          <input id="cf-name" type="text" placeholder="Productnaam">
        </div>
        <div>
          <label class="small">Merk (optioneel)</label>
          <input id="cf-brand" type="text" placeholder="Merk">
        </div>
        <div>
          <label class="small">Kcal / 100g</label>
          <input id="cf-kcal" type="number" min="0" value="0">
        </div>
        <div>
          <label class="small">Eiwit / 100g (g)</label>
          <input id="cf-protein" type="number" step="0.1" min="0" value="0">
        </div>
        <div>
          <label class="small">Koolhydraten / 100g (g)</label>
          <input id="cf-carbs" type="number" step="0.1" min="0" value="0">
        </div>
        <div>
          <label class="small">Vet / 100g (g)</label>
          <input id="cf-fat" type="number" step="0.1" min="0" value="0">
        </div>
        <div>
          <label class="small">Portie (g)</label>
          <input id="cf-grams" type="number" min="1" value="100">
        </div>
        <div class="col-span-2" style="display:flex;justify-content:flex-end;margin-top:8px;">
          <button id="cf-save" class="btn" type="button">Opslaan</button>
        </div>
      </div>
    </div>
  </div>
</body>

</html>