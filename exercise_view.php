<?php $title = 'Sportschema'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="shared/css/style.css">
  <link rel="stylesheet" href="shared/css/animations.css">
  <link rel="stylesheet" href="shared/css/exercise.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script defer src="scripts/animations.js"></script>
  <script defer src="scripts/exercise.js"></script>
</head>
<body>
  <div class="wrap">
    <nav class="nav">
      <a href="index.php">← Terug</a>
      <strong><?= h($title) ?></strong>
    </nav>

    <?php if (is_coach($user)): ?>
      <?php if (!empty($edit_plan)): ?>
      <section class="card">
        <h3 class="title">Schema bewerken</h3>
        <form method="post" id="editPlanForm">
          <input type="hidden" name="edit_plan_id" value="<?= (int)$edit_plan['id'] ?>">
          <div class="grid cols-2">
            <div>
              <label>Gebruiker</label>
              <select name="user_id" disabled>
                <option value="<?= (int)$edit_plan['user_id'] ?>" selected><?= h($edit_plan['user_name']) ?></option>
              </select>
            </div>
            <div>
              <label>Titel</label>
              <input type="text" name="title" value="<?= h($edit_plan['title']) ?>" required>
            </div>
            <div>
              <label>Week nummer</label>
              <input type="number" name="week_number" value="<?= (int)$edit_plan['week_number'] ?>" min="1" required>
            </div>
          </div>

          <div class="exercise-builder" style="margin-top:20px;">
            <label>Oefeningen</label>
            <div id="exerciseListEdit">
              <?php foreach (($edit_plan['items'] ?? []) as $idx => $it): ?>
              <div class="exercise-input-row">
                <select name="exercises[<?= (int)$idx ?>][day]" class="day-select">
                  <?php for ($d=1;$d<=7;$d++): ?>
                    <option value="<?= $d ?>" <?= ((int)$it['day_number'] === $d) ? 'selected' : '' ?>>Dag <?= $d ?></option>
                  <?php endfor; ?>
                </select>
                <input type="text" name="exercises[<?= (int)$idx ?>][description]" value="<?= h($it['description']) ?>" required>
                <button type="button" class="btn-remove" onclick="removeExerciseEdit(this)">×</button>
              </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn" onclick="addExerciseEdit()" style="margin-top:10px;">+ Oefening toevoegen</button>
          </div>

          <div style="margin-top:20px;">
            <button class="btn" type="submit">Schema bijwerken</button>
            <a href="exercise.php" class="btn" style="margin-left:8px;">Annuleren</a>
          </div>
        </form>
      </section>
      <?php endif; ?>
      <section class="card">
        <h3 class="title">Nieuw schema aanmaken</h3>
        <form method="post" id="createPlanForm">
          <div class="grid cols-2">
            <div>
              <label>Gebruiker</label>
              <select name="user_id" required>
                <option value="">Kies gebruiker…</option>
                <?php foreach ($users as $u): ?>
                  <option value="<?= (int)$u['id'] ?>"><?= h($u['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Titel</label>
              <input type="text" name="title" placeholder="Bijv. Week 1 - Upper Body Focus" required>
            </div>
            <div>
              <label>Week nummer</label>
              <input type="number" name="week_number" value="1" min="1" required>
            </div>
          </div>
          
          <div class="exercise-builder" style="margin-top:20px;">
            <label>Oefeningen</label>
            <div id="exerciseList">
              <div class="exercise-input-row">
                <select name="exercises[0][day]" class="day-select">
                  <option value="1">Dag 1</option>
                  <option value="2">Dag 2</option>
                  <option value="3">Dag 3</option>
                  <option value="4">Dag 4</option>
                  <option value="5">Dag 5</option>
                  <option value="6">Dag 6</option>
                  <option value="7">Dag 7</option>
                </select>
                <input type="text" name="exercises[0][description]" placeholder="Oefening beschrijving" required>
                <button type="button" class="btn-remove" onclick="removeExercise(this)">×</button>
              </div>
            </div>
            <button type="button" class="btn" onclick="addExercise()" style="margin-top:10px;">+ Oefening toevoegen</button>
          </div>
          
          <div style="margin-top:20px;">
            <button class="btn" type="submit">Schema opslaan</button>
          </div>
        </form>
      </section>

      <section class="card">
        <h3 class="title">Actieve schema's</h3>
        <?php if ($plans): ?>
          <div class="plans-grid">
            <?php foreach ($plans as $plan): ?>
              <div class="plan-card" data-plan-id="<?= (int)$plan['id'] ?>">
                <div class="plan-header">
                  <div>
                    <h4><?= h($plan['title']) ?></h4>
                    <p class="small">Voor: <strong><?= h($plan['user_name']) ?></strong> · Week <?= (int)$plan['week_number'] ?></p>
                  </div>
                  <div class="plan-actions">
                    <button class="btn-icon" onclick="location.href='exercise.php?edit=<?= (int)$plan['id'] ?>'" title="Bewerken">✏️</button>
                    <button class="btn-icon" onclick="archivePlan(<?= (int)$plan['id'] ?>)" title="Archiveren">📦</button>
                    <button class="btn-icon danger" onclick="deletePlan(<?= (int)$plan['id'] ?>)" title="Verwijderen">🗑</button>
                  </div>
                </div>
                <div class="progress-bar">
                  <div class="progress-fill" style="width: <?= (int)$plan['total_exercises'] > 0 ? round(((int)$plan['completed_exercises'] / (int)$plan['total_exercises']) * 100) : 0 ?>%"></div>
                </div>
                <p class="small" style="margin-top:8px;">
                  Voortgang: <?= (int)$plan['completed_exercises'] ?> / <?= (int)$plan['total_exercises'] ?> oefeningen
                  (<?= (int)$plan['total_exercises'] > 0 ? round(((int)$plan['completed_exercises'] / (int)$plan['total_exercises']) * 100) : 0 ?>%)
                </p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="small">Geen actieve schema's.</p>
        <?php endif; ?>
      </section>

    <?php else: ?>
      <?php if ($current_plan): ?>
        <section class="card">
          <div class="plan-title-section">
            <h3 class="title"><?= h($current_plan['title']) ?></h3>
            <span class="week-badge">Week <?= (int)$current_plan['week_number'] ?></span>
          </div>
          
          <div class="progress-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <span class="small">Voortgang</span>
              <span class="small"><?= (int)$current_plan['completed_count'] ?> / <?= (int)$current_plan['total_exercises'] ?> oefeningen (<?= (int)$current_plan['completion_percentage'] ?>%)</span>
            </div>
            <div class="progress-bar-large">
              <div class="progress-fill" style="width: <?= (int)$current_plan['completion_percentage'] ?>%"></div>
            </div>
          </div>

          <div class="exercises-list">
            <?php 
            $current_day = null;
            foreach ($current_plan['exercises'] as $exercise): 
              if ($current_day !== $exercise['day_number']):
                $current_day = $exercise['day_number'];
            ?>
              <div class="day-header">Dag <?= (int)$exercise['day_number'] ?></div>
            <?php endif; ?>
              <div class="exercise-item <?= (int)$exercise['is_completed'] ? 'completed' : '' ?>" data-item-id="<?= (int)$exercise['id'] ?>">
                <label class="exercise-checkbox">
                  <input type="checkbox" 
                         <?= (int)$exercise['is_completed'] ? 'checked' : '' ?>
                         onchange="toggleExercise(this, <?= (int)$exercise['id'] ?>)">
                  <span class="checkmark"></span>
                  <span class="exercise-text"><?= h($exercise['description']) ?></span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <?php if ($all_plans): ?>
          <section class="card">
            <h3 class="title">Eerdere schema's</h3>
            <ul class="clean">
              <?php foreach ($all_plans as $old_plan): ?>
                <li class="item">
                  <strong><?= h($old_plan['title']) ?></strong> 
                  <span class="small">- Week <?= (int)$old_plan['week_number'] ?> · <?= h($old_plan['created_at']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endif; ?>

      <?php else: ?>
        <section class="card">
          <p class="small">Nog geen actief schema. Je coach zal binnenkort een schema voor je aanmaken.</p>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
