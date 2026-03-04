<?php $title = 'Gezonde recepten'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="shared/css/style.css">
  <link rel="stylesheet" href="shared/css/animations.css">
  <link rel="stylesheet" href="shared/css/recipes.css?v=<?= time() ?>">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script defer src="scripts/animations.js"></script>
</head>

<body>
  <div class="wrap">
    <nav class="nav">
      <a href="index.php">← Terug</a>
      <strong><?= h($title) ?></strong>
    </nav>

    <section class="card filters-card">
      <h3 class="title">Filters</h3>
      <form method="get" class="recipe-filters">
        <div class="filter-row">
          <div class="filter-item">
            <label>Zoeken</label>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Bijv. salade, soep...">
          </div>

          <div class="filter-item">
            <label>Categorie</label>
            <select name="category">
              <option value="">Alle categorieën</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= h($cat['category']) ?>" <?= $category === $cat['category'] ? 'selected' : '' ?>>
                  <?= h($cat['category']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-item">
            <label>Max kcal</label>
            <input type="number" name="max_cal" min="0" value="<?= h($max_cal) ?>" placeholder="Bijv. 500">
          </div>

          <div class="filter-item">
            <label>Max bereidingstijd (min)</label>
            <input type="number" name="max_time" min="0" value="<?= h($max_time) ?>" placeholder="Bijv. 30">
          </div>

          <div class="filter-item">
            <label>Moeilijkheid</label>
            <select name="difficulty">
              <option value="">Alle niveaus</option>
              <option value="Makkelijk" <?= $difficulty === 'Makkelijk' ? 'selected' : '' ?>>Makkelijk</option>
              <option value="Gemiddeld" <?= $difficulty === 'Gemiddeld' ? 'selected' : '' ?>>Gemiddeld</option>
              <option value="Moeilijk" <?= $difficulty === 'Moeilijk' ? 'selected' : '' ?>>Moeilijk</option>
            </select>
          </div>

          <div class="filter-item">
            <label>Sorteer op</label>
            <select name="sort">
              <option value="newest" <?= ($sort ?? '') === 'newest' ? 'selected' : '' ?>>Nieuwste</option>
              <option value="most_liked" <?= ($sort ?? '') === 'most_liked' ? 'selected' : '' ?>>Meest geliket</option>
            </select>
          </div>
        </div>

        <div class="filter-actions">
          <button class="btn" type="submit">Zoeken</button>
          <a href="recipes.php" class="btn">Reset</a>
        </div>
      </form>
    </section>

    <div style="margin:16px 0;">
      <p class="small"><?= count($recipes) ?> recept<?= count($recipes) !== 1 ? 'en' : '' ?> gevonden</p>
    </div>

    <div class="recipes-grid">
      <?php foreach ($recipes as $r): ?>
        <article class="recipe-card card">
          <div class="recipe-header">
            <h3 class="recipe-title"><?= h($r['title']) ?></h3>
            <span class="category-badge <?= strtolower(h($r['category'])) ?>"><?= h($r['category']) ?></span>
          </div>

          <?php if ($r['description']): ?>
            <p class="recipe-description"><?= h($r['description']) ?></p>
          <?php endif; ?>

          <div class="recipe-meta">
            <?php if ($r['calories']): ?>
              <span class="meta-item">
                <?= (int) $r['calories'] ?> kcal
              </span>
            <?php endif; ?>

            <?php if ($r['prep_time']): ?>
              <span class="meta-item">
                <?= (int) $r['prep_time'] ?> min
              </span>
            <?php endif; ?>

            <?php if ($r['servings']): ?>
              <span class="meta-item">
                <?= (int) $r['servings'] ?> pers.
              </span>
            <?php endif; ?>

            <?php if ($r['difficulty']): ?>
              <span class="difficulty-badge <?= strtolower(h($r['difficulty'])) ?>">
                <?= h($r['difficulty']) ?>
              </span>
            <?php endif; ?>
          </div>

          <div class="recipe-actions">
            <?php $is_liked = (bool) $r['is_liked']; ?>
            <button class="btn sm btn-like <?= $is_liked ? 'liked' : '' ?>" data-id="<?= $r['id'] ?>">
              <span class="heart-icon"><?= $is_liked ? '♥' : '♡' ?></span> <span
                class="like-count"><?= (int) ($r['likes'] ?? 0) ?></span>
            </button>
            <button class="btn btn-view-recipe" data-title="<?= h($r['title']) ?>" data-category="<?= h($r['category']) ?>"
              data-calories="<?= (int) $r['calories'] ?>" data-time="<?= (int) $r['prep_time'] ?>"
              data-servings="<?= (int) $r['servings'] ?>" data-difficulty="<?= h($r['difficulty']) ?>"
              data-description="<?= h($r['description']) ?>" data-ingredients="<?= h($r['ingredients']) ?>"
              data-instructions="<?= h($r['instructions']) ?>">
              Bekijk Recept
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if (!$recipes): ?>
      <div class="card" style="text-align:center; padding:40px;">
        <p class="small" style="font-size:1.1rem;">Geen recepten gevonden met deze filters.</p>
        <a href="recipes.php" class="btn" style="margin-top:16px;">Toon alle recepten</a>
      </div>
    <?php endif; ?>
  </div>

  <div id="recipe-modal" class="modal">
    <div class="modal-content">
      <span class="close-modal">&times;</span>
      <h2 id="modal-title"></h2>
      <div class="modal-meta">
        <span id="modal-category" class="category-badge"></span>
        <span id="modal-calories"></span>
        <span id="modal-time"></span>
        <span id="modal-servings"></span>
        <span id="modal-difficulty" class="difficulty-badge"></span>
      </div>
      <p id="modal-description" class="recipe-description"></p>

      <div class="modal-details">
        <div class="detail-section">
          <h4>Ingrediënten</h4>
          <div id="modal-ingredients" class="ingredients-list"></div>
        </div>
        <div class="detail-section">
          <h4>Bereidingswijze</h4>
          <div id="modal-instructions" class="instructions-list"></div>
        </div>
      </div>
    </div>
  </div>

  <script src="scripts/recipes.js"></script>
</body>

</html>
