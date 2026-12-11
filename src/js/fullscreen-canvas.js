const vertexSource = `
  attribute vec2 position;
  void main() { gl_Position = vec4(position, 0.0, 1.0); }
`;

function createPass(gl, fragmentSource, names) {
  const program = gl.createProgram();
  for (const [type, source] of [[gl.VERTEX_SHADER, vertexSource], [gl.FRAGMENT_SHADER, fragmentSource]]) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    gl.attachShader(program, shader);
    gl.deleteShader(shader);
  }
  gl.linkProgram(program);
  if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
    gl.deleteProgram(program);
    return null;
  }
  gl.useProgram(program);
  const vertices = gl.createBuffer();
  gl.bindBuffer(gl.ARRAY_BUFFER, vertices);
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
  const position = gl.getAttribLocation(program, 'position');
  gl.enableVertexAttribArray(position);
  gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);
  const uniforms = Object.fromEntries(names.map(name => [name, gl.getUniformLocation(program, name)]));
  return { program, vertices, uniforms };
}

export function createFullscreenCanvas(canvas, fragmentSource, names, maxSize) {
  if (!canvas) return null;
  const gl = canvas.getContext('webgl', {
    alpha: false, antialias: false, depth: false, stencil: false, powerPreference: 'low-power',
  });
  if (!gl) return null;
  let pass = createPass(gl, fragmentSource, names);
  if (!pass) return null;
  const touch = window.matchMedia('(hover: none) and (pointer: coarse)').matches;
  const rasterLimit = touch ? Math.min(maxSize, 720) : maxSize;

  function resize(width, height) {
    // Soft light and smoke don't need the pixel density of the text and videos above them.
    const scale = Math.min(window.devicePixelRatio || 1, 1.2, rasterLimit / Math.max(width, height));
    const w = Math.max(1, Math.round(width * scale));
    const h = Math.max(1, Math.round(height * scale));
    if (canvas.width !== w || canvas.height !== h) {
      canvas.width = w;
      canvas.height = h;
    }
    gl.viewport(0, 0, w, h);
  }

  function draw(setUniforms) {
    if (!pass) return;
    gl.uniform2f(pass.uniforms.resolution, canvas.width, canvas.height);
    setUniforms(gl, pass.uniforms);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
    if (!canvas.classList.contains('is-rendered')) canvas.classList.add('is-rendered');
  }

  function lost(event) {
    event.preventDefault();
    pass = null;
    canvas.classList.remove('is-rendered');
  }
  function restored() {
    pass = createPass(gl, fragmentSource, names);
    resize(canvas.clientWidth, canvas.clientHeight);
  }
  canvas.addEventListener('webglcontextlost', lost);
  canvas.addEventListener('webglcontextrestored', restored);
  return {
    draw, resize,
    destroy() {
      canvas.removeEventListener('webglcontextlost', lost);
      canvas.removeEventListener('webglcontextrestored', restored);
      canvas.classList.remove('is-rendered');
      if (pass) {
        gl.deleteBuffer(pass.vertices);
        gl.deleteProgram(pass.program);
      }
    },
  };
}
