<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        {{-- Header Section --}}
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Scrapt Device</p>
                <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
                <p class="mt-2 text-sm text-[#7d8982]">{{ $description }}</p>
            </div>
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('scrapt.history.export', request()->all()) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-4 py-2.5 text-sm font-semibold text-[#168c85] shadow-sm transition hover:bg-[#f0faf9] hover:text-[#0f716c]"
                >
                    <span aria-hidden="true" class="grid size-5 place-items-center rounded bg-[#217346] text-[10px] font-bold leading-none text-white">X</span>
                    Cetak Excel
                </a>
                <a
                    href="{{ route('scrapt.index') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-4 py-2.5 text-sm font-semibold text-[#183a34] shadow-sm transition hover:bg-[#f0f4f1]"
                >
                    &larr; Data Aset Scrapt
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">
                {{ session('success') }}
            </div>
        @endif

        {{-- Metric Summary Cards --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-[#cce8d4] bg-[#f8fcf9] p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-[#287642]">Total Aset Ter-scrap</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#287642]">{{ $totalScrapped }} unit</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#effaf1] text-lg font-bold text-[#287642]">
                        &#10003;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Aset yang sudah laku terjual / afkir</p>
            </div>

            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-[#7d8982]">Total Nilai Penjualan</p>
                        <p class="mt-1 font-display text-xl font-bold text-[#183a34]">Rp {{ number_format($totalScrapPrice, 0, ',', '.') }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#eef6f2] text-lg font-bold text-[#183a34]">
                        Rp
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Akumulasi dana hasil penjualan</p>
            </div>

            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-[#7d8982]">Rata-rata Nilai per Aset</p>
                        <p class="mt-1 font-display text-xl font-bold text-[#183a34]">Rp {{ number_format($avgScrapPrice, 0, ',', '.') }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#eef6f2] text-lg font-bold text-[#183a34]">
                        &#8776;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Rata-rata harga per unit terjual</p>
            </div>

            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-[#7d8982]">Pembeli / Pengepul</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#183a34]">{{ $uniqueBuyers }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#eef6f2] text-lg font-bold text-[#183a34]">
                        &#9783;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Pihak pembeli/pengepul terdaftar</p>
            </div>
        </div>

        {{-- Filter & Search Form --}}
        <div class="mb-6 rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('scrapt.history') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Cari Riwayat</label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-sm text-[#a0aaa5]">⌕</span>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nomor aset, nama device, pembeli, catatan..."
                            class="block w-full rounded-lg border border-[#d9e4dd] py-2.5 pl-9 pr-3 text-sm outline-none placeholder:text-[#a0aaa5] focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                        >
                    </div>
                </div>

                <div class="w-full lg:w-48">
                    <label for="category_id" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kategori Aset</label>
                    <select
                        id="category_id"
                        name="category_id"
                        class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <label for="start_date" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Dari Tanggal</label>
                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="{{ $startDate }}"
                        class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2 text-sm outline-none focus:border-[#183a34]"
                    >
                </div>

                <div class="w-full sm:w-40">
                    <label for="end_date" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Sampai Tanggal</label>
                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="{{ $endDate }}"
                        class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2 text-sm outline-none focus:border-[#183a34]"
                    >
                </div>

                <div class="w-full sm:w-32">
                    <label for="per_page" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Per Halaman</label>
                    <select
                        id="per_page"
                        name="per_page"
                        class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                    >
                        <option value="10" @selected($perPage == 10)>10 data</option>
                        <option value="25" @selected($perPage == 25)>25 data</option>
                        <option value="50" @selected($perPage == 50)>50 data</option>
                        <option value="100" @selected($perPage == 100)>100 data</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-[#183a34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#102c27]"
                    >
                        Filter
                    </button>
                    @if ($search !== '' || $categoryId || $startDate || $endDate)
                        <a
                            href="{{ route('scrapt.history') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-[#d9e4dd] bg-[#fafbfa] px-4 py-2.5 text-sm font-semibold text-[#67756e] transition hover:bg-[#f0f4f1] hover:text-[#183a34]"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Table Container --}}
        <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf0ed]">
                    <thead class="bg-[#fafbfa]">
                        <tr>
                            <th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No. Aset</th>
                            <th class="min-w-[280px] px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Perangkat / Device</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Serial Number</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tgl Terjual / Scrap</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Harga Jual (Rp)</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Pembeli / Pengepul</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Catatan / Alasan</th>
                            <th class="px-5 py-3 text-right text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0f2ef] bg-white">
                        @forelse ($items as $index => $item)
                            <tr class="transition hover:bg-[#fbfcfb]">
                                <td class="px-5 py-4 text-sm text-[#8a9790]">
                                    {{ $items->firstItem() ? $items->firstItem() + $index : $index + 1 }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">
                                    <span class="rounded bg-[#f0f4f1] px-2 py-1 font-mono text-xs font-semibold text-[#183a34]">
                                        {{ $item->asset_code }}
                                    </span>
                                </td>

                                <td class="min-w-[280px] px-5 py-4 text-sm">
                                    <div class="font-semibold text-[#183a34]">{{ $item->device_name ?: '-' }}</div>
                                    @if ($item->model)
                                        <div class="text-xs text-[#8a9790]">{{ $item->model }}</div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">
                                    {{ $item->asset_category ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm font-mono text-xs text-[#67756e]">
                                    {{ $item->serial_number ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-[#183a34]">
                                    {{ $item->scrap_date ? \Carbon\Carbon::parse($item->scrap_date)->format('d/m/Y') : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-[#287642]">
                                    {{ $item->scrap_price ? 'Rp ' . number_format((float) $item->scrap_price, 0, ',', '.') : '-' }}
                                </td>

                                <td class="px-5 py-4 text-sm">
                                    <div class="font-medium text-[#183a34]">{{ $item->scrap_buyer ?: '-' }}</div>
                                </td>

                                <td class="max-w-xs px-5 py-4 text-sm text-[#67756e]">
                                    <p class="truncate" title="{{ $item->scrap_notes }}">{{ $item->scrap_notes ?: '-' }}</p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            data-hs-overlay="#detail-scrap-{{ $item->id }}"
                                            class="rounded-lg border border-[#d9e4dd] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#183a34] shadow-sm transition hover:bg-[#f0f4f1]"
                                        >
                                            Detail
                                        </button>

                                        <form method="POST" action="{{ route('assets.cancel-scrap', $item->id) }}" onsubmit="return confirm('Batalkan status scrap untuk aset {{ $item->asset_code }} dan kembalikan ke inventaris?')">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="rounded-lg border border-[#fbd4c9] bg-[#fffaf8] px-2.5 py-1.5 text-xs font-medium text-[#b34d38] transition hover:bg-[#fff0eb]"
                                                title="Batalkan status scrap"
                                            >
                                                Batal Scrap
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-5 py-16 text-center text-sm text-[#8a9790]">
                                    Belum ada data riwayat scrap aset yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Transparent Pagination --}}
            <div class="border-t border-[#edf0ed]">
                {{ $items->links('pagination.transparent') }}
            </div>
        </div>
    </div>

    {{-- Detail Modals --}}
    @foreach ($items as $item)
        <div
            id="detail-scrap-{{ $item->id }}"
            class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto"
            role="dialog"
            tabindex="-1"
            aria-labelledby="detail-scrap-label-{{ $item->id }}"
        >
            <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-lg">
                <div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4">
                        <h3 id="detail-scrap-label-{{ $item->id }}" class="font-display text-lg font-bold text-[#183a34]">
                            Detail Riwayat Scrap: {{ $item->asset_code }}
                        </h3>
                        <button type="button" data-hs-overlay="#detail-scrap-{{ $item->id }}" class="text-xl text-[#8a9790] hover:text-[#183a34]">&times;</button>
                    </div>

                    <div class="space-y-4 p-6 text-sm">
                        <div class="rounded-lg bg-[#f8faf8] border border-[#e5e9e5] p-3 text-xs space-y-2">
                            <div class="flex justify-between">
                                <span class="text-[#67756e]">Nomor Aset:</span>
                                <span class="font-mono font-bold text-[#183a34]">{{ $item->asset_code }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#67756e]">Nama Perangkat:</span>
                                <span class="font-semibold text-[#183a34]">{{ $item->device_name ?: '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#67756e]">Model:</span>
                                <span class="text-[#34463e]">{{ $item->model ?: '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#67756e]">Serial Number:</span>
                                <span class="font-mono text-[#34463e]">{{ $item->serial_number ?: '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#67756e]">Kategori Aset:</span>
                                <span class="text-[#34463e]">{{ $item->asset_category ?: '-' }}</span>
                            </div>
                        </div>

                        <div class="rounded-lg bg-[#effaf1] border border-[#cce8d4] p-3 text-xs space-y-2">
                            <div class="flex justify-between">
                                <span class="font-semibold text-[#287642]">Status:</span>
                                <span class="font-bold text-[#287642]">Terjual (Scrap)</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#52796f]">Tanggal Scrap:</span>
                                <span class="font-semibold text-[#183a34]">{{ $item->scrap_date ? \Carbon\Carbon::parse($item->scrap_date)->format('d F Y') : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#52796f]">Harga Jual:</span>
                                <span class="font-bold text-[#287642] text-sm">{{ $item->scrap_price ? 'Rp ' . number_format((float) $item->scrap_price, 0, ',', '.') : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#52796f]">Pembeli / Pengepul:</span>
                                <span class="font-semibold text-[#183a34]">{{ $item->scrap_buyer ?: '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-[#67756e] mb-1">Catatan / Alasan Scrap:</span>
                            <div class="rounded-lg border border-[#d9e4dd] bg-[#fafbfa] p-3 text-xs text-[#34463e]">
                                {{ $item->scrap_notes ?: 'Tidak ada catatan.' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-[#edf0ed] p-4">
                        <button
                            type="button"
                            data-hs-overlay="#detail-scrap-{{ $item->id }}"
                            class="rounded-lg border border-[#d9e4dd] px-4 py-2 text-sm font-semibold text-[#67756e] hover:bg-[#f5f7f5]"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</x-layouts.app>

