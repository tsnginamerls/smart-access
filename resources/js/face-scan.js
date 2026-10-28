// Live face scan at registration (<x-face-scan>): the front camera opens in
// the page, the person blinks and turns their head both ways (liveness.js),
// and the selfie is taken automatically while they look straight at the
// camera. The photo goes into the form's normal `selfie` file input, so the
// face-vs-ID check (face-match.js → <x-face-check>) and the upload work as
// before. It's the only way to give the selfie: the form isn't sent until
// the scan has passed, and the server requires liveness_status = passed.

import { loadModels } from './face-match';
import { createLiveness, measure } from './liveness';

const SCAN_TIMEOUT_MS = 90_000;

window.faceScan = function () {
    return {
        open: false,
        phase: 'idle',       // idle | starting | scanning | done | error
        step: 'position',    // liveness.js step
        message: 'position', // liveness.js message → identity.scan_msg_*
        error: '',           // denied | no_camera | timeout
        status: 'not_done',  // posted as liveness_status
        preview: null,
        missing: false,      // tried to submit without a passed scan
        stream: null,
        frame: null,
        settingFile: false,

        init() {
            const form = this.$el.closest('form');
            this.input = form?.querySelector('input[name="selfie"]');
            form?.addEventListener('submit', (e) => {
                if (this.status !== 'passed') {
                    e.preventDefault();
                    this.missing = true;
                    this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
            // A selfie picked by hand after a scan replaces the scanned one.
            this.input?.addEventListener('change', () => {
                if (!this.settingFile) {
                    this.status = 'not_done';
                    this.preview = null;
                    if (this.phase === 'done') this.phase = 'idle';
                }
            });
        },

        async start() {
            this.open = true;
            this.phase = 'starting';
            this.error = '';
            this.step = 'position';
            this.message = 'position';

            if (!navigator.mediaDevices?.getUserMedia) {
                this.fail('no_camera');
                return;
            }

            try {
                const [faceapi, stream] = await Promise.all([
                    loadModels(),
                    navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                        audio: false,
                    }),
                ]);
                if (!this.open) { stream.getTracks().forEach((t) => t.stop()); return; }

                this.faceapi = faceapi;
                this.stream = stream;
                const video = document.getElementById('face-scan-video'); // teleported to <body>
                video.srcObject = stream;
                await video.play();

                this.live = createLiveness();
                this.startedAt = Date.now();
                this.phase = 'scanning';
                this.loop();
            } catch (e) {
                this.fail(e?.name === 'NotAllowedError' || e?.name === 'SecurityError' ? 'denied' : 'no_camera');
            }
        },

        async loop() {
            if (this.phase !== 'scanning') return;
            if (Date.now() - this.startedAt > SCAN_TIMEOUT_MS) {
                this.fail('timeout');
                return;
            }

            const video = document.getElementById('face-scan-video'); // teleported to <body>
            try {
                const faces = await this.faceapi
                    .detectAllFaces(video, new this.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
                    .withFaceLandmarks();
                const m = faces.length === 1
                    ? measure(faces[0].landmarks.positions, faces[0].detection.box, video.videoWidth, 1)
                    : { faces: faces.length };
                const s = this.live.update(m);
                this.step = s.step;
                this.message = s.message;

                if (s.step === 'done') {
                    await this.capture(video);
                    return;
                }
            } catch (e) { /* a dropped frame — try the next one */ }

            this.frame = requestAnimationFrame(() => this.loop());
        },

        /** Takes the selfie from the camera and puts it in the form's selfie input. */
        async capture(video) {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            this.preview = canvas.toDataURL('image/jpeg', 0.7);

            if (blob && this.input) {
                const dt = new DataTransfer();
                dt.items.add(new File([blob], 'live-selfie.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                this.settingFile = true;
                this.input.files = dt.files;
                this.input.dispatchEvent(new Event('change', { bubbles: true }));
                this.settingFile = false;
            }

            this.status = 'passed';
            this.missing = false;
            this.phase = 'done';
            this.stop();
            setTimeout(() => { this.open = false; }, 1200);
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
            if (this.phase !== 'done') this.phase = 'idle';
        },

        stepIndex() {
            return ['position', 'blink', 'turn', 'center', 'done'].indexOf(this.step);
        },
    };
};
