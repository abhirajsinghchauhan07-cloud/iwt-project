<?php
/**
 * Antigravity — Shared Header Partial
 * Expected optional variables:
 *   $pageTitle (string)
 *   $currentUser (?array)
 *   $showFeedControls (bool)
 */

declare(strict_types=1);

$pageTitle        = $pageTitle ?? 'Antigravity — Zero-Gravity Spatial Feed';
$showFeedControls = $showFeedControls ?? false;
$csrfToken        = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="space-body">
  <!-- Subtle Deep Space Ambient Nebulae -->
  <div class="cosmos-backdrop" aria-hidden="true">
    <div class="nebula nebula-cyan"></div>
    <div class="nebula nebula-violet"></div>
    <div class="nebula nebula-amber"></div>
    <div class="starfield-grid"></div>
  </div>

  <header class="top-nav glass-panel">
    <div class="nav-left">
      <a href="index.php" class="brand-logo" aria-label="Antigravity Home">
        <span class="brand-orb" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="4" fill="currentColor" />
            <ellipse cx="12" cy="12" rx="10" ry="4.5" transform="rotate(-28 12 12)" stroke="currentColor" stroke-width="1.6" />
            <circle cx="19.5" cy="8.5" r="1.6" fill="#FF9E00" />
          </svg>
        </span>
        <span class="brand-text">ANTIGRAVITY</span>
        <span class="telemetry-pill" title="Zero-G Spatial Engine Active">
          <span class="pulse-dot"></span>ZERO-G
        </span>
      </a>
    </div>

    <?php if ($showFeedControls): ?>
      <div class="nav-center">
        <div class="view-switcher" role="group" aria-label="Feed View Mode">
          <button type="button" class="view-btn is-active" id="btnOrbitView" data-view="orbit">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="3"></circle>
              <circle cx="19" cy="5" r="2"></circle>
              <circle cx="5" cy="18" r="2"></circle>
              <path d="M12 2a10 10 0 1 0 10 10"></path>
            </svg>
            <span>Orbit View</span>
          </button>
          <button type="button" class="view-btn" id="btnStreamView" data-view="stream">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
              <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
              <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
            </svg>
            <span>Stream View</span>
          </button>
        </div>
      </div>
    <?php endif; ?>

    <nav class="nav-right" aria-label="User Navigation">
      <?php if (!empty($currentUser)): ?>
        <?php if ($showFeedControls): ?>
          <button type="button" class="btn btn-primary btn-sm nav-launch-btn" data-open-launch>
            <span>+ Launch</span>
          </button>
        <?php else: ?>
          <a href="index.php" class="btn btn-ghost btn-sm">Explore Orbit</a>
        <?php endif; ?>

        <a href="profile.php" class="user-chip" title="Personal Orbit">
          <?= renderAvatarHtml($currentUser, 'sm') ?>
          <span class="user-chip-name">@<?= e($currentUser['username']) ?></span>
        </a>

        <a href="logout.php" class="btn btn-ghost btn-sm" title="Sign Out">Exit</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-ghost btn-sm">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Join Orbit</a>
      <?php endif; ?>
    </nav>
  </header>
