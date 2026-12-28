
/*
 * RUANG BACA — PDF.js Reader
 * Local PDF.js 3.11.174
 * PDF online reader with page navigation and zoom
 */

(() => {
  'use strict';

  const root = document.getElementById('pdfjs-reader');
  if (!root) return;

  const $ = id => document.getElementById(id);

  const canvas = $('pdfjs-canvas');
  const stage = $('pdfjs-stage');
  const message = $('pdfjs-message');
  const counter = $('pdfjs-counter');
  const zoomLabel = $('pdfjs-zoom-label');
  const pageInput = $('reading-page');

  const prev = $('pdfjs-prev');
  const next = $('pdfjs-next');
  const zoomIn = $('pdfjs-zoom-in');
  const zoomOut = $('pdfjs-zoom-out');

  let pdf = null;
  let current = Math.max(
    1,
    Number(root.dataset.startPage) || 1
  );

  let scale = 1;
  let serial = 0;
  let renderingTask = null;

  // ======================================
  // ERROR HANDLING
  // ======================================

  function fail(msg) {
    message.hidden = false;
    message.textContent = msg;

    canvas.hidden = true;
    counter.textContent = 'PDF tidak tersedia';

    prev.disabled = true;
    next.disabled = true;
    zoomIn.disabled = true;
    zoomOut.disabled = true;
  }

  // ======================================
  // RENDER PDF PAGE
  // ======================================

  async function render() {
    if (!pdf) return;

    const seq = ++serial;

    if (renderingTask) {
      renderingTask.cancel();

      try {
        await renderingTask.promise;
      } catch (_) {
        // Previous render cancelled
      }

      renderingTask = null;
    }

    try {
      const page = await pdf.getPage(current);

      if (seq !== serial) return;

      const pixelRatio = Math.min(
        window.devicePixelRatio || 1,
        2
      );

      const unscaled = page.getViewport({
        scale: 1
      });

      const availableWidth = Math.max(
        240,
        stage.clientWidth - 42
      );

      const fit = Math.min(
        1.6,
        availableWidth / unscaled.width
      );

      const viewport = page.getViewport({
        scale: fit * scale
      });

      canvas.width = Math.ceil(
        viewport.width * pixelRatio
      );

      canvas.height = Math.ceil(
        viewport.height * pixelRatio
      );

      canvas.style.width = `${viewport.width}px`;
      canvas.style.height = `${viewport.height}px`;

      canvas.hidden = false;
      message.hidden = true;

      const context = canvas.getContext('2d', {
        alpha: false
      });

      renderingTask = page.render({
        canvasContext: context,
        viewport,
        transform: pixelRatio === 1
          ? null
          : [pixelRatio, 0, 0, pixelRatio, 0, 0]
      });

      await renderingTask.promise;

      if (seq !== serial) return;

      counter.textContent =
        `Halaman ${current} / ${pdf.numPages}`;

      pageInput.value = String(current);
      pageInput.max = String(pdf.numPages);

      prev.disabled = current <= 1;
      next.disabled = current >= pdf.numPages;

      zoomLabel.textContent =
        `${Math.round(scale * 100)}%`;

      zoomIn.disabled = scale >= 2.5;
      zoomOut.disabled = scale <= 0.5;

    } catch (err) {
      if (
        err &&
        err.name === 'RenderingCancelledException'
      ) {
        return;
      }

      console.error('PDF.js render error:', err);

      fail(
        'Halaman PDF gagal ditampilkan. Coba muat ulang halaman.'
      );

    } finally {
      if (seq === serial) {
        renderingTask = null;
      }
    }
  }

  // ======================================
  // PAGE NAVIGATION
  // ======================================

  function navigate(pageNumber) {
    if (!pdf) return;

    const requested = Number(pageNumber);

    if (!Number.isFinite(requested)) return;

    current = Math.max(
      1,
      Math.min(pdf.numPages, Math.floor(requested))
    );

    stage.scrollTop = 0;
    stage.scrollLeft = 0;

    render();
  }

  prev.addEventListener('click', () => {
    navigate(current - 1);
  });

  next.addEventListener('click', () => {
    navigate(current + 1);
  });

  // ======================================
  // ZOOM
  // ======================================

  zoomIn.addEventListener('click', () => {
    scale = Math.min(
      2.5,
      +(scale + 0.25).toFixed(2)
    );

    render();
  });

  zoomOut.addEventListener('click', () => {
    scale = Math.max(
      0.5,
      +(scale - 0.25).toFixed(2)
    );

    render();
  });

  // ======================================
  // READING PROGRESS
  // ======================================

  pageInput.addEventListener('change', () => {
    navigate(Number(pageInput.value) || 1);
  });

  // ======================================
  // KEYBOARD NAVIGATION
  // ======================================

  root.addEventListener('keydown', e => {
    if (
      e.target instanceof HTMLInputElement ||
      e.target instanceof HTMLButtonElement
    ) {
      return;
    }

    if (e.key === 'ArrowRight') {
      e.preventDefault();
      navigate(current + 1);
    }

    if (e.key === 'ArrowLeft') {
      e.preventDefault();
      navigate(current - 1);
    }
  });

  // ======================================
  // INITIALIZE PDF.JS
  // ======================================

  (async () => {
    if (!window.pdfjsLib) {
      fail(
        'PDF.js belum termuat. Pastikan pdf.min.js tersedia di folder lokal.'
      );

      console.error(
        'PDF.js library not found. Check assets/js/pdfjs/pdf.min.js'
      );

      return;
    }

    // Use local PDF.js worker.
    // No external CDN required.
    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
      'assets/js/pdfjs/pdf.worker.min.js';

    try {
      message.hidden = false;
      message.textContent = 'Sedang menyiapkan buku...';

      // Request PDF through authenticated PHP endpoint.
      const response = await fetch(
        root.dataset.pdfUrl,
        {
          method: 'GET',
          credentials: 'same-origin',
          cache: 'no-store'
        }
      );

      if (!response.ok) {
        throw new Error(
          `Server mengembalikan HTTP ${response.status}`
        );
      }

      const buffer = await response.arrayBuffer();

      if (buffer.byteLength === 0) {
        throw new Error('File PDF kosong.');
      }

      // Validate PDF signature.
      const signature = new TextDecoder().decode(
        buffer.slice(0, 5)
      );

      if (signature !== '%PDF-') {
        throw new Error(
          'Respons server bukan PDF yang valid.'
        );
      }

      // Load PDF from memory, not browser iframe.
      const loadingTask =
        window.pdfjsLib.getDocument({isEvalSupported: false, 
          data: new Uint8Array(buffer)
        });

      pdf = await loadingTask.promise;

      current = Math.max(
        1,
        Math.min(current, pdf.numPages)
      );

      zoomIn.disabled = false;
      zoomOut.disabled = false;

      await render();

    } catch (err) {
      console.error('PDF.js loading error:', err);

      fail(
        'PDF gagal dibuka. Periksa file PDF, akses peminjaman, atau Console browser.'
      );
    }
  })();

})();
