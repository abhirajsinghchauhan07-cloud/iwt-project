<?php
/**
 * Antigravity — Personal Orbit Profile (profile.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/partials/post_card.php';

$pdo         = getDB();
$currentUser = currentUser($pdo);

$requestedUsername = trim((string) ($_GET['u'] ?? ''));
if ($requestedUsername !== '') {
    $userStmt = $pdo->prepare(
        'SELECT id, username, email, bio, avatar_color, avatar_ring, created_at
         FROM users
         WHERE username = :username
         LIMIT 1'
    );
    $userStmt->execute([':username' => $requestedUsername]);
    $profileUser = $userStmt->fetch();

    if (!$profileUser) {
        http_response_code(404);
        $pageTitle        = 'Orbiter Not Found — Antigravity';
        $showFeedControls = false;
        require __DIR__ . '/partials/header.php';
        echo '<main class="profile-shell"><div class="glass-panel empty-state"><h2>Orbiter not found</h2><p>This signal has left orbit.</p><a href="index.php" class="btn btn-primary">Return to Feed</a></div></main></body></html>';
        exit;
    }
} else {
    $profileUser = requireAuthPage($pdo);
}

$isOwner        = $currentUser && ((int) $currentUser['id'] === (int) $profileUser['id']);
$bioFlash       = null;
$bioError       = null;
$activeTabParam = $_GET['tab'] ?? 'launched';

// Handle Bio & Ring Color Update for Profile Owner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwner) {
    $activeTabParam = 'edit';
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $bioError = 'Security token expired. Please refresh and try again.';
    } else {
        $newBio = trim((string) ($_POST['bio'] ?? ''));
        $newColor = trim((string) ($_POST['avatar_color'] ?? $profileUser['avatar_color']));

        if (mb_strlen($newBio, 'UTF-8') > 280) {
            $bioError = 'Bio must be 280 characters or fewer.';
        } else {
            $chosenRing = $profileUser['avatar_ring'];
            $chosenColor = $profileUser['avatar_color'];
            foreach (SPACE_AVATAR_PALETTE as $item) {
                if ($item['color'] === $newColor) {
                    $chosenColor = $item['color'];
                    $chosenRing  = $item['ring'];
                    break;
                }
            }

            $upd = $pdo->prepare(
                'UPDATE users SET bio = :bio, avatar_color = :color, avatar_ring = :ring WHERE id = :id'
            );
            $upd->execute([
                ':bio'   => $newBio,
                ':color' => $chosenColor,
                ':ring'  => $chosenRing,
                ':id'    => (int) $profileUser['id'],
            ]);

            $profileUser['bio']          = $newBio;
            $profileUser['avatar_color'] = $chosenColor;
            $profileUser['avatar_ring']  = $chosenRing;
            $currentUser                 = $profileUser;
            $bioFlash                    = 'Personal Orbit telemetry updated.';
        }
    }
}

$launchedPosts = fetchFeedPosts($pdo, $currentUser['id'] ?? null, [
    'author_id' => (int) $profileUser['id'],
]);

$anchoredPosts = $isOwner
    ? fetchFeedPosts($pdo, (int) $currentUser['id'], ['anchored_by' => (int) $profileUser['id']])
    : [];

$gravityStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(gravity_score), 0) FROM posts WHERE user_id = :user_id'
);
$gravityStmt->execute([':user_id' => (int) $profileUser['id']]);
$totalGravity = (int) $gravityStmt->fetchColumn();

$appConfig = [
    'csrfToken'       => getCsrfToken(),
    'isAuthenticated' => $currentUser !== null,
    'user'            => $currentUser ? [
        'id'           => (int) $currentUser['id'],
        'username'     => $currentUser['username'],
        'initials'     => getUserInitials($currentUser['username']),
        'avatar_color' => $currentUser['avatar_color'],
        'avatar_ring'  => $currentUser['avatar_ring'],
    ] : null,
    'vibeMeta'        => [],
];

$pageTitle        = '@' . $profileUser['username'] . ' — Personal Orbit';
$showFeedControls = false;

require __DIR__ . '/partials/header.php';
?>

<main class="profile-shell">
  <!-- Profile Hero Card -->
  <section class="profile-hero glass-panel">
    <div class="profile-identity">
      <?= renderAvatarHtml($profileUser, 'lg') ?>
      <div class="profile-meta">
        <span class="mono-meta profile-kicker">PERSONAL ORBIT</span>
        <h1 class="profile-handle">@<?= e($profileUser['username']) ?></h1>
        <p class="profile-bio">
          <?= $profileUser['bio'] !== '' ? nl2br(e($profileUser['bio'])) : '<span class="muted">No bio broadcast yet.</span>' ?>
        </p>
        <span class="mono-meta">In orbit since <?= e(date('M Y', strtotime((string) $profileUser['created_at']))) ?></span>
      </div>
    </div>

    <div class="profile-stats">
      <div class="stat-pill">
        <span class="stat-value mono-meta"><?= $totalGravity ?>G</span>
        <span class="stat-label">Total Gravity</span>
      </div>
      <div class="stat-pill">
        <span class="stat-value mono-meta"><?= count($launchedPosts) ?></span>
        <span class="stat-label">Launched</span>
      </div>
      <?php if ($isOwner): ?>
        <div class="stat-pill">
          <span class="stat-value mono-meta"><?= count($anchoredPosts) ?></span>
          <span class="stat-label">Anchored</span>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Profile Tabs -->
  <nav class="profile-tabs" role="tablist" aria-label="Profile Sections">
    <button
      type="button"
      class="tab-btn <?= $activeTabParam === 'launched' ? 'is-active' : '' ?>"
      data-profile-tab="launched"
      role="tab"
    >
      <?= $isOwner ? 'My Launched Posts' : 'Launched Posts' ?> (<?= count($launchedPosts) ?>)
    </button>

    <?php if ($isOwner): ?>
      <button
        type="button"
        class="tab-btn <?= $activeTabParam === 'anchored' ? 'is-active' : '' ?>"
        data-profile-tab="anchored"
        role="tab"
      >
        Anchored Posts (<?= count($anchoredPosts) ?>)
      </button>

      <button
        type="button"
        class="tab-btn <?= $activeTabParam === 'edit' ? 'is-active' : '' ?>"
        data-profile-tab="edit"
        role="tab"
      >
        Edit Bio
      </button>
    <?php endif; ?>
  </nav>

  <!-- Tab 1: Launched Posts -->
  <section class="profile-panel" data-tab-panel="launched" <?= $activeTabParam !== 'launched' ? 'hidden' : '' ?>>
    <?php if (empty($launchedPosts)): ?>
      <div class="empty-state glass-panel">
        <h3>No launched thoughts yet</h3>
        <p><?= $isOwner ? 'Head back to the Zero-Gravity Orbit and launch your first thought!' : 'This orbiter hasn\'t launched any active thoughts yet.' ?></p>
        <?php if ($isOwner): ?>
          <a href="index.php" class="btn btn-primary btn-sm">Open Orbit Feed</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="stream-grid">
        <?php foreach ($launchedPosts as $post): ?>
          <?= renderPostCard($post, 'stream') ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Tab 2: Anchored Posts (Orbit Dock) -->
  <?php if ($isOwner): ?>
    <section class="profile-panel" data-tab-panel="anchored" <?= $activeTabParam !== 'anchored' ? 'hidden' : '' ?>>
      <?php if (empty($anchoredPosts)): ?>
        <div class="empty-state glass-panel">
          <h3>Your Orbit Dock is empty</h3>
          <p>Click <strong>Anchor</strong> on any floating card in the feed to save it here.</p>
          <a href="index.php" class="btn btn-primary btn-sm">Explore Orbit</a>
        </div>
      <?php else: ?>
        <div class="stream-grid">
          <?php foreach ($anchoredPosts as $post): ?>
            <?= renderPostCard($post, 'stream') ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Tab 3: Edit Bio -->
    <section class="profile-panel" data-tab-panel="edit" <?= $activeTabParam !== 'edit' ? 'hidden' : '' ?>>
      <div class="glass-panel edit-bio-card">
        <h2>Update Personal Orbit</h2>
        <p class="modal-subtitle">Customize your bio and orbital ring frequency.</p>

        <?php if ($bioFlash): ?>
          <div class="alert alert-success"><?= e($bioFlash) ?></div>
        <?php endif; ?>
        <?php if ($bioError): ?>
          <div class="alert alert-error"><?= e($bioError) ?></div>
        <?php endif; ?>

        <form method="POST" action="profile.php?tab=edit" class="auth-form">
          <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

          <div class="form-group">
            <label for="profileBio" class="field-label">Bio (max 280 chars)</label>
            <textarea
              id="profileBio"
              name="bio"
              rows="3"
              maxlength="280"
              placeholder="Tell fellow orbiters what you're exploring..."
            ><?= e((string) $profileUser['bio']) ?></textarea>
          </div>

          <div class="form-group">
            <span class="field-label">Orbital Ring Color</span>
            <div class="ring-color-picker">
              <?php foreach (SPACE_AVATAR_PALETTE as $item): ?>
                <label class="ring-swatch" style="--swatch-color: <?= e($item['color']) ?>;">
                  <input
                    type="radio"
                    name="avatar_color"
                    value="<?= e($item['color']) ?>"
                    <?= $profileUser['avatar_color'] === $item['color'] ? 'checked' : '' ?>
                  >
                  <span class="swatch-dot"></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Save Orbit Profile</button>
        </form>
      </div>
    </section>
  <?php endif; ?>
</main>

<script>
  window.AG_CONFIG = <?= json_encode($appConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/partials/modals.php'; ?>

<script src="assets/js/app.js"></script>
</body>
</html>
