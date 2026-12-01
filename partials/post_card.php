<?php
/**
 * Antigravity — Reusable Thought Card Renderer
 */

declare(strict_types=1);

/**
 * Renders a floating or stream thought card.
 */
function renderPostCard(array $post, string $context = 'orbit'): string
{
    $vibeMeta     = getVibeMeta((string) $post['vibe_tag']);
    $expiryLabel  = !empty($post['is_ephemeral']) ? formatExpiryRemaining($post['expires_at'] ?? null) : null;
    $boostedCls   = !empty($post['has_boosted']) ? 'is-boosted' : '';
    $anchoredCls  = !empty($post['has_anchored']) ? 'is-anchored' : '';
    $searchBlob   = strtolower(
        trim(($post['content'] ?? '') . ' ' . ($post['username'] ?? '') . ' ' . ($post['vibe_tag'] ?? ''))
    );
    $coordLabel   = sprintf('x:%d y:%d', (int) round((float) $post['pos_x']), (int) round((float) $post['pos_y']));
    $cardClass    = $context === 'orbit' ? 'thought-card orbit-card' : 'thought-card stream-card';

    ob_start();
    ?>
    <article
      class="<?= $cardClass ?> vibe-<?= e($vibeMeta['slug']) ?>"
      data-post-id="<?= (int) $post['id'] ?>"
      data-vibe="<?= e($post['vibe_tag']) ?>"
      data-x="<?= e((string) $post['pos_x']) ?>"
      data-y="<?= e((string) $post['pos_y']) ?>"
      data-gravity="<?= (int) $post['gravity_score'] ?>"
      data-search="<?= e($searchBlob) ?>"
      style="--vibe-color: <?= e($vibeMeta['color']) ?>;"
    >
      <header class="card-header">
        <a href="profile.php?u=<?= urlencode((string) $post['username']) ?>" class="card-author">
          <?= renderAvatarHtml($post, 'sm') ?>
          <div class="author-meta">
            <span class="author-handle">@<?= e($post['username']) ?></span>
            <span class="mono-meta">
              <?= e(timeAgo((string) $post['created_at'])) ?>
              <span class="meta-dot">•</span>
              <span class="coord-readout"><?= e($coordLabel) ?></span>
            </span>
          </div>
        </a>
        <span class="vibe-pill" style="--vibe-color: <?= e($vibeMeta['color']) ?>;">
          <?= e($post['vibe_tag']) ?>
        </span>
      </header>

      <div class="card-body">
        <p class="card-text"><?= nl2br(e($post['content'])) ?></p>

        <?php if (!empty($post['image_path'])): ?>
          <div class="card-media">
            <img src="<?= e($post['image_path']) ?>" alt="Thought visual attachment" loading="lazy">
          </div>
        <?php endif; ?>
      </div>

      <?php if ($expiryLabel !== null): ?>
        <div class="ephemeral-banner mono-meta" title="Ephemeral thought drifts away after 24 hours">
          <span class="ephemeral-spark">⏳</span>
          <span>Drifts away: <?= e($expiryLabel) ?></span>
        </div>
      <?php endif; ?>

      <footer class="card-actions">
        <button
          type="button"
          class="action-btn boost-btn <?= $boostedCls ?>"
          data-action="boost"
          data-post-id="<?= (int) $post['id'] ?>"
          aria-pressed="<?= !empty($post['has_boosted']) ? 'true' : 'false' ?>"
          title="Boost Gravity"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 19V5"></path>
            <path d="m5 12 7-7 7 7"></path>
          </svg>
          <span class="action-label">Boost</span>
          <span class="gravity-badge mono-meta" data-gravity-count><?= (int) $post['gravity_score'] ?>G</span>
        </button>

        <button
          type="button"
          class="action-btn tether-btn"
          data-action="tether"
          data-post-id="<?= (int) $post['id'] ?>"
          title="Open Tethers (Replies)"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
          </svg>
          <span class="action-label">Tether</span>
          <span class="tether-count mono-meta" data-tether-count><?= (int) $post['tether_count'] ?></span>
        </button>

        <button
          type="button"
          class="action-btn anchor-btn <?= $anchoredCls ?>"
          data-action="anchor"
          data-post-id="<?= (int) $post['id'] ?>"
          aria-pressed="<?= !empty($post['has_anchored']) ? 'true' : 'false' ?>"
          title="Anchor to Orbit Dock"
        >
          <svg width="15" height="15" viewBox="0 0 24 24" fill="<?= !empty($post['has_anchored']) ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
            <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
          </svg>
          <span class="action-label"><?= !empty($post['has_anchored']) ? 'Anchored' : 'Anchor' ?></span>
        </button>
      </footer>
    </article>
    <?php
    return (string) ob_get_clean();
}
