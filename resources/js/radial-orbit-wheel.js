import { createSkillsController } from './welcome-skills';

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getLang() {
  return window.currentLang || document.documentElement.lang || 'en';
}

function initRadialOrbitWheel() {
  const section = document.getElementById('radialOrbitSection');
  if (!section) return;

  const categories = Array.isArray(window.__PEARL_RADIAL_SKILLS__) ? window.__PEARL_RADIAL_SKILLS__ : [];
  if (categories.length === 0) return;

  const customBrandSvgs = {};
  let brandPromise = null;

  function ensureBrandSvgs(cb) {
    if (Object.keys(customBrandSvgs).length > 0) {
      if (cb) cb();
      return;
    }
    if (!brandPromise) {
      brandPromise = import(/* webpackChunkName: "brand-svgs" */ './brand-svgs')
        .then((m) => {
          Object.assign(customBrandSvgs, m.BRAND_SVGS || {});
        })
        .catch((err) => {
          brandPromise = null;
          throw err;
        });
    }
    if (cb) brandPromise.then(cb).catch(() => {});
  }

  const controller = createSkillsController({
    getLang,
    escapeHtml,
    categories,
    customBrandSvgs,
    ensureBrandSvgs,
    initialMode: 'grid',
    dom: {
      tabs: 'radialCategoryTabs',
      countMeta: 'radialSkillCountMeta',
      gridWrap: 'radialGridModeWrap',
      orbitWrap: 'radialOrbitModeWrap',
      btnGrid: 'radialBtnModeGrid',
      btnOrbit: 'radialBtnModeOrbit',
      btnReplay: 'radialBtnSpinAgain',
      stageBox: 'radialOrbitStage',
      viewport: 'radialCanvasViewport',
      backCanvas: 'radialBackCanvas',
      frontCanvas: 'radialFrontCanvas',
      coreOrb: 'radialCoreOrb',
      floorShadow: 'radialFloorShadow',
      nodesStage: 'radialOrbitNodesContainer',
      hubCategory: 'radialHubTitle',
      hubCount: 'radialHubCount',
      readout: 'radialCoordReadout',
      spinLabel: 'radialSpinToggleLabel',
      spinPauseIcon: 'radialSpinPauseIcon',
      spinPlayIcon: 'radialSpinPlayIcon',
      inspectorIcon: 'radialInspectorIconBox',
      inspectorName: 'radialInspectorSkillName',
      inspectorDomain: 'radialInspectorDomain',
      inspectorScope: 'radialInspectorScopeVal',
      inspectorProjectTitle: 'radialInspectorProjectTitle',
      inspectorProjectDesc: 'radialInspectorProjectDesc'
    }
  });

  const btnGrid = document.getElementById('radialBtnModeGrid');
  const btnOrbit = document.getElementById('radialBtnModeOrbit');
  const btnReplay = document.getElementById('radialBtnSpinAgain');
  const btnSpinToggle = document.getElementById('radialBtnSpinToggle');

  if (btnGrid) btnGrid.addEventListener('click', () => controller.switchMode('grid'));
  if (btnOrbit) btnOrbit.addEventListener('click', () => controller.switchMode('orbit'));
  if (btnReplay) btnReplay.addEventListener('click', () => controller.replay());
  if (btnSpinToggle) btnSpinToggle.addEventListener('click', () => controller.toggleSpin());

  window.switchRadialSkillMode = (mode) => controller.switchMode(mode);

  window.addEventListener('pearl:langchange', () => {
    controller.hydrate(false);
    controller.updateOrbitSpinLabel();
  });

  controller.hydrate(false);
}

function scheduleRadialInit() {
  let started = false;
  const run = () => {
    if (started) return;
    started = true;
    initRadialOrbitWheel();
  };

  const section = document.getElementById('radialOrbitSection');
  if (!section) return;

  if (typeof IntersectionObserver !== 'undefined') {
    const io = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        io.disconnect();
        run();
      }
    }, { rootMargin: '240px 0px' });
    io.observe(section);
  }

  ['pointerdown', 'touchstart', 'focusin'].forEach((evt) => {
    section.addEventListener(evt, run, { once: true, passive: true });
  });

  if (document.readyState === 'complete') {
    setTimeout(run, 1200);
  } else {
    window.addEventListener('load', () => setTimeout(run, 1200), { once: true });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', scheduleRadialInit);
} else {
  scheduleRadialInit();
}
