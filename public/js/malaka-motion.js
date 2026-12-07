/**
 * Kupi Malaka V3 — Motion Design System Runtime (MOTION_PRD v1.0)
 * 1. Hero immediate staggered reveal (above-the-fold)
 * 2. Scroll Reveal (IntersectionObserver, threshold 0.15, Play Once, stagger 70ms max 350ms)
 * 3. Instant native browser scroll (zero wheel-hijack delay) + CSS smooth anchor links
 * 4. Full prefers-reduced-motion compliance
 */
(function () {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Assign staggered delays (70ms step, max 350ms) inside any [data-stagger] container
  function assignStaggers() {
    document.querySelectorAll('[data-stagger]').forEach((group) => {
      const items = group.querySelectorAll(':scope > [data-reveal], :scope > [data-hero-reveal]');
      items.forEach((el, idx) => {
        const delay = Math.min(idx * 70, 350);
        el.style.transitionDelay = delay + 'ms';
      });
    });
  }

  // Reveal all elements immediately if reduced motion is enabled
  if (prefersReduced) {
    document.querySelectorAll('[data-reveal], [data-hero-reveal]').forEach((el) => {
      el.classList.add('is-visible');
    });
    return;
  }

  assignStaggers();

  // 1. Hero Above-the-Fold immediate reveal on load
  requestAnimationFrame(() => {
    document.querySelectorAll('[data-hero-reveal]').forEach((el) => {
      el.classList.add('is-visible');
    });
  });

  // 2. Scroll Reveal — Play Once (threshold: 0.15, unobserve immediately)
  const revealTargets = document.querySelectorAll('[data-reveal]');
  if (revealTargets.length > 0 && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(
      (entries, observer) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.15 }
    );
    revealTargets.forEach((el) => io.observe(el));
  } else {
    revealTargets.forEach((el) => el.classList.add('is-visible'));
  }
})();
