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
    assert.equal((await operatorContext.request.get(base + '/finance')).status(), 403);
    return { sale: 'persisted', partialPayment: 'passed', paid: 'passed', expenses: 'passed', profit: '19001.00', export: 'passed', operatorDenied: true, viewports: [1440, 390] };
}
(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    try {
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
        for (const route of ['batches', 'tasks', 'operators', 'settings', 'operations', 'profile']) {
            await owner.setViewportSize({ width: 390, height: 844 });
            await owner.goto(base + '/' + route);
            assert.equal(await owner.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Overflow pada /' + route);
        }
        const operatorContext = await browser.newContext();
        const operator = await operatorContext.newPage(); watch(operator);
        await login(operator, 'operator');
        await layout(operator, 'operator');
        assert.equal(await operator.getByRole('link', { name: 'Operator', exact: true }).count(), 0);
        await operator.getByRole('link', { name: 'Sampah masuk', exact: true }).click();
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
        await operator.goto(base + '/operations?kind=feeding');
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
        await operator.getByRole('button', { name: 'Keluar', exact: true }).click();
        await operator.getByRole('dialog').getByRole('button', { name: 'Ya, keluar', exact: true }).click();
        await operator.waitForURL('**/login');
        assert.deepEqual(errors, [], 'Console / page errors');
        fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({ checkedAt: new Date().toISOString(), environment: 'MySQL testing, port 8001', results, manualCharts: ['biomass', 'feeding', 'harvest'], chartsRefreshes: 4, operatorInput: 'validation, retained fields, double-click save, feeding task, checklist, shared KPI', logout: 'passed', errors }, null, 2));
        console.log(JSON.stringify({ result: 'passed', viewports: results.length, manualCharts: 3, chartsRefreshes: 4, finance, errors: errors.length, screenshots: output }));
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
