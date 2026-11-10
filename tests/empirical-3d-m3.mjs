/**
 * Empirical 3D & Lifecycle Stress Verification Suite — Milestone M3
 * Challenger: challenger_m3_1 (critic, specialist)
 *
 * Adversarially tests:
 * 1. Module export parity & SSR resilience (initHeroScene alias, setupBookViewerToggle, initCardTilt)
 * 2. setupBookViewerToggle lifecycle, rapid click toggling, layout dimensions, aria states
 * 3. WebGL context loss, zero texture/geometry leaks over 50 mount/unmount cycles
 * 4. Continuous RAF cancellation and zero post-destroy ticks
 * 5. 2.5D card tilt and catalog:rendered AJAX synchronization
 * 6. ResizeObserver stress and boundary resilience
 */

import * as THREE from 'three';
import assert from 'node:assert/strict';
import * as webglUtils from '../resources/js/three/webgl-utils.js';
import * as bookMesh from '../resources/js/three/book-mesh.js';
import * as heroScene from '../resources/js/three/hero-scene.js';
import * as bookViewer from '../resources/js/three/book-viewer.js';
import * as cardTilt from '../resources/js/motion/card-tilt.js';

let totalTests = 0;
let passedTests = 0;
const failures = [];

function test(name, fn) {
    totalTests++;
    try {
        fn();
        passedTests++;
        console.log(`  ✓ PASS: ${name}`);
    } catch (err) {
        failures.push({ name, err });
        console.error(`  ✗ FAIL: ${name}`);
        console.error(`    ${err.stack || err.message}`);
    }
}

console.log('================================================================');
console.log('BEGINNING EMPIRICAL 3D & LIFECYCLE STRESS SUITE — MILESTONE M3');
console.log('Three.js Revision:', THREE.REVISION);
console.log('================================================================\n');

// -------------------------------------------------------------
// Complete DOM & WebGL Mocks
// -------------------------------------------------------------
function createMockGL() {
    const target = {
        VERSION: 0x1f02,
        getParameter: (p) => (p === 0x1f02 ? 'WebGL 2.0' : 16),
        getExtension: (ext) => {
            if (ext === 'WEBGL_lose_context') {
                return { loseContext: () => {} };
            }
            return null;
        },
        getShaderPrecisionFormat: () => ({ precision: 1, rangeMin: 1, rangeMax: 1 }),
        getProgramInfoLog: () => '',
        getShaderInfoLog: () => '',
        createTexture: () => ({ id: 'mockTex' }),
        createFramebuffer: () => ({ id: 'mockFBO' }),
        createRenderbuffer: () => ({ id: 'mockRBO' }),
        createBuffer: () => ({ id: 'mockBuf' }),
        createProgram: () => ({ id: 'mockProg' }),
        createShader: () => ({ id: 'mockShader' }),
        createVertexArray: () => ({ id: 'mockVAO' }),
    };
    return new Proxy(target, {
        get(t, prop) {
            if (prop in t) return t[prop];
            if (typeof prop === 'string' && prop.toUpperCase() === prop) return 1;
            return () => ({});
        },
    });
}

function createMock2DContext() {
    const target = {
        createLinearGradient: () => ({ addColorStop() {} }),
        createRadialGradient: () => ({ addColorStop() {} }),
        measureText: () => ({ width: 100 }),
    };
    return new Proxy(target, {
        get(t, prop) {
            if (prop in t) return t[prop];
            return () => {};
        },
    });
}

class MockElement {
    constructor(tagName = 'div', props = {}) {
        this.tagName = tagName.toUpperCase();
        this.children = [];
        this.parentNode = null;
        this.dataset = {};
        this.style = {};
        this.attributes = new Map();
        this.listeners = new Map();
        this.hidden = false;
        this.className = '';
        this.id = '';
        this.textContent = '';
        this.clientWidth = 280;
        this.clientHeight = 350;
        Object.assign(this, props);
    }

    appendChild(child) {
        child.parentNode = this;
        this.children.push(child);
        return child;
    }

    removeChild(child) {
        const idx = this.children.indexOf(child);
        if (idx !== -1) {
            this.children.splice(idx, 1);
            child.parentNode = null;
        }
        return child;
    }

    setAttribute(name, val) {
        this.attributes.set(name, String(val));
        if (name.startsWith('data-')) {
            const camelKey = name.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase());
            this.dataset[camelKey] = String(val);
        }
    }

    getAttribute(name) {
        return this.attributes.has(name) ? this.attributes.get(name) : null;
    }

    removeAttribute(name) {
        this.attributes.delete(name);
        if (name.startsWith('data-')) {
            const camelKey = name.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase());
            delete this.dataset[camelKey];
        }
    }

    addEventListener(type, handler) {
        if (!this.listeners.has(type)) {
            this.listeners.set(type, new Set());
        }
        this.listeners.get(type).add(handler);
    }

    removeEventListener(type, handler) {
        if (this.listeners.has(type)) {
            this.listeners.get(type).delete(handler);
        }
    }

    dispatchEvent(event) {
        const handlers = this.listeners.get(event.type);
        if (handlers) {
            for (const h of handlers) {
                h.call(this, event);
            }
        }
        if (event.bubbles && this.parentNode) {
            this.parentNode.dispatchEvent(event);
        }
        return true;
    }

    getBoundingClientRect() {
        return {
            width: this.clientWidth,
            height: this.clientHeight,
            left: 0,
            top: 0,
            right: this.clientWidth,
            bottom: this.clientHeight,
        };
    }

    matches(selector) {
        if (selector.includes(',')) {
            return selector.split(',').some((s) => this.matches(s.trim()));
        }
        if (selector.startsWith('.')) {
            const cls = selector.slice(1);
            return this.className.split(/\s+/).includes(cls);
        }
        if (selector.startsWith('#')) {
            return this.id === selector.slice(1);
        }
        if (selector.startsWith('[') && selector.endsWith(']')) {
            const attr = selector.slice(1, -1);
            if (attr.includes('=')) {
                const [k, v] = attr.split('=').map((s) => s.replace(/['"]/g, ''));
                return this.getAttribute(k) === v;
            }
            return this.attributes.has(attr) || (this.dataset && attr.replace('data-', '') in this.dataset);
        }
        return this.tagName.toLowerCase() === selector.toLowerCase();
    }

    closest(selector) {
        let cur = this;
        while (cur) {
            if (cur.matches && cur.matches(selector)) {
                return cur;
            }
            cur = cur.parentNode;
        }
        return null;
    }

    querySelector(selector) {
        for (const child of this.children) {
            if (child.matches && child.matches(selector)) {
                return child;
            }
            const found = child.querySelector ? child.querySelector(selector) : null;
            if (found) return found;
        }
        return null;
    }

    querySelectorAll(selector) {
        const results = [];
        for (const child of this.children) {
            if (child.matches && child.matches(selector)) {
                results.push(child);
            }
            if (child.querySelectorAll) {
                results.push(...child.querySelectorAll(selector));
            }
        }
        return results;
    }
}

function installBrowserMocks({ root = null, mockGL = createMockGL() } = {}) {
    const origWin = globalThis.window;
    const origDoc = globalThis.document;
    const origRAF = globalThis.requestAnimationFrame;
    const origCAF = globalThis.cancelAnimationFrame;
    const origCE = globalThis.CustomEvent;

    const docListeners = new Map();
    const winListeners = new Map();
    let rafCounter = 1;
    const activeRafs = new Map();

    const mockDoc = {
        get hidden() { return false; },
        querySelector: (sel) => root ? root.querySelector(sel) : null,
        querySelectorAll: (sel) => root ? root.querySelectorAll(sel) : [],
        addEventListener: (type, handler) => {
            if (!docListeners.has(type)) docListeners.set(type, new Set());
            docListeners.get(type).add(handler);
        },
        removeEventListener: (type, handler) => {
            if (docListeners.has(type)) docListeners.get(type).delete(handler);
        },
        dispatchEvent: (event) => {
            const handlers = docListeners.get(event.type);
            if (handlers) {
                for (const h of handlers) h(event);
            }
            return true;
        },
        createElementNS: () => new MockElement('canvas', { getContext: () => mockGL }),
        createElement: (tag) => {
            if (tag === 'canvas') {
                return new MockElement('canvas', {
                    getContext: (type) => (type === '2d' ? createMock2DContext() : mockGL),
                });
            }
            return new MockElement(tag);
        },
    };

    const mockWin = {
        devicePixelRatio: 1,
        getComputedStyle: () => ({ position: 'relative' }),
        matchMedia: () => ({
            matches: false,
            addEventListener() {},
            removeEventListener() {},
        }),
        addEventListener: (type, h) => {
            if (!winListeners.has(type)) winListeners.set(type, new Set());
            winListeners.get(type).add(h);
        },
        removeEventListener: (type, h) => {
            if (winListeners.has(type)) winListeners.get(type).delete(h);
        },
        dispatchEvent: (event) => {
            const handlers = winListeners.get(event.type);
            if (handlers) {
                for (const h of handlers) h(event);
            }
            return true;
        },
        requestAnimationFrame: (cb) => {
            const id = rafCounter++;
            activeRafs.set(id, cb);
            return id;
        },
        cancelAnimationFrame: (id) => {
            activeRafs.delete(id);
        },
    };

    globalThis.window = mockWin;
    globalThis.document = mockDoc;
    globalThis.requestAnimationFrame = mockWin.requestAnimationFrame;
    globalThis.cancelAnimationFrame = mockWin.cancelAnimationFrame;
    globalThis.CustomEvent = class CustomEvent {
        constructor(type, init) {
            this.type = type;
            this.bubbles = !!init?.bubbles;
            this.detail = init?.detail;
        }
    };

    return {
        mockWin,
        mockDoc,
        activeRafs,
        docListeners,
        winListeners,
        stepRAF(timestamp = Date.now()) {
            const current = Array.from(activeRafs.entries());
            activeRafs.clear();
            for (const [id, cb] of current) {
                cb(timestamp);
            }
        },
        restore() {
            globalThis.window = origWin;
            globalThis.document = origDoc;
            globalThis.requestAnimationFrame = origRAF;
            globalThis.cancelAnimationFrame = origCAF;
            globalThis.CustomEvent = origCE;
        },
    };
}

function setupMockBookDetailDOM() {
    const preview = new MockElement('div', {
        className: 'book-preview rounded-2 overflow-hidden border',
    });
    preview.setAttribute('data-book-preview', '');

    const flat = new MockElement('div', { className: 'book-flat' });
    flat.setAttribute('data-book-flat', '');
    preview.appendChild(flat);

    const viewer = new MockElement('div', {
        id: 'book-3d-viewer',
        hidden: true,
        clientWidth: 280,
        clientHeight: 350,
        dataset: {
            title: 'Lập trình Three.js Thực Chiến',
            author: 'Đội ngũ Kỹ thuật HUIT',
            tone: '2',
        },
    });
    preview.appendChild(viewer);

    const actions = new MockElement('div', {
        className: 'book-preview-actions mt-2',
        hidden: true,
    });

    const toggle = new MockElement('button', {
        className: 'btn btn-outline-secondary btn-sm',
        textContent: 'Xem 3D',
    });
    toggle.setAttribute('data-book-toggle', '');
    toggle.setAttribute('aria-pressed', 'false');
    actions.appendChild(toggle);

    const buttons = new MockElement('div', {
        className: 'stage-buttons',
        hidden: true,
    });

    const btnOut = new MockElement('button');
    btnOut.setAttribute('data-book-action', 'out');
    buttons.appendChild(btnOut);

    const btnIn = new MockElement('button');
    btnIn.setAttribute('data-book-action', 'in');
    buttons.appendChild(btnIn);

    const btnReset = new MockElement('button');
    btnReset.setAttribute('data-book-action', 'reset');
    buttons.appendChild(btnReset);

    actions.appendChild(buttons);

    const message = new MockElement('p', {
        className: 'text-muted small mt-2 mb-0',
        hidden: true,
    });
    message.setAttribute('data-book-message', '');

    const root = new MockElement('div', { id: 'root' });
    root.appendChild(preview);
    root.appendChild(actions);
    root.appendChild(message);

    return { root, preview, flat, viewer, actions, toggle, buttons, message, btnIn, btnOut, btnReset };
}

// -------------------------------------------------------------
// SUITE 1: Module Export Parity & SSR Resilience
// -------------------------------------------------------------
console.log('--- SUITE 1: Module Export Parity & SSR Resilience ---');

test('hero-scene.js: initHeroScene is exported as identical function reference to initHero3D', () => {
    assert.equal(typeof heroScene.initHero3D, 'function', 'initHero3D must be exported as a function');
    assert.equal(typeof heroScene.initHeroScene, 'function', 'initHeroScene alias must be exported as a function');
    assert.equal(heroScene.initHero3D, heroScene.initHeroScene, 'initHeroScene must strictly equal initHero3D');

    // Verify default export
    assert.equal(heroScene.default.initHeroScene, heroScene.initHero3D, 'default.initHeroScene must equal initHero3D');
    assert.equal(heroScene.default.initHero3D, heroScene.initHero3D, 'default.initHero3D must equal initHero3D');
});

test('book-viewer.js: setupBookViewerToggle and initBookViewer3D exports', () => {
    assert.equal(typeof bookViewer.initBookViewer3D, 'function');
    assert.equal(typeof bookViewer.setupBookViewerToggle, 'function');
    assert.equal(typeof bookViewer.default.setupBookViewerToggle, 'function');
});

test('card-tilt.js: initCardTilt export', () => {
    assert.equal(typeof cardTilt.initCardTilt, 'function');
    assert.equal(typeof cardTilt.default.initCardTilt, 'function');
});

test('SSR Safety: functions return cleanly in Node without window/document', () => {
    assert.equal(heroScene.initHeroScene('.book-stage'), null);
    assert.equal(bookViewer.initBookViewer3D('#book-3d-viewer'), null);
    assert.equal(bookViewer.setupBookViewerToggle('#book-3d-viewer'), null);
    const tilt = cardTilt.initCardTilt();
    assert.equal(typeof tilt.destroy, 'function');
    assert.doesNotThrow(() => tilt.destroy());
});

// -------------------------------------------------------------
// SUITE 2: setupBookViewerToggle Lifecycle & Rapid Click Toggling
// -------------------------------------------------------------
console.log('\n--- SUITE 2: setupBookViewerToggle Lifecycle & Rapid Click Toggling ---');

test('setupBookViewerToggle initializes, unhides actions when WebGL is available', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleController = bookViewer.setupBookViewerToggle(dom.viewer);
        assert.ok(toggleController, 'setupBookViewerToggle must return controller');

        assert.equal(dom.actions.hidden, false, '.book-preview-actions must be unhidden');
        assert.equal(dom.viewer.hidden, true, 'viewer must start hidden in 2D mode');
        assert.equal(dom.flat.hidden, false, 'flat cover must start visible in 2D mode');
        assert.equal(dom.buttons.hidden, true, 'stage buttons must start hidden in 2D mode');
        assert.equal(dom.toggle.textContent, 'Xem 3D');
        assert.equal(dom.toggle.getAttribute('aria-pressed'), 'false');

        toggleController.destroy();
    } finally {
        env.restore();
    }
});

test('setupBookViewerToggle: first click transitions cleanly to 3D and computes valid dimensions', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);

        // Click toggle button: 2D -> 3D
        dom.toggle.dispatchEvent({ type: 'click' });

        assert.equal(dom.viewer.hidden, false, 'viewer must be unhidden when 3D is active');
        assert.equal(dom.flat.hidden, true, 'flat cover must be hidden when 3D is active');
        assert.equal(dom.buttons.hidden, false, 'stage buttons must be visible in 3D');
        assert.equal(dom.toggle.textContent, 'Xem 2D');
        assert.equal(dom.toggle.getAttribute('aria-pressed'), 'true');

        const activeCtrl = toggleCtrl.getController();
        assert.ok(activeCtrl, 'activeController must be instantiated');
        assert.equal(activeCtrl.camera.aspect, 280 / 350, 'Camera aspect ratio must match 280x350 computed layout');

        // Click toggle button again: 3D -> 2D
        dom.toggle.dispatchEvent({ type: 'click' });

        assert.equal(dom.viewer.hidden, true, 'viewer must be hidden after switching back to 2D');
        assert.equal(dom.flat.hidden, false, 'flat cover must be restored');
        assert.equal(dom.buttons.hidden, true, 'stage buttons must be hidden in 2D');
        assert.equal(dom.toggle.textContent, 'Xem 3D');
        assert.equal(dom.toggle.getAttribute('aria-pressed'), 'false');
        assert.equal(toggleCtrl.getController(), null, 'activeController must be null after returning to 2D');

        toggleCtrl.destroy();
    } finally {
        env.restore();
    }
});

test('100-Cycle Rapid Toggle Stress: Zero state corruption or orphaned canvases', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);

        for (let i = 0; i < 100; i++) {
            dom.toggle.dispatchEvent({ type: 'click' });

            const is3D = (i % 2 === 0); // 0 -> 3D, 1 -> 2D, ...
            if (is3D) {
                assert.equal(dom.viewer.hidden, false);
                assert.equal(dom.flat.hidden, true);
                assert.equal(dom.buttons.hidden, false);
                assert.equal(dom.toggle.textContent, 'Xem 2D');
                assert.equal(dom.toggle.getAttribute('aria-pressed'), 'true');
                assert.ok(toggleCtrl.getController() !== null);
                assert.equal(dom.viewer.children.length, 1, 'Exactly one canvas attached in 3D');
            } else {
                assert.equal(dom.viewer.hidden, true);
                assert.equal(dom.flat.hidden, false);
                assert.equal(dom.buttons.hidden, true);
                assert.equal(dom.toggle.textContent, 'Xem 3D');
                assert.equal(dom.toggle.getAttribute('aria-pressed'), 'false');
                assert.equal(toggleCtrl.getController(), null);
                assert.equal(dom.viewer.children.length, 0, 'Zero canvases left in viewer when 2D');
            }
        }

        assert.equal(dom.viewer.hidden, true);
        assert.equal(dom.flat.hidden, false);
        assert.equal(dom.toggle.textContent, 'Xem 3D');
        assert.equal(dom.viewer.children.length, 0);

        toggleCtrl.destroy();
    } finally {
        env.restore();
    }
});

test('setupBookViewerToggle: button controls (zoom in, zoom out, reset view) trigger correctly', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);
        dom.toggle.dispatchEvent({ type: 'click' }); // Open 3D
        const ctrl = toggleCtrl.getController();

        let adjustedCount = 0;
        let lastZoom = 0;
        let resetCount = 0;

        const origAdjust = ctrl.adjustView;
        const origReset = ctrl.resetView;
        ctrl.adjustView = (yaw, pitch, zoom) => {
            adjustedCount++;
            lastZoom = zoom;
            origAdjust(yaw, pitch, zoom);
        };
        ctrl.resetView = () => {
            resetCount++;
            origReset();
        };

        // Click zoom in
        dom.btnIn.dispatchEvent({
            type: 'click',
            bubbles: true,
            target: dom.btnIn,
        });
        assert.equal(adjustedCount, 1, 'Zoom in must call adjustView');
        assert.equal(lastZoom, 0.1, 'Zoom in step should be +0.1');

        // Click zoom out
        dom.btnOut.dispatchEvent({
            type: 'click',
            bubbles: true,
            target: dom.btnOut,
        });
        assert.equal(adjustedCount, 2, 'Zoom out must call adjustView');
        assert.equal(lastZoom, -0.1, 'Zoom out step should be -0.1');

        // Click reset
        dom.btnReset.dispatchEvent({
            type: 'click',
            bubbles: true,
            target: dom.btnReset,
        });
        assert.equal(resetCount, 1, 'Reset button must call resetView');

        toggleCtrl.destroy();
    } finally {
        env.restore();
    }
});

test('setupBookViewerToggle: pagehide and motion changes trigger showFlat() safely', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);
        dom.toggle.dispatchEvent({ type: 'click' }); // Open 3D
        assert.equal(dom.viewer.hidden, false);

        // Simulate pagehide without bfcache persistence
        globalThis.window.dispatchEvent({ type: 'pagehide', persisted: false });
        assert.equal(dom.viewer.hidden, true, 'pagehide must revert view to flat 2D');
        assert.equal(toggleCtrl.getController(), null);

        toggleCtrl.destroy();
    } finally {
        env.restore();
    }
});

// -------------------------------------------------------------
// SUITE 3: WebGL Context & Resource Leaks Under Thrash
// -------------------------------------------------------------
console.log('\n--- SUITE 3: WebGL Context & Resource Leaks Under Thrash ---');

test('50 Mount & Unmount Cycles of initBookViewer3D: 100% Geometry, Material & Texture Disposal', () => {
    const env = installBrowserMocks();

    let totalGeosDisposed = 0;
    let totalMatsDisposed = 0;
    let totalTexsDisposed = 0;
    let renderersDisposed = 0;
    let contextLossesForced = 0;

    const origBoxGeoDispose = THREE.BoxGeometry.prototype.dispose;
    THREE.BoxGeometry.prototype.dispose = function () {
        totalGeosDisposed++;
        return origBoxGeoDispose.call(this);
    };

    const origMatDispose = THREE.MeshStandardMaterial.prototype.dispose;
    THREE.MeshStandardMaterial.prototype.dispose = function () {
        totalMatsDisposed++;
        return origMatDispose.call(this);
    };

    const origTexDispose = THREE.Texture.prototype.dispose;
    THREE.Texture.prototype.dispose = function () {
        totalTexsDisposed++;
        return origTexDispose.call(this);
    };

    // Spy on WebGLRenderer instance creation via outputColorSpace descriptor
    const origDesc = Object.getOwnPropertyDescriptor(THREE.WebGLRenderer.prototype, 'outputColorSpace');
    Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', {
        set(val) {
            const origDispose = this.dispose;
            this.dispose = function () {
                renderersDisposed++;
                return origDispose ? origDispose.call(this) : undefined;
            };
            const origForce = this.forceContextLoss;
            this.forceContextLoss = function () {
                contextLossesForced++;
                return origForce ? origForce.call(this) : undefined;
            };
            origDesc.set.call(this, val);
        },
        get() {
            return origDesc.get.call(this);
        },
        configurable: true,
    });

    const container = new MockElement('div', {
        id: 'book-3d-viewer',
        clientWidth: 280,
        clientHeight: 350,
        dataset: { title: 'Sách Kiểm Thử Rò Rỉ', tone: '1' },
    });

    try {
        for (let cycle = 0; cycle < 50; cycle++) {
            const ctrl = bookViewer.initBookViewer3D(container);
            assert.ok(ctrl, `Cycle ${cycle}: controller must be created`);
            assert.equal(container.children.length, 1, `Cycle ${cycle}: canvas must be appended`);

            ctrl.destroy();
            assert.equal(container.children.length, 0, `Cycle ${cycle}: canvas must be removed on destroy`);
        }

        assert.equal(renderersDisposed, 50, 'All 50 WebGLRenderers must have dispose() called');
        assert.equal(contextLossesForced, 50, 'All 50 WebGLRenderers must force context loss');
        assert.ok(totalGeosDisposed >= 150, `At least 150 geometries disposed (got ${totalGeosDisposed})`);
        assert.ok(totalMatsDisposed >= 400, `At least 400 materials disposed (got ${totalMatsDisposed})`);
        assert.ok(totalTexsDisposed >= 150, `At least 150 textures disposed (got ${totalTexsDisposed})`);
    } finally {
        THREE.BoxGeometry.prototype.dispose = origBoxGeoDispose;
        THREE.MeshStandardMaterial.prototype.dispose = origMatDispose;
        THREE.Texture.prototype.dispose = origTexDispose;
        Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', origDesc);
        env.restore();
    }
});

test('50 Mount & Unmount Cycles of initHero3D: Clean Teardown & DOM Restoration', () => {
    const env = installBrowserMocks();

    let renderersDisposed = 0;
    let contextLossesForced = 0;

    const origDesc = Object.getOwnPropertyDescriptor(THREE.WebGLRenderer.prototype, 'outputColorSpace');
    Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', {
        set(val) {
            const origDispose = this.dispose;
            this.dispose = function () {
                renderersDisposed++;
                return origDispose ? origDispose.call(this) : undefined;
            };
            const origForce = this.forceContextLoss;
            this.forceContextLoss = function () {
                contextLossesForced++;
                return origForce ? origForce.call(this) : undefined;
            };
            origDesc.set.call(this, val);
        },
        get() {
            return origDesc.get.call(this);
        },
        configurable: true,
    });

    const stage = new MockElement('div', {
        className: 'book-stage book-stage-enlarged',
        dataset: { renderer: 'static' },
        clientWidth: 400,
        clientHeight: 400,
    });
    const fallback = new MockElement('div', { className: 'stage-fallback' });
    stage.appendChild(fallback);

    try {
        for (let cycle = 0; cycle < 50; cycle++) {
            const ctrl = heroScene.initHeroScene(stage, { pair: true });
            assert.ok(ctrl, `Hero cycle ${cycle}: controller must be created`);

            // Step 1 RAF frame to trigger activateCanvas()
            env.stepRAF();
            assert.equal(stage.dataset.renderer, 'threejs', 'Stage dataset must be threejs');

            ctrl.destroy();
            assert.equal(stage.dataset.renderer, 'static', 'Stage dataset must be reset to static');
            assert.equal(stage.querySelectorAll('.three-stage-canvas').length, 0, 'Canvas must be removed');
        }

        assert.equal(renderersDisposed, 50, 'All 50 Hero WebGLRenderers must have dispose() called');
        assert.equal(contextLossesForced, 50, 'All 50 Hero WebGLRenderers must force context loss');
    } finally {
        Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', origDesc);
        env.restore();
    }
});

// -------------------------------------------------------------
// SUITE 4: Continuous RAF Cancellation & Post-Destroy Ticks
// -------------------------------------------------------------
console.log('\n--- SUITE 4: Continuous RAF Cancellation & Post-Destroy Ticks ---');

test('initBookViewer3D halts continuous RAF immediately on destroy() with zero orphaned frames', () => {
    const env = installBrowserMocks();

    const container = new MockElement('div', {
        id: 'book-3d-viewer',
        dataset: { title: 'RAF Test', tone: '1' },
    });

    try {
        const ctrl = bookViewer.initBookViewer3D(container);
        assert.equal(env.activeRafs.size, 1, 'One RAF scheduled on start');

        // Step 1 frame
        env.stepRAF(1016.67);
        assert.equal(env.activeRafs.size, 1, 'Next RAF loop scheduled');

        // Destroy
        ctrl.destroy();

        assert.equal(env.activeRafs.size, 0, 'RAF must be cancelled on destroy()');

        // Advance simulated time: ensure zero stray ticks
        let strayTicks = 0;
        for (const [id, cb] of env.activeRafs.entries()) {
            cb(2000);
            strayTicks++;
        }
        assert.equal(strayTicks, 0, 'Zero stray ticks executed');
    } finally {
        env.restore();
    }
});

// -------------------------------------------------------------
// SUITE 5: 2.5D Card Tilt & catalog:rendered AJAX Sync
// -------------------------------------------------------------
console.log('\n--- SUITE 5: 2.5D Card Tilt & catalog:rendered Sync ---');

test('initCardTilt handles rapid catalog:rendered burst without throwing or duplicate glare', () => {
    const card = new MockElement('div', {
        className: 'book-card p-3',
        clientWidth: 220,
        clientHeight: 300,
    });
    const root = new MockElement('div');
    root.appendChild(card);

    const env = installBrowserMocks({ root });

    try {
        const tiltInstance = cardTilt.initCardTilt();
        assert.ok(tiltInstance, 'initCardTilt must return controller');

        // Simulate pointer move over card
        const pointerMoveHandlers = env.docListeners.get('pointermove');
        for (const h of pointerMoveHandlers) {
            h({
                pointerType: 'mouse',
                target: card,
                clientX: 100,
                clientY: 100,
            });
        }

        const glare = card.querySelector('.card-tilt-glare');
        assert.ok(glare, 'Glare overlay must be attached to card');
        assert.equal(glare.style.pointerEvents, 'none', 'Glare must be pointer-events: none to prevent click blocking');

        // Rapidly dispatch 50 catalog:rendered events
        for (let i = 0; i < 50; i++) {
            globalThis.document.dispatchEvent({ type: 'catalog:rendered' });
        }

        // Verify no duplicate glare elements were injected
        const allGlares = card.querySelectorAll('.card-tilt-glare');
        assert.equal(allGlares.length, 1, 'Must have at most 1 glare element per card');

        tiltInstance.destroy();
    } finally {
        env.restore();
    }
});

// -------------------------------------------------------------
// SUITE 6: ResizeObserver Stress & Boundary Geometry
// -------------------------------------------------------------
console.log('\n--- SUITE 6: ResizeObserver Stress & Boundary Geometry ---');

test('ResizeObserver in initBookViewer3D handles zero and extreme bounds safely', () => {
    let resizeCallback = null;
    class MockResizeObserver {
        constructor(cb) {
            resizeCallback = cb;
        }
        observe() {}
        disconnect() {
            resizeCallback = null;
        }
    }

    const origRO = globalThis.ResizeObserver;
    globalThis.ResizeObserver = MockResizeObserver;
    const env = installBrowserMocks();

    const container = new MockElement('div', {
        id: 'book-3d-viewer',
        dataset: { title: 'Resize Test', tone: '1' },
    });

    try {
        const ctrl = bookViewer.initBookViewer3D(container);
        assert.ok(resizeCallback, 'ResizeObserver callback must be registered');

        const testRects = [
            { width: 0, height: 0 },
            { width: 10, height: 500 },
            { width: 3840, height: 2160 },
            { width: 280, height: 350 },
        ];

        for (const rect of testRects) {
            assert.doesNotThrow(() => {
                resizeCallback([{ target: container, contentRect: rect }]);
            });
            if (rect.width && rect.height) {
                assert.equal(Number.isFinite(ctrl.camera.aspect), true, 'Aspect ratio must remain finite');
                assert.ok(ctrl.camera.aspect > 0, 'Aspect ratio must be positive');
            }
        }

        ctrl.destroy();
        assert.equal(resizeCallback, null, 'ResizeObserver must be disconnected on destroy()');
    } finally {
        env.restore();
        globalThis.ResizeObserver = origRO;
    }
});

// -------------------------------------------------------------
// SUITE 7: Adversarial Edge Cases & Hostile Environment Scenarios
// -------------------------------------------------------------
console.log('\n--- SUITE 7: Adversarial Edge Cases & Hostile Scenarios ---');

test('Adversarial WebGL Failure: setupBookViewerToggle catches context creation crash gracefully', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    // Make canvas.getContext('webgl2') throw an unexpected GPU crash / out-of-memory error
    let failCreation = false;
    const origCreateElement = globalThis.document.createElement;
    globalThis.document.createElement = (tag) => {
        if (tag === 'canvas' && failCreation) {
            throw new Error('GPU context initialization failed: OUT_OF_MEMORY');
        }
        return origCreateElement(tag);
    };

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);
        assert.ok(toggleCtrl);

        // Turn on failure condition
        failCreation = true;

        // Click toggle to 3D
        dom.toggle.dispatchEvent({ type: 'click' });

        // Assertions: Must safely fall back to flat view, show error message, and re-enable toggle
        assert.equal(dom.viewer.hidden, true, 'Viewer must remain hidden on crash');
        assert.equal(dom.flat.hidden, false, 'Flat book cover must remain visible');
        assert.equal(dom.buttons.hidden, true, 'Stage buttons must remain hidden');
        assert.equal(dom.toggle.disabled, false, 'Toggle button must remain re-enabled');
        assert.equal(dom.message.hidden, false, 'Error message must be shown to user');
        assert.ok(dom.message.textContent.length > 0, 'Error message text must not be empty');
        assert.equal(toggleCtrl.getController(), null, 'Active controller must be null');

        toggleCtrl.destroy();
    } finally {
        globalThis.document.createElement = origCreateElement;
        env.restore();
    }
});

test('Sudden Unmount during active pointer drag: No dangling window listener leaks', () => {
    const env = installBrowserMocks();
    const container = new MockElement('div', {
        id: 'book-3d-viewer',
        dataset: { title: 'Drag Unmount Test', tone: '1' },
    });

    try {
        const ctrl = bookViewer.initBookViewer3D(container);
        const canvas = container.querySelector('canvas');
        assert.ok(canvas);

        // Start drag on canvas
        canvas.dispatchEvent({
            type: 'pointerdown',
            clientX: 100,
            clientY: 100,
            button: 0,
            isPrimary: true,
        });

        // Verify window listeners for pointermove exist
        assert.ok(env.winListeners.get('pointermove')?.size > 0, 'Window pointermove listener attached');

        // Unmount while dragging!
        ctrl.destroy();

        // Window pointermove and pointerup listeners must be cleanly removed
        assert.equal(env.winListeners.get('pointermove')?.size ?? 0, 0, 'Window pointermove listener removed on destroy');
        assert.equal(env.winListeners.get('pointerup')?.size ?? 0, 0, 'Window pointerup listener removed on destroy');

        // Dispatching stray pointermove on window does not throw or crash
        assert.doesNotThrow(() => {
            globalThis.window.dispatchEvent({
                type: 'pointermove',
                clientX: 200,
                clientY: 200,
                isPrimary: true,
            });
        });
    } finally {
        env.restore();
    }
});

test('Idempotency: Multiple destroy() calls on all controllers do not throw', () => {
    const dom = setupMockBookDetailDOM();
    const env = installBrowserMocks({ root: dom.root });

    try {
        const toggleCtrl = bookViewer.setupBookViewerToggle(dom.viewer);
        dom.toggle.dispatchEvent({ type: 'click' });
        const viewerCtrl = toggleCtrl.getController();

        assert.doesNotThrow(() => {
            viewerCtrl.destroy();
            viewerCtrl.destroy(); // Second call
        });

        assert.doesNotThrow(() => {
            toggleCtrl.destroy();
            toggleCtrl.destroy(); // Second call
        });

        const stage = new MockElement('div', {
            className: 'book-stage',
            clientWidth: 400,
            clientHeight: 400,
        });
        const heroCtrl = heroScene.initHeroScene(stage);
        assert.doesNotThrow(() => {
            heroCtrl.destroy();
            heroCtrl.destroy(); // Second call
        });

        const tiltCtrl = cardTilt.initCardTilt();
        assert.doesNotThrow(() => {
            tiltCtrl.destroy();
            tiltCtrl.destroy(); // Second call
        });
    } finally {
        env.restore();
    }
});

test('Double disposal idempotency on bookMesh.dispose()', () => {
    const book = bookMesh.createBookMesh({
        title: 'Thử nghiệm hủy kép',
        author: 'Đội ngũ HUIT',
        tone: 3,
    });

    assert.doesNotThrow(() => {
        book.dispose();
        book.dispose(); // Double dispose
    });
});

// -------------------------------------------------------------
// SUMMARY & EXIT
// -------------------------------------------------------------
console.log('\n================================================================');
console.log(`M3 EMPIRICAL TEST SUMMARY: ${passedTests}/${totalTests} PASSED`);
if (failures.length > 0) {
    console.error(`FAILURES DETECTED: ${failures.length}`);
    for (const f of failures) {
        console.error(`  - ${f.name}`);
    }
    process.exit(1);
} else {
    console.log('ALL EMPIRICAL LIFECYCLE & STRESS TESTS PASSED WITH 100% SUCCESS.');
    console.log('================================================================');
}
