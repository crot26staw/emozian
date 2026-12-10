export const bayLength = 4.8;
export const focalLength = 0.86;
export const eyeStart = 0.7;
export const tunnelEndDepth = 66;
export const photoZoom = 1.25;
export const tunnelHorizon = 0.48;
export const floorLevel = -1.55;
export const ceilingLevel = 2.45;
export const tunnelHalfWidth = () => window.matchMedia('(width < 900px)').matches ? 1.65 : 3.25;

export function createTunnelArrival(scene, sheet) {
  const chapter = sheet.parentElement;
  const canvas = scene.querySelector('.hero__tunnel');
  let width, height, header, halfOpening, aboveHorizon, belowHorizon, startScale, usingWebGL;

  function measure(viewportWidth, viewportHeight, headerBottom) {
    width = viewportWidth;
    height = viewportHeight;
    header = headerBottom;
    usingWebGL = canvas?.classList.contains('is-rendered');
    if (usingWebGL) {
      const projection = height / tunnelEndDepth;
      halfOpening = tunnelHalfWidth() * projection;
      aboveHorizon = ceilingLevel * projection;
      belowHorizon = -floorLevel * projection;
    } else {
      // Opening in the 1920 × 1080 fallback photograph, relative to its vanishing point.
      const projection = Math.max(width / 1920, height / 1080) * photoZoom;
      halfOpening = 85 * projection;
      aboveHorizon = 49 * projection;
      belowHorizon = 39 * projection;
    }
    const horizon = height * tunnelHorizon;
    startScale = Math.min(2 * halfOpening / width, aboveHorizon / Math.max(1, horizon - header),
      belowHorizon / (height - horizon));
  }

  function clear() {
    if (!sheet.classList.contains('is-entering')) return;
    scene.classList.remove('at-arrival');
    sheet.classList.remove('is-entering');
    for (const key of ['--entry-scale', '--entry-x', '--entry-y', '--entry-height', '--entry-opacity',
      '--panel-left', '--panel-right', '--panel-top', '--panel-height']) chapter.style.removeProperty(key);
  }

  function update(progress, sheetTop, view, depthAtArrival) {
    if ((progress === 0 && sheetTop >= height) || progress === 1) {
      clear();
      return;
    }
    if (height !== window.innerHeight || usingWebGL !== canvas?.classList.contains('is-rendered')) {
      measure(scene.clientWidth, window.innerHeight, header);
    }

    // Expand a single cross-section about the vanishing point. Each corner stays
    // on its wall/floor or wall/ceiling intersection throughout the approach.
    const blend = progress * progress * (3 - 2 * progress);
    // Move the panel in tunnel space, then project it from the moving camera.
    const nearDepth = startScale * tunnelEndDepth;
    const farScaleAtArrival = nearDepth / depthAtArrival;
    const scaleAtArrival = farScaleAtArrival + (1 - farScaleAtArrival) * blend;
    const panelDepth = nearDepth / scaleAtArrival + (view.depth - depthAtArrival);
    const scale = nearDepth / panelDepth;
    const zoom = scale / startScale;
    const horizon = height * view.y;
    const parallax = usingWebGL ? view.eyeX * height / tunnelEndDepth * zoom : 0;
    const center = width * view.x - parallax;
    const top = horizon + (header - height * tunnelHorizon) * scale;
    const style = chapter.style;
    style.setProperty('--panel-left', Math.max(0, center - halfOpening * zoom) + 'px');
    style.setProperty('--panel-right', Math.max(0, width - center - halfOpening * zoom) + 'px');
    style.setProperty('--panel-top', (horizon - aboveHorizon * zoom - sheetTop) + 'px');
    style.setProperty('--panel-height', ((aboveHorizon + belowHorizon) * zoom) + 'px');
    style.setProperty('--entry-opacity', blend);
    style.setProperty('--entry-x', (center - width / 2) + 'px');
    style.setProperty('--entry-y', (top - sheetTop) + 'px');
    style.setProperty('--entry-height', (height - header) + 'px');
    style.setProperty('--entry-scale', scale);
    scene.classList.add('at-arrival');
    sheet.classList.add('is-entering');
  }

  return { measure, update, clear };
}
