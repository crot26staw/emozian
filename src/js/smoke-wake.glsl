precision highp float;

uniform vec2 resolution;
uniform float clock;
uniform sampler2D wake;

float hash(vec2 p) {
  vec3 v = fract(vec3(p.xyx) * 0.1031);
  v += dot(v, v.yzx + 33.33);
  return fract((v.x + v.y) * v.z);
}

float noise(vec2 p) {
  vec2 i = floor(p), f = fract(p);
  f = f * f * (3.0 - 2.0 * f);
  return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x),
             mix(hash(i + vec2(0, 1)), hash(i + 1.0), f.x), f.y);
}

// Return lateral displacement in viewport heights and the local smoke density multiplier.
vec3 sampleWake(vec2 uv) {
  vec4 field = texture2D(wake, uv);
  float disturbance = field.b + field.a;
  float edgeLight = 1.4;
  if (disturbance > 0.003) {
    // Uneven air currents break up the edges of the cut as smoke rolls back in.
    vec2 aspect = vec2(resolution.x / resolution.y, 1.0);
    vec2 p = uv * aspect * 19.0 + vec2(-0.15, 0.23) * clock;
    vec2 eddy = vec2(noise(p), noise(p * 1.23 + 13.7)) - 0.5;
    vec2 offset = eddy * (0.036 * smoothstep(0.003, 0.24, disturbance));
    field = texture2D(wake, uv + offset / aspect);
    edgeLight += eddy.y;
  }
  vec2 displacement = (field.rg * 255.0 - 128.0) / 1024.0;
  float density = 1.0 - 0.98 * smoothstep(0.02, 0.84, field.b) + edgeLight * field.a;
  return vec3(displacement, density);
}
