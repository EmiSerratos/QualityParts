(function () {
  const AUTOPLAY_MS = 3500;
  const IDLE_RESUME_MS = 5000;

  const track = document.getElementById('hero-banner-track');
  const dotsWrap = document.getElementById('hero-banner-dots');
  const btnPrev = document.getElementById('hero-banner-prev');
  const btnNext = document.getElementById('hero-banner-next');

  if (!track) return;

  let slides = [];
  let dots = [];
  let current = 0;
  let autoplayTimer = null;
  let resumeTimer = null;

  function goTo(index) {
    if (!slides.length) return;
    slides[current]?.classList.remove('active');
    dots[current]?.classList.remove('active');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('active');
    dots[current]?.classList.add('active');
  }

  function stopAutoplay() {
    if (autoplayTimer) {
      clearInterval(autoplayTimer);
      autoplayTimer = null;
    }
  }

  function startAutoplay() {
    stopAutoplay();
    if (slides.length < 2) return;
    autoplayTimer = window.setInterval(() => goTo(current + 1), AUTOPLAY_MS);
  }

  function clearResumeTimer() {
    if (resumeTimer) {
      clearTimeout(resumeTimer);
      resumeTimer = null;
    }
  }

  /** Pausa al usar flechas; reanuda tras 5 s sin interacción con ellas */
  function pauseForManualControl() {
    stopAutoplay();
    clearResumeTimer();
    resumeTimer = window.setTimeout(() => {
      startAutoplay();
      resumeTimer = null;
    }, IDLE_RESUME_MS);
  }

  function onManualNav(direction) {
    if (direction === 'prev') goTo(current - 1);
    else goTo(current + 1);
    pauseForManualControl();
  }

  function updateArrowState() {
    const disabled = slides.length < 2;
    if (btnPrev) btnPrev.disabled = disabled;
    if (btnNext) btnNext.disabled = disabled;
  }

  function buildCarousel(urls) {
    track.innerHTML = '';
    if (dotsWrap) dotsWrap.innerHTML = '';
    slides = [];
    dots = [];
    current = 0;

    urls.forEach((file, i) => {
      const slide = document.createElement('div');
      slide.className = 'hero-banner-slide' + (i === 0 ? ' active' : '');

      const img = document.createElement('img');
      img.src = encodeURI(file);
      img.alt = 'Quality Parts';
      img.loading = i === 0 ? 'eager' : 'lazy';
      img.decoding = 'async';

      slide.appendChild(img);
      track.appendChild(slide);
      slides.push(slide);

      if (dotsWrap && urls.length > 1) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'hero-banner-dot' + (i === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Banner ' + (i + 1));
        dot.addEventListener('click', () => {
          goTo(i);
          pauseForManualControl();
        });
        dotsWrap.appendChild(dot);
        dots.push(dot);
      }
    });

    updateArrowState();
    startAutoplay();
  }

  btnPrev?.addEventListener('click', () => onManualNav('prev'));
  btnNext?.addEventListener('click', () => onManualNav('next'));

  async function loadBanners() {
    try {
      const res = await fetch('api/banners.php', { headers: { Accept: 'application/json' } });
      const data = await res.json();
      if (data.ok && Array.isArray(data.banners) && data.banners.length > 0) {
        return data.banners;
      }
    } catch {
      /* fallback local */
    }

    const fallbacks = ['banner_1.png', 'banner_2.png'];
    const existing = [];
    await Promise.all(
      fallbacks.map(
        (file) =>
          new Promise((resolve) => {
            const img = new Image();
            img.onload = () => {
              existing.push(file);
              resolve();
            };
            img.onerror = () => resolve();
            img.src = encodeURI(file);
          })
      )
    );
    return existing;
  }

  function hideCarouselIfEmpty() {
    const wrap = track.closest('.hero-banner-wrap');
    if (wrap) wrap.style.minHeight = '280px';
    track.innerHTML =
      '<div class="hero-banner-slide active" style="min-height:280px;background:linear-gradient(135deg,#041E42,#05308C)"></div>';
    if (dotsWrap) dotsWrap.innerHTML = '';
    if (btnPrev) btnPrev.style.display = 'none';
    if (btnNext) btnNext.style.display = 'none';
  }

  loadBanners().then((urls) => {
    if (!urls.length) {
      hideCarouselIfEmpty();
      return;
    }
    buildCarousel(urls);
  });
})();
