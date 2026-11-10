import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');

describe('Adversarial M4 Challenge: Layout Invariants, Selectors & Motion Non-Interference', () => {

    it('CHALLENGE 1: All 9 selectors asserted in AdminUserManagementTest are intact and uncorrupted', () => {
        const viewContent = fs.readFileSync(path.join(ROOT, 'resources/views/admin/users/index.blade.php'), 'utf8');

        const requiredSelectors = [
            'admin-users-table',
            'admin-user-id-column',
            'admin-user-identity',
            'admin-user-contact',
            'admin-user-loans',
            'admin-user-rating',
            'admin-user-note-cell',
            'admin-user-address',
            'admin-user-note',
        ];

        for (const selector of requiredSelectors) {
            assert.ok(
                viewContent.includes(selector),
                `CRITICAL REGRESSION: Selector "${selector}" is missing from resources/views/admin/users/index.blade.php`
            );
        }

        // Verify occurrences in both <th> and <td> where applicable
        assert.ok(
            (viewContent.match(/admin-user-id-column/g) || []).length >= 2,
            'Expected admin-user-id-column in both header and row'
        );
        assert.ok(
            (viewContent.match(/admin-user-identity/g) || []).length >= 2,
            'Expected admin-user-identity in both header and row'
        );
        assert.ok(
            (viewContent.match(/admin-user-contact/g) || []).length >= 2,
            'Expected admin-user-contact in both header and row'
        );
        assert.ok(
            (viewContent.match(/admin-user-loans/g) || []).length >= 2,
            'Expected admin-user-loans in both header and row'
        );
        assert.ok(
            (viewContent.match(/admin-user-rating/g) || []).length >= 2,
            'Expected admin-user-rating in both header and row'
        );
        assert.ok(
            (viewContent.match(/admin-user-note-cell/g) || []).length >= 2,
            'Expected admin-user-note-cell in both header and row'
        );
    });

    it('CHALLENGE 2: Absolute ban on text truncation and inline max-width on user address & note cells', () => {
        const viewContent = fs.readFileSync(path.join(ROOT, 'resources/views/admin/users/index.blade.php'), 'utf8');

        // Address checks
        assert.ok(!viewContent.includes('admin-user-address text-truncate'), 'Found forbidden .text-truncate on admin-user-address');
        assert.ok(!viewContent.includes('text-truncate" style="max-width: 220px;"'), 'Found legacy max-width truncation pattern for address');
        assert.ok(viewContent.includes('admin-user-address text-break'), 'admin-user-address must have text-break for full wrapping');

        // Note checks
        assert.ok(!viewContent.includes('admin-user-note text-truncate'), 'Found forbidden .text-truncate on admin-user-note');
        assert.ok(!viewContent.includes('text-truncate" style="max-width: 180px;"'), 'Found legacy max-width truncation pattern for note');
        assert.ok(viewContent.includes('admin-user-note text-break'), 'admin-user-note must have text-break for full wrapping');

        // Verify SCSS layout contract
        const scssContent = fs.readFileSync(path.join(ROOT, 'resources/sass/app.scss'), 'utf8');
        assert.ok(scssContent.includes('table-layout: fixed;'), 'SCSS must enforce table-layout: fixed on .admin-users-table');
        assert.ok(scssContent.includes('min-width: 1100px;'), 'SCSS must enforce min-width: 1100px on .admin-users-table');
        assert.ok(scssContent.includes('overflow-wrap: anywhere;'), 'SCSS must enforce overflow-wrap: anywhere');
        assert.ok(scssContent.includes('white-space: normal;'), 'SCSS must enforce white-space: normal');
    });

    it('CHALLENGE 3: Zero Cumulative Layout Shift (CLS = 0) on metric counters', () => {
        const homeContent = fs.readFileSync(path.join(ROOT, 'resources/views/home.blade.php'), 'utf8');

        // 1. Metric numbers must be SSR pre-rendered by Blade
        const metricMatches = [...homeContent.matchAll(/<strong class="metric-number metric-count"[^>]*>(.*?)<\/strong>/g)];
        assert.equal(metricMatches.length, 4, 'Must have exactly 4 overview metric counters in home.blade.php');

        for (const match of metricMatches) {
            const innerText = match[1].trim();
            assert.ok(
                innerText.includes('number_format('),
                `Metric counter must be pre-rendered with number_format to guarantee CLS = 0. Found: ${innerText}`
            );
            assert.ok(
                match[0].includes('data-count='),
                `Metric counter must contain data-count attribute. Found: ${match[0]}`
            );
        }

        // 2. SCSS must enforce tabular-nums to eliminate proportional width shifting during digits animation
        const dashScss = fs.readFileSync(path.join(ROOT, 'resources/sass/_dashboard.scss'), 'utf8');
        assert.ok(
            dashScss.includes('font-variant-numeric: tabular-nums;'),
            'SCSS .metric-number must have font-variant-numeric: tabular-nums to prevent horizontal jitter'
        );
        assert.ok(
            dashScss.includes('display: grid;'),
            'SCSS .overview-metrics must use CSS grid for rock-solid stability'
        );
    });

    it('CHALLENGE 4: User return forms, actions, and pagination links in user/phieu-muons operate without motion interference', () => {
        const phieuMuonsView = fs.readFileSync(path.join(ROOT, 'resources/views/user/phieu-muons/index.blade.php'), 'utf8');

        // Return request action
        assert.ok(
            phieuMuonsView.includes("route('user.phieu-muons.yeu-cau-tra', $phieuMuon)"),
            'Must preserve exact yeu-cau-tra route'
        );
        assert.ok(
            phieuMuonsView.includes('data-confirm="Gửi yêu cầu trả và mang sách đến quầy thư viện?"'),
            'Must preserve data-confirm attribute on return request'
        );
        assert.ok(
            phieuMuonsView.includes('type="submit" class="btn btn-sm btn-primary"'),
            'Must preserve submit button on return request'
        );

        // Status queue navigation tabs
        assert.ok(phieuMuonsView.includes('class="loan-queue"'), 'Must preserve loan-queue navigation');

        // Pagination links
        assert.ok(phieuMuonsView.includes('{{ $phieuMuons->links() }}'), 'Must preserve pagination links');

        // Motion script inspection: library-motion.js must clear props and never block events
        const motionJs = fs.readFileSync(path.join(ROOT, 'resources/js/motion/library-motion.js'), 'utf8');
        assert.ok(
            motionJs.includes("clearProps: 'transform,opacity'"),
            'GSAP animations must clear transform & opacity on completion to prevent pointer/layout trapping'
        );
        assert.ok(
            !motionJs.includes('preventDefault()'),
            'Motion scripts must NEVER call preventDefault() on forms or links'
        );
        assert.ok(
            !motionJs.includes('pointer-events: none'),
            'Motion scripts must NEVER permanently apply pointer-events: none'
        );
    });

    it('CHALLENGE 5: Headless lifecycle resilience, SSR safety, and double destroy idempotency', async () => {
        const { initLibraryMotion } = await import('../resources/js/motion/library-motion.js');

        // Test SSR environment safety
        const controller = initLibraryMotion();
        assert.ok(controller, 'initLibraryMotion must return a controller object');
        assert.equal(typeof controller.destroy, 'function', 'Controller must expose destroy()');

        // Test double destruction idempotency
        assert.doesNotThrow(() => controller.destroy(), 'First destroy() must not throw');
        assert.doesNotThrow(() => controller.destroy(), 'Second destroy() must be idempotent and not throw');
    });

    it('CHALLENGE 6: prefers-reduced-motion strict compliance across all SCSS styles', () => {
        const cinematicScss = fs.readFileSync(path.join(ROOT, 'resources/sass/_cinematic.scss'), 'utf8');
        assert.ok(cinematicScss.includes('@media (prefers-reduced-motion: reduce)'), 'Missing reduced-motion media block in _cinematic.scss');
        assert.ok(cinematicScss.includes('animation: none !important;'), 'Missing animation: none !important in _cinematic.scss');
        assert.ok(cinematicScss.includes('transform: none !important;'), 'Missing transform: none !important in _cinematic.scss');

        const dashScss = fs.readFileSync(path.join(ROOT, 'resources/sass/_dashboard.scss'), 'utf8');
        assert.ok(dashScss.includes('@media (prefers-reduced-motion: reduce)'), 'Missing reduced-motion media block in _dashboard.scss');

        const motionScss = fs.readFileSync(path.join(ROOT, 'resources/sass/_motion.scss'), 'utf8');
        assert.ok(motionScss.includes('@media (prefers-reduced-motion: reduce)'), 'Missing reduced-motion media block in _motion.scss');
    });
});
