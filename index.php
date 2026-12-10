<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) { header('Location: views/liste.php'); exit; }

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $st = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
    $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        header('Location: views/liste.php');
        exit;
    }
    $erreur = 'Identifiants incorrects.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion</title>
<link rel="stylesheet" href="assets/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body class="login-page">
<main class="login-shell" aria-label="Connexion">
  <section class="login-welcome">
    <svg class="welcome-icon" viewBox="0 0 180 130" aria-hidden="true">
      <circle cx="65" cy="38" r="27"></circle>
      <circle cx="119" cy="51" r="22"></circle>
      <path d="M13 122c0-34 23-58 52-58s52 24 52 58H13Z"></path>
      <path d="M110 76c7-8 16-12 27-12 22 0 38 18 38 45v13h-53c0-18-4-34-12-46Z"></path>
    </svg>
    <h1>Welcome !</h1>
    <p>Log in to access your account<br>and enjoy our services.</p>
    <span class="welcome-underline" aria-hidden="true"></span>
  </section>
  <section class="login-card" aria-labelledby="login-title">
    <svg class="login-lock" viewBox="0 0 48 56" aria-hidden="true">
      <path d="M9 24v-9a15 15 0 0 1 30 0v9" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round"></path>
      <rect x="4" y="21" width="40" height="32" rx="5"></rect>
      <circle cx="24" cy="35" r="4" fill="#fff"></circle>
      <path d="M24 38v7" stroke="#fff" stroke-width="4" stroke-linecap="round"></path>
    </svg>
    <h2 id="login-title">Sign In</h2>
    <?php if ($erreur): ?><div class="alert alert-bad login-error"><?= h($erreur) ?></div><?php endif; ?>
    <form method="post" autocomplete="off" class="login-form">
      <?= csrf_field() ?>
      <label class="login-field">
        <svg class="login-field-icon" viewBox="0 0 24 24" aria-hidden="true">
          <rect x="3" y="5" width="18" height="14" rx="1"></rect>
          <path d="m4 7 8 6 8-6"></path>
        </svg>
        <input type="email" name="email" autocomplete="off" placeholder="Email address" aria-label="Email address" required autofocus>
      </label>
      <label class="login-field">
        <svg class="login-field-icon" viewBox="0 0 24 24" aria-hidden="true">
          <rect x="4" y="10" width="16" height="12" rx="2"></rect>
          <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
          <circle cx="12" cy="16" r="1" fill="currentColor"></circle>
        </svg>
        <input type="password" name="password" autocomplete="off" placeholder="Password" aria-label="Password" required>
      </label>
      <button type="submit" class="login-submit">
        <span>Sign in</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"></path></svg>
      </button>
    </form>
  </section>
</main>
</body>
</html>
