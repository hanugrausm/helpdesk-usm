'use strict';
const TicketModel = Backbone.Model.extend({});
const TicketCollection = Backbone.Collection.extend({ model: TicketModel });
const TicketView = Backbone.View.extend({
    el: '#mvp',
    events: {
        'submit form': 'search',
        'change select': 'search',
        'click .prev': 'previous',
        'click .next': 'next',
        'click .reload': 'reload',
    },
    search(e) {
        e.preventDefault();
        this.trigger(
            'filter',
            Object.fromEntries(new FormData(this.$('form')[0])),
        );
    },
    next() {
        this.trigger('page', 1);
    },
    previous() {
        this.trigger('page', -1);
    },
    reload() {
        this.trigger('page', 0);
    },
    state(message, meta) {
        this.$('.message').text(message);
        this.$('.prev').prop('disabled', !meta || meta.current_page <= 1);
        this.$('.next').prop(
            'disabled',
            !meta || meta.current_page >= meta.last_page,
        );
    },
    renderItems(rows) {
        const list = this.$('.items').empty();
        if (!rows.length)
            list.append($('<li class="empty">').text('Tidak ada hasil.'));
        for (const row of rows) {
            const a = $('<a class="ticket-title">')
                .attr('href', row.url)
                .text(row.title);
            const detail = $('<div>').append(
                a,
                $('<small>').text(row.number + ' · ' + row.category),
            );
            const badge = $('<span class="badge">')
                .addClass(row.status)
                .text(row.status_label);
            list.append(
                $('<li>').append(
                    detail,
                    $('<span class="prio">')
                        .addClass(row.priority)
                        .text(row.priority_label),
                    badge,
                ),
            );
        }
    },
});
class TicketPresenter {
    constructor(model, view, repository) {
        this.model = model;
        this.view = view;
        this.repository = repository;
        this.page = 1;
        this.filters = {};
        this.sequence = 0;
        view.on('filter', (filters) => {
            this.filters = filters;
            this.load(1);
        });
        view.on('page', (delta) => this.load(this.page + delta));
    }
    async load(page = 1) {
        const id = ++this.sequence;
        this.view.state('Memuat…');
        try {
            const { data, meta } = await this.repository.list({
                ...this.filters,
                page,
            });
            if (id !== this.sequence) return;
            this.page = meta.current_page;
            this.model.reset(data);
            this.view.renderItems(this.model.toJSON());
            this.view.state(
                meta.total +
                    ' tiket · Halaman ' +
                    this.page +
                    ' / ' +
                    meta.last_page,
                meta,
            );
        } catch (error) {
            if (id !== this.sequence) return;
            this.model.reset([]);
            this.view.renderItems([]);
            this.view.state(error.message);
        }
    }
}
const repository = {
    async list(params) {
        const url =
            document.querySelector('#mvp').dataset.endpoint +
            '?' +
            new URLSearchParams(params);
        const res = await fetch(url, {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok)
            throw new Error(
                res.status === 401
                    ? 'Sesi berakhir. Silakan masuk kembali.'
                    : 'Gagal memuat tiket. Muat ulang untuk mencoba lagi.',
            );
        return res.json();
    },
};
window.TicketPresenter = TicketPresenter;
window.TicketCollection = TicketCollection;
new TicketPresenter(
    new TicketCollection(),
    new TicketView(),
    repository,
).load();
