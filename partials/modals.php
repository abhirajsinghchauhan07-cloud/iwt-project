<?php
/**
 * Antigravity — Shared Modals & Slide-Over Drawers
 * Includes Launch a Thought Modal, Tether Reply Drawer, and Toast Container.
 */

declare(strict_types=1);
?>

<!-- Launch a Thought Modal -->
<div class="modal-overlay" id="launchModal" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="launchModalTitle">
  <div class="modal-card glass-panel">
    <div class="modal-header">
      <div>
        <h2 id="launchModalTitle" class="modal-title">Launch a Thought</h2>
        <p class="modal-subtitle">Release an idea into the Zero-Gravity Orbit</p>
      </div>
      <button type="button" class="icon-close-btn" data-close-modal="launchModal" aria-label="Close modal">&times;</button>
    </div>

    <form id="launchForm" enctype="multipart/form-data">
      <div class="form-group">
        <label for="launchContent" class="field-label">Signal Transmission</label>
        <textarea
          id="launchContent"
          name="content"
          rows="4"
          maxlength="500"
          required
          placeholder="What's drifting through your mind right now?"
        ></textarea>
        <div class="field-footer">
          <span class="hint-text">Clustered automatically by your selected frequency</span>
          <span id="launchCharCount" class="mono-meta">0 / 500</span>
        </div>
      </div>

      <div class="form-group">
        <span class="field-label">Frequency / Vibe Tag</span>
        <div class="vibe-selector" role="radiogroup" aria-label="Select Vibe Frequency">
          <?php foreach (ALLOWED_VIBES as $idx => $vibe):
            $meta = getVibeMeta($vibe);
          ?>
            <label class="vibe-radio-pill" style="--vibe-color: <?= e($meta['color']) ?>;">
              <input type="radio" name="vibe_tag" value="<?= e($vibe) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
              <span><?= e($vibe) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-row-split">
        <div class="form-group">
          <label for="launchImage" class="field-label">Visual Attachment <span class="muted">(optional)</span></label>
          <label class="upload-dropzone" for="launchImage" id="uploadDropzone">
            <input type="file" id="launchImage" name="image" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
            <span id="uploadLabel">Choose image (JPG, PNG, WEBP, GIF • max 4MB)</span>
          </label>
          <div id="imagePreviewWrap" class="image-preview-wrap" hidden>
            <img id="imagePreviewImg" src="" alt="Upload preview">
            <button type="button" id="removeImageBtn" class="btn btn-ghost btn-xs">Remove</button>
          </div>
        </div>

        <div class="form-group ephemeral-box">
          <label class="toggle-switch">
            <input type="checkbox" id="launchEphemeral" name="is_ephemeral" value="1">
            <span class="toggle-track"></span>
            <span class="toggle-copy">
              <strong>Ephemeral Drift (24h)</strong>
              <small>Automatically fades out of orbit after 24 hours</small>
            </span>
          </label>
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" data-close-modal="launchModal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="launchSubmitBtn">
          <span>Launch into Orbit</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Tether (Reply) Slide-Over Drawer -->
<aside class="drawer-overlay" id="tetherDrawer" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="tetherDrawerTitle">
  <div class="drawer-panel glass-panel">
    <div class="drawer-header">
      <div>
        <h2 id="tetherDrawerTitle" class="modal-title">Tether Thread</h2>
        <p class="modal-subtitle mono-meta" id="tetherCoords">Linking thoughts in orbit...</p>
      </div>
      <button type="button" class="icon-close-btn" data-close-drawer="tetherDrawer" aria-label="Close tether drawer">&times;</button>
    </div>

    <div class="drawer-body">
      <div id="tetherParentCard" class="tether-parent-preview"></div>

      <div class="tether-connector" aria-hidden="true">
        <span class="tether-line"></span>
        <span class="tether-node mono-meta">TETHERED SIGNALS</span>
        <span class="tether-line"></span>
      </div>

      <div id="tetherList" class="tether-list"></div>
    </div>

    <div class="drawer-footer">
      <?php if (!empty($currentUser)): ?>
        <form id="tetherForm" class="tether-form">
          <input type="hidden" id="tetherPostId" name="post_id" value="">
          <textarea
            id="tetherInput"
            name="content"
            rows="2"
            maxlength="400"
            required
            placeholder="Link a thought to this orbit..."
          ></textarea>
          <div class="tether-form-bar">
            <span class="mono-meta" id="tetherCharCount">0 / 400</span>
            <button type="submit" class="btn btn-primary btn-sm" id="tetherSubmitBtn">Send Tether</button>
          </div>
        </form>
      <?php else: ?>
        <div class="auth-prompt-bar">
          <span>Sign in to tether replies to this thought.</span>
          <a href="login.php" class="btn btn-primary btn-sm">Sign In</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</aside>

<!-- Toast Notification Stack -->
<div class="toast-container" id="toastContainer" aria-live="polite"></div>
