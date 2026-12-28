(() => {
  'use strict';
  const detail = document.querySelector('.rb-book-detail');
  if (!detail) return;
  const mainImage = detail.querySelector('[data-book-main-image]');
  const reflection = detail.querySelector('[data-book-reflection]');
  const object = detail.querySelector('[data-book-object]');
  const buttons = [...detail.querySelectorAll('[data-rb-preview]')];
  for (const button of buttons) {
    button.addEventListener('click', () => {
      buttons.forEach(other => {
        other.classList.toggle('is-active', other === button);
        other.setAttribute('aria-pressed', String(other === button));
      });
      const isCover = button.dataset.rbPreview === 'cover';
      const hasImage = isCover || Boolean(button.dataset.image);
      if (!mainImage.dataset.cover) mainImage.dataset.cover = mainImage.src;
      if (hasImage) {
        mainImage.src = isCover ? mainImage.dataset.cover : button.dataset.image;
        reflection.src = mainImage.src;
        mainImage.alt = (isCover ? 'Sampul buku' : 'Pratinjau contoh buku demo') + ' — ' + detail.querySelector('h1').textContent;
      }
      mainImage.hidden = !hasImage;
      reflection.parentElement.hidden = !hasImage;
      detail.querySelectorAll('[data-preview-page]').forEach(page => {
        page.hidden = hasImage || page.dataset.previewPage !== button.dataset.rbPreview;
      });
      object.dataset.view = button.dataset.rbPreview;
    });
  }
})();
