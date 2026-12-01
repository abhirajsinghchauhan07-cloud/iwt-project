/**
 * Antigravity — Zero-Gravity 2D Spatial Physics Engine
 * Handles gentle bobbing, drag-and-drop inertia, hover repulsion,
 * upward boost thrust, and pannable 2D cosmos navigation via requestAnimationFrame.
 */

class ZeroGravityOrbit {
  constructor(options) {
    this.viewport = options.viewport;
    this.world = options.world;
    this.cardsLayer = options.cardsLayer;
    this.hudCoords = options.hudCoords || null;
    this.vibeMeta = options.vibeMeta || {};

    this.bodies = [];
    this.panX = -80;
    this.panY = -40;
    this.panVx = 0;
    this.panVy = 0;

    this.isPanning = false;
    this.panStartPointer = { x: 0, y: 0 };
    this.panStartOffset = { x: 0, y: 0 };
    this.lastPanSample = { x: 0, y: 0, t: 0 };

    this.activeDrag = null;
    this.hoveredBody = null;
    this.rafId = null;
    this.paused = false;
    this.startTime = performance.now();

    this.bounds = {
      minX: 40,
      maxX: 1640,
      minY: 40,
      maxY: 960,
    };

    this._initExistingCards();
    this._bindViewportPan();
    this.recenter(false);
    this.start();
  }

  _initExistingCards() {
    const cards = this.cardsLayer.querySelectorAll('.orbit-card');
    cards.forEach((card) => this.registerCard(card, false));
  }

  registerCard(el, announce = true) {
    const postId = Number(el.dataset.postId);
    if (this.bodies.some((b) => b.postId === postId)) {
      return;
    }

    const baseX = parseFloat(el.dataset.x) || 300;
    const baseY = parseFloat(el.dataset.y) || 240;

    const body = {
      postId,
      el,
      vibe: el.dataset.vibe || '#DeepThoughts',
      x: baseX,
      y: baseY,
      anchorX: baseX,
      anchorY: baseY,
      vx: announce ? (Math.random() - 0.5) * 1.4 : 0,
      vy: announce ? -2.2 : 0,
      targetX: null,
      targetY: null,
      phase: Math.random() * Math.PI * 2,
      bobSpeed: 0.0011 + Math.random() * 0.0007,
      bobAmpX: 4 + Math.random() * 5,
      bobAmpY: 6 + Math.random() * 6,
      scale: announce ? 0.92 : 1,
      isDragging: false,
      isHovered: false,
      didDragMove: false,
    };

    this.bodies.push(body);
    this._bindCardEvents(body);
    this._applyCardTransform(body, 0, 0);
  }

  _bindCardEvents(body) {
    const { el } = body;

    el.addEventListener('pointerenter', () => {
      body.isHovered = true;
      this.hoveredBody = body;
    });

    el.addEventListener('pointerleave', () => {
      body.isHovered = false;
      if (this.hoveredBody === body) {
        this.hoveredBody = null;
      }
    });

    el.addEventListener('pointerdown', (e) => {
      // Allow buttons and links inside the card to work normally
      if (e.target.closest('button, a, input, textarea')) {
        return;
      }

      e.stopPropagation();
      el.setPointerCapture(e.pointerId);

      body.isDragging = true;
      body.didDragMove = false;
      body.targetX = null;
      body.targetY = null;
      body.vx = 0;
      body.vy = 0;
      el.classList.add('is-dragging');

      this.activeDrag = {
        body,
        pointerId: e.pointerId,
        startX: e.clientX,
        startY: e.clientY,
        originX: body.x,
        originY: body.y,
        lastX: e.clientX,
        lastY: e.clientY,
        lastTime: performance.now(),
      };
    });

    el.addEventListener('pointermove', (e) => {
      if (!this.activeDrag || this.activeDrag.body !== body || e.pointerId !== this.activeDrag.pointerId) {
        return;
      }

      const dx = e.clientX - this.activeDrag.startX;
      const dy = e.clientY - this.activeDrag.startY;

      if (Math.hypot(dx, dy) > 4) {
        body.didDragMove = true;
      }

      const now = performance.now();
      const dt = Math.max(8, now - this.activeDrag.lastTime);
      const stepVx = ((e.clientX - this.activeDrag.lastX) / dt) * 16;
      const stepVy = ((e.clientY - this.activeDrag.lastY) / dt) * 16;

      body.vx = stepVx * 0.75 + body.vx * 0.25;
      body.vy = stepVy * 0.75 + body.vy * 0.25;

      body.x = this._clamp(this.activeDrag.originX + dx, this.bounds.minX, this.bounds.maxX);
      body.y = this._clamp(this.activeDrag.originY + dy, this.bounds.minY, this.bounds.maxY);
      body.anchorX = body.x;
      body.anchorY = body.y;

      this.activeDrag.lastX = e.clientX;
      this.activeDrag.lastY = e.clientY;
      this.activeDrag.lastTime = now;

      this._updateCardCoordReadout(body);
    });

    const endDrag = (e) => {
      if (!this.activeDrag || this.activeDrag.body !== body || e.pointerId !== this.activeDrag.pointerId) {
        return;
      }

      if (el.hasPointerCapture(e.pointerId)) {
        el.releasePointerCapture(e.pointerId);
      }

      body.isDragging = false;
      el.classList.remove('is-dragging');
      // Clamp release inertia
      body.vx = this._clamp(body.vx, -24, 24);
      body.vy = this._clamp(body.vy, -24, 24);
      this.activeDrag = null;
    };

    el.addEventListener('pointerup', endDrag);
    el.addEventListener('pointercancel', endDrag);
  }

  _bindViewportPan() {
    this.viewport.addEventListener('pointerdown', (e) => {
      if (e.target.closest('.orbit-card, .orbit-hud, button, a')) {
        return;
      }

      this.isPanning = true;
      this.panVx = 0;
      this.panVy = 0;
      this.viewport.classList.add('is-panning');
      this.viewport.setPointerCapture(e.pointerId);

      this.panStartPointer = { x: e.clientX, y: e.clientY };
      this.panStartOffset = { x: this.panX, y: this.panY };
      this.lastPanSample = { x: e.clientX, y: e.clientY, t: performance.now() };
    });

    this.viewport.addEventListener('pointermove', (e) => {
      if (!this.isPanning) return;

      const dx = e.clientX - this.panStartPointer.x;
      const dy = e.clientY - this.panStartPointer.y;
      const now = performance.now();
      const dt = Math.max(8, now - this.lastPanSample.t);

      this.panVx = ((e.clientX - this.lastPanSample.x) / dt) * 14;
      this.panVy = ((e.clientY - this.lastPanSample.y) / dt) * 14;

      this.panX = this.panStartOffset.x + dx;
      this.panY = this.panStartOffset.y + dy;
      this._clampPan();

      this.lastPanSample = { x: e.clientX, y: e.clientY, t: now };
      this._applyWorldTransform();
    });

    const endPan = (e) => {
      if (!this.isPanning) return;
      if (this.viewport.hasPointerCapture(e.pointerId)) {
        this.viewport.releasePointerCapture(e.pointerId);
      }
      this.isPanning = false;
      this.viewport.classList.remove('is-panning');
    };

    this.viewport.addEventListener('pointerup', endPan);
    this.viewport.addEventListener('pointercancel', endPan);

    // Smooth wheel / trackpad spatial panning
    this.viewport.addEventListener('wheel', (e) => {
      e.preventDefault();
      this.panX -= e.deltaX * 0.85;
      this.panY -= e.deltaY * 0.85;
      this._clampPan();
      this._applyWorldTransform();
    }, { passive: false });
  }

  _clampPan() {
    const vw = this.viewport.clientWidth || 1200;
    const vh = this.viewport.clientHeight || 640;
    this.panX = this._clamp(this.panX, vw - 2020, 140);
    this.panY = this._clamp(this.panY, vh - 1220, 120);
  }

  _applyWorldTransform() {
    this.world.style.transform = `translate3d(${this.panX.toFixed(1)}px, ${this.panY.toFixed(1)}px, 0)`;
    if (this.hudCoords) {
      this.hudCoords.textContent = `PAN ${Math.round(-this.panX)}, ${Math.round(-this.panY)}`;
    }
  }

  _applyCardTransform(body, bobX, bobY) {
    const drawX = body.x + bobX;
    const drawY = body.y + bobY;
    body.el.style.transform = `translate3d(${drawX.toFixed(2)}px, ${drawY.toFixed(2)}px, 0) scale(${body.scale.toFixed(3)})`;
  }

  _updateCardCoordReadout(body) {
    const readout = body.el.querySelector('.coord-readout');
    if (readout) {
      readout.textContent = `x:${Math.round(body.x)} y:${Math.round(body.y)}`;
    }
  }

  /**
   * Applies upward thrust animation & physics impulse when a post is boosted.
   */
  thrustCard(postId) {
    const body = this.bodies.find((b) => b.postId === Number(postId));
    if (!body) return;

    body.vy -= 5.8;
    body.vx += (Math.random() - 0.5) * 1.6;
    body.scale = 1.06;
    body.el.classList.add('is-boosting');
    setTimeout(() => body.el.classList.remove('is-boosting'), 750);
  }

  /**
   * Smoothly guides cards back toward their Vibe Sector cluster centers.
   */
  clusterByVibe() {
    const groups = {};
    this.bodies.forEach((b) => {
      if (!groups[b.vibe]) groups[b.vibe] = [];
      groups[b.vibe].push(b);
    });

    Object.entries(groups).forEach(([vibe, list]) => {
      const meta = this.vibeMeta[vibe] || { cx: 800, cy: 480 };
      const count = list.length;

      list.forEach((body, idx) => {
        const angle = (idx / Math.max(1, count)) * Math.PI * 2 + 0.4;
        const radius = count === 1 ? 0 : 120 + (idx % 2) * 85;
        body.targetX = this._clamp(meta.cx + Math.cos(angle) * radius - 155, this.bounds.minX, this.bounds.maxX);
        body.targetY = this._clamp(meta.cy + Math.sin(angle) * radius - 90, this.bounds.minY, this.bounds.maxY);
      });
    });

    this.recenter(true);
  }

  /**
   * Recenters the camera over the active spatial field.
   */
  recenter(smooth = true) {
    const vw = this.viewport.clientWidth || 1200;
    const vh = this.viewport.clientHeight || 640;

    let avgX = 820;
    let avgY = 420;
    if (this.bodies.length > 0) {
      avgX = this.bodies.reduce((sum, b) => sum + b.x, 0) / this.bodies.length + 150;
      avgY = this.bodies.reduce((sum, b) => sum + b.y, 0) / this.bodies.length + 90;
    }

    const targetPanX = vw / 2 - avgX;
    const targetPanY = vh / 2 - avgY;

    if (!smooth) {
      this.panX = targetPanX;
      this.panY = targetPanY;
      this._clampPan();
      this._applyWorldTransform();
      return;
    }

    this.panVx = (targetPanX - this.panX) * 0.14;
    this.panVy = (targetPanY - this.panY) * 0.14;
  }

  setPaused(paused) {
    this.paused = paused;
  }

  start() {
    if (this.rafId !== null) return;

    const tick = (now) => {
      this.rafId = requestAnimationFrame(tick);
      if (this.paused) return;

      const elapsed = now - this.startTime;

      // Inertial world panning
      if (!this.isPanning && (Math.abs(this.panVx) > 0.05 || Math.abs(this.panVy) > 0.05)) {
        this.panX += this.panVx;
        this.panY += this.panVy;
        this.panVx *= 0.91;
        this.panVy *= 0.91;
        this._clampPan();
        this._applyWorldTransform();
      }

      // Card physics step
      for (let i = 0; i < this.bodies.length; i++) {
        const body = this.bodies[i];

        if (!body.isDragging) {
          // Cluster spring target if triggered
          if (body.targetX !== null && body.targetY !== null) {
            const dx = body.targetX - body.x;
            const dy = body.targetY - body.y;
            body.vx += dx * 0.025;
            body.vy += dy * 0.025;
            if (Math.hypot(dx, dy) < 2) {
              body.anchorX = body.targetX;
              body.anchorY = body.targetY;
              body.targetX = null;
              body.targetY = null;
            }
          }

          // Hover repulsion: hovered card gently pushes nearby cards outward
          if (this.hoveredBody && this.hoveredBody !== body && !this.hoveredBody.el.classList.contains('is-dimmed')) {
            const dx = body.x - this.hoveredBody.x;
            const dy = body.y - this.hoveredBody.y;
            const dist = Math.hypot(dx, dy);
            const repelRadius = 380;

            if (dist > 1 && dist < repelRadius) {
              const force = ((repelRadius - dist) / repelRadius) * 0.55;
              body.vx += (dx / dist) * force;
              body.vy += (dy / dist) * force;
            }
          }

          // Integrate velocity & apply zero-G fluid damping
          if (Math.abs(body.vx) > 0.02 || Math.abs(body.vy) > 0.02) {
            body.x = this._clamp(body.x + body.vx, this.bounds.minX, this.bounds.maxX);
            body.y = this._clamp(body.y + body.vy, this.bounds.minY, this.bounds.maxY);
            body.vx *= 0.92;
            body.vy *= 0.92;
            body.anchorX = body.x;
            body.anchorY = body.y;

            if (Math.abs(body.vx) < 0.08 && Math.abs(body.vy) < 0.08) {
              this._updateCardCoordReadout(body);
            }
          }
        }

        // Smooth scale easing
        const targetScale = body.isDragging ? 1.04 : body.isHovered ? 1.03 : 1.0;
        body.scale += (targetScale - body.scale) * 0.16;

        // Organic sinusoidal floating bob (paused while hovered or dragged)
        const bobDamp = body.isHovered || body.isDragging ? 0 : 1;
        const bobX = Math.cos(elapsed * body.bobSpeed + body.phase) * body.bobAmpX * bobDamp;
        const bobY = Math.sin(elapsed * body.bobSpeed * 1.15 + body.phase) * body.bobAmpY * bobDamp;

        this._applyCardTransform(body, bobX, bobY);
      }
    };

    this.rafId = requestAnimationFrame(tick);
  }

  _clamp(val, min, max) {
    return Math.min(max, Math.max(min, val));
  }
}

window.ZeroGravityOrbit = ZeroGravityOrbit;
