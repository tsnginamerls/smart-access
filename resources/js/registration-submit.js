// Registration progress screen. Instead of a blank wait after "Create
// account" (photos can take a while on mobile data), the form is sent with
// XMLHttpRequest and a dialog shows each stage:
//   1. sending the details and photos — with an upload percentage,
//   2. checking the details (server-side validation, duplicates),
//   3. "Account created!" — then the new account's page opens.
// The server answers JSON {ok, redirect} for this request (header
// X-Registration-Submit, WebAuthController::registrationResponse): on an error
// it has already saved the messages, typed values and photos
// (RegistrationUploads), so the form page it points to shows them.
//
// It runs last: any check on the form that stopped the submit (face scan,
// face check, ID check, photos still shrinking) wins, and without this script
// (or XHR) the form simply posts as before. Texts: window.smRegisterText.

const text = (key) => window.smRegisterText?.[key] ?? '';

function dialog() {
    const el = document.querySelector('[data-register-progress]');
    if (!el) return null;
    const q = (sel) => el.querySelector(sel);

    const setStep = (name, state) => {
        const li = q(`[data-progress-step="${name}"]`);
        if (!li) return;
        li.dataset.state = state;
        const dot = li.querySelector('[data-step-dot]');
        if (state === 'done') dot.textContent = '✓';
    };

    return {
        open() {
            el.hidden = false;
            document.body.style.overflow = 'hidden';
            ['upload', 'check', 'done'].forEach((s, i) => {
                const li = q(`[data-progress-step="${s}"]`);
                li.dataset.state = 'pending';
                li.querySelector('[data-step-dot]').textContent = String(i + 1);
            });
            q('[data-progress-message]').hidden = true;
            q('[data-progress-actions]').hidden = true;
            q('[data-progress-taken]').hidden = true;
            q('[data-progress-heading]').textContent = text('title');
            q('[data-progress-sub]').textContent = text('keep_open');
            q('ol').hidden = false;
            q('[data-progress-bar]').parentElement.hidden = false;
            this.percent(0);
            this.icon('spin');
            setStep('upload', 'active');
        },
        close() {
            el.hidden = true;
            document.body.style.overflow = '';
        },
        percent(p) {
            const value = Math.max(0, Math.min(100, Math.round(p)));
            q('[data-progress-bar]').style.width = `${value * 0.8}%`; // the last 20% is the server's part
            const label = q('[data-progress-percent]');
            if (label) label.textContent = value ? `${value}%` : '';
        },
        checking() {
            setStep('upload', 'done');
            setStep('check', 'active');
            q('[data-progress-bar]').style.width = '90%';
        },
        created() {
            setStep('upload', 'done');
            setStep('check', 'done');
            setStep('done', 'done');
            q('[data-progress-bar]').style.width = '100%';
            q('[data-progress-bar]').classList.replace('bg-brand-500', 'bg-success-500');
            this.icon('ok');
            this.message(text('opening'));
        },
        icon(kind) {
            const box = q('[data-progress-icon]');
            box.className = 'w-12 h-12 rounded-full flex items-center justify-center shrink-0 text-xl font-black ' + ({
                spin: 'bg-brand-100 text-brand-600',
                ok: 'bg-success-100 text-success-700',
                warn: 'bg-warning-100 text-warning-800',
                error: 'bg-danger-100 text-danger-700',
            })[kind];
            box.innerHTML = kind === 'spin'
                ? '<span class="w-6 h-6 rounded-full border-[3px] border-current border-t-transparent animate-spin"></span>'
                : (kind === 'ok' ? '✓' : '!');
        },
        message(msg) {
            const p = q('[data-progress-message]');
            p.textContent = msg;
            p.hidden = !msg;
        },
        /** Details another account already uses: list them and let the person choose. */
        taken(list, { fix }) {
            this.icon('warn');
            q('[data-progress-heading]').textContent = text('not_yet');
            q('[data-progress-sub]').textContent = text('not_yet_sub');
            q('ol').hidden = true;
            q('[data-progress-bar]').parentElement.hidden = true;
            this.message('');
            const ul = q('[data-taken-list]');
            ul.replaceChildren(...list.map((item) => {
                const li = document.createElement('li');
                li.className = 'rounded-xl border border-danger-100 bg-danger-50 px-3 py-2';
                const label = document.createElement('span');
                label.className = 'block text-[11px] font-semibold uppercase tracking-wide text-danger-700';
                label.textContent = item.label;
                const value = document.createElement('span');
                value.className = 'block text-sm font-semibold text-stone-900 break-all';
                value.textContent = item.value;
                const note = document.createElement('span');
                note.className = 'block text-[11px] text-stone-500';
                note.textContent = text('taken_used');
                li.append(label, value, note);
                return li;
            }));
            q('[data-progress-taken]').hidden = false;
            q('[data-taken-fix]').onclick = fix;
        },
        failed(msg, { retry, close }) {
            this.icon('error');
            this.message(msg);
            const actions = q('[data-progress-actions]');
            actions.hidden = false;
            q('[data-progress-retry]').onclick = retry;
            q('[data-progress-close]').onclick = close;
        },
    };
}

function send(form, ui) {
    ui.open();
    let leaving = false;
    const guard = (e) => { if (!leaving) { e.preventDefault(); e.returnValue = ''; } };
    window.addEventListener('beforeunload', guard);
    const go = (url, delay) => {
        leaving = true;
        window.removeEventListener('beforeunload', guard);
        setTimeout(() => window.location.assign(url), delay);
    };
    const fail = (msg) => {
        window.removeEventListener('beforeunload', guard);
        ui.failed(msg, {
            retry: () => send(form, ui),
            close: () => ui.close(),
        });
    };

    const xhr = new XMLHttpRequest();
    xhr.open('POST', form.action);
    xhr.setRequestHeader('X-Registration-Submit', '1');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.upload.onprogress = (e) => { if (e.lengthComputable) ui.percent((e.loaded / e.total) * 100); };
    xhr.upload.onload = () => ui.checking();

    xhr.onload = () => {
        let data = null;
        try { data = JSON.parse(xhr.responseText); } catch { /* not JSON */ }

        if (data?.redirect) {
            if (data.ok) {
                ui.created();
                go(data.redirect, 900);
            } else if (data.taken?.length) {
                // Stop here and say exactly what's taken; the form (with the
                // errors, values and kept photos) opens when they choose.
                window.removeEventListener('beforeunload', guard);
                ui.taken(data.taken, { fix: () => go(data.redirect, 0) });
            } else {
                ui.icon('warn');
                ui.message(text('fix'));
                go(data.redirect, 1600);
            }
            return;
        }

        // Followed a redirect to a page (e.g. the "files too big" notice).
        if (xhr.status === 200 && xhr.responseURL && xhr.responseURL !== window.location.href) {
            go(xhr.responseURL, 0);
            return;
        }

        // 419 (the page sat open too long), 429, 5xx…
        fail(data?.message && xhr.status === 429 ? data.message : text('error'));
    };
    xhr.onerror = () => fail(navigator.onLine === false ? text('offline') : text('error'));
    xhr.ontimeout = xhr.onerror;

    xhr.send(new FormData(form));
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-registration-form')) return;
    if (e.defaultPrevented) return; // a check on the form stopped it — leave it be
    if (!('FormData' in window) || !('XMLHttpRequest' in window)) return;

    const ui = dialog();
    if (!ui) return;

    e.preventDefault();
    send(form, ui);
});
