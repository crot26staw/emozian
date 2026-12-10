import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export function initLenis() {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const lenis = new Lenis({
    duration: 1.2,
    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
    smoothWheel: !reduced.matches,
  });
  reduced.addEventListener('change', () => { lenis.options.smoothWheel = !reduced.matches; });

  // Синхронизация Lenis и ScrollTrigger
  lenis.on('scroll', ScrollTrigger.update);

  gsap.ticker.add((time) => {
    lenis.raf(time * 1000);
  });
  gsap.ticker.lagSmoothing(0);

  // Плавный скролл к якорям
  document.querySelectorAll('[data-scroll-to]').forEach((link) => {
    link.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const target = link.origin === location.origin && link.pathname === location.pathname
        ? document.getElementById(link.hash.slice(1)) : null;
      if (!target) return;
      e.preventDefault();
      // Resolve the anchor in document coordinates if the section is still in the tunnel.
      const projection = target.closest('.tunnel-sheet.is-entering');
      projection?.classList.remove('is-entering');
      // Focusing a link on touch devices can move the viewport before Lenis receives the scroll event.
      const offset = window.scrollY - lenis.animatedScroll;
      lenis.scrollTo(target, { offset, immediate: reduced.matches });
      projection?.classList.add('is-entering');
    });
  });

  return lenis;
}
