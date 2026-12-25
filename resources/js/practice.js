// Practice questions: instant feedback in the browser.
// App\Support\PracticeAnswer does exactly the same on the server, which
// answers when this script is not running. Nothing is sent from here.

const BANGLA_ZERO = 0x09e6;

/** A typed number in canonical English digits, or null if not a number. */
export function normalise(value) {
    let text = '';
    for (const ch of String(value)) {
        const code = ch.codePointAt(0);
        text += code >= BANGLA_ZERO && code <= BANGLA_ZERO + 9 ? String(code - BANGLA_ZERO) : ch;
    }
    text = text.replace(/[\s,]+/gu, '');

    const match = /^(\d+)(?:\.(\d+))?$/.exec(text);
    if (!match) return null;

    const whole = match[1].replace(/^0+/, '') || '0';
    const fraction = (match[2] ?? '').replace(/0+$/, '');
    return fraction === '' ? whole : `${whole}.${fraction}`;
}

/**
 * question: { kind: 'choice', options: [{ correct }] } or
 *           { kind: 'number', answer, mistakes: [{ value }] }
 * Returns { correct, show } or null when the answer can't belong to it.
 */
export function check(question, given) {
    given = String(given);

    if (question.kind === 'choice') {
        const options = question.options ?? [];
        if (!/^\d{1,2}$/.test(given) || options[Number(given)] === undefined) return null;
        return options[Number(given)].correct === true
            ? { correct: true, show: 'right' }
            : { correct: false, show: `option-${Number(given)}` };
    }

    if (question.kind === 'number') {
        const value = normalise(given);
        if (value === null) return { correct: false, show: 'invalid' };
        if (value === normalise(question.answer ?? '')) return { correct: true, show: 'right' };
        const index = (question.mistakes ?? []).findIndex((m) => value === normalise(m.value ?? ''));
        return index >= 0 ? { correct: false, show: `mistake-${index}` } : { correct: false, show: 'hint' };
    }

    return null;
}

/** Reads a question back from the form the server rendered. */
function questionFrom(form) {
    if (form.dataset.kind === 'choice') {
        const correct = Number(form.dataset.correct);
        const count = form.querySelectorAll('input[name="answer"]').length;
        return { kind: 'choice', options: Array.from({ length: count }, (_, i) => ({ correct: i === correct })) };
    }
    return {
        kind: 'number',
        answer: form.dataset.answer,
        mistakes: Array.from(form.querySelectorAll('[data-mistake]'), (el) => ({ value: el.dataset.mistake })),
    };
}

function wire(form) {
    const question = questionFrom(form);
    let tries = Number(form.elements.tries?.value ?? 0);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const field = form.elements.answer;
        const given = field instanceof RadioNodeList || field?.type === 'radio'
            ? (form.querySelector('input[name="answer"]:checked')?.value ?? '')
            : (field?.value ?? '');
        if (given === '') return;

        const result = check(question, given);
        if (result === null) return;
        if (!result.correct && result.show !== 'invalid') tries += 1;

        for (const el of form.querySelectorAll('[data-feedback]')) {
            el.hidden = el.dataset.feedback !== result.show;
        }
        const solution = form.querySelector('[data-solution]');
        if (solution) solution.hidden = result.correct || tries < 2;
        if (form.elements.tries) form.elements.tries.value = String(tries);
        if (result.correct) {
            // progress.js listens, when the page loads it.
            form.dispatchEvent(new CustomEvent('practice:right', { bubbles: true, detail: { key: form.elements.question.value } }));
        }
    });
}

if (typeof document !== 'undefined') {
    for (const form of document.querySelectorAll('form[data-practice]')) wire(form);
}
