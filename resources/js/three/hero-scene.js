/**
 * Homepage Hero 3D Interactive Floating Book Experience
 * Mounts a Three.js scene inside .book-stage with realistic lighting,
 * smooth spring-damped pointer tilting, idle floating oscillations,
 * touch-action: pan-y support, and automatic WebGL / reduced-motion fallbacks.
 */

import * as THREE from 'three';
import { isReducedMotion } from '../motion/tokens.js';
import { isWebGLAvailable, clampDPR, disposeScene, createRAFManager, getContainerDimensions } from './webgl-utils.js';
import { createBookMesh } from './book-mesh.js';

/**
 * Initializes the Hero 3D Interactive Stage.
 *
 * @param {HTMLElement|string} [target] - Target container element or CSS selector (defaults to '.book-stage')
 * @param {Object} [options]
 * @param {string} [options.coverUrl] - Book cover image URL
 * @param {string} [options.title] - Book title
 * @param {string} [options.author] - Author name or category
 * @param {number|string} [options.tone=1] - Color tone (1, 2, or 3)
 * @param {boolean} [options.reducedMotion] - Explicit reduced motion override
 * @returns {Object|null} Controller object with destroy() method, or null if WebGL is unavailable
 */
export function initHero3D(target = '.book-stage', options = {}) {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return null;
    }

    const container = typeof target === 'string' ? document.querySelector(target) : target;
    if (!container) {
        return null;
    }

    // Fallback: If WebGL is not available, leave existing CSS fallback intact
    if (!isWebGLAvailable()) {
        container.dataset.renderer = 'fallback';
        return null;
    }

    const dims = getContainerDimensions(container);
    const reduced = typeof options.reducedMotion === 'boolean' ? options.reducedMotion : isReducedMotion();

    // 1. Scene & Camera Setup
    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(36, dims.aspect, 0.1, 50);
    camera.position.set(0, 0, 4.3);
    camera.lookAt(0, 0, 0);

    // 2. WebGL Renderer
    const renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(clampDPR(2));
    renderer.setSize(dims.width, dims.height);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const canvas = renderer.domElement;
    canvas.className = 'three-stage-canvas';
    canvas.style.position = 'absolute';
    canvas.style.inset = '0';
    canvas.style.width = '100%';
    canvas.style.height = options.pair ? 'calc(100% - 44px)' : '100%';
    canvas.style.pointerEvents = 'auto';
    canvas.style.touchAction = 'pan-y'; // Preserve native vertical page scrolling
    canvas.style.zIndex = '2';
    canvas.style.opacity = '0';
    canvas.style.transition = 'opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1)';

    container.appendChild(canvas);

    // 3. Lighting Setup
    // Soft ambient fill
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.95);
    scene.add(ambientLight);

    // Key Light (top-left front)
    const keyLight = new THREE.DirectionalLight(0xfff8ee, 1.4);
    keyLight.position.set(2.8, 4.2, 3.5);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.camera.near = 0.5;
    keyLight.shadow.camera.far = 15;
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    // Rim Light (back-right, soft teal/cyan atmospheric tint)
    const rimLight = new THREE.DirectionalLight(0x7accc0, 0.7);
    rimLight.position.set(-3.0, -1.5, -3.0);
    scene.add(rimLight);

    // Warm Accent Point Light
    const accentLight = new THREE.PointLight(0xffecd0, 0.5, 10);
    accentLight.position.set(2.0, -1.0, 2.5);
    scene.add(accentLight);

    // Shadow Receiver Ground Plane
    const shadowPlaneGeo = new THREE.PlaneGeometry(8, 8);
    const shadowPlaneMat = new THREE.ShadowMaterial({ opacity: 0.16 });
    const shadowPlane = new THREE.Mesh(shadowPlaneGeo, shadowPlaneMat);
    shadowPlane.rotation.x = -Math.PI / 2;
    shadowPlane.position.y = -1.35;
    shadowPlane.receiveShadow = true;
    scene.add(shadowPlane);

    // 4. Procedural 3D Book
    const bookMesh = createBookMesh({
        coverUrl: options.coverUrl,
        title: options.title || 'THƯ VIỆN THÔNG MINH',
        author: options.author || 'TỦ SÁCH ĐẠI HỌC CÔNG THƯƠNG',
        tone: options.pair ? 'paper' : (options.tone || 1),
        onCoverLoaded() {
            if (reduced) {
                renderer.render(scene, camera);
            }
        },
    });
    scene.add(bookMesh);

    const secondBook = options.pair ? createBookMesh({ title: 'SÁCH SỐ 3D', author: 'THƯ VIỆN HUIT', tone: 1 }) : null;
    if (secondBook) {
        scene.add(secondBook);
        bookMesh.position.x = 0.48;
        secondBook.position.set(-0.52, 0.2, -0.28);
        secondBook.rotation.set(0.05, 0.22, 0.18);
        secondBook.scale.setScalar(0.92);
    }

    // Base resting pose (angles book so front cover and spine are both beautifully visible)
    const baseRotX = 0.12;
    const baseRotY = -0.38;
    const baseRotZ = 0.04;
    const basePosY = 0.05;

    bookMesh.rotation.set(baseRotX, baseRotY, baseRotZ);
    bookMesh.position.y = basePosY;

    // Find and manage existing CSS fallback element
    const fallbackEl = container.querySelector('.stage-fallback');
    if (fallbackEl) {
        fallbackEl.style.transition = 'opacity 0.4s ease';
    }

    function activateCanvas() {
        container.dataset.renderer = 'threejs';
        canvas.style.opacity = '1';
        if (fallbackEl) {
            fallbackEl.style.opacity = '0';
            fallbackEl.setAttribute('aria-hidden', 'true');
        }
    }

    // Handle Reduced Motion Mode: Render static high-fidelity hero frame and halt RAF loop
    if (reduced) {
        renderer.render(scene, camera);
        requestAnimationFrame(activateCanvas);

        return {
            isReduced: true,
            scene,
            camera,
            renderer,
            book: bookMesh,
            destroy() {
                disposeScene(scene, renderer);
                if (canvas.parentNode) {
                    canvas.parentNode.removeChild(canvas);
                }
                container.dataset.renderer = 'static';
                if (fallbackEl) {
                    fallbackEl.style.opacity = '';
                    fallbackEl.removeAttribute('aria-hidden');
                }
            },
        };
    }

    // 5. Spring Mouse & Touch Interaction
    let targetRotX = baseRotX;
    let targetRotY = baseRotY;
    let currentRotX = baseRotX;
    let currentRotY = baseRotY;
    let targetPosY = basePosY;
    let currentPosY = basePosY;
    let isInteracting = false;
    let yaw = 0;
    let pitch = 0;
    let dragX;

    function adjustView(x = 0, y = 0, zoom = 0) {
        yaw += x;
        pitch = Math.max(-0.6, Math.min(0.6, pitch + y));
        camera.zoom = Math.max(0.75, Math.min(1.35, camera.zoom + zoom));
        camera.updateProjectionMatrix();
    }

    function resetView() {
        yaw = 0;
        pitch = 0;
        camera.zoom = 1;
        camera.updateProjectionMatrix();
        handlePointerLeave();
    }

    function startDrag(event) {
        if (event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        dragX = event.clientX;
    }

    function endDrag() {
        dragX = undefined;
    }

    function handlePointerMove(e) {
        if (dragX !== undefined && e.type === 'pointermove') {
            adjustView((e.clientX - dragX) * 0.008);
            dragX = e.clientX;
            return;
        }
        const rect = container.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) return;

        const clientX = e.clientX ?? (e.touches && e.touches[0] ? e.touches[0].clientX : null);
        const clientY = e.clientY ?? (e.touches && e.touches[0] ? e.touches[0].clientY : null);

        if (clientX === null || clientY === null) return;

        // Normalized device coordinates: -0.5 to +0.5
        const ndcX = (clientX - rect.left) / rect.width - 0.5;
        const ndcY = (clientY - rect.top) / rect.height - 0.5;

        // Tilt smoothly toward the pointer
        targetRotY = baseRotY + ndcX * 0.52;
        targetRotX = baseRotX - ndcY * 0.38;
        targetPosY = basePosY - ndcY * 0.12;
        isInteracting = true;
    }

    function handlePointerLeave() {
        targetRotX = baseRotX;
        targetRotY = baseRotY;
        targetPosY = basePosY;
        isInteracting = false;
    }

    container.addEventListener('pointermove', handlePointerMove, { passive: true });
    container.addEventListener('pointerleave', handlePointerLeave, { passive: true });
    container.addEventListener('touchmove', handlePointerMove, { passive: true });
    container.addEventListener('touchend', handlePointerLeave, { passive: true });
    canvas.addEventListener('pointerdown', startDrag);
    canvas.addEventListener('lostpointercapture', endDrag);

    // 6. RequestAnimationFrame Loop with RAFManager
    let hasRenderedFirstFrame = false;

    const rafManager = createRAFManager(container, (currentTime, delta, elapsed) => {
        // Damping interpolation factor
        const damping = 0.08;
        currentRotX += (targetRotX - currentRotX) * damping;
        currentRotY += (targetRotY - currentRotY) * damping;
        currentPosY += (targetPosY - currentPosY) * damping;

        // Idle floating oscillation
        const floatY = Math.sin(elapsed * 1.8) * 0.06;
        const floatRotZ = Math.sin(elapsed * 1.3) * 0.025;
        const floatRotY = Math.sin(elapsed * 0.9) * 0.035;

        bookMesh.position.y = currentPosY + floatY;
        bookMesh.rotation.x = currentRotX + pitch;
        bookMesh.rotation.y = currentRotY + floatRotY + yaw;
        if (secondBook) {
            secondBook.rotation.x = currentRotX + pitch;
            secondBook.rotation.y = currentRotY + 0.55 + yaw;
            secondBook.position.y = 0.2 - floatY;
        }
        bookMesh.rotation.z = baseRotZ + floatRotZ;

        renderer.render(scene, camera);

        if (!hasRenderedFirstFrame) {
            hasRenderedFirstFrame = true;
            activateCanvas();
        }
    });

    rafManager.start();

    // 7. Responsive ResizeObserver
    let resizeObserver = null;
    if (typeof window !== 'undefined' && 'ResizeObserver' in window) {
        resizeObserver = new ResizeObserver((entries) => {
            for (const entry of entries) {
                if (entry.target === container) {
                    const width = Math.max(entry.contentRect.width || container.clientWidth, 1);
                    const height = Math.max((entry.contentRect.height || container.clientHeight) - (options.pair ? 44 : 0), 1);
                    camera.aspect = width / height;
                    camera.updateProjectionMatrix();
                    renderer.setSize(width, height);
                }
            }
        });
        resizeObserver.observe(container);
    }

    // 8. Controller Interface & Disposal
    return {
        scene,
        camera,
        renderer,
        book: bookMesh,
        rafManager,
        adjustView,
        resetView,
        destroy() {
            rafManager.destroy();

            container.removeEventListener('pointermove', handlePointerMove);
            container.removeEventListener('pointerleave', handlePointerLeave);
            container.removeEventListener('touchmove', handlePointerMove);
            container.removeEventListener('touchend', handlePointerLeave);
            canvas.removeEventListener('pointerdown', startDrag);
            canvas.removeEventListener('lostpointercapture', endDrag);

            if (resizeObserver) {
                resizeObserver.disconnect();
                resizeObserver = null;
            }

            shadowPlaneGeo.dispose();
            shadowPlaneMat.dispose();

            if (bookMesh.dispose) {
                bookMesh.dispose();
            }
            secondBook?.dispose();

            disposeScene(scene, renderer);

            if (canvas.parentNode) {
                canvas.parentNode.removeChild(canvas);
            }

            container.dataset.renderer = 'static';
            if (fallbackEl) {
                fallbackEl.style.opacity = '';
                fallbackEl.removeAttribute('aria-hidden');
            }
        },
    };
}

export const initHeroScene = initHero3D;

export default {
    initHero3D,
    initHeroScene,
};

