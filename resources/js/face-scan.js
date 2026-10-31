// Live face scan (<x-face-scan>), like a bank or e-wallet app's face
// verification: an intro with tips and the Data Privacy consent, then the
// front camera opens full-screen with an oval guide and a progress ring.
// Quality checks run on every frame (one face, in the oval, close enough,
// lit, still), then 2 random steps out of blink / turn left / turn right /
// smile (liveness.js), then the selfie is taken automatically while the
// person looks straight at the camera. They see it and choose Retake or
// Use this photo.
//
// "Use this photo" puts the selfie into the form's normal `selfie` file
// input and one photo from each step into `liveness_frames[]`, with a
// summary in `liveness_result` (JSON) — or, inside a Livewire component
// (the rejected seller's resubmit form), uploads them through $wire. It's
// the only way to give a selfie: a required scan blocks the form until it
// has passed. Everything runs on the phone; the result is client-reported
// evidence for the admin, never an automatic decision.

import { loadExpressionModel, loadModels } from './face-match';
import { createLiveness, measure, pickSteps } from './liveness';

const SCAN_TIMEOUT_MS = 90_000;
const LOAD_TIMEOUT_MS = 45_000;     // slow phone or slow mobile data
const SELFIE_WIDTH = 720;
const EVIDENCE_WIDTH = 480;
const MODEL = 'face-api 1.7.15 (tiny face detector, 68 landmarks, expressions)';

/** Crypto-strength 0 ≤ x < 1, so the steps can't be predicted. */
function secureRandom() {
    const a = new Uint32Array(1);
    crypto.getRandomValues(a);
    return a[0] / 2 ** 32;
}

function withTimeout(promise, ms, code) {
    return Promise.race([
        promise,
        new Promise((_, reject) => setTimeout(() => reject(Object.assign(new Error(code), { code })), ms)),
    ]);
}

/** The video frame as a JPEG File, scaled to `width` (never upscaled). */
function grab(video, width, name, quality) {
    const scale = Math.min(1, width / video.videoWidth);
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    return new Promise((resolve) => canvas.toBlob((blob) => resolve({
        file: blob ? new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() }) : null,
        url: canvas.toDataURL('image/jpeg', 0.7),
    }), 'image/jpeg', quality));
}

window.faceScan = function (options = {}) {
    return {
        required: options.required ?? true,
        wire: options.wire ?? null,   // Livewire property names, or null for a plain form
        open: false,
        phase: 'idle',      // idle | intro | starting | scanning | review | success | error
        consent: false,
        steps: [],
        passedSteps: [],
        step: 'position',
        message: 'position',
        progress: 0,
        tick: null,         // step just passed (brief ✓)
        error: '',          // denied | no_camera | insecure | slow | timeout | step_timeout | interrupted
        status: 'not_done', // posted as liveness_status
        preview: null,      // thumbnail on the form card
        reviewUrl: null,
        missing: false,
        uploading: false,
        // Declared here so they live on this component: Alpine runs methods
        // with a merged scope, and a property first set inside a method
        // would land on the surrounding form's x-data instead.
        selfieInput: null,
        onHide: null,
        stream: null,
        faceapi: null,
        live: null,
        frame: null,
        prevBox: null,
        lightCanvas: null,
        startedAt: 0,
        startedIso: null,
        evidence: [],
        selfie: null,
        result: null,

        init() {
            const form = this.$el.closest('form');
            this.selfieInput = this.wire ? null : form?.querySelector('input[name="selfie"]');
            if (this.required) {
                form?.addEventListener('submit', (e) => {
                    if (this.status !== 'passed') {
                        e.preventDefault();
                        this.missing = true;
                        this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            }
            // Leaving the page or switching apps turns the camera off.
            this.onHide = () => {
                if (document.visibilityState === 'hidden' && this.stream) this.fail('interrupted');
            };
            document.addEventListener('visibilitychange', this.onHide);
            window.addEventListener('pagehide', () => this.stop());
        },

        destroy() {
            this.stop();
            document.removeEventListener('visibilitychange', this.onHide);
        },

        /** The button on the form: open the intro (tips + privacy consent). */
        begin() {
            this.open = true;
            this.phase = 'intro';
            this.error = '';
        },

        async start() {
            if (!this.consent) return;
            this.phase = 'starting';
            this.error = '';
            this.tick = null;
            this.progress = 0;
            this.step = 'position';
            this.message = 'position';
            this.evidence = [];
            this.passedSteps = [];
            this.reviewUrl = null;

            if (!window.isSecureContext) return this.fail('insecure');
            if (!navigator.mediaDevices?.getUserMedia) return this.fail('no_camera');

            this.steps = pickSteps(secureRandom);
            let stream = null;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false,
                });
                this.stream = stream;
                const models = this.steps.includes('smile') ? loadExpressionModel() : loadModels();
                this.faceapi = await withTimeout(models, LOAD_TIMEOUT_MS, 'slow');
                if (!this.open || this.stream !== stream) { stream.getTracks().forEach((t) => t.stop()); return; }

                const video = document.getElementById('face-scan-video'); // teleported to <body>
                video.srcObject = stream;
                await video.play();

                this.live = createLiveness(this.steps);
                this.prevBox = null;
                this.startedAt = Date.now();
                this.startedIso = new Date().toISOString();
                this.phase = 'scanning';
                this.loop();
            } catch (e) {
                stream?.getTracks().forEach((t) => t.stop());
                if (e?.code === 'slow') return this.fail('slow');
                this.fail(e?.name === 'NotAllowedError' || e?.name === 'SecurityError' ? 'denied' : 'no_camera');
            }
        },

        async loop() {
            if (this.phase !== 'scanning') return;
            if (Date.now() - this.startedAt > SCAN_TIMEOUT_MS) return this.fail('timeout');

            const video = document.getElementById('face-scan-video');
            try {
                let task = this.faceapi
                    .detectAllFaces(video, new this.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
                    .withFaceLandmarks();
                if (this.step === 'smile') task = task.withFaceExpressions();
                const faces = await task;

                let m = { t: performance.now(), faces: faces.length };
                if (faces.length === 1) {
                    const { box } = faces[0].detection;
                    m = {
                        ...measure(faces[0].landmarks.positions, box, video.videoWidth, 1, video.videoHeight),
                        t: m.t,
                        light: this.brightness(video, box),
                        motion: this.motion(box, video),
                        smile: faces[0].expressions?.happy,
                    };
                } else {
                    this.prevBox = null;
                }

                const s = this.live.update(m);
                this.step = s.step;
                this.message = s.message;
                this.progress = s.progress;
                this.passedSteps = s.passed;

                if (s.justPassed) await this.passed(s.justPassed, video);
                if (s.step === 'failed') return this.fail('step_timeout');
                if (s.step === 'done') return this.capture(video);
            } catch (e) { /* a dropped frame — try the next one */ }

            this.frame = requestAnimationFrame(() => this.loop());
        },

        /** Mean brightness (0–255) of the face, from a tiny copy of it. */
        brightness(video, box) {
            this.lightCanvas ??= Object.assign(document.createElement('canvas'), { width: 24, height: 24 });
            const ctx = this.lightCanvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(video, box.x, box.y, box.width, box.height, 0, 0, 24, 24);
            const px = ctx.getImageData(0, 0, 24, 24).data;
            let sum = 0;
            for (let i = 0; i < px.length; i += 4) sum += 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
            return sum / (px.length / 4);
        },

        /** How far the face moved since the last frame, as a share of the frame width. */
        motion(box, video) {
            const c = { x: (box.x + box.width / 2) / video.videoWidth, y: (box.y + box.height / 2) / video.videoHeight };
            const moved = this.prevBox ? Math.hypot(c.x - this.prevBox.x, c.y - this.prevBox.y) : 0;
            this.prevBox = c;
            return moved;
        },

        /** A step passed: brief ✓, a light buzz, and one photo kept as evidence. */
        async passed(step, video) {
            this.tick = step;
            navigator.vibrate?.(40);
            setTimeout(() => { if (this.tick === step) this.tick = null; }, 700);
            const { file } = await grab(video, EVIDENCE_WIDTH, `liveness-${step}.jpg`, 0.8);
            if (file) this.evidence.push(file);
        },

        async capture(video) {
            const { file, url } = await grab(video, SELFIE_WIDTH, 'live-selfie.jpg', 0.85);
            this.selfie = file;
            this.reviewUrl = url;
            this.result = {
                method: 'live',
                steps: [...this.steps],
                passed: this.live.state.passed,
                step_ms: this.live.state.stepMs,
                issues: this.live.state.issues,
                mirrored: this.live.state.flip,
                total_ms: Date.now() - this.startedAt,
                started_at: this.startedIso,
                finished_at: new Date().toISOString(),
                model: MODEL,
                client: navigator.userAgent.slice(0, 300),
                consent: true,
            };
            navigator.vibrate?.([30, 40, 30]);
            this.stop();
            this.phase = 'review';
        },

        retake() {
            this.start();
        },

        /** Puts the selfie, the step photos and the summary into the form. */
        async usePhoto() {
            if (!this.selfie) return;
            const json = JSON.stringify(this.result);

            if (this.wire) {
                this.uploading = true;
                try {
                    const upload = (name, file) => new Promise((resolve, reject) => this.$wire.upload(name, file, resolve, reject));
                    const uploadMany = (name, files) => new Promise((resolve, reject) => this.$wire.uploadMultiple(name, files, resolve, reject));
                    await upload(this.wire.selfie, this.selfie);
                    await uploadMany(this.wire.frames, this.evidence);
                    this.$wire.set(this.wire.result, json, false);
                    this.$wire.set(this.wire.consent, true, false);
                } catch (e) {
                    this.uploading = false;
                    this.fail('upload');
                    return;
                }
                this.uploading = false;
            } else {
                if (this.selfieInput) {
                    const dt = new DataTransfer();
                    dt.items.add(this.selfie);
                    this.selfieInput.files = dt.files;
                    this.selfieInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                const framesDt = new DataTransfer();
                this.evidence.forEach((f) => framesDt.items.add(f));
                this.$refs.frames.files = framesDt.files;
                this.$refs.result.value = json;
            }

            this.preview = this.reviewUrl;
            this.status = 'passed';
            this.missing = false;
            this.phase = 'success';
            setTimeout(() => { if (this.phase === 'success') this.open = false; }, 1200);
        },

        fail(reason) {
            this.error = reason;
            this.phase = 'error';
            this.stop();
        },

        stop() {
            cancelAnimationFrame(this.frame);
            this.stream?.getTracks().forEach((t) => t.stop());
            this.stream = null;
        },

        close() {
            this.stop();
            this.open = false;
            if (!['success'].includes(this.phase)) this.phase = 'idle';
        },

        /** Instruction under the oval. */
        instruction(msgs, errs) {
            if (this.phase === 'error') return errs[this.error] ?? '';
            if (this.phase === 'starting') return msgs.starting;
            if (this.tick) return msgs.step_ok;
            if (this.phase === 'scanning') return msgs[this.message] ?? '';
            return '';
        },
    };
};
