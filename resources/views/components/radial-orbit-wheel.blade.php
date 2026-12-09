{{--
  Component: True 3D Gyroscopic Sphere Skill Wheel (Clean Pearl White & Dark Mode UI)
  Interactive 360° 3D sphere projection, dual-layer front/back orbital ring occlusion around a lit 3D glass core orb,
  and 3D-flip skill proof cards.
--}}
@php
    $isVi = app()->getLocale() === 'vi';
@endphp

<div id="radialOrbitSection" class="radial-orbit-wrapper w-full my-8">
  <style>
    /* Ambient blueprint grid pattern */
    #radialOrbitSection .orbit-outer-wrapper {
      background-color: #f8fafc;
      background-image:
        radial-gradient(rgba(15, 23, 42, 0.045) 1px, transparent 1px),
        linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px);
      background-size: 38px 38px, 38px 38px, 38px 38px;
    }
    html.dark #radialOrbitSection .orbit-outer-wrapper {
      background-color: rgba(15, 23, 42, 0.72);
      background-image:
        radial-gradient(rgba(148, 163, 184, 0.09) 1px, transparent 1px),
        linear-gradient(to right, rgba(148, 163, 184, 0.06) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
    }

    /* True 3D Stage & Tilted Horizon Plane */
    #radialOrbitSection .radial-3d-viewport {
      height: 416px;
      touch-action: pan-y;
      user-select: none;
      -webkit-user-select: none;
      perspective: 960px;
    }
    #radialOrbitStage.is-dragging .radial-3d-viewport {
      cursor: grabbing;
    }
    #radialOrbitSection .radial-floor-plane {
      position: absolute;
      left: 50%;
      bottom: -36px;
      width: 128%;
      height: 190px;
      transform: translateX(-50%) perspective(520px) rotateX(74deg);
      background-image:
        radial-gradient(circle at 50% 45%, rgba(14, 165, 233, 0.13), transparent 62%),
        linear-gradient(to right, rgba(14, 165, 233, 0.09) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(14, 165, 233, 0.09) 1px, transparent 1px);
      background-size: 100% 100%, 28px 28px, 28px 28px;
      mask-image: radial-gradient(ellipse 68% 65% at 50% 50%, #000 18%, transparent 76%);
      -webkit-mask-image: radial-gradient(ellipse 68% 65% at 50% 50%, #000 18%, transparent 76%);
      opacity: 0.85;
    }
    html.dark #radialOrbitSection .radial-floor-plane {
      background-image:
        radial-gradient(circle at 50% 45%, rgba(56, 189, 248, 0.16), transparent 62%),
        linear-gradient(to right, rgba(56, 189, 248, 0.12) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(56, 189, 248, 0.12) 1px, transparent 1px);
    }
    #radialOrbitSection .radial-3d-shadow {
      position: absolute;
      left: 50%;
      transform: translate(-50%, -50%);
      border-radius: 9999px;
      background: radial-gradient(ellipse at center, rgba(14, 165, 233, 0.22) 0%, rgba(15, 23, 42, 0.11) 44%, transparent 72%);
      filter: blur(7px);
      z-index: 20;
      animation: radialShadowBreathe 5s ease-in-out infinite;
    }
    html.dark #radialOrbitSection .radial-3d-shadow {
      background: radial-gradient(ellipse at center, rgba(56, 189, 248, 0.28) 0%, rgba(2, 6, 23, 0.55) 48%, transparent 74%);
    }
    @keyframes radialShadowBreathe {
      0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.85; }
      50% { transform: translate(-50%, -50%) scale(0.92); opacity: 0.65; }
    }

    /* Volumetric Lit 3D Glass Core Sphere */
    #radialOrbitSection .radial-core-orb {
      --core-lx: 32%;
      --core-ly: 26%;
      background: radial-gradient(circle at var(--core-lx) var(--core-ly), #ffffff 0%, #f0f9ff 34%, #dbeafe 68%, #bae6fd 100%);
      border: 1.5px solid rgba(56, 189, 248, 0.58);
      box-shadow:
        inset -12px -16px 26px rgba(2, 132, 199, 0.22),
        inset 8px 10px 18px rgba(255, 255, 255, 0.95),
        0 18px 40px -8px rgba(14, 165, 233, 0.32),
        0 0 0 6px rgba(14, 165, 233, 0.07);
      overflow: hidden;
    }
    html.dark #radialOrbitSection .radial-core-orb {
      background: radial-gradient(circle at var(--core-lx) var(--core-ly), rgba(56, 189, 248, 0.34) 0%, rgba(15, 23, 42, 0.92) 48%, rgba(2, 6, 23, 0.98) 100%);
      border-color: rgba(56, 189, 248, 0.55);
      box-shadow:
        inset -12px -16px 28px rgba(2, 6, 23, 0.85),
        inset 8px 10px 22px rgba(125, 211, 252, 0.28),
        0 18px 46px -8px rgba(14, 165, 233, 0.42),
        0 0 0 6px rgba(56, 189, 248, 0.09);
    }
    #radialOrbitSection .radial-core-specular {
      position: absolute;
      top: 9%;
      left: 15%;
      width: 42%;
      height: 26%;
      border-radius: 9999px;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.88), rgba(255, 255, 255, 0));
      transform: rotate(-26deg);
      pointer-events: none;
    }
    html.dark #radialOrbitSection .radial-core-specular {
      background: linear-gradient(180deg, rgba(186, 230, 253, 0.45), rgba(186, 230, 253, 0));
    }
    #radialOrbitSection .radial-core-ring {
      position: absolute;
      inset: 8px;
      border-radius: 9999px;
      border: 1px dashed rgba(14, 165, 233, 0.38);
      transform: rotateX(64deg) rotateZ(12deg);
      pointer-events: none;
      animation: radialCoreSpin 14s linear infinite;
    }
    @keyframes radialCoreSpin {
      from { transform: rotateX(64deg) rotateZ(0deg); }
      to { transform: rotateX(64deg) rotateZ(360deg); }
    }

    /* 3D Projected Skill Flip Cards */
    #radialOrbitSection .orbit-node {
      position: absolute;
      left: 0;
      top: 0;
      user-select: none;
      pointer-events: auto;
      cursor: pointer;
      perspective: 900px;
      -webkit-perspective: 900px;
      will-change: transform, opacity;
      touch-action: manipulation;
      -webkit-tap-highlight-color: transparent;
    }
    #radialOrbitSection .flip-card-inner {
      position: relative;
      width: 108px;
      height: 44px;
      text-align: center;
      transition: transform 0.62s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease;
      transform-style: preserve-3d;
      -webkit-transform-style: preserve-3d;
      border-radius: 13px;
      will-change: transform;
    }
    @media (hover: hover) and (pointer: fine) {
      #radialOrbitSection:not(.is-touch-input) .orbit-node:hover .flip-card-inner {
        transform: rotateY(180deg) scale(1.06);
        box-shadow: 0 14px 28px -4px rgba(14, 165, 233, 0.32);
      }
    }
    #radialOrbitSection .orbit-node.is-flipped .flip-card-inner {
      transform: rotateY(180deg) scale(1.06);
      box-shadow: 0 14px 28px -4px rgba(14, 165, 233, 0.32);
    }

    #radialOrbitSection .flip-card-front,
    #radialOrbitSection .flip-card-back {
      position: absolute;
      inset: 0;
      -webkit-backface-visibility: hidden;
      backface-visibility: hidden;
      border-radius: 13px;
      display: flex;
      align-items: center;
      justify-content: center;
      transform-style: preserve-3d;
      -webkit-transform-style: preserve-3d;
    }
    #radialOrbitSection .flip-card-front {
      background: rgba(255, 255, 255, 0.96);
      border: 1px solid rgba(186, 230, 253, 0.92);
      box-shadow: 0 10px 24px -6px rgba(15, 23, 42, 0.13), inset 0 1px 0 rgba(255, 255, 255, 0.95);
      padding: 0 8px;
      gap: 6px;
      transform: rotateY(0deg) translateZ(1px);
      -webkit-transform: rotateY(0deg) translateZ(1px);
      z-index: 2;
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
    }
    #radialOrbitSection .orbit-node[data-depth="back"] .flip-card-front {
      background: rgba(248, 250, 252, 0.82);
      border-color: rgba(203, 213, 225, 0.72);
      box-shadow: 0 4px 10px -2px rgba(15, 23, 42, 0.06);
    }
    html.dark #radialOrbitSection .flip-card-front {
      background: rgba(30, 41, 59, 0.94);
      border-color: rgba(56, 189, 248, 0.42);
      box-shadow: 0 10px 24px -4px rgba(0, 0, 0, 0.55);
    }
    html.dark #radialOrbitSection .orbit-node[data-depth="back"] .flip-card-front {
      background: rgba(15, 23, 42, 0.78);
      border-color: rgba(51, 65, 85, 0.7);
    }
    #radialOrbitSection .orbit-node.is-active .flip-card-front {
      border-color: #0284c7;
      box-shadow: 0 12px 26px -4px rgba(14, 165, 233, 0.34), 0 0 0 2px rgba(14, 165, 233, 0.24);
    }

    #radialOrbitSection .flip-card-back {
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
      color: #ffffff;
      transform: rotateY(180deg) translateZ(1px);
      -webkit-transform: rotateY(180deg) translateZ(1px);
      padding: 0 7px;
      flex-direction: column;
      box-shadow: 0 10px 24px -2px rgba(2, 132, 199, 0.42);
      border: 1px solid rgba(125, 211, 252, 0.6);
      z-index: 1;
    }

    /* Nút Spin Again xoay 360 độ khi click */
    #radialOrbitSection .spin-active svg {
      animation: spin360 0.65s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes spin360 {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
  </style>

  <!-- 1. TÔNG MÀU & NỀN (CLEAN PEARL WHITE UI) -->
  <div class="orbit-outer-wrapper p-3 sm:p-6 rounded-[2rem] border border-slate-200/60 dark:border-slate-800 shadow-inner">

    <!-- Khung chứa chính (Outer Card) -->
    <div class="max-w-5xl w-full mx-auto bg-white dark:bg-slate-900/95 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 sm:p-8 space-y-6">

      <!-- 2. THANH TAB LỌC NHÓM KỸ NĂNG & NÚT SPIN AGAIN (Ở TRÊN) -->
      <div class="space-y-4">

        <!-- Hàng 1: 5 nút Tab bo góc rounded-xl -->
        <div id="radialCategoryTabs" class="flex flex-wrap items-center gap-2">
          <!-- Render tự động bằng JavaScript -->
        </div>

        <!-- Hàng 2: Dòng chữ hướng dẫn & Nút Spin Again -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1 border-t border-slate-100 dark:border-slate-800">
          <div class="flex items-center gap-1.5 font-mono text-xs text-sky-700 dark:text-sky-400 font-semibold tracking-wide">
            <span>✨</span>
            <span>{{ $isVi ? 'Kéo xoay cầu 3D 360° • Rê chuột hoặc chạm vào thẻ để lật 3D xem minh chứng dự án' : 'Drag 360° to spin the 3D sphere • Hover or tap any skill card to 3D-flip proof' }}</span>
          </div>

          <button id="radialBtnSpinAgain" type="button" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 text-sky-700 dark:text-sky-400 font-mono text-xs font-bold hover:bg-sky-50/70 dark:hover:bg-slate-800 hover:border-sky-300 transition-all active:scale-95 shadow-sm self-start sm:self-auto">
            <svg class="w-3.5 h-3.5 text-sky-700 dark:text-sky-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            <span>{{ $isVi ? 'Quay lại 3D' : 'Spin 3D Burst' }}</span>
          </button>
        </div>

      </div>

      <!-- 3. KHUNG SÂN KHẤU CHỨA QUẢ CẦU QUỸ ĐẠO 3D (Inner Stage) -->
      <div id="radialOrbitStage" class="rounded-2xl pt-9 pb-10 px-3 sm:px-4 bg-gradient-to-b from-sky-50/80 via-white to-indigo-50/55 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950/55 border border-slate-200/80 dark:border-slate-800 flex items-center justify-center relative overflow-hidden select-none">

        <div class="radial-floor-plane pointer-events-none" aria-hidden="true"></div>

        <!-- Thông số tọa độ & Technical HUD ở các góc -->
        <div class="absolute top-3 left-3 sm:top-4 sm:left-4 font-mono text-xs text-slate-600 dark:text-slate-400 tracking-wider z-[360] pointer-events-none">
          3D_SPHERE // GYRO_ORBIT
        </div>
        <div class="absolute bottom-3 left-3 sm:bottom-4 sm:left-4 font-mono text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5 sm:gap-2 z-[360] pointer-events-none">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
          <span id="radialCoordReadout">R=168px • 10 SKILLS</span>
        </div>
        <div class="absolute top-3 right-3 sm:top-4 sm:right-4 font-mono text-xs text-sky-700 dark:text-sky-400 font-semibold z-[360] pointer-events-none">
          {{ $isVi ? 'KÉO XOAY 360° • 3D' : '360° DRAG • DEPTH Z' }}
        </div>

        <div id="radialCanvasViewport" class="radial-3d-viewport relative w-full cursor-grab active:cursor-grabbing">
          <div id="radialFloorShadow" class="radial-3d-shadow pointer-events-none" aria-hidden="true"></div>
          <canvas id="radialBackCanvas" class="absolute inset-0 pointer-events-none" style="z-index: 40;" aria-hidden="true"></canvas>

          <!-- VÒNG TRÒN LÕI 3D Ở CHÍNH GIỮA (Volumetric 3D Glass Core Orb) -->
          <div id="radialCoreOrb" class="radial-core-orb absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 rounded-full flex flex-col items-center justify-center text-center p-1.5 sm:p-2 pointer-events-none" style="z-index: 150;">
            <span class="radial-core-specular" aria-hidden="true"></span>
            <span class="radial-core-ring" aria-hidden="true"></span>
            <div class="relative z-10 space-y-0.5">
              <div class="text-[8px] sm:text-[9px] font-mono tracking-wider text-sky-700 dark:text-sky-300 font-bold uppercase leading-none">
                ACTIVE CORE
              </div>
              <div id="radialHubTitle" class="text-[11px] sm:text-xs font-extrabold text-slate-900 dark:text-white leading-tight px-1" style="font-family: var(--font-display);">
                Core Stack
              </div>
              <div id="radialHubCount" class="text-[9px] sm:text-[10px] font-mono text-emerald-700 dark:text-emerald-300 font-semibold leading-none">
                10 Skills
              </div>
            </div>
          </div>

          <canvas id="radialFrontCanvas" class="absolute inset-0 pointer-events-none" style="z-index: 170;" aria-hidden="true"></canvas>

          <!-- Container chứa các thẻ kỹ năng 3D -->
          <div id="radialOrbitNodesContainer" class="absolute inset-0 pointer-events-none">
            <!-- Được gắn động qua JavaScript -->
          </div>
        </div>

      </div>

      <!-- Thanh hiển thị chi tiết dự án thực tế khi hover / tap -->
      <div id="radialFooterProofBar" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/90 border border-slate-200/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-mono">
        <div class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
          <span class="w-2 h-2 rounded-full bg-sky-600"></span>
          <span class="font-bold text-slate-800 dark:text-white" id="radialProofSkillName">Java:</span>
          <span id="radialProofDetail" class="text-slate-600 dark:text-slate-300">Laundry System — Spring Boot REST APIs &amp; finite state order lifecycle</span>
        </div>
        <span class="text-sky-700 dark:text-sky-400 font-bold self-end sm:self-auto">{{ $isVi ? 'Minh chứng Kiểm nghiệm Thực tế' : 'Verified Production Proof' }}</span>
      </div>

    </div>
  </div>

  <!-- JAVASCRIPT LOGIC -->
  <script src="{{ asset('js/radial-orbit-wheel.js') }}?v={{ @filemtime(public_path('js/radial-orbit-wheel.js')) ?: 1 }}" async></script>
</div>
