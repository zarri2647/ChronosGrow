<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        $error = 'Security token expired. Refresh and try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $error = 'Username must be 3–50 characters and use letters, numbers, dots, underscores, or hyphens.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (strlen($password) > 4096) {
            $error = 'Password is too long.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $id = (int)$pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $id;
                $_SESSION['username'] = $username;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $stmt = $pdo->prepare('INSERT INTO active_timers (user_id) VALUES (?)');
                $stmt->execute([$id]);
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'That username is already taken.';
                } else {
                    $error = 'Could not create account. Check your database setup.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create account · Pomodoro</title><link rel="stylesheet" href="style.css">
</head><body><main class="auth-card">
<div class="brand">🍅 Pomodoro</div><h1>Create your account</h1>
<p class="muted">Your study history will be saved to your account.</p>
<?php if ($error !== ''): ?><div class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<label>Username</label><input name="username" minlength="3" maxlength="50" autocomplete="username" required>
<label>Password</label><input type="password" name="password" minlength="8" autocomplete="new-password" required>
<button class="primary full" type="submit">Create account</button>
</form>
<p class="footnote">Already registered? <a href="login.php">Log in</a></p>
</main></body></html>
