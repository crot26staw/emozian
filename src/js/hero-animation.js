import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createHeroTunnel } from './hero-tunnel.js';
import { initTunnelJourney } from './tunnel-journey.js';
import { photoZoom, tunnelEndDepth, tunnelHorizon, tunnelHalfWidth } from './tunnel-arrival.js';

// X/Y positions are measured in the frame's design units, before perspective projection.
const desktop = {
  width: 1440, angle: 19, depth: 640, exit: 810, originY: 50,
  positions: [[199, 144], [303, 85], [18, 30]], lift: 34,
};
const mobile = {
  width: 375, angle: 16, depth: 315, exit: 395, originY: 51,
  positions: [[35, 123], [133, 50], [23, 3]], lift: 66,
};

const clamp = gsap.utils.clamp(0, 1);

function cardPosition(layout, distance, side) {
  const segment = distance < 1 ? 0 : 1;
  const mix = clamp(distance - segment);
  const [x0, y0] = layout.positions[segment];
  const [x1, y1] = layout.positions[segment + 1];
  const passing = Math.max(0, -distance);
  return {
    x: side * (x0 + (x1 - x0) * mix + layout.width * 0.44 * passing ** 2),
    y: y0 + (y1 - y0) * mix + layout.width * 0.12 * passing,
    angle: -side * (layout.angle + 12 * passing),
  };
}

export function initHeroAnimation(pageScroll, reducedMotion) {
  const hero = document.querySelector('.hero');
  if (!hero?.querySelector('.hero__card')) return;
  if (!reducedMotion) return animateHero(hero, pageScroll);

  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'hero__motion-toggle';
  button.textContent = 'Включить анимацию';
  hero.querySelector('.hero__frame').before(button);

  let stopMotion;
  button.addEventListener('click', () => {
    if (stopMotion) {
      stopMotion();
      stopMotion = null;
    } else {
      stopMotion = animateHero(hero, pageScroll);
    }
    button.textContent = stopMotion ? 'Выключить анимацию' : 'Включить анимацию';
    pageScroll.scrollTo(hero);
    ScrollTrigger.refresh();
  });
  return () => {
    stopMotion?.();
    button.remove();
  };
}

function animateHero(hero, pageScroll) {
  const scene = hero.querySelector('.hero__scene');
  const journey = hero.closest('.tunnel-journey');
  const frame = hero.querySelector('.hero__frame');
  const stage = hero.querySelector('.hero__stage');
  const background = hero.querySelector('.hero__bg');
  const header = document.querySelector('.header');
  const canvas = scene.querySelector('.hero__tunnel');
  const tunnel = createHeroTunnel(canvas, journey);
  const cards = Array.from(stage.children, (element, index) => {
    element.style.zIndex = stage.childElementCount - index;
    return {
      element, video: element.querySelector('video'), playing: false,
      caption: element.querySelector('.hero__card-caption'),
    };
  });
  const lastStep = cards.length - 1;
  const controls = new AbortController();
  const options = { signal: controls.signal };
  const camera = { step: 0, visible: true, inHero: true, progress: 0, depth: tunnelEndDepth };
  const view = { x: 0.5, y: tunnelHorizon, eyeX: 0, depth: tunnelEndDepth };
  let layout;
  let unit;
  let frontIndex = -1;
  let inView = false;
  let running = false;
  let observer;
  let headerHeight;
  let lastDeparture;
  let sceneWidth, sceneHeight, frameCenterX, frameCenterY, frameHeight, stageTop, lift;
  let corridorWidth;
  const pointer = { x: 0, y: 0 };
  const look = { x: 0, y: 0 };

  hero.classList.add('has-hero-motion');

  function measure() {
    layout = window.matchMedia('(width < 900px)').matches ? mobile : desktop;
    const bounds = frame.getBoundingClientRect();
    const viewport = scene.getBoundingClientRect();
    unit = bounds.width / layout.width;
    sceneWidth = viewport.width;
    corridorWidth = tunnelHalfWidth();
    sceneHeight = viewport.height;
    frameCenterX = bounds.left - viewport.left + bounds.width / 2;
    frameCenterY = bounds.top - viewport.top + bounds.height / 2;
    frameHeight = bounds.height;
    stageTop = stage.offsetTop;
    lastDeparture = undefined;
    lift = window.matchMedia('(width < 900px) and (orientation: landscape) and (max-height: 520px)').matches ? 0 : layout.lift;
    tunnel?.resize(sceneWidth, sceneHeight);
    const height = header.getBoundingClientRect().height;
    if (height !== headerHeight) {
      headerHeight = height;
      observer?.disconnect();
      observer = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting && entry.intersectionRatio > 0;
        updatePlayback();
      }, { rootMargin: `-${height}px 0px 0px`, threshold: 0.001 });
      observer.observe(scene);
    }
  }

  const flight = initTunnelJourney(journey, lastStep, measure, (step, visible, inHero, progress, depth) => {
    Object.assign(camera, { step, visible, inHero, progress, depth });
    updatePlayback();
  });

  function setVideoPlayback(card, play) {
    if (!card.video || card.playing === play) return;
    card.playing = play;
    if (play) {
      card.video.play().catch(() => { /* При запрете автозапуска видна обложка. */ });
    } else {
      card.video.pause();
    }
  }

  function render(time, delta) {
    const follow = 1 - Math.exp(-Math.min(delta, 64) * 0.004);
    look.x += (pointer.x - look.x) * follow;
    look.y += (pointer.y - look.y) * follow;
    const current = camera.step < lastStep + 0.95 ? Math.min(lastStep, Math.round(camera.step)) : -1;
    const sway = Math.sin(Math.min(camera.step, lastStep + 1) * Math.PI);
    const departure = clamp(camera.step / 0.85);
    if (lastDeparture !== departure) {
      frame.style.setProperty('--hero-departure', departure);
      stage.style.translate = `0 ${-lift * departure * unit}px`;
      lastDeparture = departure;
    }

    if (current !== frontIndex) {
      const moveFocus = stage.contains(document.activeElement);
      frontIndex = current;
      cards.forEach(({ element }, index) => {
        element.classList.toggle('is-front', index === current);
        element.classList.toggle('is-next', current >= 0 && index === current + 1);
        if (element.matches('a')) element.tabIndex = index === current ? 0 : -1;
      });
      if (moveFocus && current >= 0) cards[current].element.focus({ preventScroll: true });
    }

    cards.forEach((card, index) => {
      // 0 — экран у камеры, 1 — на противоположной стене, меньше 0 — проходит мимо.
      const distance = index - camera.step;
      // На телефоне ближний экран остаётся плотным, пока не уйдёт за край.
      const opacity = clamp(Math.min((distance + 0.95) * 5, 1 - Math.max(0, distance) * 0.14, 3 - distance));
      const hidden = opacity === 0;
      if (card.element.hidden !== hidden) card.element.hidden = hidden;
      setVideoPlayback(card, running && !hidden);
      if (!opacity) return;

      const side = index % 2 === 0 ? -1 : 1;
      const { x, y, angle } = cardPosition(layout, distance, side);
      const z = -distance * (distance < 0 ? layout.exit : layout.depth);

      card.element.style.transform = `translate(-50%, -50%) translate3d(${x * unit}px, ${y * unit}px, ${z * unit}px) rotateY(${angle}deg)`;
      card.element.style.opacity = opacity;
      // На телефоне подпись уходящей карточки пересекает индикатор прокрутки.
      if (card.caption) card.caption.style.opacity = layout === mobile ? clamp((distance + 0.4) * 5) : 1;
    });

    const originX = look.x * 2.4 + sway * 2;
    const originY = layout.originY + look.y * 1.6;
    stage.style.perspectiveOrigin = `${50 + originX}% ${originY}%`;
    const vx = (frameCenterX + unit * layout.width * originX / 100) / sceneWidth;
    const vy = (frameCenterY + (originY / 100 - 0.5) * frameHeight - lift * unit * departure + stageTop) / sceneHeight;
    const centered = clamp(camera.step - lastStep);
    // Let the view settle into the native page only as it fills the viewport.
    const steer = centered * (1 - camera.progress ** 2 * (3 - 2 * camera.progress));
    view.x = vx + (0.5 - vx) * centered + look.x * 0.065 * steer;
    view.y = vy + (tunnelHorizon - vy) * centered + look.y * 0.048 * steer;
    view.eyeX = (0.21 * sway + look.x * 0.3) * (1 - centered) + look.x * 0.44 * steer;
    view.depth = camera.depth;
    tunnel?.draw(time, camera.step, view, corridorWidth, camera.progress > 0);
    flight.project(view);
    if (background && !canvas?.classList.contains('is-rendered')) {
      // Align the photo's vanishing point with the panel as the last card passes.
      const zoom = gsap.utils.interpolate(1.02 + camera.step * 0.045, photoZoom * tunnelEndDepth / view.depth, centered);
      background.style.transform = `translate(${(view.x - 0.5) * centered * 100}%, ${(view.y - 0.55) * centered * 100}%) scale(${zoom})`;
    }
  }

  function updatePlayback() {
    const active = inView && camera.visible && !document.hidden;
    if (active === running) return;
    running = active;
    tunnel?.setActive(active);
    if (active) gsap.ticker.add(render);
    else {
      gsap.ticker.remove(render);
      cards.forEach((card) => setVideoPlayback(card, false));
    }
  }

  function goToStep(step) {
    pageScroll.scrollTo(flight.scrollForStep(step));
  }

  // Keep vertical page scrolling native. A deliberate sideways swipe travels one bay.
  let touchStart;
  let swipeDirection = -1;
  let ignoreClickUntil = 0;
  function cancelTouch() {
    touchStart = null;
    resetLook();
  }
  journey.addEventListener('touchstart', event => {
    if (event.touches.length !== 1) return cancelTouch();
    const touch = event.touches[0];
    touchStart = { x: touch.clientX, y: touch.clientY, axis: null };
  }, { ...options, passive: true });
  journey.addEventListener('touchmove', event => {
    if (event.touches.length !== 1) return cancelTouch();
    if (!running || !touchStart) return;
    const dx = event.touches[0].clientX - touchStart.x;
    const dy = event.touches[0].clientY - touchStart.y;
    if (!touchStart.axis && Math.max(Math.abs(dx), Math.abs(dy)) >= 8) {
      touchStart.axis = Math.abs(dx) > Math.abs(dy) * 1.5 ? 'x' : 'y';
    }
    if (touchStart.axis === 'x' && !camera.inHero) {
      pointer.x = Math.max(-0.5, Math.min(0.5, dx / sceneWidth));
    }
  }, { ...options, passive: true });
  journey.addEventListener('touchcancel', cancelTouch, options);
  journey.addEventListener('touchend', event => {
    const start = touchStart;
    touchStart = null;
    if (!camera.inHero) resetLook();
    if (!running || !camera.inHero || !start || start.axis === 'y' || frontIndex < 0) return;
    const end = event.changedTouches[0];
    const dx = end.clientX - start.x;
    const dy = end.clientY - start.y;
    if (Math.abs(dx) < 38 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
    if (frontIndex === 0) swipeDirection = Math.sign(dx);
    const target = frontIndex + (Math.sign(dx) === swipeDirection ? 1 : -1);
    if (target < 0 || target > lastStep) return;
    ignoreClickUntil = performance.now() + 450;
    goToStep(target);
  }, { ...options, passive: true });

  stage.addEventListener('click', (event) => {
    if (performance.now() < ignoreClickUntil) { event.preventDefault(); return; }
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const card = event.target.closest('.hero__card');
    if (card?.classList.contains('is-next')) {
      event.preventDefault();
      goToStep(frontIndex + 1);
    } else if (card?.matches('a.is-front')) {
      event.preventDefault();
      pageScroll.scrollTo(card.hash);
    }
  }, options);

  stage.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    const target = frontIndex + (event.key === 'ArrowRight' ? 1 : -1);
    if (target < 0 || target > lastStep) return;
    event.preventDefault();
    goToStep(target);
  }, options);

  journey.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;
    pointer.x = event.clientX / sceneWidth - 0.5;
    pointer.y = event.clientY / sceneHeight - 0.5;
  }, { ...options, passive: true });
  function resetLook() {
    pointer.x = 0;
    pointer.y = 0;
  }
  journey.addEventListener('pointerleave', event => {
    if (event.pointerType === 'mouse') resetLook();
  }, options);
  window.addEventListener('blur', resetLook, options);

  document.addEventListener('visibilitychange', updatePlayback, options);
  render(0, 0);

  return () => {
    controls.abort();
    flight.destroy();
    observer.disconnect();
    gsap.ticker.remove(render);
    tunnel?.destroy();
    cards.forEach((card) => {
      setVideoPlayback(card, false);
      card.element.hidden = false;
      card.element.classList.remove('is-front', 'is-next');
      card.element.removeAttribute('tabindex');
      card.element.style.removeProperty('transform');
      card.element.style.removeProperty('opacity');
      card.caption?.style.removeProperty('opacity');
      card.element.style.removeProperty('z-index');
    });
    background?.style.removeProperty('transform');
    frame.style.removeProperty('--hero-departure');
    stage.style.removeProperty('perspective-origin');
    stage.style.removeProperty('translate');
    hero.classList.remove('has-hero-motion');
  };
}
