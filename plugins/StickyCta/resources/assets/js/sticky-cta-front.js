/**
 * Esconde a Sticky CTA ao chegar no fim da página e reexibe ao rolar para cima
 */
document.addEventListener('DOMContentLoaded', () => {
  const bar = document.querySelector('.lunar-sticky-cta-bar');
  if (!bar) return;

  let lastScrollY = Math.max(0, window.scrollY);
  let upDistance = 0;

  const getHideThreshold = () => (bar.offsetHeight || 64) + 20;

  const checkInitialPosition = () => {
    const scrollHeight = document.documentElement.scrollHeight;
    const viewportHeight = window.innerHeight;
    const currentScrollY = Math.max(0, window.scrollY);

    if (scrollHeight <= viewportHeight + 20) {
      bar.classList.remove('is-hidden');
      return;
    }

    const remaining = scrollHeight - (currentScrollY + viewportHeight);
    if (remaining <= getHideThreshold()) {
      bar.classList.add('is-hidden');
    }
  };

  const onScroll = () => {
    const scrollHeight = document.documentElement.scrollHeight;
    const viewportHeight = window.innerHeight;
    const currentScrollY = Math.max(0, window.scrollY);

    // Se a página não tiver rolagem suficiente, mantém visível
    if (scrollHeight <= viewportHeight + 20) {
      bar.classList.remove('is-hidden');
      lastScrollY = currentScrollY;
      return;
    }

    const hideThreshold = getHideThreshold();
    const remaining = scrollHeight - (currentScrollY + viewportHeight);
    const delta = currentScrollY - lastScrollY;

    if (delta > 0) {
      // Rolando para baixo: esconde ao entrar na zona final da página
      upDistance = 0;
      if (remaining <= hideThreshold) {
        bar.classList.add('is-hidden');
      }
    } else if (delta < 0) {
      // Rolando para cima: ignora micro-bounce no fim e reexibe
      upDistance += Math.abs(delta);
      if (remaining > 12 && upDistance >= 8) {
        bar.classList.remove('is-hidden');
      }
    }

    // Se saiu da zona final para cima, garante que esteja visível
    if (remaining > hideThreshold) {
      bar.classList.remove('is-hidden');
    }

    lastScrollY = currentScrollY;
  };

  checkInitialPosition();
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
});
