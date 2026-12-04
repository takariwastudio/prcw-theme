const initPrcwScrollAnimations = () => {
  // Respeta la preferencia de accesibilidad del usuario (menos movimiento)
  const prefersReducedMotion = window.matchMedia(
    '(prefers-reduced-motion: reduce)'
  ).matches;

  const skipSelector = [
    '.wp-block-prcw-header',
    '.wp-block-prcw-footer',
    '.wp-block-prcw-page-header',
    '.wp-block-prcw-hero',
    '.wp-block-prcw-hero-slider',
    '.wp-block-prcw-full-bleed-image',
  ].join(', ');

  const blocks = Array.from(
    document.querySelectorAll('[class*="wp-block-prcw-"]')
  ).filter((block) => !block.matches(skipSelector) && !block.closest('header'));

  if (blocks.length === 0) {
    return;
  }

  if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    blocks.forEach((block) => {
      block.classList.remove('prcw-animate');
      block.classList.add('prcw-in-view');
    });
    return;
  }

  // threshold: 0 asegura que bloques muy altos (ej. Official Bars con decenas de bares)
  // activen isIntersecting apenas entren 1px en pantalla, sin exigir que el 10% del bloque quepa en el viewport.
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting || entry.intersectionRatio > 0) {
          entry.target.classList.add('prcw-in-view');
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0, rootMargin: '0px 0px -30px 0px' }
  );

  const viewportTrigger =
    (window.innerHeight || document.documentElement.clientHeight || 800) * 0.92;

  blocks.forEach((block) => {
    const rect = block.getBoundingClientRect();
    // Si el bloque ya está en el viewport inicial (o arriba del scroll actual),
    // no lo ocultamos con opacity: 0 para evitar parpadeos o secciones en blanco.
    if (rect.top < viewportTrigger) {
      block.classList.add('prcw-in-view');
      return;
    }

    block.classList.add('prcw-animate');
    observer.observe(block);
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPrcwScrollAnimations);
} else {
  initPrcwScrollAnimations();
}
