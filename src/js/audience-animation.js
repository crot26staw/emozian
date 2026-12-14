import { gsap } from 'gsap';
import { toCssPixels, toRem } from './layout-units.js';

export function initAudienceAnimations() {
  const tracks = document.querySelectorAll('.audience__intro-track');
  for (const track of tracks) {
    track.classList.add('has-audience-motion');
    animateIntro(track);
  }
  return () => tracks.forEach(track => track.classList.remove('has-audience-motion'));
}

function animateIntro(track) {
  const intro = track.querySelector('.audience__intro');
  const heading = intro.querySelector('.section-head');
  const accent = heading.querySelector('.section-head__pre, .section-head__sub');
  const body = intro.querySelector('.audience__body');
  const media = intro.querySelector('.audience__media');
  const points = intro.querySelectorAll('.points__item');
  const column = body.classList.contains('audience__body--reverse') ? 1 : 0;
  // Both portraits start in the center and expand into their own grid column.
  const centerMedia = width => () => (body.clientWidth - toCssPixels(width)) / 2 - media.offsetLeft;

  const portrait = { width: toRem(152), height: toRem(208), x: centerMedia(152), y: toRem(206) };
  const tall = { width: toRem(300), height: toRem(455), x: centerMedia(300), y: 0 };
  const wide = { width: () => getComputedStyle(body).gridTemplateColumns.split(' ')[column], x: 0 };

  const timeline = gsap.timeline({
    scrollTrigger: {
      trigger: track,
      start: () => `top ${getComputedStyle(intro).top}`,
      end: () => `+=${getComputedStyle(track, '::after').height}`,
      scrub: 0.3,
      invalidateOnRefresh: true,
    },
  });

  timeline
    .fromTo([heading, media], { opacity: 0.8 }, { opacity: 1, duration: 0.19, ease: 'power1.out' }, 0)
    .fromTo(heading, { y: toRem(158) }, { y: toRem(36), duration: 0.38, ease: 'power1.inOut' }, 0.19)
    .fromTo(accent, { scale: 1.65 }, { scale: 1.14, duration: 0.38, ease: 'power1.inOut' }, 0.19)
    .fromTo(media, portrait, { ...tall, duration: 0.38, ease: 'power1.inOut' }, 0.19)
    .to(heading, { y: 0, duration: 0.22, ease: 'power1.inOut' }, 0.57)
    .to(accent, { scale: 1, duration: 0.22, ease: 'power1.inOut' }, 0.57)
    .to(media, { ...wide, duration: 0.23, ease: 'power1.inOut' }, 0.57)
    .set(points, { opacity: 0, y: toRem(48), rotation: 3, transformOrigin: 'left center', immediateRender: true }, 0)
    .to(points, {
      opacity: 1, y: 0, rotation: 0, duration: 0.17, stagger: 0.065, ease: 'power2.out',
    }, 0.71);
}
