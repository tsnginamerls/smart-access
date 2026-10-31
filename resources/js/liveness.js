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
//   yaw     — where the nose sits between the two jaw edges in the camera
//             picture (0.5 = facing the camera; toward 1 = turned to the
//             person's left, toward 0 = to their right, for an unmirrored
//             camera picture)
//   light   — mean brightness of the face, 0–255
//   motion  — how far the face moved since the last frame ÷ frame width
//   smile   — face-api's "happy" expression score 0–1 (only measured during
//             the smile step)
//
// Flow — like a bank or e-wallet app's face verification:
//   position → face in the oval, close enough, still, lit, looking straight
//              (also measures the open-eye level for the blink step)
//   2 random steps out of blink / left / right / smile, in random order, so
//   a recorded video can't know what to do; each has STEP_TIMEOUT_MS
//   center   → look straight at the camera, eyes open, hold still → selfie
// Quality problems pause the scan with a hint; losing the face for a while
// or a second face appearing starts over; a step that times out fails the
// scan (Try again picks new steps).
//
// Some phones send the front camera picture mirrored, so "left" and "right"
// can't be trusted before we've seen one turn: the first turn step accepts
// either side, and the side the person turned fixes left/right for the rest
// of the scan.

export const THRESHOLDS = {
    minWidth: 0.22,        // face at least this share of the frame width
    maxWidth: 0.62,        // … and not so close it spills out of the oval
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
        justPassed: null,    // the challenge passed by this frame (for the tick + evidence photo)
        passed: [],
        stepMs: {},
        issues: {},          // how often each quality hint was shown
    });
    let state = fresh();

    const restart = (message) => {
        const { issues } = state;
        state = { ...fresh(), message, issues };
    };

    const note = (issue) => {
        state.message = issue;
        state.issues[issue] = (state.issues[issue] ?? 0) + 1;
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
        if (state.step === 'failed') return 0;
        if (state.step === 'position') return 0;
        return (1 + state.passed.length) / total;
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
    function update(m) {
        state.justPassed = null;
        if (state.step === 'done' || state.step === 'failed') return snapshot();
        const now = m?.t ?? 0;

        // A random step that isn't done in time fails the scan.
        if (state.stepStartedAt !== null && CHALLENGES.includes(state.step)
            && now - state.stepStartedAt > t.stepTimeoutMs) {
            state.step = 'failed';
            state.message = 'step_timeout';
            return snapshot();
        }

        if (!m || m.faces === 0) {
            if (++state.lost >= t.lostFrames && state.step !== 'position') {
                restart('lost');
            } else {
                state.hold = 0;
                state.straight = 0;
                if (state.step === 'position' || state.step === 'center') note('no_face');
            }
            return snapshot();
        }
        if (m.faces > 1) {
            if (state.step !== 'position') restart('one_face');
            else { state.hold = 0; note('one_face'); }
            return snapshot();
        }
        state.lost = 0;

        if (state.step === 'position') {
            const problem = issue(m, { strict: true });
            if (problem) { state.hold = 0; note(problem); return snapshot(); }
            state.message = 'hold';
            state.openEars.push(m.ear);
            if (++state.hold >= t.holdFrames) {
                const sorted = [...state.openEars].sort((a, b) => a - b);
                state.baseline = sorted[Math.floor(sorted.length / 2)];
                startChallenge(now);
            }
            return snapshot();
        }

        if (state.step === 'center') {
            const problem = issue(m, { strict: true });
            const eyesOpen = m.ear > state.baseline * t.blinkOpen;
            if (problem || !eyesOpen) {
                state.straight = 0;
                if (problem) note(problem); else state.message = 'look_straight';
                return snapshot();
            }
            state.message = 'hold';
            if (++state.straight >= t.centerFrames) {
                state.step = 'done';
                state.message = 'done';
            }
            return snapshot();
        }

        // A random step: only size and light are checked (turning moves the face).
        const problem = issue(m, { strict: false });
        if (problem) { note(problem); return snapshot(); }
        state.message = state.step;

        if (state.step === 'blink') {
            if (!state.closed && m.ear < state.baseline * t.blinkClose) {
                state.closed = true;
            } else if (state.closed && m.ear > state.baseline * t.blinkOpen) {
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
                if (++state.count >= t.turnFrames) pass(now);
            } else {
                state.count = 0;
                state.message = 'wrong_side_' + state.step;
            }
            return snapshot();
        }

        if (state.step === 'smile') {
            state.count = (m.smile ?? 0) >= t.smileScore ? state.count + 1 : 0;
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
 * Frame measurements from face-api's 68 landmarks (points: jaw 0–16, nose
 * tip 30, eyes 36–41 and 42–47) and the detection box. Light, motion and
 * smile are added by the caller.
 */
export function measure(points, box, frameWidth, faces = 1, frameHeight = 0) {
    const ear = (eyeAspectRatio(points.slice(36, 42)) + eyeAspectRatio(points.slice(42, 48))) / 2;
    const left = points[0].x;
    const right = points[16].x;
    const yaw = right !== left ? (points[30].x - left) / (right - left) : 0.5;

    return {
        faces,
        width: box.width / frameWidth,
        center: (box.x + box.width / 2) / frameWidth,
        ...(frameHeight ? { centerY: (box.y + box.height / 2) / frameHeight } : {}),
        ear,
        yaw,
    };
}
