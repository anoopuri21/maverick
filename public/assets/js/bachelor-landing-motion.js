/* Progressive motion enhancements for the bachelor's landing page. */
(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const logoTrack = document.querySelector('[data-bachelor-logo-slider]');
  if (logoTrack && !reduceMotion && logoTrack.children.length > 1) {
    Array.from(logoTrack.children).forEach(card => {
      const clone = card.cloneNode(true);
      clone.setAttribute('aria-hidden', 'true');
      clone.removeAttribute('data-name');
      logoTrack.appendChild(clone);
    });
    logoTrack.classList.add('bachelor-logo-slider--moving');
  }
  if (reduceMotion) return;

  document.body.classList.add('motion-enhanced');

  const staggerGroups = [
    '.partners-university-grid', '.routes-grid', '.checker-grid', '.benefits-grid',
    '.testimonial-grid', '.audience-grid', '.stats-strip', '.roles-grid',
    '.pf-grid', '.study-route-cards', '.timeline'
  ];

  staggerGroups.forEach(selector => {
    document.querySelectorAll(selector).forEach(group => {
      Array.from(group.children).forEach((item, index) => {
        item.style.setProperty('--motion-order', Math.min(index, 9));
      });
    });
  });

  const hero = document.getElementById('hero');
  if (hero) {
    let frame = 0;
    const updateHeroParallax = () => {
      frame = 0;
      const progress = Math.max(0, Math.min(1, -hero.getBoundingClientRect().top / Math.max(window.innerHeight, 1)));
      const travel = window.matchMedia('(max-width: 760px)').matches ? 36 : 68;
      hero.style.setProperty('--hero-parallax', `${Math.round(progress * -travel)}px`);
    };
    const requestParallaxUpdate = () => {
      if (!frame) frame = window.requestAnimationFrame(updateHeroParallax);
    };
    window.addEventListener('scroll', requestParallaxUpdate, { passive: true });
    window.addEventListener('resize', requestParallaxUpdate, { passive: true });
    updateHeroParallax();
  }

  /* Tall drawing tracks can miss the main reveal observer's larger threshold. */
  if ('IntersectionObserver' in window) {
    const drawObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        drawObserver.unobserve(entry.target);
      });
    }, { threshold: 0.01, rootMargin: '0px 0px -8% 0px' });

    document.querySelectorAll('.stepper, .timeline').forEach(track => drawObserver.observe(track));
  }
})();
