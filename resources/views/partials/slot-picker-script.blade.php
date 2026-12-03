<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('slotPicker', (cfg) => ({
        courts: cfg.courts || [],
        courtId: cfg.courtId || (cfg.courts && cfg.courts[0] ? cfg.courts[0].id : null),
        date: cfg.date,
        minDate: cfg.minDate,
        maxDate: cfg.maxDate,
        slots: [],
        selected: [],
        loading: false,
        error: '',
        fixedHours: cfg.fixedHours || 0,
        maxHours: cfg.maxHours || 4,
        dpPercent: cfg.dpPercent || 30,
        preselect: cfg.preselect || null,
        option: cfg.option || 'full',
        voucher: cfg.voucher || '',
        voucherMsg: '',
        voucherOk: false,
        discount: 0,
        checking: false,

        fmt(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); },

        async init() {
            await this.load();
            if (this.preselect) {
                const wanted = this.slots.find(s => s.time === this.preselect);
                if (wanted) this.toggle(wanted);
            }
            this.$watch('courtId', () => this.reset());
            this.$watch('date', () => this.reset());
        },
        async reset() {
            this.selected = [];
            this.discount = 0;
            this.voucherMsg = '';
            this.voucherOk = false;
            await this.load();
        },
        async load() {
            if (!this.courtId || !this.date) return;
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch(cfg.slotsUrl.replace('__ID__', this.courtId) + '?date=' + this.date + (cfg.exclude ? '&exclude=' + cfg.exclude : ''), { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('bad response');
                this.slots = (await res.json()).slots;
            } catch (e) {
                this.error = 'Gagal memuat jadwal. Coba muat ulang halaman.';
                this.slots = [];
            }
            this.loading = false;
        },
        idx(time) { return this.slots.findIndex(s => s.time === time); },
        contiguous(times) {
            const ix = times.map(t => this.idx(t)).sort((a, b) => a - b);
            return ix.every((v, i) => i === 0 || v === ix[i - 1] + 1);
        },
        cls(slot) {
            if (this.selected.includes(slot.time)) return 'border-court bg-court text-white shadow-sm';
            return {
                available: 'border-line bg-white text-ink hover:border-court hover:bg-turf-50',
                booked: 'cursor-not-allowed border-transparent bg-slate-100 text-slate-400 line-through',
                blocked: 'cursor-not-allowed border-transparent bg-amber-50 text-amber-700',
                past: 'cursor-not-allowed border-transparent bg-slate-50 text-slate-300',
            }[slot.status];
        },
        toggle(slot) {
            if (slot.status !== 'available') return;
            this.error = '';

            if (this.fixedHours) {
                const start = this.idx(slot.time);
                const run = this.slots.slice(start, start + this.fixedHours);
                if (run.length < this.fixedHours || run.some(s => s.status !== 'available')) {
                    this.selected = [];
                    this.error = 'Durasi ' + this.fixedHours + ' jam dari jam ini tidak tersedia.';
                    return;
                }
                this.selected = run.map(s => s.time);
                return;
            }

            let next;
            if (this.selected.includes(slot.time)) {
                next = this.selected.filter(t => t < slot.time);
            } else {
                next = [...this.selected, slot.time];
                if (!this.contiguous(next)) next = [slot.time];
            }
            if (next.length > this.maxHours) {
                this.error = 'Maksimal ' + this.maxHours + ' jam per booking.';
                return;
            }
            this.selected = next.sort();
            this.discount = 0;
            this.voucherMsg = '';
            this.voucherOk = false;
        },
        get chosen() { return this.slots.filter(s => this.selected.includes(s.time)); },
        get subtotal() { return this.chosen.reduce((a, s) => a + s.price, 0); },
        get total() { return Math.max(0, this.subtotal - this.discount); },
        get dueNow() { return this.option === 'dp' ? Math.ceil(this.total * this.dpPercent / 100) : this.total; },
        get range() {
            if (!this.chosen.length) return '';
            const first = this.chosen[0].label.split(' – ')[0];
            const last = this.chosen[this.chosen.length - 1].label.split(' – ')[1];
            return first + ' – ' + last;
        },
        async checkVoucher() {
            if (!this.voucher || !this.subtotal) { this.voucherMsg = 'Pilih jam terlebih dahulu.'; this.voucherOk = false; return; }
            this.checking = true;
            try {
                const res = await fetch(cfg.voucherUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ code: this.voucher, subtotal: this.subtotal }),
                });
                const json = await res.json();
                this.voucherOk = res.ok && json.valid;
                this.discount = this.voucherOk ? json.discount : 0;
                this.voucherMsg = json.message || 'Voucher tidak valid.';
            } catch (e) {
                this.voucherOk = false;
                this.voucherMsg = 'Gagal memeriksa voucher.';
            }
            this.checking = false;
        },
    }));
});
</script>
