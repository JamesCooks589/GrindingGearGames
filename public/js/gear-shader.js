define(function () {
  'use strict';

  var vertex = [
    'attribute vec2 position;',
    'void main() { gl_Position = vec4(position, 0.0, 1.0); }'
  ].join('\n');

  // The gears are a height map lit from the side, not 3D models. That keeps the
  // cost per pixel low enough for phones.
  function fragment(gearCount) {
    return `
precision highp float;

#define COUNT ${gearCount}

uniform vec2 uResolution;
uniform vec2 uOrigin;     // where the driver gear sits, in screen fractions
uniform float uScale;     // scene units per screen height
uniform vec2 uPointer;    // in scene units
uniform vec4 uGears[COUNT];  // x, y, radius, teeth
uniform vec2 uTurns[COUNT];  // angle, layer

const float TAU = 6.2831853;
const float PLATE = -0.5; // height of the wall behind everything

float hash(vec2 p) {
  p = fract(p * vec2(123.34, 456.21));
  p += dot(p, p + 45.32);
  return fract(p.x * p.y);
}

float noise(vec2 p) {
  vec2 i = floor(p), f = fract(p);
  f = f * f * (3.0 - 2.0 * f);
  return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x),
             mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
}

float fbm(vec2 p) {
  return noise(p) * 0.55 + noise(p * 2.1 + 7.0) * 0.3 + noise(p * 4.3 + 3.0) * 0.15;
}

// Distance to the edge of a gear: negative inside the metal.
float gearEdge(vec2 p, float radius, float teeth, float angle) {
  float r = length(p);
  if (r > radius + 0.06) return r - radius - 0.03;

  float a = atan(p.y, p.x) - angle;
  float wave = cos(a * teeth);
  // Teeth narrow towards the tip, like a real involute profile.
  float tooth = smoothstep(-0.42, 0.5, wave);
  float d = r - (radius - 0.024 + 0.044 * tooth);

  // Windows between the spokes.
  float rim = radius - 0.095 - radius * 0.05;
  float hub = radius * 0.3 + 0.02;
  if (rim - hub > 0.05) {
    float spokes = radius > 0.6 ? 6.0 : 5.0;
    float sector = TAU / spokes;
    float local = mod(a + sector * 0.5, sector) - sector * 0.5;
    float along = abs(r * sin(local)) - (0.022 + radius * 0.045);
    float window = min(min(r - hub, rim - r), along);
    d = max(d, window);
  }

  // Axle hole.
  return max(d, radius * 0.07 + 0.012 - r);
}

float gearHeight(vec2 p, vec4 gear, vec2 turn) {
  vec2 q = p - gear.xy;
  float d = gearEdge(q, gear.z, gear.w, turn.x);
  if (d > 0.0) return PLATE;

  float r = length(q);
  float h = -turn.y * 0.17 + 0.03 * smoothstep(0.0, 0.016, -d);
  h -= 0.012 * smoothstep(0.012, 0.006, abs(r - (gear.z - 0.075)));          // groove in the rim
  h += 0.035 * smoothstep(0.012, 0.0, r - (gear.z * 0.17 + 0.02));           // raised hub
  return h;
}

float heightAt(vec2 p) {
  float h = PLATE;
  for (int i = 0; i < COUNT; i++) h = max(h, gearHeight(p, uGears[i], uTurns[i]));
  return h;
}

// How much light reaches this point past the gears above it.
float shade(vec2 p, float h, vec2 toLight) {
  float lit = 1.0;
  for (int i = 0; i < COUNT; i++) {
    float gap = -uTurns[i].y * 0.17 + 0.03 - h;
    if (gap < 0.06) continue;
    vec2 q = p + toLight * gap * 0.5 - uGears[i].xy;
    float d = gearEdge(q, uGears[i].z, uGears[i].w, uTurns[i].x);
    lit = min(lit, smoothstep(-0.03 - gap * 0.08, 0.02 + gap * 0.12, d));
  }
  return lit;
}

void main() {
  vec2 screen = gl_FragCoord.xy / uResolution;
  vec2 p = (screen - uOrigin) * vec2(uResolution.x / uResolution.y, 1.0) * uScale;

  float e = 0.0022;
  float h = heightAt(p);
  vec3 normal = normalize(vec3(h - heightAt(p + vec2(e, 0)), h - heightAt(p + vec2(0, e)), e * 1.5));

  // Find the gear on top, so its wear turns with it.
  vec2 local = p;
  float r = 0.0;
  float metal = 0.0;
  float best = PLATE + 0.001;
  for (int i = 0; i < COUNT; i++) {
    float gh = gearHeight(p, uGears[i], uTurns[i]);
    if (gh > best) {
      best = gh;
      metal = 1.0;
      vec2 q = p - uGears[i].xy;
      float c = cos(-uTurns[i].x), s = sin(-uTurns[i].x);
      local = mat2(c, s, -s, c) * q + float(i) * 3.7;
      r = length(q);
    }
  }

  float grime = fbm(local * 7.0);
  float pits = fbm(local * 38.0);
  float lathe = noise(vec2(r * 420.0, 1.0));

  vec2 toSun = normalize(vec2(0.75, 0.66));
  vec3 sun = normalize(vec3(toSun, 0.62));
  vec3 view = vec3(0.0, 0.0, 1.0);
  normal = normalize(normal + vec3((pits - 0.5) * 0.24, (grime - 0.5) * 0.18, 0.0));

  vec3 iron = mix(vec3(0.115, 0.135, 0.142), vec3(0.27, 0.30, 0.305), smoothstep(0.3, 0.75, grime));
  iron = mix(iron, vec3(0.20, 0.245, 0.225), smoothstep(0.55, 0.8, pits) * 0.6);
  iron *= 0.9 + 0.2 * lathe;
  vec3 stone = vec3(0.075, 0.09, 0.096) * (0.6 + 0.8 * fbm(p * 3.0));
  vec3 base = mix(stone, iron, metal);

  float lit = shade(p, h, toSun);
  float diffuse = max(dot(normal, sun), 0.0);
  float gloss = mix(18.0, 60.0, smoothstep(0.35, 0.7, grime));
  float shine = pow(max(dot(normal, normalize(sun + view)), 0.0), gloss) * metal;

  vec3 sunlight = vec3(1.0, 0.90, 0.68);
  vec3 sky = vec3(0.50, 0.60, 0.64);
  vec3 colour = base * sky * (0.38 + 0.25 * normal.y);
  colour += base * sunlight * diffuse * lit * 3.7;
  colour += sunlight * shine * lit * 0.9 * (0.5 + grime);

  // A lantern that follows the pointer.
  vec3 toLamp = vec3(uPointer - p, 0.35 - h);
  float reach = 1.0 / (1.0 + dot(toLamp, toLamp) * 9.0);
  colour += base * vec3(0.95, 0.86, 0.55) * max(dot(normal, normalize(toLamp)), 0.0) * reach * 1.1;

  // Deeper things sink into the mist, and the sun side is hazier.
  float haze = smoothstep(0.05, 0.6, -h) * 0.42;
  haze += 0.32 * smoothstep(0.35, 1.35, screen.x * 0.8 + screen.y * 0.7);
  haze *= 0.75 + 0.5 * fbm(p * 1.4 + 2.0);
  colour = mix(colour, vec3(0.30, 0.36, 0.375), haze);

  colour = colour / (colour + 0.72) * 1.38;
  colour = pow(colour, vec3(0.8));
  colour += (hash(gl_FragCoord.xy) - 0.5) * 0.018;
  gl_FragColor = vec4(colour, 1.0);
}`;
  }

  return { vertex: vertex, fragment: fragment };
});
