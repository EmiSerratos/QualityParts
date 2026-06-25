(function () {
  const form = document.getElementById('contact-form');
  if (!form) return;

  const statusEl = document.getElementById('form-status');
  const followupEl = document.getElementById('form-wa-followup');
  const followupBtn = document.getElementById('form-wa-followup-btn');
  const submitBtn = form.querySelector('button[type="submit"]');
  const waBtn = document.getElementById('whatsapp-direct-btn');
  const WA_NUMBER = '525659083626';

  const requiredFields = ['name', 'phone', 'email', 'profile', 'message'];

  function t(key) {
    const lang = localStorage.getItem('qp-lang') || 'es';
    const dict = window.QP_I18N && window.QP_I18N[lang];
    return (dict && dict[key]) || '';
  }

  function showStatus(type, errorKey) {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.className = 'form-status form-status--' + type;

    if (type === 'success') {
      statusEl.textContent = t('form.success');
    } else if (type === 'sending') {
      statusEl.textContent = t('form.sending');
    } else {
      const errors = {
        validation: t('form.error.validation'),
        whatsapp: t('form.error.whatsapp'),
        invalid_email: t('form.error.email'),
        mail_failed: t('form.error.mail_failed'),
        send_failed: t('form.error.mail_failed'),
        config_missing: t('form.error.mail_failed'),
      };
      statusEl.textContent = errors[errorKey] || t('form.error.generic');
    }
  }

  function hideStatus() {
    if (statusEl) statusEl.hidden = true;
  }

  function showFollowup() {
    if (followupEl) followupEl.hidden = false;
  }

  function hideFollowup() {
    if (followupEl) followupEl.hidden = true;
  }

  function focusFirstEmptyField() {
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }
    for (const name of requiredFields) {
      const el = form.elements[name];
      if (el && !String(el.value).trim()) {
        el.focus();
        break;
      }
    }
  }

  function isFormComplete() {
    for (const name of requiredFields) {
      const el = form.elements[name];
      if (!el || !String(el.value).trim()) return false;
    }
    return form.checkValidity();
  }

  function getProfileLabel() {
    const profile = form.elements.profile;
    if (!profile || profile.selectedIndex < 0) return '';
    return profile.options[profile.selectedIndex].textContent.trim();
  }

  function buildWhatsAppMessage() {
    const fd = new FormData(form);
    return [
      t('form.wa.intro'),
      '',
      `*${t('form.name')}:* ${String(fd.get('name')).trim()}`,
      `*${t('form.company')}:* ${String(fd.get('company')).trim()}`,
      `*${t('form.phone')}:* ${String(fd.get('phone')).trim()}`,
      `*${t('form.email')}:* ${String(fd.get('email')).trim()}`,
      `*${t('form.profile')}:* ${getProfileLabel()}`,
      `*${t('form.need')}:*`,
      String(fd.get('message')).trim(),
      '',
      t('form.wa.footer'),
    ].join('\n');
  }

  function openWhatsApp() {
    const url =
      'https://wa.me/' + WA_NUMBER + '?text=' + encodeURIComponent(buildWhatsAppMessage());
    window.open(url, '_blank', 'noopener,noreferrer');
  }

  if (waBtn) {
    waBtn.addEventListener('click', () => {
      if (!isFormComplete()) {
        focusFirstEmptyField();
        showStatus('error', 'whatsapp');
        return;
      }
      hideStatus();
      openWhatsApp();
    });
  }

  if (followupBtn) {
    followupBtn.addEventListener('click', () => {
      openWhatsApp();
    });
  }

  form.addEventListener('input', () => {
    hideFollowup();
  });

  form.addEventListener('change', () => {
    hideFollowup();
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    if (!isFormComplete()) {
      focusFirstEmptyField();
      showStatus('error', 'validation');
      hideFollowup();
      return;
    }

    if (submitBtn) submitBtn.disabled = true;
    hideFollowup();
    showStatus('sending');

    const fd = new FormData(form);
    fd.append('lang', localStorage.getItem('qp-lang') || 'es');

    try {
      const res = await fetch('api/contact.php', {
        method: 'POST',
        body: fd,
        headers: { Accept: 'application/json' },
      });

      const data = await res.json().catch(() => ({}));

      if (res.ok && data.ok) {
        showStatus('success');
        showFollowup();
      } else {
        const err = data.error === 'invalid_email' ? 'invalid_email' : 'mail_failed';
        showStatus('error', err);
        hideFollowup();
      }
    } catch {
      showStatus('error', 'mail_failed');
      hideFollowup();
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
})();
