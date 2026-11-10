import { describe, it } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ROOT = path.resolve(__dirname, '..');

describe('Milestone M4: Auth, User & Admin Motion Integration Verification', () => {
    it('login.blade.php has .login-quote-card, .preserve-3d, and parallax depth attributes', () => {
        const loginContent = fs.readFileSync(path.join(ROOT, 'resources/views/auth/login.blade.php'), 'utf8');
        assert.ok(loginContent.includes('login-quote-card'), 'Missing login-quote-card');
        assert.ok(loginContent.includes('preserve-3d'), 'Missing preserve-3d on login quote');
        assert.ok(loginContent.includes('data-parallax-quote'), 'Missing data-parallax-quote');
        assert.ok(loginContent.includes('tilt-depth-2'), 'Missing tilt-depth-2');
        assert.ok(loginContent.includes('tilt-depth-1'), 'Missing tilt-depth-1');
    });

    it('home.blade.php has .metric-count and data-count on overview metrics', () => {
        const homeContent = fs.readFileSync(path.join(ROOT, 'resources/views/home.blade.php'), 'utf8');
        assert.ok(homeContent.includes('metric-count'), 'Missing metric-count on overview metrics');
        assert.ok(homeContent.includes('data-count="{{ $thongKe[\'sach\'] }}"'), 'Missing data-count for sach');
        assert.ok(homeContent.includes('data-count="{{ $thongKe[\'doc_gia\'] }}"'), 'Missing data-count for doc_gia');
        assert.ok(homeContent.includes('data-count="{{ $thongKe[\'dang_luu_hanh\'] }}"'), 'Missing data-count for dang_luu_hanh');
        assert.ok(homeContent.includes('data-count="{{ $thongKe[\'cho_duyet\'] }}"'), 'Missing data-count for cho_duyet');
    });

    it('distribution-donut.blade.php has .stat-chart on card and wrapper', () => {
        const donutContent = fs.readFileSync(path.join(ROOT, 'resources/views/components/distribution-donut.blade.php'), 'utf8');
        assert.ok(donutContent.includes('donut-distribution-card stat-chart'), 'Missing stat-chart on card');
        assert.ok(donutContent.includes('donut-chart-wrapper stat-chart'), 'Missing stat-chart on wrapper');
    });

    it('_cinematic.scss has continuous orbital rotations and reduced-motion resets', () => {
        const cinematicContent = fs.readFileSync(path.join(ROOT, 'resources/sass/_cinematic.scss'), 'utf8');
        assert.ok(cinematicContent.includes('orbit-spin-1 45s linear infinite'), 'Missing orbit-spin-1');
        assert.ok(cinematicContent.includes('orbit-spin-2 32s linear infinite'), 'Missing orbit-spin-2');
        assert.ok(cinematicContent.includes('orbit-spin-3 60s linear infinite'), 'Missing orbit-spin-3');
        assert.ok(cinematicContent.includes('stage-orbit-spin 24s linear infinite'), 'Missing stage-orbit-spin');
        assert.ok(cinematicContent.includes('stage-orbit-inner-spin 18s linear infinite'), 'Missing stage-orbit-inner-spin');
        assert.ok(cinematicContent.includes('.login-quote-card'), 'Missing .login-quote-card styles');
        assert.ok(cinematicContent.includes('login-box-entrance'), 'Missing login-box-entrance keyframes');
        assert.ok(cinematicContent.includes('animation: none !important'), 'Missing reduced motion animation reset');
    });

    it('_dashboard.scss has reader loan elevation, reading strip hover, and stat-chart styles', () => {
        const dashContent = fs.readFileSync(path.join(ROOT, 'resources/sass/_dashboard.scss'), 'utf8');
        assert.ok(dashContent.includes('translateY(-4px) scale(1.01)'), 'Missing reader loan elevation transform');
        assert.ok(dashContent.includes('.reading-strip'), 'Missing .reading-strip styling');
        assert.ok(dashContent.includes('.stat-chart'), 'Missing .stat-chart styling');
        assert.ok(dashContent.includes('box-shadow: inset 3px 0 0 var(--primary-accent)'), 'Missing table row accent indicator');
    });

    it('_motion.scss has badgeDotPulse and book-cover-thumbnail hover elevation', () => {
        const motionContent = fs.readFileSync(path.join(ROOT, 'resources/sass/_motion.scss'), 'utf8');
        assert.ok(motionContent.includes('badgeDotPulse'), 'Missing badgeDotPulse keyframes');
        assert.ok(motionContent.includes('.badge-clean.badge-danger .badge-dot'), 'Missing badgeDotPulse application');
        assert.ok(motionContent.includes('.table-modern tbody tr'), 'Missing table-modern tbody tr in motion.scss');
        assert.ok(motionContent.includes('.book-cover-thumbnail'), 'Missing book-cover-thumbnail in motion.scss');
    });

    it('app.js dynamic import selector includes user dashboard and loan selectors', () => {
        const appContent = fs.readFileSync(path.join(ROOT, 'resources/js/app.js'), 'utf8');
        assert.ok(appContent.includes('.reading-strip'), 'Missing .reading-strip in dynamic import');
        assert.ok(appContent.includes('.loan-queue'), 'Missing .loan-queue in dynamic import');
        assert.ok(appContent.includes('.table-modern'), 'Missing .table-modern in dynamic import');
        assert.ok(appContent.includes('.stat-card'), 'Missing .stat-card in dynamic import');
        assert.ok(appContent.includes('scale(1.035)'), 'Missing scale(1.035) on donut pop-out');
    });

    it('admin user index view strictly preserves all test selectors without truncation', () => {
        const adminUsersView = fs.readFileSync(path.join(ROOT, 'resources/views/admin/users/index.blade.php'), 'utf8');
        assert.ok(adminUsersView.includes('admin-users-table'), 'Missing admin-users-table');
        assert.ok(adminUsersView.includes('admin-user-id-column'), 'Missing admin-user-id-column');
        assert.ok(adminUsersView.includes('admin-user-identity'), 'Missing admin-user-identity');
        assert.ok(adminUsersView.includes('admin-user-contact'), 'Missing admin-user-contact');
        assert.ok(adminUsersView.includes('admin-user-loans'), 'Missing admin-user-loans');
        assert.ok(adminUsersView.includes('admin-user-rating'), 'Missing admin-user-rating');
        assert.ok(adminUsersView.includes('admin-user-note-cell'), 'Missing admin-user-note-cell');
        assert.ok(adminUsersView.includes('admin-user-address'), 'Missing admin-user-address');
        assert.ok(adminUsersView.includes('admin-user-note'), 'Missing admin-user-note');
        assert.ok(!adminUsersView.includes('admin-user-address text-truncate'), 'Found forbidden text-truncate on admin-user-address');
        assert.ok(!adminUsersView.includes('admin-user-note text-truncate'), 'Found forbidden text-truncate on admin-user-note');
    });

    it('library-motion.js imports and lifecycle execution in headless environment', async () => {
        const { initLibraryMotion } = await import('../resources/js/motion/library-motion.js');
        assert.equal(typeof initLibraryMotion, 'function');
        const instance = initLibraryMotion();
        assert.equal(typeof instance.destroy, 'function');
        assert.doesNotThrow(() => instance.destroy());
    });
});
