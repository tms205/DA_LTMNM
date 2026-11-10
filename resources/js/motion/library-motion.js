import { gsap } from 'gsap';
import { DURATIONS, EASINGS } from './tokens.js';
import { initCardTilt } from './card-tilt.js';

export function initLibraryMotion() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return { destroy: () => {} };
    }

    const tiltController = initCardTilt();

    const media = gsap.matchMedia();
    media.add('(prefers-reduced-motion: no-preference)', () => {
        const cleanupFns = [];

        // 1. Login Card Cinematic Entrance
        const loginBox = document.querySelector('.login-enlarged-box');
        if (loginBox) {
            gsap.fromTo(
                loginBox,
                { opacity: 0, y: 22, scale: 0.985 },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: DURATIONS.smooth,
                    ease: EASINGS.gsap.cinema,
                    clearProps: 'transform,opacity',
                }
            );
        }

        // 2. Mousemove 2.5D Parallax Tilt for [data-parallax-quote]
        const quoteCard = document.querySelector('[data-parallax-quote]');
        if (quoteCard) {
            const handleMouseMove = (e) => {
                const width = window.innerWidth || 1;
                const height = window.innerHeight || 1;
                const ndcX = (e.clientX / width) - 0.5;
                const ndcY = (e.clientY / height) - 0.5;
                gsap.to(quoteCard, {
                    rotateY: ndcX * 8,
                    rotateX: -ndcY * 6,
                    duration: 0.4,
                    ease: 'power1.out',
                    transformPerspective: 800,
                });
            };
            const handleMouseLeave = () => {
                gsap.to(quoteCard, {
                    rotateY: 0,
                    rotateX: 0,
                    duration: 0.6,
                    ease: 'power2.out',
                });
            };
            window.addEventListener('mousemove', handleMouseMove, { passive: true });
            document.addEventListener('mouseleave', handleMouseLeave);

            cleanupFns.push(() => {
                window.removeEventListener('mousemove', handleMouseMove);
                document.removeEventListener('mouseleave', handleMouseLeave);
                gsap.killTweensOf(quoteCard);
                gsap.set(quoteCard, { clearProps: 'transform' });
            });
        }

        // 3. Smooth GSAP Counter Animation (.metric-count, .stat-value[data-count])
        const counters = document.querySelectorAll('.metric-count, .stat-value[data-count]');
        if (counters.length && typeof IntersectionObserver !== 'undefined') {
            const counterTweens = [];
            const counterObserver = new IntersectionObserver((entries) => {
                for (const { target, isIntersecting } of entries) {
                    if (!isIntersecting) continue;
                    counterObserver.unobserve(target);

                    const rawTarget = target.dataset.count ?? target.textContent.replace(/[^\d]/g, '');
                    const targetVal = parseInt(rawTarget, 10);
                    if (isNaN(targetVal) || targetVal <= 0) continue;

                    const counterObj = { val: 0 };
                    const tween = gsap.to(counterObj, {
                        val: targetVal,
                        duration: DURATIONS.smooth,
                        ease: EASINGS.gsap.smooth,
                        onUpdate: () => {
                            target.textContent = Math.round(counterObj.val).toLocaleString('vi-VN');
                        },
                        onComplete: () => {
                            target.textContent = targetVal.toLocaleString('vi-VN');
                        },
                    });
                    counterTweens.push(tween);
                }
            }, { threshold: 0.1 });

            counters.forEach((el) => counterObserver.observe(el));

            cleanupFns.push(() => {
                counterObserver.disconnect();
                counterTweens.forEach((t) => t.kill());
                gsap.killTweensOf(counters);
            });
        }

        // 4. Staggered Entrance for Active Loan Cards (.reader-loan-grid .reader-loan)
        const loanCards = document.querySelectorAll('.reader-loan-grid .reader-loan');
        if (loanCards.length) {
            gsap.fromTo(
                loanCards,
                { opacity: 0, y: 16 },
                {
                    opacity: 1,
                    y: 0,
                    stagger: 0.08,
                    duration: DURATIONS.smooth,
                    ease: EASINGS.gsap.spring,
                    clearProps: 'transform,opacity',
                }
            );
            cleanupFns.push(() => {
                gsap.killTweensOf(loanCards);
            });
        }

        // 5. Staggered Entrance for Stat Cards (.stat-card)
        const statCards = document.querySelectorAll('.stat-card');
        if (statCards.length) {
            gsap.fromTo(
                statCards,
                { opacity: 0, y: 16, scale: 0.98 },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    stagger: 0.08,
                    duration: DURATIONS.smooth,
                    ease: EASINGS.gsap.spring,
                    clearProps: 'transform,opacity',
                }
            );
            cleanupFns.push(() => {
                gsap.killTweensOf(statCards);
            });
        }

        // 6. Staggered Entrance for Table Rows (.table-modern tbody tr)
        const modernTableRows = document.querySelectorAll('.table-modern tbody tr');
        if (modernTableRows.length && modernTableRows.length <= 30) {
            gsap.fromTo(
                modernTableRows,
                { opacity: 0, y: 8 },
                {
                    opacity: 1,
                    y: 0,
                    stagger: 0.03,
                    duration: DURATIONS.base,
                    ease: EASINGS.gsap.smooth,
                    clearProps: 'transform,opacity',
                }
            );
            cleanupFns.push(() => {
                gsap.killTweensOf(modernTableRows);
            });
        }

        // 7. Reading Strip Entrance (.reading-strip)
        const readingStrips = document.querySelectorAll('.reading-strip');
        if (readingStrips.length) {
            gsap.fromTo(
                readingStrips,
                { opacity: 0, y: 12 },
                {
                    opacity: 1,
                    y: 0,
                    duration: DURATIONS.smooth,
                    ease: EASINGS.gsap.smooth,
                    clearProps: 'transform,opacity',
                }
            );
            cleanupFns.push(() => {
                gsap.killTweensOf(readingStrips);
            });
        }

        // 8. General / Fallback Observer for Lone Overview Metric Items
        const loneItems = document.querySelectorAll('.overview-metric');
        if (loneItems.length && typeof IntersectionObserver !== 'undefined') {
            const observer = new IntersectionObserver((entries) => {
                for (const { target, isIntersecting } of entries) {
                    if (!isIntersecting) continue;
                    observer.unobserve(target);
                    gsap.fromTo(
                        target,
                        { opacity: 0, y: 12 },
                        {
                            opacity: 1,
                            y: 0,
                            duration: DURATIONS.smooth,
                            ease: EASINGS.gsap.smooth,
                            clearProps: 'transform,opacity',
                        }
                    );
                }
            }, { threshold: 0.1 });

            loneItems.forEach((element) => observer.observe(element));

            cleanupFns.push(() => {
                observer.disconnect();
                gsap.killTweensOf(loneItems);
            });
        }

        return () => {
            cleanupFns.forEach((fn) => {
                try {
                    fn();
                } catch {
                    // Ignore errors during teardown
                }
            });
            gsap.killTweensOf([
                '.login-enlarged-box',
                '[data-parallax-quote]',
                '.metric-count',
                '.stat-value[data-count]',
                '.reader-loan',
                '.stat-card',
                '.table-modern tbody tr',
                '.reading-strip',
                '.overview-metric',
            ]);
        };
    });

    return {
        destroy() {
            media.revert();
            tiltController?.destroy?.();
        },
    };
}

export default {
    initLibraryMotion,
};
