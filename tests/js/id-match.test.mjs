// Tests for the ID details check rules (resources/js/id-match.js).
// Run: node --test tests/js/id-match.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { canonNumber, checkIdNumber, checkName, candidateNumbers } from '../../resources/js/id-match.js';

// What OCR typically returns for the front of a PhilSys ID.
const PHILSYS = `REPUBLIKA NG PILIPINAS
Republic of the Philippines
PAMBANSANG PAGKAKAKILANLAN
Philippine Identification Card
1234-5678-9012-3456
Apelyido/Last Name
DELA CRUZ
Mga Pangalan/Given Names
JUAN MIGUEL
Gitnang Apelyido/Middle Name
SANTOS
Petsa ng Kapanganakan/Date of Birth
JANUARY 01, 1990`;

test('the typed number matches however it is spaced or dashed', () => {
    assert.equal(checkIdNumber('1234 5678 9012 3456', PHILSYS).status, 'match');
    assert.equal(checkIdNumber('1234567890123456', PHILSYS).status, 'match');
    assert.equal(checkIdNumber('1234-5678-9012-3456', PHILSYS).status, 'match');
});

test('a different number is a mismatch', () => {
    const r = checkIdNumber('9999-1111-2222-3333', PHILSYS);
    assert.equal(r.status, 'mismatch');
    assert.deepEqual(r.candidates, ['1234-5678-9012-3456']);
});

test('a few wrong digits are a mismatch; an OCR misread or two in a long number is tolerated', () => {
    assert.equal(checkIdNumber('1234-5678-9012-3457', PHILSYS).status, 'match', 'one edit allowed per 8 characters');
    assert.equal(checkIdNumber('1234-5678-9099-3499', PHILSYS).status, 'mismatch');
    // OCR read O for 0 and S for 5:
    assert.equal(checkIdNumber('N01-23-456789', "DRIVER'S LICENSE NO1-23-4S6789").status, 'match');
});

test('letters in passport and license numbers are compared too', () => {
    assert.equal(checkIdNumber('P1234567A', 'PASAPORTE / PASSPORT No. P1234567A').status, 'match');
    assert.equal(checkIdNumber('P7654321B', 'PASAPORTE / PASSPORT No. P1234567A').status, 'mismatch');
});

test('a blurry photo with no readable number is unreadable, not a mismatch', () => {
    assert.equal(checkIdNumber('1234-5678-9012', 'REPUBLIC OF THE PHILIPPINES ~~ ### ..').status, 'unreadable');
    assert.equal(checkIdNumber('12', PHILSYS).status, 'too_short');
});

test('the name matches in any order, with accents and middle names optional', () => {
    assert.equal(checkName('Juan Dela Cruz', PHILSYS).status, 'match');
    assert.equal(checkName('Juan Miguel Santos Dela Cruz', PHILSYS).status, 'match');
    assert.equal(checkName('juan dela cruz jr.', PHILSYS).status, 'match');
    assert.equal(checkName('Juán Dela Crúz', PHILSYS).status, 'match');
});

test('a different person’s name is a mismatch and says what is missing', () => {
    const r = checkName('Pedro Penduko', PHILSYS);
    assert.equal(r.status, 'mismatch');
    assert.deepEqual(r.missing, ['PEDRO', 'PENDUKO']);
});

test('one misread letter in a long name is tolerated', () => {
    assert.equal(checkName('Miguel Santos', PHILSYS.replace('MIGUEL', 'M1GUEL')).status, 'match');
    assert.equal(checkName('Santos', PHILSYS.replace('SANTOS', 'SANT0S')).status, 'match');
});

test('helpers', () => {
    assert.equal(canonNumber(' 12O4-S6 '), '120456');
    assert.deepEqual(candidateNumbers('ID NO 0111-2345678-9 ISSUED 2020'), ['0111-2345678-9']);
});
