/**
 * Book Detail 360-Degree Interactive 3D Viewer
 * Mounts an interactive 3D book studio inside #book-3d-viewer with
 * 360° pointer-drag orbit controls, inertia damping, zoom clamping,
 * smooth idle rotation, reset view, and full disposal lifecycle.
 */

import * as THREE from 'three';
import { isReducedMotion } from '../motion/tokens.js';
import { isWebGLAvailable, clampDPR, disposeScene, createRAFManager, getContainerDimensions } from './webgl-utils.js';
import { createBookMesh } from './book-mesh.js';

/**
 * Initializes the 360° Interactive 3D Book Viewer.
 *
 * @param {HTMLElement|string} [target='#book-3d-viewer'] - Container element or selector
 * @param {Object} [options]
 * @param {string} [options.coverUrl] - Book cover image URL
 * @param {string} [options.title] - Book title
 * @param {string} [options.author] - Author name or category
 * @param {number|string} [options.tone] - Color tone (1, 2, or 3)
 * @param {boolean} [options.reducedMotion] - Explicit reduced motion override
 * @returns {Object|null} Controller instance or null if WebGL is unavailable
 */
export function initBookViewer3D(target = '#book-3d-viewer', options = {}) {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return null;
    }

    const container = typeof target === 'string' ? document.querySelector(target) : target;
    if (!container) {
        return null;
    }

    // Capability check: If WebGL is not supported, notify listeners and exit cleanly
    if (!isWebGLAvailable()) {
        container.dispatchEvent(
            new CustomEvent('book3d:error', {
                bubbles: true,
                detail: { reason: 'webgl_unavailable' },
            })
        );
        return null;
    }

    // Read attributes from dataset if not provided in options
    const coverUrl = options.coverUrl ?? container.dataset?.coverUrl ?? '';
    const title = options.title ?? container.dataset?.title ?? 'CHI TIẾT SÁCH';
    const author = options.author ?? container.dataset?.author ?? 'TỦ SÁCH HỌC THUẬT';
    const tone = parseInt(options.tone ?? container.dataset?.tone ?? '1', 10);
    const reduced = typeof options.reducedMotion === 'boolean' ? options.reducedMotion : isReducedMotion();

    const dims = getContainerDimensions(container);

    // 1. Scene & Camera Setup
    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(38, dims.aspect, 0.1, 50);
    let cameraDistance = 3.8;
    camera.position.set(0, 0, cameraDistance);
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
    canvas.className = 'book-3d-viewer-canvas';
    canvas.style.display = 'block';
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.cursor = 'grab';
    canvas.style.touchAction = 'pan-y';
    canvas.style.userSelect = 'none';
    canvas.style.opacity = '0';
    canvas.style.transition = 'opacity 0.4s ease';

    container.appendChild(canvas);

    // 3. Studio Lighting (Key, Fill, Rim, Ambient)
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.9);
    scene.add(ambientLight);

    const keyLight = new THREE.DirectionalLight(0xfff8ee, 1.35);
    keyLight.position.set(3.2, 4.0, 3.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.camera.near = 0.5;
    keyLight.shadow.camera.far = 15;
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xd4e2e8, 0.6);
    fillLight.position.set(-3.2, 1.2, 2.5);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0x7accc0, 0.55);
    rimLight.position.set(0, -3.0, -3.2);
    scene.add(rimLight);

    // Soft shadow receiver plane below book
    const shadowGeo = new THREE.PlaneGeometry(7, 7);
    const shadowMat = new THREE.ShadowMaterial({ opacity: 0.18 });
    const shadowMesh = new THREE.Mesh(shadowGeo, shadowMat);
    shadowMesh.rotation.x = -Math.PI / 2;
    shadowMesh.position.y = -1.35;
    shadowMesh.receiveShadow = true;
    scene.add(shadowMesh);

    // 4. Procedural 3D Book Mesh
    const bookMesh = createBookMesh({
        coverUrl,
        title,
        author,
        tone,
        onCoverLoaded() {
            if (reduced) {
                renderer.render(scene, camera);
            }
        },
    });
    scene.add(bookMesh);

    // Initial beauty angle (tilted to showcase both front cover and spine)
    const defaultRotX = 0.1;
    const defaultRotY = -0.42;
    let rotX = defaultRotX;
    let rotY = defaultRotY;
    let velX = 0;
    let velY = 0;

    bookMesh.rotation.set(rotX, rotY, 0);

    // 5. Pointer Drag & Orbit Rotation with Inertia
    let isDragging = false;
    let lastPointerX = 0;
    let lastPointerY = 0;
    let lastInteractionTime = Date.now();
    let isResetting = false;

    function onPointerDown(e) {
        if (!e.isPrimary || e.button !== 0) return;
        isDragging = true;
        isResetting = false;
        canvas.style.cursor = 'grabbing';
        lastPointerX = e.clientX;
        lastPointerY = e.clientY;
        lastInteractionTime = Date.now();
        velX = 0;
        velY = 0;
    }

    function onPointerMove(e) {
        if (!isDragging || !e.isPrimary) return;

        const deltaX = e.clientX - lastPointerX;
        const deltaY = e.clientY - lastPointerY;
        lastPointerX = e.clientX;
        lastPointerY = e.clientY;
        lastInteractionTime = Date.now();

        const sensitivity = 0.006;
        velY = deltaX * sensitivity;
        velX = deltaY * sensitivity;

        rotY += velY;
        rotX += velX;

        // Clamp vertical pitch so book does not invert
        const maxPitch = 1.2;
        rotX = Math.max(-maxPitch, Math.min(maxPitch, rotX));

        if (reduced) {
            bookMesh.rotation.x = rotX;
            bookMesh.rotation.y = rotY;
            renderer.render(scene, camera);
        }
    }

    function onPointerUp() {
        if (isDragging) {
            isDragging = false;
            canvas.style.cursor = 'grab';
            lastInteractionTime = Date.now();
        }
    }

    canvas.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);

    function adjustView(yaw = 0, pitch = 0, zoom = 0) {
        lastInteractionTime = Date.now();
        isResetting = false;
        velX = 0;
        velY = 0;
        rotY += yaw;
        rotX = Math.max(-1.2, Math.min(1.2, rotX + pitch));
        cameraDistance = Math.max(3.1, Math.min(5.2, cameraDistance - zoom * 4));
        camera.position.z = cameraDistance;

        if (reduced) {
            bookMesh.rotation.set(rotX, rotY, 0);
            renderer.render(scene, camera);
        }
    }

    /**
     * Resets view to default showcase orientation with smooth interpolation.
     */
    function resetView() {
        if (reduced) {
            isResetting = false;
            rotX = defaultRotX;
            rotY = defaultRotY;
            velX = 0;
            velY = 0;
            cameraDistance = 3.8;
            camera.position.z = cameraDistance;
            bookMesh.rotation.x = rotX;
            bookMesh.rotation.y = rotY;
            renderer.render(scene, camera);
            return;
        }

        isResetting = true;
        velX = 0;
        velY = 0;
        lastInteractionTime = Date.now();
    }

    // Bind to optional reset button if found in container or children
    const resetBtn = container.querySelector('#book-3d-reset, .btn-reset-3d');
    if (resetBtn) {
        resetBtn.addEventListener('click', resetView);
    }

    const resizeObserver = typeof ResizeObserver === 'function' ? new ResizeObserver(([entry]) => {
        const { width, height } = entry.contentRect;
        if (!width || !height) return;
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height);
        if (reduced) renderer.render(scene, camera);
    }) : null;
    resizeObserver?.observe(container);

    // Reduced Motion Mode: Render static frame
    if (reduced) {
        renderer.render(scene, camera);
        if (typeof requestAnimationFrame === 'function') {
            requestAnimationFrame(() => {
                canvas.style.opacity = '1';
            });
        } else if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(() => {
                canvas.style.opacity = '1';
            });
        } else {
            canvas.style.opacity = '1';
        }

        const controller = {
            isReduced: true,
            scene,
            camera,
            renderer,
            book: bookMesh,
            adjustView,
            resetView,
            destroy() {
                canvas.removeEventListener('pointerdown', onPointerDown);
                window.removeEventListener('pointermove', onPointerMove);
                window.removeEventListener('pointerup', onPointerUp);
                window.removeEventListener('pointercancel', onPointerUp);
                resizeObserver?.disconnect();
                if (resetBtn) {
                    resetBtn.removeEventListener('click', resetView);
                }
                bookMesh.dispose();
                disposeScene(scene, renderer);
                if (canvas.parentNode) {
                    canvas.parentNode.removeChild(canvas);
                }
            },
        };

        container.dispatchEvent(
            new CustomEvent('book3d:ready', {
                bubbles: true,
                detail: controller,
            })
        );

        return controller;
    }

    // 6. RAF Animation Loop with RAFManager
    let hasRenderedFirstFrame = false;

    const rafManager = createRAFManager(container, () => {
        if (isResetting) {
            // Smoothly interpolate back to default angles
            const resetSpeed = 0.08;
            rotX += (defaultRotX - rotX) * resetSpeed;
            rotY += (defaultRotY - rotY) * resetSpeed;
            cameraDistance += (3.8 - cameraDistance) * resetSpeed;
            camera.position.z = cameraDistance;

            if (
                Math.abs(rotX - defaultRotX) < 0.002 &&
                Math.abs(rotY - defaultRotY) < 0.002 &&
                Math.abs(cameraDistance - 3.8) < 0.01
            ) {
                rotX = defaultRotX;
                rotY = defaultRotY;
                cameraDistance = 3.8;
                camera.position.z = 3.8;
                isResetting = false;
            }
        } else if (!isDragging) {
            // Apply inertia friction
            rotY += velY;
            rotX += velX;
            velY *= 0.92;
            velX *= 0.92;

            // Pitch clamping
            const maxPitch = 1.2;
            rotX = Math.max(-maxPitch, Math.min(maxPitch, rotX));

            // Idle slow turntable rotation if untouched for 3.5 seconds
            const idleDelay = 3500;
            if (Date.now() - lastInteractionTime > idleDelay && Math.abs(velY) < 0.0005) {
                rotY += 0.0035; // Gentle rotation
            }
        }

        bookMesh.rotation.x = rotX;
        bookMesh.rotation.y = rotY;

        renderer.render(scene, camera);

        if (!hasRenderedFirstFrame) {
            hasRenderedFirstFrame = true;
            canvas.style.opacity = '1';
        }
    });

    rafManager.start();

    // 8. Controller Instance & Event Dispatch
    const controller = {
        scene,
        camera,
        renderer,
        book: bookMesh,
        rafManager,
        adjustView,
        resetView,
        updateCover(newOptions) {
            if (bookMesh.updateCover) {
                bookMesh.updateCover(newOptions);
            }
        },
        destroy() {
            rafManager.destroy();

            canvas.removeEventListener('pointerdown', onPointerDown);
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', onPointerUp);
            window.removeEventListener('pointercancel', onPointerUp);

            if (resetBtn) {
                resetBtn.removeEventListener('click', resetView);
            }

            resizeObserver?.disconnect();

            shadowGeo.dispose();
            shadowMat.dispose();

            if (bookMesh.dispose) {
                bookMesh.dispose();
            }

            disposeScene(scene, renderer);

            if (canvas.parentNode) {
                canvas.parentNode.removeChild(canvas);
            }

            container.dispatchEvent(
                new CustomEvent('book3d:destroyed', {
                    bubbles: true,
                    detail: { target },
                })
            );
        },
    };

    container.dispatchEvent(
        new CustomEvent('book3d:ready', {
            bubbles: true,
            detail: controller,
        })
    );

    return controller;
}

/**
 * Sets up 2D / 3D toggle interaction, button controls, and lifecycle for book preview.
 *
 * @param {HTMLElement|string} [target='#book-3d-viewer']
 * @returns {Object|null}
 */
export function setupBookViewerToggle(target = '#book-3d-viewer') {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return null;
    }

    const viewer = typeof target === 'string' ? document.querySelector(target) : target;
    if (!viewer || !isWebGLAvailable()) {
        return null;
    }

    const preview = viewer.closest('[data-book-preview]');
    if (!preview) {
        return null;
    }

    const flat = preview.querySelector('[data-book-flat]');
    const actions = preview.nextElementSibling?.matches('.book-preview-actions')
        ? preview.nextElementSibling
        : document.querySelector('.book-preview-actions');
    if (!actions) {
        return null;
    }

    const toggle = actions.querySelector('[data-book-toggle]');
    const buttons = actions.querySelector('.stage-buttons');
    const message = actions.nextElementSibling?.matches('[data-book-message]')
        ? actions.nextElementSibling
        : document.querySelector('[data-book-message]');

    let activeController = null;

    function showFlat() {
        if (activeController) {
            activeController.destroy();
            activeController = null;
        }
        viewer.hidden = true;
        if (flat) flat.hidden = false;
        if (buttons) buttons.hidden = true;
        if (toggle) {
            toggle.textContent = 'Xem 3D';
            toggle.setAttribute('aria-pressed', 'false');
        }
    }

    function onButtonsClick(e) {
        const action = e.target.closest('[data-book-action]')?.dataset.bookAction;
        if (action === 'reset') activeController?.resetView();
        if (action === 'in') activeController?.adjustView(0, 0, 0.1);
        if (action === 'out') activeController?.adjustView(0, 0, -0.1);
    }

    // Reveal action controls once WebGL support is confirmed
    actions.hidden = false;

    function onToggleClick() {
        if (activeController) {
            showFlat();
            return;
        }

        if (toggle) toggle.disabled = true;
        if (message) message.hidden = true;

        try {
            // Set viewer.hidden = false before initBookViewer3D so layout dimensions (280x350) are computed accurately
            viewer.hidden = false;
            activeController = initBookViewer3D(viewer);
            if (!activeController) {
                throw new Error('WebGL unavailable');
            }

            if (flat) flat.hidden = true;
            if (buttons) buttons.hidden = false;
            if (toggle) {
                toggle.textContent = 'Xem 2D';
                toggle.setAttribute('aria-pressed', 'true');
            }
        } catch {
            showFlat();
            if (message) {
                message.textContent = 'Không thể mở bản xem 3D. Bạn vẫn có thể xem bìa sách.';
                message.hidden = false;
            }
        } finally {
            if (toggle) toggle.disabled = false;
        }
    }

    toggle?.addEventListener('click', onToggleClick);
    buttons?.addEventListener('click', onButtonsClick);

    const onPageHide = (e) => {
        if (!e.persisted) showFlat();
    };
    window.addEventListener('pagehide', onPageHide);

    const motionQuery = typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const onMotionChange = () => {
        if (activeController) showFlat();
    };
    motionQuery?.addEventListener?.('change', onMotionChange);

    return {
        showFlat,
        getController: () => activeController,
        destroy() {
            showFlat();
            toggle?.removeEventListener('click', onToggleClick);
            buttons?.removeEventListener('click', onButtonsClick);
            window.removeEventListener('pagehide', onPageHide);
            motionQuery?.removeEventListener?.('change', onMotionChange);
        },
    };
}

export default {
    initBookViewer3D,
    setupBookViewerToggle,
};
