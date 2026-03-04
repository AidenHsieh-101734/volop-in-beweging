<?php $title = 'Dashboard'; ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="shared/css/style.css">
    <link rel="stylesheet" href="shared/css/animations.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
    <script defer src="scripts/animations.js"></script>
    <script defer src="scripts/functions.js"></script>
</head>

<body>
<div class="wrap">
    <nav class="nav">
        <strong>Volop in beweging!</strong>
        <a class="active" href="index.php">Dashboard</a>
        <a href="food_tracker.php">Voeding</a>
        <a href="recipes.php">Recepten</a>
        <a href="exercise.php">Sportschema</a>
        <a href="chat.php">Chat</a>
        <a href="mindfulness.php">Mindfulness</a>
        <span style="margin-left:auto" class="small">Ingelogd als <?= h($user['name']) ?> (<a
                    href="logout.php">uitloggen</a>)</span>
    </nav>

    <div class="grid cols-2">
        <section class="card">
            <div class="grid cols-2" style="align-items:center">
                <h3 class="title" style="margin:0"><i class="fa-solid fa-fire"></i> Vandaag — voeding</h3>
                <div style="justify-self:end;text-align:right" class="small">
                    <?= ($goals && isset($pct['kcal'])) ? ('Kcal: ' . h($pct['kcal']) . '% • Doel ' . ($today_met ? 'gehaald' : 'niet gehaald')) : '' ?>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:10px 0 14px 0">
                <div style="display:flex;flex-direction:column;padding:10px 12px;border:1px solid #212636;border-radius:10px;background:#0f1218;min-width:130px">
                    <strong style="color:#f59e0b">Kcal</strong>
                    <div class="small">
                        <?= h($today_totals['kcal']) ?><?= $goals ? ' / ' . h($goals['kcal']) : '' ?><?= $goals && isset($pct['kcal']) ? ' (' . h($pct['kcal']) . '%)' : '' ?>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;padding:10px 12px;border:1px solid #212636;border-radius:10px;background:#0f1218;min-width:130px">
                    <strong style="color:#22c55e">Eiwit</strong>
                    <div class="small">
                        <?= h((int)$today_totals['protein']) ?>g<?= $goals ? ' / ' . h($goals['protein']) . 'g' : '' ?><?= $goals && isset($pct['protein']) ? ' (' . h($pct['protein']) . '%)' : '' ?>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;padding:10px 12px;border:1px solid #212636;border-radius:10px;background:#0f1218;min-width:130px">
                    <strong style="color:#3b82f6">Koolhydraten</strong>
                    <div class="small">
                        <?= h((int)$today_totals['carbs']) ?>g<?= $goals ? ' / ' . h($goals['carbs']) . 'g' : '' ?><?= $goals && isset($pct['carbs']) ? ' (' . h($pct['carbs']) . '%)' : '' ?>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;padding:10px 12px;border:1px solid #212636;border-radius:10px;background:#0f1218;min-width:130px">
                    <strong style="color:#ef4444">Vet</strong>
                    <div class="small">
                        <?= h((int)$today_totals['fat']) ?>g<?= $goals ? ' / ' . h($goals['fat']) . 'g' : '' ?><?= $goals && isset($pct['fat']) ? ' (' . h($pct['fat']) . '%)' : '' ?>
                    </div>
                </div>
            </div>

            <div class="grid cols-2" style="align-items:center">
                <div class="small"><strong>Laatste item</strong></div>
                <div style="justify-self:end" class="small">Snel toevoegen? <a href="food_tracker.php">Voeding</a></div>
                <div>
                    <?php if (!empty($last_entry)): ?>
                        <div class="small"><i class="fa-solid fa-bowl-food"></i> <?= h($last_entry['food_name']) ?> • <?= h((int)$last_entry['grams']) ?> g</div>
                        <div class="small"><?= h((int)$last_entry['kcal']) ?> kcal</div>
                    <?php else: ?>
                        <div class="small">—</div>
                    <?php endif; ?>
                </div>
                <div style="justify-self:end" class="small">&nbsp;</div>
            </div>
        </section>

        <section class="card">
            <h3 class="title">Jouw sportschema</h3>
            <?php if ($plan): ?>
                <p><strong><?= h($plan['title']) ?></strong></p>
                <div style="display: flex; flex-direction: column; align-items: center; margin: 20px 0;">
                    <div class="circular-progress">
                        <svg width="160" height="160" viewBox="0 0 160 160">
                            <defs>
                                <linearGradient id="progressGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#fbbf24;stop-opacity:1" />
                                    <stop offset="50%" style="stop-color:#f59e0b;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#fb923c;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                            <circle class="progress-bg" cx="80" cy="80" r="65"></circle>
                            <circle class="progress-circle" cx="80" cy="80" r="65" stroke="url(#progressGradient)"
                                    style="stroke-dashoffset: <?= 408.4 * (1 - ($plan['completion_percentage'] / 100)) ?>;"></circle>
                        </svg>
                        <div class="progress-text">
                            <span class="progress-percentage"><?= h($plan['completion_percentage']) ?>%</span>
                            <span class="progress-label">voltooid</span>
                        </div>
                    </div>
                    <p class="small" style="margin-top: 16px;"><?= h($plan['completed_exercises']) ?> / <?= h($plan['total_exercises']) ?> oefeningen</p>
                </div>
                <p class="small">Bekijk details op <a href="exercise.php">Sportschema</a>.</p>
            <?php else: ?>
                <p class="small">Nog geen schema. Vraag je coach via de <a href="chat.php">chat</a>.</p>
            <?php endif; ?>
        </section>

        <section class="card" style="grid-column:1 / -1">
            <h3 class="title">Recente chat</h3>
            <ul class="clean">
                <?php foreach ($recent_chat as $m): ?>
                    <li class="item"><span class="small"><?= h($m['created_at']) ?> —
                                <?= h($m['from_name']) ?></span><br><?= nl2br(h($m['message'])) ?></li>
                <?php endforeach; ?>
                <?php if (!$recent_chat): ?>
                    <li class="item small">Nog geen berichten.</li><?php endif; ?>
            </ul>
        </section>
    </div>
</div>
</body>

</html>
