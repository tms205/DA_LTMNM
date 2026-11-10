# Project: Immersive 3D Digital Library Transformation

## Architecture
The application is a PHP 8.3 / Laravel 13.33.0 full-stack web application bundled via Vite 8.3.1 with SCSS and modern JavaScript ES modules.
- **Backend Architecture**: Clean MVC architecture with Blade views, RESTful and AJAX web routes (`routes/web.php`), Eloquent ORM (`App\Models\Sach`, `TheLoai`, `TacGia`, `PhieuMuon`, `User`), and dual workspaces (Admin `.workspace` and Reader `.reader-layout`).
- **Frontend Architecture**:
  - **Styling**: SCSS design tokens (`resources/sass/_tokens.scss`, `_cinematic.scss`, `_variables.scss`, `_workspace.scss`, `_dashboard.scss`) layered over Bootstrap 5.2.3. Zero-FOUC theme controller supporting Light and Dark modes.
  - **Scripting & Bundling**: Vite 8 compiles `resources/sass/app.scss` and `resources/js/app.js`. Dynamic ES module imports are used for heavy 3D assets to prevent bloating standard pages.
  - **3D & WebGL Engine**: Three.js integrated via dynamic import. Procedural book geometry with spine curvature, realistic page thickness, texture mapping from book covers (`hinh_anh`) and geometric CSS fallbacks.
  - **Motion & Orchestration**: GSAP with ScrollTrigger for smooth scroll reveals, floating spring damping, magnetic hover, and page entrance animations. Full `prefers-reduced-motion` compliance.
  - **AJAX & DOM Lifecycle**: Decoupled custom event `catalog:rendered` in `catalog.js` allowing seamless re-initialization of card hover and perspective transforms without memory leaks.

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| 1 | Dependency & Asset Pipeline Setup | Install `three` & `gsap` in package.json, verify Vite 8 bundling and ESM chunking | M1 | Survey |
| 2 | Motion Design Tokens | Standardize easing curves, duration tokens, and CSS elevation/perspective utilities in SCSS & JS | M1 | Survey |
| 3 | Three.js 3D Book Component | Procedural 3D book mesh with front/back cover textures, realistic spine, pages, lighting, and shadow | M2 | Survey |
| 4 | Pointer & Touch Interaction | Mouse-tracking tilt, inertia damping, touch-action: pan-y, spring return, 360° rotation | M2 | Survey |
| 5 | WebGL & Reduced-Motion Fallbacks | WebGL capability detection, automatic fallback to existing CSS `.stage-fallback`, prefers-reduced-motion support | M2 | Survey |
| 6 | Homepage Hero 3D Experience | Mount Three.js floating book canvas inside `.book-stage` with ambient lighting, depth parallax, and zero text obstruction | M3 | Survey |
| 7 | Catalog AJAX-Compatible 3D Grid | Interactive 2.5D perspective tilt cards with `catalog:rendered` lifecycle hook, preserving 10-book selection | M3 | Survey |
| 8 | Book Detail 3D Interactive Viewer | 360° interactive book viewer in `catalog/show.blade.php` 280px column with 2D/3D toggle and zero form disruption | M3 | Survey |
| 9 | Authentication Cinematic Motion | Enhanced orbital rings, smooth card entrance, and floating quote depth in `auth/login.blade.php` | M4 | Survey |
| 10 | User Dashboard Refinements | Staggered loan card entry, smooth metric badges, interactive reading strip | M4 | Survey |
| 11 | Admin Dashboard Subtle Motion | Smooth counter animations, SVG donut chart pop-out, table row micro-interactions, preserving test selectors | M4 | Survey |
| 12 | Performance & Memory Optimization | IntersectionObserver RAF pausing, texture disposal, zero WebGL context leaks, FPS stability | M5 | Survey |
| 13 | Full Regression & E2E Verification | Pass 100% PHPUnit tests (128/128), Vite production build, cross-browser/responsive audit, final deliverable | M5 | Survey |

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| M1 | Toolchain & Motion Tokens | Install `three` and `gsap`, setup motion tokens in SCSS & JS, verify clean Vite build | none | DONE |
| M2 | Real 3D Book Engine & Fallbacks | Create Three.js 3D Book component, lighting/camera, pointer/touch controls, and WebGL/reduced-motion fallbacks | M1 | DONE |
| M3 | Core Library Frontend 3D Integration | Homepage Hero 3D canvas, Catalog AJAX-safe grid tilt cards with `catalog:rendered`, Book Detail 3D viewer | M2 | IN_PROGRESS |
| M4 | Auth, User & Admin Motion | Login orbital motion, User Dashboard cards, Admin Dashboard subtle metrics & table transitions | M3 | PLANNED |
| M5 | Quality, Regression & Final Delivery | PHPUnit tests verification (128 tests), Vite build, performance audit, documentation report | M4 | PLANNED |

## Interface Contracts
### 3D Book Viewer ↔ Blade Templates
- Mount point: `<div id="book-3d-viewer" data-cover-url="..." data-title="..." data-tone="...">`
- Data contract:
  - `data-cover-url`: string (URL to book cover image or empty if using generated tone)
  - `data-title`: string (book title for accessibility/fallback)
  - `data-tone`: integer (1, 2, or 3 for geometric canvas fallback pattern)
- Events emitted: `book3d:ready`, `book3d:error`

### Catalog AJAX Engine ↔ 3D / Motion System
- Dispatcher: `catalog.js` in `loadResults()`
- Event: `results.dispatchEvent(new CustomEvent('catalog:rendered', { bubbles: true, detail: { total: data.total } }))`
- Consumer: Motion listeners bind to `catalog:rendered` to re-initialize card tilt and kill orphaned GSAP tweens.
- State preservation: `selected` Map (up to 10 books) and hidden offscreen inputs remain completely untouched.

### Hero Stage ↔ Three.js Engine
- Mount point: `.book-stage[data-renderer="static"]` updated to `data-renderer="threejs"` on WebGL success.
- Container: Injects `<canvas class="three-stage-canvas" style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: auto; touch-action: pan-y; z-index: 2;">`.
- Fallback: If WebGL unavailable or reduced-motion requested, retains `.stage-fallback` with zero visual regression.

## Code Layout
- `resources/sass/`:
  - `_tokens.scss`: Motion tokens and CSS variables
  - `_cinematic.scss`: 3D stage and cinematic visual components
  - `_motion.scss`: Reusable motion utility classes (`.tilt-card-3d`, `.reveal-up`, `.orbit-animated`)
  - `app.scss`: Main SCSS entry point
- `resources/js/`:
  - `app.js`: Application root entry point
  - `catalog.js`: Catalog AJAX search, filter, pagination, selection tray
  - `notifications.js`: Notification polling (20s interval)
  - `motion/`:
    - `tokens.js`: Centralized motion constants (durations, easings)
    - `scroll-reveal.js`: GSAP ScrollTrigger orchestration
    - `card-tilt.js`: 2.5D CSS perspective tilt with spring damping
  - `three/`:
    - `book-mesh.js`: Three.js procedural 3D book geometry, spine, pages, textures
    - `hero-scene.js`: Homepage Hero 3D interactive floating book scene
    - `book-viewer.js`: Book detail 360° interactive 3D viewer
    - `webgl-utils.js`: WebGL detection, RAF pause/resume with IntersectionObserver, touch-action handling
