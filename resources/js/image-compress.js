// Downscales large photos (typically straight-from-camera, which can be
// 10-20MB+ on modern phones) before they're submitted, on any
// <input type="file" data-compress> element. Two real problems this
// targets: low-end/low-memory phones failing to even hold a full-res photo
// in memory during upload, and slow rural connections timing out on a
// multi-megabyte upload for what only needs to be legible to an admin
// reviewer. Falls back to the original file untouched on any error --
// never blocks the user from submitting.

const MAX_DIMENSION = 1920;
const JPEG_QUALITY = 0.82;
const COMPRESS_THRESHOLD_BYTES = 1.5 * 1024 * 1024;

async function compressImageFile(file) {
    if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;
    if (file.size <= COMPRESS_THRESHOLD_BYTES) return file;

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
        if (!blob || blob.size >= file.size) return file;

        const newName = file.name.replace(/\.\w+$/, '') + '.jpg';
        return new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() });
    } catch (e) {
        console.warn('Image compression skipped, using original file:', e);
        return file;
    }
}

document.addEventListener('change', async (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-compress')) return;
    if (!input.files || input.files.length === 0) return;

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
});
