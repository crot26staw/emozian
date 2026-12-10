uniform float scrollDepth;
uniform sampler2D smokeMap;
uniform float imageAspect;

void main() {
  vec2 uv = gl_FragCoord.xy / resolution;
  vec3 trail = sampleWake(uv);
  float aspect = resolution.x / resolution.y;
  vec2 cover = min(vec2(aspect / imageAspect, imageAspect / aspect), vec2(1.0));
  vec2 photoUV = mix(vec2(0.32, 0.5), vec2(uv.x, 1.0 - uv.y), cover);
  vec2 texelSpan = cover / vec2(aspect, 1.0);
  vec2 p = (uv - 0.5) * vec2(aspect, 1.0);
  p.y -= scrollDepth * 0.11;
  vec2 eddy = vec2(noise(p * 3.1 + vec2(0.0, -clock * 0.08)),
                   noise(p * 2.6 + vec2(clock * 0.06, 7.4))) - 0.5;
  vec2 wind = (vec2(0.08, -0.12) + eddy * 0.22) * texelSpan;
  // Reserve a margin for moving wisps so the edge of the photograph stays outside the frame.
  photoUV = 0.5 + (photoUV - 0.5) * 0.84;
  photoUV -= vec2(trail.x, -trail.y) * texelSpan;

  // Carry two overlapping exposures with the wind. Each restarts only when fully faded.
  float phase = fract(clock * 0.105);
  float blend = smoothstep(0.0, 0.5, min(phase, 1.0 - phase));
  vec3 first = texture2D(smokeMap, photoUV - wind * (phase - 0.5)).rgb;
  vec3 second = texture2D(smokeMap, photoUV - wind * (fract(phase + 0.5) - 0.5)).rgb;
  vec3 nearSmoke = mix(second, first, blend);
  vec2 farUV = vec2(0.93, 0.08) + vec2(-0.78, 0.78) * photoUV + eddy * 0.025;
  vec3 farSmoke = texture2D(smokeMap, farUV).rgb;
  vec3 navy = vec3(7.0, 27.0, 59.0) / 255.0;
  float density = 0.78 + 0.30 * noise(p * 3.7 + vec2(-clock * 0.09, 2.0));
  vec3 smoke = (farSmoke - navy) * 0.20 + (nearSmoke - navy) * density;
  vec3 color = navy + smoke * trail.z;
  color += (hash(gl_FragCoord.xy) - 0.5) / 255.0;
  gl_FragColor = vec4(color, 1.0);
}
