/* Progressive enhancement for Ruang Baca: accessible, dependency-free, motion-safe. */
(() => {
  'use strict';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  const $ = (selector) => document.querySelector(selector);

  // Intersection-based entrance motion: never conceal content if unsupported.
  const revealTargets = [
    ...document.querySelectorAll('.section-heading, .filters, .book-card, .stats .stat, .table-wrap, .tip, .form-panel')
  ];
  if ('IntersectionObserver' in window && !reduceMotion.matches) {
    const observer = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      }
    }, {threshold:0.06,rootMargin:'0px 0px 70px 0px'});
    revealTargets.forEach((element, i) => {
      element.classList.add('reveal');
      element.style.setProperty('--reveal-delay', `${(i % 4) * 65}ms`);
      observer.observe(element);
    });
    // Keep content visible before the first scan for browsers without scripts.
    document.body.classList.add('is-motion-ready');
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) revealTargets.forEach(el => {if(el.getBoundingClientRect().top < 0) el.classList.add('is-visible');});
    });
  }

  // Pointer tilt affects decorative panels only; capped to prevent motion sickness.
  const tiltItems = document.querySelectorAll('[data-tilt]');
  const unTilt = (el) => {
    el.style.setProperty('--rx','0deg');
    el.style.setProperty('--ry','0deg');
    el.style.setProperty('--pointer-x','50%');
    el.style.setProperty('--pointer-y','0%');
  };
  if (finePointer.matches && !reduceMotion.matches) {
    tiltItems.forEach((el) => {
      const isHero = el.classList.contains('hero-art');
      let raf = 0;
      el.addEventListener('pointermove', (e) => {
        if (raf) return;
        raf = requestAnimationFrame(() => {
          raf = 0;
          const r = el.getBoundingClientRect();
          const x = Math.max(0,Math.min(1,(e.clientX-r.left)/r.width));
          const y = Math.max(0,Math.min(1,(e.clientY-r.top)/r.height));
          const amplitude = isHero ? 3 : 4;
          el.style.setProperty('--rx', `${((.5-y)*amplitude).toFixed(2)}deg`);
          el.style.setProperty('--ry', `${((x-.5)*amplitude).toFixed(2)}deg`);
          el.style.setProperty('--pointer-x', `${(x*100).toFixed(0)}%`);
          el.style.setProperty('--pointer-y', `${(y*100).toFixed(0)}%`);
        });
      }, {passive:true});
      el.addEventListener('pointerleave', () => {
        if (raf) cancelAnimationFrame(raf);
        raf = 0;
        unTilt(el);
      });
    });
  }

  // The mobile navigation closes on Escape and after following a link.
  const menu = $('#navigation');
  const menuToggle = $('.menu-toggle');
  if (menu && menuToggle) {
    const closeMenu = () => {
      menu.classList.remove('is-open');
      menuToggle.setAttribute('aria-expanded', 'false');
    };
    menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && menu.classList.contains('is-open')) {
        closeMenu(); menuToggle.focus();
      }
    });
    document.addEventListener('pointerdown', (e) => {
      if (menu.classList.contains('is-open') && !menu.contains(e.target) && !menuToggle.contains(e.target)) closeMenu();
    });
  }

  // Animated counters, while the actual value remains in HTML for accessibility.
  if ('IntersectionObserver' in window && !reduceMotion.matches) {
    const counters = document.querySelectorAll('.stat strong[data-count]');
    const counterObserver = new IntersectionObserver((entries) => {
      for (const {target,isIntersecting} of entries) {
        if (!isIntersecting) continue;
        counterObserver.unobserve(target);
        const final = Number(target.dataset.count);
        if (!Number.isSafeInteger(final) || final < 1 || final > 100000) continue;
        const start = performance.now();
        const duration = 800;
        const step = (t) => {
          const progress = Math.min(1,(t-start)/duration);
          const eased = 1-Math.pow(1-progress,3);
          target.textContent = new Intl.NumberFormat('id-ID').format(Math.round(final*eased));
          if (progress < 1) requestAnimationFrame(step);
          else target.textContent = new Intl.NumberFormat('id-ID').format(final);
        };
        requestAnimationFrame(step);
      }
    }, {threshold:.3});
    counters.forEach((el) => counterObserver.observe(el));
  }

  // Consistent busy state for submitted forms, preserving native POST/CSRF.
  document.querySelectorAll('form[method="post"]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (e.defaultPrevented || !form.checkValidity()) return;
      const submitter = e.submitter;
      if (submitter && submitter.hasAttribute('data-confirm')) return;
      if (submitter && submitter.matches('button[type="submit"], button:not([type])')) {
        // Delay by one tick so browser submits the activated button normally.
        setTimeout(() => {submitter.disabled=true;submitter.classList.add('is-submitting');},0);
      }
    });
  });
})();
