import test, { describe, it, beforeEach, afterEach } from 'node:test';
import assert from 'node:assert/strict';

// Helper to create mock DOM elements compatible with GSAP
function createMockElement(tagName = 'div', className = '', attrs = {}) {
    const el = {
        tagName: tagName.toUpperCase(),
        className,
        dataset: {},
        style: {},
        textContent: '',
        parentNode: null,
        children: [],
        ownerDocument: null,
        hasAttribute(name) {
            return name in attrs;
        },
        getAttribute(name) {
            return attrs[name] ?? null;
        },
        setAttribute(name, value) {
            attrs[name] = value;
        },
        querySelector(sel) {
            return this.querySelectorAll(sel)[0] || null;
        },
        querySelectorAll(sel) {
            const results = [];
            for (const child of this.children) {
                if (matchesSelector(child, sel)) {
                    results.push(child);
                }
                results.push(...child.querySelectorAll(sel));
            }
            return results;
        },
        appendChild(child) {
            child.parentNode = this;
            this.children.push(child);
            return child;
        },
        removeChild(child) {
            const idx = this.children.indexOf(child);
            if (idx !== -1) {
                this.children.splice(idx, 1);
                child.parentNode = null;
            }
            return child;
        },
        getBoundingClientRect() {
            return {
                left: 10,
                top: 20,
                width: 200,
                height: 300,
                right: 210,
                bottom: 320,
            };
        },
        closest(sel) {
            let curr = this;
            while (curr) {
                if (matchesSelector(curr, sel)) return curr;
                curr = curr.parentNode;
            }
            return null;
        },
    };

    for (const [k, v] of Object.entries(attrs)) {
        if (k.startsWith('data-')) {
            const camelKey = k.slice(5).replace(/-([a-z])/g, (_, l) => l.toUpperCase());
            el.dataset[camelKey] = v;
        }
    }

    return el;
}

function matchesSelector(el, sel) {
    const parts = sel.split(',').map(s => s.trim());
    return parts.some(singleSel => {
        if (singleSel.startsWith('.')) {
            const cls = singleSel.slice(1);
            return (el.className || '').split(/\s+/).includes(cls);
        }
        if (singleSel.startsWith('[') && singleSel.endsWith(']')) {
            const attr = singleSel.slice(1, -1);
            if (attr.includes('=')) {
                const [k, v] = attr.split('=').map(x => x.replace(/["']/g, '').trim());
                return el.getAttribute(k) === v || el.dataset[k.replace(/^data-/, '')] === v;
            }
            return el.hasAttribute(attr);
        }
        return (el.tagName || '').toLowerCase() === singleSel.toLowerCase();
    });
}

// Global browser environment setup BEFORE GSAP import
const windowListeners = new Map();
const documentListeners = new Map();
const mediaQueryListeners = new Set();
let observerInstances = [];
let mockReducedMotion = false;

const rootDoc = createMockElement('html');
const body = createMockElement('body');
rootDoc.appendChild(body);

globalThis.window = {
    innerWidth: 1920,
    innerHeight: 1080,
    addEventListener(event, fn) {
        if (!windowListeners.has(event)) windowListeners.set(event, new Set());
        windowListeners.get(event).add(fn);
    },
    removeEventListener(event, fn) {
        if (windowListeners.has(event)) windowListeners.get(event).delete(fn);
    },
    getComputedStyle: () => ({
        transform: 'none',
        opacity: '1',
    }),
    matchMedia(query) {
        const isReduced = query.includes('prefers-reduced-motion: reduce');
        const isNoPref = query.includes('prefers-reduced-motion: no-preference');
        let matches = false;
        if (isReduced) matches = mockReducedMotion;
        if (isNoPref) matches = !mockReducedMotion;

        return {
            matches,
            media: query,
            addEventListener(evt, cb) {
                mediaQueryListeners.add(cb);
            },
            removeEventListener(evt, cb) {
                mediaQueryListeners.delete(cb);
            },
            addListener(cb) {
                mediaQueryListeners.add(cb);
            },
            removeListener(cb) {
                mediaQueryListeners.delete(cb);
            },
        };
    },
};

globalThis.document = {
    body,
    documentElement: rootDoc,
    addEventListener(event, fn) {
        if (!documentListeners.has(event)) documentListeners.set(event, new Set());
        documentListeners.get(event).add(fn);
    },
    removeEventListener(event, fn) {
        if (documentListeners.has(event)) documentListeners.get(event).delete(fn);
    },
    querySelector(sel) {
        return rootDoc.querySelector(sel);
    },
    querySelectorAll(sel) {
        return rootDoc.querySelectorAll(sel);
    },
    createElement(tag) {
        return createMockElement(tag);
    },
    createElementNS(ns, tag) {
        return createMockElement(tag);
    },
};
globalThis.window.document = globalThis.document;

class MockIntersectionObserver {
    constructor(callback, options) {
        this.callback = callback;
        this.options = options;
        this.observed = new Set();
        this.disconnected = false;
        observerInstances.push(this);
    }
    observe(target) {
        this.observed.add(target);
    }
    unobserve(target) {
        this.observed.delete(target);
    }
    disconnect() {
        this.disconnected = true;
        this.observed.clear();
    }
    trigger(entries) {
        if (!this.disconnected) {
            this.callback(entries, this);
        }
    }
}
globalThis.IntersectionObserver = MockIntersectionObserver;
globalThis.window.IntersectionObserver = MockIntersectionObserver;

// Now dynamically import GSAP and library-motion
const { gsap } = await import('gsap');
const { initLibraryMotion } = await import('../resources/js/motion/library-motion.js');

describe('Empirical Adversarial Challenge Suite: Milestone M4 Motion Lifecycle', () => {
    beforeEach(() => {
        windowListeners.clear();
        documentListeners.clear();
        mediaQueryListeners.clear();
        observerInstances = [];
        mockReducedMotion = false;
        body.children = [];
        globalThis.window.innerWidth = 1920;
        globalThis.window.innerHeight = 1080;
    });

    afterEach(() => {
        gsap.killTweensOf('*');
    });

    it('Challenge 1: Rapid 100-cycle mount/unmount does not leak event listeners', () => {
        const quote = createMockElement('div', 'login-hero-quote login-quote-card preserve-3d', { 'data-parallax-quote': 'true' });
        body.appendChild(quote);

        for (let i = 0; i < 100; i++) {
            const controller = initLibraryMotion();
            controller.destroy();
        }

        const mousemoveCount = windowListeners.get('mousemove')?.size ?? 0;
        const mouseleaveCount = documentListeners.get('mouseleave')?.size ?? 0;
        assert.equal(mousemoveCount, 0, `Expected 0 mousemove listeners after destroy, got ${mousemoveCount}`);
        assert.equal(mouseleaveCount, 0, `Expected 0 mouseleave listeners after destroy, got ${mouseleaveCount}`);
    });

    it('Challenge 2: prefers-reduced-motion: reduce halts all animation initializations', () => {
        mockReducedMotion = true;

        const loginBox = createMockElement('div', 'login-enlarged-box');
        const quote = createMockElement('div', 'login-quote-card', { 'data-parallax-quote': 'true' });
        const counter = createMockElement('strong', 'metric-number metric-count', { 'data-count': '1500' });
        counter.textContent = '1.500';
        body.appendChild(loginBox);
        body.appendChild(quote);
        body.appendChild(counter);

        const controller = initLibraryMotion();

        assert.equal(windowListeners.get('mousemove')?.size ?? 0, 0, 'No mousemove listener under reduced motion');
        assert.equal(gsap.getTweensOf(loginBox).length, 0, 'Login box must not be tweened under reduced motion');
        assert.equal(observerInstances.length, 0, 'No observer must be registered under reduced motion');

        controller.destroy();
    });

    it('Challenge 3: Mousemove listener detachment on unmount and zero post-destroy tweens', () => {
        const quote = createMockElement('div', 'login-hero-quote login-quote-card preserve-3d', { 'data-parallax-quote': 'true' });
        body.appendChild(quote);

        const controller = initLibraryMotion();
        controller.destroy();

        // Fire mousemove
        const handlers = Array.from(windowListeners.get('mousemove') || []);
        for (const h of handlers) {
            h({ clientX: 300, clientY: 400 });
        }

        assert.equal(gsap.getTweensOf(quote).length, 0, 'No tweens on quoteCard after destroy and mousemove');
    });

    it('Challenge 4: Division by zero safety when window dimensions are 0', () => {
        globalThis.window.innerWidth = 0;
        globalThis.window.innerHeight = 0;

        const quote = createMockElement('div', 'login-hero-quote login-quote-card preserve-3d', { 'data-parallax-quote': 'true' });
        body.appendChild(quote);

        const controller = initLibraryMotion();
        const handlers = Array.from(windowListeners.get('mousemove') || []);

        assert.doesNotThrow(() => {
            for (const h of handlers) {
                h({ clientX: 100, clientY: 100 });
            }
        });

        controller.destroy();
    });

    it('Challenge 5: Staggered loan cards and stat cards clean up properly on destroy', () => {
        const grid = createMockElement('div', 'reader-loan-grid');
        for (let i = 0; i < 4; i++) {
            grid.appendChild(createMockElement('div', 'reader-loan'));
        }
        body.appendChild(grid);

        const controller = initLibraryMotion();
        controller.destroy();

        const loans = grid.querySelectorAll('.reader-loan');
        for (const loan of loans) {
            assert.equal(gsap.getTweensOf(loan).length, 0, 'Loan cards must have no running tweens after destroy');
        }
    });

    it('Challenge 6: EMPIRICAL LEAK TEST — Counter tweens MUST be killed on destroy() and not leak orphaned updates', () => {
        const counter = createMockElement('strong', 'metric-number metric-count', { 'data-count': '500' });
        counter.textContent = '0';
        body.appendChild(counter);

        const controller = initLibraryMotion();

        const obs = observerInstances[0];
        assert.ok(obs, 'IntersectionObserver must be registered for counters');
        obs.trigger([{ target: counter, isIntersecting: true }]);

        // Advance 1 frame in GSAP ticker to activate tween
        gsap.ticker.tick();

        const activeBefore = gsap.globalTimeline.getChildren().filter(t => t.isActive && t.isActive());
        assert.ok(activeBefore.length > 0, 'Counter tween must be active before destroy');

        // Call destroy()
        controller.destroy();

        // Check active tweens in GSAP global timeline after destroy
        const activeAfter = gsap.globalTimeline.getChildren().filter(t => t.isActive && t.isActive());

        // Also advance 5 frames to observe whether target.textContent mutates after destroy
        const textImmediatelyAfter = counter.textContent;
        for (let i = 0; i < 5; i++) {
            gsap.ticker.tick();
        }
        const textAfterTicks = counter.textContent;

        assert.equal(
            activeAfter.length,
            0,
            `GSAP active tweens leaked after destroy! Count: ${activeAfter.length}`
        );
        assert.equal(
            textAfterTicks,
            textImmediatelyAfter,
            `target.textContent continued mutating post-destroy! Changed from "${textImmediatelyAfter}" to "${textAfterTicks}"`
        );
    });
});
