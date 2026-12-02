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
                    href="{{ route('assets.scrap.export', request()->all()) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-4 py-2.5 text-sm font-semibold text-[#168c85] shadow-sm transition hover:bg-[#f0faf9] hover:text-[#0f716c]"
                >
                    <span aria-hidden="true" class="grid size-5 place-items-center rounded bg-[#217346] text-[10px] font-bold leading-none text-white">X</span>
                    Cetak Excel
                </a>
                <a
                    href="{{ route('scrapt.history') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-4 py-2.5 text-sm font-semibold text-[#183a34] shadow-sm transition hover:bg-[#f0f4f1]"
                >
                    Riwayat Scrapt &rarr;
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-[#f1c7bb] bg-[#fff4f0] px-4 py-3 text-sm text-[#b34d38]">
                <p class="font-semibold">Data belum tersimpan.</p>
                <p class="mt-1">{{ $errors->first() }}</p>
            </div>
        @endif

        {{-- Metric Summary Cards --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-[#7d8982]">Total Aset Aktual</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#183a34]">{{ $totalAssets }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#eef6f2] text-lg font-bold text-[#183a34]">
                        &#9635;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Seluruh aset aktif tercatat</p>
            </div>

            <div class="rounded-xl border border-[#fbd4c9] bg-[#fffaf8] p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-[#b34d38]">Rekomendasi Jual</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#b34d38]">{{ $recommendedCount }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#fff0eb] text-lg font-bold text-[#b34d38]">
                        &#9888;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#b34d38]/80">Aset rusak atau usia &gt; 5 tahun</p>
            </div>

            <div class="rounded-xl border border-[#fce8be] bg-[#fefdf8] p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-[#b37418]">Siap Dijual (Listing)</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#b37418]">{{ $readyCount }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#fef4dd] text-lg font-bold text-[#b37418]">
                        &#9873;
                    </div>
                </div>
                <p class="mt-3 text-xs text-[#8a9790]">Aset dalam proses penawaran</p>
            </div>

            <a
                href="{{ route('scrapt.history') }}"
                class="group block rounded-xl border border-[#cce8d4] bg-[#f8fcf9] p-5 shadow-sm transition hover:border-[#287642]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-[#287642]">Sudah Terjual (Scrap)</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#287642]">{{ $soldCount }}</p>
                    </div>
                    <div class="grid size-11 place-items-center rounded-xl bg-[#effaf1] text-lg font-bold text-[#287642] transition group-hover:bg-[#287642] group-hover:text-white">
                        &#10003;
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs font-medium text-[#287642]">
                    <span>Total: Rp {{ number_format($totalSoldPrice, 0, ',', '.') }}</span>
                    <span class="text-[11px] underline group-hover:text-[#183a34]">Lihat Riwayat &rarr;</span>
                </div>
            </a>
        </div>

        {{-- Quick Filter Tabs --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-[#dfe8e2] pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('scrapt.index', ['filter' => 'all', 'search' => $search, 'category_id' => $categoryId, 'per_page' => $perPage]) }}"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === 'all' ? 'bg-[#183a34] text-white shadow-sm' : 'bg-white text-[#67756e] border border-[#d9e4dd] hover:bg-[#f5f7f5]' }}"
                >
                    Semua Aset ({{ $totalAssets }})
                </a>
                <a
                    href="{{ route('scrapt.index', ['filter' => 'recommendation', 'search' => $search, 'category_id' => $categoryId, 'per_page' => $perPage]) }}"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === 'recommendation' ? 'bg-[#b34d38] text-white shadow-sm' : 'bg-white text-[#b34d38] border border-[#fbd4c9] hover:bg-[#fff4f0]' }}"
                >
                    &#9888; Rekomendasi Jual ({{ $recommendedCount }})
                </a>
                <a
                    href="{{ route('scrapt.index', ['filter' => 'ready', 'search' => $search, 'category_id' => $categoryId, 'per_page' => $perPage]) }}"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === 'ready' ? 'bg-[#b37418] text-white shadow-sm' : 'bg-white text-[#b37418] border border-[#fce8be] hover:bg-[#fef9ee]' }}"
                >
                    Siap Dijual ({{ $readyCount }})
                </a>
            </div>
            <a
                href="{{ route('scrapt.history') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-[#cce8d4] bg-[#f8fcf9] px-3.5 py-1.5 text-xs font-semibold text-[#287642] shadow-sm transition hover:bg-[#effaf1]"
            >
                &#10003; Riwayat Barang Terjual ({{ $soldCount }}) &rarr;
            </a>
        </div>

        {{-- Filter & Search Form --}}
        <div class="mb-6 rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('scrapt.index') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <input type="hidden" name="filter" value="{{ $filter }}">

                <div class="flex-1">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Cari Aset</label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-sm text-[#a0aaa5]">⌕</span>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nomor aset, nama device, serial number, pembeli..."
                            class="block w-full rounded-lg border border-[#d9e4dd] py-2.5 pl-9 pr-3 text-sm outline-none placeholder:text-[#a0aaa5] focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                        >
                    </div>
                </div>

                <div class="w-full lg:w-56">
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

                <div class="w-full lg:w-44">
                    <label for="condition" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kondisi Fisik</label>
                    <select
                        id="condition"
                        name="condition"
                        class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                    >
                        <option value="all">Semua Kondisi</option>
                        <option value="damaged" @selected($condition === 'damaged')>Rusak (Damaged)</option>
                        <option value="good" @selected($condition === 'good')>Baik (Good)</option>
                        <option value="normal" @selected($condition === 'normal')>Normal</option>
                    </select>
                </div>

                <div class="w-full sm:w-36">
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
                    @if ($search !== '' || $categoryId || $condition !== 'all' || $filter !== 'all')
                        <a
                            href="{{ route('scrapt.index') }}"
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
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tgl Beli &amp; Usia</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kondisi</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi / Pemakai</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Status Scrap / Jual</th>
                            <th class="px-5 py-3 text-right text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0f2ef] bg-white">
                        @forelse ($items as $index => $item)
                            @php
                                $ageYears = null;
                                $ageMonths = null;
                                $isOld = false;
                                if ($item->purchase_date) {
                                    $pDate = \Carbon\Carbon::parse($item->purchase_date);
                                    $ageYears = (int) $pDate->diffInYears(now());
                                    $ageMonths = (int) ($pDate->diffInMonths(now()) % 12);
                                    $isOld = $pDate->lt(now()->subYears(5));
                                }
                                $isDamaged = ($item->condition === 'damaged');
                                $isRecommend = $isDamaged || $isOld;
                            @endphp
                            <tr class="transition hover:bg-[#fbfcfb] {{ $isRecommend && ! $item->scrap_status ? 'bg-[#fffdfb]' : '' }}">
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

                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    <div class="text-[#34463e]">
                                        {{ $item->purchase_date ? \Carbon\Carbon::parse($item->purchase_date)->format('d/m/Y') : '-' }}
                                    </div>
                                    @if ($ageYears !== null)
                                        <div class="mt-0.5">
                                            @if ($isOld)
                                                <span class="inline-flex items-center gap-1 rounded bg-[#fff0eb] px-1.5 py-0.5 text-[11px] font-semibold text-[#b34d38] border border-[#fbd4c9]">
                                                    &#9888; {{ $ageYears }} thn {{ $ageMonths }} bln (> 5 Thn)
                                                </span>
                                            @else
                                                <span class="text-[11px] text-[#8a9790]">
                                                    {{ $ageYears > 0 ? "{$ageYears} thn " : '' }}{{ $ageMonths }} bln
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    @if ($item->condition === 'damaged')
                                        <span class="inline-flex items-center rounded-full bg-[#fff0eb] px-2.5 py-0.5 text-xs font-semibold text-[#b34d38] border border-[#fbd4c9]">
                                            Rusak
                                        </span>
                                    @elseif ($item->condition === 'maintenance')
                                        <span class="inline-flex items-center rounded-full bg-[#fef4dd] px-2.5 py-0.5 text-xs font-semibold text-[#b37418] border border-[#fce8be]">
                                            Perlu Servis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#effaf1] px-2.5 py-0.5 text-xs font-semibold text-[#287642] border border-[#cce8d4]">
                                            {{ match ($item->condition) { 'good' => 'Baik', 'normal' => 'Normal', default => ucfirst((string) $item->condition) } }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-sm">
                                    <div class="font-medium text-[#183a34]">{{ $item->location ?: 'Storage IT' }}</div>
                                    @if ($item->user_name)
                                        <div class="text-xs text-[#67756e]">
                                            {{ $item->user_name }}
                                            @if ($item->user_department)
                                                <span class="text-[#8a9790]">({{ $item->user_department }})</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    @if ($item->scrap_status === 'ready_to_sell')
                                        <span class="inline-flex items-center rounded-full bg-[#fef4dd] px-2.5 py-1 text-xs font-semibold text-[#b37418] border border-[#fce8be]">
                                            &#9873; Siap Dijual
                                        </span>
                                        @if ($item->scrap_price)
                                            <div class="mt-0.5 text-[11px] text-[#b37418]">Target: Rp {{ number_format((float) $item->scrap_price, 0, ',', '.') }}</div>
                                        @endif
                                    @elseif ($isRecommend)
                                        <span class="inline-flex items-center rounded-full bg-[#fff4f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#b34d38] border border-[#f1c7bb]">
                                            Perlu Di-scrap
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[#f0f4f1] px-2.5 py-0.5 text-xs font-semibold text-[#183a34] border border-[#d9e4dd]">
                                            Aktif Digunakan
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            data-hs-overlay="#sell-asset-{{ $item->id }}"
                                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition {{ $item->scrap_status === 'ready_to_sell' ? 'bg-[#b37418] hover:bg-[#925f13]' : ($isRecommend ? 'bg-[#b34d38] hover:bg-[#8e3927]' : 'bg-[#168c85] hover:bg-[#0f716c]') }}"
                                        >
                                            {{ $item->scrap_status === 'ready_to_sell' ? 'Proses Jual' : 'Jual Aset' }}
                                        </button>

                                        @if ($item->is_scrap)
                                            <form method="POST" action="{{ route('assets.cancel-scrap', $item->id) }}" onsubmit="return confirm('Batalkan status scrap / penjualan aset {{ $item->asset_code }}?')">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center rounded-lg border border-[#d9e4dd] bg-white px-2.5 py-1.5 text-xs font-medium text-[#b34d38] transition hover:bg-[#fff4f0]"
                                                    title="Batalkan status scrap"
                                                >
                                                    Batal
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-5 py-16 text-center text-sm text-[#8a9790]">
                                    Belum ada data aset untuk kriteria pencarian ini.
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

    {{-- Modals for Selling / Scraping Each Asset --}}
    @foreach ($items as $item)
        @php
            $ageYears = null;
            $ageMonths = null;
            if ($item->purchase_date) {
                $pDate = \Carbon\Carbon::parse($item->purchase_date);
                $ageYears = (int) $pDate->diffInYears(now());
                $ageMonths = (int) ($pDate->diffInMonths(now()) % 12);
            }
        @endphp
        <div
            id="sell-asset-{{ $item->id }}"
            class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto"
            role="dialog"
            tabindex="-1"
            aria-labelledby="sell-asset-label-{{ $item->id }}"
        >
            <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-lg">
                <div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4">
                        <h3 id="sell-asset-label-{{ $item->id }}" class="font-display text-lg font-bold text-[#183a34]">
                            Penjualan Aset Scrap
                        </h3>
                        <button type="button" data-hs-overlay="#sell-asset-{{ $item->id }}" class="text-xl text-[#8a9790] hover:text-[#183a34]">&times;</button>
                    </div>

                    <form method="POST" action="{{ route('assets.sell', $item->id) }}" class="space-y-4 p-6">
                        @csrf

                        {{-- Asset Summary Box --}}
                        <div class="rounded-lg bg-[#f8faf8] border border-[#e5e9e5] p-3 text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="font-semibold text-[#183a34]">Perangkat:</span>
                                <span class="font-mono font-bold text-[#183a34]">{{ $item->asset_code }}</span>
                            </div>
                            <div class="text-[#34463e]">{{ $item->device_name ?: '-' }} {{ $item->model ? '(' . $item->model . ')' : '' }}</div>
                            <div class="flex justify-between pt-1 border-t border-[#edf0ed] text-[#67756e]">
                                <span>Usia Aset:</span>
                                <span class="font-medium text-[#183a34]">
                                    {{ $ageYears !== null ? ($ageYears > 0 ? "{$ageYears} tahun " : '') . "{$ageMonths} bulan" : 'Tidak tercatat' }}
                                </span>
                            </div>
                            <div class="flex justify-between text-[#67756e]">
                                <span>Lokasi / Pemakai:</span>
                                <span class="font-medium text-[#183a34]">{{ $item->location ?: 'Storage IT' }} {{ $item->user_name ? '• ' . $item->user_name : '' }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-status-{{ $item->id }}">
                                Status Penjualan <span class="text-[#e17043]">*</span>
                            </label>
                            <select
                                id="sell-status-{{ $item->id }}"
                                name="scrap_status"
                                required
                                class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                            >
                                <option value="sold" @selected(old('scrap_status', $item->scrap_status ?: 'sold') === 'sold')>
                                    Terjual (Selesai Jual / Scrap)
                                </option>
                                <option value="ready_to_sell" @selected(old('scrap_status', $item->scrap_status) === 'ready_to_sell')>
                                    Siap Dijual (Listing / Penawaran)
                                </option>
                            </select>
                            <p class="mt-1 text-[11px] text-[#8a9790]">Pilih &quot;Terjual&quot; untuk memindahkan aset ke Riwayat Scrapt, atau &quot;Siap Dijual&quot; untuk status listing penawaran.</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-condition-{{ $item->id }}">
                                Kondisi Fisik Saat Dijual <span class="text-[#e17043]">*</span>
                            </label>
                            <select
                                id="sell-condition-{{ $item->id }}"
                                name="condition"
                                required
                                class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                            >
                                <option value="damaged" @selected(old('condition', $item->condition) === 'damaged')>Rusak (Tidak layak pakai)</option>
                                <option value="maintenance" @selected(old('condition', $item->condition) === 'maintenance')>Perlu Perawatan / Servis Berat</option>
                                <option value="normal" @selected(old('condition', $item->condition) === 'normal')>Normal / Bekas Pakai</option>
                                <option value="good" @selected(old('condition', $item->condition) === 'good')>Masih Baik</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-date-{{ $item->id }}">
                                    Tanggal Penjualan / Scrap <span class="text-[#e17043]">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="sell-date-{{ $item->id }}"
                                    name="scrap_date"
                                    value="{{ old('scrap_date', $item->scrap_date ?: date('Y-m-d')) }}"
                                    required
                                    class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                                >
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-price-{{ $item->id }}">
                                    Harga Jual / Nilai Scrap (Rp)
                                </label>
                                <input
                                    type="number"
                                    id="sell-price-{{ $item->id }}"
                                    name="scrap_price"
                                    min="0"
                                    step="1000"
                                    value="{{ old('scrap_price', $item->scrap_price ? (int)$item->scrap_price : '') }}"
                                    placeholder="Contoh: 500000"
                                    class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-buyer-{{ $item->id }}">
                                Pembeli / Vendor Pengepul / Pihak Ketiga
                            </label>
                            <input
                                type="text"
                                id="sell-buyer-{{ $item->id }}"
                                name="scrap_buyer"
                                value="{{ old('scrap_buyer', $item->scrap_buyer) }}"
                                placeholder="Contoh: CV Daur Ulang Mandiri / Pengepul Elektronik / Karyawan"
                                class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                            >
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="sell-notes-{{ $item->id }}">
                                Alasan Afkir / Catatan Penjualan
                            </label>
                            <textarea
                                id="sell-notes-{{ $item->id }}"
                                name="scrap_notes"
                                rows="2"
                                placeholder="Contoh: Motherboard mati, biaya servis melebihi nilai buku, usia > 4 tahun..."
                                class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                            >{{ old('scrap_notes', $item->scrap_notes) }}</textarea>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-[#edf0ed] pt-4">
                            <button
                                type="button"
                                data-hs-overlay="#sell-asset-{{ $item->id }}"
                                class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e] transition hover:bg-[#f5f7f5]"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-[#b34d38] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#8e3927]"
                            >
                                Simpan &amp; Proses Penjualan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</x-layouts.app>

