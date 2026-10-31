// ID details check at registration (<x-id-check>), like GCash/bank e-KYC:
// when the front of the government ID is chosen, the text on it is read in
// the browser (Tesseract.js OCR, loaded on demand from jsDelivr — the photo
// never leaves the page) and the ID number and name typed on the form are
// compared with it (id-match.js). A number that doesn't match turns the ID
// number field red and stops the form; an unreadable photo must be retaken
// or sent for manual review. The admin re-runs the same check on the stored
// photo (AdminIdentityCheck), and that result is the one that counts.

import { checkIdNumber, checkName } from './id-match';

const VERSION = '5.1.1';
const LIBRARY_URL = `https://cdn.jsdelivr.net/npm/tesseract.js@${VERSION}/dist/tesseract.min.js`;
const WORKER_OPTIONS = {
    workerPath: `https://cdn.jsdelivr.net/npm/tesseract.js@${VERSION}/dist/worker.min.js`,
    corePath: `https://cdn.jsdelivr.net/npm/tesseract.js-core@${VERSION}`,
    langPath: 'https://cdn.jsdelivr.net/npm/@tesseract.js-data/eng/4.0.0_best_int',
};
const TARGET_SIDE = 1800;

let libraryPromise = null;
let workerPromise = null;

function loadLibrary() {
    if (window.Tesseract) return Promise.resolve(window.Tesseract);
    libraryPromise ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = LIBRARY_URL;
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.onload = () => (window.Tesseract ? resolve(window.Tesseract) : reject(new Error('OCR did not start')));
        script.onerror = () => { libraryPromise = null; reject(new Error('Could not load OCR')); };
        document.head.appendChild(script);
    });
    return libraryPromise;
}

async function getWorker() {
    const Tesseract = await loadLibrary();
    workerPromise ??= Tesseract.createWorker('eng', 1, WORKER_OPTIONS).catch((e) => { workerPromise = null; throw e; });
    return workerPromise;
}

/**
 * Image → canvas about 1800px on its long side, in grayscale with the
 * contrast stretched: phone photos of IDs are often small, dim or tinted,
 * and Tesseract reads clean dark-on-light text best.
 */
async function prepare(source) {
    let blob = source;
    if (typeof source === 'string') {
        const res = await fetch(source, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`Could not load the ID (${res.status})`);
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
        const scale = TARGET_SIDE / Math.max(img.naturalWidth, img.naturalHeight);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(img.naturalWidth * scale);
        canvas.height = Math.round(img.naturalHeight * scale);
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const data = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const px = data.data;
        let min = 255;
        let max = 0;
        for (let i = 0; i < px.length; i += 4) {
            const g = 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
            px[i] = g;
            if (g < min) min = g;
            if (g > max) max = g;
        }
        const range = Math.max(1, max - min);
        for (let i = 0; i < px.length; i += 4) {
            const v = ((px[i] - min) / range) * 255;
            px[i] = px[i + 1] = px[i + 2] = v;
        }
        ctx.putImageData(data, 0, 0);
        return canvas;
    } finally {
        URL.revokeObjectURL(url);
    }
}

/** Reads the text printed on an ID photo (File, Blob or same-origin URL). */
export async function readIdText(source) {
    const [worker, canvas] = await Promise.all([getWorker(), prepare(source)]);
    const { data } = await worker.recognize(canvas);
    return { text: data.text ?? '', confidence: data.confidence ?? 0 };
}

/** Start downloading the OCR engine early (e.g. when the form opens). */
export function warmUpOcr() {
    getWorker().catch(() => {});
}

window.smIdCheck = { readIdText, checkIdNumber, checkName, warmUpOcr };

const RED = ['border-danger-500', 'bg-danger-50', 'ring-2', 'ring-danger-200'];
const GREEN = ['border-success-500', 'ring-2', 'ring-success-200'];

/** Alpine component for <x-id-check> (same <form> as id_document, id_number and name). */
window.idCheck = function () {
    return {
        phase: 'idle', // idle | reading | done | failed
        text: '',
        number: { status: 'unchecked', candidates: [] },
        name: { status: 'unchecked', missing: [] },
        override: false,
        blocked: false,
        run: 0,
        // Declared so they stay on this component (see face-scan.js).
        idInput: null,
        numberInput: null,
        nameInput: null,

        init() {
            const form = this.$el.closest('form');
            if (!form) return;
            this.idInput = form.querySelector('input[name="id_document"]');
            this.numberInput = form.querySelector('input[name="id_number"]');
            this.nameInput = form.querySelector('input[name="name"]');

            this.idInput?.addEventListener('change', () => this.read());
            let timer;
            const later = () => { clearTimeout(timer); timer = setTimeout(() => this.evaluate(), 350); };
            this.numberInput?.addEventListener('input', later);
            this.nameInput?.addEventListener('input', later);

            form.addEventListener('submit', (e) => {
                if (this.mustStop()) {
                    e.preventDefault();
                    this.blocked = true;
                    this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        async read() {
            const file = this.idInput?.files?.[0];
            if (!file) return;

            const run = ++this.run;
            this.phase = 'reading';
            this.text = '';
            this.override = false;
            this.blocked = false;
            this.paint();
            try {
                const { text } = await readIdText(file);
                if (run !== this.run) return; // a newer photo was chosen
                this.text = text;
                this.phase = 'done';
                this.evaluate();
            } catch (e) {
                if (run !== this.run) return;
                this.phase = 'failed'; // offline, old phone… the admin checks by eye
                this.number = { status: 'unchecked', candidates: [] };
                this.name = { status: 'unchecked', missing: [] };
                this.paint();
            }
        },

        evaluate() {
            if (this.phase !== 'done') return;
            this.number = checkIdNumber(this.numberInput?.value ?? '', this.text);
            this.name = checkName(this.nameInput?.value ?? '', this.text);
            if (this.number.status === 'match') this.blocked = false;
            this.paint();
        },

        /** Red / green border on the ID number field itself. */
        paint() {
            const el = this.numberInput;
            if (!el) return;
            el.classList.remove(...RED, ...GREEN);
            const bad = this.phase === 'done' && (this.number.status === 'mismatch' || this.number.status === 'unreadable');
            if (bad) el.classList.add(...RED);
            if (this.phase === 'done' && this.number.status === 'match') el.classList.add(...GREEN);
            el.setAttribute('aria-invalid', bad ? 'true' : 'false');
        },

        mustStop() {
            if (this.phase === 'reading') return true;
            if (this.phase !== 'done') return false;
            if (this.number.status === 'mismatch' || this.number.status === 'too_short') return true;
            return this.number.status === 'unreadable' && !this.override;
        },

        /** Posted as id_ocr_status / id_name_status. */
        get numberStatus() {
            return this.phase === 'done' && this.number.status !== 'too_short' ? this.number.status : 'unchecked';
        },
        get nameStatus() {
            return this.phase === 'done' ? this.name.status : 'unchecked';
        },
    };
};
