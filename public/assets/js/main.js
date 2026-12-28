/**
* Template Name: MediTrust
* Template URL: https://bootstrapmade.com/meditrust-bootstrap-hospital-website-template/
* Updated: Jul 04 2025 with Bootstrap v5.3.7
* Author: BootstrapMade.com
* License: https://bootstrapmade.com/license/
*/

(function() {
  "use strict";

  /**
   * Apply .scrolled class to the body as the page is scrolled down
   * Enhanced with smooth header animation
   */
  function toggleScrolled() {
    const selectBody = document.querySelector('body');
    const selectHeader = document.querySelector('#header');
    if (!selectHeader.classList.contains('scroll-up-sticky') && !selectHeader.classList.contains('sticky-top') && !selectHeader.classList.contains('fixed-top')) return;
    
    if (window.scrollY > 100) {
      selectBody.classList.add('scrolled');
      selectHeader.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
      selectHeader.style.transition = 'all 0.3s ease';
    } else {
      selectBody.classList.remove('scrolled');
      selectHeader.style.boxShadow = '0 2px 15px rgba(0, 0, 0, 0.1)';
    }
  }

  document.addEventListener('scroll', toggleScrolled);
  window.addEventListener('load', toggleScrolled);
  
  /**
   * Links such as /membership#payment: line the target up again once images and
   * fonts have loaded, because they push the page down after the first jump.
   */
  window.addEventListener('load', () => {
    const target = window.location.hash && document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
    // The scroll-in animation starts blocks lower down, so drop it around the target.
    for (let el = target; el; el = el.parentElement) {
      el.style.transition = 'none';
      el.removeAttribute('data-aos');
    }
    setTimeout(() => {
      if (target) target.scrollIntoView({ behavior: 'instant', block: 'start' });
      document.documentElement.classList.add('smooth-scroll');
    }, 150);
  });

  /**
   * Mobile nav toggle with enhanced animations
   */
  const mobileNavToggleBtn = document.querySelector('.mobile-nav-toggle');
  const navMenu = document.querySelector('#navmenu');
  const navMenuItems = document.querySelectorAll('#navmenu ul li');

  function mobileNavToogle() {
    const body = document.querySelector('body');
    const isActive = body.classList.contains('mobile-nav-active');
    
    body.classList.toggle('mobile-nav-active');
    mobileNavToggleBtn.classList.toggle('bi-list');
    mobileNavToggleBtn.classList.toggle('bi-x');
    mobileNavToggleBtn.setAttribute('aria-expanded', !isActive ? 'true' : 'false');
    mobileNavToggleBtn.setAttribute('aria-label', !isActive ? 'Close menu' : 'Open menu');
    
  }
  
  if (mobileNavToggleBtn) {
    mobileNavToggleBtn.addEventListener('click', mobileNavToogle);
    // Tap the dark backdrop or press Escape to close the menu.
    navMenu && navMenu.addEventListener('click', function (e) {
      if (e.target === navMenu && document.body.classList.contains('mobile-nav-active')) mobileNavToogle();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('mobile-nav-active')) { mobileNavToogle(); mobileNavToggleBtn.focus(); }
    });
    // Close if the window grows to desktop size while open.
    window.matchMedia('(min-width: 1200px)').addEventListener('change', function (e) {
      if (e.matches && document.body.classList.contains('mobile-nav-active')) mobileNavToogle();
    });
  }

  /**
   * Enhanced nav link interactions
   */
  document.querySelectorAll('#navmenu a').forEach(link => {
    // Add hover effect with ripple
    link.addEventListener('mouseenter', function(e) {
      this.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
    });
    
    // Active state management
    if (window.location.pathname === new URL(link.href).pathname) {
      link.classList.add('active');
    }
  });

  /**
   * Hide mobile nav on same-page/hash links with smooth transition
   */
  document.querySelectorAll('#navmenu a').forEach(navmenu => {
    navmenu.addEventListener('click', () => {
      if (document.querySelector('.mobile-nav-active')) {
        // Add slight delay for smooth transition
        setTimeout(() => {
          mobileNavToogle();
        }, 100);
      }
    });
  });

  /**
   * Toggle mobile nav dropdowns
   */
  document.querySelectorAll('.navmenu .toggle-dropdown').forEach(navmenu => {
    navmenu.addEventListener('click', function(e) {
      e.preventDefault();
      this.parentNode.classList.toggle('active');
      this.parentNode.nextElementSibling.classList.toggle('dropdown-active');
      e.stopImmediatePropagation();
    });
  });

  /**
   * Preloader
   */
  const preloader = document.querySelector('#preloader');
  if (preloader) {
    window.addEventListener('load', () => {
      preloader.remove();
    });
  }

  /**
   * Scroll top button
   */
  let scrollTopButtons = document.querySelectorAll('.scroll-top');
  
  function toggleScrollTop() {
    scrollTopButtons.forEach((scrollTop) => {
      // Only toggle active class for fixed position buttons (not footer buttons)
      if (scrollTop && !scrollTop.closest('.footer')) {
        window.scrollY > 100 ? scrollTop.classList.add('active') : scrollTop.classList.remove('active');
      }
    });
  }
  
  scrollTopButtons.forEach((scrollTop) => {
    if (scrollTop) {
      scrollTop.addEventListener('click', (e) => {
        e.preventDefault();
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      });
    }
  });
  
  window.addEventListener('load', toggleScrollTop);
  document.addEventListener('scroll', toggleScrollTop);

  /**
   * Animation on scroll function and init
   */
  function aosInit() {
    AOS.init({
      duration: 600,
      easing: 'ease-in-out',
      once: true,
      mirror: false
    });
  }
  window.addEventListener('load', aosInit);

  /**
   * Initiate Pure Counter
   */
  new PureCounter();

  /**
   * Init swiper sliders
   */
  function initSwiper() {
    document.querySelectorAll(".init-swiper").forEach(function(swiperElement) {
      let config = JSON.parse(
        swiperElement.querySelector(".swiper-config").innerHTML.trim()
      );

      if (swiperElement.classList.contains("swiper-tab")) {
        initSwiperWithCustomPagination(swiperElement, config);
      } else {
        new Swiper(swiperElement, config);
      }
    });
  }

  window.addEventListener("load", initSwiper);

  /**
   * Init isotope layout and filters
   */
  document.querySelectorAll('.isotope-layout').forEach(function(isotopeItem) {
    let layout = isotopeItem.getAttribute('data-layout') ?? 'masonry';
    let filter = isotopeItem.getAttribute('data-default-filter') ?? '*';
    let sort = isotopeItem.getAttribute('data-sort') ?? 'original-order';

    let initIsotope;
    imagesLoaded(isotopeItem.querySelector('.isotope-container'), function() {
      initIsotope = new Isotope(isotopeItem.querySelector('.isotope-container'), {
        itemSelector: '.isotope-item',
        layoutMode: layout,
        filter: filter,
        sortBy: sort
      });
    });

    isotopeItem.querySelectorAll('.isotope-filters li').forEach(function(filters) {
      filters.addEventListener('click', function() {
        isotopeItem.querySelector('.isotope-filters .filter-active').classList.remove('filter-active');
        this.classList.add('filter-active');
        initIsotope.arrange({
          filter: this.getAttribute('data-filter')
        });
        if (typeof aosInit === 'function') {
          aosInit();
        }
      }, false);
    });

  });

  /**
   * Initiate glightbox
   */
  const glightbox = GLightbox({
    selector: '.glightbox'
  });

  /**
   * Frequently Asked Questions Toggle
   */
  document.querySelectorAll('.faq-item h3, .faq-item .faq-toggle, .faq-item .faq-header').forEach((faqItem) => {
    faqItem.addEventListener('click', () => {
      faqItem.parentNode.classList.toggle('faq-active');
    });
  });

})();

/**
 * Photo slideshows (partials/slideshow.blade.php).
 * The progress bar's CSS animation is the timer: when it ends, the next slide
 * shows, so pausing the bar pauses the show.
 */
document.querySelectorAll('[data-slideshow]').forEach((show) => {
  const slides = [...show.querySelectorAll('.show-slide')];
  const captions = [...show.querySelectorAll('.show-caption')];
  const bars = [...show.querySelectorAll('.show-bar')];
  const toggle = show.querySelector('[data-show="toggle"]');
  let index = 0;

  // The banner is wider than most photos. Fill the rest from the photo itself:
  // a plain light edge (posters) is stretched across and the wording turns dark;
  // anything else gets a soft blur of the photo, with white wording.
  const hero = show.closest('.hero');
  const setTone = () => hero && hero.classList.toggle('is-light', slides[index].classList.contains('is-plain'));
  if (hero) slides.forEach((slide) => {
    const media = slide.querySelector('img, video');
    const paint = () => {
      const w = media.naturalWidth || media.videoWidth;
      const h = media.naturalHeight || media.videoHeight;
      if (!w) return;
      try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const draw = (cols, rows, srcWidth) => {
          canvas.width = cols;
          canvas.height = rows;
          ctx.drawImage(media, 0, 0, srcWidth, h, 0, 0, cols, rows);
        };
        draw(1, 64, Math.max(1, w * 0.01));
        const px = ctx.getImageData(0, 0, 1, 40).data; // the part behind the wording
        let darkest = 255;
        for (let i = 0; i < px.length; i += 4) darkest = Math.min(darkest, px[i] * 0.3 + px[i + 1] * 0.59 + px[i + 2] * 0.11);
        const plain = media.tagName === 'IMG' && darkest > 205;
        if (!plain) draw(12, 8, w);
        slide.style.backgroundImage = 'url(' + canvas.toDataURL() + ')';
        slide.classList.toggle('is-plain', plain);
        setTone();
      } catch (e) {
        // Photo served from another address: keep the plain dark background.
      }
    };
    if (media.complete || media.readyState >= 2) paint();
    media.addEventListener(media.tagName === 'IMG' ? 'load' : 'loadeddata', paint);
  });

  const syncVideos = () => slides.forEach((slide, i) => {
    const video = slide.querySelector('video');
    if (!video) return;
    if (i === index && !show.classList.contains('is-paused')) video.play().catch(() => {});
    else video.pause();
  });

  const setPaused = (paused) => {
    show.classList.toggle('is-paused', paused);
    if (toggle) {
      toggle.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
      toggle.firstElementChild.className = paused ? 'bi bi-play-fill' : 'bi bi-pause-fill';
    }
    syncVideos();
  };

  const go = (to) => {
    index = (to + slides.length) % slides.length;
    [slides, captions, bars].forEach((group) => group.forEach((el, i) => {
      el.classList.toggle('is-active', i === index);
      el.classList.toggle('is-done', i < index);
    }));
    bars.forEach((bar, i) => i === index ? bar.setAttribute('aria-current', 'true') : bar.removeAttribute('aria-current'));
    // Fetch the next photo early so it never fades in blank.
    const next = slides[(index + 1) % slides.length].querySelector('img');
    if (next) next.loading = 'eager';
    syncVideos();
    setTone();
  };

  // Visitors who ask for less motion get a still slideshow they can start.
  const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  setPaused(calm);
  if (slides.length < 2) return;

  go(0);
  show.classList.add('is-ready');
  bars.forEach((bar, i) => {
    bar.addEventListener('click', () => go(i));
    bar.addEventListener('animationend', () => go(index + 1));
  });
  show.querySelector('[data-show="prev"]').addEventListener('click', () => go(index - 1));
  show.querySelector('[data-show="next"]').addEventListener('click', () => go(index + 1));
  toggle.addEventListener('click', () => setPaused(!show.classList.contains('is-paused')));

  // Swipe on touch screens
  const frame = show.querySelector('.show-frame');
  let startX = 0;
  let startY = 0;
  frame.addEventListener('touchstart', (e) => {
    startX = e.changedTouches[0].clientX;
    startY = e.changedTouches[0].clientY;
  }, { passive: true });
  frame.addEventListener('touchend', (e) => {
    const x = e.changedTouches[0].clientX - startX;
    const y = e.changedTouches[0].clientY - startY;
    if (Math.abs(x) > 45 && Math.abs(x) > Math.abs(y) * 1.5) go(index + (x < 0 ? 1 : -1));
  }, { passive: true });
});
