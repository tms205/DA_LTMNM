/**
 * 2.5D Perspective Card Tilt with Specular Glare & Spring Damping
 * Milestone M3: Core Library Frontend 3D Integration
 *
 * Implements smooth pointer-following perspective tilt with spring return,
 * dynamic radial glare overlay, non-interfering event delegation, and
 * seamless reset upon AJAX catalog:rendered events.
 */

import { gsap } from 'gsap';
import { DURATIONS, EASINGS, isReducedMotion } from './tokens.js';

const DEFAULT_OPTIONS = Object.freeze({
    selector: '.book-card, .clean-book-card, .discovery-card, [data-tilt-card]',
    maxTilt: 8,              // Max tilt angle in degrees
    perspective: 1000,       // CSS perspective in px
    glare: true,             // Enable dynamic specular glare
    maxGlareOpacity: 0.35,   // Glare maximum opacity
    springReturnDuration: 0.6,
});

let activeInstance = null;

/**
 * Initializes 2.5D Card Tilt with spring physics and dynamic specular glare.
 *
 * @param {Object} [options]
 * @returns {{ destroy: () => void }}
 */
export function initCardTilt(options = {}) {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return { destroy: () => {} };
    }

    if (activeInstance) {
        return activeInstance;
    }

    const config = { ...DEFAULT_OPTIONS, ...options };

    // Accessibility & touch guard: skip tilt on reduced motion or touchscreens
    const isCoarse = typeof window.matchMedia === 'function' && window.matchMedia('(pointer: coarse)').matches;
    if (isReducedMotion() || isCoarse) {
        return { destroy: () => {} };
    }

    let activeCard = null;
    let activeGlare = null;
    let moveTween = null;
    let glareTween = null;

    function getOrCreateGlare(card) {
        if (!config.glare) return null;
        let glare = card.querySelector('.card-tilt-glare');
        if (!glare) {
            glare = document.createElement('div');
            glare.className = 'card-tilt-glare';
            glare.style.position = 'absolute';
            glare.style.inset = '0';
            glare.style.pointerEvents = 'none';
            glare.style.borderRadius = 'inherit';
            glare.style.overflow = 'hidden';
            glare.style.opacity = '0';
            glare.style.zIndex = '1';
            glare.style.mixBlendMode = 'overlay';
            glare.style.transition = 'opacity 0.2s ease';

            const computedStyle = window.getComputedStyle ? window.getComputedStyle(card) : null;
            if (computedStyle && computedStyle.position === 'static') {
                card.style.position = 'relative';
            }
            card.appendChild(glare);
        }
        return glare;
    }

    function resetActiveCard() {
        if (!activeCard) return;

        moveTween?.kill();
        glareTween?.kill();

        const cardToReset = activeCard;
        const glareToReset = activeGlare;
        activeCard = null;
        activeGlare = null;

        gsap.to(cardToReset, {
            rotationX: 0,
            rotationY: 0,
            transformPerspective: config.perspective,
            duration: config.springReturnDuration,
            ease: EASINGS.gsap.spring,
            clearProps: 'transform',
        });

        if (glareToReset) {
            gsap.to(glareToReset, {
                opacity: 0,
                duration: DURATIONS.base,
                ease: EASINGS.gsap.smooth,
            });
        }
    }

    function onPointerMove(event) {
        // Only mouse events should trigger tilt (touch retains native vertical scrolling)
        if (event.pointerType && event.pointerType !== 'mouse') return;

        const card = event.target.closest(config.selector);
        if (card !== activeCard) {
            resetActiveCard();
        }
        if (!card) return;

        activeCard = card;
        activeGlare = getOrCreateGlare(card);

        const rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;

        const relativeX = (event.clientX - rect.left) / rect.width;
        const relativeY = (event.clientY - rect.top) / rect.height;

        const normX = (relativeX - 0.5) * 2; // -1 to 1
        const normY = (relativeY - 0.5) * 2; // -1 to 1

        const targetRotX = -normY * config.maxTilt;
        const targetRotY = normX * config.maxTilt;

        moveTween?.kill();
        moveTween = gsap.to(card, {
            rotationX: targetRotX,
            rotationY: targetRotY,
            transformPerspective: config.perspective,
            duration: DURATIONS.base,
            ease: EASINGS.gsap.smooth,
        });

        if (activeGlare) {
            const glareX = (relativeX * 100).toFixed(1);
            const glareY = (relativeY * 100).toFixed(1);
            activeGlare.style.background = `radial-gradient(circle at ${glareX}% ${glareY}%, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0) 65%)`;

            glareTween?.kill();
            glareTween = gsap.to(activeGlare, {
                opacity: config.maxGlareOpacity,
                duration: DURATIONS.micro,
                ease: 'power1.out',
            });
        }
    }

    function onPointerLeave() {
        resetActiveCard();
    }

    function onCatalogRendered() {
        // Immediate clean reset when AJAX updates the catalog results DOM
        resetActiveCard();
    }

    document.addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('pointerleave', onPointerLeave, { passive: true });
    document.addEventListener('catalog:rendered', onCatalogRendered, { passive: true });

    activeInstance = {
        destroy() {
            resetActiveCard();
            document.removeEventListener('pointermove', onPointerMove);
            document.removeEventListener('pointerleave', onPointerLeave);
            document.removeEventListener('catalog:rendered', onCatalogRendered);
            activeInstance = null;
        },
    };

    return activeInstance;
}

export default {
    initCardTilt,
};
