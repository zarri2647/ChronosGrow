<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT session_type, duration_seconds, completed_at FROM sessions WHERE user_id=? ORDER BY completed_at DESC LIMIT 200");
$stmt->execute([$userId]);
$sessions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN session_type='work' THEN duration_seconds ELSE 0 END),0) AS focus FROM sessions WHERE user_id=?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
$focus = (int)$stats['focus'];
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Study history · Pomodoro</title><link rel="stylesheet" href="style.css">
</head><body><main class="app-card">
<header class="topbar"><div><div class="brand small-brand">🍅 Pomodoro</div><h1>Study history</h1></div><a class="button-link" href="index.php">Back to timer</a></header>
<section class="stats-grid">
<div class="stat"><span class="muted">Focus time</span><strong><?= floor($focus/3600) ?>h <?= floor(($focus%3600)/60) ?>m</strong></div>
<div class="stat"><span class="muted">Saved sessions</span><strong><?= (int)$stats['total'] ?></strong></div>
</section>
<section class="history-preview">
<?php if (!$sessions): ?><p class="muted">Your completed sessions will appear here.</p>
<?php else: foreach ($sessions as $row): ?>
<div class="history-row">
<div><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['session_type'])), ENT_QUOTES, 'UTF-8') ?></strong><div class="muted tiny"><?= htmlspecialchars($row['completed_at'], ENT_QUOTES, 'UTF-8') ?></div></div>
<strong><?= (int)$row['duration_seconds'] / 60 ?> min</strong>
</div>
<?php endforeach; endif; ?>
<p class="muted tiny">Showing up to 200 most recent records.</p>
</section></main></body></html>
