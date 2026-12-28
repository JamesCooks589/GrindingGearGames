const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');
const requirejs = require('requirejs');

requirejs.config({ baseUrl: path.join(__dirname, '../../public/js'), nodeRequire: require });
const train = requirejs('gear-train');

const TAU = Math.PI * 2;
const gears = train.build([
  { teeth: 34, x: 0, y: 0 },
  { teeth: 13, meshes: 0, at: 2.6 },
  { teeth: 22, meshes: 1, at: 1.3 },
  { teeth: 52, axle: 1 },
]);

// Where in its tooth cycle a gear is, in a given direction: 0 is a tooth tip, half a cycle is a gap.
const cycle = (teeth, direction, angle) => ((((direction - angle) * teeth) % TAU) + TAU) % TAU;

test('meshing gears touch at their pitch circles', () => {
  const distance = Math.hypot(gears[1].x - gears[0].x, gears[1].y - gears[0].y);
  assert.ok(Math.abs(distance - gears[0].radius - gears[1].radius) < 1e-9);
});

test('a tooth always meets a gap, however far the train has turned', () => {
  for (const drive of [0, 0.37, 5, 123.4]) {
    const angles = train.angles(gears, drive);
    for (const [a, b, at] of [[0, 1, 2.6], [1, 2, 1.3]]) {
      const sum = cycle(gears[a].teeth, at, angles[a]) + cycle(gears[b].teeth, at + Math.PI, angles[b]);
      assert.ok(Math.abs(Math.cos(sum) + 1) < 1e-6, `gears ${a} and ${b} clash at ${drive}`);
    }
  }
});

test('neighbours turn opposite ways, at the ratio of their teeth', () => {
  const before = train.angles(gears, 0);
  const after = train.angles(gears, 1);
  assert.ok(Math.abs(after[1] - before[1] + 34 / 13) < 1e-9);
});

test('gears on one axle turn together, on a deeper layer', () => {
  const angles = train.angles(gears, 2);
  assert.equal(angles[3], angles[1]);
  assert.equal(gears[3].layer, 1);
});
