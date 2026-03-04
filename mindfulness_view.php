<?php $title = 'Mindfulness & Ontspanning'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="shared/css/style.css">
  <link rel="stylesheet" href="shared/css/mind_exercises.css">
  <link rel="stylesheet" href="shared/css/animations.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script defer src="scripts/animations.js"></script>
</head>

<body>
  <div class="wrap">
    <nav class="nav">
      <a href="index.php">← Terug</a>
      <strong><?= h($title) ?></strong>
    </nav>

    <section class="card">
      <h3 class="title">Oefeningen</h3>
      <ul class="clean">
        <?php foreach ($items as $i): ?>
          <li class="item"><a href="mindfulness.php?id=<?= (int) $i['id'] ?>"><?= h($i['title']) ?></a> <span
              class="small">(<?= h($i['type']) ?> · <?= h($i['duration_minutes']) ?> min)</span></li>
        <?php endforeach; ?>
        <?php if (!$items): ?>
          <li class="item small">Nog geen oefeningen.</li><?php endif; ?>
      </ul>
    </section>

    <?php if ($exercise): ?>
      <section class="card center" style="flex-direction:column;gap:12px">
        <h3 class="title"><?= h($exercise['title']) ?></h3>

        <div id="mindfulness-timer" data-duration="<?= (int) $exercise['duration_minutes'] * 60 ?>">
          <div class="timer-display">
            <span id="timer-minutes"><?= str_pad($exercise['duration_minutes'], 2, '0', STR_PAD_LEFT) ?></span>:<span
              id="timer-seconds">00</span>
          </div>
          <div class="timer-controls">
            <button id="timer-start" class="btn">Start</button>
            <button id="timer-reset" class="btn secondary" style="display:none">Reset</button>
          </div>
          <div class="timer-progress-bar">
            <div class="timer-progress" id="timer-progress" style="width: 100%;"></div>
          </div>
        </div>

        <?php if ($exercise['type'] === 'breathing'): ?>
          <div class="circle pulse"></div>
          <p class="small">Volg je ademhaling: In — 4 · Vasthouden — 4 · Uit — 4 · Vasthouden — 4</p>
        <?php endif; ?>
        <pre class="code" style="white-space:pre-wrap;max-width:720px"><?= h($exercise['content']) ?></pre>
      </section>
      <script src="scripts/mindfulness.js"></script>
    <?php endif; ?>
  </div>
</body>

</html>