import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createHeroTunnel } from './hero-tunnel.js';
import { tunnelEndDepth, tunnelHalfWidth, tunnelHorizon } from './tunnel-arrival.js';

export function initPageTunnel() {
  const region = document.querySelector('.page-tunnel');
  if (!region) return;
  const scene = region.querySelector('.page-tunnel__scene');
  const canvas = scene.querySelector('canvas');
  const view = { x: 0.5, y: tunnelHorizon, eyeX: 0, depth: tunnelEndDepth };
  let tunnel, corridorWidth, stepLength = 1, step = 0, visible = false;

  function draw(time) {
    tunnel.draw(time, step, view, corridorWidth, false);
  }

  function sync() {
    const active = visible && !document.hidden;
    if (active && tunnel === undefined) {
      tunnel = createHeroTunnel(canvas, region);
      tunnel?.resize(canvas.clientWidth, canvas.clientHeight);
    }
    tunnel?.setActive(active);
    if (active && tunnel) gsap.ticker.add(draw);
    else gsap.ticker.remove(draw);
  }

  function update(trigger) {
    step = Math.max(0, trigger.scroll() - trigger.start) / stepLength;
    if (!canvas.classList.contains('is-rendered')) {
      scene.style.setProperty('--tunnel-photo-scale', 1 + step * 0.045);
    }
    if (visible !== trigger.isActive) {
      visible = trigger.isActive;
      sync();
    }
  }

  function measure(trigger) {
    const stepShare = Number(getComputedStyle(scene).getPropertyValue('--tunnel-step-share'));
    stepLength = Math.max(1, scene.offsetHeight * stepShare);
    corridorWidth = tunnelHalfWidth();
    update(trigger);
  }

  const route = ScrollTrigger.create({
    trigger: region, start: 'top bottom', end: 'bottom top',
    onUpdate: update, onRefresh: measure,
  });
  measure(route);
  document.addEventListener('visibilitychange', sync);
  return () => {
    document.removeEventListener('visibilitychange', sync);
    route.kill();
    gsap.ticker.remove(draw);
    tunnel?.destroy();
    scene.style.removeProperty('--tunnel-photo-scale');
  };
}
