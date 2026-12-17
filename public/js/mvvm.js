'use strict';
const url = document.querySelector('#vue-app').dataset.endpoint;
const blank = () => ({
    title: '',
    description: '',
    category_id: '',
    priority: 'medium',
});
const first = () => ({ total: 0, current_page: 1, last_page: 1 });
Vue.createApp({
    data() {
        return {
            tickets: [],
            meta: first(),
            q: '',
            status: '',
            priority: '',
            form: blank(),
            busy: false,
            message: '',
            error: '',
            seq: 0,
            timer: null,
            saving: false,
        };
    },
    computed: {
        highPriorityCount() {
            return this.tickets.filter((ticket) => ticket.priority === 'high').length;
        },
        titleLength() {
            return this.form.title.length;
        },
        canSave() {
            return (
                this.form.title.trim().length >= 5 && this.titleLength <= 120 &&
                this.form.description.trim().length >= 10 && this.form.description.length <= 2000 &&
                !!this.form.category_id
            );
        },
        summary() {
            return (
                this.meta.total +
                ' tiket · Halaman ' +
                this.meta.current_page +
                ' / ' +
                this.meta.last_page
            );
        },
        filters() {
            return { q: this.q, status: this.status, priority: this.priority };
        },
    },
    watch: {
        filters() {
            clearTimeout(this.timer);
            if (!this.saving) this.timer = setTimeout(() => this.load(1), 300);
        },
    },
    methods: {
        async load(page = 1, saved = '') {
            clearTimeout(this.timer);
            const id = ++this.seq;
            this.busy = true;
            this.message = saved;
            try {
                const res = await fetch(
                    url + '?' + new URLSearchParams({ ...this.filters, page }),
                    { headers: { Accept: 'application/json' } },
                );
                if (!res.ok)
                    throw new Error(
                        res.status === 401
                            ? 'Sesi berakhir. Silakan masuk kembali.'
                            : 'Daftar gagal dimuat. Silakan muat ulang.',
                    );
                const payload = await res.json();
                if (id !== this.seq) return;
                this.tickets = payload.data;
                this.meta = payload.meta;
            } catch (e) {
                if (id !== this.seq) return;
                this.message = saved + ' ' + e.message;
                this.tickets = [];
                this.meta = first();
            } finally {
                if (id === this.seq) this.busy = false;
            }
        },
        async save() {
            if (!this.canSave || this.busy) return;
            clearTimeout(this.timer);
            this.saving = this.busy = true;
            this.error = '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]',
                        ).content,
                    },
                    body: JSON.stringify(this.form),
                });
                if (res.status === 422) {
                    this.error = Object.values((await res.json()).errors)
                        .flat()
                        .join(' ');
                    return;
                }
                if (!res.ok)
                    throw new Error('Penyimpanan gagal. Periksa sesi Anda.');
                this.form = blank();
                this.q = this.status = this.priority = '';
                await this.$nextTick();
                await this.load(1, 'Tiket berhasil dikirim.');
                window.scrollTo(0, 0);
            } catch (e) {
                this.error = e.message;
            } finally {
                this.busy = this.saving = false;
            }
        },
    },
    mounted() {
        this.load();
    },
}).mount('#vue-app');
