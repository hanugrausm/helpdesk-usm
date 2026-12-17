import { TicketPresenter } from './ticket-presenter.js';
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
