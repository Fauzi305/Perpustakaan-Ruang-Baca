(() => {
  'use strict';
  const root = document.querySelector('.rb-account-dashboard');
  if (!root) return;
  const form = root.querySelector('.rb-account-security-form form');
  root.querySelectorAll('[data-password-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.passwordToggle);
      if (!input) return;
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(visible));
      button.setAttribute('aria-label', (visible ? 'Sembunyikan ' : 'Tampilkan ') + (input.labels?.[0]?.textContent || 'password').toLowerCase());
      button.textContent = visible ? '◉' : '◌';
    });
  });
  root.querySelector('[data-submit-password]')?.addEventListener('click', () => form?.requestSubmit());
  if (form) {
    const note = root.querySelector('.rb-account-validation');
    const pass = form.querySelector('[name="password_baru"]');
    const repeat = form.querySelector('[name="konfirmasi"]');
    function validate() {
      const mismatch = Boolean(repeat.value && pass.value !== repeat.value);
      repeat.setCustomValidity(mismatch ? 'Konfirmasi password belum sama.' : '');
      note.textContent = mismatch ? 'Konfirmasi password belum sama.' : '';
    }
    pass.addEventListener('input', validate);
    repeat.addEventListener('input', validate);
    form.addEventListener('submit', validate);
  }
  // Keep the exact saved page; avoid downloading four books to calculate percentages.
})();
