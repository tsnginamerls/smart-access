// Live face scan — the liveness rules, kept free of camera and DOM code so
// they can be tested on their own (tests/js/liveness.test.mjs).
//
// Each camera frame is reduced to a few numbers by face-scan.js:
//   t       — time of the frame in ms (performance.now())
//   faces   — how many faces are in the frame
//   width   — face width ÷ frame width
//   center  — face centre x ÷ frame width (0 = left edge, 1 = right edge)
//   centerY — face centre y ÷ frame height
//   ear     — eye aspect ratio (≈0.25–0.35 open, much lower while blinking)
//   yaw     — where the nose sits across the face in the camera picture
//             (0.5 = facing the camera; toward 1 = turned to the person's
//             left, toward 0 = to their right, for an unmirrored picture)
//   light   — mean brightness of the face, 0–255
//   motion  — how far the face moved since the last frame ÷ frame width
//   smile   — face-api's "happy" expression score 0–1 (only measured during
//             the smile step)
//
// Flow — like a bank or e-wallet app's face verification:
//   position → face in the circle, close enough, still, lit, looking straight
//              (also measures the open-eye level for the blink step)
//   2 random steps out of blink / left / right / smile, in random order, so
//   a recorded video can't know what to do; each has stepTimeoutMs
//   center   → look straight at the camera, eyes open, hold still → selfie
//
// Two kinds of text, kept apart so the screen stays calm:
//   message — the instruction (what to do now); it changes only when the
//             step changes
//   hint    — a quality problem ("move closer", "too dark"…). A bad frame
//             never counts, but the hint only appears once the problem has
//             lasted hintFrames frames, and only clears after as many good
//             frames, so it doesn't flicker.
// Position, size and head turn are smoothed over frames (an exponential
// moving average); the blink uses the raw eye measure because a blink lasts
// only a few frames.
//
// Losing the face for a while or a second face appearing starts over; a step
// that times out fails the scan (Try again picks new steps).
//
// Some phones send the front camera picture mirrored, so "left" and "right"
// can't be trusted before we've seen one turn: the first turn step accepts
// either side, and the side the person turned fixes left/right for the rest.

export const THRESHOLDS = {
    minWidth: 0.22,        // face at least this share of the frame width
    maxWidth: 0.62,        // … and not so close it spills out of the circle
    maxCenterOffset: 0.18, // face centre within ±18% of the middle (x)
    minCenterY: 0.28,      // face centre between 28% and 68% of the height
    maxCenterY: 0.68,
    minLight: 45,          // mean face brightness (0–255) below → too dark
    maxMotion: 0.04,       // moved more than 4% of the frame since last frame → hold still
    holdFrames: 8,         // good frames to hold in "position"
    blinkClose: 0.7,       // EAR below 70% of open → eyes closed
    blinkOpen: 0.85,       // EAR back above 85% of open → eyes open again
    turnLow: 0.38,         // yaw below → turned to the person's right
    turnHigh: 0.62,        // yaw above → turned to the person's left
    turnFrames: 2,         // frames held turned
    straightLow: 0.42,     // yaw inside 0.42–0.58 → looking straight
    straightHigh: 0.58,
    smileScore: 0.7,       // "happy" score at or above → smiling
    smileFrames: 2,
    centerFrames: 4,       // good frames looking straight before the photo
    lostFrames: 25,        // frames without a face before starting over
    stepTimeoutMs: 8000,   // each random step must be done within this time
    smoothing: 0.6,        // weight of the newest frame in the moving average
    hintFrames: 3,         // frames a problem (or its absence) must last to show (or clear) the hint
};

export const CHALLENGES = ['blink', 'left', 'right', 'smile'];

/** Two different random steps in random order. `random` returns 0 ≤ x < 1. */
export function pickSteps(random = Math.random, count = 2) {
    const pool = [...CHALLENGES];
    for (let i = pool.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [pool[i], pool[j]] = [pool[j], pool[i]];
    }
    return pool.slice(0, count);
}

const SMOOTHED = ['width', 'center', 'centerY', 'yaw', 'light'];

export function createLiveness(steps = pickSteps(), thresholds = THRESHOLDS) {
    const t = { ...thresholds };
    const challenges = [...steps];
    const fresh = () => ({
        step: 'position',
        index: -1,           // which challenge is running (-1 = none yet)
        hold: 0,
        openEars: [],
        baseline: null,
        closed: false,
        count: 0,            // frames the current challenge's pose was held
        straight: 0,
        lost: 0,
        stepStartedAt: null,
        flip: null,          // null = side not known yet; true = camera picture is mirrored
        message: 'position',
        hint: null,
        justPassed: null,    // the challenge passed by this frame (for the tick + evidence photo)
        passed: [],
        stepMs: {},
        issues: {},          // how many frames each quality problem lasted
    });
    let state = fresh();
    let avg = null;          // smoothed measurements
    let pendingIssue = null; // the problem seen in the last frames, before it shows as a hint
    let pendingCount = 0;

    const restart = (message) => {
        const { issues } = state;
        state = { ...fresh(), message, issues };
        avg = null;
        pendingIssue = null;
        pendingCount = 0;
    };

    const snapshot = () => ({
        ...state,
        steps: [...challenges],
        progress: progress(),
        passed: [...state.passed],
        stepMs: { ...state.stepMs },
        issues: { ...state.issues },
    });

    function progress() {
        const total = challenges.length + 2; // position + challenges + photo
        if (state.step === 'done') return 1;
        if (state.step === 'failed' || state.step === 'position') {
            return state.step === 'position' ? Math.min(1, state.hold / t.holdFrames) / total : 0;
        }
        return (1 + state.passed.length) / total;
    }

    /** Shows a hint only once the same problem lasted hintFrames frames; clears it the same way. */
    function noteIssue(issue) {
        if (issue) state.issues[issue] = (state.issues[issue] ?? 0) + 1;
        if (issue === pendingIssue) {
            pendingCount += 1;
        } else {
            pendingIssue = issue;
            pendingCount = 1;
        }
        if (pendingCount >= t.hintFrames) state.hint = issue;
    }

    function smooth(m) {
        if (!avg) {
            avg = { ...m };
        } else {
            const a = t.smoothing;
            for (const key of SMOOTHED) {
                if (m[key] !== undefined) avg[key] = avg[key] === undefined ? m[key] : a * m[key] + (1 - a) * avg[key];
            }
        }
        return { ...m, ...Object.fromEntries(SMOOTHED.filter((k) => avg[k] !== undefined).map((k) => [k, avg[k]])) };
    }

    function startChallenge(now) {
        state.index += 1;
        state.count = 0;
        state.closed = false;
        state.stepStartedAt = now;
        if (state.index >= challenges.length) {
            state.step = 'center';
            state.message = 'look_straight';
        } else {
            state.step = challenges[state.index];
            state.message = state.step;
        }
    }

    function pass(now) {
        state.justPassed = state.step;
        state.passed.push(state.step);
        state.stepMs[state.step] = Math.round(now - state.stepStartedAt);
        startChallenge(now);
    }

    /** A quality problem for this frame, or null. */
    function issue(m, { strict }) {
        if (m.width < t.minWidth) return 'closer';
        if (m.width > t.maxWidth) return 'farther';
        if (m.light !== undefined && m.light < t.minLight) return 'too_dark';
        if (!strict) return null;
        if (Math.abs(m.center - 0.5) > t.maxCenterOffset) return 'center_face';
        if (m.centerY !== undefined && (m.centerY < t.minCenterY || m.centerY > t.maxCenterY)) return 'center_face';
        if (m.motion !== undefined && m.motion > t.maxMotion) return 'hold_still';
        if (m.yaw < t.straightLow || m.yaw > t.straightHigh) return 'look_straight';
        return null;
    }

    /** Which side the person turned to (their own left/right), or null. */
    function turnedSide(yaw) {
        const raw = yaw > t.turnHigh ? 'left' : (yaw < t.turnLow ? 'right' : null);
        if (!raw || state.flip === null) return raw;
        return state.flip ? (raw === 'left' ? 'right' : 'left') : raw;
    }

    /** Feed one frame's measurements; returns a snapshot of the state. */
    function update(frame) {
        state.justPassed = null;
        if (state.step === 'done' || state.step === 'failed') return snapshot();
        const now = frame?.t ?? 0;

        // A random step that isn't done in time fails the scan.
        if (state.stepStartedAt !== null && CHALLENGES.includes(state.step)
            && now - state.stepStartedAt > t.stepTimeoutMs) {
            state.step = 'failed';
            state.message = 'step_timeout';
            state.hint = null;
            return snapshot();
        }

        if (!frame || frame.faces === 0) {
            avg = null;
            if (++state.lost >= t.lostFrames && state.step !== 'position') {
                restart('lost');
            } else {
                state.hold = 0;
                state.straight = 0;
                noteIssue('no_face');
            }
            return snapshot();
        }
        if (frame.faces > 1) {
            if (state.step !== 'position') restart('position');
            state.hold = 0;
            noteIssue('one_face');
            state.hint = 'one_face'; // shown at once: it can be someone walking past
            return snapshot();
        }
        state.lost = 0;
        const m = smooth(frame);

        if (state.step === 'position') {
            const problem = issue(m, { strict: true });
            noteIssue(problem);
            if (problem) { state.hold = 0; return snapshot(); }
            state.message = 'hold';
            state.openEars.push(frame.ear);
            if (++state.hold >= t.holdFrames) {
                const sorted = [...state.openEars].sort((a, b) => a - b);
                state.baseline = sorted[Math.floor(sorted.length / 2)];
                state.hint = null;
                startChallenge(now);
            }
            return snapshot();
        }

        if (state.step === 'center') {
            const problem = issue(m, { strict: true });
            noteIssue(problem);
            const eyesOpen = frame.ear > state.baseline * t.blinkOpen;
            if (problem || !eyesOpen) { state.straight = 0; return snapshot(); }
            if (++state.straight >= t.centerFrames) {
                state.step = 'done';
                state.message = 'done';
                state.hint = null;
            }
            return snapshot();
        }

        // A random step: only size and light are checked (turning moves the face).
        const problem = issue(m, { strict: false });
        noteIssue(problem);
        if (problem) return snapshot();

        if (state.step === 'blink') {
            if (!state.closed && frame.ear < state.baseline * t.blinkClose) {
                state.closed = true;
            } else if (state.closed && frame.ear > state.baseline * t.blinkOpen) {
                pass(now);
            }
            return snapshot();
        }

        if (state.step === 'left' || state.step === 'right') {
            const side = turnedSide(m.yaw);
            if (side === null) { state.count = 0; return snapshot(); }
            if (state.flip === null) {
                // First turn: either side passes and fixes which way is which.
                if (++state.count >= t.turnFrames) {
                    state.flip = side !== state.step;
                    pass(now);
                }
                return snapshot();
            }
            if (side === state.step) {
                state.message = state.step;
                if (++state.count >= t.turnFrames) pass(now);
            } else {
                state.count = 0;
                state.message = 'wrong_side_' + state.step;
            }
            return snapshot();
        }

        if (state.step === 'smile') {
            state.count = (frame.smile ?? 0) >= t.smileScore ? state.count + 1 : 0;
            if (state.count >= t.smileFrames) pass(now);
            return snapshot();
        }

        return snapshot();
    }

    return {
        update,
        reset: () => restart('position'),
        get state() { return snapshot(); },
        get steps() { return [...challenges]; },
    };
}

/** Eye aspect ratio from 6 eye landmarks [p1..p6] ({x, y}). */
export function eyeAspectRatio(p) {
    const d = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
    const horizontal = d(p[0], p[3]);
    return horizontal > 0 ? (d(p[1], p[5]) + d(p[2], p[4])) / (2 * horizontal) : 0;
}

/**
 * Frame measurements from face-api's 68 landmarks (jaw 0–16, nose tip 30,
 * eyes 36–41 and 42–47 with outer corners 36 and 45) and the detection box.
 * The head turn is the average of two estimates — the nose tip between the
 * jaw edges and between the outer eye corners — so one badly placed point
 * moves it less. Light, motion and smile are added by the caller.
 */
export function measure(points, box, frameWidth, faces = 1, frameHeight = 0) {
    const ear = (eyeAspectRatio(points.slice(36, 42)) + eyeAspectRatio(points.slice(42, 48))) / 2;
    const across = (a, b) => (b.x !== a.x ? (points[30].x - a.x) / (b.x - a.x) : 0.5);
    const yaw = (across(points[0], points[16]) + across(points[36], points[45])) / 2;

    return {
        faces,
        width: box.width / frameWidth,
        center: (box.x + box.width / 2) / frameWidth,
        ...(frameHeight ? { centerY: (box.y + box.height / 2) / frameHeight } : {}),
        ear,
        yaw,
    };
}
