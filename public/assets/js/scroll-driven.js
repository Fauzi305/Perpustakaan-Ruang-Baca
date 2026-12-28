/* Ruang Baca — scroll-linked cinematic motion (progressive enhancement). */
(() => {
  'use strict';
  const media = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (media.matches) return;
  const hero = document.querySelector('.hero');
  const heroCopy = hero?.querySelector('.hero-copy');
  const heroArt = hero?.querySelector('.hero-art');
  const cards = [...document.querySelectorAll('.book-card')];
  const heading = document.querySelector('.section-heading');
  const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
  let queued = false;
  const render = () => {
    queued = false;
    const viewport = window.innerHeight || 1;
    const doc = document.documentElement;
    const total = Math.max(1, doc.scrollHeight - viewport);
    doc.style.setProperty('--scroll-progress', (clamp(window.scrollY / total) * 100).toFixed(3) + '%');
    if (hero) {
      const r = hero.getBoundingClientRect();
      const traveled = clamp(-r.top / Math.max(1, r.height), 0, 1);
      // Actual continuous scroll progress, not a one-time on-scroll reveal.
      if (heroCopy) {
        heroCopy.style.setProperty('--scroll-y', `${(-traveled * 38).toFixed(2)}px`);
        heroCopy.style.setProperty('--scroll-opacity', `${(1 - traveled * .32).toFixed(3)}`);
      }
      if (heroArt) {
        heroArt.style.setProperty('--scroll-ry', `${(traveled * 18).toFixed(2)}deg`);
        heroArt.style.setProperty('--scroll-rx', `${(-traveled * 8).toFixed(2)}deg`);
        heroArt.style.setProperty('--scroll-y', `${(-traveled * 52).toFixed(2)}px`);
        heroArt.style.setProperty('--scroll-scale', `${(1 - traveled * .06).toFixed(3)}`);
      }
    }
    if (heading) {
      const r = heading.getBoundingClientRect();
      const t = clamp((viewport - r.top) / (viewport + r.height));
      heading.style.setProperty('--scroll-heading-y', `${((1 - t) * 12).toFixed(1)}px`);
    }
    for (const card of cards) {
      const r = card.getBoundingClientRect();
      if (r.bottom < -120 || r.top > viewport + 120) continue;
      const t = clamp((viewport - r.top) / (viewport * .78 + r.height));
      card.style.setProperty('--scroll-card-y', `${((1 - t) * 22).toFixed(1)}px`);
      card.style.setProperty('--scroll-card-opacity', `${(.65 + .35 * t).toFixed(3)}`);
    }
  };
  const schedule = () => {
    if (!queued) { queued = true; requestAnimationFrame(render); }
  };
  document.documentElement.classList.add('scroll-driven-ready');
  window.addEventListener('scroll', schedule, {passive:true});
  window.addEventListener('resize', schedule, {passive:true});
  window.addEventListener('pageshow', schedule);
  media.addEventListener?.('change', () => location.reload());
  schedule();
})();
