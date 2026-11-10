/**
 * Standardized Motion Design Tokens & Utilities
 * Compatible with GSAP timelines, WebGL interpolation, and CSS transitions.
 */

/**
 * Standard duration values.
 * Top-level properties are formatted in seconds (standard GSAP duration unit).
 * The nested `.ms` object provides millisecond values for setTimeout and CSS bindings.
 */
export const DURATIONS = Object.freeze({
    micro: 0.15,
    base: 0.3,
    smooth: 0.5,
    cinematic: 0.8,
    ms: Object.freeze({
        micro: 150,
        base: 300,
        smooth: 500,
        cinematic: 800,
    }),
});

/**
 * Standard easing curves.
 * CSS cubic-bezier strings matching resources/sass/_tokens.scss and _motion.scss.
 * The nested `.gsap` object provides native GSAP easing strings.
 */
export const EASINGS = Object.freeze({
    spring: 'cubic-bezier(0.175, 0.885, 0.32, 1.275)',
    smooth: 'cubic-bezier(0.16, 1, 0.3, 1)',
    cinema: 'cubic-bezier(0.65, 0, 0.35, 1)',
    gsap: Object.freeze({
        spring: 'back.out(1.7)',
        smooth: 'power3.out',
        cinema: 'power2.inOut',
    }),
});

/**
 * Checks whether the user agent has requested reduced motion.
 * Safely guards against non-browser / SSR environments.
 *
 * @returns {boolean} True if user prefers reduced motion
 */
export function isReducedMotion() {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export default {
    DURATIONS,
    EASINGS,
    isReducedMotion,
};
