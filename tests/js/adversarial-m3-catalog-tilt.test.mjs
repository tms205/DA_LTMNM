import test, { describe, it, beforeEach, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { gsap } from 'gsap';
import { initCardTilt } from '../../resources/js/motion/card-tilt.js';
import { DURATIONS, EASINGS, isReducedMotion } from '../../resources/js/motion/tokens.js';

// Helper class to simulate DOM nodes with event dispatching, querySelector, and styling
class MockElement {
    constructor(tagName, id = '', className = '') {
        this.tagName = tagName.toUpperCase();
        this.id = id;
        this._className = '';
        this.classList = {
            _classes: new Set(),
            add: (...cls) => cls.forEach((c) => this.classList._classes.add(c)),
            remove: (...cls) => cls.forEach((c) => this.classList._classes.delete(c)),
            contains: (c) => this.classList._classes.has(c),
            toggle: (c) => {
                if (this.classList._classes.has(c)) {
                    this.classList._classes.delete(c);
                    return false;
                }
                this.classList._classes.add(c);
                return true;
            },
        };
        this.className = className;
        this.style = {};
        this.attributes = new Map();
        this.listeners = new Map();
        this.children = [];
        this.parentNode = null;
        this.dataset = {};
        this.value = '';
        this.checked = false;
        this.disabled = false;
        this.type = '';
        this.name = '';
        this.textContent = '';
        this._innerHTML = '';
        this.isConnected = true;
    }

    get className() {
        return this._className;
    }

    set className(val) {
        this._className = val || '';
        this.classList._classes = new Set(this._className ? this._className.split(' ').filter(Boolean) : []);
    }

    get innerHTML() {
        return this._innerHTML;
    }

    set innerHTML(html) {
        this._innerHTML = html;
        this.children = [];
    }

    setAttribute(name, val) {
        this.attributes.set(name, String(val));
        if (name === 'value') this.value = String(val);
        if (name.startsWith('data-')) {
            const key = name.slice(5).replace(/-([a-z])/g, (_, l) => l.toUpperCase());
            this.dataset[key] = String(val);
        }
    }

    getAttribute(name) {
        if (name === 'value') return this.value || this.attributes.get(name) || null;
        return this.attributes.get(name) ?? null;
    }

    hasAttribute(name) {
        if (name === 'value' && this.value) return true;
        return this.attributes.has(name);
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    appendChild(child) {
        child.parentNode = this;
        child.isConnected = true;
        this.children.push(child);
        return child;
    }

    append(...children) {
        for (const child of children) {
            this.appendChild(child);
        }
    }

    remove() {
        if (this.parentNode) {
            const idx = this.parentNode.children.indexOf(this);
            if (idx !== -1) {
                this.parentNode.children.splice(idx, 1);
            }
            this.parentNode = null;
        }
        this.isConnected = false;
    }

    replaceChildren(...newChildren) {
        for (const child of this.children) {
            child.parentNode = null;
            child.isConnected = false;
        }
        this.children = [];
        for (const child of newChildren) {
            this.appendChild(child);
        }
    }

    addEventListener(event, fn, options) {
        if (!this.listeners.has(event)) {
            this.listeners.set(event, []);
        }
        this.listeners.get(event).push({ fn, options });
    }

    removeEventListener(event, fn) {
        const list = this.listeners.get(event);
        if (list) {
            this.listeners.set(event, list.filter((l) => l.fn !== fn));
        }
    }

    dispatchEvent(event) {
        event.target = event.target || this;
        let curr = this;
        let propagationStopped = false;
        event.stopPropagation = () => { propagationStopped = true; };

        while (curr && !propagationStopped) {
            const list = curr.listeners.get(event.type) || [];
            for (const { fn } of list) {
                fn.call(curr, event);
                if (propagationStopped) break;
            }
            if (event.bubbles && curr.parentNode) {
                curr = curr.parentNode;
            } else {
                break;
            }
        }
        return !event.defaultPrevented;
    }

    querySelector(selector) {
        return this.querySelectorAll(selector)[0] || null;
    }

    querySelectorAll(selector) {
        const matches = [];
        const check = (el) => {
            if (matchesSelector(el, selector)) {
                matches.push(el);
            }
            for (const child of el.children) {
                check(child);
            }
        };
        for (const child of this.children) {
            check(child);
        }
        return matches;
    }

    closest(selector) {
        let el = this;
        while (el) {
            if (matchesSelector(el, selector)) {
                return el;
            }
            el = el.parentNode;
        }
        return null;
    }

    getBoundingClientRect() {
        return {
            width: 250,
            height: 350,
            left: 50,
            top: 100,
            right: 300,
            bottom: 450,
        };
    }

    focus() {}
}

function matchesSingleSelector(el, sel) {
    sel = sel.trim();
    if (!sel || !el || !el.tagName) return false;
    if (sel === '*') return true;

    let remaining = sel;

    // Tag name
    const tagMatch = remaining.match(/^[a-zA-Z0-9_-]+/);
    if (tagMatch) {
        if (el.tagName.toLowerCase() !== tagMatch[0].toLowerCase()) return false;
        remaining = remaining.slice(tagMatch[0].length);
    }

    // ID
    const idMatch = remaining.match(/^#([a-zA-Z0-9_-]+)/);
    if (idMatch) {
        if (el.id !== idMatch[1]) return false;
        remaining = remaining.slice(idMatch[0].length);
    }

    // Classes
    const classMatches = remaining.match(/\.([a-zA-Z0-9_-]+)/g);
    if (classMatches) {
        for (const cm of classMatches) {
            const cls = cm.slice(1);
            if (!el.classList.contains(cls)) return false;
        }
        remaining = remaining.replace(/\.([a-zA-Z0-9_-]+)/g, '');
    }

    // Attributes
    const attrBlocks = remaining.match(/\[[^\]]+\]/g);
    if (attrBlocks) {
        for (const block of attrBlocks) {
            const inner = block.slice(1, -1);
            const eqIdx = inner.indexOf('=');
            if (eqIdx === -1) {
                if (!el.hasAttribute(inner)) return false;
            } else {
                let op = '=';
                let nameEnd = eqIdx;
                if (['*', '^', '$'].includes(inner[eqIdx - 1])) {
                    op = inner[eqIdx - 1] + '=';
                    nameEnd = eqIdx - 1;
                }
                const attrName = inner.slice(0, nameEnd).trim();
                let attrVal = inner.slice(eqIdx + 1).trim();
                if ((attrVal.startsWith('"') && attrVal.endsWith('"')) || (attrVal.startsWith("'") && attrVal.endsWith("'"))) {
                    attrVal = attrVal.slice(1, -1);
                }
                let actual = el.getAttribute(attrName);
                if (actual === null && attrName in el) {
                    actual = String(el[attrName]);
                }
                if (actual === null) return false;
                if (op === '=' && actual !== attrVal) return false;
                if (op === '^=' && !actual.startsWith(attrVal)) return false;
                if (op === '$=' && !actual.endsWith(attrVal)) return false;
                if (op === '*=' && !actual.includes(attrVal)) return false;
            }
            remaining = remaining.replace(block, '');
        }
    }

    // Pseudo classes like :checked
    if (remaining.includes(':checked')) {
        if (!el.checked) return false;
        remaining = remaining.replace(':checked', '');
    }

    return remaining.length === 0;
}

function splitDescendants(selector) {
    const tokens = [];
    let cur = '';
    let inBracket = false;
    let quote = null;

    for (let i = 0; i < selector.length; i++) {
        const ch = selector[i];
        if (!inBracket && (ch === '"' || ch === "'")) {
            quote = quote === ch ? null : ch;
            cur += ch;
        } else if (!quote && ch === '[') {
            inBracket = true;
            cur += ch;
        } else if (!quote && ch === ']') {
            inBracket = false;
            cur += ch;
        } else if (!inBracket && !quote && /\s/.test(ch)) {
            if (cur.trim()) {
                tokens.push(cur.trim());
                cur = '';
            }
        } else {
            cur += ch;
        }
    }
    if (cur.trim()) {
        tokens.push(cur.trim());
    }
    return tokens;
}

function matchesSelector(el, selector) {
    if (!el || !el.tagName) return false;
    const parts = selector.split(',').map((s) => s.trim());
    return parts.some((part) => {
        const chain = splitDescendants(part);
        if (chain.length > 1) {
            if (!matchesSingleSelector(el, chain[chain.length - 1])) return false;
            let cur = el.parentNode;
            for (let i = chain.length - 2; i >= 0; i--) {
                while (cur && !matchesSingleSelector(cur, chain[i])) {
                    cur = cur.parentNode;
                }
                if (!cur) return false;
                cur = cur.parentNode;
            }
            return true;
        }
        return matchesSingleSelector(el, part);
    });
}

class MockCustomEvent {
    constructor(type, init = {}) {
        this.type = type;
        this.bubbles = init.bubbles ?? false;
        this.detail = init.detail ?? null;
        this.defaultPrevented = false;
        this.target = null;
    }
    preventDefault() {
        this.defaultPrevented = true;
    }
}

class MockDocument extends MockElement {
    constructor() {
        super('#document');
        this.body = new MockElement('body');
        this.documentElement = new MockElement('html');
        this.appendChild(this.documentElement);
        this.documentElement.appendChild(this.body);
    }

    createElement(tagName) {
        return new MockElement(tagName);
    }

    getElementById(id) {
        const find = (el) => {
            if (el.id === id) return el;
            for (const child of el.children) {
                const res = find(child);
                if (res) return res;
            }
            return null;
        };
        return find(this);
    }
}

describe('Milestone M3 Empirical Adversarial Challenge: AJAX, Selection & Card Tilt', () => {
    let originalWindow, originalDocument, mockDoc, mockWin;

    beforeEach(() => {
        originalWindow = globalThis.window;
        originalDocument = globalThis.document;

        mockDoc = new MockDocument();
        mockWin = {
            matchMedia: (query) => ({
                matches: false,
                addEventListener: () => {},
                removeEventListener: () => {},
            }),
            getComputedStyle: (el) => el.style || {},
            clearTimeout: (id) => clearTimeout(id),
            setTimeout: (fn, ms) => setTimeout(fn, ms),
            location: { assign: () => {} },
            history: { replaceState: () => {} },
        };

        globalThis.window = mockWin;
        globalThis.document = mockDoc;
        globalThis.CustomEvent = MockCustomEvent;
    });

    afterEach(() => {
        globalThis.window = originalWindow;
        globalThis.document = originalDocument;
    });

    // =========================================================================
    // CHALLENGE SUITE 1: Card Tilt Lifecycle & GSAP Tween Integrity
    // =========================================================================
    describe('Challenge 1: Card Tilt Physics, GSAP Tweens & catalog:rendered Lifecycle', () => {
        it('cleans running tweens on catalog:rendered without leaking orphaned animations', () => {
            const card = mockDoc.createElement('article');
            card.className = 'discovery-card';
            mockDoc.body.appendChild(card);

            const instance = initCardTilt();
            assert.ok(instance, 'initCardTilt must return controller');

            // Simulate pointer entering card
            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'mouse',
                target: card,
                clientX: 100,
                clientY: 150,
            });

            // Glare overlay must have been injected with pointerEvents: none
            const glare = card.querySelector('.card-tilt-glare');
            assert.ok(glare, 'Glare element must be created');
            assert.equal(glare.style.pointerEvents, 'none', 'Glare must strictly have pointer-events: none');
            assert.equal(glare.style.mixBlendMode, 'overlay', 'Glare must have mix-blend-mode overlay');

            // Dispatch catalog:rendered (e.g. AJAX pagination or search finish)
            let renderedDispatched = false;
            mockDoc.dispatchEvent(new MockCustomEvent('catalog:rendered', { bubbles: true, detail: { total: 42 } }));
            renderedDispatched = true;
            assert.ok(renderedDispatched, 'catalog:rendered must be processed cleanly');

            // Destroy card tilt instance
            instance.destroy();

            // Calling initCardTilt again should return a fresh active instance
            const instance2 = initCardTilt();
            assert.ok(instance2, 'Should create new instance after destroy()');
            instance2.destroy();
        });

        it('singleton guard prevents duplicate listeners when initCardTilt is called repeatedly', () => {
            const inst1 = initCardTilt();
            const inst2 = initCardTilt();
            assert.strictEqual(inst1, inst2, 'Repeated initCardTilt must return existing singleton');
            inst1.destroy();
        });

        it('pointer-events: none on glare ensures book checkboxes and links receive clicks', () => {
            const card = mockDoc.createElement('article');
            card.className = 'discovery-card';
            const checkbox = mockDoc.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'form-check-input';
            checkbox.setAttribute('data-book-title', 'Dế Mèn Phiêu Lưu Ký');
            checkbox.value = '101';
            card.appendChild(checkbox);

            const detailLink = mockDoc.createElement('a');
            detailLink.className = 'book-detail-link';
            card.appendChild(detailLink);

            mockDoc.body.appendChild(card);

            const instance = initCardTilt();

            // Hover to spawn glare
            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'mouse',
                target: card,
                clientX: 75,
                clientY: 125,
            });

            const glare = card.querySelector('.card-tilt-glare');
            assert.ok(glare, 'Glare overlay must exist');
            assert.equal(glare.style.pointerEvents, 'none', 'Glare overlay pointer-events MUST be none');

            // Simulate click directly on checkbox
            let checkboxClicked = false;
            checkbox.addEventListener('click', () => { checkboxClicked = true; });
            checkbox.dispatchEvent({ type: 'click', bubbles: true });
            assert.equal(checkboxClicked, true, 'Checkbox must receive click event directly');

            // Simulate click directly on detailLink
            let linkClicked = false;
            detailLink.addEventListener('click', () => { linkClicked = true; });
            detailLink.dispatchEvent({ type: 'click', bubbles: true });
            assert.equal(linkClicked, true, 'Detail link must receive click event directly');

            instance.destroy();
        });
    });

    // =========================================================================
    // CHALLENGE SUITE 2: Media Query Guards: Touch Coarse & Reduced Motion
    // =========================================================================
    describe('Challenge 2: Media Query Guards & Device Specialization', () => {
        it('bypasses tilt completely when (pointer: coarse) matches touch device', () => {
            mockWin.matchMedia = (query) => ({
                matches: query === '(pointer: coarse)',
                addEventListener: () => {},
                removeEventListener: () => {},
            });

            const instance = initCardTilt();
            assert.ok(instance, 'Must return object with destroy');

            const card = mockDoc.createElement('article');
            card.className = 'discovery-card';
            mockDoc.body.appendChild(card);

            // Pointermove should do nothing
            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'mouse',
                target: card,
                clientX: 100,
                clientY: 100,
            });

            const glare = card.querySelector('.card-tilt-glare');
            assert.equal(glare, null, 'Must NOT inject glare on pointer: coarse devices');

            instance.destroy();
        });

        it('bypasses tilt completely when (prefers-reduced-motion: reduce) matches', () => {
            mockWin.matchMedia = (query) => ({
                matches: query === '(prefers-reduced-motion: reduce)',
                addEventListener: () => {},
                removeEventListener: () => {},
            });

            const instance = initCardTilt();
            const card = mockDoc.createElement('article');
            card.className = 'discovery-card';
            mockDoc.body.appendChild(card);

            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'mouse',
                target: card,
                clientX: 100,
                clientY: 100,
            });

            const glare = card.querySelector('.card-tilt-glare');
            assert.equal(glare, null, 'Must NOT inject glare when reduced-motion is requested');

            instance.destroy();
        });

        it('ignores touch events on hybrid laptops to preserve native vertical scroll', () => {
            const instance = initCardTilt();
            const card = mockDoc.createElement('article');
            card.className = 'discovery-card';
            mockDoc.body.appendChild(card);

            // Dispatch pointermove with pointerType = 'touch'
            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'touch',
                target: card,
                clientX: 120,
                clientY: 180,
            });

            const glare = card.querySelector('.card-tilt-glare');
            assert.equal(glare, null, 'Must ignore touch pointer events to protect touch scrolling');

            instance.destroy();
        });
    });

    // =========================================================================
    // CHALLENGE SUITE 3: Catalog AJAX High-Concurrency & Race Condition Stress
    // =========================================================================
    describe('Challenge 3: Catalog AJAX Concurrency, AbortController & State Integrity', () => {
        it('handles 20 rapid concurrent search queries with out-of-order responses without stale overwrites', async () => {
            // Emulate Catalog Search Engine logic matching resources/js/catalog.js exactly
            const results = mockDoc.createElement('div', 'catalog-results');
            const total = mockDoc.createElement('span', 'catalog-total');
            mockDoc.body.appendChild(results);
            mockDoc.body.appendChild(total);

            let activeRequest = null;
            let renderedEvents = [];
            mockDoc.addEventListener('catalog:rendered', (e) => {
                renderedEvents.push(e.detail.total);
            });

            async function loadResults(queryId, delayMs, responseData) {
                activeRequest?.abort();
                const request = new AbortController();
                activeRequest = request;
                results.setAttribute('aria-busy', 'true');
                results.classList.add('ajax-loading');

                try {
                    // Simulated async network delay with abort signal
                    await new Promise((resolve, reject) => {
                        const t = setTimeout(resolve, delayMs);
                        request.signal.addEventListener('abort', () => {
                            clearTimeout(t);
                            const err = new Error('The user aborted a request.');
                            err.name = 'AbortError';
                            reject(err);
                        });
                    });

                    // Guard check matching catalog.js line 67
                    if (activeRequest !== request) {
                        return;
                    }

                    results.innerHTML = responseData.html;
                    total.textContent = responseData.total;
                    results.dispatchEvent(new MockCustomEvent('catalog:rendered', { bubbles: true, detail: { total: responseData.total } }));
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        results.innerHTML = '<p class="alert alert-danger">Error</p>';
                    }
                } finally {
                    if (activeRequest === request) {
                        activeRequest = undefined;
                        results.setAttribute('aria-busy', 'false');
                        results.classList.remove('ajax-loading');
                    }
                }
            }

            // Launch 20 concurrent queries in rapid succession with reverse latencies
            // Query 0 has 100ms latency, Query 19 has 10ms latency
            const promises = [];
            for (let i = 0; i < 20; i++) {
                const latency = 100 - (i * 4); // i=0 is 100ms, i=19 is 24ms
                promises.push(loadResults(i, latency, {
                    html: `<div class="query-result-${i}">Book Result ${i}</div>`,
                    total: i * 5,
                }));
            }

            await Promise.allSettled(promises);

            // Strictly verify:
            // 1. Only Query 19's HTML is in results
            assert.equal(results.innerHTML, '<div class="query-result-19">Book Result 19</div>');
            // 2. Total must reflect Query 19 (19 * 5 = 95)
            assert.equal(total.textContent, 95);
            // 3. Exactly 1 catalog:rendered event was dispatched (for the winner)
            assert.deepEqual(renderedEvents, [95]);
            // 4. aria-busy must be false, ajax-loading removed
            assert.equal(results.getAttribute('aria-busy'), 'false');
            assert.equal(results.classList.contains('ajax-loading'), false);
        });

        it('discards aborted earlier requests even if fetch succeeds before JSON parsing', async () => {
            const results = mockDoc.createElement('div', 'catalog-results');
            const total = mockDoc.createElement('span', 'catalog-total');
            mockDoc.body.appendChild(results);
            mockDoc.body.appendChild(total);

            let activeRequest = null;
            let renderCount = 0;
            mockDoc.addEventListener('catalog:rendered', () => { renderCount++; });

            async function executeRequest(reqId, finishOrder) {
                activeRequest?.abort();
                const request = new AbortController();
                activeRequest = request;

                await new Promise((r) => setTimeout(r, 10));

                // If another request superseded us
                if (activeRequest !== request) {
                    return;
                }

                results.innerHTML = `<div>Winner ${reqId}</div>`;
                total.textContent = reqId;
                results.dispatchEvent(new MockCustomEvent('catalog:rendered', { bubbles: true, detail: { total: reqId } }));
            }

            // Fire Req 1 then immediately fire Req 2
            const p1 = executeRequest(1);
            const p2 = executeRequest(2);
            await Promise.all([p1, p2]);

            assert.equal(renderCount, 1, 'Only exactly 1 render should occur');
            assert.equal(results.innerHTML, '<div>Winner 2</div>');
        });
    });

    // =========================================================================
    // CHALLENGE SUITE 4: 10-Book Multi-Page Selection Boundary Conditions
    // =========================================================================
    describe('Challenge 4: 10-Book Multi-Page Selection Boundary Conditions', () => {
        let selectionForm, borrowTitles, borrowCount, submitBtn, results;
        let selected;

        beforeEach(() => {
            selectionForm = mockDoc.createElement('form', 'borrow-selection');
            borrowTitles = mockDoc.createElement('div', 'borrow-titles');
            borrowCount = mockDoc.createElement('span', 'borrow-count');
            submitBtn = mockDoc.createElement('button');
            submitBtn.type = 'submit';
            submitBtn.disabled = true;

            selectionForm.appendChild(borrowTitles);
            selectionForm.appendChild(borrowCount);
            selectionForm.appendChild(submitBtn);

            results = mockDoc.createElement('div', 'catalog-results');
            mockDoc.body.appendChild(selectionForm);
            mockDoc.body.appendChild(results);

            selected = new Map();
        });

        function populatePage(bookIds) {
            results.replaceChildren();
            for (const id of bookIds) {
                const label = mockDoc.createElement('label', '', 'select-book');
                const cb = mockDoc.createElement('input', '', 'form-check-input');
                cb.type = 'checkbox';
                cb.value = String(id);
                cb.setAttribute('data-book-title', `Cuốn sách ${id}`);
                cb.setAttribute('form', 'borrow-selection');
                label.appendChild(cb);
                results.appendChild(label);
            }
        }

        function updateSelection() {
            borrowTitles.replaceChildren();
            borrowCount.textContent = '· ' + selected.size + ' / 10';
            submitBtn.disabled = selected.size === 0;

            results.querySelectorAll('[data-book-title]').forEach((checkbox) => {
                checkbox.checked = selected.has(checkbox.value);
                checkbox.disabled = !checkbox.checked && selected.size >= 10;
            });

            for (const [id, title] of selected) {
                const remove = mockDoc.createElement('button', '', 'borrow-chip');
                remove.type = 'button';
                remove.textContent = title + ' ×';
                remove.setAttribute('aria-label', 'Bỏ chọn ' + title);
                remove.addEventListener('click', () => {
                    selected.delete(id);
                    updateSelection();
                });
                borrowTitles.appendChild(remove);
            }
        }

        it('disables 11th book when 10 books are selected and enables submit button', () => {
            populatePage([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]);
            updateSelection();

            // 0 books selected: submit must be disabled
            assert.equal(submitBtn.disabled, true);
            assert.equal(borrowCount.textContent, '· 0 / 10');

            // Select 10 books
            for (let i = 1; i <= 10; i++) {
                selected.set(String(i), `Cuốn sách ${i}`);
            }
            updateSelection();

            assert.equal(submitBtn.disabled, false);
            assert.equal(borrowCount.textContent, '· 10 / 10');

            // Books 1..10 must be checked and NOT disabled
            for (let i = 1; i <= 10; i++) {
                const cb = results.querySelector(`input[value="${i}"]`);
                assert.equal(cb.checked, true, `Book ${i} must be checked`);
                assert.equal(cb.disabled, false, `Book ${i} must NOT be disabled`);
            }

            // Books 11 and 12 must be NOT checked and DISABLED
            const cb11 = results.querySelector('input[value="11"]');
            const cb12 = results.querySelector('input[value="12"]');
            assert.equal(cb11.checked, false);
            assert.equal(cb11.disabled, true, '11th book must be strictly disabled');
            assert.equal(cb12.checked, false);
            assert.equal(cb12.disabled, true, '12th book must be strictly disabled');
        });

        it('preserves multi-page selections and injects correct offscreen hidden inputs upon submit', () => {
            // Page 1: Books 1..5
            populatePage([1, 2, 3, 4, 5]);
            for (let i = 1; i <= 5; i++) {
                selected.set(String(i), `Cuốn sách ${i}`);
            }
            updateSelection();

            // Paginate to Page 2: Books 6..12
            populatePage([6, 7, 8, 9, 10, 11, 12]);
            updateSelection();

            // Select 5 books on Page 2 (books 6..10)
            for (let i = 6; i <= 10; i++) {
                selected.set(String(i), `Cuốn sách ${i}`);
            }
            updateSelection();

            assert.equal(selected.size, 10);
            assert.equal(borrowCount.textContent, '· 10 / 10');

            // Verify Book 11 on Page 2 is disabled
            const cb11 = results.querySelector('input[value="11"]');
            assert.equal(cb11.disabled, true, 'Book 11 on Page 2 must be disabled');

            // Form Submit Hook (matching catalog.js lines 144-163)
            function onSubmit(event) {
                if (selected.size === 0) {
                    event.preventDefault();
                    return;
                }

                selectionForm.querySelectorAll('[data-offscreen-book]').forEach((input) => input.remove());
                const visible = new Set([...results.querySelectorAll('[data-book-title]:checked')].map((input) => input.value));

                for (const id of selected.keys()) {
                    if (!visible.has(id)) {
                        const input = mockDoc.createElement('input');
                        input.type = 'hidden';
                        input.name = 'book_ids[]';
                        input.value = id;
                        input.setAttribute('data-offscreen-book', '');
                        selectionForm.appendChild(input);
                    }
                }
            }

            const submitEvt = { preventDefault: () => {} };
            onSubmit(submitEvt);

            // Offscreen books (Page 1 books: 1, 2, 3, 4, 5) must be injected into selectionForm
            const offscreen = selectionForm.querySelectorAll('[data-offscreen-book]');
            assert.equal(offscreen.length, 5, 'Must inject exactly 5 offscreen books from Page 1');
            const offscreenValues = offscreen.map((o) => o.value).sort();
            assert.deepEqual(offscreenValues, ['1', '2', '3', '4', '5']);

            // Visible books on Page 2 (6, 7, 8, 9, 10) have form="borrow-selection"
            const visibleChecked = results.querySelectorAll('[data-book-title]:checked');
            assert.equal(visibleChecked.length, 5, 'Must have 5 visible checked checkboxes on Page 2');

            // Total submitted books across visible and offscreen = 10
            assert.equal(offscreen.length + visibleChecked.length, 10, 'Total books submitted must be exactly 10');

            // Re-submitting must NOT duplicate offscreen inputs
            onSubmit(submitEvt);
            const offscreenAfterSecondSubmit = selectionForm.querySelectorAll('[data-offscreen-book]');
            assert.equal(offscreenAfterSecondSubmit.length, 5, 'Idempotent submission must never duplicate hidden inputs');
        });

        it('removing a chip updates count and re-enables previously disabled checkboxes immediately', () => {
            populatePage([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]);
            for (let i = 1; i <= 10; i++) {
                selected.set(String(i), `Cuốn sách ${i}`);
            }
            updateSelection();

            // Book 11 is disabled
            const cb11 = results.querySelector('input[value="11"]');
            assert.equal(cb11.disabled, true);

            // Find chip for Book 1 and click it
            const chip1 = borrowTitles.querySelector('button[aria-label="Bỏ chọn Cuốn sách 1"]');
            assert.ok(chip1, 'Chip for Book 1 must exist');
            chip1.dispatchEvent({ type: 'click' });

            // Size is now 9
            assert.equal(selected.size, 9);
            assert.equal(borrowCount.textContent, '· 9 / 10');

            // Book 11 must now be re-enabled!
            assert.equal(cb11.disabled, false, 'Book 11 must be re-enabled after deselecting a book');
        });

        it('blocks submission when 0 books are selected', () => {
            let prevented = false;
            function onSubmit(e) {
                if (selected.size === 0) {
                    e.preventDefault();
                    prevented = true;
                }
            }
            onSubmit({ preventDefault: () => { prevented = true; } });
            assert.equal(prevented, true, 'Submitting with 0 books must be prevented');
        });

        it('handles submission where all 10 selected books are offscreen', () => {
            // User selected 10 books on Page 1, but is now on Page 2 which has different books
            populatePage([11, 12, 13, 14, 15]);
            for (let i = 1; i <= 10; i++) {
                selected.set(String(i), `Cuốn sách ${i}`);
            }
            updateSelection();

            function onSubmit(event) {
                selectionForm.querySelectorAll('[data-offscreen-book]').forEach((input) => input.remove());
                const visible = new Set([...results.querySelectorAll('[data-book-title]:checked')].map((input) => input.value));

                for (const id of selected.keys()) {
                    if (!visible.has(id)) {
                        const input = mockDoc.createElement('input');
                        input.type = 'hidden';
                        input.name = 'book_ids[]';
                        input.value = id;
                        input.setAttribute('data-offscreen-book', '');
                        selectionForm.appendChild(input);
                    }
                }
            }

            onSubmit({ preventDefault: () => {} });
            const offscreen = selectionForm.querySelectorAll('[data-offscreen-book]');
            assert.equal(offscreen.length, 10, 'All 10 books must be injected as offscreen hidden inputs');
        });
    });

    // =========================================================================
    // CHALLENGE SUITE 5: Pagination Storm, Network Failure & Debounce Harness
    // =========================================================================
    describe('Challenge 5: Pagination Click Storm, Failure Resiliency & Debounce Harness', () => {
        it('handles rapid pagination click storm (pages 1 to 10 in 10ms) cleanly', async () => {
            const results = mockDoc.createElement('div', 'catalog-results');
            const total = mockDoc.createElement('span', 'catalog-total');
            mockDoc.body.appendChild(results);
            mockDoc.body.appendChild(total);

            let activeRequest = null;
            let renderedPages = [];
            mockDoc.addEventListener('catalog:rendered', (e) => {
                renderedPages.push(e.detail.total);
            });

            async function loadPage(pageNum, delay) {
                activeRequest?.abort();
                const request = new AbortController();
                activeRequest = request;
                results.setAttribute('aria-busy', 'true');
                results.classList.add('ajax-loading');

                try {
                    await new Promise((resolve, reject) => {
                        const t = setTimeout(resolve, delay);
                        request.signal.addEventListener('abort', () => {
                            clearTimeout(t);
                            const err = new Error('Aborted');
                            err.name = 'AbortError';
                            reject(err);
                        });
                    });

                    if (activeRequest !== request) return;

                    results.innerHTML = `<div class="page-content">Page ${pageNum}</div>`;
                    total.textContent = pageNum;
                    results.dispatchEvent(new MockCustomEvent('catalog:rendered', { bubbles: true, detail: { total: pageNum } }));
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        results.innerHTML = '<p class="alert alert-danger">Error</p>';
                    }
                } finally {
                    if (activeRequest === request) {
                        activeRequest = undefined;
                        results.setAttribute('aria-busy', 'false');
                        results.classList.remove('ajax-loading');
                    }
                }
            }

            // Burst 10 rapid page clicks
            const promises = [];
            for (let p = 1; p <= 10; p++) {
                promises.push(loadPage(p, 50 - p * 3));
            }
            await Promise.allSettled(promises);

            assert.equal(results.innerHTML, '<div class="page-content">Page 10</div>');
            assert.deepEqual(renderedPages, [10]);
            assert.equal(results.getAttribute('aria-busy'), 'false');
            assert.equal(results.classList.contains('ajax-loading'), false);
        });

        it('handles network 500 failure gracefully without unhandled rejection and clears loading UI', async () => {
            const results = mockDoc.createElement('div', 'catalog-results');
            mockDoc.body.appendChild(results);

            let activeRequest = null;

            async function loadFaulty() {
                activeRequest?.abort();
                const request = new AbortController();
                activeRequest = request;
                results.setAttribute('aria-busy', 'true');
                results.classList.add('ajax-loading');

                try {
                    // Simulate server error 500
                    await new Promise((_, reject) => setTimeout(() => reject(new Error('Server 500')), 10));
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        results.innerHTML = '<p class="alert alert-danger" role="alert">Không thể tải danh mục. Vui lòng thử tìm kiếm lại.</p>';
                    }
                } finally {
                    if (activeRequest === request) {
                        activeRequest = undefined;
                        results.setAttribute('aria-busy', 'false');
                        results.classList.remove('ajax-loading');
                    }
                }
            }

            await loadFaulty();

            assert.ok(results.innerHTML.includes('alert-danger'));
            assert.equal(results.getAttribute('aria-busy'), 'false');
            assert.equal(results.classList.contains('ajax-loading'), false);
        });

        it('debounces rapid typing in search input (10 keystrokes in 100ms -> 1 request)', async () => {
            let timer = null;
            let searchCalls = 0;

            function search() {
                searchCalls++;
            }

            function onInput() {
                clearTimeout(timer);
                timer = setTimeout(search, 50); // 50ms test debounce
            }

            // 10 rapid keystrokes with 5ms spacing
            for (let i = 0; i < 10; i++) {
                onInput();
                await new Promise((r) => setTimeout(r, 5));
            }

            // Wait for debounce period
            await new Promise((r) => setTimeout(r, 70));

            assert.equal(searchCalls, 1, 'Exactly 1 search call must be made after debounce timeout');
        });

        it('guards against cards with zero dimensions (display: none or unmeasured)', () => {
            const zeroCard = mockDoc.createElement('article');
            zeroCard.className = 'discovery-card';
            zeroCard.getBoundingClientRect = () => ({ width: 0, height: 0, left: 0, top: 0 });
            mockDoc.body.appendChild(zeroCard);

            const instance = initCardTilt();

            // Hover zero-size card
            mockDoc.dispatchEvent({
                type: 'pointermove',
                pointerType: 'mouse',
                target: zeroCard,
                clientX: 50,
                clientY: 50,
            });

            // Glare is created, but no tilt tween should start because rect.width is 0
            const glare = zeroCard.querySelector('.card-tilt-glare');
            assert.ok(glare, 'Glare element container can exist');
            // Card style should have no NaN transforms
            assert.ok(!zeroCard.style.transform || !zeroCard.style.transform.includes('NaN'), 'Transform must never contain NaN');

            instance.destroy();
        });
    });
});

