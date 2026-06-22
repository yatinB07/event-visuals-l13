import { defineConfig, devices } from 'playwright/test';

/**
 * Playwright E2E configuration.
 *
 * Target: the Laravel app served inside Docker at http://127.0.0.1:8000
 * Browser: Chromium headless-shell (already installed under /root/.cache/ms-playwright)
 *
 * Run (inside the container):
 *   npx playwright test --config=playwright.config.ts
 */
export default defineConfig({
    testDir: './tests/Browser',
    testMatch: '**/*.spec.ts',

    /* Run each test file in full isolation; no parallel workers to avoid
       shared SQLite contention on registration tests. */
    fullyParallel: false,
    workers: 1,

    /* Retry once on CI-like flakes; 0 locally for fast feedback. */
    retries: 1,

    /* Generous timeout for SPA hydration + network inside Docker */
    timeout: 30_000,
    expect: { timeout: 10_000 },

    reporter: [['list'], ['html', { outputFolder: 'playwright-report', open: 'never' }]],

    use: {
        baseURL: 'http://127.0.0.1:8000',
        /* Headless Chrome shell – no sandbox needed in Docker */
        headless: true,
        /* Capture screenshot/trace only on failure */
        screenshot: 'only-on-failure',
        trace: 'on-first-retry',
        /* Sufficient viewport for the responsive grid */
        viewport: { width: 1280, height: 800 },
        /* Extra args required for running in a container without user namespace */
        launchOptions: {
            args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage'],
        },
    },

    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
});
