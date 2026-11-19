// Pemeriksaan browser khusus fixture MySQL testing pada port 8001.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || path.resolve(__dirname, '../../.tools/laravel-browser/node_modules/playwright'));
const base = 'http://127.0.0.1:8001';
const output = path.resolve(__dirname, '../storage/app/private/ui-verification');
const errors = [];
const results = [];
const watch = page => {
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('dialog', dialog => dialog.accept());
};
async function login(page, role) {
    await page.goto(base + '/login');
    await page.getByLabel('Email', { exact: true }).fill('browser-' + role + '@example.test');
    await page.getByLabel('Kata sandi', { exact: true }).fill('BrowserOnly-2026!');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    await page.waitForURL('**/' + (role === 'owner' ? 'owner' : 'operator'));
}
async function logout(page) {
    await page.getByRole('button', { name: 'Keluar', exact: true }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Ya, keluar', exact: true }).click();
    await page.waitForURL(url => url.pathname === '/login');
}
async function layout(page, role) {
    for (const width of [1440, 1024, 768, 390]) {
        await page.setViewportSize({ width, height: 960 });
        await page.waitForTimeout(300); // Tunggu transisi drawer, bukan permintaan jaringan.
        await page.evaluate(() => scrollTo(0, 0));
        const metrics = await page.evaluate(() => ({
            width: innerWidth,
            scrollWidth: document.documentElement.scrollWidth,
            sidebarWidth: document.querySelector('aside').getBoundingClientRect().width,
            sidebarVisible: document.querySelector('aside').getBoundingClientRect().right > 1,
            headerHeight: document.querySelector('header').getBoundingClientRect().height,
        }));
        assert(metrics.scrollWidth <= width, role + ': halaman melebar pada ' + width);
        assert.equal(metrics.sidebarWidth, 252);
        assert.equal(metrics.sidebarVisible, width >= 1100);
        assert.equal(metrics.headerHeight, 76);
        if (role === 'owner') {
            const kpis = await page.locator('[data-testid=main-kpis]').evaluate(element => ({ top: element.getBoundingClientRect().top, columns: getComputedStyle(element).gridTemplateColumns.split(' ').length }));
            assert.equal(kpis.columns, width === 1440 ? 4 : width === 390 ? 1 : 2);
            assert(kpis.top < 350, 'KPI harus tampak pada layar pertama');
        }
        if (width < 1100) {
            await page.getByRole('button', { name: 'Buka navigasi', exact: true }).click();
            await page.waitForFunction(() => document.querySelector('aside').getBoundingClientRect().left === 0);
            assert.equal(await page.locator('aside').evaluate(element => element.inert), false);
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('aside').inert && document.querySelector('aside').getBoundingClientRect().right <= 1);
        }
        await page.screenshot({ path: path.join(output, role + '-' + width + '.png'), fullPage: true });
        results.push({ role, ...metrics, drawer: width < 1100 ? 'open/close passed' : 'desktop' });
    }
}
async function choose(page, field, text) {
    const input = page.getByLabel(field, { exact: false });
    await input.locator('option').filter({ hasText: text }).first().waitFor({ state: 'attached' });
    const value = await input.locator('option').evaluateAll((options, text) => options.find(option => option.textContent.includes(text))?.value, text);
    assert(value, 'Pilihan tidak ditemukan: ' + text);
    await input.selectOption(value);
}
async function saved(page) {
    await page.getByRole('status').filter({ hasText: 'Catatan berhasil disimpan.' }).waitFor({ state: 'visible' });
    assert.equal(await page.getByRole('alert').count(), 0, 'Penyimpanan berhasil tidak boleh menyisakan error form');
}
async function financeWorkflow(owner, operatorContext) {
    await owner.goto(base + '/finance');
    await owner.getByRole('heading', { name: 'Penjualan & biaya', exact: true }).waitFor();
    const buyer = 'Pembeli uji keuangan ' + Date.now();
    const originalTime = await owner.getByLabel('Waktu penjualan (WIB)', { exact: true }).inputValue();
    const saleTime = new Date(new Date(originalTime + 'Z').getTime() + 60000).toISOString().slice(0, 16);
    await owner.getByLabel('Waktu penjualan (WIB)', { exact: true }).fill(saleTime);
    await choose(owner, 'Asal panen', 'UI-DONE');
    await owner.getByLabel('Nama pembeli', { exact: true }).fill(buyer);
    await owner.getByLabel('Jumlah terjual (kg)', { exact: true }).fill('2');
    await owner.getByLabel('Harga transaksi (Rp/kg)', { exact: true }).fill('12000,50');
    await owner.getByText('Total penjualan: Rp 24.001,00', { exact: true }).waitFor();
    await owner.getByRole('button', { name: 'Simpan penjualan', exact: true }).click();
    await owner.getByRole('status').filter({ hasText: 'Catatan keuangan berhasil disimpan.' }).waitFor();
    await owner.reload();
    await owner.getByRole('row').filter({ hasText: buyer }).waitFor();
    await owner.getByRole('button', { name: 'Pembayaran', exact: true }).click();
    await choose(owner, 'Penjualan belum lunas', buyer);
    await owner.getByLabel('Waktu pembayaran (WIB)', { exact: true }).fill(saleTime);
    await owner.getByLabel('Jumlah diterima (Rp)', { exact: true }).fill('10000');
    await owner.getByRole('button', { name: 'Simpan pembayaran', exact: true }).click();
    await owner.getByRole('status').filter({ hasText: 'Catatan keuangan berhasil disimpan.' }).waitFor();
    await owner.getByRole('row').filter({ hasText: buyer }).filter({ hasText: 'Belum lunas' }).waitFor();
    await choose(owner, 'Penjualan belum lunas', buyer);
    await owner.getByLabel('Waktu pembayaran (WIB)', { exact: true }).fill(saleTime);
    await owner.getByLabel('Jumlah diterima (Rp)', { exact: true }).fill('14001');
    await owner.getByRole('button', { name: 'Simpan pembayaran', exact: true }).click();
    await owner.getByRole('row').filter({ hasText: buyer }).filter({ hasText: 'Sisa Rp 0,00' }).waitFor();
    await owner.getByRole('button', { name: 'Biaya', exact: true }).click();
    await owner.getByLabel('Jumlah biaya (Rp)', { exact: true }).fill('5000');
    await owner.getByLabel('Keterangan', { exact: true }).fill('Ongkos kirim uji keuangan');
    await owner.getByRole('button', { name: 'Simpan biaya', exact: true }).click();
    await owner.locator('[data-testid=kpi-card]').filter({ hasText: 'Laba berdasarkan biaya tercatat' }).getByText('Rp 19.001,00', { exact: true }).waitFor();
    for (const width of [1440, 390]) {
        await owner.setViewportSize({ width, height: 960 });
        await owner.reload();
        await owner.getByRole('heading', { name: 'Penjualan & biaya', exact: true }).waitFor();
        const overflow = await owner.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1);
        assert.equal(overflow, false, 'Finance horizontal overflow at ' + width);
        await owner.screenshot({ path: path.join(output, 'finance-' + width + '.png'), fullPage: true });
    }
    const month = await owner.getByLabel('Periode (WIB)', { exact: true }).inputValue();
    const report = await owner.context().request.get(base + '/finance.csv?month=' + month);
    assert.equal(report.status(), 200);
    assert((await report.text()).includes(buyer));
    const denied = await operatorContext.request.get(base + '/finance', { maxRedirects: 0 });
    assert.equal(denied.status(), 302);
    assert.equal(new URL(denied.headers().location).pathname, '/session/recover');
    return { sale: 'persisted', partialPayment: 'passed', paid: 'passed', expenses: 'passed', profit: '19001.00', export: 'passed', operatorDenied: true, viewports: [1440, 390] };
}
async function taskFormWorkflow(owner) {
    await owner.goto(base + '/batches');
    for (const code of ['UI-ACTIVE', 'UI-READY']) {
        const row = owner.getByRole('row').filter({ hasText: code });
        await row.getByRole('button', { name: 'Arsipkan', exact: true }).click();
        await row.waitFor({ state: 'detached' });
    }
    await owner.goto(base + '/tasks');
    await owner.getByLabel('Jenis', { exact: true }).selectOption('harvest');
    await owner.getByText('Belum ada batch aktif atau siap panen.', { exact: false }).waitFor();
    assert.equal(await owner.getByLabel('Batch (wajib)', { exact: true }).evaluate(element => element.required), true);
    const title = 'Tugas umum browser ' + Date.now();
    await owner.getByLabel('Judul tugas', { exact: true }).fill(title);
    await choose(owner, 'Petugas', 'Operator Uji Browser');
    await owner.getByLabel('Jenis', { exact: true }).selectOption('general');
    const batch = owner.getByLabel('Batch (opsional)', { exact: true });
    await batch.waitFor();
    assert.equal(await batch.evaluate(element => element.required), false);
    assert.equal(await owner.getByLabel('Judul tugas', { exact: true }).inputValue(), title);
    await owner.getByRole('button', { name: 'Jadwalkan', exact: true }).click();
    await owner.getByRole('status').filter({ hasText: 'Tugas dijadwalkan.' }).waitFor();
    await owner.reload();
    await owner.getByRole('row').filter({ hasText: title }).waitFor();
    await owner.screenshot({ path: path.join(output, 'tasks-empty-batches-mobile.png'), fullPage: true });
    return { requiredHarvestBatch: true, explainsCompletedBatches: true, optionalGeneralBatch: true, preservedFields: true, savedAfterRefresh: true };
}
async function recovered(page, role) {
    const target = role === 'guest' ? '/login' : '/' + role;
    await page.waitForURL(url => url.pathname === target && url.searchParams.get('session_changed') === '1');
    await page.getByTestId('session-notice').waitFor();
    if (role === 'guest') {
        await page.getByRole('heading', { name: 'Masuk ke ruang kerja', exact: true }).waitFor();
        await page.getByTestId('session-notice').getByText('Silakan login kembali.', { exact: true }).waitFor();
    } else {
        await page.locator('aside').getByText('Ruang kerja ' + (role === 'owner' ? 'Owner' : 'Operator'), { exact: true }).waitFor();
        await page.getByTestId('session-notice').getByText(new RegExp('Akun aktif:.*\\(' + (role === 'owner' ? 'Owner' : 'Operator') + '\\)')).waitFor();
    }
    assert.equal(await page.locator('#livewire-error').count(), 0);
}
async function roleIsolation(browser, ownerContext) {
    const context = await browser.newContext();
    context.on('page', page => page.on('pageerror', error => errors.push(error.message)));
    const denied = [];
    try {
        const control = await context.newPage();
        await login(control, 'operator');
        const stalePages = [];
        const snapshots = [];
        for (const path of ['/operator/operations', '/operator/profile', '/operator']) {
            const page = await context.newPage();
            assert.equal((await page.goto(base + path)).status(), 200);
            snapshots.push(await page.evaluate(() => ({ uri: window.livewireScriptConfig.uri, snapshot: document.querySelector('[wire\\:snapshot]').getAttribute('wire:snapshot') })));
            stalePages.push(page);
        }
        await logout(control);
        for (const page of stalePages) await recovered(page, 'guest');
        await login(control, 'owner');
        assert.equal(await control.getByRole('link', { name: 'Catat operasional', exact: true }).count(), 0);
        await control.goto(base + '/owner/operations');
        assert.equal(new URL(control.url()).pathname, '/owner');
        await control.getByRole('status').filter({ hasText: 'Pencatatan operasional dan penyelesaian tugas hanya untuk Petugas.' }).waitFor();
        await control.goto(base + '/tasks');
        assert.equal(await control.getByLabel('Petugas', { exact: true }).locator('option').filter({ hasText: 'Owner Uji Browser' }).count(), 0);
        for (const page of stalePages) {
            await recovered(page, 'owner');
            assert.equal(await page.getByRole('heading', { name: 'Checklist tugas saya', exact: true }).count(), 0);
        }
        // Snapshot lama tetap ditolak walaupun klien memiliki CSRF sesi baru yang sah.
        const csrf = await control.locator('meta[name="csrf-token"]').getAttribute('content');
        for (const [index, saved] of snapshots.entries()) {
            const response = await context.request.post(saved.uri, {
                headers: { 'X-Livewire': 'true', Accept: 'application/json' },
                data: { _token: csrf, components: [{ snapshot: saved.snapshot, updates: {}, calls: [{ path: '', method: index === 0 ? 'save' : '$refresh', params: [] }] }] },
            });
            assert.equal(response.status(), 409);
            assert.deepEqual(await response.json(), { code: 'SESSION_CHANGED' });
            denied.push(response.status());
        }
        await stalePages[0].goto(base + '/operator/operations');
        await recovered(stalePages[0], 'owner');
    } finally { await context.close(); }

    const fallback = await browser.newContext();
    await fallback.addInitScript(() => { window.BroadcastChannel = undefined; });
    fallback.on('page', page => page.on('pageerror', error => errors.push(error.message)));
    try {
        const control = await fallback.newPage();
        await login(control, 'operator');
        const stale = await fallback.newPage();
        await stale.goto(base + '/operator/operations');
        const unsent = 'Tidak boleh terkirim saat sesi berubah ' + Date.now();
        const day = (await stale.getByLabel('Waktu pencatatan (WIB)', { exact: true }).inputValue()).split('T')[0];
        await stale.getByLabel('Jenis limbah', { exact: true }).fill(unsent);
        await stale.getByLabel('Berat (kg)', { exact: false }).fill('2');
        await logout(control);
        await login(control, 'owner');
        const expired = stale.waitForResponse(response => response.url().includes('/update'));
        await stale.getByRole('button', { name: 'Simpan catatan', exact: true }).click();
        assert([409, 419].includes((await expired).status()));
        await recovered(stale, 'owner');
        assert.equal(await stale.getByRole('link', { name: 'Catat operasional', exact: true }).count(), 0);

        await stale.goto(base + '/owner/profile');
        await logout(control);
        await login(control, 'operator');
        const csrf = await control.locator('meta[name="csrf-token"]').getAttribute('content');
        await stale.evaluate(csrf => {
            document.querySelector('meta[name="csrf-token"]').content = csrf;
            window.livewireScriptConfig.csrf = csrf;
        }, csrf);
        const conflict = stale.waitForResponse(response => response.url().includes('/update'));
        await stale.evaluate(() => { void window.Livewire.first().$refresh(); });
        assert.equal((await conflict).status(), 409);
        await recovered(stale, 'operator');

        // Exercise Laravel's token fallback, without changing production CSRF settings.
        await stale.route('**/update', async route => {
            const response = await route.fetch({ headers: { ...route.request().headers(), 'sec-fetch-site': 'none' } });
            await route.fulfill({ response });
        }, { times: 1 });
        await stale.evaluate(() => {
            document.querySelector('meta[name="csrf-token"]').content = 'expired-fixture-token';
            window.livewireScriptConfig.csrf = 'expired-fixture-token';
        });
        const csrfExpired = stale.waitForResponse(response => response.url().includes('/update'));
        await stale.evaluate(() => { void window.Livewire.first().$refresh(); });
        assert.equal((await csrfExpired).status(), 419);
        await recovered(stale, 'operator');
        await stale.setViewportSize({ width: 390, height: 844 });
        await stale.waitForFunction(() => document.querySelector('aside').inert && document.querySelector('aside').getBoundingClientRect().right <= 1);
        assert.equal(await stale.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        await stale.screenshot({ path: path.join(output, 'session-recovery-mobile.png'), fullPage: true });
        await stale.setViewportSize({ width: 1440, height: 960 });

        await stale.goto(base + '/operator/operations');
        await logout(control);
        await stale.evaluate(() => { void window.Livewire.first().$refresh(); });
        await recovered(stale, 'guest');
        const report = await ownerContext.request.get(base + '/reports.csv?from=' + day + '&until=' + day);
        assert.equal(report.status(), 200);
        assert.equal((await report.text()).includes(unsent), false, 'Pemulihan tidak boleh mengirim ulang isian lama');
        return { crossTabNotification: 'guest then Owner with notice', staleLivewire: denied, staleNavigation: 'recovered to active role', withoutBroadcastChannel: '419, 409, logout recovered', unsentData: 'not written' };
    } finally { await fallback.close(); }
}
(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    try {
        if (process.argv.includes('--session-only')) {
            const ownerContext = await browser.newContext();
            const owner = await ownerContext.newPage();
            await login(owner, 'owner');
            const roles = await roleIsolation(browser, ownerContext);
            assert.deepEqual(errors, []);
            const result = { result: 'passed', checkedAt: new Date().toISOString(), environment: 'MySQL testing, port 8001', roles, errors: errors.length };
            fs.writeFileSync(path.join(output, 'session-results.json'), JSON.stringify(result, null, 2));
            console.log(JSON.stringify(result));
            return;
        }
        const ownerContext = await browser.newContext();
        const owner = await ownerContext.newPage(); watch(owner);
        await login(owner, 'owner');
        await layout(owner, 'owner');
        await owner.setViewportSize({ width: 1440, height: 960 });
        await owner.evaluate(() => { window.chartUpdates = 0; window.addEventListener('charts-updated', () => window.chartUpdates++); });
        for (let index = 1; index <= 4; index++) {
            await owner.getByRole('button', { name: 'Muat ulang dashboard', exact: true }).click();
            await owner.waitForFunction(count => window.chartUpdates >= count, index);
            assert.equal(await owner.locator('canvas').count(), 3);
        }
        const month = await owner.getByLabel('Periode bulanan', { exact: true }).inputValue();
        const old = new Date(month + '-15T00:00:00Z'); old.setUTCMonth(old.getUTCMonth() - 1);
        await owner.getByLabel('Periode bulanan', { exact: true }).fill(old.toISOString().slice(0, 7));
        await owner.locator('[data-testid=main-kpis]').getByText('0,000', { exact: false }).first().waitFor();
        await owner.getByLabel('Periode bulanan', { exact: true }).fill(month);
        await owner.locator('[data-testid=main-kpis]').getByText('Rp 250.000', { exact: true }).waitFor();
        assert.equal(await owner.getByRole('link', { name: /Perangkat sensor/i }).count(), 0);
        for (const route of ['batches', 'tasks', 'operators', 'settings', 'owner/operations', 'owner/profile']) {
            await owner.setViewportSize({ width: 390, height: 844 });
            await owner.goto(base + '/' + route);
            assert.equal(await owner.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Overflow pada /' + route);
        }
        const operatorContext = await browser.newContext();
        const operator = await operatorContext.newPage(); watch(operator);
        await login(operator, 'operator');
        await layout(operator, 'operator');
        assert.equal(await operator.getByRole('link', { name: 'Operator', exact: true }).count(), 0);
        await operator.setViewportSize({ width: 1440, height: 960 });
        await operator.getByRole('link', { name: 'Catat operasional', exact: true }).click();
        await operator.waitForURL('**/operator/operations');
        await operator.locator('aside').getByText('Ruang kerja Operator', { exact: true }).waitFor();
        assert.equal(await operator.locator('aside a[href*="/owner"]').count(), 0);
        await operator.getByRole('link', { name: 'Tugas harian', exact: true }).click();
        await operator.getByRole('link', { name: 'Sampah masuk', exact: true }).click();
        await operator.waitForURL('**/operator/operations?kind=waste');
        await operator.getByLabel('Jenis limbah', { exact: true }).fill('Browser input validation');
        await operator.getByLabel('Berat (kg)', { exact: false }).fill('-2');
        await operator.getByRole('button', { name: 'Simpan catatan', exact: true }).click();
        await operator.getByRole('alert').waitFor();
        assert.equal(await operator.getByLabel('Jenis limbah', { exact: true }).inputValue(), 'Browser input validation');
        assert.equal(await operator.getByLabel('Berat (kg)', { exact: false }).inputValue(), '-2');
        await operator.getByLabel('Berat (kg)', { exact: false }).fill('20');
        const recordDay = (await operator.getByLabel('Waktu pencatatan (WIB)', { exact: true }).inputValue()).split('T')[0];
        await operator.getByRole('button', { name: 'Simpan catatan', exact: true }).dblclick();
        await saved(operator);
        await operator.goto(base + '/operator/operations?kind=feeding');
        await choose(operator, 'Batch', 'UI-ACTIVE');
        await choose(operator, 'Asal stok limbah', 'Browser input validation');
        await choose(operator, 'Tugas terkait', 'Pakan browser');
        await operator.getByLabel('Berat (kg)', { exact: false }).fill('5');
        await operator.getByRole('button', { name: 'Simpan catatan', exact: true }).click();
        await saved(operator);
        await operator.goto(base + '/operator');
        assert.equal(await operator.getByRole('heading', { name: 'Pakan browser', exact: true }).count(), 0);
        await operator.getByRole('button', { name: 'Selesaikan tugas', exact: true }).click();
        await operator.getByRole('status').filter({ hasText: 'Tugas selesai dicatat.' }).waitFor();
        await owner.goto(base + '/owner');
        await owner.locator('[data-testid=main-kpis]').getByText('0,105', { exact: false }).waitFor();
        const report = await ownerContext.request.get(base + '/reports.csv?from=' + recordDay + '&until=' + recordDay);
        assert.equal(report.status(), 200);
        assert.equal(((await report.text()).match(/Browser input validation/g) || []).length, 1, 'Klik ganda tidak boleh menggandakan limbah masuk');
        const finance = await financeWorkflow(owner, operatorContext);
        const taskForm = await taskFormWorkflow(owner);
        const roles = await roleIsolation(browser, ownerContext);
        await operator.getByRole('button', { name: 'Keluar', exact: true }).click();
        await operator.getByRole('dialog').getByRole('button', { name: 'Ya, keluar', exact: true }).click();
        await operator.waitForURL('**/login');
        assert.deepEqual(errors, [], 'Console / page errors');
        fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({ checkedAt: new Date().toISOString(), environment: 'MySQL testing, port 8001', results, manualCharts: ['biomass', 'feeding', 'harvest'], chartsRefreshes: 4, operatorInput: 'validation, retained fields, double-click save, feeding task, checklist, shared KPI', logout: 'passed', finance, taskForm, roles, errors }, null, 2));
        console.log(JSON.stringify({ result: 'passed', viewports: results.length, manualCharts: 3, chartsRefreshes: 4, finance, taskForm, roles, errors: errors.length, screenshots: output }));
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
