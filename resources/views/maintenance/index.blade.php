<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Operasional</p>
            <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#7d8982]">Pantau perbaikan dan perawatan aset IT.</p>
        </div>

        <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-[#edf0ed] p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold">Daftar Maintenance</h2>
                    <form method="GET" action="{{ route('schedule-preventive.index') }}" class="mt-3 flex items-center gap-2">
                        <select name="per_page" onchange="this.form.submit()" class="rounded-lg border border-[#dfe7e1] bg-white px-3 py-2 text-sm text-[#34463e] focus:border-[#168c85] focus:ring-[#168c85]">
                            <option value="10" @selected(request('per_page', 10) == 10)>10</option>
                            <option value="25" @selected(request('per_page') == 25)>25</option>
                            <option value="50" @selected(request('per_page') == 50)>50</option>
                            <option value="100" @selected(request('per_page') == 100)>100</option>
                        </select>
                        <span class="text-sm text-[#67756e]">data per halaman</span>
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    </form>
                </div>
                <form method="GET" action="{{ route('schedule-preventive.index') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                    <div class="flex items-center gap-2 rounded-lg border border-[#e1e7e2] px-3 py-2 text-sm text-[#67756e]"><span>⌕</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Cari maintenance..." class="w-full border-0 bg-transparent p-0 text-sm outline-none placeholder:text-[#a0aaa5] focus:ring-0 sm:w-52"></div>
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                    <button type="submit" class="rounded-lg bg-[#183a34] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#102c27]">Cari</button>
                </form>
            </div>

            <form method="GET" action="{{ route('schedule-preventive.index') }}" class="border-b border-[#edf0ed] px-5 pb-5">
                <label for="category_id" class="mb-2 block text-xs font-semibold text-[#67756e]">Filter Kategori Aset</label>
                <select id="category_id" name="category_id" onchange="this.form.submit()" class="w-full rounded-lg border border-[#dfe7e1] bg-white px-3 py-2.5 text-sm text-[#34463e] focus:border-[#168c85] focus:ring-[#168c85] sm:max-w-xs">
                    <option value="">Semua Kategori Aset</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->code }} - {{ $category->name }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf0ed]">
                    <thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori Aset</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Device</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Model</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Rencana Pengecekan</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Input Tanggal</th></tr></thead>
                    <tbody class="divide-y divide-[#f0f2ef] bg-white">
                        @forelse ($items as $index => $item)
                            <tr class="transition hover:bg-[#fbfcfb]"><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $items->firstItem() + $index }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->asset_category ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->device_name ?: '-' }}</td><td class="max-w-xs px-5 py-4 text-sm text-[#67756e]">{{ $item->model ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->preventive_check_date ? \Carbon\Carbon::parse($item->preventive_check_date)->format('d/m/Y') : '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm"><div class="flex items-center gap-2"><form method="POST" action="{{ route('schedule-preventive.update', $item->id) }}" class="flex items-center gap-2">@csrf @method('PATCH')<input type="date" name="preventive_check_date" value="{{ $item->preventive_check_date }}" class="rounded-lg border border-[#d9e4dd] px-2 py-1.5 text-xs outline-none focus:border-[#183a34]"><input type="hidden" name="search" value="{{ request('search') }}"><input type="hidden" name="category_id" value="{{ request('category_id') }}"><input type="hidden" name="per_page" value="{{ request('per_page', 10) }}"><button type="submit" class="rounded-lg bg-[#168c85] px-2.5 py-1.5 text-xs font-semibold text-white">Simpan</button><button type="submit" name="clear_date" value="1" class="rounded-lg border border-[#b34d38] px-2.5 py-1.5 text-xs font-semibold text-[#b34d38]">Hapus Tanggal</button></form>@if ($item->preventive_check_date && ! $item->checksheet_processed_at)<form method="POST" action="{{ route('schedule-preventive.process', $item->id) }}">@csrf<input type="hidden" name="search" value="{{ request('search') }}"><input type="hidden" name="category_id" value="{{ request('category_id') }}"><input type="hidden" name="per_page" value="{{ request('per_page', 10) }}"><button type="submit" class="rounded-lg bg-[#183a34] px-2.5 py-1.5 text-xs font-semibold text-white">Proses ke Checksheet</button></form>@elseif ($item->checksheet_processed_at)<span class="text-xs font-semibold text-[#168c85]">Sudah diproses</span>@endif</div></td></tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-16 text-center text-sm text-[#8a9790]">Belum ada data maintenance.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end border-t border-[#edf0ed] p-5 text-sm">{{ $items->links() }}</div>
        </div>
    </div>
</x-layouts.app>
