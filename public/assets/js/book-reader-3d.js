
import * as THREE from './vendor/three.module.js';

const root = document.getElementById('rb-reader');

if (root) {
  initializeReader(root).catch(async error => {
    try { root._readerCleanup?.(); } catch(cleanupError) { console.warn(cleanupError); }
    try { await initializeFlatReader(root); return; } catch (fallbackError) { console.error(fallbackError); }
    console.error('[Ruang Baca 3D]', error);
    root.replaceChildren();

    const message = document.createElement('div');
    message.className = 'rb3-error';
    message.textContent = `Reader gagal dibuka: ${error.message}`;
    root.appendChild(message);
  });
}

async function loadReaderPdf(root) {
  // Fetch bytes for the canvas reader; never navigate to a PDF or a blob URL.
  const url = new URL(root.dataset.pdf, document.baseURI);
  url.searchParams.set('reader', '1');
  const response = await fetch(url.href, {
    credentials: 'same-origin', cache: 'no-store',
    headers: {Accept: 'application/octet-stream'}
  });
  if (response.status === 204) {
    throw new Error('Data buku kosong. Muat ulang halaman agar PDF dapat ditampilkan di web.');
  }
  if (response.status !== 200) {
    throw new Error(response.status === 403 || response.status === 401
      ? 'Akses baca berakhir. Silakan masuk dan periksa peminjaman buku.'
      : `Data buku gagal dimuat (HTTP ${response.status}).`);
  }
  const bytes = new Uint8Array(await response.arrayBuffer());
  if (bytes.length < 5 || String.fromCharCode(...bytes.subarray(0, 5)) !== '%PDF-') {
    throw new Error('Server tidak mengirim data PDF yang valid.');
  }
  return window.pdfjsLib.getDocument({data: bytes, isEvalSupported: false}).promise;
}

async function initializeReader(root) {
  const data = root.dataset;

  if (!window.pdfjsLib) {
    throw new Error('PDF.js belum tersedia.');
  }

  if (!data.pdf || !data.api) {
    throw new Error('URL PDF atau API belum dikonfigurasi.');
  }

  const pdfjs = window.pdfjsLib;
  pdfjs.GlobalWorkerOptions.workerSrc =
    'assets/js/pdfjs/pdf.worker.min.js';

  root.innerHTML = `
    <div class="rb3-shell">
      <header class="rb3-header">
        <div class="rb3-heading">
          <span class="rb3-kicker">RUANG BACA / READING ROOM</span>
          <h1 class="rb3-title"></h1>
          <p class="rb3-author"></p>
        </div>
        <a class="rb3-exit" href="index.php?page=rak">
          Kembali ke Rak <span>↗</span>
        </a>
      </header>

      <main class="rb3-stage" aria-label="Buku digital 3D">
        <div class="rb3-scene"></div>
        <div class="rb3-loading" role="status">
          <span class="rb3-loading-mark">✳</span>
          <span>MEMBUKA BUKU...</span>
        </div>
        <div class="rb3-stage-caption">
          <span>RUANG BACA — DIGITAL EDITION</span>
          <span>USE ARROW KEYS TO TURN PAGES</span>
        </div>
      </main>

      <nav class="rb3-controls" aria-label="Kontrol pembaca">
        <button type="button" data-action="prev"
          aria-label="Halaman sebelumnya">←</button>

        <div class="rb3-counter">
          <input class="rb3-page" type="number" min="1"
            value="1" aria-label="Nomor halaman">
          <span class="rb3-counter-total">/ <b class="rb3-total">—</b></span>
        </div>

        <button type="button" data-action="next"
          aria-label="Halaman berikutnya">→</button>

        <span class="rb3-separator"></span>

        <input class="rb3-range" type="range" min="1"
          max="1" value="1" aria-label="Progres membaca">

        <span class="rb3-separator"></span>

        <button type="button" data-action="out"
          aria-label="Perkecil buku">−</button>
        <button type="button" data-action="reset"
          class="rb3-zoom-label">100%</button>
        <button type="button" data-action="in"
          aria-label="Perbesar buku">+</button>

        <button type="button" data-action="contrast"
          aria-pressed="true" title="Perjelas teks atau tampilkan warna asli PDF">Kontras: Tinggi</button>

        <span class="rb3-separator"></span>

        <button type="button" data-action="bookmark"
          aria-label="Simpan bookmark">☆</button>
        <button type="button" data-action="toc"
          aria-label="Buka daftar isi">☷</button>
        <button type="button" data-action="fullscreen"
          aria-label="Fullscreen">⛶</button>
      </nav>

      <p class="rb3-status" role="status" aria-live="polite">
        Menyiapkan halaman...
      </p>

      <aside class="rb3-sidebar" hidden aria-label="Navigasi buku">
        <div class="rb3-sidebar-head">
          <div>
            <span class="rb3-kicker">YOUR READING SPACE</span>
            <h2>Navigasi Buku</h2>
          </div>
          <button type="button" data-action="close"
            aria-label="Tutup panel">×</button>
        </div>
        <h3>DAFTAR ISI</h3>
        <div class="rb3-outline"></div>
        <h3>BOOKMARKS</h3>
        <div class="rb3-bookmarks"></div>
      </aside>
    </div>
  `;

  const $ = selector => root.querySelector(selector);

  $('.rb3-title').textContent = data.title || 'Buku Digital';
  $('.rb3-author').textContent = data.author || '';
  $('.rb3-exit').href = data.exit || 'index.php?page=rak';

  const stage = $('.rb3-stage');
  const sceneHost = $('.rb3-scene');
  const loading = $('.rb3-loading');
  const status = $('.rb3-status');
  const pageInput = $('.rb3-page');
  const range = $('.rb3-range');
  const bookmarkButton = $('[data-action="bookmark"]');

  const pdf = await loadReaderPdf(root);

  if (!pdf.numPages) {
    throw new Error('PDF tidak memiliki halaman.');
  }

  $('.rb3-total').textContent = pdf.numPages;
  pageInput.max = pdf.numPages;
  range.max = pdf.numPages;

  let current = clampPage(Number(data.start) || 1);
  let bookmarks = new Set();
  let busy = false;
  let zoom = 1;
  let disposed = false;
  let savedPage = null;
  let renderVersion = 0;
  let progressQueue = Promise.resolve();
  let qualityTimer = null;
  let pagesReady = false;

  function clampPage(value) {
    const number = Math.floor(Number(value));
    return Math.max(
      1,
      Math.min(pdf.numPages, Number.isFinite(number) ? number : 1)
    );
  }

  function spreadStart(page) {
    return page % 2 === 0 ? page - 1 : page;
  }

  async function api(method, payload) {
    const response = await fetch(data.api, {
      method,
      credentials: 'same-origin',
      headers: method === 'POST'
        ? {
            'Content-Type': 'application/json',
            'X-CSRF-Token': data.csrf || ''
          }
        : {},
      ...(payload ? { body: JSON.stringify(payload) } : {})
    });

    const result = await response.json();

    if (!response.ok || result.ok === false) {
      throw new Error(result.message || 'Request API gagal.');
    }

    return result;
  }

  try {
    const saved = await api('GET');

    current = clampPage(saved.page ?? current);

    bookmarks = new Set(
      (Array.isArray(saved.bookmarks) ? saved.bookmarks : [])
        .map(Number)
        .filter(n => Number.isInteger(n) && n >= 1 && n <= pdf.numPages)
    );

    savedPage = current;
  } catch (error) {
    console.warn('Gagal mengambil progres:', error);
  }

  // ========================================
  // THREE.JS SCENE
  // ========================================

  const scene = new THREE.Scene();

  const camera = new THREE.PerspectiveCamera(
    34, 1, 0.1, 100
  );
  camera.position.set(0, 0, 12);
  camera.lookAt(0, 0, 0);

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({antialias: true, alpha: true, powerPreference: 'default'});
  } catch (error) {
    return initializeFlatReader(root, pdf);
  }
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let animationFrame = null;
  let resizeObserver = null;
  let dirty = true;
  function invalidate() {
    dirty = true;
    if (!disposed && !document.hidden && animationFrame === null) animationFrame=requestAnimationFrame(animate);
  }
  const onVisibility = () => { if (!document.hidden) invalidate(); };
  const onPageShow = event => { if (event.persisted) location.reload(); };
  document.addEventListener('visibilitychange', onVisibility);
  window.addEventListener('pageshow', onPageShow);
  root._readerCleanup = () => {
    if (disposed) return;
    disposed = true;
    if (animationFrame !== null) cancelAnimationFrame(animationFrame);
    clearTimeout(qualityTimer);
    resizeObserver?.disconnect();
    document.removeEventListener('visibilitychange', onVisibility);
    window.removeEventListener('pagehide', onPageHide);
    window.removeEventListener('resize', resize);
    clearStaticPages();
    disposeTurningPage(turningGroup);
    for (const texture of textures.values()) texture.dispose();
    textures.clear();
    blankTexture.dispose();
    body?.traverse(object => {
      object.geometry?.dispose();
      if (object.material) { object.material.map?.dispose(); object.material.dispose(); }
    });
    renderer.dispose();
    pdf.destroy().catch(() => {});
  };
  const onPageHide = () => {
    if (current !== savedPage) {
      fetch(data.api, {method:'POST',credentials:'same-origin',keepalive:true,
        headers:{'Content-Type':'application/json','X-CSRF-Token':data.csrf || ''},
        body:JSON.stringify({action:'progress',page:current})}).catch(() => {});
    }
    root._readerCleanup();
  };


  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.setClearColor(0x000000, 0);
  sceneHost.appendChild(renderer.domElement);
  configureReaderContrast(root, renderer.domElement, $('[data-action="contrast"]'));

  scene.add(new THREE.AmbientLight(0xffffff, 1.65));

  const keyLight = new THREE.DirectionalLight(0xfff5e5, 2.1);
  keyLight.position.set(-3, 5, 8);
  scene.add(keyLight);

  const fillLight = new THREE.DirectionalLight(0xdbe3ff, 0.7);
  fillLight.position.set(4, -3, 6);
  scene.add(fillLight);

  const book = new THREE.Group();
  book.rotation.x = -0.055;
  scene.add(book);

  const W = 3.15;
  let H = 4.35;

  const PAPER = 0xf2eee5;
  const SEGMENTS = 48;

  let body = null;
  let leftMesh = null;
  let rightMesh = null;
  let turningGroup = null;

  const textures = new Map();
  const pendingTextures = new Map();

  function material(texture, side = THREE.DoubleSide) {
    // Printed text must retain the PDF's contrast regardless of scene lights.
    return new THREE.MeshBasicMaterial({
      map: texture || null,
      color: texture ? 0xffffff : PAPER,
      toneMapped: false,
      side
    });
  }

  // ========================================
  // PDF TEXTURE MANAGEMENT
  // ========================================

  function textureScale(base) {
    const tangent = Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2);
    const projectedWidth = W * sceneHost.clientHeight /
      (2 * tangent * Math.max(0.1, camera.position.z - 0.4));
    // Prepare enough detail for the entire zoom range, including small PDF pages.
    // Buckets avoid re-rendering for insignificant layout changes.
    const width = Math.ceil(Math.max(1024,
      projectedWidth * renderer.getPixelRatio() * 1.8 * 1.25) / 256) * 256;
    const maxSide = Math.min(4096, renderer.capabilities.maxTextureSize);
    const maxPixels = window.innerWidth < 768 ? 4 * 1024 * 1024 : 6 * 1024 * 1024;
    return Math.min(width / base.width, maxSide / base.width,
      maxSide / base.height, Math.sqrt(maxPixels / (base.width * base.height)));
  }

  async function getTexture(pageNumber) {
    if (pageNumber < 1 || pageNumber > pdf.numPages) {
      return null;
    }

    if (textures.has(pageNumber)) {
      const cached = textures.get(pageNumber);
      if (textureScale(cached.image) <= 1.001) {
        textures.delete(pageNumber); textures.set(pageNumber,cached);
        return cached;
      }
    }

    if (pendingTextures.has(pageNumber)) {
      return pendingTextures.get(pageNumber);
    }

    const task = (async () => {
      const page = await pdf.getPage(pageNumber);
      const base = page.getViewport({ scale: 1 });
      const viewport = page.getViewport({ scale: textureScale(base) });

      const canvas = document.createElement('canvas');
      canvas.width = Math.ceil(viewport.width);
      canvas.height = Math.ceil(viewport.height);

      const ctx = canvas.getContext('2d', { alpha: false });

      if (!ctx) {
        throw new Error('Canvas 2D tidak tersedia.');
      }

      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);

      await page.render({
        canvasContext: ctx,
        viewport
      }).promise;

      if (disposed) {
        canvas.width = canvas.height = 1;
        page.cleanup();
        return null;
      }

      const texture = new THREE.CanvasTexture(canvas);
      texture.colorSpace = THREE.SRGBColorSpace;
      texture.anisotropy = Math.min(
        16,
        renderer.capabilities.getMaxAnisotropy()
      );

      const previous = textures.get(pageNumber);
      textures.set(pageNumber, texture);
      if (previous) {
        // A resize can upgrade a page which is still displayed in the scene.
        book.traverse(object => {
          if (object.material?.map === previous) {
            object.material.map = texture;
            object.material.needsUpdate = true;
          }
        });
        previous.dispose();
        previous.image.width = previous.image.height = 1;
      }
      page.cleanup();

      return texture;
    })();

    pendingTextures.set(pageNumber, task);

    try {
      return await task;
    } finally {
      pendingTextures.delete(pageNumber);
    }
  }

  // ========================================
  // PHYSICAL BOOK BODY
  // ========================================

  function makeBox(width, height, depth, color, z, x = 0) {
    const mesh = new THREE.Mesh(
      new THREE.BoxGeometry(width, height, depth),
      new THREE.MeshStandardMaterial({
        color,
        roughness: 0.94
      })
    );

    mesh.position.set(x, 0, z);
    return mesh;
  }

  function createGradientTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 4;

    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 256, 0);

    gradient.addColorStop(0, 'rgba(0,0,0,0)');
    gradient.addColorStop(0.25, 'rgba(0,0,0,0.08)');
    gradient.addColorStop(0.5, 'rgba(0,0,0,0.14)');
    gradient.addColorStop(0.75, 'rgba(0,0,0,0.08)');
    gradient.addColorStop(1, 'rgba(0,0,0,0)');

    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, 256, 4);

    return new THREE.CanvasTexture(canvas);
  }

  function createBody() {
    body = new THREE.Group();
    book.add(body);

    // Hardcover backing.
    body.add(
      makeBox(W * 2 + 0.22, H + 0.22, 0.12, 0x29251f, -0.19)
    );

    // Two separate page blocks.
    body.add(
      makeBox(W - 0.03, H - 0.04, 0.17, 0xd4cbb9, -0.055, -W / 2)
    );

    body.add(
      makeBox(W - 0.03, H - 0.04, 0.17, 0xd4cbb9, -0.055, W / 2)
    );

    // Spine.
    const spine = new THREE.Mesh(
      new THREE.CylinderGeometry(
        0.11, 0.11, H + 0.10, 32
      ),
      new THREE.MeshStandardMaterial({
        color: 0x302a23,
        roughness: 0.95
      })
    );
    spine.position.z = -0.11;
    body.add(spine);

    // Soft center fold shadow.
    const shadowTexture = createGradientTexture();

    const gutter = new THREE.Mesh(
      new THREE.PlaneGeometry(0.32, H - 0.025),
      new THREE.MeshBasicMaterial({
        map: shadowTexture,
        transparent: true,
        depthWrite: false,
        side: THREE.DoubleSide
      })
    );

    gutter.position.z = 0.265;
    gutter.renderOrder = 6;
    body.add(gutter);
  }

  // ========================================
  // CURVED STATIC PAGES
  // ========================================

  function makePage(texture, isLeft) {
    const geometry = new THREE.PlaneGeometry(
      W, H, SEGMENTS, 12
    );

    const position = geometry.attributes.position;

    for (let i = 0; i < position.count; i++) {
      const x = position.getX(i);
      const y = position.getY(i);

      const distance = isLeft
        ? W / 2 + x
        : W / 2 - x;

      const u = THREE.MathUtils.clamp(distance / W, 0, 1);

      const spineLift = 0.12 * Math.exp(-u * 9);
      const softCurve = -0.052 * Math.sin(Math.PI * u);
      const outerLift = 0.035 * Math.pow(u, 3);
      const verticalCurve = 0.008 * Math.pow(2 * y / H, 2);

      position.setZ(
        i,
        spineLift + softCurve + outerLift + verticalCurve
      );
    }

    position.needsUpdate = true;
    geometry.computeVertexNormals();

    const mesh = new THREE.Mesh(
      geometry,
      material(texture)
    );

    mesh.position.set(
      isLeft ? -W / 2 : W / 2,
      0,
      0.105
    );

    return mesh;
  }

  function clearStaticPages() {
    for (const mesh of [leftMesh, rightMesh]) {
      if (!mesh) continue;

      book.remove(mesh);
      mesh.geometry.dispose();
      mesh.material.dispose();
    }

    leftMesh = null;
    rightMesh = null;
  }

  function makeBlankTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 32;
    canvas.height = 48;

    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#f5f0e6';
    ctx.fillRect(0, 0, 32, 48);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
  }

  const blankTexture = makeBlankTexture();
  window.addEventListener('pagehide', onPageHide, {once:true});


  // Evict only after page-turn meshes have been removed. Keep visible pages pinned.
  function trimTextures() {
    if (turningGroup) return;
    const protectedPages = new Set([spreadStart(current), spreadStart(current)+1]);
    const limit = window.innerWidth < 768 ? 4 : 8;
    const pixelBudget = (window.innerWidth < 768 ? 8 : 16) * 1024 * 1024;
    let pixels = [...textures.values()].reduce((sum, texture) =>
      sum + texture.image.width * texture.image.height, 0);
    for (const [number, texture] of textures) {
      if (textures.size <= limit && pixels <= pixelBudget) break;
      if (protectedPages.has(number)) continue;
      pixels -= texture.image.width * texture.image.height;
      textures.delete(number); texture.dispose();
      if (texture.image) { texture.image.width = 1; texture.image.height = 1; }
    }
  }

  async function showSpread() {
    const version = ++renderVersion;
    const first = spreadStart(current);

    const [leftTexture, rightTexture] = await Promise.all([
      getTexture(first),
      getTexture(first + 1)
    ]);

    if (disposed || version !== renderVersion) return;

    clearStaticPages();

    leftMesh = makePage(leftTexture || blankTexture, true);
    rightMesh = makePage(rightTexture || blankTexture, false);

    book.add(leftMesh, rightMesh);

    pageInput.value = current;
    range.value = current;

    bookmarkButton.textContent =
      bookmarks.has(current) ? '★' : '☆';

    status.textContent =
      `Halaman ${current} dari ${pdf.numPages}`;

    renderBookmarks();
    trimTextures();
    invalidate();
  }

  // ========================================
  // ANIMATED PAGE TURN
  // ========================================

  function createTurningPage(frontTexture, backTexture) {
    const group = new THREE.Group();

    const frontGeometry = new THREE.PlaneGeometry(
      W, H, SEGMENTS, 1
    );
    frontGeometry.translate(W / 2, 0, 0);

    const backGeometry = frontGeometry.clone();

    // Reverse horizontal texture coordinates.
    const uv = backGeometry.attributes.uv;

    for (let i = 0; i < uv.count; i++) {
      uv.setX(i, 1 - uv.getX(i));
    }
    uv.needsUpdate = true;

    const front = new THREE.Mesh(
      frontGeometry,
      material(frontTexture || blankTexture, THREE.DoubleSide)
    );

    const back = new THREE.Mesh(
      backGeometry,
      material(backTexture || blankTexture, THREE.DoubleSide)
    );

    group.add(front, back);
    group.position.z = 0.13;

    return group;
  }

  function bendPage(group, progress, direction) {
    const t = THREE.MathUtils.clamp(progress, 0, 1);
    const theta = Math.PI * t;
    const bending = Math.sin(theta);

    for (let side = 0; side < group.children.length; side++) {
      const mesh = group.children[side];
      const position = mesh.geometry.attributes.position;

      for (let i = 0; i < position.count; i++) {
        const u = (i % (SEGMENTS + 1)) / SEGMENTS;
        const distance = u * W;

        const x = direction * distance * Math.cos(theta);

        const lift = distance * Math.sin(theta);

        const curl =
          0.36 * Math.sin(Math.PI * u) * bending;

        position.setX(i, x);
        position.setZ(
          i,
          lift + curl + (side === 0 ? 0.009 : -0.009)
        );
      }

      position.needsUpdate = true;
      mesh.geometry.computeVertexNormals();
    }
  }

  function disposeTurningPage(group) {
    if (!group) return;

    book.remove(group);

    group.traverse(object => {
      object.geometry?.dispose();
      object.material?.dispose();
    });
  }

  async function turn(direction) {
    if (busy || disposed) return;

    const oldCurrent = current;
    const oldFirst = spreadStart(current);
    const newFirst = oldFirst + direction * 2;

    if (newFirst < 1 || newFirst > pdf.numPages) {
      return;
    }

    busy = true;

    try {
      const frontPage = direction === 1
        ? oldFirst + 1
        : oldFirst;

      const backPage = direction === 1
        ? newFirst
        : newFirst + 1;

      const [frontTexture, backTexture] = await Promise.all([
        getTexture(frontPage),
        getTexture(backPage)
      ]);

      if (disposed) return;

      turningGroup = createTurningPage(
        frontTexture,
        backTexture
      );

      book.add(turningGroup);

      if (direction === 1 && rightMesh) {
        rightMesh.visible = false;
      }

      if (direction === -1 && leftMesh) {
        leftMesh.visible = false;
      }

      await new Promise(resolve => {
        const start = performance.now();
        const duration = reducedMotion ? 1 : 700;

        function step(now) {
          if (disposed) {
            resolve();
            return;
          }

          const raw = Math.min(1, (now - start) / duration);
          const eased = raw * raw * (3 - 2 * raw);

          bendPage(turningGroup, eased, direction);
          invalidate();

          if (raw < 1) {
            requestAnimationFrame(step);
          } else {
            resolve();
          }
        }

        requestAnimationFrame(step);
      });

      disposeTurningPage(turningGroup);
      turningGroup = null;

      current = clampPage(newFirst);

      await showSpread();
      queueProgressSave(current);
    } catch (error) {
      current = oldCurrent;
      console.error('Page turn gagal:', error);
      status.textContent = 'Gagal membalik halaman.';

      disposeTurningPage(turningGroup);
      turningGroup = null;

      try { await showSpread(); } catch (retryError) { console.warn(retryError); }
    } finally {
      busy = false;
    }
  }

  // ========================================
  // PROGRESS & NAVIGATION
  // ========================================

  function queueProgressSave(page) {
    if (page === savedPage) return;

    progressQueue = progressQueue
      .catch(() => {})
      .then(async () => {
        if (disposed) return;

        await api('POST', {
          action: 'progress',
          page
        });

        savedPage = page;
      })
      .catch(error => {
        console.warn('Gagal menyimpan progres:', error);
        status.textContent = 'Progres belum tersimpan.';
      });
  }

  async function jump(value) {
    if (busy || disposed) return;

    const target = clampPage(value);
    if (target === current) return;
    const previous = current;

    busy = true;

    try {
      current = target;
      await showSpread();
      queueProgressSave(current);
    } catch (error) {
      current = previous;
      pageInput.value = current; range.value = current;
      console.error('Navigasi gagal:', error);
      status.textContent = 'Halaman gagal dimuat.';
    } finally {
      busy = false;
    }
  }

  async function toggleBookmark() {
    if (busy) return;

    const page = current;
    const marked = !bookmarks.has(page);

    try {
      await api('POST', {
        action: 'bookmark',
        page,
        marked
      });

      if (marked) bookmarks.add(page);
      else bookmarks.delete(page);

      bookmarkButton.textContent = marked ? '★' : '☆';
      renderBookmarks();
    } catch (error) {
      console.error('Bookmark gagal:', error);
      status.textContent = 'Bookmark belum tersimpan.';
    }
  }

  function renderBookmarks() {
    const container = $('.rb3-bookmarks');
    container.replaceChildren();

    const pages = [...bookmarks].sort((a, b) => a - b);

    if (!pages.length) {
      container.textContent = 'Belum ada bookmark.';
      return;
    }

    for (const page of pages) {
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = `Halaman ${page} ↗`;
      button.addEventListener('click', () => jump(page));
      container.appendChild(button);
    }
  }

  async function loadOutline() {
    const container = $('.rb3-outline');

    try {
      const outline = await pdf.getOutline();

      if (!outline?.length) {
        container.textContent = 'PDF tidak memiliki daftar isi.';
        return;
      }

      async function addItems(items, depth = 0) {
        for (const item of items) {
          const button = document.createElement('button');
          button.type = 'button';
          button.textContent = item.title || 'Bagian';
          button.style.paddingLeft = `${12 + depth * 14}px`;

          button.addEventListener('click', async () => {
            try {
              let destination = item.dest;

              if (typeof destination === 'string') {
                destination = await pdf.getDestination(destination);
              }

              if (Array.isArray(destination)) {
                const index = await pdf.getPageIndex(destination[0]);
                await jump(index + 1);
              }
            } catch (error) {
              console.warn('Daftar isi gagal:', error);
            }
          });

          container.appendChild(button);

          if (item.items?.length) {
            await addItems(item.items, depth + 1);
          }
        }
      }

      await addItems(outline);
    } catch (error) {
      console.warn('Outline gagal dimuat:', error);
      container.textContent = 'Daftar isi tidak tersedia.';
    }
  }

  // ========================================
  // CAMERA & RESPONSIVE
  // ========================================

  function scheduleQualityRefresh() {
    if (!pagesReady || disposed) return;
    clearTimeout(qualityTimer);
    qualityTimer = setTimeout(async () => {
      if (disposed) return;
      if (busy) { scheduleQualityRefresh(); return; }
      busy = true;
      try { await showSpread(); }
      catch (error) { console.warn('Peningkatan resolusi halaman gagal:', error); }
      finally { busy = false; }
    }, 180);
  }

  function updateZoom() {
    book.scale.setScalar(zoom);
    invalidate();

    $('[data-action="reset"]').textContent =
      `${Math.round(zoom * 100)}%`;
  }

  function resize() {
    if (disposed) return;

    const width = Math.max(1, sceneHost.clientWidth);
    const height = Math.max(1, sceneHost.clientHeight);

    camera.aspect = width / height;

    const fov = THREE.MathUtils.degToRad(camera.fov);
    const tangent = Math.tan(fov / 2);

    const verticalDistance = (H / 2 + 0.55) / tangent;
    const horizontalDistance =
      (W + 0.55) / (camera.aspect * tangent);

    camera.position.z = Math.max(
      verticalDistance,
      horizontalDistance
    );

    camera.lookAt(0, 0, 0);
    camera.updateProjectionMatrix();

    // Match physical display pixels while bounding very large framebuffers.
    renderer.setPixelRatio(Math.min(Math.max(1, window.devicePixelRatio || 1), 3,
      renderer.capabilities.maxTextureSize / width,
      renderer.capabilities.maxTextureSize / height,
      Math.sqrt(12 * 1024 * 1024 / (width * height))));
    renderer.setSize(width, height, false);
    invalidate();
    scheduleQualityRefresh();
  }

  resizeObserver = new ResizeObserver(resize);
  resizeObserver.observe(sceneHost);
  window.addEventListener('resize', resize);

  // ========================================
  // UI EVENTS
  // ========================================

  $('[data-action="prev"]').addEventListener(
    'click', () => turn(-1)
  );

  $('[data-action="next"]').addEventListener(
    'click', () => turn(1)
  );

  pageInput.addEventListener('change', () => {
    jump(pageInput.value);
  });

  range.addEventListener('change', () => {
    jump(range.value);
  });

  $('[data-action="in"]').addEventListener('click', () => {
    zoom = Math.min(1.8, zoom + 0.1);
    updateZoom();
  });

  $('[data-action="out"]').addEventListener('click', () => {
    zoom = Math.max(0.65, zoom - 0.1);
    updateZoom();
  });

  $('[data-action="reset"]').addEventListener('click', () => {
    zoom = 1;
    updateZoom();
  });

  bookmarkButton.addEventListener('click', toggleBookmark);

  $('[data-action="toc"]').addEventListener('click', () => {
    $('.rb3-sidebar').hidden = false;
  });

  $('[data-action="close"]').addEventListener('click', () => {
    $('.rb3-sidebar').hidden = true;
  });

  $('[data-action="fullscreen"]').addEventListener(
    'click',
    async () => {
      try {
        if (document.fullscreenElement) {
          await document.exitFullscreen();
        } else {
          await stage.requestFullscreen();
        }
      } catch (error) {
        console.warn('Fullscreen gagal:', error);
      }
    }
  );

  root.tabIndex = 0;

  root.addEventListener('keydown', event => {
    if (event.target.matches('input, textarea')) return;

    if (event.key === 'ArrowRight') {
      event.preventDefault();
      turn(1);
    }

    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      turn(-1);
    }
  });

  // ========================================
  // INITIALIZATION
  // ========================================

  const firstPage = await pdf.getPage(1);
  const viewport = firstPage.getViewport({ scale: 1 });

  H = W * viewport.height / viewport.width;

  createBody();
  resize();
  updateZoom();

  // Render only when something changed; background tabs do no GPU work.
  function animate() {
    if (disposed) return;
    animationFrame = null;
    if (!document.hidden && dirty) { renderer.render(scene,camera); dirty=false; }
  }
  animate();
  renderer.domElement.addEventListener('webglcontextlost', event => {
    event.preventDefault(); root._readerCleanup();
    initializeFlatReader(root).catch(error => { status.textContent=error.message; });
  }, {once:true});
  await showSpread();
  pagesReady = true;
  scheduleQualityRefresh();
  loading.hidden = true;
  loadOutline();
}

/** Low-memory PDF.js fallback: one canvas, actual page text rendering, no WebGL. */
async function initializeFlatReader(root, existingPdf) {
  const data = root.dataset;
  const pdfjs = window.pdfjsLib;
  if (!pdfjs) throw new Error('PDF.js belum tersedia.');
  pdfjs.GlobalWorkerOptions.workerSrc='assets/js/pdfjs/pdf.worker.min.js';
  const pdf=existingPdf || await loadReaderPdf(root);
  root.innerHTML='<div class="rb-flat-reader"><h2></h2><p>Reader 2D — mode ringan</p><div class="rb-flat-controls"><button type="button" data-prev>←</button><label>Halaman <input type="number" min="1" data-page></label><span data-total></span><button type="button" data-next>→</button><button type="button" data-mark>☆ Bookmark</button><button type="button" data-contrast aria-pressed="true">Kontras: Tinggi</button><a href="index.php?page=rak">Kembali ke rak ↗</a></div><p role="status" data-status></p><div class="rb-flat-canvas"><canvas></canvas></div></div>';
  root.querySelector('h2').textContent=data.title || 'Buku Digital';
  const canvas=root.querySelector('canvas'), input=root.querySelector('[data-page]'),status=root.querySelector('[data-status]');
  configureReaderContrast(root, canvas, root.querySelector('[data-contrast]'));
  let current=Math.max(1,Math.min(pdf.numPages,Number(data.start)||1)), busy=false, disposed=false;
  let bookmarks=new Set(),renderTask=null;
  const api=async (payload) => {
    const response=await fetch(data.api,{method:payload?'POST':'GET',credentials:'same-origin',
      ...(payload?{headers:{'Content-Type':'application/json','X-CSRF-Token':data.csrf || ''},body:JSON.stringify(payload)}:{})});
    const result=await response.json(); if(!response.ok || !result.ok) throw new Error(result.message || 'API gagal'); return result;
  };
  try {const saved=await api();current=Math.max(1,Math.min(pdf.numPages,saved.page || current));bookmarks=new Set(saved.bookmarks || []);} catch(error){status.textContent=error.message;}
  input.max=pdf.numPages;root.querySelector('[data-total]').textContent='/ '+pdf.numPages;
  const mark=root.querySelector('[data-mark]');
  async function show(value,save=true) {
    if(busy || disposed)return;busy=true;
    const target=Math.max(1,Math.min(pdf.numPages,Math.floor(Number(value))||1));
    try {
      const page=await pdf.getPage(target), base=page.getViewport({scale:1});
      const width=Math.min(1400,Math.max(300,root.clientWidth-32));
      const viewport=page.getViewport({scale:Math.min(width/base.width,2000/base.height)});
      const ratio=Math.min(Math.max(1,window.devicePixelRatio || 1),3,
        4096/viewport.width,4096/viewport.height,
        Math.sqrt(6*1024*1024/(viewport.width*viewport.height)));
      canvas.width=Math.ceil(viewport.width*ratio);canvas.height=Math.ceil(viewport.height*ratio);
      canvas.style.width=viewport.width+'px';canvas.style.height=viewport.height+'px';
      renderTask=page.render({canvasContext:canvas.getContext('2d'),viewport,background:'#ffffff',
        transform:[ratio,0,0,ratio,0,0]});await renderTask.promise;
      if(disposed)return;
      current=target;input.value=current;mark.textContent=bookmarks.has(current)?'★ Bookmark':'☆ Bookmark';
      root.querySelector('[data-prev]').disabled=current===1;root.querySelector('[data-next]').disabled=current===pdf.numPages;
      status.textContent='Halaman '+current+' dari '+pdf.numPages;page.cleanup();
      if(save) try{await api({action:'progress',page:current});}catch(error){status.textContent='Halaman '+current+' — progres belum tersimpan.';}
    } catch(error){if(!disposed)status.textContent='Halaman gagal dimuat: '+error.message;}finally{busy=false;}
  }
  root.querySelector('[data-prev]').onclick=()=>show(current-1);
  root.querySelector('[data-next]').onclick=()=>show(current+1);
  input.onchange=()=>show(input.value);
  mark.onclick=async()=>{if(busy || disposed)return;const page=current,marked=!bookmarks.has(page);try{await api({action:'bookmark',page,marked});if(marked)bookmarks.add(page);else bookmarks.delete(page);mark.textContent=bookmarks.has(current)?'★ Bookmark':'☆ Bookmark';}catch(error){status.textContent=error.message;}};
  const onShow=event=>{if(event.persisted)location.reload();};
  window.addEventListener('pageshow',onShow);
  let resizeTimer=null;
  const onResize=()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(()=>{
    if(disposed)return;if(busy){onResize();return;}show(current,false);
  },180);};
  window.addEventListener('resize',onResize);
  root._readerCleanup=()=>{if(disposed)return;disposed=true;clearTimeout(resizeTimer);renderTask?.cancel();pdf.destroy().catch(()=>{});window.removeEventListener('pagehide',onHide);window.removeEventListener('pageshow',onShow);window.removeEventListener('resize',onResize);};
  const onHide=()=>root._readerCleanup();window.addEventListener('pagehide',onHide,{once:true});
  await show(current,false);
}

// Applied only to the page canvas. White stays white, and grey ink becomes darker.
// The original PDF pixels remain available when the reader disables this mode.
function configureReaderContrast(root, canvas, button) {
  const id = 'rb-reader-ink-contrast';
  // Use the actual page URL because the app sets a different <base href>.
  const filterUrl = new URL(`#${id}`, document.URL).href;
  root.insertAdjacentHTML('beforeend', `
    <svg xmlns="http://www.w3.org/2000/svg" width="0" height="0"
      aria-hidden="true" focusable="false" style="position:absolute;pointer-events:none">
      <defs>
        <filter id="${id}" color-interpolation-filters="sRGB"
          x="0" y="0" width="100%" height="100%">
          <feComponentTransfer>
            <feFuncR type="gamma" amplitude="1" exponent="1.6" offset="0" />
            <feFuncG type="gamma" amplitude="1" exponent="1.6" offset="0" />
            <feFuncB type="gamma" amplitude="1" exponent="1.6" offset="0" />
          </feComponentTransfer>
        </filter>
      </defs>
    </svg>
  `);
  let enhanced = true;
  function apply() {
    canvas.style.filter = enhanced ? `url("${filterUrl}")` : 'none';
    button.setAttribute('aria-pressed', String(enhanced));
    button.textContent = enhanced ? 'Kontras: Tinggi' : 'Kontras: Asli';
  }
  button.onclick = () => { enhanced = !enhanced; apply(); };
  apply();
}
