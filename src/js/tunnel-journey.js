import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { bayLength, createTunnelArrival, focalLength, tunnelEndDepth } from './tunnel-arrival.js';

const clamp = value => Math.max(0, Math.min(1, value));
const walkShare = 0.275;

export function initTunnelJourney(journey, lastStep, measureCamera, onTravel) {
  const scene = journey.querySelector('.hero__scene');
  const scrollHint = scene.querySelector('.hero__scroll-hint');
  const scrollProgress = scrollHint?.querySelector('.hero__scroll-progress');
  const header = document.querySelector('.header');
  const chapters = Array.from(journey.querySelectorAll('.tunnel-chapter'), element => {
    const sheet = element.querySelector('.tunnel-sheet');
    return { element, arrival: sheet.matches('.audience') ? createTunnelArrival(scene, sheet) : null };
  });
  // Leave the last card behind before the first panel approaches.
  const flightSteps = lastStep + 1.03;
  journey.style.setProperty('--flight-steps', flightSteps);
  journey.classList.add('in-motion');

  let flightLength, stepLength, depthPerPixel;
  let active, progress;
  function measure() {
    const height = scene.offsetHeight;
    const headerBottom = header.getBoundingClientRect().bottom;
    const origin = journey.getBoundingClientRect().top;
    flightLength = chapters[0].element.getBoundingClientRect().top - origin - height;
    stepLength = flightLength / flightSteps;
    depthPerPixel = bayLength / (stepLength * focalLength);

    let previousBottom = flightLength;
    for (const chapter of chapters) {
      const bounds = chapter.element.getBoundingClientRect();
      const top = bounds.top - origin;
      // The corridor reappears as the previous section leaves the viewport.
      const reveal = previousBottom - height;
      chapter.start = chapter === chapters[0] ? 0 : reveal;
      chapter.end = top - headerBottom;
      chapter.entryLength = (top - previousBottom) * (1 - walkShare);
      chapter.endDepth = tunnelEndDepth - (chapter.end - reveal) * depthPerPixel;
      chapter.arrival?.measure(scene.clientWidth, height, headerBottom);
      previousBottom = bounds.bottom - origin;
    }
  }

  function update(trigger) {
    const scroll = trigger.scroll() - trigger.start;
    const inHero = scroll < flightLength;
    let distance = 0;
    active = null;
    progress = 0;

    for (const chapter of chapters) {
      const remaining = chapter.end - scroll;
      // Some browsers round the scroll destination down to a whole CSS pixel.
      const approaching = remaining > 1;
      if (chapter.arrival) {
        chapter.element.classList.toggle('is-approaching', approaching);
        if (!approaching || remaining >= chapter.entryLength) chapter.arrival.clear();
      }
      // Only count the stretches where the tunnel is visible, in either direction.
      distance += Math.max(0, Math.min(scroll, chapter.end) - chapter.start);
      if (scroll < chapter.start || !approaching) continue;
      active = chapter;
      if (chapter.arrival) progress = clamp(1 - remaining / chapter.entryLength);
    }

    if (scrollProgress) {
      scrollHint.style.visibility = inHero ? '' : 'hidden';
      if (inHero) scrollProgress.style.strokeDashoffset = 1 - clamp(scroll / flightLength);
    }
    const depth = active ? Math.min(tunnelEndDepth, active.endDepth + (active.end - scroll) * depthPerPixel) : tunnelEndDepth;
    onTravel(distance / stepLength, !!active, inHero, progress, depth);
  }

  // Restore normal flow before ScrollTrigger measures either sticky intro.
  function clearArrivals() {
    for (const chapter of chapters) chapter.arrival?.clear();
  }
  ScrollTrigger.addEventListener('refreshInit', clearArrivals);
  const route = ScrollTrigger.create({
    trigger: journey, start: 'top top', endTrigger: chapters.at(-1).element, end: 'top top',
    onUpdate: self => { if (!ScrollTrigger.isRefreshing) update(self); },
  });
  function refresh() { measure(); measureCamera(); update(route); }
  ScrollTrigger.addEventListener('refresh', refresh);
  refresh();

  return {
    project(view) { active?.arrival?.update(progress, view, active.endDepth); },
    scrollForStep: step => route.start + step * stepLength,
    destroy() {
      ScrollTrigger.removeEventListener('refreshInit', clearArrivals);
      ScrollTrigger.removeEventListener('refresh', refresh);
      route.kill();
      clearArrivals();
      scrollHint?.style.removeProperty('visibility');
      scrollProgress?.style.removeProperty('stroke-dashoffset');
      for (const { element } of chapters) {
        element.classList.remove('is-approaching');
        element.style.removeProperty('--chapter-height');
      }
      journey.classList.remove('in-motion');
      journey.style.removeProperty('--flight-steps');
    },
  };
}
