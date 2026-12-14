import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { bayLength, createTunnelArrival, focalLength, tunnelEndDepth } from './tunnel-arrival.js';

const clamp = value => Math.max(0, Math.min(1, value));
const walkShare = 0.275;

export function initTunnelJourney(journey, lastStep, measureCamera, onTravel) {
  const teens = journey.querySelector('#teens');
  const adults = journey.querySelector('#adults');
  const adultsSheet = adults.querySelector('.tunnel-sheet');
  const scene = journey.querySelector('.hero__scene');
  const scrollHint = scene.querySelector('.hero__scroll-hint');
  const scrollProgress = scrollHint?.querySelector('.hero__scroll-progress');
  const header = document.querySelector('.header');
  const arrival = createTunnelArrival(scene, adultsSheet);
  // Start the full-width section just after the last card passes the camera.
  const flightSteps = lastStep + 1.03;
  journey.style.setProperty('--flight-steps', flightSteps);
  journey.classList.add('in-motion');

  let height, headerHeight, teensTop, teensBottom, adultsTop, stepLength;
  let adultProgress, depthAtArrival;
  function measure() {
    height = scene.offsetHeight;
    headerHeight = header.getBoundingClientRect().bottom;
    teensTop = teens.offsetTop;
    teensBottom = teensTop + teens.offsetHeight;
    adultsTop = adults.offsetTop;
    stepLength = (teensTop - height) / flightSteps;
    const remainingScroll = (adultsTop - headerHeight) - (teensBottom - height);
    depthAtArrival = tunnelEndDepth - remainingScroll / stepLength * bayLength / focalLength;
    arrival.measure(scene.clientWidth, height, headerHeight);
  }

  function update(trigger) {
    const scroll = trigger.scroll() - trigger.start;
    const sheetTop = adultsTop - scroll;
    // Reserve the first part of the gap for a short walk through the empty corridor.
    const gap = adultsTop - teensBottom;
    const gapProgress = clamp((scroll - teensBottom + headerHeight) / gap);
    // Hash navigation settles on a device pixel; section geometry can be fractional.
    adultProgress = sheetTop <= headerHeight + 0.5 ? 1 : clamp((gapProgress - walkShare) / (1 - walkShare));
    adults.classList.toggle('is-approaching', adultProgress < 1);
    // Both visible stretches use the same camera distance per pixel of scroll.
    const leavingTeens = Math.max(0, Math.min(scroll, adultsTop - headerHeight) - (teensBottom - height));
    const firstFlight = Math.max(0, Math.min(scroll, teensTop - headerHeight));
    const travel = (firstFlight + leavingTeens) / stepLength;
    const beforeTeens = scroll < teensTop - headerHeight;
    // The same scene returns after the teens section, without the scroll hint.
    if (scrollProgress) {
      scrollHint.style.visibility = beforeTeens ? '' : 'hidden';
      if (beforeTeens) scrollProgress.style.strokeDashoffset = 1 - clamp(travel / flightSteps);
    }
    const visible = adultProgress < 1 && (beforeTeens || leavingTeens > 0);
    if (!visible) arrival.clear();
    const depth = tunnelEndDepth - leavingTeens / stepLength * bayLength / focalLength;
    onTravel(travel, visible, beforeTeens, adultProgress, depth);
  }

  // Measure the sticky adult intro in its normal document position.
  ScrollTrigger.addEventListener('refreshInit', arrival.clear);
  measure();
  const route = ScrollTrigger.create({
    trigger: journey, start: 'top top', endTrigger: adults, end: 'top top',
    onUpdate: self => { if (!ScrollTrigger.isRefreshing) update(self); },
  });
  function refresh() { measure(); measureCamera(); update(route); }
  ScrollTrigger.addEventListener('refresh', refresh);
  refresh();

  return {
    project(view) { arrival.update(adultProgress, view, depthAtArrival); },
    scrollForStep: step => route.start + step * stepLength,
    destroy() {
      ScrollTrigger.removeEventListener('refreshInit', arrival.clear);
      ScrollTrigger.removeEventListener('refresh', refresh);
      route.kill();
      arrival.clear();
      scrollHint?.style.removeProperty('visibility');
      scrollProgress?.style.removeProperty('stroke-dashoffset');
      adults.classList.remove('is-approaching');
      adults.style.removeProperty('--chapter-height');
      journey.classList.remove('in-motion');
      journey.style.removeProperty('--flight-steps');
    },
  };
}
