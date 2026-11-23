// Face recognition for identity verification (panel revision): compares the
// face on the government ID (front) with the selfie, using face-api.js
// (@vladmandic/face-api, TensorFlow.js in the browser). Nothing is sent to
// any outside service — the library and its models are plain files from
// jsDelivr, and the photos never leave the page except through our own form.
//
// Used in two places:
//   - registration (<x-face-check>): instant feedback, so someone can retake
//     a blurry or dark selfie before submitting;
//   - the admin review (AdminIdentityCheck): re-run on the stored files —
//     the result that counts, since a registrant's browser can't be trusted.
//
// Result: { status: 'match' | 'mismatch' | 'no_face', where?: 'id' | 'selfie' | 'both',
//           score: 0–100, distance, descriptor: number[128] (selfie),
//           detectors?: { id, selfie } — 'ssd' or 'tiny', whichever found the face }
// `distance` is the Euclidean distance between the two 128-number face
// descriptors; face-api's recommended "same person" threshold is 0.6.
// `score` maps it to a percentage with a logistic curve centred on that
// threshold (0.6 → 50%, 0.4 → 92%, 0.8 → 8%) so admins read "likely the same
// person" at a glance.

const VERSION = '1.7.15';
const LIBRARY_URL = `https://cdn.jsdelivr.net/npm/@vladmandic/face-api@${VERSION}/dist/face-api.js`;
const MODELS_URL = `https://cdn.jsdelivr.net/npm/@vladmandic/face-api@${VERSION}/model/`;
export const MATCH_THRESHOLD = 0.6;
const MAX_SIDE = 1280;

let libraryPromise = null;
let modelsPromise = null;

function loadLibrary() {
    if (window.faceapi) return Promise.resolve(window.faceapi);
    libraryPromise ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = LIBRARY_URL;
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.onload = () => (window.faceapi ? resolve(window.faceapi) : reject(new Error('face-api did not start')));
        script.onerror = () => { libraryPromise = null; reject(new Error('Could not load face recognition')); };
        document.head.appendChild(script);
    });
    return libraryPromise;
}

/**
 * TensorFlow.js must have a backend ready before the models load. WebGL is
 * the fast one; phones or browsers without it fall back to the CPU backend
 * (slower, same result). Left alone, face-api may pick its WASM backend,
 * which needs extra files it can't find, and every check fails.
 */
async function pickBackend(faceapi) {
    const tf = faceapi.tf;
    for (const name of ['webgl', 'cpu']) {
        try {
            if (await tf.setBackend(name)) {
                await tf.ready();
                return name;
            }
        } catch (e) { /* try the next one */ }
    }
    throw new Error('No face recognition backend available');
}

export async function loadModels() {
    const faceapi = await loadLibrary();
    modelsPromise ??= pickBackend(faceapi).then(() => Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri(MODELS_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODELS_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODELS_URL),
        // Small, fast detector for the live face scan (face-scan.js).
        faceapi.nets.tinyFaceDetector.loadFromUri(MODELS_URL),
    ])).catch((e) => { modelsPromise = null; throw e; });
    await modelsPromise;
    return faceapi;
}

let expressionPromise = null;

/** The expression model (≈330 KB) — only the live scan's smile step needs it. */
export async function loadExpressionModel() {
    const faceapi = await loadModels();
    expressionPromise ??= faceapi.nets.faceExpressionNet.loadFromUri(MODELS_URL)
        .catch((e) => { expressionPromise = null; throw e; });
    await expressionPromise;
    return faceapi;
}

/** File | Blob | same-origin URL → a canvas no larger than MAX_SIDE (faster, same accuracy). */
async function toCanvas(source) {
    let blob = source;
    if (typeof source === 'string') {
        const res = await fetch(source, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`Could not load image (${res.status})`);
        blob = await res.blob();
    }
    if (!blob || !String(blob.type).startsWith('image/')) {
        const err = new Error('Not an image');
        err.code = 'unsupported';
        throw err;
    }

    const url = URL.createObjectURL(blob);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        const scale = Math.min(1, MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
        canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
        return canvas;
    } finally {
        URL.revokeObjectURL(url);
    }
}

/**
 * Detectors tried in order until one finds a face. SSD MobileNet is the most
 * accurate, but on some phone GPUs (WebGL without full float precision) it
 * finds nothing at all in a perfectly clear photo — the live scan, which uses
 * the Tiny detector, worked on those same phones. So "no face" is only
 * reported after every detector has looked. The very first detection on a
 * freshly started WebGL backend can also come back empty while its shaders
 * compile, which the second SSD pass covers.
 */
export function detectorPlan(minConfidence) {
    return [
        { kind: 'ssd', minConfidence },
        { kind: 'ssd', minConfidence },
        { kind: 'ssd', minConfidence: Math.min(minConfidence, 0.2) },
        { kind: 'tiny', inputSize: 416, scoreThreshold: 0.3 },
        { kind: 'tiny', inputSize: 608, scoreThreshold: 0.25 },
        { kind: 'tiny', inputSize: 224, scoreThreshold: 0.25 },
    ];
}

/** The biggest face in the picture — an ID card can also carry a small "ghost" photo. */
async function largestFace(faceapi, canvas, minConfidence) {
    const area = (f) => f.detection.box.width * f.detection.box.height;
    for (const step of detectorPlan(minConfidence)) {
        const options = step.kind === 'ssd'
            ? new faceapi.SsdMobilenetv1Options({ minConfidence: step.minConfidence })
            : new faceapi.TinyFaceDetectorOptions({ inputSize: step.inputSize, scoreThreshold: step.scoreThreshold });
        let faces = [];
        try {
            faces = await faceapi.detectAllFaces(canvas, options).withFaceLandmarks().withFaceDescriptors();
        } catch (e) { /* this detector failed on this device — try the next one */ }
        if (faces.length) {
            const face = faces.sort((a, b) => area(b) - area(a))[0];
            face.detector = step.kind;
            return face;
        }
    }
    return null;
}

export function scoreFor(distance) {
    return Math.round(1000 / (1 + Math.exp((distance - MATCH_THRESHOLD) * 12))) / 10;
}

/** Start downloading the library + models early (e.g. when the ID is chosen). */
export function warmUp() {
    loadModels().catch(() => {});
}

export async function compareFaces(idSource, selfieSource) {
    const faceapi = await loadModels();
    const [idCanvas, selfieCanvas] = await Promise.all([toCanvas(idSource), toCanvas(selfieSource)]);

    // ID photos are small and printed, so they get a lower confidence bar.
    const [idFace, selfieFace] = [await largestFace(faceapi, idCanvas, 0.3), await largestFace(faceapi, selfieCanvas, 0.5)];
    const descriptor = selfieFace ? Array.from(selfieFace.descriptor, (v) => Math.round(v * 1e6) / 1e6) : null;

    if (!idFace && !selfieFace) {
        // Neither photo has a face as far as this device can tell — the
        // detectors aren't working here (old phone, GPU quirk), not the photos.
        return { status: 'no_face', where: 'both', score: null, distance: null, descriptor };
    }
    if (!idFace || !selfieFace) {
        return { status: 'no_face', where: !selfieFace ? 'selfie' : 'id', score: null, distance: null, descriptor };
    }

    const distance = faceapi.euclideanDistance(idFace.descriptor, selfieFace.descriptor);
    return {
        status: distance <= MATCH_THRESHOLD ? 'match' : 'mismatch',
        score: scoreFor(distance),
        distance: Math.round(distance * 1000) / 1000,
        descriptor,
        detectors: { id: idFace.detector, selfie: selfieFace.detector },
    };
}

window.smFaceMatch = { compareFaces, warmUp, scoreFor, MATCH_THRESHOLD };

/**
 * Alpine component for <x-face-check> on the registration forms: watches the
 * form's `id_document` and `selfie` inputs and compares them as soon as both
 * are chosen, filling the hidden face_* fields the server stores.
 */
window.faceCheck = function () {
    return {
        state: 'idle', // idle | checking | match | mismatch | no_face_selfie | no_face_id | unavailable
        score: null,
        status: '',
        descriptor: '',
        override: false,
        run: 0,
        // Declared so they stay on this component (see face-scan.js).
        idInput: null,
        selfieInput: null,
        init() {
            const form = this.$el.closest('form');
            if (!form) return;
            this.idInput = form.querySelector('input[name="id_document"]');
            this.selfieInput = form.querySelector('input[name="selfie"]');
            const onChange = () => this.check();
            this.idInput?.addEventListener('change', () => { warmUp(); onChange(); });
            this.selfieInput?.addEventListener('change', onChange);

            // Don't submit with a selfie that has no face in it — it can't be checked by anyone.
            form.addEventListener('submit', (e) => {
                if (this.state === 'no_face_selfie' || this.state === 'checking' || (this.state === 'mismatch' && !this.override)) {
                    e.preventDefault();
                    this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },
        /** The selfie came from a passed live face scan (<x-face-scan> sets liveness_status). */
        fromLiveScan() {
            return this.$el.closest('form')?.querySelector('input[name="liveness_status"]')?.value === 'passed';
        },
        async check() {
            const id = this.idInput?.files?.[0];
            const selfie = this.selfieInput?.files?.[0];
            if (!id || !selfie) return;

            const run = ++this.run;
            this.state = 'checking';
            this.status = '';
            this.override = false;
            try {
                const result = await compareFaces(id, selfie);
                if (run !== this.run) return; // a newer photo was picked meanwhile
                this.score = result.score;
                this.descriptor = result.descriptor ? JSON.stringify(result.descriptor) : '';
                if (result.status === 'no_face' && (result.where === 'both' || (result.where === 'selfie' && this.fromLiveScan()))) {
                    // The detectors failed on this phone, or a selfie the live scan
                    // already saw a face in: don't block — the admin compares the
                    // photos (AdminIdentityCheck re-runs this on their computer).
                    this.state = 'unavailable';
                    this.status = 'unchecked';
                    return;
                }
                this.status = result.status;
                this.state = result.status === 'no_face' ? `no_face_${result.where}` : result.status;
            } catch (e) {
                if (run !== this.run) return;
                // PDF ID, no connection, old phone… the admin checks it by eye instead.
                this.state = 'unavailable';
                this.status = 'unchecked';
                this.score = null;
                this.descriptor = '';
            }
        },
    };
};
