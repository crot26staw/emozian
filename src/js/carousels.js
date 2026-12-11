import { gsap } from 'gsap';
import { toRem } from './layout-units.js';

// One turn unit moves the next photograph to the front of the orbit.
const orbit = [-1, -2, 0, 2, 1];
const front = orbit.indexOf(0);
const wrap = gsap.utils.wrap(0, orbit.length);
const shortest = gsap.utils.wrap(-orbit.length / 2, orbit.length / 2);
const clamp = gsap.utils.clamp(-1, 1);

function readPose(slide) {
  const style = getComputedStyle(slide);
  return Object.fromEntries(['x', 'y', 'z', 'angle'].map(key =>
    [key, parseFloat(style.getPropertyValue(`--slide-${key}`))]));
}

// Catmull–Rom passes through the five art-directed poses with a continuous tangent.
function curve(a, b, c, d, t) {
  return b + 0.5 * t * ((c - a) + t * ((2 * a - 5 * b + 4 * c - d) + t * (3 * (b - c) + d - a)));
}

function initCarousel(carousel) {
  const stage = carousel.querySelector('.carousel__stage');
  const slides = orbit.map(pos => stage.querySelector(`[data-pos="${pos}"]`));
  const caption = carousel.querySelector('[data-carousel-caption]');
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const mobile = window.matchMedia('(width < 900px)');
  const motion = { turn: 0 };
  let poses, animation, gesture, litPlate;
  let destination = 0;

  function measure() {
    poses = orbit.map(pos => readPose(stage.querySelector(`[data-pos="${pos}"]`)));
  }

  function paintOrbit() {
    slides.forEach((slide, i) => {
      const slot = wrap(i - motion.turn);
      const n = Math.floor(slot);
      const t = slot - n;
      const a = poses[wrap(n - 1)], b = poses[n], c = poses[wrap(n + 1)], d = poses[wrap(n + 2)];
      const x = curve(a.x, b.x, c.x, d.x, t);
      const y = curve(a.y, b.y, c.y, d.y, t);
      const z = curve(a.z, b.z, c.z, d.z, t);
      const angle = b.angle + gsap.utils.wrap(-180, 180, c.angle - b.angle) * t;
      slide.style.transform = `translate3d(${toRem(x)}, ${toRem(y)}, ${toRem(z)}) rotateY(${angle}deg)`;
      slide.style.zIndex = Math.round(z + 1500);
      slide.style.setProperty('--face-turn', Math.cos(angle * Math.PI / 180) < 0 ? '180deg' : '0deg');
    });
  }

  function settle() {
    destination = motion.turn = wrap(destination);
    animation = null;
    slides.forEach((slide, i) => {
      const pos = orbit[wrap(i - destination)];
      slide.dataset.pos = pos;
      slide.style.removeProperty('transform');
      slide.style.removeProperty('z-index');
      slide.style.removeProperty('--face-turn');
      if (pos === 0) {
        slide.removeAttribute('aria-hidden');
        if (caption.textContent !== slide.dataset.caption) caption.textContent = slide.dataset.caption;
      } else {
        slide.setAttribute('aria-hidden', 'true');
      }
    });
  }

  function light(slide, event) {
    const plate = slide?.querySelector('.carousel__plate');
    if (litPlate && litPlate !== plate) {
      for (const key of ['--tilt-x', '--tilt-y', '--lift', '--light-x', '--light-y', '--gloss']) {
        litPlate.style.removeProperty(key);
      }
    }
    litPlate = plate;
    if (!plate || reduced.matches) return;
    const rect = slide.getBoundingClientRect();
    const x = clamp(2 * (event.clientX - rect.left) / Math.max(1, rect.width) - 1);
    const y = clamp(2 * (event.clientY - rect.top) / Math.max(1, rect.height) - 1);
    plate.style.setProperty('--tilt-x', `${-y * 8}deg`);
    plate.style.setProperty('--tilt-y', `${x * 12}deg`);
    plate.style.setProperty('--lift', toRem(slide.dataset.pos === '0' ? 18 : 10));
    plate.style.setProperty('--light-x', `${50 - x * 40}%`);
    plate.style.setProperty('--light-y', `${50 - y * 40}%`);
    plate.style.setProperty('--gloss', 0.85);
  }

  function goTo(turn) {
    light(null);
    animation?.kill();
    destination = turn;
    const distance = Math.abs(turn - motion.turn);
    if (reduced.matches || distance < 0.001) {
      settle();
      return;
    }
    animation = gsap.to(motion, {
      turn, duration: Math.min(0.82, 0.22 + 0.36 * distance), ease: 'power2.out',
      onUpdate: paintOrbit, onComplete: settle,
    });
  }

  function step(direction) {
    const interruptedDrag = endGesture()?.dragging;
    goTo((interruptedDrag ? Math.round(motion.turn) : destination) + direction);
  }

  function endGesture() {
    const previous = gesture;
    gesture = null;
    stage.classList.remove('is-dragging');
    if (previous && stage.hasPointerCapture(previous.id)) stage.releasePointerCapture(previous.id);
    return previous;
  }

  function cancelGesture() {
    if (endGesture()?.dragging) goTo(Math.round(motion.turn));
    light(null);
  }

  carousel.querySelector('[data-carousel-prev]').addEventListener('click', () => step(-1));
  carousel.querySelector('[data-carousel-next]').addEventListener('click', () => step(1));
  carousel.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    step(event.key === 'ArrowRight' ? 1 : -1);
  });

  stage.addEventListener('dragstart', event => event.preventDefault());
  stage.addEventListener('pointerdown', event => {
    if (!event.isPrimary || event.button !== 0 || gesture) return;
    const slide = event.target.closest('.carousel__slide');
    gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, slide,
      stride: stage.getBoundingClientRect().width * 0.30, dragging: false };
    stage.setPointerCapture(event.pointerId);
    if (!animation) light(slide, event);
  });
  stage.addEventListener('pointermove', event => {
    if (!gesture) {
      if (!animation && event.isPrimary && event.pointerType !== 'touch') light(event.target.closest('.carousel__slide'), event);
      return;
    }
    if (gesture.id !== event.pointerId) return;
    const dx = event.clientX - gesture.x;
    const dy = event.clientY - gesture.y;
    if (!gesture.dragging) {
      if (Math.abs(dx) < 7 || Math.abs(dx) < Math.abs(dy) * 1.2) return;
      animation?.kill();
      animation = null;
      gesture.start = motion.turn;
      gesture.dragging = true;
      stage.classList.add('is-dragging');
      light(null);
    }
    if (!reduced.matches) {
      motion.turn = gesture.start - dx / gesture.stride;
      paintOrbit();
    }
  });
  stage.addEventListener('pointerup', event => {
    if (gesture?.id !== event.pointerId) return;
    const { dragging, start, x, y, stride, slide } = endGesture();
    const dx = event.clientX - x, dy = event.clientY - y;
    if (dragging) {
      const origin = Math.round(start);
      let target = Math.round(start - dx / stride);
      if (target === origin && Math.abs(dx) >= 32) target = origin - Math.sign(dx);
      goTo(target);
    } else if (slide && Math.hypot(dx, dy) < 10) {
      const order = slides.indexOf(slide) - front;
      goTo(Math.round(motion.turn + shortest(order - motion.turn)));
    } else {
      light(null);
    }
  });
  stage.addEventListener('pointerleave', () => { if (!gesture) light(null); });
  stage.addEventListener('pointercancel', cancelGesture);
  stage.addEventListener('lostpointercapture', event => {
    if (gesture?.id === event.pointerId) cancelGesture();
  });

  mobile.addEventListener('change', () => {
    cancelGesture();
    measure();
    if (animation) paintOrbit();
  });
  reduced.addEventListener('change', () => {
    cancelGesture();
    if (reduced.matches) {
      animation?.kill();
      settle();
    }
  });
  measure();
}

export function initCarousels() {
  document.querySelectorAll('[data-carousel]').forEach(initCarousel);
}
