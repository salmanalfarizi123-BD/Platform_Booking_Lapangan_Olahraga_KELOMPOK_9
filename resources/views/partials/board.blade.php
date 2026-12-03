{{-- Papan jadwal: data sungguhan dari AvailabilityService. $board = [date, hours, rows] --}}
<div class="rounded-2xl border-2 border-ink bg-white">
    <div class="flex flex-wrap items-end justify-between gap-3 border-b-2 border-ink px-5 py-4">
        <div>
            <h2 class="text-xl sm:text-2xl">{{ $board['date']->isToday() ? 'Jadwal hari ini' : 'Jadwal besok' }}</h2>
            <p class="mt-1 text-sm text-ink/60">{{ $board['date']->translatedFormat('l, d F Y') }}. Ketuk jam kosong untuk langsung memilihnya.</p>
        </div>
        <div class="flex items-center gap-4 text-xs font-semibold text-ink/70">
            <span class="flex items-center gap-1.5"><i class="h-3.5 w-5 rounded border-2 border-court bg-white"></i>Kosong</span>
            <span class="flex items-center gap-1.5"><i class="cell-booked h-3.5 w-5 rounded"></i>Terisi</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <div class="min-w-[44rem] px-5 py-4">
            <div class="flex items-center gap-2 pb-2">
                <div class="w-44 shrink-0 lg:w-56"></div>
                <div class="flex flex-1 gap-1.5">
                    @foreach ($board['hours'] as $h)
                        <span class="min-w-[4.25rem] flex-1 text-center text-xs font-bold text-ink/60">{{ str_replace(':', '.', $h) }}</span>
                    @endforeach
                </div>
            </div>

            @forelse ($board['rows'] as $r => $row)
                <div class="flex items-center gap-2 border-t border-line py-2">
                    <a href="{{ route('venues.show', $row['venue']) }}" class="w-44 shrink-0 leading-tight hover:text-court lg:w-56">
                        <span class="block truncate text-sm font-bold">{{ $row['venue']->name }}</span>
                        <span class="block truncate text-xs text-ink/60">{{ $row['court']->name }}, {{ $row['court']->sport->label() }}</span>
                    </a>
                    <div class="flex flex-1 gap-1.5">
                        @foreach ($board['hours'] as $c => $h)
                            @php($cell = $row['cells'][$h] ?? null)
                            @php($i = $r * 8 + $c)
                            @if ($cell && $cell['status'] === 'available')
                                <a href="{{ route('venues.show', ['venue' => $row['venue'], 'court' => $row['court']->id, 'date' => $board['date']->format('Y-m-d'), 'start' => $h]) }}"
                                   class="cell cell-free board-cell" style="--i: {{ $i }}" title="Pesan {{ str_replace(':', '.', $h) }} di {{ $row['court']->name }}">{{ round($cell['price'] / 1000) }}rb</a>
                            @elseif ($cell && in_array($cell['status'], ['booked', 'blocked'], true))
                                <span class="cell cell-booked board-cell" style="--i: {{ $i }}" title="Terisi">&nbsp;</span>
                            @else
                                <span class="cell cell-off board-cell" style="--i: {{ $i }}">–</span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="border-t border-line py-10 text-center text-sm text-ink/60">Belum ada lapangan aktif. Jalankan <code>php artisan migrate:fresh --seed</code> untuk data contoh.</p>
            @endforelse
        </div>
    </div>
</div>
