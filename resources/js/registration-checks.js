// Live "already registered?" checks on the registration forms: after someone
// types their full name, mobile number, email or ID number (on leaving the field, or a
// short pause), the server checks it with the same rules as the final submit
// (WebAuthController::registerCheck — format, email typos, and whether another
// account already uses it) and a warning appears under the field right away,
// before any photos are uploaded. It never blocks the form by itself; the
// server checks everything again on submit.

const FIELDS = ['name', 'phone', 'email', 'id_number'];
const MIN_LENGTH = { name: 5, phone: 10, email: 5, id_number: 4 };

/** The note goes after the input — or after its wrapper when that wrapper positions an icon. */
function noteFor(input) {
    const anchor = input.parentElement?.classList.contains('relative') ? input.parentElement : input;
    let note = anchor.nextElementSibling?.hasAttribute('data-live-check') ? anchor.nextElementSibling : null;
    if (!note) {
        note = document.createElement('p');
        note.setAttribute('data-live-check', '');
        note.setAttribute('role', 'status');
        note.className = 'mt-1 text-[11px] font-medium leading-snug';
        note.hidden = true;
        anchor.insertAdjacentElement('afterend', note);
    }
    return note;
}

function show(input, message) {
    const note = noteFor(input);
    note.hidden = !message;
    note.textContent = message ? `⚠️ ${message}` : '';
    note.className = 'mt-1 text-[11px] font-medium leading-snug text-warning-800';
    input.classList.toggle('!border-warning-400', !!message);
    input.toggleAttribute('data-live-warning', !!message);

    // A taken name offers "I'm a different person with the same name".
    if (input.name === 'name') {
        const box = input.form?.querySelector('[data-name-different]');
        if (box) {
            box.classList.toggle('hidden', !message && !box.querySelector('input').checked);
            box.classList.toggle('flex', !!message || box.querySelector('input').checked);
        }
    }
}

function watch(form) {
    const role = form.dataset.registrationForm === 'seller' ? 'seller' : 'buyer';
    const token = form.querySelector('input[name=_token]')?.value;
    const url = window.smRegisterCheckUrl;
    if (!url || !token) return;

    FIELDS.forEach((field) => {
        const input = form.querySelector(`input[name="${field}"]`);
        if (!input) return;
        let timer = null;
        let last = null;
        let seq = 0;

        const check = async () => {
            const value = input.value.trim();
            if (value === last) return;
            last = value;
            if (value.replace(/\s/g, '').length < MIN_LENGTH[field]) {
                show(input, null);
                return;
            }
            const mine = ++seq;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ field, value, role }),
                });
                if (!res.ok || mine !== seq) return; // throttled/offline: stay quiet, the submit checks again
                const data = await res.json();
                show(input, data.ok ? null : data.message);
            } catch {
                /* offline — the submit checks again */
            }
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(check, 700);
        });
        input.addEventListener('blur', () => {
            clearTimeout(timer);
            check();
        });
        // A value brought back after an error is checked straight away.
        if (input.value.trim() !== '') check();
    });
}

const start = () => document.querySelectorAll('form[data-registration-form]').forEach(watch);
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
