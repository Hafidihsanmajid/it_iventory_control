<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Operasional</p>
            <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#7d8982]">Form pemeriksaan kondisi aset IT.</p>
        </div>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-[#f1c7bb] bg-[#fff4f0] px-4 py-3 text-sm text-[#b34d38]">{{ $errors->first() }}</div>
        @endif

        <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-[#edf0ed] p-5 sm:flex-row sm:items-center sm:justify-between">
                <form method="GET" action="{{ route('checksheet.index') }}" class="flex flex-wrap items-center gap-3">
                    <label for="category_id" class="text-xs font-semibold text-[#67756e]">Filter Kategori Aset:</label>
                    <select id="category_id" name="category_id" onchange="this.form.submit()" class="rounded-lg border border-[#dfe7e1] bg-white px-3 py-2 text-xs text-[#34463e] outline-none focus:border-[#168c85] sm:w-60">
                        <option value="">Semua Kategori Aset</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @if (request('category_id'))
                        <a href="{{ route('checksheet.index') }}" class="text-xs font-medium text-[#b34d38] hover:underline">Reset Filter</a>
                    @endif
                </form>

                <div>
                    <a href="{{ route('checksheet.export', request()->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-3.5 py-2 text-xs font-semibold text-[#183a34] shadow-sm transition hover:bg-[#f5f8f6]">
                        <span aria-hidden="true" class="grid size-4 place-items-center rounded-sm bg-[#217346] text-[9px] font-bold leading-none text-white">X</span>Cetak Excel
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf0ed]">
                    <thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori Aset</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Device</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Model</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Rencana Pengecekan</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal Pengecekan</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kondisi</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Catatan</th></tr></thead>
                    <tbody class="divide-y divide-[#f0f2ef] bg-white">
                        @forelse ($items as $index => $item)
                            <tr class="hover:bg-[#fbfcfb]">
                                <td class="px-5 py-4 text-sm text-[#8a9790]">{{ $index + 1 }}</td>
                                <td class="px-5 py-4 text-sm font-semibold">{{ $item->asset_category ?: '-' }}</td>
                                <td class="px-5 py-4 text-sm font-semibold">{{ $item->device_name ?: '-' }}</td>
                                <td class="px-5 py-4 text-sm text-[#67756e]">{{ $item->model ?: '-' }}</td>
                                <td class="px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: '-' }}</td>
                                <td class="px-5 py-4 text-sm text-[#67756e]">{{ \Carbon\Carbon::parse($item->preventive_check_date)->format('d/m/Y') }}</td>
                                <td class="px-5 py-4 text-sm">
                                    <form method="POST" action="{{ route('checksheet.date.update', $item->id) }}">
                                        @csrf @method('PATCH')
                                        <input type="date" name="actual_check_date" value="{{ $item->actual_check_date }}" onchange="this.form.submit()" required class="rounded-lg border border-[#d9e4dd] px-2 py-1.5 text-xs outline-none focus:border-[#183a34]">
                                    </form>
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <form method="POST" action="{{ route('checksheet.condition.update', $item->id) }}" class="flex items-center gap-2">
                                        @csrf @method('PATCH')
                                        <select name="condition" onchange="this.nextElementSibling.textContent = this.options[this.selectedIndex].text; this.form.submit()" class="rounded-lg border border-[#d9e4dd] bg-white px-2 py-1.5 text-xs text-[#34463e] outline-none focus:border-[#183a34]">
                                            <option value="good" @selected($item->condition === 'good')>Bagus</option>
                                            <option value="normal" @selected($item->condition === 'normal')>Normal</option>
                                            <option value="damaged" @selected($item->condition === 'damaged')>Rusak</option>
                                        </select>
                                        <span class="rounded-full bg-[#eef6f2] px-2.5 py-1 text-xs font-semibold text-[#183a34]">{{ match ($item->condition) { 'good' => 'Bagus', 'normal' => 'Normal', 'damaged' => 'Rusak', default => '-' } }}</span>
                                    </form>
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <form method="POST" action="{{ route('checksheet.notes.update', $item->id) }}" class="flex items-center gap-1.5">
                                        @csrf @method('PATCH')
                                        <input type="text" name="checksheet_notes" value="{{ $item->checksheet_notes }}" placeholder="Tulis catatan..." class="w-48 rounded-lg border border-[#d9e4dd] px-2.5 py-1.5 text-xs outline-none focus:border-[#183a34]">
                                        <button type="submit" class="rounded-lg bg-[#183a34] px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#102c27]">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-16 text-center text-sm text-[#8a9790]">Belum ada data checksheet yang diproses.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
