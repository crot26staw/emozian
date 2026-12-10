// The field stores sideways displacement, cleared smoke and smoke gathered at the edges.
export function createSmokeWake(canvas, surface) {
  const events = new AbortController();
  const options = { passive: true, signal: events.signal };
  const strokes = [];
  let active = false, previous = null;
  let width = 0, height = 0, aspect, radius;
  let field, pixels, context, texture, allocate = true;
  let lastFrame = 0, fadeUntil = 0;

  function resize(w, h) {
    if (!w || !h) return;
    const nextAspect = w / h;
    const nextRadius = Math.max(28, Math.min(80, h * 0.065)) / h;
    if (aspect === nextAspect && radius === nextRadius) return;
    aspect = nextAspect;
    radius = nextRadius;
    width = Math.max(12, Math.round(144 * Math.min(aspect, 1)));
    height = Math.max(12, Math.round(144 * Math.min(1 / aspect, 1)));
    field = new Float32Array(width * height * 4);
    pixels = new Uint8Array(field.length);
    reset();
  }

  function lift() { previous = null; }

  function reset() {
    lift();
    strokes.length = 0;
    field?.fill(0);
    fadeUntil = 0;
    allocate = true;
  }

  function move(event) {
    if (!active || !texture || event.pointerType === 'touch' || !event.isPrimary) return;
    const bounds = canvas.getBoundingClientRect();
    if (!bounds.height) { lift(); return; }
    const x = (event.clientX - bounds.left) / bounds.height;
    const y = (bounds.bottom - event.clientY) / bounds.height;
    if (x < 0 || x > aspect || y < 0 || y > 1) { lift(); return; }
    if (previous) {
      const dx = (event.clientX - previous.x) / bounds.height;
      const dy = (previous.y - event.clientY) / bounds.height;
      if (dx || dy) strokes.push({ x: x - dx, y: y - dy, dx, dy });
    }
    previous = { x: event.clientX, y: event.clientY };
  }

  function sweep({ x, y, dx, dy }) {
    const length = Math.hypot(dx, dy);
    const tx = dx / length, ty = dy / length;
    const reach = 2.4 * radius;
    const cols = width / aspect;
    const col0 = Math.max(0, Math.floor((Math.min(x, x + dx) - reach) * cols));
    const col1 = Math.min(width, Math.ceil((Math.max(x, x + dx) + reach) * cols));
    const row0 = Math.max(0, Math.floor((Math.min(y, y + dy) - reach) * height));
    const row1 = Math.min(height, Math.ceil((Math.max(y, y + dy) + reach) * height));
    const strength = 1 - Math.exp(-3.5 * length / radius);

    for (let row = row0; row < row1; row++) {
      const ry = (row + 0.5) / height - y;
      for (let col = col0; col < col1; col++) {
        const rx = (col + 0.5) / cols - x;
        // Distance to the swept segment keeps even a fast swipe continuous.
        const along = Math.max(0, Math.min(length, rx * tx + ry * ty));
        const distance = Math.hypot(rx - along * tx, ry - along * ty) / radius;
        if (distance > 2.4) continue;
        const side = (-ty * rx + tx * ry) / radius;
        const core = Math.exp(-1.6 * distance ** 4);
        const bank = Math.exp(-5.5 * (distance - 1.12) ** 2) * Math.min(1, Math.abs(side));
        const push = radius * 1.4 * Math.max(-1, Math.min(1, side));
        const follow = strength * Math.exp(-0.65 * distance * distance);
        const i = (row * width + col) * 4;
        field[i] += (-ty * push - field[i]) * follow;
        field[i + 1] += (tx * push - field[i + 1]) * follow;
        field[i + 2] += (1 - field[i + 2]) * core * strength;
        field[i + 3] += (1 - field[i + 3]) * bank * strength;
      }
    }
  }

  function bind(gl) {
    if (!texture) {
      context = gl;
      texture = gl.createTexture();
      gl.bindTexture(gl.TEXTURE_2D, texture);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
      allocate = true;
    }
    if (!allocate && !fadeUntil && !strokes.length) return;
    const now = performance.now() / 1000;
    if (fadeUntil && now < fadeUntil) {
      const fade = Math.exp(-(now - lastFrame) / 0.95);
      for (let i = 0; i < field.length; i++) field[i] *= fade;
    } else if (fadeUntil) {
      field.fill(0);
      fadeUntil = 0;
    }
    if (strokes.length) {
      for (const stroke of strokes) sweep(stroke);
      strokes.length = 0;
      fadeUntil = now + 6;
    }
    lastFrame = now;
    for (let i = 0; i < field.length; i += 4) {
      pixels[i] = Math.round(128 + 1024 * Math.max(-0.12, Math.min(0.12, field[i])));
      pixels[i + 1] = Math.round(128 + 1024 * Math.max(-0.12, Math.min(0.12, field[i + 1])));
      pixels[i + 2] = Math.round(255 * field[i + 2]);
      pixels[i + 3] = Math.round(255 * field[i + 3] * (1 - field[i + 2]));
    }
    if (allocate) {
      gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, width, height, 0, gl.RGBA, gl.UNSIGNED_BYTE, pixels);
      allocate = false;
    } else {
      gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, width, height, gl.RGBA, gl.UNSIGNED_BYTE, pixels);
    }
  }

  resize(canvas.clientWidth || 1, canvas.clientHeight || 1);
  surface.addEventListener('pointermove', move, options);
  surface.addEventListener('pointerleave', lift, options);
  surface.addEventListener('pointercancel', lift, options);
  window.addEventListener('blur', lift, options);
  canvas.addEventListener('webglcontextlost', () => {
    texture = null;
    reset();
  }, options);

  return {
    resize, bind,
    setActive(value) {
      if (active && !value) reset();
      active = value;
    },
    destroy() {
      events.abort();
      if (texture) context.deleteTexture(texture);
    },
  };
}
