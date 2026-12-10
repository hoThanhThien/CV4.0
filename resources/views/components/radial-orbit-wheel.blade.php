{{--
  Component: Synchronized 3D Skill Matrix & True 3D Gyroscopic Orbit Wheel (About Page)
  100% synchronized with Home Page: preserves 3D Flip Card Grid + Mode Switcher + True 3D Sphere + 3D Inspector + Live Bilingual DB Sync.
--}}
@props(['skillCategories' => []])
@php
    $isVi = app()->getLocale() === 'vi';
    $resolvedCategories = !empty($skillCategories)
        ? $skillCategories
        : \App\Support\SkillMatrixBuilder::build(\App\Support\PortfolioCache::rememberSkills());
@endphp

<div id="radialOrbitSection" class="radial-orbit-wrapper scroll-mt-24 w-full my-6 space-y-4">
  {{-- Synchronized Mode Switcher Toolbar (Clean Single Row Above Card, Exact Parity with Home) --}}
  <div class="flex flex-wrap items-center justify-end gap-2">
    <div class="inline-flex flex-wrap p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm font-mono text-xs">
      <button type="button" id="radialBtnModeGrid" class="px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 bg-sky-700 text-white shadow-sm transition-all">
        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
        <span data-en="3D Spin & Flip Grid" data-vi="Lưới Xoay & Lật 3D">{{ $isVi ? 'Lưới Xoay & Lật 3D' : '3D Spin & Flip Grid' }}</span>
      </button>
      <button type="button" id="radialBtnModeOrbit" class="px-2.5 sm:px-3 py-1.5 rounded-lg font-semibold flex items-center gap-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
        <i data-lucide="orbit" class="w-3.5 h-3.5"></i>
        <span data-en="3D Orbit Wheel" data-vi="Vòng xoay Quỹ đạo 3D">{{ $isVi ? 'Vòng xoay Quỹ đạo 3D' : '3D Orbit Wheel' }}</span>
      </button>
    </div>

    <button type="button" id="radialBtnSpinAgain" class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sky-700 dark:text-sky-400 font-mono text-xs font-bold hover:bg-sky-50 dark:hover:bg-slate-800 shadow-sm active:scale-95 transition-all">
      <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
      <span data-en="Spin Again" data-vi="Quay lại">{{ $isVi ? 'Quay lại' : 'Spin Again' }}</span>
    </button>
  </div>

  <div class="bg-white dark:bg-slate-900/90 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm p-4 sm:p-8 space-y-5 sm:space-y-6">

    {{-- Full-Width Bilingual Category Tabs (Zero Wrapping) --}}
    <div id="radialCategoryTabs" class="flex flex-wrap items-center gap-2 pb-4 border-b border-slate-100 dark:border-slate-800 min-h-[52px]">
      {{-- Dynamically rendered from synced bilingual DB skillCategories --}}
    </div>

    {{-- Hint & Active Count --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono text-sky-700 dark:text-sky-400 font-medium">
      <span data-en="✨ Hover or tap any skill card to 3D-flip & inspect real project usage" data-vi="✨ Rê chuột hoặc chạm vào thẻ kỹ năng để lật 3D 180° & xem dự án áp dụng thực tế">
        {{ $isVi ? '✨ Rê chuột hoặc chạm vào thẻ kỹ năng để lật 3D 180° & xem dự án áp dụng thực tế' : '✨ Hover or tap any skill card to 3D-flip & inspect real project usage' }}
      </span>
      <span id="radialSkillCountMeta" class="text-slate-600 dark:text-slate-400 text-xs">10 SKILLS</span>
    </div>

    {{-- MODE 1: 3D SPIN & FLIP CARD GRID (DEFAULT, PRESERVED & SYNCED) --}}
    <div id="radialGridModeWrap" class="skill-grid-wrap grid grid-cols-1 min-[440px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4 min-h-[320px]">
    </div>

    {{-- MODE 2: TRUE 3D GYROSCOPIC ORBIT SPHERE + RIGHT 3D INSPECTOR --}}
    <div id="radialOrbitModeWrap" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">

      {{-- Left Stage: Interactive True 3D Gyroscopic Sphere --}}
      <div id="radialOrbitStage" class="orbit-stage-3d isolate lg:col-span-7 min-w-0 w-full rounded-2xl pt-9 pb-11 px-3 sm:px-4 bg-gradient-to-b from-sky-50/80 via-white to-indigo-50/55 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950/55 border border-slate-200/80 dark:border-slate-800 flex items-center justify-center relative overflow-hidden select-none">

        <div class="orbit-floor-plane pointer-events-none" aria-hidden="true"></div>

        <div class="absolute top-3 left-3 sm:top-3.5 sm:left-4 font-mono text-xs text-slate-600 dark:text-slate-400 z-[360] pointer-events-none">3D_SPHERE // GYRO_ORBIT</div>
        <div class="absolute top-3 right-3 sm:top-3.5 sm:right-4 font-mono text-xs text-sky-700 dark:text-sky-400 font-semibold z-[360] hidden sm:inline-flex items-center gap-1.5 pointer-events-none">
          <i data-lucide="box" class="w-3.5 h-3.5"></i>
          <span data-en="360° DRAG • DEPTH Z" data-vi="KÉO XOAY 360° • 3D">{{ $isVi ? 'KÉO XOAY 360° • 3D' : '360° DRAG • DEPTH Z' }}</span>
        </div>
        <div class="absolute bottom-3 left-3 sm:bottom-3.5 sm:left-4 font-mono text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5 sm:gap-2 z-[360] pointer-events-none">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          <span id="radialCoordReadout">R=168px • N=10</span>
        </div>
        <button type="button" id="radialBtnSpinToggle" class="absolute bottom-2.5 right-2.5 sm:bottom-3 sm:right-3.5 z-[360] inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-200/90 dark:border-slate-700 text-xs font-mono font-semibold text-sky-700 dark:text-sky-400 hover:border-sky-400 shadow-sm transition-all">
          <i data-lucide="pause" id="radialSpinPauseIcon" class="w-3 h-3"></i>
          <i data-lucide="play" id="radialSpinPlayIcon" class="w-3 h-3 hidden"></i>
          <span id="radialSpinToggleLabel">{{ $isVi ? 'Đang xoay 3D' : '3D Orbiting' }}</span>
        </button>

        <div id="radialCanvasViewport" class="orbit-3d-viewport relative w-full cursor-grab active:cursor-grabbing">
          <div id="radialFloorShadow" class="orbit-3d-shadow pointer-events-none" aria-hidden="true"></div>
          <canvas id="radialBackCanvas" class="absolute inset-0 pointer-events-none" style="z-index: 40;" aria-hidden="true"></canvas>

          <div id="radialCoreOrb" class="orbit-core-orb absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 rounded-full flex flex-col items-center justify-center text-center p-1.5 sm:p-2 pointer-events-none" style="z-index: 150;">
            <span class="orbit-core-specular" aria-hidden="true"></span>
            <span class="orbit-core-ring" aria-hidden="true"></span>
            <div class="relative z-10 flex flex-col items-center">
              <div class="text-[8px] sm:text-[9px] font-mono tracking-wider text-sky-700 dark:text-sky-300 font-bold uppercase leading-none">ACTIVE CORE</div>
              <div id="radialHubTitle" class="text-[11px] sm:text-xs font-extrabold text-slate-900 dark:text-white leading-tight mt-0.5 px-1">Core Stack</div>
              <div id="radialHubCount" class="text-[9px] sm:text-[10px] font-mono text-emerald-700 dark:text-emerald-300 font-semibold mt-0.5 leading-none">10 Skills</div>
            </div>
          </div>

          <canvas id="radialFrontCanvas" class="absolute inset-0 pointer-events-none" style="z-index: 170;" aria-hidden="true"></canvas>

          <div id="radialOrbitNodesContainer" class="absolute inset-0 pointer-events-none">
          </div>
        </div>
      </div>

      {{-- Right Column: Synchronized 3D Orbit Inspector Card --}}
      <div class="lg:col-span-5 min-w-0 w-full spotlight-card bg-slate-50/70 dark:bg-slate-950/60 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 flex flex-col justify-between space-y-6">
        <div class="space-y-5 relative z-10">
          <div class="flex items-center justify-between border-b border-slate-200/70 dark:border-slate-800 pb-3.5">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400" data-en="3D Orbit Inspector" data-vi="Bảng soi Kỹ năng 3D">{{ $isVi ? 'Bảng soi Kỹ năng 3D' : '3D Orbit Inspector' }}</span>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-emerald-100/80 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300" data-en="Verified Proof" data-vi="Đã kiểm chứng">{{ $isVi ? 'Đã kiểm chứng' : 'Verified Proof' }}</span>
          </div>

          <div class="flex items-center gap-4">
            <div id="radialInspectorIconBox" class="w-14 h-14 rounded-2xl bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 shadow-sm flex items-center justify-center text-3xl">
              {!! \App\Support\TechIcon::render('Java', 'w-7 h-7') !!}
            </div>
            <div>
              <h3 id="radialInspectorSkillName" class="font-display text-2xl font-extrabold text-slate-900 dark:text-white">Java</h3>
              <span id="radialInspectorDomain" class="text-xs font-mono text-slate-600 dark:text-slate-400">{{ $isVi ? 'Backend Doanh nghiệp' : 'Enterprise Backend' }}</span>
            </div>
          </div>

          <div class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200/70 dark:border-slate-800 flex items-center justify-between gap-3">
            <div class="space-y-0.5 min-w-0">
              <div class="text-xs font-mono uppercase tracking-wider text-slate-600 dark:text-slate-400" data-en="Engineering Scope" data-vi="Lĩnh vực Ứng dụng">{{ $isVi ? 'Lĩnh vực Ứng dụng' : 'Engineering Scope' }}</div>
              <div id="radialInspectorScopeVal" class="text-xs font-mono font-bold text-slate-800 dark:text-slate-100 truncate">{{ $isVi ? 'Backend Doanh nghiệp' : 'Enterprise Backend' }}</div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/80 dark:border-emerald-500/30 font-mono text-xs font-bold text-emerald-800 dark:text-emerald-300 flex-shrink-0">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
              <span data-en="Production Ready" data-vi="Đã triển khai">{{ $isVi ? 'Đã triển khai' : 'Production Ready' }}</span>
            </span>
          </div>

          <div class="space-y-2">
            <div class="text-xs font-mono font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400" data-en="Real-World Production Proof" data-vi="Minh chứng Dự án Production">{{ $isVi ? 'Minh chứng Dự án Production' : 'Real-World Production Proof' }}</div>
            <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 space-y-1.5">
              <div id="radialInspectorProjectTitle" class="font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $isVi ? 'Hệ thống Quản lý Giặt ủi' : 'Laundry Management System' }}</div>
              <p id="radialInspectorProjectDesc" class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ $isVi ? 'Spring Boot REST API, máy trạng thái đơn hàng & JPA' : 'Spring Boot REST APIs, finite state order lifecycle & JPA' }}
              </p>
            </div>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-200/70 dark:border-slate-800 flex items-center justify-between font-mono text-xs text-slate-600 dark:text-slate-400 relative z-10">
          <span data-en="Hover / Tap wheel nodes to inspect" data-vi="Rê chuột / Chạm node trên vòng quay để xem">{{ $isVi ? 'Rê chuột / Chạm node trên vòng quay để xem' : 'Hover / Tap wheel nodes to inspect' }}</span>
          <span class="text-sky-700 dark:text-sky-400 font-bold">ACTIVE</span>
        </div>
      </div>

    </div>

  </div>

  <script>
    window.__PEARL_RADIAL_SKILLS__ = @json($resolvedCategories);
  </script>
  <script src="{{ asset('js/radial-orbit-wheel.js') }}?v={{ @filemtime(public_path('js/radial-orbit-wheel.js')) ?: 1 }}" async></script>
</div>
