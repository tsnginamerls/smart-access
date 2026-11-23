// Downscales large photos (typically straight-from-camera, which can be
// 10-20MB+ on modern phones) before they're submitted, on any
// <input type="file" data-compress> element. Two real problems this
// targets: low-end/low-memory phones failing to even hold a full-res photo
// in memory during upload, and slow rural connections timing out on a
// multi-megabyte upload for what only needs to be legible to an admin
// reviewer. Falls back to the original file untouched on any error.
//
// Registration also relies on it to never send a file the server will
// refuse (registration used to fail for people whose phone photos were too
// big — every photo was over the limit, or the whole form was):
//   - iPhone HEIC/HEIF photos are always converted to JPEG when the browser
//     can decode them (Safari can); when it can't, the person is told to
//     choose a JPG/PNG right away instead of after submitting;
//   - a file still over the limit (data-max-kb, default 5120) gets a message
//     under the input;
//   - the form waits for photos still being shrunk instead of sending the
//     originals (texts from window.smUploadText, set by partials/upload-text).

const MAX_DIMENSION = 1920;
const JPEG_QUALITY = 0.82;
const COMPRESS_THRESHOLD_BYTES = 1.5 * 1024 * 1024;
const HEIC = /^image\/hei[cf]/i;

const pending = new Set();
const text = (key) => window.smUploadText?.[key] ?? '';

function isHeic(file) {
    return HEIC.test(file.type) || /\.hei[cf]$/i.test(file.name);
}

async function compressImageFile(file) {
    if (!file.type.startsWith('image/') && !isHeic(file)) return file;
    if (file.type === 'image/gif') return file;
    if (file.size <= COMPRESS_THRESHOLD_BYTES && !isHeic(file)) return file;

    try {
        let bitmap;
        if ('createImageBitmap' in window) {
            // Ask the browser to decode+resize in one step where supported --
            // avoids ever holding a full-resolution decode in memory, which
            // is the actual crash risk on low-end phones with a 12MP+ photo.
            const probe = await createImageBitmap(file);
            const scale = Math.min(1, MAX_DIMENSION / Math.max(probe.width, probe.height));
            const targetW = Math.max(1, Math.round(probe.width * scale));
            const targetH = Math.max(1, Math.round(probe.height * scale));
            probe.close?.();
            bitmap = await createImageBitmap(file, { resizeWidth: targetW, resizeHeight: targetH, resizeQuality: 'medium' });
        } else {
            bitmap = await new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = URL.createObjectURL(file);
            });
        }

        const scale = Math.min(1, MAX_DIMENSION / Math.max(bitmap.width, bitmap.height));
        const width = Math.max(1, Math.round(bitmap.width * scale));
        const height = Math.max(1, Math.round(bitmap.height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close?.();

        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));
        // A HEIC must become a JPEG even if it gets bigger: the server only takes JPG/PNG.
        if (!blob || (blob.size >= file.size && !isHeic(file))) return file;

        const newName = file.name.replace(/\.\w+$/, '') + '.jpg';
        return new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() });
    } catch (e) {
        console.warn('Image compression skipped, using original file:', e);
        return file;
    }
}

/** A short message under the input (inputs are often visually hidden, so no browser bubble). */
function showProblem(input, message) {
    const holder = input.closest('label') ?? input;
    let note = holder.parentElement?.querySelector(':scope > .sm-upload-problem');
    if (!message) {
        note?.remove();
        input.removeAttribute('data-upload-problem');
        return;
    }
    if (!note) {
        note = document.createElement('p');
        note.className = 'sm-upload-problem text-[11px] font-medium text-danger-600 mt-1';
        note.setAttribute('role', 'alert');
        holder.insertAdjacentElement('afterend', note);
    }
    note.textContent = message;
    input.setAttribute('data-upload-problem', '1');
}

async function processInput(input) {
    const original = input.files[0];
    const processed = await compressImageFile(original);

    if (processed !== original) {
        const dt = new DataTransfer();
        dt.items.add(processed);
        input.files = dt.files;

        const targetId = input.dataset.nameTarget;
        const nameEl = targetId ? document.getElementById(targetId) : null;
        if (nameEl) nameEl.textContent = processed.name;
    }

    const maxKb = Number(input.dataset.maxKb || 5120);
    if (isHeic(processed)) {
        showProblem(input, text('heic'));
    } else if (processed.size > maxKb * 1024) {
        showProblem(input, text('too_large').replace(':mb', String(Math.round(maxKb / 1024))));
    } else {
        showProblem(input, '');
    }
}

document.addEventListener('change', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-compress')) return;
    if (!input.files || input.files.length === 0) {
        showProblem(input, '');
        return;
    }

    const job = processInput(input).finally(() => pending.delete(job));
    pending.add(job);
});

// Don't send the form while photos are still being shrunk, or with a file
// the server will refuse — wait (then send) or point at the problem.
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.querySelector('input[type=file][data-compress]')) return;

    const problem = form.querySelector('input[data-upload-problem]');
    if (problem) {
        e.preventDefault();
        e.stopImmediatePropagation();
        (problem.closest('label') ?? problem.parentElement)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    if (pending.size > 0) {
        e.preventDefault();
        e.stopImmediatePropagation();
        const button = form.querySelector('[type=submit]');
        const label = button?.innerHTML;
        if (button) {
            button.disabled = true;
            button.textContent = text('wait');
        }
        await Promise.allSettled([...pending]);
        if (button) {
            button.disabled = false;
            button.innerHTML = label;
        }
        form.requestSubmit(button ?? undefined);
    }
}, true);
