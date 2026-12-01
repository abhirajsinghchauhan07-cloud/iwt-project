/**
 * Antigravity — Main Frontend Controller
 * Handles Dual View Switcher, Search & Frequency Filtering,
 * AJAX Gravity Actions (Boost, Anchor, Tether, Launch), and Profile Tabs.
 */

(() => {
  'use strict';

  const config = window.AG_CONFIG || {
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
    isAuthenticated: false,
    user: null,
    vibeMeta: {},
  };

  let orbitEngine = null;
  let activeView = 'orbit';
  let activeVibeFilter = 'all';
  let searchQuery = '';

  /* ==========================================================================
     Toast Helper
     ========================================================================== */
  function showToast(message, isError = false) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast${isError ? ' toast-error' : ''}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(8px)';
      toast.style.transition = '180ms ease';
      setTimeout(() => toast.remove(), 200);
    }, 3000);
  }

  /* ==========================================================================
     Safe JSON Fetch Helper
     ========================================================================== */
  async function apiRequest(url, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('X-CSRF-TOKEN', config.csrfToken);

    const response = await fetch(url, {
      ...options,
      headers,
      credentials: 'same-origin',
    });

    const data = await response.json().catch(() => ({
      ok: false,
      error: 'Unexpected server response.',
    }));

    if (!response.ok || !data.ok) {
      throw new Error(data.error || `Request failed (${response.status})`);
    }

    return data;
  }

  /* ==========================================================================
     Dual View Switcher (Orbit View vs Stream View)
     ========================================================================== */
  function setViewMode(mode) {
    const orbitViewport = document.getElementById('orbitViewport');
    const streamView = document.getElementById('streamView');
    const btnOrbit = document.getElementById('btnOrbitView');
    const btnStream = document.getElementById('btnStreamView');

    if (!orbitViewport || !streamView) return;

    activeView = mode === 'stream' ? 'stream' : 'orbit';

    if (activeView === 'orbit') {
      orbitViewport.hidden = false;
      streamView.hidden = true;
      btnOrbit?.classList.add('is-active');
      btnStream?.classList.remove('is-active');
      orbitEngine?.setPaused(false);
    } else {
      orbitViewport.hidden = true;
      streamView.hidden = false;
      btnStream?.classList.add('is-active');
      btnOrbit?.classList.remove('is-active');
      orbitEngine?.setPaused(true);
    }

    try {
      localStorage.setItem('ag_view_mode', activeView);
    } catch (_) {
      // Ignore storage failures in restricted contexts
    }
  }

  function initFeedViewAndPhysics() {
    const orbitViewport = document.getElementById('orbitViewport');
    const orbitWorld = document.getElementById('orbitWorld');
    const orbitCardsLayer = document.getElementById('orbitCardsLayer');

    if (orbitViewport && orbitWorld && orbitCardsLayer && window.ZeroGravityOrbit) {
      orbitEngine = new window.ZeroGravityOrbit({
        viewport: orbitViewport,
        world: orbitWorld,
        cardsLayer: orbitCardsLayer,
        hudCoords: document.getElementById('hudCoords'),
        vibeMeta: config.vibeMeta || {},
      });
    }

    const btnOrbit = document.getElementById('btnOrbitView');
    const btnStream = document.getElementById('btnStreamView');
    btnOrbit?.addEventListener('click', () => setViewMode('orbit'));
    btnStream?.addEventListener('click', () => setViewMode('stream'));

    document.getElementById('btnRecenterOrbit')?.addEventListener('click', () => {
      orbitEngine?.recenter(true);
    });

    document.getElementById('btnClusterOrbit')?.addEventListener('click', () => {
      orbitEngine?.clusterByVibe();
      showToast('Posts aligned to Vibe Sectors');
    });

    let savedMode = null;
    try {
      savedMode = localStorage.getItem('ag_view_mode');
    } catch (_) {
      savedMode = null;
    }

    if (savedMode === 'stream' || (!savedMode && window.innerWidth < 768)) {
      setViewMode('stream');
    } else {
      setViewMode('orbit');
    }
  }

  /* ==========================================================================
     Search & Frequency Filter (Magnetize / Dim in Orbit, Filter in Stream)
     ========================================================================== */
  function applyFilters() {
    const query = searchQuery.trim().toLowerCase();
    const isFiltering = query !== '' || activeVibeFilter !== 'all';

    const orbitCards = document.querySelectorAll('#orbitCardsLayer .thought-card');
    const streamCards = document.querySelectorAll('#streamGrid .thought-card');
    let matchCount = 0;

    const matchesCard = (card) => {
      const vibeOk = activeVibeFilter === 'all' || card.dataset.vibe === activeVibeFilter;
      const searchBlob = card.dataset.search || '';
      const queryOk = query === '' || searchBlob.includes(query);
      return vibeOk && queryOk;
    };

    orbitCards.forEach((card) => {
      const matched = matchesCard(card);
      if (matched) matchCount++;

      card.classList.toggle('is-magnetized', isFiltering && matched);
      card.classList.toggle('is-dimmed', isFiltering && !matched);
    });

    streamCards.forEach((card) => {
      const matched = matchesCard(card);
      card.hidden = !matched;
      card.classList.toggle('is-magnetized', isFiltering && matched);
    });

    // If Orbit View isn't present (e.g., future reuse), fall back to counting stream cards
    if (orbitCards.length === 0 && streamCards.length > 0) {
      matchCount = Array.from(streamCards).filter((c) => !c.hidden).length;
    }

    const visibleCountEl = document.getElementById('visibleCount');
    if (visibleCountEl) {
      visibleCountEl.textContent = String(matchCount);
    }
  }

  function initSearchAndFilters() {
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearSearchBtn');
    const pills = document.querySelectorAll('[data-filter-vibe]');

    searchInput?.addEventListener('input', () => {
      searchQuery = searchInput.value;
      if (clearBtn) {
        clearBtn.hidden = searchQuery.length === 0;
      }
      applyFilters();
    });

    clearBtn?.addEventListener('click', () => {
      if (!searchInput) return;
      searchInput.value = '';
      searchQuery = '';
      clearBtn.hidden = true;
      applyFilters();
      searchInput.focus();
    });

    pills.forEach((pill) => {
      pill.addEventListener('click', () => {
        pills.forEach((p) => p.classList.remove('is-active'));
        pill.classList.add('is-active');
        activeVibeFilter = pill.dataset.filterVibe || 'all';
        applyFilters();
      });
    });
  }

  /* ==========================================================================
     AJAX Actions: Boost, Anchor, Tether
     ========================================================================== */
  async function handleBoost(postId) {
    if (!config.isAuthenticated) {
      showToast('Sign in to boost thoughts into higher orbit', true);
      return;
    }

    try {
      const data = await apiRequest('api/boost.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId }),
      });

      document.querySelectorAll(`.thought-card[data-post-id="${postId}"]`).forEach((card) => {
        card.dataset.gravity = String(data.gravity_score);
        const btn = card.querySelector('.boost-btn');
        const badge = card.querySelector('[data-gravity-count]');
        if (btn) {
          btn.classList.toggle('is-boosted', Boolean(data.boosted));
          btn.setAttribute('aria-pressed', data.boosted ? 'true' : 'false');
        }
        if (badge) {
          badge.textContent = `${data.gravity_score}G`;
        }
      });

      if (data.boosted) {
        orbitEngine?.thrustCard(postId);
      }
    } catch (err) {
      showToast(err.message, true);
    }
  }

  async function handleAnchor(postId) {
    if (!config.isAuthenticated) {
      showToast('Sign in to anchor thoughts to your Orbit Dock', true);
      return;
    }

    try {
      const data = await apiRequest('api/anchor.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId }),
      });

      document.querySelectorAll(`.thought-card[data-post-id="${postId}"]`).forEach((card) => {
        const btn = card.querySelector('.anchor-btn');
        if (!btn) return;
        btn.classList.toggle('is-anchored', Boolean(data.anchored));
        btn.setAttribute('aria-pressed', data.anchored ? 'true' : 'false');

        const label = btn.querySelector('.action-label');
        const svg = btn.querySelector('svg');
        if (label) label.textContent = data.anchored ? 'Anchored' : 'Anchor';
        if (svg) svg.setAttribute('fill', data.anchored ? 'currentColor' : 'none');
      });

      showToast(data.anchored ? 'Anchored to your Orbit Dock' : 'Released from Orbit Dock');
    } catch (err) {
      showToast(err.message, true);
    }
  }

  /* ==========================================================================
     Tether Slide-Over Drawer
     ========================================================================== */
  function buildAvatarNode(userObj, size = 'sm') {
    const span = document.createElement('span');
    span.className = `orbit-avatar avatar-${size} ${userObj.avatar_ring || 'ring-cyan'}`;
    span.style.setProperty('--avatar-color', userObj.avatar_color || '#00F5D4');
    span.setAttribute('aria-hidden', 'true');

    const inner = document.createElement('span');
    inner.textContent = userObj.initials || 'AG';
    span.appendChild(inner);
    return span;
  }

  function renderTetherItem(tether) {
    const item = document.createElement('div');
    item.className = 'tether-item';

    const head = document.createElement('div');
    head.className = 'tether-item-head';

    const userWrap = document.createElement('div');
    userWrap.className = 'tether-item-user';
    userWrap.appendChild(buildAvatarNode(tether, 'sm'));

    const handle = document.createElement('span');
    handle.textContent = `@${tether.username}`;
    userWrap.appendChild(handle);

    const time = document.createElement('span');
    time.className = 'mono-meta';
    time.textContent = tether.time_ago;

    head.appendChild(userWrap);
    head.appendChild(time);

    const text = document.createElement('p');
    text.className = 'tether-item-text';
    text.textContent = tether.content;

    item.appendChild(head);
    item.appendChild(text);
    return item;
  }

  async function openTetherDrawer(postId) {
    const drawer = document.getElementById('tetherDrawer');
    const parentPreview = document.getElementById('tetherParentCard');
    const tetherList = document.getElementById('tetherList');
    const coordsEl = document.getElementById('tetherCoords');
    const hiddenPostId = document.getElementById('tetherPostId');

    if (!drawer || !parentPreview || !tetherList) return;

    drawer.hidden = false;
    drawer.setAttribute('aria-hidden', 'false');
    parentPreview.innerHTML = '<p class="mono-meta">Locking onto orbital signal...</p>';
    tetherList.innerHTML = '';

    if (hiddenPostId) {
      hiddenPostId.value = String(postId);
    }

    try {
      const data = await apiRequest(`api/tether.php?post_id=${encodeURIComponent(postId)}`, {
        method: 'GET',
      });

      const { post, tethers } = data;
      if (coordsEl) {
        coordsEl.textContent = `SIGNAL #${post.id} • x:${Math.round(post.pos_x)} y:${Math.round(post.pos_y)}`;
      }

      parentPreview.innerHTML = '';
      const head = document.createElement('div');
      head.className = 'card-header';

      const authorWrap = document.createElement('div');
      authorWrap.className = 'card-author';
      authorWrap.appendChild(buildAvatarNode(post, 'sm'));

      const meta = document.createElement('div');
      meta.className = 'author-meta';
      const h = document.createElement('span');
      h.className = 'author-handle';
      h.textContent = `@${post.username}`;
      const tm = document.createElement('span');
      tm.className = 'mono-meta';
      tm.textContent = `${post.time_ago} • ${post.gravity_score}G`;
      meta.appendChild(h);
      meta.appendChild(tm);
      authorWrap.appendChild(meta);

      const pill = document.createElement('span');
      pill.className = 'vibe-pill';
      pill.style.setProperty('--vibe-color', post.vibe_color || '#00F5D4');
      pill.textContent = post.vibe_tag;

      head.appendChild(authorWrap);
      head.appendChild(pill);

      const p = document.createElement('p');
      p.className = 'card-text';
      p.style.marginTop = '0.6rem';
      p.textContent = post.content;

      parentPreview.appendChild(head);
      parentPreview.appendChild(p);

      if (tethers.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'mono-meta';
        empty.style.textAlign = 'center';
        empty.style.padding = '1rem 0';
        empty.textContent = 'No tethers attached yet. Start the thread below.';
        tetherList.appendChild(empty);
      } else {
        tethers.forEach((t) => tetherList.appendChild(renderTetherItem(t)));
      }
    } catch (err) {
      parentPreview.innerHTML = '';
      showToast(err.message, true);
      closeOverlay('tetherDrawer');
    }
  }

  function initTetherForm() {
    const form = document.getElementById('tetherForm');
    const input = document.getElementById('tetherInput');
    const count = document.getElementById('tetherCharCount');
    const submitBtn = document.getElementById('tetherSubmitBtn');

    input?.addEventListener('input', () => {
      if (count) count.textContent = `${input.value.length} / 400`;
    });

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const postId = Number(document.getElementById('tetherPostId')?.value || 0);
      const content = input?.value.trim() || '';
      if (!postId || !content) return;

      submitBtn.disabled = true;
      try {
        const data = await apiRequest('api/tether.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ post_id: postId, content }),
        });

        const list = document.getElementById('tetherList');
        if (list) {
          const emptyMsg = list.querySelector('p.mono-meta');
          if (emptyMsg && list.children.length === 1) {
            list.innerHTML = '';
          }
          list.appendChild(renderTetherItem(data.tether));
          list.scrollTop = list.scrollHeight;
        }

        document.querySelectorAll(`.thought-card[data-post-id="${postId}"] [data-tether-count]`).forEach((el) => {
          el.textContent = String(data.tether_count);
        });

        input.value = '';
        if (count) count.textContent = '0 / 400';
        showToast('Tether linked to thought');
      } catch (err) {
        showToast(err.message, true);
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  /* ==========================================================================
     Dynamic Post Card Builder (After Creating a Post Without Reload)
     ========================================================================== */
  function createCardElement(post, context = 'orbit') {
    const article = document.createElement('article');
    article.className = `thought-card ${context === 'orbit' ? 'orbit-card' : 'stream-card'} vibe-${post.vibe_slug}`;
    article.dataset.postId = String(post.id);
    article.dataset.vibe = post.vibe_tag;
    article.dataset.x = String(post.pos_x);
    article.dataset.y = String(post.pos_y);
    article.dataset.gravity = String(post.gravity_score);
    article.dataset.search = `${post.content} ${post.username} ${post.vibe_tag}`.toLowerCase();
    article.style.setProperty('--vibe-color', post.vibe_color || '#00F5D4');

    const header = document.createElement('header');
    header.className = 'card-header';

    const authorLink = document.createElement('a');
    authorLink.href = `profile.php?u=${encodeURIComponent(post.username)}`;
    authorLink.className = 'card-author';
    authorLink.appendChild(buildAvatarNode(post, 'sm'));

    const authorMeta = document.createElement('div');
    authorMeta.className = 'author-meta';

    const handle = document.createElement('span');
    handle.className = 'author-handle';
    handle.textContent = `@${post.username}`;

    const mono = document.createElement('span');
    mono.className = 'mono-meta';
    mono.appendChild(document.createTextNode(`${post.time_ago} `));
    const dot = document.createElement('span');
    dot.className = 'meta-dot';
    dot.textContent = '•';
    const coord = document.createElement('span');
    coord.className = 'coord-readout';
    coord.textContent = `x:${Math.round(post.pos_x)} y:${Math.round(post.pos_y)}`;
    mono.appendChild(dot);
    mono.appendChild(document.createTextNode(' '));
    mono.appendChild(coord);

    authorMeta.appendChild(handle);
    authorMeta.appendChild(mono);
    authorLink.appendChild(authorMeta);

    const vibePill = document.createElement('span');
    vibePill.className = 'vibe-pill';
    vibePill.style.setProperty('--vibe-color', post.vibe_color || '#00F5D4');
    vibePill.textContent = post.vibe_tag;

    header.appendChild(authorLink);
    header.appendChild(vibePill);
    article.appendChild(header);

    const body = document.createElement('div');
    body.className = 'card-body';

    const textP = document.createElement('p');
    textP.className = 'card-text';
    textP.textContent = post.content;
    body.appendChild(textP);

    if (post.image_path) {
      const media = document.createElement('div');
      media.className = 'card-media';
      const img = document.createElement('img');
      img.src = post.image_path;
      img.alt = 'Thought visual attachment';
      media.appendChild(img);
      body.appendChild(media);
    }

    article.appendChild(body);

    if (post.is_ephemeral && post.expires_label) {
      const eph = document.createElement('div');
      eph.className = 'ephemeral-banner mono-meta';
      eph.innerHTML = `<span class="ephemeral-spark">⏳</span>`;
      const span = document.createElement('span');
      span.textContent = `Drifts away: ${post.expires_label}`;
      eph.appendChild(span);
      article.appendChild(eph);
    }

    const footer = document.createElement('footer');
    footer.className = 'card-actions';
    footer.innerHTML = `
      <button type="button" class="action-btn boost-btn" data-action="boost" data-post-id="${post.id}" aria-pressed="false" title="Boost Gravity">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 19V5"></path><path d="m5 12 7-7 7 7"></path>
        </svg>
        <span class="action-label">Boost</span>
        <span class="gravity-badge mono-meta" data-gravity-count>0G</span>
      </button>
      <button type="button" class="action-btn tether-btn" data-action="tether" data-post-id="${post.id}" title="Open Tethers (Replies)">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
          <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
        </svg>
        <span class="action-label">Tether</span>
        <span class="tether-count mono-meta" data-tether-count>0</span>
      </button>
      <button type="button" class="action-btn anchor-btn" data-action="anchor" data-post-id="${post.id}" aria-pressed="false" title="Anchor to Orbit Dock">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
        </svg>
        <span class="action-label">Anchor</span>
      </button>
    `;

    article.appendChild(footer);
    return article;
  }

  /* ==========================================================================
     Launch a Thought Modal
     ========================================================================== */
  function openOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.hidden = false;
    el.setAttribute('aria-hidden', 'false');
  }

  function closeOverlay(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.hidden = true;
    el.setAttribute('aria-hidden', 'true');
  }

  function initLaunchModal() {
    const launchForm = document.getElementById('launchForm');
    const contentInput = document.getElementById('launchContent');
    const charCount = document.getElementById('launchCharCount');
    const fileInput = document.getElementById('launchImage');
    const previewWrap = document.getElementById('imagePreviewWrap');
    const previewImg = document.getElementById('imagePreviewImg');
    const removeImgBtn = document.getElementById('removeImageBtn');
    const uploadLabel = document.getElementById('uploadLabel');
    const submitBtn = document.getElementById('launchSubmitBtn');

    document.querySelectorAll('[data-open-launch]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!config.isAuthenticated) {
          window.location.href = 'login.php';
          return;
        }
        openOverlay('launchModal');
        setTimeout(() => contentInput?.focus(), 60);
      });
    });

    contentInput?.addEventListener('input', () => {
      if (charCount) {
        charCount.textContent = `${contentInput.value.length} / 500`;
      }
    });

    fileInput?.addEventListener('change', () => {
      const file = fileInput.files?.[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        if (previewImg) previewImg.src = String(ev.target?.result || '');
        if (previewWrap) previewWrap.hidden = false;
        if (uploadLabel) uploadLabel.textContent = file.name;
      };
      reader.readAsDataURL(file);
    });

    removeImgBtn?.addEventListener('click', () => {
      if (fileInput) fileInput.value = '';
      if (previewImg) previewImg.src = '';
      if (previewWrap) previewWrap.hidden = true;
      if (uploadLabel) uploadLabel.textContent = 'Choose image (JPG, PNG, WEBP, GIF • max 4MB)';
    });

    launchForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!launchForm.checkValidity()) {
        launchForm.reportValidity();
        return;
      }

      submitBtn.disabled = true;
      const formData = new FormData(launchForm);
      formData.set('csrf_token', config.csrfToken);

      try {
        const data = await apiRequest('api/create_post.php', {
          method: 'POST',
          body: formData,
        });

        const orbitLayer = document.getElementById('orbitCardsLayer');
        const streamGrid = document.getElementById('streamGrid');

        if (orbitLayer) {
          const orbitCard = createCardElement(data.post, 'orbit');
          orbitLayer.appendChild(orbitCard);
          orbitEngine?.registerCard(orbitCard, true);
        }

        if (streamGrid) {
          const streamCard = createCardElement(data.post, 'stream');
          streamGrid.prepend(streamCard);
        }

        applyFilters();
        launchForm.reset();
        if (charCount) charCount.textContent = '0 / 500';
        removeImgBtn?.click();
        closeOverlay('launchModal');
        showToast('Thought launched into Zero-Gravity Orbit!');
      } catch (err) {
        showToast(err.message, true);
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  /* ==========================================================================
     Profile Tabs & Global Event Delegation
     ========================================================================== */
  function initProfileTabs() {
    const tabBtns = document.querySelectorAll('[data-profile-tab]');
    const panels = document.querySelectorAll('[data-tab-panel]');
    if (tabBtns.length === 0) return;

    tabBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.profileTab;
        tabBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        panels.forEach((p) => {
          p.hidden = p.dataset.tabPanel !== target;
        });
      });
    });
  }

  function initGlobalEvents() {
    document.addEventListener('click', (e) => {
      const actionBtn = e.target.closest('[data-action][data-post-id]');
      if (actionBtn) {
        const action = actionBtn.dataset.action;
        const postId = Number(actionBtn.dataset.postId);

        if (action === 'boost') handleBoost(postId);
        if (action === 'anchor') handleAnchor(postId);
        if (action === 'tether') openTetherDrawer(postId);
        return;
      }

      const closeModalBtn = e.target.closest('[data-close-modal]');
      if (closeModalBtn) {
        closeOverlay(closeModalBtn.dataset.closeModal);
        return;
      }

      const closeDrawerBtn = e.target.closest('[data-close-drawer]');
      if (closeDrawerBtn) {
        closeOverlay(closeDrawerBtn.dataset.closeDrawer);
        return;
      }

      if (e.target.classList.contains('modal-overlay') || e.target.classList.contains('drawer-overlay')) {
        closeOverlay(e.target.id);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeOverlay('launchModal');
        closeOverlay('tetherDrawer');
      }
    });
  }

  /* ==========================================================================
     Boot
     ========================================================================== */
  document.addEventListener('DOMContentLoaded', () => {
    initFeedViewAndPhysics();
    initSearchAndFilters();
    initLaunchModal();
    initTetherForm();
    initProfileTabs();
    initGlobalEvents();
  });
})();
