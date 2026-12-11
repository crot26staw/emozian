import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

function initWheelScroll(reduced) {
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
  return lenis;
}

export function initPageScroll() {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Lenis installs cancelable touchmove listeners even when touch smoothing is off.
  // On touchscreens let the browser handle gestures and momentum on its compositor.
  const touch = window.matchMedia('(hover: none) and (pointer: coarse)').matches;
  const lenis = touch ? null : initWheelScroll(reduced);

  function scrollTo(target) {
    if (lenis) {
      const offset = typeof target === 'number' ? 0 : window.scrollY - lenis.animatedScroll;
      lenis.scrollTo(target, { offset, immediate: reduced.matches });
      return;
    }
    const behavior = reduced.matches ? 'auto' : 'smooth';
    if (typeof target === 'number') {
      window.scrollTo({ top: target, behavior });
    } else {
      const element = typeof target === 'string' ? document.getElementById(target.slice(1)) : target;
      element?.scrollIntoView({ block: 'start', behavior });
    }
  }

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
      scrollTo(target);
      projection?.classList.add('is-entering');
    });
  });

  return { scrollTo, stop: () => lenis?.stop(), start: () => lenis?.start() };
}
