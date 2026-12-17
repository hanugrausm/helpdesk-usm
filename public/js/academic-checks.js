'use strict';
const panel = document.querySelector('[data-academic-checks]');
const button = panel.querySelector('button');
const results = panel.querySelector('ul');
const token = document.querySelector('meta[name="csrf-token"]').content;
const request = (url, options = {}) => fetch(url, {
    ...options,
    headers: {Accept: 'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':token},
    redirect: 'manual',
});
button.addEventListener('click', async () => {
    button.disabled = true;
    results.replaceChildren();
    const checks = [
        ['API demo tersedia', async () => {
            const response = await request(panel.dataset.endpoint);
            if (response.status !== 200) return false;
            const payload = await response.json();
            return Array.isArray(payload.data) && Number.isInteger(payload.meta.total);
        }],
        ['Filter status dan prioritas', async () => {
            const response = await request(panel.dataset.endpoint + '?status=open&priority=high');
            if (response.status !== 200) return false;
            const payload = await response.json();
            return payload.data.length > 0 && payload.data.every(row => row.status === 'open' && row.priority === 'high');
        }],
        ['Validasi API (HTTP 422)', async () => {
            const response = await request(panel.dataset.endpoint, {method:'POST', body: JSON.stringify({title:'abc', description:'', category_id:999999, priority:'invalid'})});
            if (response.status !== 422) return false;
            const payload = await response.json();
            return Boolean(payload.errors?.title && payload.errors?.category_id && payload.errors?.priority);
        }],
    ];
    if (panel.dataset.restricted === 'yes') checks.push(
        ['Akses API tiket asli ditolak (HTTP 403)', async () => (await request(panel.dataset.production)).status === 403],
        ['Akses pengaturan sistem ditolak (HTTP 403)', async () => (await request(panel.dataset.system)).status === 403],
    );
    for (const [label, check] of checks) {
        const row = document.createElement('li');
        row.textContent = label + ' · Memeriksa…';
        results.append(row);
        let passed = false;
        try { passed = await check(); } catch {}
        row.textContent = label + ' · ' + (passed ? 'LULUS' : 'GAGAL / tidak dapat diverifikasi');
        row.classList.add(passed ? 'check-pass' : 'check-fail');
    }
    button.disabled = false;
});
