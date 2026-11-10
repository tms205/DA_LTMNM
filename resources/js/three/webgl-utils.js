/**
 * WebGL Lifecycle, Capabilities & Resource Utilities
 * High-performance, leak-free Three.js support utilities for Laravel web applications.
 */

let cachedWebGLSupport = null;

/**
 * Safely detects WebGL 2 / WebGL 1 context support.
 * Safe in SSR / non-browser / headless environments.
 * Disposes the test context immediately via WEBGL_lose_context to prevent GPU context slot leaks.
 *
 * @param {boolean} [forceCheck=false] - If true, bypasses cached capability result
 * @returns {boolean} True if WebGL context can be successfully initialized
 */
export function isWebGLAvailable(forceCheck = false) {
    if (cachedWebGLSupport !== null && !forceCheck) {
        return cachedWebGLSupport;
    }

    if (typeof window === 'undefined' || typeof document === 'undefined') {
        cachedWebGLSupport = false;
        return false;
    }

    try {
        const canvas = document.createElement('canvas');
        const gl =
            canvas.getContext('webgl2') ||
            canvas.getContext('webgl') ||
            canvas.getContext('experimental-webgl');

        if (gl && typeof gl.getParameter === 'function') {
            const loseContextExt = gl.getExtension('WEBGL_lose_context');
            if (loseContextExt && typeof loseContextExt.loseContext === 'function') {
                loseContextExt.loseContext();
            }
            cachedWebGLSupport = true;
            return true;
        }

        cachedWebGLSupport = false;
        return false;
    } catch {
        cachedWebGLSupport = false;
        return false;
    }
}

/**
 * Clamps device pixel ratio to prevent GPU thermal throttling, lag, and battery drain.
 * Returns Math.min(window.devicePixelRatio || 1, maxDPR).
 *
 * @param {number} [maxDPR=2] - Maximum allowable device pixel ratio (default: 2)
 * @returns {number} Clamped DPR
 */
export function clampDPR(maxDPR = 2) {
    if (typeof window === 'undefined') {
        return 1;
    }
    const dpr = window.devicePixelRatio || 1;
    return Math.max(1, Math.min(dpr, maxDPR));
}

/**
 * Safely disposes a Three.js scene hierarchy and its WebGLRenderer.
 * Frees all geometries, materials, texture maps, and force-loses the WebGL context.
 *
 * @param {import('three').Scene} [scene] - Three.js Scene object to dispose
 * @param {import('three').WebGLRenderer} [renderer] - Three.js WebGLRenderer instance
 */
export function disposeScene(scene, renderer) {
    if (scene && typeof scene.traverse === 'function') {
        scene.traverse((obj) => {
            // Dispose geometry
            if (obj.geometry && typeof obj.geometry.dispose === 'function') {
                obj.geometry.dispose();
            }

            // Dispose materials and attached texture maps
            if (obj.material) {
                const materials = Array.isArray(obj.material) ? obj.material : [obj.material];
                for (const mat of materials) {
                    if (!mat) continue;

                    const textureKeys = [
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

                    for (const key of textureKeys) {
                        const tex = mat[key];
                        if (tex && typeof tex.dispose === 'function') {
                            tex.dispose();
                        }
                    }

                    if (typeof mat.dispose === 'function') {
                        mat.dispose();
                    }
                }
            }

            // Dispose custom textures stored in userData
            if (obj.userData?.textures && Array.isArray(obj.userData.textures)) {
                for (const tex of obj.userData.textures) {
                    if (tex && typeof tex.dispose === 'function') {
                        tex.dispose();
                    }
                }
            }
        });

        if (typeof scene.clear === 'function') {
            scene.clear();
        }
    }

    if (renderer) {
        if (typeof renderer.dispose === 'function') {
            renderer.dispose();
        }
        if (typeof renderer.forceContextLoss === 'function') {
            renderer.forceContextLoss();
        }
    }
}

/**
 * Manages requestAnimationFrame loop with IntersectionObserver and visibilitychange lifecycle.
 * Automatically pauses RAF when container is scrolled offscreen or document is hidden,
 * resuming immediately when container is visible again.
 *
 * @param {HTMLElement} [container] - Container DOM element to observe
 * @param {Function} onFrame - Frame callback receiving (timestamp, delta, elapsed)
 * @returns {{ start: Function, stop: Function, isActive: Function, destroy: Function }}
 */
export function createRAFManager(container, onFrame) {
    let rafId = null;
    let isRunning = false;
    let isIntersecting = true;
    let isDocVisible = typeof document !== 'undefined' ? !document.hidden : true;
    let lastTime = 0;
    let elapsedTime = 0;
    let observer = null;

    function shouldTick() {
        return isRunning && isIntersecting && isDocVisible;
    }

    function loop(currentTime) {
        if (!shouldTick()) {
            rafId = null;
            return;
        }

        if (lastTime === 0) {
            lastTime = currentTime;
        }

        // Clamp delta to maximum 0.1s to prevent animation jumps after long pauses
        const delta = Math.min((currentTime - lastTime) / 1000, 0.1);
        lastTime = currentTime;
        elapsedTime += delta;

        if (typeof onFrame === 'function') {
            onFrame(currentTime, delta, elapsedTime);
        }

        rafId = requestAnimationFrame(loop);
    }

    function checkResume() {
        if (shouldTick() && rafId === null) {
            lastTime = 0;
            rafId = requestAnimationFrame(loop);
        }
    }

    function pause() {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    // Set up IntersectionObserver if supported in browser environment
    if (container && typeof window !== 'undefined' && 'IntersectionObserver' in window) {
        isIntersecting = false;
        observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.target === container) {
                        isIntersecting = entry.isIntersecting;
                        if (isIntersecting) {
                            checkResume();
                        } else {
                            pause();
                        }
                    }
                }
            },
            { threshold: 0.05 }
        );
        observer.observe(container);
    } else {
        isIntersecting = true;
    }

    // Set up document visibility change handler
    function handleVisibilityChange() {
        if (typeof document === 'undefined') return;
        isDocVisible = !document.hidden;
        if (isDocVisible) {
            checkResume();
        } else {
            pause();
        }
    }

    if (typeof document !== 'undefined') {
        document.addEventListener('visibilitychange', handleVisibilityChange);
    }

    return {
        start() {
            isRunning = true;
            checkResume();
        },
        stop() {
            isRunning = false;
            pause();
        },
        isActive() {
            return isRunning && rafId !== null;
        },
        destroy() {
            isRunning = false;
            pause();
            if (observer) {
                observer.disconnect();
                observer = null;
            }
            if (typeof document !== 'undefined') {
                document.removeEventListener('visibilitychange', handleVisibilityChange);
            }
        },
    };
}

/**
 * Safely computes container dimensions with non-zero defaults.
 *
 * @param {HTMLElement} container
 * @returns {{ width: number, height: number, aspect: number }}
 */
export function getContainerDimensions(container) {
    if (!container || typeof container.getBoundingClientRect !== 'function') {
        return { width: 300, height: 300, aspect: 1 };
    }
    const rect = container.getBoundingClientRect();
    const width = Math.max(rect.width || container.clientWidth || 300, 1);
    const height = Math.max(rect.height || container.clientHeight || 300, 1);
    return { width, height, aspect: width / height };
}

export default {
    isWebGLAvailable,
    clampDPR,
    disposeScene,
    createRAFManager,
    getContainerDimensions,
};
