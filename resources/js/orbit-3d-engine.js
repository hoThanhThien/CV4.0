/**
 * Lightweight GPU-friendly True 3D Gyroscopic Sphere & Orbital Ring Engine
 * Zero external dependencies — perspective 3D projection, dual-layer front/back ring occlusion
 * around a lit 3D glass core orb, spherical Fibonacci distribution, 360° trackball drag with
 * momentum inertia, click-to-focus front rotation, and automatic offscreen RAF pause.
 */

const GOLDEN_ANGLE = Math.PI * (3 - Math.sqrt(5));

const RING_DEFINITIONS = [
  // Primary equatorial orbital plane
  { tiltX: 0.08, tiltZ: -0.12, colorLight: '14, 165, 233', colorDark: '56, 189, 248', dashed: false, speed: 0.9, radiusMul: 1.02 },
  // Inclined gyroscope ring A (+34 deg)
  { tiltX: 0.62, tiltZ: 0.34, colorLight: '99, 102, 241', colorDark: '129, 140, 248', dashed: true, speed: -0.65, radiusMul: 0.94 },
  // Inclined gyroscope ring B (-32 deg)
  { tiltX: -0.58, tiltZ: -0.42, colorLight: '16, 185, 129', colorDark: '52, 211, 153', dashed: true, speed: 0.5, radiusMul: 0.86 }
];

function easeOutBack(t) {
  const c1 = 1.45;
  const c3 = c1 + 1;
  const u = Math.max(0, Math.min(1, t));
  return 1 + c3 * Math.pow(u - 1, 3) + c1 * Math.pow(u - 1, 2);
}

function easeOutCubic(t) {
  const u = Math.max(0, Math.min(1, t));
  return 1 - Math.pow(1 - u, 3);
}

function rotatePoint3D(x, y, z, rotY, rotX) {
  const cosY = Math.cos(rotY);
  const sinY = Math.sin(rotY);
  const x1 = x * cosY + z * sinY;
  const z1 = -x * sinY + z * cosY;

  const cosX = Math.cos(rotX);
  const sinX = Math.sin(rotX);
  const y2 = y * cosX - z1 * sinX;
  const z2 = y * sinX + z1 * cosX;

  return { x: x1, y: y2, z: z2 };
}

function ringLocalPoint(theta, tiltX, tiltZ, radiusMul) {
  const rx = Math.cos(theta) * radiusMul;
  const rz = Math.sin(theta) * radiusMul;
  // Tilt around X
  const cosTX = Math.cos(tiltX);
  const sinTX = Math.sin(tiltX);
  const y1 = -rz * sinTX;
  const z1 = rz * cosTX;
  // Tilt around Z
  const cosTZ = Math.cos(tiltZ);
  const sinTZ = Math.sin(tiltZ);
  return {
    x: rx * cosTZ - y1 * sinTZ,
    y: rx * sinTZ + y1 * cosTZ,
    z: z1
  };
}

export function computeSphericalCoords(count) {
  const coords = [];
  if (count <= 0) return coords;
  for (let i = 0; i < count; i++) {
    const t = count === 1 ? 0 : (i / (count - 1)) * 2 - 1;
    // Balanced band (-0.64 to +0.64) keeps every skill node spacious and legible in 3D
    const y = t * 0.64;
    const ringR = Math.sqrt(Math.max(0.14, 1 - y * y));
    const phi = Math.PI * 0.42 + i * GOLDEN_ANGLE;
    coords.push({
      x: Math.cos(phi) * ringR,
      y,
      z: Math.sin(phi) * ringR,
      phi
    });
  }
  return coords;
}

export function createOrbit3DScene(options) {
  const {
    stageBox,
    viewportEl,
    backCanvas,
    frontCanvas,
    coreEl,
    shadowEl,
    nodesLayer,
    onReadout,
    onFocusChange
  } = options;

  let nodes = [];
  let activeIndex = 0;
  let width = 460;
  let height = 420;
  let radius = 166;
  let focal = 560;
  let dpr = 1;

  // Camera orientation (radians)
  let rotY = 0.35;
  let rotX = -0.22;
  let velY = 0;
  let velX = 0;
  let ringPhase = 0;

  // Focus transition (click-to-bring-front)
  let focusAnim = null;

  // Emerge vortex burst animation
  let emergeStart = 0;
  let emergeActive = false;

  // Interaction & lifecycle states
  let isHoverPaused = false;
  let isManualPaused = false;
  let isDragging = false;
  let dragMoved = false;
  let dragPointerId = null;
  let lastPointerX = 0;
  let lastPointerY = 0;
  let isInViewport = true;
  let isVisible = true;
  let rafId = null;
  let lastTs = 0;
  let lastReadoutTs = 0;
  let destroyed = false;

  const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const isDarkTheme = () =>
    typeof document !== 'undefined' && document.documentElement.classList.contains('dark');

  function resize() {
    if (!viewportEl || !backCanvas || !frontCanvas) return;
    const rect = viewportEl.getBoundingClientRect();
    const availW = Math.max(260, Math.round(rect.width || stageBox?.clientWidth || 420));
    const targetH = Math.max(336, Math.min(448, Math.round(availW * 0.88)));

    width = availW;
    height = targetH;
    viewportEl.style.height = `${height}px`;

    // Safe horizontal/vertical margin so enlarged front pills never clip outside stage
    const horizMax = Math.max(96, availW * 0.39);
    const vertMax = Math.max(106, height * 0.385);
    radius = Math.round(Math.max(104, Math.min(176, horizMax, vertMax)));
    focal = Math.round(radius * 3.05);

    dpr = Math.min(window.devicePixelRatio || 1, 2);
    [backCanvas, frontCanvas].forEach((canvas) => {
      canvas.width = Math.round(width * dpr);
      canvas.height = Math.round(height * dpr);
      canvas.style.width = `${width}px`;
      canvas.style.height = `${height}px`;
    });

    if (coreEl) {
      const coreSize = Math.round(Math.max(82, Math.min(110, radius * 0.61)));
      coreEl.style.width = `${coreSize}px`;
      coreEl.style.height = `${coreSize}px`;
    }
    if (shadowEl) {
      const sw = Math.round(radius * 1.48);
      const sh = Math.round(radius * 0.3);
      shadowEl.style.width = `${sw}px`;
      shadowEl.style.height = `${sh}px`;
      shadowEl.style.top = `${Math.round(height * 0.5 + radius * 1.07)}px`;
    }

    renderFrame(performance.now(), true);
  }

  function updateReadout(force = false) {
    if (!onReadout) return;
    const now = performance.now();
    if (!force && now - lastReadoutTs < 140) return;
    lastReadoutTs = now;
    const pitchDeg = Math.round((rotX * 180) / Math.PI);
    const yawDeg = (((Math.round((rotY * 180) / Math.PI)) % 360) + 360) % 360;
    onReadout({ radius, count: nodes.length, pitchDeg, yawDeg, width });
  }

  function drawRingsAndTether(activeProjected) {
    if (!backCanvas || !frontCanvas) return;
    const bCtx = backCanvas.getContext('2d');
    const fCtx = frontCanvas.getContext('2d');
    if (!bCtx || !fCtx) return;

    bCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
    fCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
    bCtx.clearRect(0, 0, width, height);
    fCtx.clearRect(0, 0, width, height);

    const cx = width * 0.5;
    const cy = height * 0.5;
    const dark = isDarkTheme();

    // Subtle 3D wireframe latitude & meridian globe shell (gives immediate spherical volume)
    const meridians = 2;
    const steps = 64;
    for (let m = 0; m < meridians; m++) {
      const mYaw = (m * Math.PI) / meridians + ringPhase * 0.18;
      for (let s = 0; s < steps; s++) {
        const a0 = (s / steps) * Math.PI * 2;
        const a1 = ((s + 1) / steps) * Math.PI * 2;

        const p0Local = {
          x: Math.cos(a0) * Math.cos(mYaw) * 0.96,
          y: Math.sin(a0) * 0.96,
          z: Math.cos(a0) * Math.sin(mYaw) * 0.96
        };
        const p1Local = {
          x: Math.cos(a1) * Math.cos(mYaw) * 0.96,
          y: Math.sin(a1) * 0.96,
          z: Math.cos(a1) * Math.sin(mYaw) * 0.96
        };

        const r0 = rotatePoint3D(p0Local.x, p0Local.y, p0Local.z, rotY, rotX);
        const r1 = rotatePoint3D(p1Local.x, p1Local.y, p1Local.z, rotY, rotX);
        const midZ = (r0.z + r1.z) * 0.5;
        const ctx = midZ < 0 ? bCtx : fCtx;

        const sc0 = focal / (focal - r0.z * radius);
        const sc1 = focal / (focal - r1.z * radius);
        const alpha = midZ < 0 ? (dark ? 0.07 : 0.06) : (dark ? 0.14 : 0.1);

        ctx.beginPath();
        ctx.moveTo(cx + r0.x * radius * sc0, cy + r0.y * radius * sc0);
        ctx.lineTo(cx + r1.x * radius * sc1, cy + r1.y * radius * sc1);
        ctx.strokeStyle = dark ? `rgba(148, 163, 184, ${alpha})` : `rgba(100, 116, 139, ${alpha})`;
        ctx.lineWidth = 0.85;
        ctx.stroke();
      }
    }

    // Subtle upper & lower 3D latitude circles
    [-0.52, 0.52].forEach((latY) => {
      const latR = Math.sqrt(1 - latY * latY) * 0.96;
      for (let s = 0; s < 56; s++) {
        if (s % 2 === 1) continue;
        const a0 = (s / 56) * Math.PI * 2;
        const a1 = ((s + 1) / 56) * Math.PI * 2;
        const r0 = rotatePoint3D(Math.cos(a0) * latR, latY * 0.96, Math.sin(a0) * latR, rotY, rotX);
        const r1 = rotatePoint3D(Math.cos(a1) * latR, latY * 0.96, Math.sin(a1) * latR, rotY, rotX);
        const midZ = (r0.z + r1.z) * 0.5;
        const ctx = midZ < 0 ? bCtx : fCtx;
        const sc0 = focal / (focal - r0.z * radius);
        const sc1 = focal / (focal - r1.z * radius);
        const alpha = midZ < 0 ? (dark ? 0.07 : 0.065) : (dark ? 0.16 : 0.12);
        ctx.beginPath();
        ctx.moveTo(cx + r0.x * radius * sc0, cy + r0.y * radius * sc0);
        ctx.lineTo(cx + r1.x * radius * sc1, cy + r1.y * radius * sc1);
        ctx.strokeStyle = dark ? `rgba(125, 211, 252, ${alpha})` : `rgba(14, 165, 233, ${alpha})`;
        ctx.lineWidth = 0.85;
        ctx.stroke();
      }
    });

    // 3 Gyroscopic 3D Orbital Rings (split across back & front canvases around core!)
    const ringSteps = 84;
    RING_DEFINITIONS.forEach((ring, rIdx) => {
      const rgb = dark ? ring.colorDark : ring.colorLight;
      const phaseOffset = ringPhase * ring.speed;

      for (let s = 0; s < ringSteps; s++) {
        if (ring.dashed && s % 2 === 1) continue;
        const t0 = (s / ringSteps) * Math.PI * 2 + phaseOffset;
        const t1 = ((s + 1) / ringSteps) * Math.PI * 2 + phaseOffset;

        const l0 = ringLocalPoint(t0, ring.tiltX, ring.tiltZ, ring.radiusMul);
        const l1 = ringLocalPoint(t1, ring.tiltX, ring.tiltZ, ring.radiusMul);
        const r0 = rotatePoint3D(l0.x, l0.y, l0.z, rotY, rotX);
        const r1 = rotatePoint3D(l1.x, l1.y, l1.z, rotY, rotX);

        const midZ = (r0.z + r1.z) * 0.5;
        const depth = (midZ + 1) * 0.5;
        const ctx = midZ < 0 ? bCtx : fCtx;

        const sc0 = focal / (focal - r0.z * radius);
        const sc1 = focal / (focal - r1.z * radius);

        const baseAlpha = rIdx === 0 ? 0.52 : 0.34;
        const alpha = (0.14 + 0.86 * depth) * baseAlpha;

        ctx.beginPath();
        ctx.moveTo(cx + r0.x * radius * sc0, cy + r0.y * radius * sc0);
        ctx.lineTo(cx + r1.x * radius * sc1, cy + r1.y * radius * sc1);
        ctx.strokeStyle = `rgba(${rgb}, ${alpha.toFixed(3)})`;
        ctx.lineWidth = rIdx === 0 ? 1.1 + depth * 0.85 : 0.85 + depth * 0.6;
        ctx.stroke();
      }

      // Luminous orbital spark cruising along each 3D ring
      const sparkTheta = phaseOffset * 1.85 + rIdx * 2.1;
      const spLocal = ringLocalPoint(sparkTheta, ring.tiltX, ring.tiltZ, ring.radiusMul);
      const spRot = rotatePoint3D(spLocal.x, spLocal.y, spLocal.z, rotY, rotX);
      const spDepth = (spRot.z + 1) * 0.5;
      const spScale = focal / (focal - spRot.z * radius);
      const sx = cx + spRot.x * radius * spScale;
      const sy = cy + spRot.y * radius * spScale;
      const spCtx = spRot.z < 0 ? bCtx : fCtx;
      const dotR = (2.1 + spDepth * 2.2) * (rIdx === 0 ? 1.1 : 0.9);

      const glow = spCtx.createRadialGradient(sx, sy, 0, sx, sy, dotR * 3.2);
      glow.addColorStop(0, `rgba(${rgb}, ${(0.55 + spDepth * 0.45).toFixed(2)})`);
      glow.addColorStop(1, `rgba(${rgb}, 0)`);
      spCtx.fillStyle = glow;
      spCtx.beginPath();
      spCtx.arc(sx, sy, dotR * 3.2, 0, Math.PI * 2);
      spCtx.fill();

      spCtx.fillStyle = dark ? '#f8fafc' : '#ffffff';
      spCtx.beginPath();
      spCtx.arc(sx, sy, dotR * 0.55, 0, Math.PI * 2);
      spCtx.fill();
    });

    // Live 3D Energy Tether from Core Orb to Active Skill Node
    if (activeProjected) {
      const tCtx = activeProjected.z < 0 ? bCtx : fCtx;
      const grad = tCtx.createLinearGradient(cx, cy, activeProjected.sx, activeProjected.sy);
      const rgb = dark ? '56, 189, 248' : '2, 132, 199';
      const depthAlpha = 0.28 + activeProjected.depth * 0.52;
      grad.addColorStop(0, `rgba(${rgb}, 0.08)`);
      grad.addColorStop(0.55, `rgba(${rgb}, ${(depthAlpha * 0.65).toFixed(3)})`);
      grad.addColorStop(1, `rgba(${rgb}, ${depthAlpha.toFixed(3)})`);

      tCtx.save();
      tCtx.beginPath();
      tCtx.setLineDash([4, 4]);
      tCtx.moveTo(cx, cy);
      tCtx.lineTo(activeProjected.sx, activeProjected.sy);
      tCtx.strokeStyle = grad;
      tCtx.lineWidth = 1.6;
      tCtx.stroke();
      tCtx.restore();

      // Anchor dot on node plane
      tCtx.fillStyle = `rgba(${rgb}, ${depthAlpha.toFixed(3)})`;
      tCtx.beginPath();
      tCtx.arc(activeProjected.sx, activeProjected.sy, 3.2, 0, Math.PI * 2);
      tCtx.fill();
    }
  }

  function renderFrame(ts, force = false) {
    if (destroyed) return;
    const dt = lastTs ? Math.min(0.05, (ts - lastTs) / 1000) : 0.016;
    lastTs = ts;

    const reduced = prefersReducedMotion();

    if (!force) {
      // Smooth click-to-focus animation toward front hemisphere
      if (focusAnim) {
        const elapsed = (ts - focusAnim.startTs) / focusAnim.duration;
        if (elapsed >= 1) {
          rotY = focusAnim.targetRotY;
          rotX = focusAnim.targetRotX;
          focusAnim = null;
        } else {
          const e = easeOutCubic(elapsed);
          rotY = focusAnim.startRotY + (focusAnim.targetRotY - focusAnim.startRotY) * e;
          rotX = focusAnim.startRotX + (focusAnim.targetRotX - focusAnim.startRotX) * e;
        }
      } else if (!isDragging) {
        // Apply momentum velocity decay after trackball drag release
        if (Math.abs(velY) > 0.0002 || Math.abs(velX) > 0.0002) {
          rotY += velY;
          rotX = Math.max(-1.05, Math.min(1.05, rotX + velX));
          velY *= 0.93;
          velX *= 0.91;
        } else if (!isHoverPaused && !isManualPaused && !reduced) {
          // Gentle continuous 3D rotation + subtle gyroscopic pitch breathing
          rotY += dt * 0.34;
          const targetPitch = -0.22 + Math.sin(ts * 0.00055) * 0.1;
          rotX += (targetPitch - rotX) * Math.min(1, dt * 1.4);
        }
      }

      if (!isHoverPaused && !isManualPaused && !reduced) {
        ringPhase += dt * 0.55;
      }
    }

    const cx = width * 0.5;
    const cy = height * 0.5;
    const compactScale = width < 380 ? 0.88 : 1;

    // Update subtle 3D specular highlight angle on the Central Glass Core Sphere
    if (coreEl) {
      const lightX = 32 + Math.sin(rotY) * 10;
      const lightY = 26 + Math.sin(rotX) * 12;
      coreEl.style.setProperty('--core-lx', `${lightX.toFixed(1)}%`);
      coreEl.style.setProperty('--core-ly', `${lightY.toFixed(1)}%`);
    }

    let activeProjected = null;
    let allEmerged = true;

    nodes.forEach((n, idx) => {
      let radialMul = 1;
      let swirlAngle = 0;
      let emergeOpacity = 1;

      if (emergeActive) {
        const localElapsed = (ts - emergeStart - idx * 45) / 680;
        if (localElapsed < 1) {
          allEmerged = false;
          const clamped = Math.max(0, localElapsed);
          radialMul = 0.12 + 0.88 * easeOutBack(clamped);
          swirlAngle = (1 - easeOutCubic(clamped)) * 1.65;
          emergeOpacity = Math.min(1, clamped * 1.8);
        }
      }

      // Apply emergence vortex swirl around Y before camera transform
      let bx = n.base.x * radialMul;
      const by = n.base.y * radialMul;
      let bz = n.base.z * radialMul;
      if (swirlAngle !== 0) {
        const cs = Math.cos(swirlAngle);
        const sn = Math.sin(swirlAngle);
        const nx = bx * cs + bz * sn;
        const nz = -bx * sn + bz * cs;
        bx = nx;
        bz = nz;
      }

      const rotated = rotatePoint3D(bx, by, bz, rotY, rotX);
      const pScale = focal / (focal - rotated.z * radius);
      const sx = cx + rotated.x * radius * pScale;
      const sy = cy + rotated.y * radius * pScale;
      const depth = Math.max(0, Math.min(1, (rotated.z + 1) * 0.5));

      const isActive = idx === activeIndex;
      const visualScale = (0.68 + 0.44 * depth) * compactScale * (isActive ? 1.07 : 1);
      const baseOpacity = isActive ? Math.max(0.74, 0.45 + 0.55 * depth) : 0.4 + 0.6 * Math.pow(depth, 0.82);
      const finalOpacity = baseOpacity * emergeOpacity;
      const blurPx = !isActive && depth < 0.3 ? (0.3 - depth) * 3.6 : 0;

      // Strict front/back occlusion relative to Core Orb (core z-index = 150)
      let zIndex;
      if (rotated.z < 0) {
        zIndex = Math.round(55 + depth * 120); // 55 .. 115 (behind core!)
      } else {
        zIndex = Math.round(185 + depth * 120); // 245 .. 305 (in front of core!)
      }
      if (isActive && rotated.z >= -0.05) {
        zIndex = 340;
      }

      const el = n.el;
      el.style.transform = `translate3d(${sx.toFixed(1)}px, ${sy.toFixed(1)}px, 0) translate(-50%, -50%) scale(${visualScale.toFixed(3)})`;
      el.style.opacity = finalOpacity.toFixed(3);
      el.style.zIndex = String(zIndex);
      el.style.filter = blurPx > 0.15 ? `blur(${blurPx.toFixed(2)}px)` : 'none';
      el.dataset.depth = depth >= 0.5 ? 'front' : 'back';

      if (isActive) {
        activeProjected = { sx, sy, z: rotated.z, depth };
      }
    });

    if (emergeActive && allEmerged) {
      emergeActive = false;
    }

    drawRingsAndTether(activeProjected);
    updateReadout(force);
  }

  function loop(ts) {
    if (destroyed) return;
    if (!isInViewport || !isVisible) {
      rafId = null;
      return;
    }
    renderFrame(ts, false);
    rafId = requestAnimationFrame(loop);
  }

  function startLoop() {
    if (destroyed || rafId !== null || !isInViewport || !isVisible) return;
    lastTs = 0;
    rafId = requestAnimationFrame(loop);
  }

  function stopLoop() {
    if (rafId !== null) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
  }

  function focusNode(index, animateToFront = true) {
    if (index < 0 || index >= nodes.length) return;
    activeIndex = index;
    nodes.forEach((n, idx) => n.el.classList.toggle('is-active', idx === index));

    if (onFocusChange) onFocusChange(index, nodes[index].item);

    if (animateToFront && !prefersReducedMotion()) {
      const b = nodes[index].base;
      // Rotate target node into the front-right showcase spot (+0.58 rad off-center)
      // so both the glowing 3D Core Orb and the focused skill pill + tether stay unobscured
      const desiredYaw = -Math.atan2(b.x, b.z) + 0.58;
      // Shortest angular delta from current rotY
      let deltaYaw = desiredYaw - rotY;
      while (deltaYaw > Math.PI) deltaYaw -= Math.PI * 2;
      while (deltaYaw < -Math.PI) deltaYaw += Math.PI * 2;

      // Subtle pitch keeping dramatic 3D orbital tilt while keeping focused pill cleanly visible
      const desiredPitch = Math.max(-0.42, Math.min(0.32, -0.22 + b.y * 0.25));

      focusAnim = {
        startTs: performance.now(),
        duration: 560,
        startRotY: rotY,
        targetRotY: rotY + deltaYaw,
        startRotX: rotX,
        targetRotX: desiredPitch
      };
      velY = 0;
      velX = 0;
      startLoop();
    } else {
      renderFrame(performance.now(), true);
    }
  }

  function setNodes(items, nodeElements, triggerEmerge = true) {
    const coords = computeSphericalCoords(items.length);
    nodes = items.map((item, idx) => ({
      item,
      el: nodeElements[idx],
      base: coords[idx]
    }));
    activeIndex = Math.min(activeIndex, Math.max(0, nodes.length - 1));
    focusAnim = null;

    if (triggerEmerge && !prefersReducedMotion()) {
      emergeActive = true;
      emergeStart = performance.now();
    } else {
      emergeActive = false;
    }

    resize();
    startLoop();
  }

  // Interactive 360° Trackball Pointer Drag (mouse + touch-friendly horizontal drag)
  function onPointerDown(e) {
    // Allow direct button clicks inside stage HUD
    if (e.target && e.target.closest('button')) return;
    isDragging = true;
    dragMoved = false;
    dragPointerId = e.pointerId;
    lastPointerX = e.clientX;
    lastPointerY = e.clientY;
    focusAnim = null;
    velY = 0;
    velX = 0;
    if (stageBox) stageBox.classList.add('is-dragging');
    if (viewportEl && viewportEl.setPointerCapture && e.pointerType === 'mouse') {
      try { viewportEl.setPointerCapture(e.pointerId); } catch (_) {}
    }
  }

  function onPointerMove(e) {
    if (!isDragging || e.pointerId !== dragPointerId) return;
    const dx = e.clientX - lastPointerX;
    const dy = e.clientY - lastPointerY;
    lastPointerX = e.clientX;
    lastPointerY = e.clientY;

    if (Math.abs(dx) + Math.abs(dy) > 2) {
      dragMoved = true;
    }

    const sensitivity = 0.0075;
    rotY += dx * sensitivity;
    // Allow vertical pitch drag freely with mouse; gentle damped pitch on touch so scroll stays fluid
    const pitchMul = e.pointerType === 'touch' ? 0.45 : 1;
    rotX = Math.max(-1.05, Math.min(1.05, rotX - dy * sensitivity * pitchMul));

    velY = dx * sensitivity * 0.55;
    velX = -dy * sensitivity * pitchMul * 0.45;
    startLoop();
  }

  function onPointerUp(e) {
    if (!isDragging || e.pointerId !== dragPointerId) return;
    isDragging = false;
    dragPointerId = null;
    if (stageBox) stageBox.classList.remove('is-dragging');
    if (viewportEl && viewportEl.releasePointerCapture) {
      try { viewportEl.releasePointerCapture(e.pointerId); } catch (_) {}
    }
    // Keep dragMoved true for 1 tick so accidental click right after drag doesn't hijack focus
    if (dragMoved) {
      setTimeout(() => { dragMoved = false; }, 60);
    }
  }

  if (viewportEl) {
    viewportEl.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    window.addEventListener('pointerup', onPointerUp, { passive: true });
    window.addEventListener('pointercancel', onPointerUp, { passive: true });
  }

  // Visibility & Intersection observers so CPU stays 0% when offscreen
  let io = null;
  if (stageBox && typeof IntersectionObserver !== 'undefined') {
    io = new IntersectionObserver((entries) => {
      isInViewport = entries.some((entry) => entry.isIntersecting);
      if (isInViewport) startLoop();
      else stopLoop();
    }, { rootMargin: '80px 0px' });
    io.observe(stageBox);
  }

  let ro = null;
  if (stageBox && typeof ResizeObserver !== 'undefined') {
    ro = new ResizeObserver(() => resize());
    ro.observe(stageBox);
  }

  const onVisChange = () => {
    isVisible = !document.hidden;
    if (isVisible) startLoop();
    else stopLoop();
  };
  document.addEventListener('visibilitychange', onVisChange);

  let themeMo = null;
  if (typeof MutationObserver !== 'undefined' && document.documentElement) {
    themeMo = new MutationObserver(() => renderFrame(performance.now(), true));
    themeMo.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
  }

  return {
    setNodes,
    resize,
    focusNode,
    setHoverPaused(paused) {
      isHoverPaused = Boolean(paused);
    },
    setManualPaused(paused) {
      isManualPaused = Boolean(paused);
      if (!isManualPaused) startLoop();
    },
    wasJustDragged() {
      return dragMoved;
    },
    replay() {
      if (!prefersReducedMotion()) {
        emergeActive = true;
        emergeStart = performance.now();
        focusAnim = null;
        velY = 0.045;
        velX = 0;
        startLoop();
      } else {
        renderFrame(performance.now(), true);
      }
    },
    pause() {
      isVisible = false;
      stopLoop();
    },
    resume() {
      isVisible = !document.hidden;
      resize();
      startLoop();
    },
    destroy() {
      destroyed = true;
      stopLoop();
      if (io) io.disconnect();
      if (ro) ro.disconnect();
      if (themeMo) themeMo.disconnect();
      document.removeEventListener('visibilitychange', onVisChange);
      if (viewportEl) viewportEl.removeEventListener('pointerdown', onPointerDown);
      window.removeEventListener('pointermove', onPointerMove);
      window.removeEventListener('pointerup', onPointerUp);
      window.removeEventListener('pointercancel', onPointerUp);
    }
  };
}
