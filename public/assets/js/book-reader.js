
(() => {
  'use strict';

  const root = document.getElementById('rb-reader');
  if (!root) return;

  const $ = id => document.getElementById(id);

  const ui = {
    stage: $('rb-reader-stage'),
    zoomBox: $('rb-reader-zoom'),
    book: $('rb-reader-book'),
    fallback: $('rb-reader-fallback'),
    canvas: $('rb-reader-fallback-canvas'),
    loading: $('rb-reader-loading'),
    status: $('rb-reader-status'),
    prev: $('rb-reader-prev'),
    next: $('rb-reader-next'),
    page: $('rb-reader-page'),
    total: $('rb-reader-total'),
    range: $('rb-reader-range'),
    zoomOut: $('rb-reader-zoom-out'),
    zoomIn: $('rb-reader-zoom-in'),
    reset: $('rb-reader-zoom-reset'),
    mark: $('rb-reader-bookmark'),
    toc: $('rb-reader-toc-toggle'),
    close: $('rb-reader-toc-close'),
    sidebar: $('rb-reader-sidebar'),
    outline: $('rb-reader-outline'),
    marks: $('rb-reader-marks'),
    fullscreen: $('rb-reader-fullscreen')
  };

  const clamp = (n, a, b) =>
    Math.max(a, Math.min(b, n));

  const api = root.dataset.api;
  const csrf = root.dataset.csrf;

  let pdf = null;
  let flip = null;

  let current = Number(root.dataset.start) || 1;
  let zoom = 1;
  let busy = false;
  let usingFallback = false;
  let fallbackRender = null;

  let saveTimer = null;
  let saveSerial = 0;
  let fallbackSerial = 0;

  const marks = new Set();

  // Data URL tekstur PDF yang sudah dirender.
  const cached = new Map();

  // Mencegah render ganda halaman yang sama.
  const pending = new Map();

  let wanted = new Set();

  function notice(text) {
    ui.status.textContent = text;
  }

  // =====================================
  // BACKEND API
  // =====================================

  async function request(method, body) {
    const res = await fetch(api, {
      method,
      credentials: 'same-origin',

      headers: method === 'POST'
        ? {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrf
          }
        : {},

      body: body ? JSON.stringify(body) : undefined,
      cache: 'no-store'
    });

    const result = await res.json().catch(() => ({}));

    if (!res.ok || !result.ok) {
      throw new Error(
        result.message || `HTTP ${res.status}`
      );
    }

    return result;
  }

  function pageNumber(n) {
    return clamp(
      Math.floor(Number(n) || 1),
      1,
      pdf.numPages
    );
  }

  // =====================================
  // READER TOOLBAR
  // =====================================

  function syncToolbar() {
    if (!pdf) return;

    ui.page.value = current;
    ui.page.max = pdf.numPages;

    ui.total.textContent = pdf.numPages;

    ui.range.max = pdf.numPages;
    ui.range.value = current;

    ui.prev.disabled = current <= 1;
    ui.next.disabled = current >= pdf.numPages;

    const bookmarked = marks.has(current);

    ui.mark.setAttribute(
      'aria-pressed',
      String(bookmarked)
    );

    ui.mark.textContent = bookmarked
      ? '★ Tersimpan'
      : '☆ Simpan';

    ui.reset.textContent =
      `${Math.round(zoom * 100)}%`;

    ui.zoomOut.disabled = zoom <= 1;
    ui.zoomIn.disabled = zoom >= 2;
  }

  // =====================================
  // MYSQL READING PROGRESS
  // =====================================

  function saveLater() {
    clearTimeout(saveTimer);

    const serial = ++saveSerial;

    saveTimer = setTimeout(async () => {
      const page = current;

      notice('Menyimpan progres…');

      try {
        await request('POST', {
          action: 'progress',
          page
        });

        if (serial === saveSerial) {
          notice('Progres tersimpan di MySQL.');
        }

      } catch (error) {
        if (serial === saveSerial) {
          notice(
            `Gagal menyimpan: ${error.message}`
          );
        }
      }

    }, 700);
  }

  function changed(page) {
    current = pageNumber(page);

    syncToolbar();
    saveLater();
    updateVisiblePages();
  }

  // =====================================
  // PDF TEXTURE ENGINE
  // =====================================

  function showImages(page, url = '') {
    ui.book
      .querySelectorAll(
        `[data-rb-page="${page}"] img`
      )
      .forEach(img => {
        if (url) {
          if (img.src !== url) {
            img.src = url;
          }
        } else {
          img.removeAttribute('src');
        }
      });
  }

  async function renderTexture(pageToRender) {

    // Gunakan tekstur yang sudah ada.
    if (cached.has(pageToRender)) {
      showImages(
        pageToRender,
        cached.get(pageToRender)
      );
      return;
    }

    // Hindari pekerjaan render ganda.
    if (pending.has(pageToRender)) {
      return pending.get(pageToRender);
    }

    const job = (async () => {

      const page = await pdf.getPage(pageToRender);

      const unit = page.getViewport({
        scale: 1
      });

      const density = Math.min(
        window.devicePixelRatio || 1,
        2
      );

      const targetWidth = Math.min(
        1550,
        Math.max(
          700,
          Math.round(420 * density * zoom)
        )
      );

      // Batas luas untuk mengendalikan memori.
      const scale = Math.min(
        targetWidth / unit.width,
        Math.sqrt(
          2600000 /
          (unit.width * unit.height)
        )
      );

      const viewport = page.getViewport({
        scale
      });

      const canvas =
        document.createElement('canvas');

      canvas.width = Math.max(
        1,
        Math.floor(viewport.width)
      );

      canvas.height = Math.max(
        1,
        Math.floor(viewport.height)
      );

      const context = canvas.getContext(
        '2d',
        { alpha: false }
      );

      if (!context) {
        throw new Error(
          'Canvas tidak didukung.'
        );
      }

      await page.render({
        canvasContext: context,
        viewport
      }).promise;

      page.cleanup();

      // Data URL kompatibel dengan CSP asli.
      const url = canvas.toDataURL('image/png');

      canvas.width = 0;
      canvas.height = 0;

      if (!wanted.has(pageToRender)) {
        return;
      }

      cached.set(pageToRender, url);

      showImages(pageToRender, url);

    })()
      .catch(error => {
        console.error(
          'Reader render:',
          error
        );

        if (wanted.has(pageToRender)) {
          notice(
            `Halaman ${pageToRender} gagal dimuat.`
          );
        }
      })
      .finally(() => {
        pending.delete(pageToRender);
      });

    pending.set(pageToRender, job);

    return job;
  }

  // =====================================
  // LAZY PAGE RENDERING
  // =====================================

  function updateVisiblePages() {

    if (!pdf || usingFallback) return;

    const start = Math.max(1, current - 4);
    const end = Math.min(
      pdf.numPages,
      current + 5
    );

    wanted = new Set(
      Array.from(
        { length: end - start + 1 },
        (_, i) => start + i
      )
    );

    // Buang gambar halaman yang jauh.
    for (const [page] of cached) {
      if (!wanted.has(page)) {
        showImages(page);
        cached.delete(page);
      }
    }

    // Render halaman terdekat.
    for (const page of wanted) {

      if (Math.abs(page - current) <= 2) {
        void renderTexture(page);

      } else if (
        Math.abs(page - current) <= 5
      ) {

        setTimeout(() => {
          if (wanted.has(page)) {
            void renderTexture(page);
          }
        }, 180);
      }
    }
  }

  // =====================================
  // FALLBACK PDF READER
  // =====================================

  async function fallbackPage() {

    if (!pdf) return;

    const serial = ++fallbackSerial;

    if (fallbackRender) {
      fallbackRender.cancel();

      try {
        await fallbackRender.promise;
      } catch (_) {}

      fallbackRender = null;
    }

    const page = await pdf.getPage(current);

    if (serial !== fallbackSerial) return;

    const unscaled = page.getViewport({
      scale: 1
    });

    const width = Math.min(
      1200,
      Math.max(
        320,
        ui.fallback.clientWidth - 30
      )
    );

    const scale =
      width * zoom / unscaled.width;

    const viewport = page.getViewport({
      scale
    });

    ui.canvas.width =
      Math.round(viewport.width);

    ui.canvas.height =
      Math.round(viewport.height);

    const ctx = ui.canvas.getContext(
      '2d',
      { alpha: false }
    );

    fallbackRender = page.render({
      canvasContext: ctx,
      viewport
    });

    try {
      await fallbackRender.promise;

    } catch (err) {
      if (
        err.name !==
        'RenderingCancelledException'
      ) {
        throw err;
      }

    } finally {
      if (serial === fallbackSerial) {
        fallbackRender = null;
      }
    }
  }

  function useFallback(message) {

    usingFallback = true;

    if (flip) {
      try {
        flip.destroy();
      } catch (_) {}

      flip = null;
    }

    ui.book.hidden = true;
    ui.zoomBox.hidden = true;
    ui.fallback.hidden = false;
    ui.loading.hidden = true;

    if (message) notice(message);

    void fallbackPage().catch(error => {
      notice(
        `PDF gagal dirender: ${error.message}`
      );
    });
  }

  // =====================================
  // PAGE NAVIGATION
  // =====================================

  function jump(page) {
    if (!pdf) return;

    const destination = pageNumber(page);

    if (usingFallback) {

      changed(destination);

      void fallbackPage().catch(error => {
        notice(error.message);
      });

      return;
    }

    if (busy || !flip) return;

    // Lompat langsung ke halaman atau spread.
    flip.turnToPage(destination - 1);

    changed(
      flip.getCurrentPageIndex() + 1
    );
  }

  function nextPage() {

    if (!pdf) return;

    if (usingFallback) {
      return jump(current + 1);
    }

    if (!busy) {
      flip.flipNext();
    }
  }

  function prevPage() {

    if (!pdf) return;

    if (usingFallback) {
      return jump(current - 1);
    }

    if (!busy) {
      flip.flipPrev();
    }
  }

  // =====================================
  // PDF TABLE OF CONTENTS
  // =====================================

  async function loadOutline() {

    try {
      const items = await pdf.getOutline();

      ui.outline.replaceChildren();

      if (!items || !items.length) {

        const summary =
          document.createElement('p');

        summary.textContent =
          'PDF tidak memiliki daftar isi. Pilih halaman:';

        ui.outline.append(summary);

        const step = Math.max(
          1,
          Math.ceil(pdf.numPages / 16)
        );

        for (
          let i = 1;
          i <= pdf.numPages;
          i += step
        ) {
          addNav(
            ui.outline,
            `Halaman ${i}`,
            i
          );
        }

        if (
          (pdf.numPages - 1) % step !== 0
        ) {
          addNav(
            ui.outline,
            `Halaman ${pdf.numPages}`,
            pdf.numPages
          );
        }

        return;
      }

      const flatten = (nodes, level = 0) => {

        for (const item of nodes) {

          const row =
            document.createElement('button');

          row.type = 'button';
          row.className = 'rb-reader-chapter';

          row.textContent =
            `${'— '.repeat(level)}${item.title}`;

          row.addEventListener(
            'click',
            async () => {

              try {
                const dest =
                  typeof item.dest === 'string'
                    ? await pdf.getDestination(
                        item.dest
                      )
                    : item.dest;

                if (!dest) return;

                const idx =
                  typeof dest[0] === 'object'
                    ? await pdf.getPageIndex(
                        dest[0]
                      )
                    : Number(dest[0]);

                jump(idx + 1);
                closePanel();

              } catch (error) {
                notice(
                  `Daftar isi gagal dibuka: ${error.message}`
                );
              }
            }
          );

          ui.outline.append(row);

          if (
            item.items?.length &&
            level < 3
          ) {
            flatten(
              item.items,
              level + 1
            );
          }
        }
      };

      flatten(items);

    } catch (_) {
      ui.outline.textContent =
        'Daftar isi PDF tidak tersedia.';
    }
  }

  function addNav(parent, label, page) {

    const button =
      document.createElement('button');

    button.type = 'button';
    button.className = 'rb-reader-chapter';
    button.textContent = label;

    button.addEventListener('click', () => {
      jump(page);
      closePanel();
    });

    parent.append(button);
  }

  // =====================================
  // BOOKMARKS
  // =====================================

  function renderMarks() {

    ui.marks.replaceChildren();

    if (!marks.size) {

      const p =
        document.createElement('p');

      p.textContent =
        'Belum ada bookmark.';

      ui.marks.append(p);
      return;
    }

    [...marks]
      .sort((a, b) => a - b)
      .forEach(page => {
        addNav(
          ui.marks,
          `★ Halaman ${page}`,
          page
        );
      });
  }

  function closePanel() {

    ui.sidebar.hidden = true;

    ui.toc.setAttribute(
      'aria-expanded',
      'false'
    );

    ui.toc.focus();
  }

  ui.toc.addEventListener('click', () => {

    const open = ui.sidebar.hidden;

    ui.sidebar.hidden = !open;

    ui.toc.setAttribute(
      'aria-expanded',
      String(open)
    );

    if (open) {
      ui.close.focus();
    }
  });

  ui.close.addEventListener(
    'click',
    closePanel
  );

  ui.mark.addEventListener(
    'click',
    async () => {

      if (!pdf) return;

      const page = current;
      const shouldMark = !marks.has(page);

      ui.mark.disabled = true;

      try {

        await request('POST', {
          action: 'bookmark',
          page,
          marked: shouldMark
        });

        if (shouldMark) {
          marks.add(page);
        } else {
          marks.delete(page);
        }

        notice(
          shouldMark
            ? `Halaman ${page} disimpan.`
            : `Bookmark halaman ${page} dihapus.`
        );

        renderMarks();
        syncToolbar();

      } catch (error) {
        notice(
          `Bookmark gagal: ${error.message}`
        );

      } finally {
        ui.mark.disabled = false;
      }
    }
  );

  // =====================================
  // BUTTON EVENTS
  // =====================================

  ui.prev.addEventListener(
    'click',
    prevPage
  );

  ui.next.addEventListener(
    'click',
    nextPage
  );

  ui.range.addEventListener(
    'change',
    () => jump(ui.range.value)
  );

  ui.page.addEventListener(
    'change',
    () => jump(ui.page.value)
  );

  // =====================================
  // ZOOM
  // =====================================

  
function setZoom(next) {
  if (!pdf) return;

  const newZoom = clamp(
    Math.round(Number(next) * 100) / 100,
    1,
    2
  );

  if (newZoom === zoom) return;

  zoom = newZoom;

  // Jangan memperbesar bingkai luar.
  ui.zoomBox.style.removeProperty('width');
  ui.zoomBox.style.removeProperty('min-height');
  ui.zoomBox.style.setProperty('--reader-zoom', '1');

  if (usingFallback) {
    // PDF.js merender ulang halaman dengan skala baru.
    void fallbackPage().catch(error => {
      notice(`Zoom gagal: ${error.message}`);
    });
  } else {
    // Perbesar buku fisik BESERTA seluruh isi halamannya.
    ui.book.style.zoom = String(zoom);

    // Buang tekstur resolusi lama.
    cached.clear();

    ui.book.querySelectorAll(
      '.rb-reader-page-image'
    ).forEach(img => {
      img.removeAttribute('src');
    });

    // Render ulang PDF sesuai zoom baru.
    updateVisiblePages();
  }

  syncToolbar();
  notice(`Zoom ${Math.round(zoom * 100)}%`);
}

  ui.zoomIn.addEventListener(
    'click',
    () => setZoom(
      Math.round((zoom + .25) * 100) / 100
    )
  );

  ui.zoomOut.addEventListener(
    'click',
    () => setZoom(
      Math.round((zoom - .25) * 100) / 100
    )
  );

  ui.reset.addEventListener(
    'click',
    () => setZoom(1)
  );

  // =====================================
  // FULLSCREEN
  // =====================================

  ui.fullscreen.addEventListener(
    'click',
    async () => {

      try {
        if (document.fullscreenElement) {

          await document.exitFullscreen();

        } else if (root.requestFullscreen) {

          await root.requestFullscreen();
        }

      } catch (_) {
        notice(
          'Fullscreen tidak tersedia di browser ini.'
        );
      }
    }
  );

  // =====================================
  // KEYBOARD NAVIGATION
  // =====================================

  document.addEventListener(
    'keydown',
    event => {

      if (!pdf) return;

      if (
        event.key === 'Escape' &&
        !ui.sidebar.hidden
      ) {
        closePanel();
        return;
      }

      if (
        event.target.closest(
          'input, textarea, select, button, a'
        )
      ) {
        return;
      }

      if (event.key === 'ArrowRight') {
        event.preventDefault();
        nextPage();
      }

      if (event.key === 'ArrowLeft') {
        event.preventDefault();
        prevPage();
      }
    }
  );

  window.addEventListener('pagehide', () => {
    clearTimeout(saveTimer);
    cached.clear();
  });

  // =====================================
  // INITIALIZATION
  // =====================================

  (async () => {

    try {

      if (!window.pdfjsLib) {
        throw new Error(
          'File pdf.min.js tidak tersedia.'
        );
      }

      pdfjsLib.GlobalWorkerOptions.workerSrc =
        'assets/js/pdfjs/pdf.worker.min.js';

      // Muat PDF dan data MySQL.
      const [documentPdf, state] =
        await Promise.all([

          pdfjsLib.getDocument({isEvalSupported: false, 
            url: root.dataset.pdf,
            withCredentials: true
          }).promise,

          request('GET').catch(() => null)
        ]);

      pdf = documentPdf;

      current = clamp(
        Number(state?.page || current),
        1,
        pdf.numPages
      );

      // Pulihkan bookmark.
      for (
        const p of state?.bookmarks || []
      ) {
        if (
          p >= 1 &&
          p <= pdf.numPages
        ) {
          marks.add(p);
        }
      }

      syncToolbar();
      renderMarks();

      void loadOutline();

      ui.loading.hidden = true;

      // Fallback tanpa library page-flip.
      if (
        !window.St?.PageFlip &&
        !window.PageFlip
      ) {
        useFallback(
          'Library page-flip belum terpasang; menggunakan mode PDF standar.'
        );
        return;
      }

      // Aksesibilitas.
      if (
        window.matchMedia(
          '(prefers-reduced-motion: reduce)'
        ).matches
      ) {
        useFallback(
          'Mode minim animasi aktif.'
        );
        return;
      }

      // Ambil proporsi PDF asli.
      const sample = await pdf.getPage(1);

      const vp = sample.getViewport({
        scale: 1
      });

      const aspect =
        vp.height / vp.width;

      // Buat elemen halaman buku.
      const leaves = [];

      for (
        let i = 1;
        i <= pdf.numPages;
        i++
      ) {

        const leaf =
          document.createElement('div');

        leaf.className =
          'rb-reader-leaf';

        leaf.dataset.rbPage = String(i);

        const image =
          document.createElement('img');

        image.className =
          'rb-reader-page-image';

        image.alt =
          `Halaman ${i}`;

        image.draggable = false;

        const number =
          document.createElement('span');

        number.className =
          'rb-reader-page-number';

        number.textContent = i;

        leaf.append(
          image,
          number
        );

        ui.book.append(leaf);
        leaves.push(leaf);
      }

      // Siapkan tekstur halaman awal.
      wanted = new Set(
        Array.from(
          {
            length: Math.min(
              pdf.numPages,
              5
            )
          },
          (_, i) => i + 1
        )
      );

      await Promise.all([
        renderTexture(1),
        renderTexture(
          Math.min(2, pdf.numPages)
        )
      ]);

      // =================================
      // REALISTIC PAGE FLIP
      // =================================

      const PageFlip =
        window.St?.PageFlip ||
        window.PageFlip;

      flip = new PageFlip(
        ui.book,
        {
          width: 420,
          height: Math.round(
            420 * aspect
          ),

          size: 'stretch',

          minWidth: 160,
          maxWidth: 550,

          minHeight: Math.round(
            160 * aspect
          ),

          maxHeight: Math.round(
            550 * aspect
          ),

          autoSize: true,
          usePortrait: true,
          showCover: false,

          drawShadow: true,
          maxShadowOpacity: .38,

          flippingTime: 700,
          mobileScrollSupport: true,
          showPageCorners: true
        }
      );

      flip.loadFromHTML(leaves);

      // Halaman berubah.
      flip.on('flip', event => {
        changed(event.data + 1);
      });

      // State animasi.
      flip.on('changeState', event => {
        busy = event.data === 'flipping';
      });

      // Perubahan portrait / landscape.
      flip.on('changeOrientation', () => {

        for (
          const [p, url] of cached
        ) {
          showImages(p, url);
        }

        updateVisiblePages();
      });

      // Lanjutkan posisi terakhir.
      flip.turnToPage(current - 1);

      changed(
        flip.getCurrentPageIndex() + 1
      );

      notice(
        'Reader siap. Progres otomatis tersimpan.'
      );

    } catch (error) {

      console.error(
        'Reader init:',
        error
      );

      if (pdf) {

        useFallback(
          `Mode buku tidak tersedia: ${error.message}`
        );

      } else {

        ui.loading.textContent =
          `PDF tidak dapat dibuka: ${error.message}`;

        notice(
          'Pastikan pinjaman masih aktif dan PDF terunggah.'
        );
      }
    }
  })();

})();
