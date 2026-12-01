<?php
/**
 * Antigravity — Sign In (login.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
if (currentUser($pdo)) {
    header('Location: index.php');
    exit;
}

$errors     = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf       = $_POST['csrf_token'] ?? null;
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($csrf)) {
        $errors[] = 'Security token expired. Please refresh and try again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Please enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, username, password_hash
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => $identifier,
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            header('Location: index.php');
            exit;
        }

        $errors[] = 'Invalid credentials. Please check your username/email and password.';
    }
}

$pageTitle        = 'Sign In — Antigravity';
$currentUser      = null;
$showFeedControls = false;

require __DIR__ . '/partials/header.php';
?>

<main class="auth-shell">
  <section class="auth-card glass-panel">
    <div class="auth-header">
      <span class="auth-kicker mono-meta">ORBITAL ACCESS</span>
      <h1>Enter Zero-Gravity</h1>
      <p>Sign in to boost thoughts, anchor discoveries, and launch signals.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="auth-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

      <div class="form-group">
        <label for="identifier" class="field-label">Username or Email</label>
        <input
          type="text"
          id="identifier"
          name="identifier"
          value="<?= e($identifier) ?>"
          required
          autocomplete="username"
          placeholder="nova_orbit or nova@antigravity.space"
        >
      </div>

      <div class="form-group">
        <label for="password" class="field-label">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          required
          autocomplete="current-password"
          placeholder="Enter your password"
        >
      </div>

      <button type="submit" class="btn btn-primary btn-block">Launch Session</button>
    </form>

    <div class="auth-demo-note mono-meta">
      Demo seeded account: <code>nova_orbit</code> / <code>password</code>
    </div>

    <footer class="auth-footer">
      <span>New to Antigravity?</span>
      <a href="register.php" class="text-link">Create an Orbit Account</a>
    </footer>
  </section>
</main>
</body>
</html>
