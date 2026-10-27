// Tests for the live face scan rules (resources/js/liveness.js).
// Run: node --test tests/js/liveness.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createLiveness, eyeAspectRatio, measure } from '../../resources/js/liveness.js';

const face = (over = {}) => ({ faces: 1, width: 0.35, center: 0.5, ear: 0.3, yaw: 0.5, ...over });
const feed = (live, frames) => frames.reduce((_, f) => live.update(f), null);
const repeat = (n, f) => Array.from({ length: n }, () => f);

test('a real person who blinks, turns both ways and looks back passes', () => {
    const live = createLiveness();
    assert.equal(feed(live, repeat(8, face())).step, 'blink');
    feed(live, [face({ ear: 0.12 }), face({ ear: 0.13 })]);
    assert.equal(live.update(face({ ear: 0.29 })).step, 'turn');
    feed(live, [face({ yaw: 0.3 }), face({ yaw: 0.5 })]);
    assert.equal(live.state.message, 'turn_other');
    assert.equal(live.update(face({ yaw: 0.7 })).step, 'center');
    assert.equal(feed(live, repeat(4, face())).step, 'done');
});

test('a still photo never gets past the blink step', () => {
    const live = createLiveness();
    const s = feed(live, repeat(200, face()));
    assert.equal(s.step, 'blink');
});

test('turning to only one side is not enough', () => {
    const live = createLiveness();
    feed(live, [...repeat(8, face()), face({ ear: 0.1 }), face()]);
    const s = feed(live, repeat(30, face({ yaw: 0.25 })));
    assert.equal(s.step, 'turn');
});

test('the face must be close enough and in the middle before the scan starts', () => {
    const live = createLiveness();
    assert.equal(feed(live, repeat(20, face({ width: 0.1 }))).message, 'closer');
    assert.equal(feed(live, repeat(20, face({ center: 0.85 }))).message, 'center_face');
    assert.equal(live.state.step, 'position');
});

test('a second face or losing the face for a while starts over', () => {
    const live = createLiveness();
    feed(live, repeat(8, face()));
    assert.equal(live.update(face({ faces: 2 })).step, 'position');

    feed(live, repeat(8, face()));
    assert.equal(live.state.step, 'blink');
    const s = feed(live, repeat(25, { faces: 0 }));
    assert.equal(s.step, 'position');
    assert.equal(s.message, 'lost');
});

test('the photo is only taken while looking straight with eyes open', () => {
    const live = createLiveness();
    feed(live, [...repeat(8, face()), face({ ear: 0.1 }), face(), face({ yaw: 0.2 }), face({ yaw: 0.8 })]);
    assert.equal(feed(live, repeat(10, face({ yaw: 0.65 }))).step, 'center');
    assert.equal(feed(live, repeat(10, face({ ear: 0.15 }))).step, 'center');
    assert.equal(feed(live, repeat(4, face())).step, 'done');
});

test('eye aspect ratio and yaw are measured from landmarks', () => {
    const openEye = [{ x: 0, y: 0 }, { x: 1, y: -1 }, { x: 2, y: -1 }, { x: 3, y: 0 }, { x: 2, y: 1 }, { x: 1, y: 1 }];
    assert.ok(Math.abs(eyeAspectRatio(openEye) - 2 / 3) < 1e-9);

    const points = Array.from({ length: 68 }, () => ({ x: 50, y: 50 }));
    points[0] = { x: 20, y: 50 };
    points[16] = { x: 80, y: 50 };
    points[30] = { x: 50, y: 55 };
    for (let i = 36; i < 48; i++) points[i] = openEye[(i - 36) % 6];
    const m = measure(points, { x: 20, y: 10, width: 60, height: 80 }, 200);
    assert.equal(m.yaw, 0.5);
    assert.equal(m.width, 0.3);
    assert.equal(m.center, 0.25);
});
