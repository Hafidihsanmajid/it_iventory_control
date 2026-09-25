<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Operasional</p>
            <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#7d8982]">Form pemeriksaan kondisi aset IT.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <table class="min-w-full divide-y divide-[#edf0ed]">
                <thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori Aset</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Device</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Model</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Rencana Pengecekan</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal Pengecekan</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kondisi</th></tr></thead>
                <tbody class="divide-y divide-[#f0f2ef] bg-white">
                    @forelse ($items as $index => $item)
                        <tr class="hover:bg-[#fbfcfb]"><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $index + 1 }}</td><td class="px-5 py-4 text-sm font-semibold">{{ $item->asset_category ?: '-' }}</td><td class="px-5 py-4 text-sm font-semibold">{{ $item->device_name ?: '-' }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $item->model ?: '-' }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: '-' }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ \Carbon\Carbon::parse($item->preventive_check_date)->format('d/m/Y') }}</td><td class="px-5 py-4 text-sm"><form method="POST" action="{{ route('checksheet.date.update', $item->id) }}">@csrf @method('PATCH')<input type="date" name="actual_check_date" value="{{ $item->actual_check_date }}" onchange="this.form.submit()" required class="rounded-lg border border-[#d9e4dd] px-2 py-1.5 text-xs outline-none focus:border-[#183a34]"></form></td><td class="px-5 py-4 text-sm"><form method="POST" action="{{ route('checksheet.condition.update', $item->id) }}" class="flex items-center gap-2">@csrf @method('PATCH')<select name="condition" onchange="this.nextElementSibling.textContent = this.options[this.selectedIndex].text; this.form.submit()" class="rounded-lg border border-[#d9e4dd] bg-white px-2 py-1.5 text-xs text-[#34463e] outline-none focus:border-[#183a34]"><option value="good" @selected($item->condition === 'good')>Bagus</option><option value="normal" @selected($item->condition === 'normal')>Normal</option><option value="damaged" @selected($item->condition === 'damaged')>Rusak</option></select><span class="rounded-full bg-[#eef6f2] px-2.5 py-1 text-xs font-semibold text-[#183a34]">{{ match ($item->condition) { 'good' => 'Bagus', 'normal' => 'Normal', 'damaged' => 'Rusak', default => '-' } }}</span></form></td></tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-16 text-center text-sm text-[#8a9790]">Belum ada data checksheet yang diproses.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
