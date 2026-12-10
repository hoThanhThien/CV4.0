import { createOrbit3DScene } from './orbit-3d-engine';

const SKILLS_CSS = `
@keyframes skillVortexSpinIn{0%{opacity:0;transform:translateY(14px) rotateX(18deg) scale(.86)}100%{opacity:1;transform:none}}
@keyframes iconSpin360{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
.skill-grid-item{perspective:1100px;-webkit-perspective:1100px;height:152px;transition:transform .25s ease,opacity .22s ease;touch-action:manipulation;-webkit-tap-highlight-color:transparent;user-select:none}
.skill-grid-item.is-animating{opacity:0;animation:skillVortexSpinIn .65s cubic-bezier(.34,1.56,.64,1) forwards;animation-delay:calc(var(--index,0) * 55ms)}
.skill-grid-item.is-exiting{opacity:0 !important;transform:rotateY(90deg) scale(.65) !important;animation:none !important}
.skill-grid-item.is-animating .spin-icon-target{animation:iconSpin360 .8s cubic-bezier(.34,1.56,.64,1) forwards;animation-delay:calc(var(--index,0) * 55ms)}
.grid-flip-inner{position:relative;width:100%;height:100%;transform-style:preserve-3d;-webkit-transform-style:preserve-3d;transition:transform .68s cubic-bezier(.16,1,.3,1);cursor:pointer;will-change:transform}
@media (hover:hover) and (pointer:fine){.skill-grid-wrap:not(.is-touch-input) .skill-grid-item:hover .grid-flip-inner{transform:rotateY(180deg)}}
.skill-grid-item.is-flipped .grid-flip-inner{transform:rotateY(180deg)}
.grid-flip-front,.grid-flip-back{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden;border-radius:1rem;transform-style:preserve-3d;-webkit-transform-style:preserve-3d}
.grid-flip-front{transform:rotateY(0deg) translateZ(1px);-webkit-transform:rotateY(0deg) translateZ(1px);z-index:2;pointer-events:auto}
.grid-flip-back{transform:rotateY(180deg) translateZ(1px);-webkit-transform:rotateY(180deg) translateZ(1px);z-index:1;pointer-events:none}
.grid-flip-front .flip-depth-pop,.grid-flip-back .flip-depth-pop{transform:translateZ(24px);-webkit-transform:translateZ(24px);backface-visibility:hidden;-webkit-backface-visibility:hidden}
.grid-flip-front *,.grid-flip-back *{backface-visibility:hidden;-webkit-backface-visibility:hidden}
.skill-grid-item.is-flipped .grid-flip-front{pointer-events:none}
.skill-grid-item.is-flipped .grid-flip-back{pointer-events:auto}
@media (hover:hover) and (pointer:fine){.skill-grid-wrap:not(.is-touch-input) .skill-grid-item:hover .grid-flip-front{pointer-events:none}.skill-grid-wrap:not(.is-touch-input) .skill-grid-item:hover .grid-flip-back{pointer-events:auto}}

/* True 3D Gyroscopic Sphere Stage */
.orbit-3d-viewport{height:400px;touch-action:pan-y;user-select:none;-webkit-user-select:none;perspective:900px}
.orbit-stage-3d.is-dragging .orbit-3d-viewport{cursor:grabbing}
.orbit-floor-plane{position:absolute;left:50%;bottom:-38px;width:130%;height:190px;transform:translateX(-50%) perspective(520px) rotateX(74deg);background-image:radial-gradient(circle at 50% 45%,rgba(14,165,233,.12),transparent 62%),linear-gradient(to right,rgba(14,165,233,.09) 1px,transparent 1px),linear-gradient(to bottom,rgba(14,165,233,.09) 1px,transparent 1px);background-size:100% 100%,28px 28px,28px 28px;mask-image:radial-gradient(ellipse 68% 65% at 50% 50%,#000 18%,transparent 76%);-webkit-mask-image:radial-gradient(ellipse 68% 65% at 50% 50%,#000 18%,transparent 76%);opacity:.85}
html.dark .orbit-floor-plane{background-image:radial-gradient(circle at 50% 45%,rgba(56,189,248,.16),transparent 62%),linear-gradient(to right,rgba(56,189,248,.12) 1px,transparent 1px),linear-gradient(to bottom,rgba(56,189,248,.12) 1px,transparent 1px)}
.orbit-3d-shadow{position:absolute;left:50%;transform:translate(-50%,-50%);border-radius:9999px;background:radial-gradient(ellipse at center,rgba(14,165,233,.22) 0%,rgba(15,23,42,.11) 44%,transparent 72%);filter:blur(7px);z-index:20;animation:orbitShadowBreathe 5s ease-in-out infinite}
html.dark .orbit-3d-shadow{background:radial-gradient(ellipse at center,rgba(56,189,248,.28) 0%,rgba(2,6,23,.55) 48%,transparent 74%)}
@keyframes orbitShadowBreathe{0%,100%{transform:translate(-50%,-50%) scale(1);opacity:.85}50%{transform:translate(-50%,-50%) scale(.92);opacity:.65}}

/* Volumetric Lit 3D Glass Core Sphere */
.orbit-core-orb{--core-lx:32%;--core-ly:26%;background:radial-gradient(circle at var(--core-lx) var(--core-ly),#ffffff 0%,#f0f9ff 34%,#dbeafe 68%,#bae6fd 100%);border:1.5px solid rgba(56,189,248,.58);box-shadow:inset -12px -16px 26px rgba(2,132,199,.22),inset 8px 10px 18px rgba(255,255,255,.95),0 18px 40px -8px rgba(14,165,233,.32),0 0 0 6px rgba(14,165,233,.07);overflow:hidden}
html.dark .orbit-core-orb{background:radial-gradient(circle at var(--core-lx) var(--core-ly),rgba(56,189,248,.34) 0%,rgba(15,23,42,.92) 48%,rgba(2,6,23,.98) 100%);border-color:rgba(56,189,248,.55);box-shadow:inset -12px -16px 28px rgba(2,6,23,.85),inset 8px 10px 22px rgba(125,211,252,.28),0 18px 46px -8px rgba(14,165,233,.42),0 0 0 6px rgba(56,189,248,.09)}
.orbit-core-specular{position:absolute;top:9%;left:15%;width:42%;height:26%;border-radius:9999px;background:linear-gradient(180deg,rgba(255,255,255,.88),rgba(255,255,255,0));transform:rotate(-26deg);pointer-events:none}
html.dark .orbit-core-specular{background:linear-gradient(180deg,rgba(186,230,253,.45),rgba(186,230,253,0))}
.orbit-core-ring{position:absolute;inset:8px;border-radius:9999px;border:1px dashed rgba(14,165,233,.38);transform:rotateX(64deg) rotateZ(12deg);pointer-events:none;animation:coreEquatorSpin 14s linear infinite}
@keyframes coreEquatorSpin{from{transform:rotateX(64deg) rotateZ(0deg)}to{transform:rotateX(64deg) rotateZ(360deg)}}

/* 3D Depth-Projected Skill Nodes */
.orbit-node-3d{position:absolute;left:0;top:0;user-select:none;cursor:pointer;pointer-events:auto;will-change:transform,opacity;touch-action:manipulation;-webkit-tap-highlight-color:transparent}
.orbit-node-pill{position:relative;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);transition:border-color .22s ease,box-shadow .22s ease,background-color .22s ease}
.orbit-node-3d[data-depth="front"] .orbit-node-pill{background:rgba(255,255,255,.97);border-color:rgba(186,230,253,.95);border-bottom-width:2.5px;border-bottom-color:rgba(14,165,233,.42);box-shadow:0 12px 26px -6px rgba(15,23,42,.15),inset 0 1px 0 rgba(255,255,255,.98)}
html.dark .orbit-node-3d[data-depth="front"] .orbit-node-pill{background:rgba(30,41,59,.95);border-color:rgba(56,189,248,.42);border-bottom-width:2.5px;border-bottom-color:rgba(56,189,248,.58);box-shadow:0 12px 26px -6px rgba(0,0,0,.58),inset 0 1px 0 rgba(186,230,253,.2)}
.orbit-node-3d[data-depth="back"] .orbit-node-pill{background:rgba(248,250,252,.82);border-color:rgba(203,213,225,.75);box-shadow:0 4px 10px -2px rgba(15,23,42,.06)}
html.dark .orbit-node-3d[data-depth="back"] .orbit-node-pill{background:rgba(15,23,42,.78);border-color:rgba(51,65,85,.7)}
.orbit-node-3d:hover .orbit-node-pill,.orbit-node-3d.is-active .orbit-node-pill{border-color:#0284c7 !important;box-shadow:0 14px 30px -4px rgba(14,165,233,.36),0 0 0 2px rgba(14,165,233,.28) !important}
html.dark .orbit-node-3d:hover .orbit-node-pill,html.dark .orbit-node-3d.is-active .orbit-node-pill{border-color:#38bdf8 !important;box-shadow:0 14px 32px -4px rgba(56,189,248,.42),0 0 0 2px rgba(56,189,248,.28) !important}
.replay-spinning svg{animation:spin .6s cubic-bezier(.16,1,.3,1)}
`;

const DEFAULT_DOM_IDS = {
  tabs: 'skillCategoryTabs',
  countMeta: 'activeSkillCountMeta',
  gridWrap: 'skillGridModeWrap',
  orbitWrap: 'skillOrbitModeWrap',
  btnGrid: 'btnModeGrid',
  btnOrbit: 'btnModeOrbit',
  btnReplay: 'btnSkillReplay',
  stageBox: 'orbitStageBox',
  viewport: 'orbitCanvasViewport',
  backCanvas: 'orbitBackCanvas',
  frontCanvas: 'orbitFrontCanvas',
  coreOrb: 'orbitCoreOrb',
  floorShadow: 'orbitFloorShadow',
  nodesStage: 'orbitNodesStage',
  hubCategory: 'orbitHubCategory',
  hubCount: 'orbitHubCount',
  readout: 'orbitRadiusReadout',
  spinLabel: 'orbitSpinToggleLabel',
  spinPauseIcon: 'orbitSpinPauseIcon',
  spinPlayIcon: 'orbitSpinPlayIcon',
  inspectorIcon: 'inspectorIconBox',
  inspectorName: 'inspectorSkillName',
  inspectorDomain: 'inspectorDomain',
  inspectorScope: 'inspectorScopeVal',
  inspectorProjectTitle: 'inspectorProjectTitle',
  inspectorProjectDesc: 'inspectorProjectDesc'
};

export function injectSkillsStyles() {
  if (document.getElementById('pearl-skills-css')) return;
  const st = document.createElement('style');
  st.id = 'pearl-skills-css';
  st.textContent = SKILLS_CSS;
  document.head.appendChild(st);
}

export function createSkillsController({
  getLang,
  escapeHtml,
  categories,
  customBrandSvgs,
  ensureBrandSvgs,
  dom: domOverrides = {},
  initialMode = 'grid'
}) {
  const dom = Object.assign({}, DEFAULT_DOM_IDS, domOverrides);
  const byId = (key) => document.getElementById(dom[key]);

  let currentCategory = 0;
  let currentMode = initialMode;
  let activeOrbitIdx = 0;
  let isManualPaused = false;
  let orbitScene = null;

  function renderSkillIcon(item, variant = 'grid') {
    const iconKey = item.icon || '';
    const boxSizes = {
      grid: { svg: 'w-6 h-6', odoo: 'w-8 h-5', orbitText: '', lucide: 'w-5 h-5' },
      orbit: { svg: 'w-4 h-4', odoo: 'w-6 h-3.5', orbitText: 'text-base sm:text-lg', lucide: 'w-3.5 h-3.5' },
      inspector: { svg: 'w-8 h-8', odoo: 'w-11 h-6', orbitText: '', lucide: 'w-7 h-7' }
    }[variant] || { svg: 'w-6 h-6', odoo: 'w-8 h-5', orbitText: '', lucide: 'w-5 h-5' };

    if (customBrandSvgs[iconKey]) {
      return customBrandSvgs[iconKey]
        .replace(/__SZ__/g, boxSizes.svg)
        .replace(/__ODOO__/g, boxSizes.odoo);
    }

    if (iconKey.startsWith('lucide:')) {
      const lucideName = iconKey.slice(7);
      return `<i data-lucide="${escapeHtml(lucideName)}" class="${boxSizes.lucide} text-sky-700 dark:text-sky-400"></i>`;
    }

    const cls = boxSizes.orbitText ? `${iconKey} ${boxSizes.orbitText}` : iconKey;
    return `<i class="${escapeHtml(cls)}"></i>`;
  }

  function updateOrbitSpinLabel() {
    const lang = getLang();
    const label = byId('spinLabel');
    const pauseIcon = byId('spinPauseIcon');
    const playIcon = byId('spinPlayIcon');
    if (pauseIcon) pauseIcon.classList.toggle('hidden', isManualPaused);
    if (playIcon) playIcon.classList.toggle('hidden', !isManualPaused);
    if (label) {
      label.textContent = isManualPaused
        ? (lang === 'vi' ? 'Tạm dừng' : 'Paused')
        : (lang === 'vi' ? 'Đang xoay 3D' : '3D Orbiting');
    }
  }

  function ensureOrbitScene() {
    if (orbitScene) return orbitScene;
    const stageBox = byId('stageBox');
    const viewportEl = byId('viewport');
    const backCanvas = byId('backCanvas');
    const frontCanvas = byId('frontCanvas');
    const coreEl = byId('coreOrb');
    const shadowEl = byId('floorShadow');
    const nodesLayer = byId('nodesStage');
    if (!stageBox || !viewportEl || !backCanvas || !frontCanvas || !nodesLayer) return null;

    orbitScene = createOrbit3DScene({
      stageBox,
      viewportEl,
      backCanvas,
      frontCanvas,
      coreEl,
      shadowEl,
      nodesLayer,
      onReadout({ radius, count, pitchDeg, yawDeg, width }) {
        const readout = byId('readout');
        if (readout) {
          readout.textContent = width < 380
            ? `R=${radius}px • N=${count}`
            : `R=${radius}px • N=${count} • ${pitchDeg}°/${yawDeg}°`;
        }
      },
      onFocusChange(index, item) {
        activeOrbitIdx = index;
        if (item) updateOrbitInspector(item);
      }
    });
    orbitScene.setManualPaused(isManualPaused);
    return orbitScene;
  }

  function updateOrbitInspector(item) {
    const lang = getLang();
    const iconBox = byId('inspectorIcon');
    if (iconBox) iconBox.innerHTML = renderSkillIcon(item, 'inspector');
    const nameEl = byId('inspectorName');
    if (nameEl) nameEl.textContent = item.name;
    const domainTxt = (item.domain && (item.domain[lang] || item.domain.en)) || '';
    const projectTxt = (item.project && (item.project[lang] || item.project.en)) || '';
    const descTxt = (item.desc && (item.desc[lang] || item.desc.en)) || '';
    const domEl = byId('inspectorDomain');
    if (domEl) domEl.textContent = domainTxt;
    const scopeEl = byId('inspectorScope');
    if (scopeEl) scopeEl.textContent = domainTxt;
    const titleEl = byId('inspectorProjectTitle');
    if (titleEl) titleEl.textContent = projectTxt;
    const descEl = byId('inspectorProjectDesc');
    if (descEl) descEl.textContent = descTxt;
    if (window.lucide && iconBox) lucide.createIcons({ root: iconBox });
  }

  function render3DOrbitWheel(cat, items, animate = true) {
    const stage = byId('nodesStage');
    if (!stage) return;
    const scene = ensureOrbitScene();
    if (!scene) return;

    const N = items.length;
    const lang = getLang();

    const hubCat = byId('hubCategory');
    const hubCount = byId('hubCount');
    if (hubCat) hubCat.textContent = (cat.hubName && (cat.hubName[lang] || cat.hubName.en)) || '';
    if (hubCount) hubCount.textContent = lang === 'vi' ? `${N} Kỹ năng` : `${N} Skills`;

    stage.innerHTML = '';
    const nodeEls = [];

    items.forEach((item, index) => {
      const node = document.createElement('div');
      node.className = `orbit-node-3d ${index === activeOrbitIdx ? 'is-active' : ''}`;
      node.setAttribute('role', 'button');
      node.setAttribute('tabindex', '0');
      node.setAttribute('aria-label', item.name);

      node.innerHTML = `
        <div class="orbit-node-pill px-2.5 py-1.5 rounded-xl border flex items-center gap-1.5">
          <span class="flex-shrink-0">${renderSkillIcon(item, 'orbit')}</span>
          <span class="text-xs font-bold tracking-tight text-slate-800 dark:text-slate-100 whitespace-nowrap">${escapeHtml(item.name)}</span>
        </div>
      `;

      node.addEventListener('pointerenter', (e) => {
        if (e.pointerType === 'touch') return;
        scene.setHoverPaused(true);
        scene.focusNode(index, false);
      });
      node.addEventListener('pointerleave', (e) => {
        if (e.pointerType === 'touch') return;
        scene.setHoverPaused(false);
      });
      node.addEventListener('click', (e) => {
        if (scene.wasJustDragged()) {
          e.preventDefault();
          return;
        }
        scene.focusNode(index, true);
      });
      node.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          scene.focusNode(index, true);
        }
      });

      stage.appendChild(node);
      nodeEls.push(node);
    });

    scene.setNodes(items, nodeEls, animate);
    scene.resume();
    if (items[activeOrbitIdx]) updateOrbitInspector(items[activeOrbitIdx]);
    updateOrbitSpinLabel();
    if (window.lucide) lucide.createIcons({ root: stage });
  }

  function render3DSpinFlipGrid(items, skipLucide = false) {
    const wrap = byId('gridWrap');
    if (!wrap) return;
    wrap.classList.add('skill-grid-wrap');
    wrap.innerHTML = '';
    if (!wrap.dataset.touchBound) {
      wrap.dataset.touchBound = '1';
      wrap.addEventListener('pointerdown', (e) => {
        wrap.classList.toggle('is-touch-input', e.pointerType === 'touch' || e.pointerType === 'pen');
      }, { passive: true });
    }
    const lang = getLang();

    function appendCard(item, index) {
      const card = document.createElement('div');
      card.className = skipLucide ? 'skill-grid-item' : 'skill-grid-item is-animating';
      card.style.setProperty('--index', index);
      if (!skipLucide) {
        card.style.animationDelay = `${index * 45}ms`;
        card.addEventListener('animationend', (ev) => {
          if (ev.target === card) card.classList.remove('is-animating');
        }, { once: true });
        setTimeout(() => card.classList.remove('is-animating'), 850 + index * 55);
      }

      const domainTxt = (item.domain && (item.domain[lang] || item.domain.en)) || '';
      const projectTxt = (item.project && (item.project[lang] || item.project.en)) || '';
      const descTxt = (item.desc && (item.desc[lang] || item.desc.en)) || '';

      card.innerHTML = `
        <div class="grid-flip-inner">
          <div class="grid-flip-front bg-white dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 hover:border-sky-300 dark:hover:border-sky-500/50 p-4 flex flex-col justify-between shadow-sm">
            <div class="flex items-start justify-between relative z-10 flip-depth-pop">
              <div class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/90 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center text-2xl shadow-sm spin-icon-target">
                ${renderSkillIcon(item, 'grid')}
              </div>
              <span class="font-mono text-xs font-semibold text-slate-600 dark:text-slate-400 bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/70 px-2 py-0.5 rounded-md">↻ 3D</span>
            </div>
            <div class="relative z-10 text-left font-display font-bold text-sm text-slate-900 dark:text-white flip-depth-pop">${escapeHtml(item.name)}<span class="block font-mono font-normal text-xs text-slate-600 dark:text-slate-400 truncate mt-0.5">${escapeHtml(domainTxt)}</span></div>
          </div>
          <div class="grid-flip-back bg-gradient-to-br from-slate-900 via-slate-800 to-sky-950 text-white p-4 flex flex-col justify-between border border-sky-400/40 shadow-lg">
            <div class="font-mono text-xs uppercase tracking-wider text-sky-300 font-bold leading-snug line-clamp-1 text-left flip-depth-pop">${escapeHtml(projectTxt)}</div>
            <p class="text-xs text-slate-200 leading-relaxed line-clamp-3 text-left flip-depth-pop">${escapeHtml(descTxt)}</p>
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-700/70 font-mono text-xs flip-depth-pop">
              <span class="text-emerald-300 font-semibold whitespace-nowrap">● ${lang === 'vi' ? 'Đã áp dụng' : 'Production'}</span>
              <span class="text-sky-300 font-bold truncate">${escapeHtml(item.name)}</span>
            </div>
          </div>
        </div>
      `;

      card.addEventListener('click', () => card.classList.toggle('is-flipped'));
      wrap.appendChild(card);
    }

    if (skipLucide && items.length > 2) {
      let idx = 0;
      function nextCardSlice() {
        const end = Math.min(idx + 2, items.length);
        for (; idx < end; idx++) appendCard(items[idx], idx);
        if (idx < items.length) setTimeout(nextCardSlice, 0);
      }
      nextCardSlice();
      return;
    }

    items.forEach(appendCard);
    if (!skipLucide && window.lucide) lucide.createIcons({ root: wrap });
  }

  function renderTabs(skipLucide = false) {
    const container = byId('tabs');
    if (!container) return;
    container.innerHTML = '';
    const lang = getLang();

    categories.forEach((cat, idx) => {
      const isActive = idx === currentCategory;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = isActive
        ? 'px-3.5 py-2 rounded-xl text-xs font-semibold bg-sky-700 text-white shadow-lg shadow-sky-700/20 flex items-center gap-2 transition-all'
        : 'px-3.5 py-2 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 flex items-center gap-2 transition-all';

      const iconColor = isActive ? 'text-white' : escapeHtml(cat.iconColor);
      const tabLabel = (cat.label && (cat.label[lang] || cat.label.en)) || '';
      btn.innerHTML = `<i data-lucide="${escapeHtml(cat.icon)}" class="w-3.5 h-3.5 ${iconColor}"></i><span>${escapeHtml(tabLabel)}</span>`;
      btn.addEventListener('click', () => {
        if (currentCategory !== idx) switchCategoryAnimated(idx);
      });
      container.appendChild(btn);
    });

    if (!skipLucide && window.lucide) lucide.createIcons({ root: container });
  }

  function renderView(skipLucide = false) {
    const cat = categories[currentCategory];
    if (!cat) return;
    const items = cat.items || [];
    const metaEl = byId('countMeta');
    if (metaEl) metaEl.textContent = `${items.length} SKILLS`;

    if (currentMode === 'grid') {
      if (orbitScene) orbitScene.pause();
      render3DSpinFlipGrid(items, skipLucide);
    } else {
      render3DOrbitWheel(cat, items, true);
    }
  }

  function switchCategoryAnimated(nextIndex) {
    ensureBrandSvgs(() => {
      if (currentMode === 'grid') {
        const gridWrap = byId('gridWrap');
        const oldCards = gridWrap ? gridWrap.querySelectorAll('.skill-grid-item') : [];
        oldCards.forEach((c) => c.classList.add('is-exiting'));
        setTimeout(() => {
          currentCategory = nextIndex;
          activeOrbitIdx = 0;
          renderTabs();
          renderView();
        }, 210);
      } else {
        currentCategory = nextIndex;
        activeOrbitIdx = 0;
        renderTabs();
        renderView();
      }
    });
  }

  function switchMode(mode, shouldRender = true) {
    currentMode = mode;
    const btnGrid = byId('btnGrid');
    const btnOrbit = byId('btnOrbit');
    const gridWrap = byId('gridWrap');
    const orbitWrap = byId('orbitWrap');
    if (!btnGrid || !btnOrbit || !gridWrap || !orbitWrap) return;

    if (mode === 'grid') {
      btnGrid.className = 'px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 bg-sky-700 text-white shadow-sm transition-all';
      btnOrbit.className = 'px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all';
      gridWrap.classList.remove('hidden');
      orbitWrap.classList.add('hidden');
      if (orbitScene) orbitScene.pause();
    } else {
      btnOrbit.className = 'px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 bg-sky-700 text-white shadow-sm transition-all';
      btnGrid.className = 'px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all';
      gridWrap.classList.add('hidden');
      orbitWrap.classList.remove('hidden');
      if (window.lucide) lucide.createIcons({ root: orbitWrap });
    }
    if (shouldRender) ensureBrandSvgs(() => renderView());
  }

  function replay() {
    const btn = byId('btnReplay');
    if (btn) btn.classList.add('replay-spinning');
    if (currentMode === 'orbit' && orbitScene) {
      orbitScene.replay();
    } else {
      ensureBrandSvgs(() => renderView());
    }
    if (btn) setTimeout(() => btn.classList.remove('replay-spinning'), 620);
  }

  function toggleSpin() {
    isManualPaused = !isManualPaused;
    if (orbitScene) orbitScene.setManualPaused(isManualPaused);
    updateOrbitSpinLabel();
  }

  return {
    hydrate(isInitial = true) {
      injectSkillsStyles();
      switchMode(currentMode, false);
      renderTabs(isInitial);
      ensureBrandSvgs(() => {
        setTimeout(() => renderView(isInitial), 0);
      });
    },
    selectTab(nextIndex) {
      if (currentCategory !== nextIndex) switchCategoryAnimated(nextIndex);
    },
    switchMode,
    replay,
    toggleSpin,
    updateOrbitSpinLabel,
    updateOrbitInspector
  };
}
