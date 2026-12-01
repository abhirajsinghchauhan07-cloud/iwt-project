<?php
/**
 * Antigravity — Zero-Gravity Spatial Feed (index.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/partials/post_card.php';

$pdo         = getDB();
$currentUser = currentUser($pdo);
$posts       = fetchFeedPosts($pdo, $currentUser['id'] ?? null);

$vibeMetaMap = [];
foreach (ALLOWED_VIBES as $vibe) {
    $vibeMetaMap[$vibe] = getVibeMeta($vibe);
}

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
    'vibeMeta'        => $vibeMetaMap,
];

$pageTitle        = 'Antigravity — Zero-Gravity Orbit';
$showFeedControls = true;

require __DIR__ . '/partials/header.php';
?>

<main class="feed-shell">
  <!-- Search & Frequency Filter Bar -->
  <section class="filter-bar glass-panel" aria-label="Search and Frequency Filter">
    <div class="search-box">
      <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="11" cy="11" r="8"></circle>
        <path d="m21 21-4.3-4.3"></path>
      </svg>
      <input
        type="search"
        id="searchInput"
        class="search-input"
        placeholder="Search thoughts, @orbiters, or topics..."
        autocomplete="off"
      >
      <button type="button" id="clearSearchBtn" class="clear-search-btn" hidden aria-label="Clear search">&times;</button>
    </div>

    <div class="frequency-pills" role="tablist" aria-label="Filter by Vibe Frequency">
      <button type="button" class="freq-pill is-active" data-filter-vibe="all">
        <span class="freq-dot" style="background: #E2E8F0;"></span>
        All Frequencies
      </button>
      <?php foreach (ALLOWED_VIBES as $vibe):
        $meta = $vibeMetaMap[$vibe];
      ?>
        <button
          type="button"
          class="freq-pill"
          data-filter-vibe="<?= e($vibe) ?>"
          style="--vibe-color: <?= e($meta['color']) ?>;"
        >
          <span class="freq-dot" style="background: <?= e($meta['color']) ?>;"></span>
          <?= e($vibe) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <div class="feed-telemetry mono-meta">
      <span id="visibleCount"><?= count($posts) ?></span> thoughts in orbit
    </div>
  </section>

  <!-- View 1: Orbit View (Interactive 2D Physics Canvas) -->
  <section id="orbitViewport" class="orbit-viewport" aria-label="Zero-Gravity Orbit Spatial Canvas">
    <div id="orbitWorld" class="orbit-world">
      <!-- Subtle Cluster Nebula Markers -->
      <?php foreach ($vibeMetaMap as $vibe => $meta): ?>
        <div
          class="cluster-halo"
          style="left: <?= (int) $meta['cx'] ?>px; top: <?= (int) $meta['cy'] ?>px; --vibe-color: <?= e($meta['color']) ?>;"
          aria-hidden="true"
        >
          <span class="cluster-label mono-meta"><?= e($vibe) ?> SECTOR</span>
        </div>
      <?php endforeach; ?>

      <!-- Floating Post Cards -->
      <div id="orbitCardsLayer" class="orbit-cards-layer">
        <?php foreach ($posts as $post): ?>
          <?= renderPostCard($post, 'orbit') ?>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Spatial HUD Controls -->
    <div class="orbit-hud glass-panel">
      <span class="hud-coords mono-meta" id="hudCoords">PAN 0, 0</span>
      <button type="button" class="btn btn-ghost btn-xs" id="btnRecenterOrbit" title="Recenter Orbit Camera">
        Recenter
      </button>
      <button type="button" class="btn btn-ghost btn-xs" id="btnClusterOrbit" title="Re-align posts by Vibe Cluster">
        Cluster
      </button>
    </div>

    <div class="orbit-hint mono-meta">
      Drag background to pan • Drag cards with inertia • Hover to repel
    </div>
  </section>

  <!-- View 2: Stream View (Responsive Masonry / Grid) -->
  <section id="streamView" class="stream-view" hidden aria-label="Stream Grid View">
    <?php if (empty($posts)): ?>
      <div class="empty-state glass-panel">
        <h3>Space is quiet right now</h3>
        <p>Be the first to launch a thought into Zero-Gravity Orbit.</p>
      </div>
    <?php endif; ?>
    <div id="streamGrid" class="stream-grid">
      <?php foreach ($posts as $post): ?>
        <?= renderPostCard($post, 'stream') ?>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Floating + Launch Button -->
  <?php if ($currentUser): ?>
    <button type="button" class="launch-fab" id="launchFab" data-open-launch aria-label="Launch a Thought">
      <span class="fab-plus">+</span>
      <span class="fab-text">Launch</span>
    </button>
  <?php else: ?>
    <a href="login.php" class="launch-fab" title="Sign in to launch a thought">
      <span class="fab-plus">+</span>
      <span class="fab-text">Launch</span>
    </a>
  <?php endif; ?>
</main>

<script>
  window.AG_CONFIG = <?= json_encode($appConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/partials/modals.php'; ?>

<script src="assets/js/physics.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
