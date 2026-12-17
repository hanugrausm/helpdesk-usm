import test from 'node:test';
import assert from 'node:assert/strict';
import { TicketPresenter } from '../../public/js/ticket-presenter.js';

const sample = [
    { id: 1, status: 'open', priority: 'high' },
    { id: 2, status: 'open', priority: 'low' },
    { id: 3, status: 'resolved', priority: 'high' },
];

function fixture(list = async () => ({
    data: sample, meta: { total: 3, current_page: 1, last_page: 1 },
})) {
    // Fake Model/View/Repository: no DOM, jQuery, Backbone or real HTTP required.
    const model = {
        rows: [],
        reset(rows) { this.rows = rows; },
        toJSON() { return this.rows; },
    };
    const view = {
        events: {}, rows: [], messages: [],
        on(event, callback) { this.events[event] = callback; },
        emit(event, value) { return this.events[event](value); },
        renderItems(rows) { this.rows = rows; },
        state(message, meta) { this.messages.push(message); this.meta = meta; },
    };
    const calls = [];
    const repository = { list(params) { calls.push(params); return list(params); } };
    return { presenter: new TicketPresenter(model, view, repository), view, model, calls };
}

test('filter status AND prioritas: tepat satu hasil dan query dikirim ke API', async () => {
    const { view, calls } = fixture();
    await view.emit('filter', { status: 'open', priority: 'high', q: 'Wi-Fi' });
    assert.deepEqual(view.rows.map((t) => t.id), [1]);
    assert.deepEqual(calls[0], { status: 'open', priority: 'high', q: 'Wi-Fi', page: 1 });
});

test('kombinasi filter tidak cocok: hasil kosong', async () => {
    const { view } = fixture();
    await view.emit('filter', { status: 'resolved', priority: 'low' });
    assert.deepEqual(view.rows, []);
});

test('kegagalan repository membersihkan data lama dan memberikan pesan error', async () => {
    let broken = false;
    const { presenter, view, model } = fixture(async () => {
        if (broken) throw new Error('Gagal memuat tiket');
        return { data: sample, meta: { total: 3, current_page: 1, last_page: 1 } };
    });
    await presenter.load();
    assert.equal(view.rows.length, 3);
    broken = true;
    await presenter.load();
    assert.deepEqual(model.toJSON(), []);
    assert.deepEqual(view.rows, []);
    assert.equal(view.messages.at(-1), 'Gagal memuat tiket');
});

test('pagination mempertahankan filter dan menampilkan metadata server', async () => {
    const { view, calls } = fixture(async (params) => ({
        data: [], meta: { total: 14, current_page: params.page, last_page: 2 },
    }));
    await view.emit('filter', { status: 'open', priority: 'high' });
    await view.emit('page', 1);
    assert.deepEqual(calls.at(-1), { status: 'open', priority: 'high', page: 2 });
    assert.equal(view.meta.current_page, 2);
});

test('respons lama yang terlambat tidak menimpa hasil request terbaru', async () => {
    const pending = [];
    const { presenter, view } = fixture(() => new Promise((resolve) => pending.push(resolve)));
    const oldRequest = presenter.load(1);
    const currentRequest = presenter.load(2);
    pending[1]({ data: [sample[1]], meta: { total: 2, current_page: 2, last_page: 2 } });
    await currentRequest;
    pending[0]({ data: [sample[0]], meta: { total: 2, current_page: 1, last_page: 2 } });
    await oldRequest;
    assert.deepEqual(view.rows.map((t) => t.id), [2]);
    assert.equal(view.meta.current_page, 2);
});
