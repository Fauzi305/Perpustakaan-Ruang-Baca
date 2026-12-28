
/* Ruang Baca — Cinematic Scroll-Linked 3D */

(() => {
  'use strict';

  const hero = document.querySelector('.hero');
  if (!hero) return;

  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  if (reduce.matches) return;

  const fine = matchMedia('(pointer: fine)');
  const art = hero.querySelector('.hero-art');
  const cards = [...document.querySelectorAll('.book-card')];
  const collection = document.querySelector('#koleksi');

  const clamp = (v, low = 0, high = 1) =>
    Math.max(low, Math.min(high, v));

  const ease = t => t * t * (3 - 2 * t);

  let pending = false;
  let dragging = false;
  let startX = 0;
  let dragAtStart = 0;
  let dragAngle = 0;

  const paint = () => {
    pending = false;

    const vh = Math.max(1, innerHeight);
    const r = hero.getBoundingClientRect();

    const progress = ease(
      clamp((-r.top + vh * .08) / Math.max(1, r.height * .95))
    );

    hero.style.setProperty('--cinema-p', progress.toFixed(4));
    hero.style.setProperty('--cinema-y', `${(-progress * 24).toFixed(2)}px`);
    hero.style.setProperty('--cinema-fade', (1 - progress * .16).toFixed(3));

    if (art) {
      art.style.setProperty(
        '--scene-yaw',
        `${(progress * 104 + dragAngle).toFixed(2)}deg`
      );

      art.style.setProperty(
        '--scene-pitch',
        `${(-progress * 13).toFixed(2)}deg`
      );

      art.style.setProperty(
        '--scene-y',
        `${(-progress * 42).toFixed(2)}px`
      );

      art.style.setProperty(
        '--scene-scale',
        (1 + progress * .06).toFixed(4)
      );
    }

    if (collection) {
      const cr = collection.getBoundingClientRect();
      const p = clamp((vh - cr.top) / (vh * .75));

      collection.style.setProperty(
        '--collection-in',
        ease(p).toFixed(4)
      );
    }

    for (const [i, card] of cards.entries()) {
      const rect = card.getBoundingClientRect();

      if (rect.bottom < -80 || rect.top > vh + 100) continue;

      const p = ease(clamp((vh * .94 - rect.top) / (vh * .55)));

      card.style.setProperty(
        '--cinema-card-y',
        `${((1 - p) * (36 + i % 4 * 6)).toFixed(1)}px`
      );

      card.style.setProperty(
        '--cinema-card-z',
        `${((1 - p) * -45).toFixed(1)}px`
      );

      card.style.setProperty(
        '--cinema-card-rx',
        `${((1 - p) * 7).toFixed(2)}deg`
      );

      card.style.setProperty(
        '--cinema-card-opacity',
        (0.54 + p * .46).toFixed(3)
      );
    }
  };

  const schedule = () => {
    if (!pending) {
      pending = true;
      requestAnimationFrame(paint);
    }
  };

  if (art && fine.matches) {
    art.addEventListener('pointerdown', e => {
      if (e.button !== 0) return;

      dragging = true;
      startX = e.clientX;
      dragAtStart = dragAngle;

      art.setPointerCapture(e.pointerId);
      art.classList.add('is-dragging');
    });

    art.addEventListener('pointermove', e => {
      if (!dragging) return;

      dragAngle = clamp(
        dragAtStart + (e.clientX - startX) * .45,
        -110,
        110
      );

      schedule();
    }, { passive: true });

    const stop = () => {
      dragging = false;
      art.classList.remove('is-dragging');
    };

    art.addEventListener('pointerup', stop);
    art.addEventListener('pointercancel', stop);
    art.addEventListener('lostpointercapture', stop);
  }

  document.documentElement.classList.add('cinematic-ready');

  addEventListener('scroll', schedule, { passive: true });
  addEventListener('resize', schedule, { passive: true });
  addEventListener('pageshow', schedule);

  schedule();
})();
