import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createHeroTunnel } from './hero-tunnel.js';
import { bayLength, ceilingLevel, floorLevel, focalLength, tunnelHalfWidth, tunnelHorizon } from './tunnel-arrival.js';

// Distance along the view ray to the fixed back wall when the service section enters.
const startDepth = 30 + bayLength / focalLength;

export function initPageTunnel() {
  const region = document.querySelector('.page-tunnel');
  if (!region) return;
  const scene = region.querySelector('.page-tunnel__scene');
  const canvas = scene.querySelector('canvas');
  const wall = scene.querySelector('.page-tunnel__wall');
  const view = { x: 0.5, y: tunnelHorizon, eyeX: 0, depth: startDepth };
  let tunnel, width, height, corridorWidth, step = 0;
  let progress = 0, visible = false, contextLost = false;

  function projectWall() {
    const rendered = tunnel && !contextLost;
    const horizon = rendered ? tunnelHorizon : 0.55;
    // The fallback photograph has a 170 × 88 px opening at its vanishing point.
    const photoScale = Math.max(width / 1920, height / 1080);
    const halfWidth = rendered ? corridorWidth * height / startDepth : 85 * photoScale;
    const above = rendered ? ceilingLevel * height / startDepth : 49 * photoScale;
    const below = rendered ? -floorLevel * height / startDepth : 39 * photoScale;
    const top = height * horizon;
    const bottom = height - top;
    const cover = Math.max(width / (2 * halfWidth), top / above, bottom / below);
    const eased = progress * (2 - progress);
    const zoom = cover ** eased;
    view.depth = startDepth / zoom;
    step = (startDepth - view.depth) * focalLength / bayLength;

    const inset = (extent, span) => Math.max(0, extent - span * zoom) + 'px';
    wall.style.setProperty('--wall-clip', progress === 1 ? 'inset(0)' :
      `inset(${inset(top, above)} ${inset(width / 2, halfWidth)} ${inset(bottom, below)})`);
    const textureScale = zoom * Math.max(2 * halfWidth / width, above / top, below / bottom);
    wall.style.setProperty('--wall-texture-scale', Math.min(1, textureScale));
    wall.style.setProperty('--wall-horizon', horizon * 100 + '%');
    if (!rendered) scene.style.setProperty('--tunnel-photo-scale', zoom);
  }

  function draw(time) {
    tunnel.draw(time, step, view, corridorWidth, false);
  }

  function sync() {
    const active = visible && !document.hidden;
    if (active && tunnel === undefined) {
      tunnel = createHeroTunnel(canvas, region);
      tunnel?.resize(width, height);
    }
    projectWall();
    tunnel?.setActive(active && !contextLost);
    if (active && tunnel && !contextLost) gsap.ticker.add(draw);
    else gsap.ticker.remove(draw);
  }

  function update(trigger) {
    progress = trigger.progress;
    if (visible !== trigger.isActive) {
      visible = trigger.isActive;
      sync();
    } else {
      projectWall();
    }
  }

  function measure(trigger) {
    width = Math.max(1, scene.clientWidth);
    height = Math.max(1, scene.clientHeight);
    corridorWidth = tunnelHalfWidth();
    update(trigger);
  }

  const route = ScrollTrigger.create({
    trigger: region, start: 'top bottom', endTrigger: region.querySelector('#rent'),
    end: () => {
      const bayScrollShare = Number(getComputedStyle(region).getPropertyValue('--tunnel-step-share'));
      return `top bottom-=${bayScrollShare * 100}%`;
    },
    onUpdate: update, onRefresh: measure,
  });
  measure(route);
  function onContext(event) {
    contextLost = event.type === 'webglcontextlost';
    sync();
  }
  const size = new ResizeObserver(() => measure(route));
  size.observe(scene);
  canvas.addEventListener('webglcontextlost', onContext);
  canvas.addEventListener('webglcontextrestored', onContext);
  document.addEventListener('visibilitychange', sync);
  return () => {
    document.removeEventListener('visibilitychange', sync);
    canvas.removeEventListener('webglcontextlost', onContext);
    canvas.removeEventListener('webglcontextrestored', onContext);
    size.disconnect();
    route.kill();
    gsap.ticker.remove(draw);
    tunnel?.destroy();
    scene.style.removeProperty('--tunnel-photo-scale');
    for (const prop of ['--wall-clip', '--wall-texture-scale', '--wall-horizon']) wall.style.removeProperty(prop);
  };
}
