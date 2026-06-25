(function () {
  const WA_NUMBER = '525659083626';
  const floatBtn = document.getElementById('whatsapp-float-btn');
  const modal = document.getElementById('wa-float-modal');
  const productsInput = document.getElementById('wa-float-products');
  const submitBtn = document.getElementById('wa-float-submit');
  const errorEl = document.getElementById('wa-float-error');

  if (!floatBtn || !modal || !productsInput || !submitBtn) return;

  function t(key) {
    const lang = localStorage.getItem('qp-lang') || 'es';
    const dict = window.QP_I18N && window.QP_I18N[lang];
    return (dict && dict[key]) || '';
  }

  function buildMessage(products) {
    return [
      t('wa.float.intro'),
      '',
      `*${t('wa.float.question')}*`,
      products,
      '',
      t('form.wa.footer'),
    ].join('\n');
  }

  function openModal() {
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    productsInput.value = '';
    hideError();
    setTimeout(() => productsInput.focus(), 80);
  }

  function closeModal() {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    hideError();
  }

  function hideError() {
    if (errorEl) errorEl.classList.remove('is-visible');
  }

  function showError() {
    if (errorEl) errorEl.classList.add('is-visible');
  }

  function openWhatsApp() {
    const products = productsInput.value.trim();
    if (!products) {
      showError();
      productsInput.focus();
      return;
    }

    const url =
      'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(buildMessage(products));
    window.open(url, '_blank', 'noopener,noreferrer');
    closeModal();
  }

  floatBtn.addEventListener('click', openModal);

  submitBtn.addEventListener('click', openWhatsApp);

  productsInput.addEventListener('input', hideError);

  productsInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      openWhatsApp();
    }
  });

  modal.querySelectorAll('[data-wa-close]').forEach((el) => {
    el.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('is-open')) {
      closeModal();
    }
  });
})();
