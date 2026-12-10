uniform vec2 vanishingPoint;
uniform float cameraZ;
uniform float endDepth;
uniform float corridorWidth;
uniform float cameraX;

const float floorY = FLOOR_Y;
const float roofY = ROOF_Y;
const float bay = BAY;
const vec3 ice = vec3(0.13, 0.37, 0.61);
const vec3 vapor = vec3(0.30, 0.43, 0.58);

float cloud(vec2 p) {
  const mat2 turn = mat2(1.75, 1.0, -1.0, 1.75);
  float value = noise(p) * 0.53;
  p = turn * p + 19.7;
  value += noise(p) * 0.31;
  return value + noise(turn * p + 3.8) * 0.16;
}

// A wide grazing reflection, with the opposite wall and floor in perspective.
vec3 glassReflection(vec3 p, vec3 ray) {
  vec3 r = vec3(-ray.x, ray.y, ray.z);
  float across = 2.0 * corridorWidth / max(abs(r.x), 0.0001);
  float plane = (r.y > 0.0 ? roofY - p.y : p.y - floorY) / max(abs(r.y), 0.0001);
  vec3 q = p + r * min(across, plane);
  float height = q.y - floorY;
  float grazing = across < plane ? exp(-2.8 * abs(height - 0.26)) :
      exp(-1.9 * abs(corridorWidth - abs(q.x))) * (r.y > 0.0 ? 0.23 : 0.75);
  return ice * grazing * (0.50 + 0.13 * cos(q.z * 6.2832 / bay));
}

vec3 corridor(vec2 screen, vec3 eye, vec3 ray) {
  float wallDepth = (corridorWidth - sign(ray.x) * eye.x) / max(abs(ray.x), 0.0001);
  float horizontalDepth = (ray.y > 0.0 ? roofY : -floorY) / max(abs(ray.y), 0.0001);
  float hit = min(min(wallDepth, horizontalDepth), endDepth);
  vec3 p = eye + hit * ray;
  float aa = max(0.005, hit / resolution.y);
  float crossRib = mod(p.z + bay * 0.5, bay) - bay * 0.5;
  float rib = abs(crossRib);
  float seam = exp(-rib / max(0.021, aa)) / (1.0 + aa * 7.0);
  float edge = max(0.0, corridorWidth - abs(p.x));
  vec3 distanceColor = vec3(0.027, 0.104, 0.222);
  vec3 color = distanceColor;
  if (hit < endDepth && wallDepth < horizontalDepth) {
    float height = p.y - floorY;
    float fresnel = pow(1.0 - abs(normalize(ray).x), 2.0);
    float veil = noise(vec2(p.z * 0.36, height * 0.68) + 2.5);
    color = vec3(0.029, 0.153, 0.333) + vec3(0.024, 0.067, 0.092) * veil;
    color += vec3(0.015, 0.060, 0.095) * smoothstep(0.0, 2.5, height);
    color += glassReflection(p, ray) * (0.16 + 0.22 * fresnel);
    color += ice * exp(-abs(height - 0.22) * 4.5) * (0.08 + 0.03 * cos(crossRib * 1.309));
    color *= 1.0 - 0.13 * seam;
  } else if (hit < endDepth && ray.y > 0.0) {
    color = vec3(0.021, 0.067, 0.161) + vec3(0.012, 0.046, 0.085) * exp(-0.45 * edge);
    color += vec3(0.014, 0.086, 0.143) * (1.0 - exp(-0.12 * hit));
    color *= 1.0 - 0.08 * seam;
  } else if (hit < endDepth) {
    float brush = noise(vec2(p.x * 9.0, p.z * 1.4));
    color = vec3(0.023, 0.052, 0.116) + vec3(0.009, 0.015, 0.021) * brush;
    color += ice * exp(-edge * 2.9) * (0.13 + 0.035 * cos(crossRib * 1.309));
    color += vec3(0.023, 0.044, 0.072) * seam;
  }
  color = mix(color, distanceColor, 1.0 - exp(-hit * ray.z * 0.039));

  // Denser pockets of floor smoke swell and lift as they drift.
  vec3 trail = sampleWake(gl_FragCoord.xy / resolution);
  float fog = 0.0;
  for (int layer = 0; layer < 5; layer++) {
    float along = (float(layer) + 0.55) * min(hit, 25.0) / 5.0;
    vec3 air = eye + ray * along;
    air.xy -= trail.xy * along;
    float driftZ = air.z - clock * 0.27;
    vec2 flow = vec2(air.x * 0.86 + driftZ * 0.14, air.y * 1.45 + driftZ * 0.54);
    float curl = noise(flow * 1.35 + vec2(4.0, clock * 0.04));
    float roll = 5.0 * curl + driftZ * 0.18;
    float wisp = cloud(flow * 1.83 + vec2(cos(roll), sin(roll)) * 0.85);
    float density = smoothstep(0.33, 0.76, wisp);
    float bankY = floorY + 0.42 + 0.23 * sin(driftZ * 0.85 + air.x)
                + 0.53 * (curl - 0.5) + 0.22 * density;
    float thickness = mix(0.21, 0.42, density);
    fog += density * exp(-abs(air.y - bankY) / thickness);
  }
  color = mix(color, vapor, 1.0 - exp(-0.24 * fog * trail.z));
  return color * (1.0 - 0.16 * dot(screen, screen));
}

void main() {
  vec2 screen = gl_FragCoord.xy / resolution - vanishingPoint;
  vec3 ray = vec3(screen.x * resolution.x / resolution.y, screen.y, FOCAL);
  vec3 color = corridor(screen, vec3(cameraX, 0.0, cameraZ), ray);
  color += (hash(gl_FragCoord.xy) - 0.5) / 255.0;
  gl_FragColor = vec4(color, 1.0);
}
