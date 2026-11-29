function initRadialOrbitWheel() {
  const categoryTabs = document.getElementById('radialCategoryTabs');
  const radialOrbitStage = document.getElementById('radialOrbitStage');
  const orbitNodesContainer = document.getElementById('radialOrbitNodesContainer');
  const hubTitle = document.getElementById('radialHubTitle');
  const hubCount = document.getElementById('radialHubCount');
  const coordReadout = document.getElementById('radialCoordReadout');
  const btnSpinAgain = document.getElementById('radialBtnSpinAgain');
  const proofSkillName = document.getElementById('radialProofSkillName');
  const proofDetail = document.getElementById('radialProofDetail');

  if (!categoryTabs || !orbitNodesContainer) return;

  import(/* webpackChunkName: "brand-svgs" */ './brand-svgs').then(({ BRAND_SVGS }) => {
    const renderBrand = (key) => (BRAND_SVGS[key] || '')
      .replace(/__SZ__/g, 'w-4 h-4')
      .replace(/__ODOO__/g, 'w-6 h-3.5');

    const ICONS = {
      java: renderBrand('custom:java'),
      php: renderBrand('custom:php'),
      python: renderBrand('custom:python'),
      odoo: renderBrand('custom:odoo'),
      rag: renderBrand('custom:rag'),
      react: renderBrand('custom:react'),
      tailwind: renderBrand('custom:tailwindcss'),
      postgres: renderBrand('custom:postgresql'),
      docker: renderBrand('custom:docker'),
      figma: renderBrand('custom:figma'),
      laravel: renderBrand('custom:laravel'),
      spring: renderBrand('custom:spring'),
      jwt: renderBrand('custom:jwt'),
      fastapi: renderBrand('custom:fastapi'),
      chromadb: renderBrand('custom:vector'),
      mysql: renderBrand('custom:mysql'),
      sqlite: renderBrand('custom:sqlite'),
      js: renderBrand('custom:js'),
      nextjs: renderBrand('custom:nextjs'),
      nginx: renderBrand('custom:nginx'),
      git: renderBrand('custom:git'),
      linux: renderBrand('custom:linux'),
      cpanel: renderBrand('custom:cpanel')
    };

    const getTabIcon = (id, isActive) => {
      switch (id) {
        case 'core':
          return `<svg class="w-4 h-4 ${isActive ? 'text-white' : 'text-amber-500'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>`;
        case 'backend':
          return `<svg class="w-4 h-4 ${isActive ? 'text-white' : 'text-indigo-500'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>`;
        case 'rag':
          return `<svg class="w-4 h-4 ${isActive ? 'text-white' : 'text-sky-500'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>`;
        case 'frontend':
          return `<svg class="w-4 h-4 ${isActive ? 'text-white' : 'text-amber-500'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>`;
        case 'devops':
          return `<svg class="w-4 h-4 ${isActive ? 'text-white' : 'text-emerald-500'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10l8 4 8-4V7l-8-4-8 4zM4 7l8 4m0 0l8-4m-8 4v10"/></svg>`;
        default:
          return '';
      }
    };

    const CATEGORIES = [
      {
        id: 'core',
        title: 'Core Stack (Top 10)',
        hubName: 'Core Stack',
        items: [
          { name: 'Java', icon: ICONS.java, proof: 'Laundry System', desc: 'Spring Boot REST APIs & finite state order lifecycle' },
          { name: 'PHP', icon: ICONS.php, proof: 'Portfolio & CMS', desc: 'Laravel 11, Blade SSR, dynamic sitemaps & SQLite' },
          { name: 'Python', icon: ICONS.python, proof: 'Tourest RAG', desc: 'FastAPI async API, FAISS index & K-Means clustering' },
          { name: 'Odoo ERP', icon: ICONS.odoo, proof: 'Enmasys ERP', desc: 'Custom addons, ORM models & corporate sales flow' },
          { name: 'RAG AI', icon: ICONS.rag, proof: 'FAISS + BM25', desc: 'Hybrid vector + Cross-Encoder reranking & OOS routing' },
          { name: 'ReactJS', icon: ICONS.react, proof: 'Admin Dashboards', desc: 'Modular components, responsive reactive portals' },
          { name: 'Tailwind', icon: ICONS.tailwind, proof: 'Swiss Grid UI', desc: 'Editorial token system, high-contrast dark & light' },
          { name: 'PostgreSQL', icon: ICONS.postgres, proof: 'AIPower DB', desc: 'JSONB schema, indexed queries & ACID transactions' },
          { name: 'Docker', icon: ICONS.docker, proof: 'DevOps Stacks', desc: 'Compose orchestration for multi-container microservices' },
          { name: 'Figma', icon: ICONS.figma, proof: 'Design Honors', desc: '2nd Prize UTH Design Award, typography & brand identity' }
        ]
      },
      {
        id: 'backend',
        title: 'Backend & ERP',
        hubName: 'Backend & ERP',
        items: [
          { name: 'Laravel 11', icon: ICONS.laravel, proof: 'Production CMS', desc: 'Dynamic portfolio, bilingual VI/EN & Sanctum auth' },
          { name: 'Spring Boot', icon: ICONS.spring, proof: 'Laundry App', desc: 'Spring Data JPA, Hibernate & JWT security guards' },
          { name: 'Odoo Python', icon: ICONS.odoo, proof: 'Enterprise ERP', desc: 'Automated invoice workflows & stock management' },
          { name: 'FastAPI', icon: ICONS.fastapi, proof: 'Tourest API', desc: 'SQLAlchemy ORM, WebSocket CSKH & PayPal/MoMo webhooks' },
          { name: 'MySQL 8.0', icon: ICONS.mysql, proof: 'Normalized DB', desc: 'Relational 3NF schemas with cascade constraints' },
          { name: 'JWT Security', icon: ICONS.jwt, proof: 'RBAC Guards', desc: 'Token lifecycle & multi-tier authorization layers' }
        ]
      },
      {
        id: 'rag',
        title: 'RAG AI & Databases',
        hubName: 'RAG & Data',
        items: [
          { name: 'FAISS Vector', icon: ICONS.chromadb, proof: 'Tourest Index', desc: 'Dense semantic embeddings + L2 normalized k-NN' },
          { name: 'Applied RAG', icon: ICONS.rag, proof: 'Tourest Chatbot', desc: 'FAISS + BM25 + Cross-Encoder & Out-of-Scope routing' },
          { name: 'PostgreSQL', icon: ICONS.postgres, proof: 'Enterprise DB', desc: 'Reliable transactional storage & JSONB support' },
          { name: 'MySQL 8.0', icon: ICONS.mysql, proof: 'Tourest & CMS', desc: 'Relational 3NF schemas for tours, bookings & CMS' },
          { name: 'SQLite', icon: ICONS.sqlite, proof: 'Embedded Engine', desc: 'Fast in-memory tests & zero-config WAL database' },
          { name: 'Vector Search', icon: ICONS.chromadb, proof: 'Hybrid + Redis', desc: 'FAISS cosine retrieval with 2-tier Redis LRU cache' }
        ]
      },
      {
        id: 'frontend',
        title: 'Frontend & UI/UX',
        hubName: 'Frontend / UI',
        items: [
          { name: 'React 18', icon: ICONS.react, proof: 'Web Interfaces', desc: 'Functional hooks, clean state machines & portals' },
          { name: 'Tailwind CSS', icon: ICONS.tailwind, proof: 'Editorial Bento', desc: 'High-contrast design tokens & fluid mobile grids' },
          { name: 'Blade SSR', icon: ICONS.laravel, proof: 'Laravel Core', desc: 'Modular server-rendered components with zero bloat' },
          { name: 'JavaScript', icon: ICONS.js, proof: 'Trig Orbit Wheel', desc: 'Dynamic trigonometric radial math & custom palette' },
          { name: 'Figma Design', icon: ICONS.figma, proof: 'Brand Identity', desc: 'Award-winning Swiss grid layouts & WCAG accessibility' },
          { name: 'Next.js', icon: ICONS.nextjs, proof: 'Laundry Client', desc: 'SSR and customer pickup booking self-service' }
        ]
      },
      {
        id: 'devops',
        title: 'DevOps & Architecture',
        hubName: 'DevOps & Infra',
        items: [
          { name: 'Docker', icon: ICONS.docker, proof: 'Containerization', desc: 'Multi-stage Dockerfiles & isolated compose services' },
          { name: 'Nginx', icon: ICONS.nginx, proof: 'Live Server', desc: 'Reverse proxy, SSL termination & HTTP/2 routing' },
          { name: 'Git & GitHub', icon: ICONS.git, proof: 'Clean Branches', desc: 'Semantic commits & feature PR workflows' },
          { name: 'Linux / Bash', icon: ICONS.linux, proof: 'Daemon Cron', desc: 'Scheduled queue workers & automated sitemaps' },
          { name: 'cPanel Host', icon: ICONS.cpanel, proof: 'hothanhthien.io.vn', desc: 'Production DNS, database & cron configuration' }
        ]
      }
    ];

    let currentCatIndex = 0;

    function renderTabs() {
      categoryTabs.innerHTML = '';
      CATEGORIES.forEach((cat, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        const isActive = index === currentCatIndex;
        btn.className = isActive
          ? 'px-3.5 py-2 rounded-xl text-xs font-semibold bg-sky-700 text-white shadow-lg shadow-sky-700/20 flex items-center gap-2 transition-all duration-200'
          : 'px-3.5 py-2 rounded-xl text-xs font-semibold bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:border-slate-300 flex items-center gap-2 transition-all duration-200';

        btn.innerHTML = `${getTabIcon(cat.id, isActive)} <span>${cat.title}</span>`;
        btn.addEventListener('click', () => {
          if (currentCatIndex !== index) {
            currentCatIndex = index;
            renderTabs();
            renderWheel(true);
          }
        });
        categoryTabs.appendChild(btn);
      });
    }

    function syncRadialGeometry(nodeCount) {
      const viewport = document.getElementById('radialCanvasViewport');
      const section = document.getElementById('radialOrbitSection');
      if (!radialOrbitStage || !viewport || !section) return 184;

      const availWidth = viewport.clientWidth || radialOrbitStage.clientWidth || window.innerWidth;
      const scale = Math.max(0.52, Math.min(1, availWidth / 486));

      section.style.setProperty('--radial-scale', scale.toFixed(4));

      if (coordReadout && typeof nodeCount === 'number') {
        const effR = Math.round(184 * scale);
        coordReadout.textContent = `R=${effR}px • ${nodeCount} SKILLS`;
      }
      return 184;
    }

    function renderWheel(animate = true) {
      const cat = CATEGORIES[currentCatIndex];
      const items = cat.items;
      const N = items.length;

      hubTitle.textContent = cat.hubName;
      hubCount.textContent = `${N} Skills`;

      if (radialOrbitStage) radialOrbitStage.classList.remove('is-hover-paused');
      syncRadialGeometry(N);
      requestAnimationFrame(() => syncRadialGeometry(N));
      orbitNodesContainer.innerHTML = '';
      orbitNodesContainer.classList.remove('radial-spinning-ring');
      if (animate) {
        void orbitNodesContainer.offsetWidth;
      }
      orbitNodesContainer.classList.add('radial-spinning-ring');

      items.forEach((item, index) => {
        const angle = Math.round((360 / items.length) * index);
        const node = document.createElement('div');
        node.className = 'orbit-node';
        node.style.setProperty('--angle', `${angle}deg`);
        node.style.setProperty('--delay', `${index * 65}ms`);

        node.innerHTML = `
          <div class="radial-node-upright">
            <div class="flip-card-inner">
              <div class="flip-card-front">
                <span class="flex-shrink-0">${item.icon}</span>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 tracking-tight whitespace-nowrap">${item.name}</span>
              </div>
              <div class="flip-card-back">
                <span class="text-xs font-mono font-bold tracking-tight uppercase leading-tight line-clamp-1">${item.proof}</span>
                <span class="text-xs text-sky-100 font-mono line-clamp-1">${item.name}</span>
              </div>
            </div>
          </div>
        `;

        const updateProof = () => {
          proofSkillName.textContent = `${item.name}:`;
          proofDetail.textContent = `${item.proof} — ${item.desc}`;
        };

        node.addEventListener('pointerenter', (e) => {
          if (e.pointerType === 'touch') return;
          if (radialOrbitStage) radialOrbitStage.classList.add('is-hover-paused');
          updateProof();
        });
        node.addEventListener('pointerleave', (e) => {
          if (e.pointerType === 'touch') return;
          if (radialOrbitStage) radialOrbitStage.classList.remove('is-hover-paused');
        });
        node.addEventListener('pointerdown', (e) => {
          const root = document.getElementById('radialOrbitSection');
          if (root) root.classList.toggle('is-touch-input', e.pointerType === 'touch' || e.pointerType === 'pen');
        }, { passive: true });
        node.addEventListener('click', () => {
          node.classList.toggle('is-flipped');
          updateProof();
        });

        orbitNodesContainer.appendChild(node);
      });

      if (items.length > 0) {
        proofSkillName.textContent = `${items[0].name}:`;
        proofDetail.textContent = `${items[0].proof} — ${items[0].desc}`;
      }
    }

    if (btnSpinAgain) {
      btnSpinAgain.addEventListener('click', () => {
        btnSpinAgain.classList.add('spin-active');
        renderWheel(true);
        setTimeout(() => btnSpinAgain.classList.remove('spin-active'), 650);
      });
    }

    renderTabs();
    renderWheel(false);

    if (radialOrbitStage && typeof ResizeObserver !== 'undefined') {
      const ro = new ResizeObserver(() => {
        syncRadialGeometry(CATEGORIES[currentCatIndex].items.length);
      });
      ro.observe(radialOrbitStage);
    } else {
      window.addEventListener('resize', () => {
        syncRadialGeometry(CATEGORIES[currentCatIndex].items.length);
      });
    }
  });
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
    }, { rootMargin: '120px 0px' });
    io.observe(section);
  }

  ['pointerdown', 'touchstart', 'focusin'].forEach((evt) => {
    section.addEventListener(evt, run, { once: true, passive: true });
  });

  if (document.readyState === 'complete') {
    setTimeout(run, 3800);
  } else {
    window.addEventListener('load', () => setTimeout(run, 3800), { once: true });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', scheduleRadialInit);
} else {
  scheduleRadialInit();
}
