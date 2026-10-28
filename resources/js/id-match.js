// ID details check — does the ID number (and name) typed on the sign-up form
// match what's printed on the uploaded ID? Pure functions over the text OCR
// read from the photo (id-check.js), so they're testable on their own
// (tests/js/id-match.test.mjs). Same idea as GCash/bank e-KYC.
//
// OCR misreads look-alike characters (0/O, 1/I/L, 5/S, 8/B, 2/Z), so the ID
// number is compared after folding those together, ignoring spaces, dashes
// and line breaks, and allowing about one misread character per 8.

const DIGIT_LOOKALIKES = { O: '0', Q: '0', D: '0', I: '1', L: '1', '|': '1', '!': '1', Z: '2', S: '5', B: '8', G: '6' };
const LETTER_LOOKALIKES = { 0: 'O', 1: 'I', 5: 'S', 8: 'B', 2: 'Z', 6: 'G' };

/** Name particles that may or may not be printed on the card. */
const NAME_PARTICLES = new Set(['DE', 'DEL', 'DELA', 'DELOS', 'DE LA', 'LA', 'LAS', 'LOS', 'SAN', 'STA', 'STO', 'JR', 'SR', 'II', 'III', 'IV', 'MA']);

const stripAccents = (s) => String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '');

/** "1234-5678 9O12" → "123456789012" (look-alikes folded, separators dropped). */
export function canonNumber(value) {
    return stripAccents(value).toUpperCase()
        .split('')
        .map((c) => DIGIT_LOOKALIKES[c] ?? c)
        .join('')
        .replace(/[^A-Z0-9]/g, '');
}

/** Smallest edit distance between `pattern` and any substring of `text`. */
export function bestSubstringDistance(pattern, text) {
    const n = pattern.length;
    let prev = new Array(text.length + 1).fill(0); // a match may start anywhere
    for (let i = 1; i <= n; i++) {
        const cur = new Array(text.length + 1);
        cur[0] = i;
        for (let j = 1; j <= text.length; j++) {
            const cost = pattern[i - 1] === text[j - 1] ? 0 : 1;
            cur[j] = Math.min(prev[j - 1] + cost, prev[j] + 1, cur[j - 1] + 1);
        }
        prev = cur;
    }
    return Math.min(...prev);
}

/** Number-looking runs in the OCR text, longest first — shown as "your ID says…". */
export function candidateNumbers(text) {
    // Digits with spaces/dashes, optionally a short letter prefix/suffix
    // (passports "P1234567A", licenses "N01-23-456789").
    const runs = stripAccents(text).toUpperCase().match(/[A-Z]{0,2}\d[\d\- ]{4,}\d[A-Z]?/g) ?? [];
    return [...new Set(runs.map((r) => r.trim().replace(/\s{2,}/g, ' ')))]
        .filter((r) => (r.match(/\d/g) ?? []).length >= 6)
        .sort((a, b) => (b.match(/\d/g) ?? []).length - (a.match(/\d/g) ?? []).length)
        .slice(0, 3);
}

/**
 * @returns {{status: 'match'|'mismatch'|'unreadable'|'too_short', distance: ?number, candidates: string[]}}
 *   unreadable = the photo has too few readable digits to judge.
 */
export function checkIdNumber(typed, ocrText) {
    const target = canonNumber(typed);
    const haystack = canonNumber(ocrText);
    const candidates = candidateNumbers(ocrText);

    if (target.length < 4) return { status: 'too_short', distance: null, candidates };
    // Count real digits on the photo — folded look-alikes would turn plain
    // words like "PHILIPPINES" into digits.
    if ((stripAccents(ocrText).match(/\d/g) ?? []).length < 6) return { status: 'unreadable', distance: null, candidates };

    const distance = haystack.includes(target) ? 0 : bestSubstringDistance(target, haystack);
    const allowed = Math.max(1, Math.floor(target.length / 8));

    return { status: distance <= allowed ? 'match' : 'mismatch', distance, candidates };
}

const nameWords = (s, { fold } = {}) => stripAccents(s).toUpperCase()
    .split('')
    .map((c) => (fold ? LETTER_LOOKALIKES[c] ?? c : c))
    .join('')
    .replace(/[^A-Z\s]/g, ' ')
    .split(/\s+/)
    .filter(Boolean);

function levenshtein(a, b) {
    const dp = Array.from({ length: b.length + 1 }, (_, j) => j);
    for (let i = 1; i <= a.length; i++) {
        let diag = dp[0];
        dp[0] = i;
        for (let j = 1; j <= b.length; j++) {
            const tmp = dp[j];
            dp[j] = Math.min(dp[j] + 1, dp[j - 1] + 1, diag + (a[i - 1] === b[j - 1] ? 0 : 1));
            diag = tmp;
        }
    }
    return dp[b.length];
}

/**
 * Every real word of the typed name (3+ letters, not "de/dela/jr…") must be
 * printed on the ID — in any order, since IDs print "SURNAME, GIVEN NAME".
 * Long words may have one misread letter.
 *
 * @returns {{status: 'match'|'mismatch'|'unreadable', missing: string[]}}
 */
export function checkName(typed, ocrText) {
    const required = nameWords(typed).filter((w) => w.length >= 3 && !NAME_PARTICLES.has(w));
    const printed = nameWords(ocrText, { fold: true });

    if (printed.join('').length < 8) return { status: 'unreadable', missing: required };
    if (required.length === 0) return { status: 'match', missing: [] };

    const missing = required.filter((word) => !printed.some((p) => p === word || (word.length >= 5 && Math.abs(p.length - word.length) <= 1 && levenshtein(p, word) <= 1)));

    return { status: missing.length === 0 ? 'match' : 'mismatch', missing };
}
