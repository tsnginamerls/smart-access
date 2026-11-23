// After a registration error, puts the photos kept by the server
// (App\Support\RegistrationUploads) back into the same file inputs, so the
// person only fixes the field that was wrong — no choosing the ID photos and
// permits again, no second face scan.
//
// The page sets window.smRegistrationRestore = { files: { field: [{url, name, type}] },
// livenessResult } (partials/registration-restore). Each file is fetched from
// the session-bound route and set with DataTransfer, then a `change` event
// runs everything that listens to the input (ID details check, face check,
// file-name labels). The selfie and its scan photos go to the live face scan
// component, which shows the scan as done ('sm-restore-face-scan').

async function toFile(entry) {
    const res = await fetch(entry.url, { credentials: 'same-origin' });
    if (!res.ok) throw new Error(`Could not reload ${entry.name} (${res.status})`);
    const blob = await res.blob();
    return new File([blob], entry.name, { type: entry.type || blob.type, lastModified: Date.now() });
}

async function restore() {
    const data = window.smRegistrationRestore;
    if (!data?.files) return;

    const form = document.querySelector('form[data-registration-form]');
    if (!form) return;

    const restored = [];
    // The ID first, so the face check has both photos once the selfie arrives.
    const order = ['id_document', 'id_document_back', 'avatar', 'dti_cert', 'sanitary_permit', 'barangay_clearance'];
    for (const field of order) {
        const entry = data.files[field]?.[0];
        const input = form.querySelector(`input[type=file][name="${field}"]`);
        if (!entry || !input || input.files?.length) continue;
        try {
            const dt = new DataTransfer();
            dt.items.add(await toFile(entry));
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            restored.push(field);
        } catch (e) {
            console.warn(e);
        }
    }

    if (data.files.selfie?.[0] && data.files.liveness_frames?.length) {
        try {
            const selfie = await toFile(data.files.selfie[0]);
            const frames = await Promise.all(data.files.liveness_frames.map(toFile));
            window.dispatchEvent(new CustomEvent('sm-restore-face-scan', {
                detail: { selfie, frames, result: data.livenessResult || null },
            }));
            restored.push('selfie');
        } catch (e) {
            console.warn(e);
        }
    }

    if (restored.length) {
        document.querySelector('[data-restored-note]')?.removeAttribute('hidden');
    }
}

// After Alpine has started the form's components (their listeners must exist).
document.addEventListener('alpine:initialized', () => setTimeout(restore, 0));
