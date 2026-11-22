<?php
/**
 * Shared Site Footer Partial
 * Inspired by architectural dark editorial footer layout, adapted for ECAR London.
 */
$currentYear = date('Y');
?>
<footer id="site-footer" class="ecar-footer">
  <div class="ecar-footer-frame">
    <div class="ecar-footer-columns">
      <!-- Brand & Direct Dispatch -->
      <div class="ecar-footer-brand-column">
        <a href="hero-ev.php" class="ecar-footer-brand-lockup">
          <span class="brand-mark border-white/80">
            <span class="font-bold">E</span>
          </span>
          <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
        </a>

        <p class="ecar-footer-tagline font-serif">
          Quietly moving<br>London forward.
        </p>

        <div class="ecar-footer-contact-group">
          <span class="ecar-footer-label">24/7 Dispatch &amp; Concierge</span>
          <a href="mailto:dispatch@ecar-london.co.uk" class="ecar-footer-contact-link">
            dispatch@ecar-london.co.uk
          </a>
          <a href="tel:02079460990" class="ecar-footer-contact-link font-mono">
            020 7946 0990
          </a>
        </div>
      </div>

      <!-- Explore Navigation -->
      <nav class="ecar-footer-column" aria-label="Footer navigation">
        <h2>Explore</h2>
        <a href="hero-ev.php">
          <span>Book a Journey</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="hero-ev.php?service=self_drive">
          <span>Self-Drive EV</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="hero-ev.php?service=chauffeur">
          <span>Chauffeur Hire</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="hero-ev.php#how-it-works">
          <span>How It Works</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="activities.php">
          <span>My Activities</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
      </nav>

      <!-- Fleet & Services Navigation -->
      <nav class="ecar-footer-column" aria-label="Fleet &amp; services">
        <h2>Fleet &amp; Services</h2>
        <a href="search-cars.php">
          <span>Full Fleet Directory</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="search-cars.php?category=ev">
          <span>Electric Vehicles (EV)</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="search-cars.php?category=saloon">
          <span>Executive Saloons</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="search-cars.php?category=mpv">
          <span>Luxury MPVs</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
        <a href="search-cars.php?category=vip">
          <span>VIP Chauffeur Class</span>
          <svg class="ecar-footer-arrow" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 11.5L11.5 4.5M11.5 4.5H5.5M11.5 4.5V10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </a>
      </nav>
    </div>

    <!-- Meta & Legal Strip -->
    <div class="ecar-footer-meta">
      <div class="ecar-footer-legal-links">
        <p>© <?= htmlspecialchars($currentYear) ?> PrivateHire Cars London Ltd (ECar Platform).</p>
      </div>

      <button
        type="button"
        class="ecar-footer-backtop"
        onclick="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });"
      >
        <span>Back to top</span>
        <svg class="ecar-footer-arrow ecar-footer-arrow-up" viewBox="0 0 16 16" fill="none" aria-hidden="true">
          <path d="M8 13V3M8 3L3.5 7.5M8 3L12.5 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>
    </div>

    <!-- Thin-Line Architectural Brand Logo Finale -->
    <div class="ecar-footer-finale" aria-hidden="true">
      <svg viewBox="0 0 1200 220" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">
        <defs>
          <linearGradient id="ecarFinaleStroke" x1="0" y1="0" x2="0" y2="220" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#F4F1EA" stop-opacity="0.24"/>
            <stop offset="65%" stop-color="#F4F1EA" stop-opacity="0.11"/>
            <stop offset="100%" stop-color="#F4F1EA" stop-opacity="0.02"/>
          </linearGradient>
        </defs>
        <!-- Diamond Brandmark (matching header/SVG logo thin stroke) -->
        <g transform="translate(150, 110)">
          <rect x="-74" y="-74" width="148" height="148" rx="2" transform="rotate(45)" stroke="url(#ecarFinaleStroke)" stroke-width="1.5" fill="none"/>
          <text
            x="0"
            y="5"
            text-anchor="middle"
            dominant-baseline="central"
            fill="none"
            stroke="url(#ecarFinaleStroke)"
            stroke-width="1.4"
            font-family="'Playfair Display', Georgia, serif"
            font-weight="500"
            font-size="96"
          >E</text>
        </g>
        <!-- Thin-stroke ECAR Wordmark -->
        <text
          x="705"
          y="196"
          text-anchor="middle"
          fill="none"
          stroke="url(#ecarFinaleStroke)"
          stroke-width="1.4"
          font-family="'Manrope', 'Inter', sans-serif"
          font-weight="300"
          font-size="228"
          letter-spacing="44"
        >ECAR</text>
      </svg>
    </div>
  </div>
</footer>
