<?php $title = 'Inloggen'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="stylesheet" href="shared/css/style.css">
  <link rel="stylesheet" href="shared/css/animations.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script defer src="scripts/animations.js"></script>
</head>
<body>
  <div class="wrap" style="max-width:420px">
    <h2 class="title">Inloggen</h2>
    <?php if ($error): ?><p class="small" style="color:#fca5a5;"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="card">
      <label>E-mail</label>
      <input type="email" name="email" required>
      <label>Wachtwoord</label>
      <input type="password" name="password" required>
      <div style="margin-top:12px">
        <button class="btn" type="submit">Inloggen</button>
        <a class="small" style="margin-left:8px" href="register.php">Account aanmaken</a>
      </div>
    </form>
  </div>
</body>
</html>
