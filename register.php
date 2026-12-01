<?php
/**
 * Antigravity — Registration (register.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
if (currentUser($pdo)) {
    header('Location: index.php');
    exit;
}

$errors   = [];
$username = '';
$email    = '';
$bio      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf            = $_POST['csrf_token'] ?? null;
    $username        = trim((string) ($_POST['username'] ?? ''));
    $email           = trim((string) ($_POST['email'] ?? ''));
    $bio             = trim((string) ($_POST['bio'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!verifyCsrfToken($csrf)) {
        $errors[] = 'Security token expired. Please refresh and try again.';
    }

    if (!preg_match('/^[a-zA-Z0-9_]{3,24}$/', $username)) {
        $errors[] = 'Username must be 3–24 characters (letters, numbers, and underscores only).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errors[] = 'Please provide a valid email address.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (mb_strlen($bio, 'UTF-8') > 280) {
        $errors[] = 'Bio must be 280 characters or fewer.';
    }

    if (empty($errors)) {
        $dupStmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1'
        );
        $dupStmt->execute([
            ':username' => $username,
            ':email'    => $email,
        ]);

        if ($dupStmt->fetch()) {
            $errors[] = 'That username or email is already in orbit.';
        } else {
            $palette      = SPACE_AVATAR_PALETTE[random_int(0, count(SPACE_AVATAR_PALETTE) - 1)];
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $ins = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, bio, avatar_color, avatar_ring)
                 VALUES (:username, :email, :password_hash, :bio, :avatar_color, :avatar_ring)'
            );
            $ins->execute([
                ':username'      => $username,
                ':email'         => $email,
                ':password_hash' => $passwordHash,
                ':bio'           => $bio,
                ':avatar_color'  => $palette['color'],
                ':avatar_ring'   => $palette['ring'],
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            header('Location: index.php');
            exit;
        }
    }
}

$pageTitle        = 'Join Orbit — Antigravity';
$currentUser      = null;
$showFeedControls = false;

require __DIR__ . '/partials/header.php';
?>

<main class="auth-shell">
  <section class="auth-card glass-panel">
    <div class="auth-header">
      <span class="auth-kicker mono-meta">NEW ORBITER</span>
      <h1>Join Antigravity</h1>
      <p>Receive a randomized orbital ring and start drifting through ideas.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $err): ?>
          <p><?= e($err) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php" class="auth-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

      <div class="form-group">
        <label for="username" class="field-label">Username</label>
        <input
          type="text"
          id="username"
          name="username"
          value="<?= e($username) ?>"
          required
          pattern="[a-zA-Z0-9_]{3,24}"
          autocomplete="username"
          placeholder="stardust_dev"
        >
      </div>

      <div class="form-group">
        <label for="email" class="field-label">Email Address</label>
        <input
          type="email"
          id="email"
          name="email"
          value="<?= e($email) ?>"
          required
          autocomplete="email"
          placeholder="you@cosmos.edu"
        >
      </div>

      <div class="form-row-2">
        <div class="form-group">
          <label for="password" class="field-label">Password</label>
          <input
            type="password"
            id="password"
            name="password"
            required
            minlength="6"
            autocomplete="new-password"
            placeholder="Min 6 chars"
          >
        </div>

        <div class="form-group">
          <label for="confirm_password" class="field-label">Confirm Password</label>
          <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            required
            minlength="6"
            autocomplete="new-password"
            placeholder="Repeat password"
          >
        </div>
      </div>

      <div class="form-group">
        <label for="bio" class="field-label">Short Bio <span class="muted">(optional)</span></label>
        <textarea
          id="bio"
          name="bio"
          rows="2"
          maxlength="280"
          placeholder="Creative coder, synth nerd, late-night stargazer..."
        ><?= e($bio) ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Enter Orbit</button>
    </form>

    <footer class="auth-footer">
      <span>Already have an orbital pass?</span>
      <a href="login.php" class="text-link">Sign In</a>
    </footer>
  </section>
</main>
</body>
</html>
