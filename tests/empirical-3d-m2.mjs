/**
 * Empirical 3D Verification Test Suite — Milestone M2
 * Adversarial Challenger: challenger_m2_1
 */

import * as THREE from 'three';
import assert from 'node:assert/strict';
import * as webglUtils from '../resources/js/three/webgl-utils.js';
import * as bookMesh from '../resources/js/three/book-mesh.js';
import * as heroScene from '../resources/js/three/hero-scene.js';
import * as bookViewer from '../resources/js/three/book-viewer.js';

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

console.log('====================================================');
console.log('BEGINNING EMPIRICAL 3D VERIFICATION SUITE — M2');
console.log('Three.js Revision:', THREE.REVISION);
console.log('====================================================\n');

// ----------------------------------------------------
// SUITE 1: Book Mesh Geometry, Structure & Material Tests
// ----------------------------------------------------
console.log('--- SUITE 1: Book Mesh Construction & Properties ---');

test('createBookMesh defaults: returns THREE.Group with exactly 4 children', () => {
    const book = bookMesh.createBookMesh();
    assert(book instanceof THREE.Group, 'Expected instance of THREE.Group');
    assert.equal(book.children.length, 4, 'Book mesh must have exactly 4 structural children');
});

test('createBookMesh child structural roles: pages, front cover, back cover, spine', () => {
    const book = bookMesh.createBookMesh();
    const [pages, frontCover, backCover, spine] = book.children;

    // Child 0: Pages Block
    assert(pages instanceof THREE.Mesh, 'Pages must be a THREE.Mesh');
    assert(pages.geometry instanceof THREE.BoxGeometry, 'Pages geometry must be BoxGeometry');
    assert.equal(pages.castShadow, true, 'Pages must cast shadow');
    assert.equal(pages.receiveShadow, true, 'Pages must receive shadow');
    assert(Array.isArray(pages.material), 'Pages material must be an array of 6 materials');
    assert.equal(pages.material.length, 6, 'Pages must have 6 face materials');
    pages.material.forEach((mat, idx) => {
        assert(mat instanceof THREE.MeshStandardMaterial, `Pages material face ${idx} must be MeshStandardMaterial`);
    });

    // Child 1: Front Cover Board
    assert(frontCover instanceof THREE.Mesh, 'Front cover must be a THREE.Mesh');
    assert(frontCover.geometry instanceof THREE.BoxGeometry, 'Front cover geometry must be BoxGeometry');
    assert.equal(frontCover.castShadow, true, 'Front cover must cast shadow');
    assert.equal(frontCover.receiveShadow, true, 'Front cover must receive shadow');
    assert(Array.isArray(frontCover.material), 'Front cover material must be an array of 6 materials');
    assert.equal(frontCover.material.length, 6, 'Front cover must have 6 face materials');
    frontCover.material.forEach((mat, idx) => {
        assert(mat instanceof THREE.MeshStandardMaterial, `Front cover face ${idx} must be MeshStandardMaterial`);
    });
    // Front face (+Z is index 4)
    const frontArtMat = frontCover.material[4];
    assert.equal(frontArtMat.roughness, 0.35, 'Front cover art material roughness should be 0.35');
    assert.equal(frontArtMat.metalness, 0.1, 'Front cover art material metalness should be 0.1');

    // Child 2: Back Cover Board
    assert(backCover instanceof THREE.Mesh, 'Back cover must be a THREE.Mesh');
    assert(backCover.geometry instanceof THREE.BoxGeometry, 'Back cover geometry must be BoxGeometry');
    assert.equal(backCover.castShadow, true, 'Back cover must cast shadow');
    assert.equal(backCover.receiveShadow, true, 'Back cover must receive shadow');
    assert(Array.isArray(backCover.material), 'Back cover material must be an array of 6 materials');
    assert.equal(backCover.material.length, 6, 'Back cover must have 6 face materials');
    backCover.material.forEach((mat, idx) => {
        assert(mat instanceof THREE.MeshStandardMaterial, `Back cover face ${idx} must be MeshStandardMaterial`);
    });

    // Child 3: Curved Spine
    assert(spine instanceof THREE.Mesh, 'Spine must be a THREE.Mesh');
    assert(spine.geometry instanceof THREE.CylinderGeometry, 'Spine geometry must be CylinderGeometry');
    assert.equal(spine.castShadow, true, 'Spine must cast shadow');
    assert.equal(spine.receiveShadow, true, 'Spine must receive shadow');
    assert(spine.material instanceof THREE.MeshStandardMaterial, 'Spine material must be MeshStandardMaterial');
    assert.equal(spine.material.roughness, 0.38, 'Spine material roughness should be 0.38');
    assert.equal(spine.material.metalness, 0.1, 'Spine material metalness should be 0.1');
});

test('createBookMesh positions match physical hardback alignment', () => {
    const width = 1.4;
    const height = 2.0;
    const depth = 0.28;
    const coverThickness = 0.035;
    const overhang = 0.04;

    const book = bookMesh.createBookMesh({ width, height, depth });
    const [pages, frontCover, backCover, spine] = book.children;

    // Pages offset
    const expectedPagesX = (coverThickness - overhang) / 2;
    assert.equal(pages.position.x, expectedPagesX, 'Pages X offset must compensate for spine overhang');
    assert.equal(pages.position.y, 0);
    assert.equal(pages.position.z, 0);

    // Front cover offset (+Z)
    const expectedFrontZ = depth / 2 - coverThickness / 2;
    assert.equal(frontCover.position.z, expectedFrontZ, 'Front cover Z position should align with front edge');

    // Back cover offset (-Z)
    const expectedBackZ = -depth / 2 + coverThickness / 2;
    assert.equal(backCover.position.z, expectedBackZ, 'Back cover Z position should align with back edge');

    // Spine offset (-X)
    const expectedSpineX = -width / 2;
    assert.equal(spine.position.x, expectedSpineX, 'Spine X position should align with cover board edge');

    // Spine geometry bounding box verification
    spine.geometry.computeBoundingBox();
    const bb = spine.geometry.boundingBox;
    assert(bb.min.z <= -0.139, 'Spine geometry min Z must reach or exceed -0.139');
    assert(bb.max.z >= 0.139, 'Spine geometry max Z must reach or exceed +0.139');
    assert(bb.min.x < -0.05, 'Spine geometry min X must curve outward past -0.05');
});

test('Color Tones: 1, 2, 3 and fallback resolution', () => {
    const tone1 = bookMesh.getToneConfig(1);
    assert.equal(tone1.name, 'Teal & Gold');
    assert.equal(tone1.bgDark, '#122521');

    const tone2 = bookMesh.getToneConfig(2);
    assert.equal(tone2.name, 'Deep Blue & Sage');
    assert.equal(tone2.bgDark, '#0d1824');

    const tone3 = bookMesh.getToneConfig(3);
    assert.equal(tone3.name, 'Terracotta & Brass');
    assert.equal(tone3.bgDark, '#35160d');

    // Edge cases: string '2', invalid tone 999, negative tone, undefined
    assert.equal(bookMesh.getToneConfig('2').name, 'Deep Blue & Sage');
    assert.equal(bookMesh.getToneConfig(999).name, 'Teal & Gold', 'Invalid tone ID should fallback to Tone 1');
    assert.equal(bookMesh.getToneConfig(-1).name, 'Teal & Gold', 'Negative tone ID should fallback to Tone 1');
    assert.equal(bookMesh.getToneConfig(undefined).name, 'Teal & Gold', 'Undefined tone ID should fallback to Tone 1');
});

test('createBookMesh accepts custom options (tone 2, tone 3, Vietnamese Unicode, long strings)', () => {
    const longTitle = 'Giáo trình Kiến trúc Máy tính và Hệ điều hành phân tán nâng cao dành cho Kỹ sư CNTT và Khoa học Dữ liệu HUIT 2026';
    const author = 'PGS.TS. Trần Quốc Tuấn & ThS. Nguyễn Thị Mai Anh';

    for (const toneId of [1, 2, 3]) {
        const book = bookMesh.createBookMesh({
            title: longTitle,
            author,
            tone: toneId,
        });
        assert.equal(book.children.length, 4);
        assert(book.userData.textures.length >= 4, 'Must track procedural textures');
    }
});

// ----------------------------------------------------
// SUITE 2: Dynamic Updates (.updateCover) & Disposal (.dispose)
// ----------------------------------------------------
console.log('\n--- SUITE 2: Dynamic Updates & Memory Disposal ---');

test('bookGroup.updateCover() correctly modifies cover materials and updates textures', () => {
    const book = bookMesh.createBookMesh({
        title: 'Original Title',
        author: 'Original Author',
        tone: 1,
    });

    const initialFrontMap = book.userData.frontArtMat.map;
    const initialSpineMap = book.userData.spineMat.map;

    let frontDisposed = false;
    let spineDisposed = false;
    initialFrontMap.addEventListener('dispose', () => { frontDisposed = true; });
    initialSpineMap.addEventListener('dispose', () => { spineDisposed = true; });

    // Update cover to tone 3 and new title
    book.updateCover({
        title: 'Updated Title 2026',
        author: 'Updated Author',
        tone: 3,
    });

    assert.notEqual(book.userData.frontArtMat.map, initialFrontMap, 'Front art map should be replaced with updated texture');
    assert.notEqual(book.userData.spineMat.map, initialSpineMap, 'Spine map should be replaced with updated texture');
    assert.equal(frontDisposed, true, 'Previous front texture must be disposed to prevent GPU memory accumulation');
    assert.equal(spineDisposed, true, 'Previous spine texture must be disposed to prevent GPU memory accumulation');
    assert(book.userData.textures.length >= 6, 'Tracked textures should include new textures');
});

test('bookGroup.dispose() cleanly disposes all 4 geometries, 19 materials and tracked textures', () => {
    const book = bookMesh.createBookMesh({ tone: 1 });

    const [pages, frontCover, backCover, spine] = book.children;

    let disposedGeos = 0;
    let disposedMats = 0;
    let disposedTexs = 0;

    // Spy on geometries
    pages.geometry.addEventListener('dispose', () => disposedGeos++);
    frontCover.geometry.addEventListener('dispose', () => disposedGeos++);
    backCover.geometry.addEventListener('dispose', () => disposedGeos++);
    spine.geometry.addEventListener('dispose', () => disposedGeos++);

    // Collect all unique materials across the book
    const allUniqueMaterials = new Set([
        ...pages.material,
        ...frontCover.material,
        ...backCover.material,
        spine.material,
    ]);

    const disposedUniqueMats = new Set();
    allUniqueMaterials.forEach((m) => {
        m.addEventListener('dispose', () => disposedUniqueMats.add(m));
    });

    // Spy on textures
    book.userData.textures.forEach((t) => {
        if (t && typeof t.addEventListener === 'function') {
            t.addEventListener('dispose', () => disposedTexs++);
        }
    });

    // Execute disposal
    book.dispose();

    assert.equal(disposedGeos, 4, 'All 4 geometries must be disposed');
    assert.equal(allUniqueMaterials.size, 8, 'Book must contain exactly 8 unique material instances');
    assert.equal(disposedUniqueMats.size, 8, 'All 8 unique materials must have dispose() invoked');
    assert(disposedTexs >= 4, 'All procedural textures must be disposed');
});

// ----------------------------------------------------
// SUITE 3: WebGL Utilities (webgl-utils.js)
// ----------------------------------------------------
console.log('\n--- SUITE 3: WebGL Utilities & Lifecycle ---');

test('isWebGLAvailable: returns false in headless SSR / Node environment without throwing', () => {
    const available = webglUtils.isWebGLAvailable(true);
    assert.equal(available, false, 'In Node.js without browser DOM, isWebGLAvailable must return false');
});

test('clampDPR: clamps device pixel ratio between 1 and maxDPR', () => {
    // In Node (no window) -> returns 1
    assert.equal(webglUtils.clampDPR(2), 1);

    // Mock window.devicePixelRatio
    const originalWindow = global.window;
    try {
        global.window = { devicePixelRatio: 3.5 };
        assert.equal(webglUtils.clampDPR(2), 2, 'Should clamp DPR 3.5 to maxDPR 2');
        assert.equal(webglUtils.clampDPR(4), 3.5, 'Should allow DPR 3.5 if maxDPR is 4');

        global.window = { devicePixelRatio: 0.5 };
        assert.equal(webglUtils.clampDPR(2), 1, 'Should clamp sub-1 DPR to minimum 1');

        global.window = { devicePixelRatio: 1.5 };
        assert.equal(webglUtils.clampDPR(2), 1.5, 'Should pass through 1.5 when within bounds');

        global.window = {};
        assert.equal(webglUtils.clampDPR(2), 1, 'Should default undefined devicePixelRatio to 1');
    } finally {
        global.window = originalWindow;
    }
});

test('getContainerDimensions: handles valid, empty, null, and zero rects safely', () => {
    // Null container
    const nullDims = webglUtils.getContainerDimensions(null);
    assert.deepEqual(nullDims, { width: 300, height: 300, aspect: 1 });

    // Object without getBoundingClientRect
    const fakeEl = {};
    const fakeDims = webglUtils.getContainerDimensions(fakeEl);
    assert.deepEqual(fakeDims, { width: 300, height: 300, aspect: 1 });

    // Element with getBoundingClientRect
    const rectEl = {
        getBoundingClientRect: () => ({ width: 800, height: 600 }),
    };
    const rectDims = webglUtils.getContainerDimensions(rectEl);
    assert.equal(rectDims.width, 800);
    assert.equal(rectDims.height, 600);
    assert.equal(rectDims.aspect, 800 / 600);

    // Element with zero dimensions (should clamp to min 1 to avoid division by zero)
    const zeroEl = {
        getBoundingClientRect: () => ({ width: 0, height: 0 }),
    };
    const zeroDims = webglUtils.getContainerDimensions(zeroEl);
    assert(zeroDims.width >= 1, 'Zero width must be clamped');
    assert(zeroDims.height >= 1, 'Zero height must be clamped');
    assert(!isNaN(zeroDims.aspect), 'Aspect must not be NaN');
});

test('disposeScene: traverses scene, disposes geometries, materials, 12 texture slots, and loses renderer context', () => {
    const scene = new THREE.Scene();
    const geom = new THREE.BoxGeometry(1, 1, 1);
    const tex1 = new THREE.Texture();
    const tex2 = new THREE.Texture();
    const mat = new THREE.MeshStandardMaterial({ map: tex1, normalMap: tex2 });
    const mesh = new THREE.Mesh(geom, mat);
    mesh.userData = { textures: [new THREE.Texture()] };
    scene.add(mesh);

    let geomDisposed = false;
    let matDisposed = false;
    let tex1Disposed = false;
    let tex2Disposed = false;
    let userTexDisposed = false;
    let rendererDisposed = false;
    let contextLost = false;

    geom.addEventListener('dispose', () => (geomDisposed = true));
    mat.addEventListener('dispose', () => (matDisposed = true));
    tex1.addEventListener('dispose', () => (tex1Disposed = true));
    tex2.addEventListener('dispose', () => (tex2Disposed = true));
    mesh.userData.textures[0].addEventListener('dispose', () => (userTexDisposed = true));

    const mockRenderer = {
        dispose() {
            rendererDisposed = true;
        },
        forceContextLoss() {
            contextLost = true;
        },
    };

    webglUtils.disposeScene(scene, mockRenderer);

    assert(geomDisposed, 'Geometry in scene must be disposed');
    assert(matDisposed, 'Material in scene must be disposed');
    assert(tex1Disposed, 'Map texture must be disposed');
    assert(tex2Disposed, 'NormalMap texture must be disposed');
    assert(userTexDisposed, 'userData.textures must be disposed');
    assert(rendererDisposed, 'Renderer must be disposed');
    assert(contextLost, 'Renderer context loss must be forced');
    assert.equal(scene.children.length, 0, 'Scene must be cleared');
});

test('createRAFManager: lifecycle controls (start, stop, isActive, destroy) and delta clamping', () => {
    let mockRafCallbacks = [];
    let nextRafId = 1;
    const originalRAF = global.requestAnimationFrame;
    const originalCAF = global.cancelAnimationFrame;

    global.requestAnimationFrame = (cb) => {
        const id = nextRafId++;
        mockRafCallbacks.push({ id, cb });
        return id;
    };
    global.cancelAnimationFrame = (id) => {
        mockRafCallbacks = mockRafCallbacks.filter((item) => item.id !== id);
    };

    try {
        const frames = [];
        const mgr = webglUtils.createRAFManager(null, (time, delta, elapsed) => {
            frames.push({ time, delta, elapsed });
        });

        assert.equal(mgr.isActive(), false, 'Manager should start inactive');
        mgr.start();
        assert.equal(mgr.isActive(), true, 'Manager should be active after start()');

        // Trigger first frame
        assert.equal(mockRafCallbacks.length, 1);
        const frame1 = mockRafCallbacks.shift();
        frame1.cb(1000);

        // First frame delta should be 0
        assert.equal(frames.length, 1);
        assert.equal(frames[0].delta, 0);

        // Trigger second frame 50ms later
        const frame2 = mockRafCallbacks.shift();
        frame2.cb(1050);
        assert.equal(frames.length, 2);
        assert.equal(frames[1].delta, 0.05);

        // Trigger third frame 5000ms later (simulating tab sleep/pause)
        const frame3 = mockRafCallbacks.shift();
        frame3.cb(6050);
        assert.equal(frames.length, 3);
        // Delta must be clamped to 0.1s max!
        assert.equal(frames[2].delta, 0.1, 'Large time jump must be clamped to maximum 0.1s');

        mgr.stop();
        assert.equal(mgr.isActive(), false, 'Manager should be inactive after stop()');
        mgr.destroy();
    } finally {
        global.requestAnimationFrame = originalRAF;
        global.cancelAnimationFrame = originalCAF;
    }
});

// ----------------------------------------------------
// SUITE 4: Hero Scene & Book Viewer Integration
// ----------------------------------------------------
console.log('\n--- SUITE 4: Hero Scene & Book Viewer Architecture ---');

test('initHero3D in SSR/Node: returns null safely without throwing', () => {
    const controller = heroScene.initHero3D('.book-stage');
    assert.equal(controller, null, 'initHero3D must return null when window/document are absent');
});

test('initBookViewer3D in SSR/Node: returns null safely without throwing', () => {
    const controller = bookViewer.initBookViewer3D('#book-3d-viewer');
    assert.equal(controller, null, 'initBookViewer3D must return null when window/document are absent');
});

test('initHero3D with mock DOM when WebGL unavailable: marks container as fallback and returns null', () => {
    const originalWindow = global.window;
    const originalDoc = global.document;

    try {
        const listeners = {};
        const container = {
            dataset: {},
            querySelector: () => null,
            addEventListener: (evt, cb) => {
                listeners[evt] = cb;
            },
            removeEventListener: (evt) => {
                delete listeners[evt];
            },
            getBoundingClientRect: () => ({ width: 400, height: 400 }),
        };

        global.window = {
            devicePixelRatio: 1,
        };
        global.document = {
            querySelector: (sel) => (sel === '.book-stage' ? container : null),
            createElement: (tag) => {
                if (tag === 'canvas') {
                    return {
                        getContext: () => null, // No WebGL support
                    };
                }
                return {};
            },
        };

        const result = heroScene.initHero3D(container);
        assert.equal(result, null, 'Should return null when WebGL is unavailable');
        assert.equal(container.dataset.renderer, 'fallback', 'Should set container.dataset.renderer = fallback');
    } finally {
        global.window = originalWindow;
        global.document = originalDoc;
    }
});

test('initBookViewer3D with mock DOM when WebGL unavailable: dispatches book3d:error event', () => {
    const originalWindow = global.window;
    const originalDoc = global.document;

    try {
        const events = [];
        const container = {
            dataset: { title: 'Test Sách 3D', tone: '2' },
            dispatchEvent: (evt) => events.push(evt),
            querySelector: () => null,
            getBoundingClientRect: () => ({ width: 320, height: 420 }),
        };

        global.window = {
            devicePixelRatio: 1,
        };
        global.document = {
            querySelector: (sel) => (sel === '#book-3d-viewer' ? container : null),
            createElement: (tag) => {
                if (tag === 'canvas') {
                    return { getContext: () => null };
                }
                return {};
            },
        };

        global.CustomEvent = class CustomEvent {
            constructor(type, init) {
                this.type = type;
                this.detail = init?.detail;
            }
        };

        const result = bookViewer.initBookViewer3D(container);
        assert.equal(result, null, 'Should return null when WebGL is unavailable');
        assert.equal(events.length, 1, 'Should dispatch exactly 1 event');
        assert.equal(events[0].type, 'book3d:error');
        assert.equal(events[0].detail.reason, 'webgl_unavailable');
    } finally {
        global.window = originalWindow;
        global.document = originalDoc;
    }
});

// ----------------------------------------------------
// SUITE 5: Adversarial Stress & Boundary Testing
// ----------------------------------------------------
console.log('\n--- SUITE 5: Adversarial Stress & Boundary Testing ---');

test('Procedural canvas texture generators in headless environment return THREE.Texture safely', () => {
    const front = bookMesh.createFrontCoverCanvasTexture({ title: 'Test', author: 'Test' });
    const back = bookMesh.createBackCoverCanvasTexture({ tone: 2 });
    const spine = bookMesh.createSpineCanvasTexture({ title: 'Test' });
    const pages = bookMesh.createPageEdgeCanvasTexture();

    assert(front instanceof THREE.Texture, 'Front canvas texture should return THREE.Texture');
    assert(back instanceof THREE.Texture, 'Back canvas texture should return THREE.Texture');
    assert(spine instanceof THREE.Texture, 'Spine canvas texture should return THREE.Texture');
    assert(pages instanceof THREE.Texture, 'Page canvas texture should return THREE.Texture');
});

test('disposeScene with null, undefined, or empty objects does not throw', () => {
    assert.doesNotThrow(() => webglUtils.disposeScene(null, null));
    assert.doesNotThrow(() => webglUtils.disposeScene(undefined, undefined));
    assert.doesNotThrow(() => webglUtils.disposeScene({}, {}));
});

test('isWebGLAvailable: forceCheck bypasses cached capability correctly', () => {
    const originalWindow = global.window;
    const originalDoc = global.document;

    try {
        let mockContextReturn = null;
        let loseContextCalled = false;

        global.window = {};
        global.document = {
            createElement: (tag) => ({
                getContext: () => mockContextReturn,
            }),
        };

        // Check 1: WebGL fails
        const res1 = webglUtils.isWebGLAvailable(true);
        assert.equal(res1, false);

        // Check 2: Without forceCheck, returns cached false even if context becomes available
        mockContextReturn = {
            getParameter: () => 'WebGL 2.0',
            getExtension: () => ({ loseContext: () => (loseContextCalled = true) }),
        };
        const res2 = webglUtils.isWebGLAvailable(false);
        assert.equal(res2, false, 'Without forceCheck, should return cached false');

        // Check 3: With forceCheck = true, recalculates and detects WebGL 2.0
        const res3 = webglUtils.isWebGLAvailable(true);
        assert.equal(res3, true, 'With forceCheck = true, should return newly available true');
        assert.equal(loseContextCalled, true, 'Must call loseContext() on WEBGL_lose_context extension to prevent GPU leak');
    } finally {
        global.window = originalWindow;
        global.document = originalDoc;
    }
});

test('bookGroup.updateCover() with empty or partial arguments preserves existing properties without throwing', () => {
    const book = bookMesh.createBookMesh({ title: 'Initial Title', tone: 2 });
    assert.doesNotThrow(() => book.updateCover());
    assert.doesNotThrow(() => book.updateCover({}));
    assert.doesNotThrow(() => book.updateCover({ title: '' }));
});

test('clampDPR adversarial boundaries: negative, zero, and custom maxDPR', () => {
    const originalWindow = global.window;
    try {
        global.window = { devicePixelRatio: 0 };
        assert.equal(webglUtils.clampDPR(2), 1, 'DPR of 0 must clamp to 1');

        global.window = { devicePixelRatio: -2.5 };
        assert.equal(webglUtils.clampDPR(2), 1, 'Negative DPR must clamp to 1');

        global.window = { devicePixelRatio: 3 };
        assert.equal(webglUtils.clampDPR(1), 1, 'maxDPR = 1 on high-res displays must clamp to 1');

        global.window = { devicePixelRatio: 1.75 };
        assert.equal(webglUtils.clampDPR(1.5), 1.5, 'DPR 1.75 with maxDPR 1.5 must clamp to 1.5');
    } finally {
        global.window = originalWindow;
    }
});

test('getContainerDimensions with clientWidth/clientHeight fallback', () => {
    const container = {
        clientWidth: 500,
        clientHeight: 250,
        getBoundingClientRect: () => ({ width: 0, height: 0 }),
    };
    const dims = webglUtils.getContainerDimensions(container);
    assert.equal(dims.width, 500);
    assert.equal(dims.height, 250);
    assert.equal(dims.aspect, 2.0);
});

test('createBookMesh custom dimensions: pocketbook (small) vs encyclopedia (large)', () => {
    // Pocketbook
    const pocket = bookMesh.createBookMesh({ width: 1.0, height: 1.5, depth: 0.15 });
    assert.equal(pocket.children.length, 4);
    const [pPages, pFront, pBack, pSpine] = pocket.children;
    assert.equal(pFront.position.z, 0.15 / 2 - 0.035 / 2);
    assert.equal(pBack.position.z, -0.15 / 2 + 0.035 / 2);
    assert.equal(pSpine.position.x, -1.0 / 2);

    // Encyclopedia
    const ency = bookMesh.createBookMesh({ width: 2.2, height: 3.2, depth: 0.6 });
    assert.equal(ency.children.length, 4);
    const [ePages, eFront, eBack, eSpine] = ency.children;
    assert.equal(eFront.position.z, 0.6 / 2 - 0.035 / 2);
    assert.equal(eBack.position.z, -0.6 / 2 + 0.035 / 2);
    assert.equal(eSpine.position.x, -2.2 / 2);

    pocket.dispose();
    ency.dispose();
});

console.log('\n====================================================');
console.log(`TEST EXECUTION SUMMARY: ${passedTests}/${totalTests} PASSED`);
if (failures.length > 0) {
    console.error(`FAILURES: ${failures.length}`);
    for (const f of failures) {
        console.error(` - ${f.name}`);
    }
    process.exit(1);
} else {
    console.log('ALL EMPIRICAL TESTS PASSED WITH ZERO REGRESSIONS.');
    console.log('====================================================');
}

