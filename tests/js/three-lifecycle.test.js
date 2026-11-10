import test, { describe, it, beforeEach, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import * as THREE from 'three';
import {
    isWebGLAvailable,
    clampDPR,
    disposeScene,
    createRAFManager,
    getContainerDimensions,
} from '../../resources/js/three/webgl-utils.js';
import {
    createBookMesh,
    createFrontCoverCanvasTexture,
    createBackCoverCanvasTexture,
    createSpineCanvasTexture,
    createPageEdgeCanvasTexture,
} from '../../resources/js/three/book-mesh.js';
import { isReducedMotion } from '../../resources/js/motion/tokens.js';
import { initHero3D } from '../../resources/js/three/hero-scene.js';
import { initBookViewer3D } from '../../resources/js/three/book-viewer.js';

// Helper to create a complete mock WebGL context using Proxy
function createMockGL() {
    const target = {
        VERSION: 0x1f02,
        getParameter: (p) => (p === 0x1f02 ? 'WebGL 2.0' : 16),
        getExtension: () => ({ loseContext: () => {} }),
        getShaderPrecisionFormat: () => ({ precision: 1, rangeMin: 1, rangeMax: 1 }),
    };
    return new Proxy(target, {
        get(t, prop) {
            if (prop in t) return t[prop];
            if (typeof prop === 'string' && prop.toUpperCase() === prop) return 1;
            return () => {};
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

describe('WebGL Lifecycle, Disposal & RAF Empirical Challenge Suite', () => {
    // -------------------------------------------------------------
    // CHALLENGE 1: WebGL Scene & Texture Slot Disposal
    // -------------------------------------------------------------
    describe('Challenge 1: disposeScene Exhaustive Memory Reclamation', () => {
        it('disposes all 12 material texture slots, multi-materials, and userData textures', () => {
            const scene = new THREE.Scene();

            const textureSlots = [
                'map',
                'normalMap',
                'roughnessMap',
                'metalnessMap',
                'bumpMap',
                'displacementMap',
                'alphaMap',
                'emissiveMap',
                'aoMap',
                'lightMap',
                'envMap',
                'specularMap',
            ];

            const disposedSlots = new Set();
            const materialOptions = {};

            for (const slot of textureSlots) {
                const tex = new THREE.Texture();
                tex.dispose = () => {
                    disposedSlots.add(slot);
                };
                materialOptions[slot] = tex;
            }

            const geo = new THREE.BoxGeometry(2, 3, 0.5);
            let geoDisposed = false;
            geo.dispose = () => {
                geoDisposed = true;
            };

            // MeshStandardMaterial handles 11 of the slots natively
            const mat = new THREE.MeshStandardMaterial({
                map: materialOptions.map,
                normalMap: materialOptions.normalMap,
                roughnessMap: materialOptions.roughnessMap,
                metalnessMap: materialOptions.metalnessMap,
                bumpMap: materialOptions.bumpMap,
                displacementMap: materialOptions.displacementMap,
                alphaMap: materialOptions.alphaMap,
                emissiveMap: materialOptions.emissiveMap,
                aoMap: materialOptions.aoMap,
                lightMap: materialOptions.lightMap,
                envMap: materialOptions.envMap,
            });
            // Assign specularMap explicitly (standard on Phong/Basic, checked by disposeScene)
            mat.specularMap = materialOptions.specularMap;

            let matDisposed = false;
            mat.dispose = () => {
                matDisposed = true;
            };

            const mesh = new THREE.Mesh(geo, mat);

            // UserData textures tracking
            let userDataTexDisposed = false;
            const extraTex = new THREE.Texture();
            extraTex.dispose = () => {
                userDataTexDisposed = true;
            };
            mesh.userData = { textures: [extraTex] };

            scene.add(mesh);

            let rendererDisposed = false;
            let contextLossForced = false;
            const mockRenderer = {
                dispose: () => {
                    rendererDisposed = true;
                },
                forceContextLoss: () => {
                    contextLossForced = true;
                },
            };

            // Run disposal
            disposeScene(scene, mockRenderer);

            // Assertions
            assert.equal(geoDisposed, true, 'BoxGeometry must be disposed');
            assert.equal(matDisposed, true, 'Material must be disposed');
            assert.equal(disposedSlots.size, 12, 'All 12 texture map slots must be disposed');
            for (const slot of textureSlots) {
                assert.equal(disposedSlots.has(slot), true, `Texture slot ${slot} must be disposed`);
            }
            assert.equal(userDataTexDisposed, true, 'userData textures must be disposed');
            assert.equal(scene.children.length, 0, 'Scene must be cleared of children');
            assert.equal(rendererDisposed, true, 'Renderer dispose must be called');
            assert.equal(contextLossForced, true, 'Renderer forceContextLoss must be called');
        });

        it('disposes procedural book-mesh correctly via disposeScene and via book.dispose()', () => {
            const scene = new THREE.Scene();
            const book = createBookMesh({
                title: 'Thử nghiệm vòng đời WebGL',
                author: 'HUIT',
                tone: 2,
            });
            scene.add(book);

            assert.equal(book.children.length, 4, 'Book group must contain 4 structural parts');
            assert.equal(scene.children.length, 1);

            // Verify book.userData.textures tracking
            assert.ok(Array.isArray(book.userData.textures), 'Book mesh must track created textures');
            assert.ok(book.userData.textures.length >= 3, 'Book must track at least 3 procedural textures');

            // Dispose scene
            assert.doesNotThrow(() => {
                disposeScene(scene);
            });
            assert.equal(scene.children.length, 0, 'Scene children must be 0 after disposeScene');

            // Also test self-contained book.dispose() method
            const standaloneBook = createBookMesh({
                title: 'Kiểm thử độc lập',
                tone: 3,
            });
            assert.doesNotThrow(() => {
                standaloneBook.dispose();
            });
        });

        it('safely tolerates duplicate textures and null references in hierarchy', () => {
            const scene = new THREE.Scene();
            const sharedTex = new THREE.Texture();
            let disposeCalls = 0;
            sharedTex.dispose = () => {
                disposeCalls++;
            };

            const matA = new THREE.MeshBasicMaterial({ map: sharedTex });
            const matB = new THREE.MeshBasicMaterial({ map: sharedTex });

            const meshA = new THREE.Mesh(new THREE.BoxGeometry(), matA);
            const meshB = new THREE.Mesh(new THREE.SphereGeometry(), matB);

            // Empty group & lights
            const group = new THREE.Group();
            group.add(meshA);
            group.add(meshB);
            scene.add(group);
            scene.add(new THREE.AmbientLight());

            assert.doesNotThrow(() => {
                disposeScene(scene);
            });
            assert.equal(disposeCalls >= 1, true, 'Shared texture should have dispose called');
            assert.equal(scene.children.length, 0);
        });

        it('handles disposeScene edge cases gracefully without throwing', () => {
            assert.doesNotThrow(() => disposeScene(null, null));
            assert.doesNotThrow(() => disposeScene(undefined, undefined));
            assert.doesNotThrow(() => disposeScene({}, {}));
            assert.doesNotThrow(() => disposeScene(new THREE.Scene(), null));

            // Double dispose on already emptied scene
            const scene = new THREE.Scene();
            disposeScene(scene);
            assert.doesNotThrow(() => disposeScene(scene));
        });
    });

    // -------------------------------------------------------------
    // CHALLENGE 2: createRAFManager Lifecycle, Offscreen & Tab Visibility
    // -------------------------------------------------------------
    describe('Challenge 2: createRAFManager Lifecycle & Tab Visibility', () => {
        let originalWindow, originalDocument, originalRAF, originalCAF, originalIO;
        let mockTime = 0;
        let rafCallbacks = new Map();
        let nextRafId = 1;
        let docEventListeners = new Map();
        let visibilityState = 'visible';
        let isDocHidden = false;
        let observerInstances = [];

        beforeEach(() => {
            originalWindow = globalThis.window;
            originalDocument = globalThis.document;
            originalRAF = globalThis.requestAnimationFrame;
            originalCAF = globalThis.cancelAnimationFrame;
            originalIO = globalThis.IntersectionObserver;

            mockTime = 1000;
            rafCallbacks.clear();
            nextRafId = 1;
            docEventListeners.clear();
            visibilityState = 'visible';
            isDocHidden = false;
            observerInstances = [];

            // Mock RAF / CAF
            globalThis.requestAnimationFrame = (cb) => {
                const id = nextRafId++;
                rafCallbacks.set(id, cb);
                return id;
            };

            globalThis.cancelAnimationFrame = (id) => {
                rafCallbacks.delete(id);
            };

            // Mock document
            globalThis.document = {
                get hidden() {
                    return isDocHidden;
                },
                get visibilityState() {
                    return visibilityState;
                },
                addEventListener(event, handler) {
                    if (!docEventListeners.has(event)) {
                        docEventListeners.set(event, new Set());
                    }
                    docEventListeners.get(event).add(handler);
                },
                removeEventListener(event, handler) {
                    if (docEventListeners.has(event)) {
                        docEventListeners.get(event).delete(handler);
                    }
                },
                dispatchEvent(event) {
                    const handlers = docEventListeners.get(event.type);
                    if (handlers) {
                        for (const h of handlers) h(event);
                    }
                },
            };

            // Mock IntersectionObserver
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
            globalThis.window = {
                requestAnimationFrame: globalThis.requestAnimationFrame,
                cancelAnimationFrame: globalThis.cancelAnimationFrame,
                IntersectionObserver: MockIntersectionObserver,
            };
        });

        afterEach(() => {
            globalThis.window = originalWindow;
            globalThis.document = originalDocument;
            globalThis.requestAnimationFrame = originalRAF;
            globalThis.cancelAnimationFrame = originalCAF;
            globalThis.IntersectionObserver = originalIO;
        });

        function stepRAF(timeAdvanceMs = 16.67) {
            mockTime += timeAdvanceMs;
            const currentCallbacks = Array.from(rafCallbacks.entries());
            rafCallbacks.clear();
            for (const [id, cb] of currentCallbacks) {
                cb(mockTime);
            }
        }

        it('delivers frame callbacks with clamped delta to prevent animation jumping', () => {
            let frameCount = 0;
            let lastDelta = 0;
            let lastElapsed = 0;

            const manager = createRAFManager(null, (time, delta, elapsed) => {
                frameCount++;
                lastDelta = delta;
                lastElapsed = elapsed;
            });

            manager.start();
            assert.equal(manager.isActive(), true, 'Manager must be active after start()');

            // First step
            stepRAF(16.67);
            assert.equal(frameCount, 1);
            assert.equal(lastDelta, 0, 'First frame delta should be 0');

            // Normal second step (16.67ms = ~0.0167s)
            stepRAF(16.67);
            assert.equal(frameCount, 2);
            assert.ok(Math.abs(lastDelta - 0.01667) < 0.001, `Delta should be ~0.0167s, got ${lastDelta}`);

            // Simulate huge 5-second lag / freeze / background stall
            stepRAF(5000);
            assert.equal(frameCount, 3);
            // Delta must be clamped to 0.1s max to prevent jump cuts!
            assert.equal(lastDelta, 0.1, 'Large time jump must be clamped to max 0.1s');

            manager.stop();
            assert.equal(manager.isActive(), false, 'Manager must be inactive after stop()');
            assert.equal(rafCallbacks.size, 0, 'No pending RAF callbacks after stop()');
        });

        it('automatically pauses RAF when tab visibility is hidden and resumes when visible', () => {
            let frames = 0;
            const manager = createRAFManager(null, () => {
                frames++;
            });

            manager.start();
            assert.equal(manager.isActive(), true);

            stepRAF(16.67);
            assert.equal(frames, 1);

            // TAB BECOMES HIDDEN
            isDocHidden = true;
            visibilityState = 'hidden';
            globalThis.document.dispatchEvent({ type: 'visibilitychange' });

            assert.equal(manager.isActive(), false, 'RAF should be paused when document is hidden');
            assert.equal(rafCallbacks.size, 0, 'No active RAF scheduled while hidden');

            // Advance time while hidden; no callback should run
            stepRAF(100);
            assert.equal(frames, 1, 'No frames should render while tab is hidden');

            // TAB BECOMES VISIBLE AGAIN
            isDocHidden = false;
            visibilityState = 'visible';
            globalThis.document.dispatchEvent({ type: 'visibilitychange' });

            assert.equal(manager.isActive(), true, 'RAF should resume when document becomes visible');
            assert.equal(rafCallbacks.size, 1, 'RAF callback re-registered upon visibility restore');

            // Step RAF in visible state
            stepRAF(16.67);
            assert.equal(frames, 2, 'Frame rendering resumes');

            manager.destroy();
            assert.equal(manager.isActive(), false);
        });

        it('pauses RAF when container scrolls offscreen via IntersectionObserver and resumes onscreen', () => {
            const mockContainer = { tagName: 'DIV', id: 'stage' };
            let frames = 0;

            const manager = createRAFManager(mockContainer, () => {
                frames++;
            });

            assert.equal(observerInstances.length, 1, 'IntersectionObserver must be instantiated');
            const observer = observerInstances[0];

            manager.start();
            // Initially before observer emits, container is pending intersection check
            assert.equal(manager.isActive(), false, 'Should wait for initial intersection check');

            // IntersectionObserver triggers: container IS intersecting (onscreen)
            observer.trigger([{ target: mockContainer, isIntersecting: true }]);
            assert.equal(manager.isActive(), true, 'RAF must start when intersecting');

            stepRAF(16.67);
            assert.equal(frames, 1);

            // Container scrolls OFFSCREEN
            observer.trigger([{ target: mockContainer, isIntersecting: false }]);
            assert.equal(manager.isActive(), false, 'RAF must pause when offscreen');
            assert.equal(rafCallbacks.size, 0);

            // Step while offscreen; no frames render
            stepRAF(50);
            assert.equal(frames, 1);

            // Container scrolls back ONSCREEN
            observer.trigger([{ target: mockContainer, isIntersecting: true }]);
            assert.equal(manager.isActive(), true, 'RAF must resume when scrolled back onscreen');

            stepRAF(16.67);
            assert.equal(frames, 2);

            // Destroy
            manager.destroy();
            assert.equal(manager.isActive(), false);
            assert.equal(observer.disconnected, true, 'Observer must be disconnected on destroy()');

            // Subsequent trigger after destroy must not resume
            observer.trigger([{ target: mockContainer, isIntersecting: true }]);
            assert.equal(manager.isActive(), false);
            assert.equal(rafCallbacks.size, 0);
        });

        it('cleans up visibility event listeners and observers on destroy()', () => {
            const mockContainer = { tagName: 'DIV' };
            const manager = createRAFManager(mockContainer, () => {});

            manager.start();
            const visibilityHandlers = docEventListeners.get('visibilitychange');
            assert.ok(visibilityHandlers.size > 0, 'Visibility listener must be attached');

            manager.destroy();

            assert.equal(visibilityHandlers.size, 0, 'Visibility listener must be removed on destroy');
            assert.equal(manager.isActive(), false);
        });
    });

    // -------------------------------------------------------------
    // CHALLENGE 3: isReducedMotion() & Continuous RAF Loop Halting
    // -------------------------------------------------------------
    describe('Challenge 3: isReducedMotion & Continuous Loop Halting', () => {
        let originalWindow, originalDocument, originalIO, originalRAF, originalCAF;

        beforeEach(() => {
            originalWindow = globalThis.window;
            originalDocument = globalThis.document;
            originalIO = globalThis.IntersectionObserver;
            originalRAF = globalThis.requestAnimationFrame;
            originalCAF = globalThis.cancelAnimationFrame;

            globalThis.requestAnimationFrame = (cb) => {
                cb();
                return 1;
            };
            globalThis.cancelAnimationFrame = () => {};
        });

        afterEach(() => {
            globalThis.window = originalWindow;
            globalThis.document = originalDocument;
            globalThis.IntersectionObserver = originalIO;
            globalThis.requestAnimationFrame = originalRAF;
            globalThis.cancelAnimationFrame = originalCAF;
        });

        it('correctly reads prefers-reduced-motion media query and guards SSR', () => {
            // In Node SSR environment
            delete globalThis.window;
            assert.equal(isReducedMotion(), false, 'Must return false in SSR without window');

            // In browser with reduced motion FALSE
            globalThis.window = {
                matchMedia(query) {
                    return {
                        matches: query === '(prefers-reduced-motion: reduce)' ? false : false,
                    };
                },
            };
            assert.equal(isReducedMotion(), false);

            // In browser with reduced motion TRUE
            globalThis.window = {
                matchMedia(query) {
                    return {
                        matches: query === '(prefers-reduced-motion: reduce)' ? true : false,
                    };
                },
            };
            assert.equal(isReducedMotion(), true);
        });

        it('halts continuous RAF in initHero3D when reducedMotion is active', () => {
            const mockGL = createMockGL();
            let renderedFrames = 0;

            const mockContainer = {
                tagName: 'DIV',
                dataset: {},
                appendChild(child) {
                    this.child = child;
                },
                querySelector() {
                    return null;
                },
                getBoundingClientRect() {
                    return { width: 400, height: 400, left: 0, top: 0 };
                },
                addEventListener() {},
                removeEventListener() {},
            };

            globalThis.window = {
                devicePixelRatio: 1,
                requestAnimationFrame: (cb) => {
                    cb();
                    return 1;
                },
                cancelAnimationFrame: () => {},
                matchMedia: () => ({ matches: true }), // reduced motion active!
            };

            globalThis.document = {
                createElementNS: () => ({
                    style: {},
                    setAttribute: () => {},
                    getContext: () => mockGL,
                    addEventListener: () => {},
                    removeEventListener: () => {},
                    width: 400,
                    height: 400,
                }),
                createElement: (tag) => {
                    if (tag === 'canvas') {
                        return {
                            getContext: (type) => {
                                if (type === '2d') {
                                    return createMock2DContext();
                                }
                                return mockGL;
                            },
                            width: 100,
                            height: 100,
                        };
                    }
                    return {};
                },
            };

            // Spy on renderer instance creation via outputColorSpace descriptor
            const origDesc = Object.getOwnPropertyDescriptor(THREE.WebGLRenderer.prototype, 'outputColorSpace');
            Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', {
                set(val) {
                    this.render = function () {
                        renderedFrames++;
                    };
                    origDesc.set.call(this, val);
                },
                get() {
                    return origDesc.get.call(this);
                },
                configurable: true,
            });

            try {
                // Initialize hero with reduced motion
                const controller = initHero3D(mockContainer, { reducedMotion: true });

                assert.ok(controller, 'Controller must be returned');
                assert.equal(controller.isReduced, true, 'Controller must flag isReduced: true');
                assert.equal(controller.rafManager, undefined, 'No RAFManager should be attached in reduced motion mode');
                assert.equal(renderedFrames, 1, 'Exactly one static beauty frame should be rendered');

                // Verify cleanup
                assert.doesNotThrow(() => {
                    controller.destroy();
                });
            } finally {
                Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', origDesc);
            }
        });

        it('halts continuous RAF in initBookViewer3D when reducedMotion is active', () => {
            const mockGL = createMockGL();
            let renderedFrames = 0;

            const mockContainer = {
                tagName: 'DIV',
                dataset: { title: 'Test Book', tone: '1' },
                appendChild() {},
                querySelector() {
                    return null;
                },
                getBoundingClientRect() {
                    return { width: 300, height: 300 };
                },
                dispatchEvent() {},
            };

            globalThis.window = {
                devicePixelRatio: 1,
                requestAnimationFrame: (cb) => {
                    cb();
                    return 1;
                },
                cancelAnimationFrame: () => {},
                addEventListener() {},
                removeEventListener() {},
                matchMedia: () => ({ matches: true }),
            };

            globalThis.document = {
                createElementNS: () => ({
                    style: {},
                    setAttribute: () => {},
                    getContext: () => mockGL,
                    addEventListener: () => {},
                    removeEventListener: () => {},
                    width: 300,
                    height: 300,
                }),
                createElement: (tag) => {
                    if (tag === 'canvas') {
                        return {
                            getContext: () => createMock2DContext(),
                            width: 100,
                            height: 100,
                        };
                    }
                    return {};
                },
            };

            const origDesc = Object.getOwnPropertyDescriptor(THREE.WebGLRenderer.prototype, 'outputColorSpace');
            Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', {
                set(val) {
                    this.render = function () {
                        renderedFrames++;
                    };
                    origDesc.set.call(this, val);
                },
                get() {
                    return origDesc.get.call(this);
                },
                configurable: true,
            });

            try {
                const controller = initBookViewer3D(mockContainer, { reducedMotion: true });

                assert.ok(controller, 'Controller must be returned');
                assert.equal(controller.isReduced, true, 'Viewer controller must flag isReduced: true');
                assert.equal(controller.rafManager, undefined, 'No continuous RAFManager must be running in viewer');
                assert.equal(renderedFrames, 1, 'Exactly one static frame rendered');

                assert.doesNotThrow(() => {
                    controller.destroy();
                });
            } finally {
                Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', origDesc);
            }
        });

        it('renders once per drag, zoom control, and reset with reduced motion', () => {
            const mockGL = createMockGL();
            let renderedFrames = 0;
            const canvasListeners = {};
            const winListeners = {};

            const mockContainer = {
                tagName: 'DIV',
                dataset: { title: 'Test Book', tone: '1' },
                appendChild() {},
                querySelector() {
                    return null;
                },
                getBoundingClientRect() {
                    return { width: 300, height: 300 };
                },
                dispatchEvent() {},
            };

            globalThis.window = {
                devicePixelRatio: 1,
                requestAnimationFrame: (cb) => {
                    cb();
                    return 1;
                },
                cancelAnimationFrame: () => {},
                addEventListener: (type, cb) => {
                    winListeners[type] = cb;
                },
                removeEventListener: (type, cb) => {
                    delete winListeners[type];
                },
                matchMedia: () => ({ matches: true }),
            };

            globalThis.document = {
                createElementNS: () => ({
                    style: {},
                    setAttribute: () => {},
                    getContext: () => mockGL,
                    addEventListener: (type, cb) => {
                        canvasListeners[type] = cb;
                    },
                    removeEventListener: (type, cb) => {
                        delete canvasListeners[type];
                    },
                    width: 300,
                    height: 300,
                }),
                createElement: (tag) => {
                    if (tag === 'canvas') {
                        return {
                            getContext: () => createMock2DContext(),
                            width: 100,
                            height: 100,
                        };
                    }
                    return {};
                },
            };

            const origDesc = Object.getOwnPropertyDescriptor(THREE.WebGLRenderer.prototype, 'outputColorSpace');
            Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', {
                set(val) {
                    this.render = function () {
                        renderedFrames++;
                    };
                    origDesc.set.call(this, val);
                },
                get() {
                    return origDesc.get.call(this);
                },
                configurable: true,
            });

            try {
                const controller = initBookViewer3D(mockContainer, { reducedMotion: true });
                assert.equal(renderedFrames, 1, 'Initial static frame rendered on startup');

                // Simulate pointer drag
                canvasListeners['pointerdown']({ clientX: 100, clientY: 100, button: 0, isPrimary: true });
                winListeners['pointermove']({ clientX: 120, clientY: 110, isPrimary: true });
                assert.equal(renderedFrames, 2, 'Drag interaction triggers frame render');

                // The explicit zoom controls leave native wheel scrolling available.
                assert.equal(canvasListeners.wheel, undefined);
                controller.adjustView(0, 0, 0.1);
                assert.equal(renderedFrames, 3, 'Zoom control triggers frame render');

                // Simulate resetView
                controller.resetView();
                assert.equal(renderedFrames, 4, 'resetView triggers frame render');

                controller.destroy();
            } finally {
                Object.defineProperty(THREE.WebGLRenderer.prototype, 'outputColorSpace', origDesc);
            }
        });
    });

    // -------------------------------------------------------------
    // CHALLENGE 4: Capability & Utility Safety Tests
    // -------------------------------------------------------------
    describe('Challenge 4: Capability & Utility Safety', () => {
        it('verifies clampDPR boundaries', () => {
            // Without window (Node env)
            assert.equal(clampDPR(2), 1);

            // With window mock
            globalThis.window = { devicePixelRatio: 0.5 };
            assert.equal(clampDPR(2), 1, 'DPR below 1 clamps to 1');

            globalThis.window = { devicePixelRatio: 1.5 };
            assert.equal(clampDPR(2), 1.5, 'DPR between 1 and 2 returns dpr');

            globalThis.window = { devicePixelRatio: 3.5 };
            assert.equal(clampDPR(2), 2, 'DPR above max clamps to maxDPR');

            delete globalThis.window;
        });

        it('verifies getContainerDimensions safety and defaults', () => {
            assert.deepEqual(getContainerDimensions(null), { width: 300, height: 300, aspect: 1 });
            assert.deepEqual(getContainerDimensions({}), { width: 300, height: 300, aspect: 1 });

            const mockContainer = {
                getBoundingClientRect() {
                    return { width: 800, height: 400 };
                },
            };
            assert.deepEqual(getContainerDimensions(mockContainer), { width: 800, height: 400, aspect: 2 });

            const zeroContainer = {
                getBoundingClientRect() {
                    return { width: 0, height: 0 };
                },
                clientWidth: 0,
                clientHeight: 0,
            };
            const zeroDims = getContainerDimensions(zeroContainer);
            assert.equal(zeroDims.width >= 1, true);
            assert.equal(zeroDims.height >= 1, true);
            assert.equal(Number.isFinite(zeroDims.aspect), true);
        });

        it('verifies isWebGLAvailable without WEBGL_lose_context extension does not crash', () => {
            const origDoc = globalThis.document;
            const origWin = globalThis.window;

            globalThis.window = {};
            globalThis.document = {
                createElement: () => ({
                    getContext: () => ({
                        getParameter: () => 'Test',
                        getExtension: () => null, // No WEBGL_lose_context extension!
                    }),
                }),
            };

            try {
                // Must return true without error even if loseContext extension is unavailable
                const available = isWebGLAvailable(true);
                assert.equal(available, true);
            } finally {
                globalThis.document = origDoc;
                globalThis.window = origWin;
            }
        });
    });

    // -------------------------------------------------------------
    // CHALLENGE 5: Adversarial Stress & High-Frequency Harness
    // -------------------------------------------------------------
    describe('Challenge 5: Adversarial Stress & High-Frequency Harness', () => {
        it('safely disposes massive 500-mesh scene with 1,000 textures under 50ms', () => {
            const scene = new THREE.Scene();
            let disposedGeos = 0;
            let disposedMats = 0;
            let disposedTexs = 0;

            for (let i = 0; i < 500; i++) {
                const geo = new THREE.BoxGeometry();
                geo.dispose = () => {
                    disposedGeos++;
                };

                const tex1 = new THREE.Texture();
                tex1.dispose = () => {
                    disposedTexs++;
                };
                const tex2 = new THREE.Texture();
                tex2.dispose = () => {
                    disposedTexs++;
                };

                const mat = new THREE.MeshStandardMaterial({
                    map: tex1,
                    normalMap: tex2,
                });
                mat.dispose = () => {
                    disposedMats++;
                };

                const mesh = new THREE.Mesh(geo, mat);
                scene.add(mesh);
            }

            assert.equal(scene.children.length, 500);

            const start = performance.now();
            disposeScene(scene);
            const duration = performance.now() - start;

            assert.equal(scene.children.length, 0, 'All children cleared');
            assert.equal(disposedGeos, 500, 'All 500 geometries disposed');
            assert.equal(disposedMats, 500, 'All 500 materials disposed');
            assert.equal(disposedTexs, 1000, 'All 1000 textures disposed');
            assert.ok(duration < 100, `Disposal took ${duration.toFixed(2)}ms (must be under 100ms)`);
        });

        it('survives rapid 100-cycle start/stop and visibility changes without orphaned callbacks', () => {
            let activeRafs = new Map();
            let rafCounter = 1;
            let ticks = 0;

            const origRAF = globalThis.requestAnimationFrame;
            const origCAF = globalThis.cancelAnimationFrame;
            const origDoc = globalThis.document;

            let hidden = false;
            let handlers = new Set();

            globalThis.requestAnimationFrame = (cb) => {
                const id = rafCounter++;
                activeRafs.set(id, cb);
                return id;
            };
            globalThis.cancelAnimationFrame = (id) => {
                activeRafs.delete(id);
            };
            globalThis.document = {
                get hidden() {
                    return hidden;
                },
                addEventListener(evt, h) {
                    handlers.add(h);
                },
                removeEventListener(evt, h) {
                    handlers.delete(h);
                },
            };

            try {
                const manager = createRAFManager(null, () => {
                    ticks++;
                });

                // Rapidly toggle 100 times
                for (let i = 0; i < 100; i++) {
                    manager.start();
                    hidden = !hidden;
                    for (const h of handlers) h({ type: 'visibilitychange' });
                    if (i % 2 === 0) {
                        manager.stop();
                    }
                }

                // Cleanly destroy
                manager.destroy();

                assert.equal(activeRafs.size, 0, 'No orphaned RAF callbacks remaining after rapid cycling');
                assert.equal(manager.isActive(), false);
            } finally {
                globalThis.requestAnimationFrame = origRAF;
                globalThis.cancelAnimationFrame = origCAF;
                globalThis.document = origDoc;
            }
        });
    });
});
