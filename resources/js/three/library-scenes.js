import { isWebGLAvailable } from './webgl-utils.js';

const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
const disposeOnExit = new Set();

window.addEventListener('pagehide', (event) => {
    if (!event.persisted) disposeOnExit.forEach((dispose) => dispose());
});

function bindControls(controller, buttons, label, onClose) {
    const canvas = controller.renderer.domElement;
    const moves = {
        ArrowLeft: [-0.18], ArrowRight: [0.18], ArrowUp: [0, 0.12], ArrowDown: [0, -0.12],
        '+': [0, 0, 0.1], '=': [0, 0, 0.1], '-': [0, 0, -0.1],
    };
    canvas.tabIndex = 0;
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', `${label}. Dùng phím mũi tên để xoay, cộng hoặc trừ để thu phóng, Home để đặt lại.`);
    buttons.hidden = false;

    function onKey(event) {
        if (event.key === 'Home') {
            event.preventDefault();
            controller.resetView();
        } else if (Object.hasOwn(moves, event.key)) {
            event.preventDefault();
            controller.adjustView(...moves[event.key]);
        }
    }

    function onClick(event) {
        const action = event.target.closest('[data-book-action]')?.dataset.bookAction;
        if (action === 'reset') controller.resetView();
        if (action === 'in') controller.adjustView(0, 0, 0.1);
        if (action === 'out') controller.adjustView(0, 0, -0.1);
    }

    function dispose() {
        disposeOnExit.delete(dispose);
        buttons.hidden = true;
        buttons.removeEventListener('click', onClick);
        canvas.removeEventListener('keydown', onKey);
        canvas.removeEventListener('webglcontextlost', onLost);
        controller.destroy();
        onClose();
    }

    function onLost(event) {
        event.preventDefault();
        dispose();
    }

    buttons.addEventListener('click', onClick);
    canvas.addEventListener('keydown', onKey);
    canvas.addEventListener('webglcontextlost', onLost);
    disposeOnExit.add(dispose);
    return dispose;
}

export function mountLibraryScenes() {
    const stages = document.querySelectorAll('[data-book-stage]');
    const viewer = document.getElementById('book-3d-viewer');
    if (!isWebGLAvailable()) return;

    const visibleStages = new Map();
    let generation = 0;

    function mountStages() {
        const current = ++generation;
        const observer = new IntersectionObserver((entries) => {
            for (const { target, isIntersecting } of entries) {
                if (!isIntersecting) continue;
                observer.unobserve(target);
                void import('./hero-scene.js').then(({ initHero3D }) => {
                    if (current !== generation || motion.matches || !target.isConnected) return;
                    const scene = initHero3D(target, { pair: true });
                    if (scene) {
                        visibleStages.set(target, bindControls(scene, target.querySelector('.stage-buttons'), 'Cảnh hai cuốn sách 3D', () => visibleStages.delete(target)));
                    }
                }).catch(() => { target.dataset.renderer = 'static'; });
            }
        });
        stages.forEach((stage) => observer.observe(stage));
        return observer;
    }

    let stageObserver = !motion.matches && stages.length ? mountStages() : null;
    motion.addEventListener('change', () => {
        generation++;
        stageObserver?.disconnect();
        visibleStages.forEach((dispose) => dispose());
        stageObserver = !motion.matches && stages.length ? mountStages() : null;
    });

    if (!viewer) return;

    const preview = viewer.closest('[data-book-preview]');
    const flat = preview.querySelector('[data-book-flat]');
    const actions = preview.nextElementSibling;
    const toggle = actions.querySelector('[data-book-toggle]');
    const buttons = actions.querySelector('.stage-buttons');
    const message = actions.nextElementSibling;
    let disposeViewer;

    function showFlat() {
        disposeViewer = undefined;
        viewer.hidden = true;
        flat.hidden = false;
        toggle.textContent = 'Xem 3D';
        toggle.setAttribute('aria-pressed', 'false');
    }

    actions.hidden = false;
    toggle.addEventListener('click', async () => {
        if (disposeViewer) {
            disposeViewer();
            return;
        }

        toggle.disabled = true;
        message.hidden = true;
        try {
            const { initBookViewer3D } = await import('./book-viewer.js');
            viewer.hidden = false;
            const controller = initBookViewer3D(viewer);
            if (!controller) throw new Error('WebGL unavailable');
            flat.hidden = true;
            disposeViewer = bindControls(controller, buttons, `Bìa sách 3D: ${viewer.dataset.title}`, showFlat);
            toggle.textContent = 'Xem 2D';
            toggle.setAttribute('aria-pressed', 'true');
        } catch {
            showFlat();
            message.textContent = 'Không thể mở bản xem 3D. Bạn vẫn có thể xem bìa sách.';
            message.hidden = false;
        } finally {
            toggle.disabled = false;
        }
    });

    motion.addEventListener('change', () => disposeViewer?.());
}
