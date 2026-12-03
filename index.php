 <?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT
    COUNT(*) AS total_sessions,
    COALESCE(SUM(CASE WHEN session_type='work' THEN duration_seconds ELSE 0 END), 0) AS focus_seconds
    FROM sessions WHERE user_id=?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("SELECT session_type, duration_seconds, completed_at FROM sessions WHERE user_id=? ORDER BY id DESC LIMIT 5");
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();

$todayStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_seconds),0) FROM sessions WHERE user_id=? AND session_type='work' AND DATE(completed_at)=CURDATE()");
$todayStmt->execute([$userId]);
$todaySeconds = (int)$todayStmt->fetchColumn();
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Your Pomodoro Timer</title><link rel="stylesheet" href="style.css">
</head><body>
<main class="app-card">
<header class="topbar">
<div><div class="brand small-brand">🍅 Pomodoro</div><p class="muted">Hi, <?= htmlspecialchars((string)$_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>!</p></div>
<form method="post" action="logout.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<button class="quiet" type="submit">Log out</button>
</form>
</header>

<section class="timer-panel">
<p class="eyebrow">YOUR FOCUS SPACE</p>
<div class="tabs">
<button type="button" data-mode="work" class="mode active">Focus</button>
<button type="button" data-mode="short_break" class="mode">Short break</button>
<button type="button" data-mode="long_break" class="mode">Long break</button>
</div>
<div id="timer" aria-live="polite">25:00</div>
<p id="status" class="muted">Ready when you are.</p>
<div class="controls">
<button id="startBtn" class="primary" type="button">Start</button>
<button id="pauseBtn" class="secondary" type="button">Pause</button>
<button id="resetBtn" class="secondary" type="button">Reset</button>
</div>
<p id="message" role="status"></p>
</section>


<section class="history-preview">
<div class="section-heading"><h2>Recent sessions</h2><a href="history.php">View all</a></div>
<?php if (!$recent): ?><p class="muted">No completed sessions yet. Start your first focus session!</p>
<?php else: ?>
<?php foreach ($recent as $row): ?>
<div class="history-row">
<div><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['session_type'])), ENT_QUOTES, 'UTF-8') ?></strong><div class="muted tiny"><?= htmlspecialchars($row['completed_at'], ENT_QUOTES, 'UTF-8') ?></div></div>
<strong><?= (int)$row['duration_seconds'] / 60 ?> min</strong>
</div>
<?php endforeach; ?>
<?php endif; ?>
</section>
</main>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>;
const labels = {work: 'Focus session', short_break: 'Short break', long_break: 'Long break'};
let state = {session_type: 'work', remaining_seconds: 1500, is_running: false};
let ticker = null;
let deadline = null;

function showTime(seconds) {
    seconds = Math.max(0, Math.ceil(seconds));
    document.getElementById('timer').textContent =
        String(Math.floor(seconds / 60)).padStart(2, '0') + ':' +
        String(seconds % 60).padStart(2, '0');
}
function showMessage(text, error=false) {
    const el = document.getElementById('message');
    el.textContent = text;
    el.className = error ? 'error-text' : 'success-text';
}
function setModeButtons() {
    document.querySelectorAll('[data-mode]').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.mode === state.session_type);
    });
}
function stopTicker() {
    if (ticker) clearInterval(ticker);
    ticker = null;
}
function runTicker() {
    stopTicker();
    deadline = Date.now() + Number(state.remaining_seconds) * 1000;
    ticker = setInterval(() => {
        const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        showTime(left);
        if (left <= 0) {
            stopTicker();
            loadState('status', true);
        }
    }, 250);
}
async function api(action, extra={}) {
    const response = await fetch('timer_api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': CSRF},
        body: JSON.stringify({action, ...extra})
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.error || 'Request failed.');
    return data;
}
function applyState(data) {
    const wasRunning = state.is_running;
    state = data;
    setModeButtons();
    showTime(data.remaining_seconds);
    document.getElementById('status').textContent =
        data.is_running ? labels[data.session_type] + ' in progress…' :
        data.remaining_seconds === 0 ? 'Session finished!' : 'Ready when you are.';
    if (data.is_running) runTicker(); else stopTicker();
    if (data.just_completed) {
        showMessage('Session completed and saved to your account.');
        document.getElementById('status').textContent = 'Session finished!';
        setTimeout(() => location.reload(), 1200);
    } else if (!wasRunning && data.is_running) {
        showMessage('Timer started. You can safely leave and return later.');
    }
}
async function loadState(action='status', quiet=false, extra={}) {
    try {
        const data = await api(action, extra);
        applyState(data);
        if (!quiet && action !== 'status' && action !== 'start') showMessage('Timer updated.');
    } catch (e) {
        showMessage(e.message, true);
    }
}
document.querySelectorAll('[data-mode]').forEach(btn => btn.addEventListener('click', () => {
    if (state.is_running) {
        showMessage('Pause the current timer before switching modes.', true);
        return;
    }
    loadState('select', false, {session_type: btn.dataset.mode});
}));
document.getElementById('startBtn').addEventListener('click', () => loadState('start'));
document.getElementById('pauseBtn').addEventListener('click', () => loadState('pause'));
document.getElementById('resetBtn').addEventListener('click', () => loadState('reset'));

loadState('status', true);
</script>
</body></html>
  
