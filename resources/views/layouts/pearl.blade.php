@php
    $isVi = app()->getLocale() === 'vi';
    $activeNav = trim($__env->yieldContent('active_nav', ''));
    $navMode = trim($__env->yieldContent('nav_mode', 'subpage'));
    $isHomeNav = $navMode === 'home';
    $defaultDesc = $isVi
        ? 'Portfolio Kỹ sư Phần mềm Hồ Thành Thiện — Chuyên sâu Web Systems (Laravel, Spring Boot, Odoo ERP) và Applied RAG AI.'
        : 'Software Engineer Portfolio of Ho Thanh Thien — Full-Stack Web Systems (Laravel, Spring Boot, Odoo ERP) & Applied RAG AI.';
@endphp
<!DOCTYPE html>
<html lang="{{ $isVi ? 'vi' : 'en' }}" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', ($isVi ? 'Hồ Thành Thiện' : 'Ho Thanh Thien') . ' | Portfolio')</title>
  <meta name="description" content="@yield('description', $defaultDesc)">
  <meta name="keywords" content="@yield('keywords', 'Ho Thanh Thien, Software Engineer, Full-Stack Developer, Laravel, Spring Boot, RAG AI, Odoo ERP')">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="{{ url()->current() }}">

  {{-- OpenGraph Meta --}}
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:title" content="@yield('title', ($isVi ? 'Hồ Thành Thiện' : 'Ho Thanh Thien') . ' | Portfolio')">
  <meta property="og:description" content="@yield('description', $defaultDesc)">
  <meta property="og:image" content="@yield('og_image', asset('images/og-image.webp'))">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="@yield('title', ($isVi ? 'Hồ Thành Thiện' : 'Ho Thanh Thien') . ' | Portfolio')">
  <meta name="twitter:description" content="@yield('description', $defaultDesc)">
  <meta name="twitter:image" content="@yield('og_image', asset('images/og-image.webp'))">

  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
  <link rel="icon" type="image/webp" sizes="64x64" href="{{ asset('favicon.webp') }}">

  @yield('meta')
  @yield('structured_data')

  {{-- Preload Primary Variable WebFonts (Subsetted Latin WOFF2) --}}
  <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/inter-400-latin.woff2') }}" crossorigin fetchpriority="high">
  <link rel="preload" as="font" type="font/woff2" href="{{ asset('fonts/space-grotesk-600-latin.woff2') }}" crossorigin fetchpriority="high">

  {{-- FOUC Prevention: apply stored theme before CSS paints --}}
  <script>
    if (localStorage.getItem('thien_theme') === 'dark') {
      document.documentElement.classList.add('dark');
    }
  </script>

  @php
    $pearlCssPath = public_path('css/pearl.css');
    $pearlCssInline = is_file($pearlCssPath) ? file_get_contents($pearlCssPath) : '';
    $yieldedStyles = trim($__env->yieldContent('styles'));
  @endphp

  @if($pearlCssInline !== '')
    <style>{!! $pearlCssInline !!}@if($yieldedStyles !== ''){{ "\n" . $yieldedStyles }}@endif</style>
  @else
    <link rel="stylesheet" href="{{ asset('css/pearl.css') }}?v={{ @filemtime($pearlCssPath) ?: 1 }}">
    @if($yieldedStyles !== '')
      <style>{!! $yieldedStyles !!}</style>
    @endif
  @endif

  {{-- Self-Hosted Bundled Lucide Icons (Async post-paint) --}}
  <script src="{{ asset('js/lucide-pearl.js') }}?v={{ @filemtime(public_path('js/lucide-pearl.js')) ?: 1 }}" async fetchpriority="low"></script>
</head>
<body class="bg-tech-grid text-slate-900 dark:text-slate-100 antialiased selection:bg-sky-500/20 selection:text-sky-700 dark:selection:text-sky-300 relative overflow-x-clip min-h-screen flex flex-col">

  {{-- Static Pastel Ambient Backdrop (Zero GPU Blur Animation Cost) --}}
  <div class="fixed inset-0 pointer-events-none -z-10 opacity-75 dark:opacity-45" style="background: radial-gradient(520px circle at 8% 8%, rgba(56, 189, 248, 0.16), transparent 65%), radial-gradient(560px circle at 92% 40%, rgba(99, 102, 241, 0.14), transparent 65%), radial-gradient(500px circle at 42% 94%, rgba(16, 185, 129, 0.12), transparent 65%);"></div>

  {{-- =========================================================================
       FLOATING ARCHITECTURAL GLASS HEADER (2026 PEARL WHITE & DARK MODE)
  ========================================================================= --}}
  <header id="pearlHeader" class="sticky top-2.5 sm:top-4 z-50 px-3 sm:px-6 pointer-events-none">
    <div id="pearlNavBar" class="pearl-nav-pill pointer-events-auto max-w-7xl mx-auto frosted-glass rounded-2xl lg:rounded-full border border-slate-900/[0.08] dark:border-white/[0.10] shadow-[0_8px_30px_-10px_rgba(15,23,42,0.11)] dark:shadow-[0_14px_38px_-12px_rgba(0,0,0,0.62)] ring-1 ring-inset ring-white/80 dark:ring-white/[0.06] px-2.5 sm:px-3.5 h-14 flex items-center justify-between gap-2 sm:gap-4 transition-all duration-300">

      {{-- Left: Brand Identity with Embedded Availability Beacon --}}
      <a href="{{ route('home') }}" class="flex items-center gap-2.5 pl-0.5 pr-1 font-display font-extrabold text-[15px] tracking-tight text-slate-900 dark:text-white group flex-shrink-0">
        <span class="relative w-8 h-8 rounded-full p-[1.5px] bg-gradient-to-br from-sky-500 via-indigo-500 to-emerald-400 shadow-sm flex-shrink-0 group-hover:scale-105 transition-transform">
          <img src="{{ asset('images/avatar-sm.webp') }}" width="32" height="32" alt="Ho Thanh Thien Logo" class="w-full h-full rounded-full object-cover bg-white dark:bg-slate-900">
          <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-slate-950" title="{{ $isVi ? 'Sẵn sàng hợp tác' : 'Available for Hire' }}"></span>
        </span>
        <span class="hidden sm:inline whitespace-nowrap" data-i18n="brand_name">{{ $isVi ? 'Hồ Thành Thiện' : 'Ho Thanh Thien' }}</span>
      </a>

      {{-- Center: Inlaid Segmented Pill Navigation Track --}}
      @if($isHomeNav)
        <nav id="pearlDesktopNav" aria-label="Primary Navigation" class="hidden lg:flex items-center gap-0.5 p-1 rounded-full bg-slate-900/[0.04] dark:bg-white/[0.045] border border-slate-900/[0.05] dark:border-white/[0.06] text-[13px] font-medium">
          <a href="#skills" data-scroll-target="skills" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap" data-i18n="nav_skills">
            {{ $isVi ? 'Kỹ năng' : 'Tech Stack' }}
          </a>
          <a href="#projects" data-scroll-target="projects" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap" data-i18n="nav_projects">
            {{ $isVi ? 'Dự án Nổi bật' : 'Selected Work' }}
          </a>
          <a href="#credentials" data-scroll-target="credentials" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap" data-i18n="nav_credentials">
            {{ $isVi ? 'Bằng cấp & PDF' : 'Credentials' }}
          </a>
          <a href="#blog" data-scroll-target="blog" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap" data-i18n="nav_blog">
            {{ $isVi ? 'Blog Kỹ thuật' : 'Engineering Blog' }}
          </a>
          <span class="w-px h-4 bg-slate-900/10 dark:bg-white/15 mx-1 flex-shrink-0" aria-hidden="true"></span>
          <a href="{{ route('about') }}" class="pearl-nav-link inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap group">
            <span data-i18n="nav_about">{{ $isVi ? 'Giới thiệu' : 'About' }}</span>
            <i data-lucide="arrow-up-right" class="w-3 h-3 opacity-60 group-hover:opacity-100 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-all"></i>
          </a>
        </nav>
      @else
        <nav id="pearlDesktopNav" aria-label="Primary Navigation" class="hidden lg:flex items-center gap-0.5 p-1 rounded-full bg-slate-900/[0.04] dark:bg-white/[0.045] border border-slate-900/[0.05] dark:border-white/[0.06] text-[13px] font-medium">
          <a href="{{ route('about') }}" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap {{ $activeNav === 'about' ? 'is-active' : '' }}" data-i18n="nav_about">
            {{ $isVi ? 'Giới thiệu' : 'About' }}
          </a>
          <a href="{{ route('projects.index') }}" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap {{ $activeNav === 'projects' ? 'is-active' : '' }}" data-i18n="nav_all_projects">
            {{ $isVi ? 'Kho Dự án' : 'Projects' }}
          </a>
          <a href="{{ route('certificates') }}" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap {{ $activeNav === 'credentials' ? 'is-active' : '' }}" data-i18n="nav_credentials">
            {{ $isVi ? 'Bằng cấp & PDF' : 'Credentials' }}
          </a>
          <a href="{{ route('blog.index') }}" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap {{ $activeNav === 'blog' ? 'is-active' : '' }}" data-i18n="nav_blog">
            {{ $isVi ? 'Blog Kỹ thuật' : 'Engineering Blog' }}
          </a>
          <a href="{{ route('home') }}#skills" class="pearl-nav-link px-3.5 py-1.5 rounded-full transition-all duration-200 whitespace-nowrap" data-i18n="nav_skills">
            {{ $isVi ? 'Kỹ năng' : 'Tech Stack' }}
          </a>
        </nav>
      @endif

      {{-- Right Controls: Segmented EN/VI Pill + Circular Glass Theme Icon + Sleek CTA Pill --}}
      <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
        <div class="inline-flex items-center p-0.5 rounded-full bg-slate-900/[0.045] dark:bg-white/[0.06] border border-slate-900/[0.06] dark:border-white/[0.08] font-mono text-[11px]">
          <button type="button" id="btnLangEn" onclick="setLanguage('en', true)" class="px-2.5 py-1 rounded-full font-bold transition-all">EN</button>
          <button type="button" id="btnLangVi" onclick="setLanguage('vi', true)" class="px-2.5 py-1 rounded-full font-bold transition-all">VI</button>
        </div>

        <button type="button" id="themeToggleBtn" onclick="toggleTheme()" aria-label="{{ $isVi ? 'Chuyển giao diện Sáng hoặc Tối' : 'Toggle Light or Dark theme' }}" title="{{ $isVi ? 'Đổi giao diện Sáng / Tối' : 'Switch Light / Dark theme' }}" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-white/90 dark:bg-slate-800/90 border border-slate-900/[0.08] dark:border-white/[0.10] text-slate-700 dark:text-slate-200 hover:border-sky-400/70 hover:text-sky-700 dark:hover:text-sky-300 shadow-sm active:scale-95 transition-all">
          <i data-lucide="moon" id="themeIconDark" class="w-4 h-4 text-indigo-600"></i>
          <i data-lucide="sun" id="themeIconLight" class="w-4 h-4 text-amber-400 hidden"></i>
          <span id="themeToggleLabel" class="sr-only">Dark BG</span>
        </button>

        <a href="{{ route('contact') }}" @if($activeNav === 'contact') aria-current="page" @endif class="hidden sm:inline-flex items-center gap-1.5 h-9 px-4 rounded-full {{ $activeNav === 'contact' ? 'bg-sky-700 text-white shadow-md shadow-sky-700/25 hover:bg-sky-800' : 'bg-slate-950 dark:bg-sky-500 text-white hover:bg-sky-700 dark:hover:bg-sky-400 shadow-[0_6px_18px_-6px_rgba(2,132,199,0.45)]' }} text-xs font-semibold transition-all group whitespace-nowrap">
          <span data-i18n="nav_hire">{{ $isVi ? 'Liên hệ ngay' : 'Hire Me' }}</span>
          <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"></i>
        </a>

        <button type="button" id="mobileMenuBtn" onclick="toggleMobileMenu()" class="lg:hidden w-9 h-9 rounded-full inline-flex items-center justify-center bg-white/90 dark:bg-slate-800/90 border border-slate-900/[0.08] dark:border-white/[0.10] text-slate-700 dark:text-slate-200 shadow-sm active:scale-95 transition-all" aria-label="Menu">
          <i data-lucide="menu" id="mobileMenuOpenIcon" class="w-4 h-4"></i>
          <i data-lucide="x" id="mobileMenuCloseIcon" class="w-4 h-4 hidden"></i>
        </button>
      </div>

    </div>

    {{-- Detached Floating Mobile & Tablet Glass Navigation Sheet --}}
    <div id="mobileMenuPanel" class="hidden lg:hidden pointer-events-auto max-w-7xl mx-auto mt-2 rounded-2xl frosted-glass border border-slate-900/[0.08] dark:border-white/[0.10] shadow-xl p-3 space-y-1 text-sm font-medium text-slate-700 dark:text-slate-200">
      @if($isHomeNav)
        <a href="#skills" onclick="closeMobileMenu()" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_skills">{{ $isVi ? 'Kỹ năng' : 'Tech Stack' }}</a>
        <a href="#projects" onclick="closeMobileMenu()" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_projects">{{ $isVi ? 'Dự án Nổi bật' : 'Selected Work' }}</a>
        <a href="#credentials" onclick="closeMobileMenu()" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_credentials">{{ $isVi ? 'Bằng cấp & PDF' : 'Credentials' }}</a>
        <a href="#blog" onclick="closeMobileMenu()" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_blog">{{ $isVi ? 'Blog Kỹ thuật' : 'Engineering Blog' }}</a>
        <a href="{{ route('about') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_about">{{ $isVi ? 'Giới thiệu' : 'About' }}</a>
        <a href="{{ route('projects.index') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_all_projects">{{ $isVi ? 'Kho Dự án' : 'Archive' }}</a>
      @else
        <a href="{{ route('about') }}" class="block px-3.5 py-2.5 rounded-xl transition-colors {{ $activeNav === 'about' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-400 font-semibold' : 'hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06]' }}" data-i18n="nav_about">{{ $isVi ? 'Giới thiệu' : 'About' }}</a>
        <a href="{{ route('projects.index') }}" class="block px-3.5 py-2.5 rounded-xl transition-colors {{ $activeNav === 'projects' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-400 font-semibold' : 'hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06]' }}" data-i18n="nav_all_projects">{{ $isVi ? 'Kho Dự án' : 'Projects' }}</a>
        <a href="{{ route('certificates') }}" class="block px-3.5 py-2.5 rounded-xl transition-colors {{ $activeNav === 'credentials' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-400 font-semibold' : 'hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06]' }}" data-i18n="nav_credentials">{{ $isVi ? 'Bằng cấp & PDF' : 'Credentials' }}</a>
        <a href="{{ route('blog.index') }}" class="block px-3.5 py-2.5 rounded-xl transition-colors {{ $activeNav === 'blog' ? 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-400 font-semibold' : 'hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06]' }}" data-i18n="nav_blog">{{ $isVi ? 'Blog Kỹ thuật' : 'Engineering Blog' }}</a>
        <a href="{{ route('home') }}#skills" class="block px-3.5 py-2.5 rounded-xl hover:bg-slate-900/[0.04] dark:hover:bg-white/[0.06] transition-colors" data-i18n="nav_skills">{{ $isVi ? 'Kỹ năng' : 'Tech Stack' }}</a>
      @endif
      <div class="pt-2 mt-1 border-t border-slate-200/70 dark:border-slate-800/80">
        <a href="{{ route('contact') }}" @if($activeNav === 'contact') aria-current="page" @endif class="flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl {{ $activeNav === 'contact' ? 'bg-sky-700 text-white' : 'bg-slate-950 dark:bg-sky-500 text-white' }} font-semibold text-xs shadow-sm" data-i18n="nav_hire">
          {{ $isVi ? 'Liên hệ ngay' : 'Hire Me' }}
        </a>
      </div>
    </div>
  </header>

  <main class="@yield('main_class', 'flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-10')">
    @yield('content')
  </main>

  {{-- =========================================================================
       FOOTER (SYNCHRONIZED PEARL WHITE + DARK MODE TOGGLE)
  ========================================================================= --}}
  <footer class="border-t border-slate-200/80 dark:border-slate-800/80 bg-white/70 dark:bg-slate-950/70 backdrop-blur-md py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-6">
      <div class="space-y-1 text-center md:text-left">
        <div class="font-display font-extrabold text-base text-slate-900 dark:text-white flex items-center justify-center md:justify-start gap-2">
          <span class="w-6 h-6 rounded-lg overflow-hidden bg-gradient-to-br from-sky-500 to-indigo-600 inline-flex items-center justify-center shadow-sm">
            <img src="{{ asset('images/avatar-sm.webp') }}" width="24" height="24" alt="Ho Thanh Thien Logo" class="w-6 h-6 object-cover">
          </span>
          <span data-i18n="brand_name">{{ $isVi ? 'Hồ Thành Thiện' : 'Ho Thanh Thien' }}</span>
        </div>
        <p class="text-xs font-mono text-slate-600 dark:text-slate-400" data-i18n="footer_subtitle">
          Full-Stack Web Systems &amp; Applied RAG AI Engineer &bull; Ho Chi Minh City, Vietnam
        </p>
      </div>

      <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs font-mono text-slate-700 dark:text-slate-300">
        <a href="mailto:hothanhthien119@gmail.com" class="inline-flex items-center gap-1.5 py-1.5 hover:text-sky-700 dark:hover:text-sky-400 transition-colors">
          <i data-lucide="mail" class="w-3.5 h-3.5 text-sky-700 dark:text-sky-400"></i>
          <span>hothanhthien119@gmail.com</span>
        </a>
        <a href="tel:+84375227764" class="inline-flex items-center gap-1.5 py-1.5 hover:text-sky-700 dark:hover:text-sky-400 transition-colors">
          <i data-lucide="phone" class="w-3.5 h-3.5 text-emerald-700 dark:text-emerald-400"></i>
          <span>+84 375 227 764</span>
        </a>
        <a href="https://github.com/hoThanhThien" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 py-1.5 hover:text-sky-700 dark:hover:text-sky-400 transition-colors">
          <i data-lucide="github" class="w-3.5 h-3.5"></i>
          <span>GitHub</span>
        </a>
      </div>
    </div>
  </footer>

  @yield('floating_widgets')

  {{-- =========================================================================
       SHARED VANILLA JS ENGINE (SPOTLIGHT GLOW, THEME TOGGLE, EN/VI I18N)
  ========================================================================= --}}
  <script>
    let currentLang = "{{ $isVi ? 'vi' : 'en' }}";

    // 1. Mouse-Tracking Spotlight Glow (rAF + hovered card only, zero forced reflow)
    let spotlightRaf = 0;
    document.addEventListener('mousemove', (e) => {
      const card = e.target && e.target.closest ? e.target.closest('.spotlight-card') : null;
      if (!card) return;
      const cx = e.clientX;
      const cy = e.clientY;
      if (spotlightRaf) cancelAnimationFrame(spotlightRaf);
      spotlightRaf = requestAnimationFrame(() => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mouse-x', `${cx - rect.left}px`);
        card.style.setProperty('--mouse-y', `${cy - rect.top}px`);
      });
    }, { passive: true });

    // 2. White BG / Dark BG Toggle
    function toggleTheme() {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('thien_theme', isDark ? 'dark' : 'light');
      updateThemeUI(isDark);
    }

    function updateThemeUI(isDark) {
      const iconDark = document.getElementById('themeIconDark');
      const iconLight = document.getElementById('themeIconLight');
      const label = document.getElementById('themeToggleLabel');
      const btn = document.getElementById('themeToggleBtn');
      if (iconDark) iconDark.classList.toggle('hidden', isDark);
      if (iconLight) iconLight.classList.toggle('hidden', !isDark);
      const nextText = isDark
        ? (currentLang === 'vi' ? 'Nền Trắng' : 'White BG')
        : (currentLang === 'vi' ? 'Nền Tối' : 'Dark BG');
      if (label) {
        label.textContent = nextText;
      }
      if (btn) {
        btn.setAttribute('aria-label', nextText);
      }
    }

    // 3. Mobile Nav Toggle + Scroll Elevation & Home Scroll-Spy
    function toggleMobileMenu() {
      const panel = document.getElementById('mobileMenuPanel');
      if (!panel) return;
      const isHidden = panel.classList.toggle('hidden');
      const openIcon = document.getElementById('mobileMenuOpenIcon');
      const closeIcon = document.getElementById('mobileMenuCloseIcon');
      if (openIcon) openIcon.classList.toggle('hidden', !isHidden);
      if (closeIcon) closeIcon.classList.toggle('hidden', isHidden);
    }

    function closeMobileMenu() {
      const panel = document.getElementById('mobileMenuPanel');
      if (panel) panel.classList.add('hidden');
      const openIcon = document.getElementById('mobileMenuOpenIcon');
      const closeIcon = document.getElementById('mobileMenuCloseIcon');
      if (openIcon) openIcon.classList.remove('hidden');
      if (closeIcon) closeIcon.classList.add('hidden');
    }

    (function initFloatingHeader() {
      const navBar = document.getElementById('pearlNavBar');
      if (navBar) {
        const syncScroll = () => {
          navBar.setAttribute('data-scrolled', window.scrollY > 24 ? 'true' : 'false');
        };
        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });
      }

      const spyLinks = Array.from(document.querySelectorAll('#pearlDesktopNav a[data-scroll-target]'));
      if (spyLinks.length > 0) {
        const sections = spyLinks
          .map((link) => {
            const id = link.getAttribute('data-scroll-target');
            return { id, link, el: id ? document.getElementById(id) : null };
          })
          .filter((item) => item.el);

        let activeId = null;
        let clickLockUntil = 0;

        const setActiveTarget = (targetId) => {
          if (activeId === targetId) return;
          activeId = targetId;
          spyLinks.forEach((a) => {
            a.classList.toggle('is-active', a.getAttribute('data-scroll-target') === targetId);
          });
        };

        const computeActiveSection = () => {
          if (Date.now() < clickLockUntil || !sections.length) return;

          const scrollY = window.scrollY || window.pageYOffset || 0;
          const docHeight = document.documentElement.scrollHeight;
          const viewHeight = window.innerHeight;

          // At the bottom of the page, ensure the final on-page section (#blog) becomes active
          if (scrollY + viewHeight >= docHeight - 48) {
            setActiveTarget(sections[sections.length - 1].id);
            return;
          }

          const readingLine = Math.min(220, Math.round(viewHeight * 0.28));
          let current = null;
          for (let i = 0; i < sections.length; i++) {
            const rect = sections[i].el.getBoundingClientRect();
            if (rect.top <= readingLine) {
              current = sections[i].id;
            }
          }

          setActiveTarget(current);
        };

        spyLinks.forEach((link) => {
          link.addEventListener('click', () => {
            const targetId = link.getAttribute('data-scroll-target');
            if (targetId) {
              clickLockUntil = Date.now() + 750;
              setActiveTarget(targetId);
            }
          });
        });

        let spyRaf = 0;
        const onScrollSpy = () => {
          if (spyRaf) return;
          spyRaf = requestAnimationFrame(() => {
            spyRaf = 0;
            computeActiveSection();
          });
        };

        const initialHash = (window.location.hash || '').replace(/^#/, '');
        if (initialHash && sections.some((s) => s.id === initialHash)) {
          setActiveTarget(initialHash);
        } else {
          computeActiveSection();
        }

        window.addEventListener('scroll', onScrollSpy, { passive: true });
        window.addEventListener('resize', onScrollSpy, { passive: true });
        window.addEventListener('hashchange', () => {
          const hash = (window.location.hash || '').replace(/^#/, '');
          if (hash && sections.some((s) => s.id === hash)) {
            clickLockUntil = Date.now() + 750;
            setActiveTarget(hash);
          }
        });
      }
    })();

    // 4. Synchronized Base EN / VI Dictionary (Merged with page-specific PAGE_I18N)
    const BASE_I18N = {
      en: {
        brand_name: 'Ho Thanh Thien',
        nav_about: 'About',
        nav_projects: 'Selected Work',
        nav_skills: 'Tech Stack',
        nav_credentials: 'Credentials',
        nav_blog: 'Engineering Blog',
        nav_all_projects: 'Projects',
        nav_hire: 'Hire Me',
        breadcrumb_home: 'Home',
        btn_back_home: 'Overview',
        btn_brochure: 'Brochure PDF',
        footer_subtitle: 'Full-Stack Web Systems & Applied RAG AI Engineer • Ho Chi Minh City, Vietnam'
      },
      vi: {
        brand_name: 'Hồ Thành Thiện',
        nav_about: 'Giới thiệu',
        nav_projects: 'Dự án Nổi bật',
        nav_skills: 'Kỹ năng',
        nav_credentials: 'Bằng cấp & PDF',
        nav_blog: 'Blog Kỹ thuật',
        nav_all_projects: 'Kho Dự án',
        nav_hire: 'Liên hệ ngay',
        breadcrumb_home: 'Trang chủ',
        btn_back_home: 'Trang chủ',
        btn_brochure: 'Brochure PDF',
        footer_subtitle: 'Kỹ sư Hệ thống Web Full-Stack & Ứng dụng RAG AI • TP. Hồ Chí Minh, Việt Nam'
      }
    };

    function getMergedDict(lang) {
      const base = BASE_I18N[lang] || BASE_I18N.en;
      const page = (window.PAGE_I18N && window.PAGE_I18N[lang]) ? window.PAGE_I18N[lang] : {};
      return Object.assign({}, base, page);
    }

    function setLanguage(lang, syncSession = false) {
      currentLang = lang;
      window.currentLang = lang;
      localStorage.setItem('thien_lang', lang);

      const btnEn = document.getElementById('btnLangEn');
      const btnVi = document.getElementById('btnLangVi');
      if (btnEn && btnVi) {
        btnEn.className = lang === 'en'
          ? 'px-2.5 py-1 rounded-full font-bold bg-white dark:bg-slate-700 text-sky-700 dark:text-sky-300 shadow-sm'
          : 'px-2.5 py-1 rounded-full font-bold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white';
        btnVi.className = lang === 'vi'
          ? 'px-2.5 py-1 rounded-full font-bold bg-white dark:bg-slate-700 text-sky-700 dark:text-sky-300 shadow-sm'
          : 'px-2.5 py-1 rounded-full font-bold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white';
      }

      const dict = getMergedDict(lang);
      const isInitialMatchingSsr = !syncSession && lang === 'en' && (document.documentElement.lang || 'en') === 'en';

      if (!isInitialMatchingSsr) {
        document.querySelectorAll('[data-i18n]').forEach(el => {
          const key = el.getAttribute('data-i18n');
          if (dict[key]) {
            el.textContent = dict[key];
          }
        });

        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
          const key = el.getAttribute('data-i18n-placeholder');
          if (dict[key]) {
            el.setAttribute('placeholder', dict[key]);
          }
        });

        document.querySelectorAll('[data-en][data-vi]').forEach(el => {
          const val = lang === 'vi' ? el.getAttribute('data-vi') : el.getAttribute('data-en');
          if (val !== null) {
            el.textContent = val;
          }
        });

        document.querySelectorAll('[data-lang-block]').forEach(el => {
          el.classList.toggle('hidden', el.getAttribute('data-lang-block') !== lang);
        });
      }

      updateThemeUI(document.documentElement.classList.contains('dark'));

      if (typeof window.onPearlLangChange === 'function') {
        window.onPearlLangChange(lang, dict, syncSession);
      }

      try {
        window.dispatchEvent(new CustomEvent('pearl:langchange', { detail: { lang, syncSession } }));
      } catch (e) {}

      if (syncSession) {
        if ((document.documentElement.lang || 'en') !== lang) {
          const url = new URL(window.location.href);
          url.searchParams.set('lang', lang);
          window.location.assign(url.toString());
          return;
        }
        try { fetch(`/lang/${lang}`, { method: 'GET', credentials: 'same-origin' }); } catch (e) {}
      }
    }
  </script>

  @yield('scripts')

  <script>
    window.setLanguage = setLanguage;
    document.addEventListener('DOMContentLoaded', () => {
      const hydratePearl = () => {
        setTimeout(() => {
          window.__pearlHydrated = true;
          setLanguage(currentLang, false);
          if (window.lucide) lucide.createIcons();
        }, 0);
      };
      if (window.requestAnimationFrame) {
        requestAnimationFrame(hydratePearl);
      } else {
        hydratePearl();
      }
    });
  </script>
</body>
</html>
