import { createFullscreenCanvas } from './fullscreen-canvas.js';
import { createSmokeWake } from './smoke-wake.js';
import wakeShader from './smoke-wake.glsl?raw';
import fragmentSource from './chapter-smoke.frag?raw';
import smokeUrl from '../img/stage-smoke.webp';

export function initChapterSmoke() {
  const cleanups = Array.from(document.querySelectorAll('.chapter-smoke canvas'), initSmokeCanvas);
  return () => cleanups.forEach(cleanup => cleanup());
}

function initSmokeCanvas(canvas) {
  const sheet = canvas.closest('.tunnel-sheet, .page-tunnel');
  const controls = new AbortController();
  const options = { passive: true, signal: controls.signal };
  const finePointer = window.matchMedia('(any-pointer: fine)');
  const wake = createSmokeWake(canvas, sheet);
  const photo = new Image();
  let smokeTexture;
  let canvasHeight = 1;
  let renderer, inView = false, frame = 0, lastDraw = 0, clock = 0;

  function resize() {
    canvasHeight = Math.max(1, canvas.clientHeight);
    renderer?.resize(canvas.clientWidth, canvasHeight);
    wake.resize(canvas.clientWidth, canvasHeight);
  }

  function bindSmoke(gl, u) {
    gl.activeTexture(gl.TEXTURE1);
    smokeTexture = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, smokeTexture);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, photo);
    gl.uniform1i(u.smokeMap, 1);
    gl.uniform1f(u.imageAspect, photo.naturalWidth / photo.naturalHeight);
    gl.activeTexture(gl.TEXTURE0);
  }

  function draw(now) {
    frame = requestAnimationFrame(draw);
    // Touch-only screens show ambient smoke; leave a small tolerance for vsync rounding.
    if (!finePointer.matches && now - lastDraw < 1000 / 30 - 1) return;
    const elapsed = lastDraw ? (now - lastDraw) / 1000 : 1 / 60;
    const dt = Math.min(elapsed, 0.05);
    lastDraw = now;
    clock += dt;
    renderer.draw((gl, u) => {
      if (!smokeTexture) bindSmoke(gl, u);
      wake.bind(gl);
      gl.uniform1f(u.clock, clock);
      gl.uniform1f(u.scrollDepth, window.scrollY / canvasHeight);
    });
  }

  function sync() {
    if (inView && !document.hidden && photo.complete && photo.naturalWidth) {
      if (!renderer) {
        renderer = createFullscreenCanvas(canvas, wakeShader + fragmentSource,
          ['resolution', 'clock', 'scrollDepth', 'smokeMap', 'imageAspect'], 960);
        if (!renderer) return;
        resize();
      }
      wake.setActive(true);
      if (!frame) frame = requestAnimationFrame(draw);
    } else {
      cancelAnimationFrame(frame);
      frame = 0;
      wake.setActive(false);
    }
  }

  const visibility = new IntersectionObserver(([entry]) => {
    inView = entry.isIntersecting;
    sync();
  });
  const size = new ResizeObserver(resize);
  visibility.observe(canvas);
  size.observe(canvas);
  canvas.addEventListener('webglcontextrestored', () => {
    smokeTexture = null;
  }, options);
  document.addEventListener('visibilitychange', sync, options);
  photo.addEventListener('load', sync, options);
  photo.src = smokeUrl;

  return () => {
    controls.abort();
    visibility.disconnect();
    size.disconnect();
    cancelAnimationFrame(frame);
    wake.destroy();
    if (smokeTexture) canvas.getContext('webgl').deleteTexture(smokeTexture);
    renderer?.destroy();
  };
}
