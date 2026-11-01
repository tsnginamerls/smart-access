// Tests for the live face scan rules (resources/js/liveness.js).
// Run: node --test tests/js/liveness.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { CHALLENGES, createLiveness, eyeAspectRatio, measure, pickSteps } from '../../resources/js/liveness.js';

let clock = 0;
const face = (over = {}) => ({ t: (clock += 100), faces: 1, width: 0.35, center: 0.5, centerY: 0.45, ear: 0.3, yaw: 0.5, light: 120, motion: 0, ...over });
const feed = (live, frames) => frames.reduce((_, f) => live.update(f), null);
const repeat = (n, make) => Array.from({ length: n }, () => make());

// What a real person does for each step (their own left = yaw toward 1 on an unmirrored camera).
const act = {
    blink: () => [face({ ear: 0.12 }), face({ ear: 0.13 }), face({ ear: 0.29 })],
    left: () => [face({ yaw: 0.72 }), face({ yaw: 0.74 }), face({ yaw: 0.74 })],
    right: () => [face({ yaw: 0.28 }), face({ yaw: 0.26 }), face({ yaw: 0.26 })],
    smile: () => [face({ smile: 0.9 }), face({ smile: 0.95 })],
};
const position = (live) => feed(live, repeat(8, () => face()));
const lookBack = (live) => feed(live, repeat(8, () => face()));

test('every pair of steps passes when the person does what is asked, then the photo is taken', () => {
    for (const a of CHALLENGES) {
        for (const b of CHALLENGES) {
            if (a === b) continue;
            const live = createLiveness([a, b]);
            assert.equal(position(live).step, a);
            assert.equal(feed(live, act[a]()).step, b, `${a} then ${b}`);
            assert.equal(feed(live, act[b]()).step, 'center', `${a} then ${b}: second step`);
            const s = lookBack(live);
            assert.equal(s.step, 'done');
            assert.equal(s.progress, 1);
            assert.deepEqual(s.passed, [a, b]);
            assert.ok(Number.isInteger(s.stepMs[a]) && Number.isInteger(s.stepMs[b]));
        }
    }
});

test('the passed step is reported once, for the tick and the evidence photo', () => {
    const live = createLiveness(['blink', 'smile']);
    position(live);
    const results = act.blink().map((f) => live.update(f));
    assert.deepEqual(results.map((r) => r.justPassed), [null, null, 'blink']);
    assert.equal(live.update(face()).justPassed, null);
});

test('a still photo never gets past the first step, and the step times out', () => {
    for (const step of CHALLENGES) {
        const live = createLiveness([step, step === 'blink' ? 'smile' : 'blink']);
        position(live);
        assert.equal(feed(live, repeat(79, () => face())).step, step, step);
        const after = feed(live, repeat(5, () => face()));
        assert.equal(after.step, 'failed');
        assert.equal(after.message, 'step_timeout');
    }
});

test('steps are random: two different ones, in a random order', () => {
    const seen = new Set();
    let seed = 1;
    const random = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
    for (let i = 0; i < 300; i++) {
        const steps = pickSteps(random);
        assert.equal(steps.length, 2);
        assert.notEqual(steps[0], steps[1]);
        steps.forEach((s) => assert.ok(CHALLENGES.includes(s)));
        seen.add(steps.join(','));
    }
    assert.equal(seen.size, 12, 'all 12 ordered pairs come up');
});

test('the first turn may go either way (mirrored cameras); then left and right are fixed', () => {
    // Camera picture mirrored: asked "left", the person turns left but it reads as right.
    const live = createLiveness(['left', 'right']);
    position(live);
    assert.equal(feed(live, act.right()).step, 'right', 'first turn accepted either way');
    assert.equal(live.state.flip, true);
    const wrong = feed(live, act.right());
    assert.equal(wrong.step, 'right');
    assert.equal(wrong.message, 'wrong_side_right');
    assert.equal(feed(live, act.left()).step, 'center');
});

test('an unmirrored camera keeps the sides as they are', () => {
    const live = createLiveness(['right', 'left']);
    position(live);
    feed(live, act.right());
    assert.equal(live.state.flip, false);
    assert.equal(feed(live, act.right()).message, 'wrong_side_left');
    assert.equal(feed(live, act.left()).step, 'center');
});

test('quality problems pause the scan and show a steady hint, separate from the instruction', () => {
    const cases = [
        [{ width: 0.1 }, 'closer'],
        [{ width: 0.8 }, 'farther'],
        [{ center: 0.85 }, 'center_face'],
        [{ centerY: 0.9 }, 'center_face'],
        [{ light: 20 }, 'too_dark'],
        [{ motion: 0.1 }, 'hold_still'],
        [{ yaw: 0.66 }, 'look_straight'],
        [{ faces: 2 }, 'one_face'],
        [{ faces: 0 }, 'no_face'],
    ];
    for (const [over, hint] of cases) {
        const live = createLiveness(['blink', 'smile']);
        const s = feed(live, repeat(20, () => face(over)));
        assert.equal(s.step, 'position', hint);
        assert.equal(s.hint, hint);
        assert.equal(s.message, 'position', 'the instruction stays the same');
        assert.ok(s.issues[hint] > 0);
    }
});

test('a hint needs a few frames to appear and to clear, so it never flickers', () => {
    const live = createLiveness(['blink', 'smile']);
    // Alternating good and bad frames: never long enough to show anything.
    for (let i = 0; i < 10; i++) {
        assert.equal(live.update(face({ motion: i % 2 ? 0.1 : 0 })).hint, null);
    }
    feed(live, repeat(3, () => face({ motion: 0.1 })));
    assert.equal(live.state.hint, 'hold_still');
    assert.equal(live.update(face()).hint, 'hold_still', 'one good frame does not clear it');
    feed(live, repeat(3, () => face()));
    assert.equal(live.state.hint, null);
});

test('a single jittery frame does not count as a head turn (smoothing)', () => {
    const live = createLiveness(['left', 'blink']);
    position(live);
    // One wild reading among straight ones (e.g. a misplaced landmark).
    feed(live, [face({ yaw: 0.9 }), face(), face(), face({ yaw: 0.9 }), face()]);
    assert.equal(live.state.step, 'left');
});

test('during a step, darkness or distance pauses it but turning the head does not', () => {
    const live = createLiveness(['left', 'blink']);
    position(live);
    assert.equal(feed(live, repeat(5, () => face({ light: 10 }))).hint, 'too_dark');
    assert.equal(feed(live, repeat(5, () => face({ width: 0.12 }))).hint, 'closer');
    feed(live, repeat(5, () => face()));
    // Turning moves the face off-centre; that is fine here.
    assert.equal(feed(live, [face({ yaw: 0.72, center: 0.75 }), face({ yaw: 0.74, center: 0.76 }), face({ yaw: 0.74, center: 0.76 })]).step, 'blink');
});

test('a second face or losing the face for a while starts over', () => {
    const live = createLiveness(['blink', 'smile']);
    position(live);
    assert.equal(live.update(face({ faces: 2 })).step, 'position');

    position(live);
    assert.equal(live.state.step, 'blink');
    const s = feed(live, repeat(25, () => ({ t: (clock += 10), faces: 0 })));
    assert.equal(s.step, 'position');
    assert.equal(s.message, 'lost');
});

test('the photo is only taken while looking straight with eyes open and still', () => {
    const live = createLiveness(['smile', 'blink']);
    position(live);
    feed(live, [...act.smile(), ...act.blink()]);
    assert.equal(feed(live, repeat(10, () => face({ yaw: 0.66 }))).step, 'center');
    assert.equal(feed(live, repeat(10, () => face({ ear: 0.15 }))).step, 'center');
    assert.equal(feed(live, repeat(10, () => face({ motion: 0.2 }))).hint, 'hold_still');
    assert.equal(lookBack(live).step, 'done');
});

test('progress fills step by step, and while holding still at the start', () => {
    const live = createLiveness(['blink', 'smile']);
    assert.equal(live.state.progress, 0);
    feed(live, repeat(4, () => face()));
    assert.equal(live.state.progress, 0.5 / 4);
    feed(live, repeat(4, () => face()));
    assert.equal(live.state.progress, 1 / 4);
    feed(live, act.blink());
    assert.equal(live.state.progress, 2 / 4);
    feed(live, act.smile());
    assert.equal(live.state.progress, 3 / 4);
});

test('eye aspect ratio and the two-point head turn are measured from landmarks', () => {
    const openEye = [{ x: 0, y: 0 }, { x: 1, y: -1 }, { x: 2, y: -1 }, { x: 3, y: 0 }, { x: 2, y: 1 }, { x: 1, y: 1 }];
    assert.ok(Math.abs(eyeAspectRatio(openEye) - 2 / 3) < 1e-9);

    const points = Array.from({ length: 68 }, () => ({ x: 50, y: 50 }));
    points[0] = { x: 20, y: 50 };
    points[16] = { x: 80, y: 50 };
    points[30] = { x: 50, y: 55 };
    for (let i = 0; i < 6; i++) {
        points[36 + i] = { x: openEye[i].x + 34, y: openEye[i].y + 40 }; // outer corner 36 at x=34
        points[42 + i] = { x: openEye[i].x + 63, y: openEye[i].y + 40 }; // outer corner 45 at x=66
    }
    const m = measure(points, { x: 20, y: 10, width: 60, height: 80 }, 200, 1, 100);
    assert.equal(m.yaw, 0.5);
    assert.ok(Math.abs(m.ear - 2 / 3) < 1e-9);
    assert.equal(m.width, 0.3);
    assert.equal(m.center, 0.25);
    assert.equal(m.centerY, 0.5);

    // Nose moved toward the person's left edge in the picture: both estimates rise.
    points[30] = { x: 62, y: 55 };
    const turned = measure(points, { x: 20, y: 10, width: 60, height: 80 }, 200);
    assert.ok(Math.abs(turned.yaw - ((42 / 60 + 28 / 32) / 2)) < 1e-9);
});
