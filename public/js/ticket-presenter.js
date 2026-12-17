export class TicketPresenter {
    constructor(model, view, repository) {
        this.model = model;
        this.view = view;
        this.repository = repository;
        this.page = 1;
        this.filters = {};
        this.sequence = 0;
        view.on('filter', (filters) => {
            this.filters = { ...filters };
            return this.load(1);
        });
        view.on('page', (delta) => this.load(this.page + delta));
    }
    // Filter presentasi AND di Presenter; API tetap memfilter seluruh database
    // dan menegakkan pembatasan hak akses di server sebelum pagination.
    render() {
        const { status, priority } = this.filters;
        const rows = this.model.toJSON().filter((row) =>
            (!status || row.status === status) &&
            (!priority || row.priority === priority),
        );
        this.view.renderItems(rows);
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
            this.render();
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
