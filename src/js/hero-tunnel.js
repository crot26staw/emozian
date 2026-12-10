import fragmentSource from './hero-tunnel.frag?raw';
import { createFullscreenCanvas } from './fullscreen-canvas.js';
import { createSmokeWake } from './smoke-wake.js';
import wakeShader from './smoke-wake.glsl?raw';
import { bayLength, focalLength, eyeStart, floorLevel, ceilingLevel } from './tunnel-arrival.js';

export function createHeroTunnel(canvas, journey) {
  const geometry = `
    #define BAY ${bayLength}
    #define FOCAL ${focalLength}
    #define FLOOR_Y ${floorLevel}
    #define ROOF_Y ${ceilingLevel}
  `;
  const renderer = createFullscreenCanvas(canvas, geometry + wakeShader + fragmentSource,
    ['resolution', 'vanishingPoint', 'cameraZ', 'clock', 'corridorWidth', 'cameraX', 'endDepth'], 960);
  if (!renderer) return null;
  const wake = createSmokeWake(canvas, journey);
  let lastFrame = -1;
  let lastStep = -1;
  function resize(width, height) {
    renderer.resize(width, height);
    wake.resize(width, height);
    lastFrame = -1;
  }
  const size = new ResizeObserver(([entry]) => resize(entry.contentRect.width, entry.contentRect.height));
  size.observe(canvas);
  return {
    resize, setActive: wake.setActive,
    draw(time, step, view, width, enteringPanel) {
      // Ambient smoke can render at 30 fps. Match the panel on every arrival frame.
      if (!enteringPanel && step === lastStep && time - lastFrame < 1 / 30) return;
      lastFrame = time;
      lastStep = step;
      renderer.draw((gl, u) => {
        wake.bind(gl);
        gl.uniform2f(u.vanishingPoint, view.x, 1 - view.y);
        gl.uniform1f(u.cameraZ, eyeStart + step * bayLength);
        gl.uniform1f(u.clock, time);
        gl.uniform1f(u.corridorWidth, width);
        gl.uniform1f(u.cameraX, view.eyeX);
        gl.uniform1f(u.endDepth, view.depth);
      });
    },
    destroy() {
      size.disconnect();
      wake.destroy();
      renderer.destroy();
    },
  };
}
