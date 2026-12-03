{{-- Dipakai di dalam komponen Alpine slotPicker --}}
<div class="mt-2">
    <div x-show="loading" class="grid grid-cols-3 gap-2" aria-hidden="true">
        @foreach (range(1, 6) as $i)<div class="h-11 animate-pulse rounded-lg bg-slate-100"></div>@endforeach
    </div>
    <p x-cloak x-show="!loading && !slots.length && !error" class="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">Tidak ada jadwal pada tanggal ini.</p>
    <div x-cloak x-show="!loading" class="grid grid-cols-3 gap-2">
        <template x-for="s in slots" :key="s.time">
            <button type="button" class="slot" x-bind:class="cls(s)" x-on:click="toggle(s)" x-bind:disabled="s.status !== 'available'" x-bind:aria-pressed="selected.includes(s.time)">
                <span class="block" x-text="s.label"></span>
                <span class="block font-normal opacity-80" x-text="s.status === 'available' || selected.includes(s.time) ? fmt(s.price) : (s.status === 'booked' ? 'Terisi' : (s.status === 'blocked' ? 'Ditutup' : 'Lewat'))"></span>
            </button>
        </template>
    </div>
    <p x-cloak x-show="error" x-text="error" class="mt-2 text-xs text-red-600" role="alert"></p>
    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-ink/60">
        <span class="flex items-center gap-1.5"><i class="h-3.5 w-5 rounded border border-line bg-white"></i>Tersedia</span>
        <span class="flex items-center gap-1.5"><i class="h-3.5 w-5 rounded bg-court"></i>Dipilih</span>
        <span class="flex items-center gap-1.5"><i class="h-3.5 w-5 rounded bg-slate-200"></i>Terisi</span>
        <span class="flex items-center gap-1.5"><i class="h-3.5 w-5 rounded bg-amber-100"></i>Ditutup</span>
    </div>
</div>
