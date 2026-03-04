<?php $title = 'Chat met coach'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?></title>
    <link rel="stylesheet" href="shared/css/style.css">
    <link rel="stylesheet" href="shared/css/chat.css">
    <link rel="stylesheet" href="shared/css/animations.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
    <script defer src="scripts/animations.js"></script>
    <script defer src="scripts/chat.js"></script>
</head>
<body>
<div class="wrap">
    <nav class="nav">
        <a href="index.php">← Terug</a>
        <strong><?= h($title) ?></strong>
    </nav>

    <section class="card">
        <h3><?= is_coach($user) ? 'Selecteer een gebruiker' : 'Selecteer een coach' ?></h3>
        <div class="user-grid">
            <?php foreach ($users as $u): 
                $url_param = is_coach($user) ? 'user_id' : 'coach_id';
            ?>
                <a href="chat.php?<?= $url_param ?>=<?= (int)$u['id'] ?>" class="user-card <?= $partner && (int)$partner['id']===(int)$u['id'] ? 'active' : '' ?>">
                    <div class="user-status <?= (int)$u['is_online'] ? 'online' : 'offline' ?>"></div>
                    <div class="user-name"><?= h($u['name']) ?></div>
                    <div class="status-text small <?= (int)$u['is_online'] ? 'online' : 'offline' ?>"><?= (int)$u['is_online'] ? 'Online' : 'Offline' ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($partner): ?>
        <section class="card">
            <div class="chat-header">
                <h3>Chat met <strong><?= h($partner['name']) ?></strong></h3>
                <span class="status-badge <?= $partner_online ? 'online' : 'offline' ?>">
            <span class="status-dot"></span>
            <?= $partner_online ? 'Online' : 'Offline' ?>
          </span>
            </div>
            <div class="thread" id="chatThread" data-user-id="<?= (int)$user['id'] ?>" data-partner-id="<?= (int)$partner['id'] ?>" data-fetch-url="chat.php?fetch=1<?= is_coach($user) ? ('&user_id='.(int)$partner['id']) : ('&coach_id='.(int)$partner['id']) ?>">
                <?php foreach ($messages as $m): $mine = (int)$m['sender_id'] === (int)$user['id']; ?>
                    <div class="bubble <?= $mine ? 'me' : 'them' ?>" data-id="<?= (int)$m['id'] ?>">
                        <div class="small" style="opacity:.8;"><?= h($m['sender_name']) ?> — <?= h($m['created_at']) ?></div>
                        <div><?= nl2br(h($m['message'])) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$messages): ?><p class="small" id="emptyMsg">Nog geen berichten.</p><?php endif; ?>
            </div>
        </section>

        <section class="card">
            <form method="post" class="grid" id="chatForm">
                <input type="hidden" name="to_id" value="<?= (int)$partner['id'] ?>">
                <label>Bericht</label>
                <textarea name="message" id="chatInput" rows="3" placeholder="Typ een bericht…" required></textarea>
                <div>
                    <button class="btn" type="submit">Versturen</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <section class="card"><p class="small">Geen gesprek geselecteerd.</p></section>
    <?php endif; ?>
</div>
</body>
</html>
