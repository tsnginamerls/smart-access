// Live face scan — the liveness rules, kept free of camera and DOM code so
// they can be tested on their own (tests/js/liveness.test.mjs).
//
// Each camera frame is reduced to a few numbers by face-match.js:
//   faces  — how many faces are in the frame
//   width  — face width ÷ frame width
//   center — face centre x ÷ frame width (0 = left edge, 1 = right edge)
//   ear    — eye aspect ratio (≈0.25–0.35 open, much lower while blinking)
//   yaw    — where the nose sits between the two jaw edges (0.5 = facing
//            the camera; it moves toward 0 or 1 as the head turns)
//
// Steps, in order — a printed photo or a phone screen can't blink or turn:
//   position → hold the face inside the oval (also measures the open-eye EAR)
//   blink    → eyes close (EAR < 70% of open) and open again
//   turn     → head turned to one side and to the other (either order, so a
//              mirrored or unmirrored camera works the same)
//   center   → look straight at the camera, eyes open → the selfie is taken
// Losing the face for a while, or a second face appearing, starts over.

export const THRESHOLDS = {
    minWidth: 0.22,        // face at least this share of the frame width
    maxCenterOffset: 0.2,  // face centre within ±20% of the middle
    holdFrames: 8,         // frames to hold still in "position"
    blinkClose: 0.7,       // EAR below 70% of open → eyes closed
    blinkOpen: 0.85,       // EAR back above 85% of open → eyes open again
    turnLow: 0.38,         // yaw below → turned to one side
    turnHigh: 0.62,        // yaw above → turned to the other side
    straightLow: 0.43,     // yaw inside 0.43–0.57 → looking straight
    straightHigh: 0.57,
    centerFrames: 4,       // frames looking straight before the photo
    lostFrames: 25,        // frames without a face before starting over
};

export const STEPS = ['position', 'blink', 'turn', 'center', 'done'];

export function createLiveness(thresholds = THRESHOLDS) {
    const t = { ...thresholds };
    const state = {
        step: 'position',
        hold: 0,
        openEars: [],
        baseline: null,
        closed: false,
        sawLow: false,
        sawHigh: false,
        straight: 0,
        lost: 0,
        message: 'position',
    };

    const reset = (message) => {
        Object.assign(state, {
            step: 'position', hold: 0, openEars: [], baseline: null, closed: false,
            sawLow: false, sawHigh: false, straight: 0, lost: 0, message,
        });
    };

    /** Feed one frame's measurements; returns a copy of the state. */
    function update(m) {
        if (state.step === 'done') return { ...state };

        if (!m || m.faces === 0) {
            if (++state.lost >= t.lostFrames && state.step !== 'position') {
                reset('lost');
            } else {
                state.hold = 0;
                state.message = state.step === 'position' ? 'no_face' : state.message;
            }
            return { ...state };
        }
        if (m.faces > 1) {
            if (state.step !== 'position') reset('one_face');
            else { state.hold = 0; state.message = 'one_face'; }
            return { ...state };
        }
        state.lost = 0;

        if (state.step === 'position') {
            if (m.width < t.minWidth) { state.hold = 0; state.message = 'closer'; return { ...state }; }
            if (Math.abs(m.center - 0.5) > t.maxCenterOffset) { state.hold = 0; state.message = 'center_face'; return { ...state }; }
            state.message = 'hold';
            state.openEars.push(m.ear);
            if (++state.hold >= t.holdFrames) {
                const sorted = [...state.openEars].sort((a, b) => a - b);
                state.baseline = sorted[Math.floor(sorted.length / 2)];
                state.step = 'blink';
                state.message = 'blink';
            }
            return { ...state };
        }

        if (state.step === 'blink') {
            if (!state.closed && m.ear < state.baseline * t.blinkClose) {
                state.closed = true;
            } else if (state.closed && m.ear > state.baseline * t.blinkOpen) {
                state.step = 'turn';
                state.message = 'turn';
            }
            return { ...state };
        }

        if (state.step === 'turn') {
            if (m.yaw < t.turnLow) state.sawLow = true;
            if (m.yaw > t.turnHigh) state.sawHigh = true;
            state.message = state.sawLow || state.sawHigh ? 'turn_other' : 'turn';
            if (state.sawLow && state.sawHigh) {
                state.step = 'center';
                state.message = 'look_straight';
            }
            return { ...state };
        }

        if (state.step === 'center') {
            const straight = m.yaw >= t.straightLow && m.yaw <= t.straightHigh;
            const eyesOpen = m.ear > state.baseline * t.blinkOpen;
            state.straight = straight && eyesOpen ? state.straight + 1 : 0;
            if (state.straight >= t.centerFrames) {
                state.step = 'done';
                state.message = 'done';
            }
            return { ...state };
        }

        return { ...state };
    }

    return { update, reset: () => reset('position'), get state() { return { ...state }; } };
}

/** Eye aspect ratio from 6 eye landmarks [p1..p6] ({x, y}). */
export function eyeAspectRatio(p) {
    const d = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
    const horizontal = d(p[0], p[3]);
    return horizontal > 0 ? (d(p[1], p[5]) + d(p[2], p[4])) / (2 * horizontal) : 0;
}

/**
 * Frame measurements from face-api's 68 landmarks (points: jaw 0–16, nose
 * tip 30, eyes 36–41 and 42–47) and the detection box.
 */
export function measure(points, box, frameWidth, faces = 1) {
    const ear = (eyeAspectRatio(points.slice(36, 42)) + eyeAspectRatio(points.slice(42, 48))) / 2;
    const left = points[0].x;
    const right = points[16].x;
    const yaw = right !== left ? (points[30].x - left) / (right - left) : 0.5;

    return {
        faces,
        width: box.width / frameWidth,
        center: (box.x + box.width / 2) / frameWidth,
        ear,
        yaw,
    };
}
