<?php $title = 'Account aanmaken'; ?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="shared/css/style.css">
    <link rel="stylesheet" href="shared/css/animations.css">
    <link rel="stylesheet" href="shared/css/recipes.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
    <script defer src="scripts/animations.js"></script>
    <script src="scripts/functions.js"></script>
</head>

<body>
<div class="wrap" style="max-width:480px">
    <h2 class="title">Account aanmaken</h2>
    <?php if ($error): ?>
        <p class="small" style="color:#fca5a5;"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="card" id="registerForm">
        <label>Naam</label>
        <input type="text" name="name" required>

        <label>E-mail</label>
        <input type="email" name="email" required>

        <label>Wachtwoord</label>
        <input type="password" name="password" required>

        <label>Herhaal Wachtwoord</label>
        <input type="password" name="password-confirm" required>

        <label>Account type</label>
        <div class="role-selection" style="margin-bottom:16px;">
            <label class="role-option">
                <input type="radio" name="role" value="user" checked onchange="toggleCoachKey()">
                <span class="role-label">
                        <strong>Gebruiker</strong>
                        <span class="small" style="display:block;margin-top:4px;">Voor persoonlijke fitness
                            doelen</span>
                    </span>
            </label>
            <label class="role-option">
                <input type="radio" name="role" value="coach" onchange="toggleCoachKey()">
                <span class="role-label">
                    <strong>Coach</strong>
                        <span class="small" style="display:block;margin-top:4px;">Voor het begeleiden van
                            gebruikers</span>
                    </span>
            </label>
        </div>

        <div id="coachKeyField" style="display:none;">
            <label>Coach Signup Key</label>
            <input type="text" name="private_key" id="privateKeyInput" placeholder="Voer de coach sleutel in">
            <p class="small" style="margin-top:4px;color:#a6adbb;">Vraag de sleutel aan bij de beheerder</p>
        </div>

        <div style="margin-top:12px">
            <button class="btn" type="submit">Aanmaken</button>
            <a class="small" style="margin-left:8px" href="login.php">Ik heb al een account</a>
        </div>
    </form>
</div>

</body>

</html>