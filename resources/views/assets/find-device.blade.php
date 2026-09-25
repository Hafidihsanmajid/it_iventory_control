<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        {{-- Header Section --}}
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Data Aset</p>
                <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
                <p class="mt-2 text-sm text-[#7d8982]">Lacak riwayat perangkat: siapa saja yang pernah memakai dan lokasi penempatannya.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-[#d9e4dd] bg-white px-4 py-2.5 text-sm font-semibold text-[#183a34] shadow-sm transition hover:bg-[#f0f4f1]">
                    &larr; Data Aset
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">
                {{ session('success') }}
            </div>
        @endif

        {{-- Filter & Search Card --}}
        <div class="mb-6 rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('assets.find-device') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="search" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Cari Riwayat</label>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-sm text-[#a0aaa5]">⌕</span>
                        <input
                            type="search"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari device, no. aset, serial number, pemakai, lokasi, departemen..."
                            class="block w-full rounded-lg border border-[#d9e4dd] py-2.5 pl-9 pr-3 text-sm outline-none placeholder:text-[#a0aaa5] focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                        >
                    </div>
                </div>

                <div class="w-full lg:w-72">
                    <label for="asset_id" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Pilih Device Spesifik</label>
                    <select
                        id="asset_id"
                        name="asset_id"
                        class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"
                    >
                        <option value="">Semua Device</option>
                        @foreach ($allAssets as $asset)
                            <option value="{{ $asset->id }}" @selected($selectedAssetId == $asset->id)>
                                {{ $asset->asset_code }} - {{ $asset->device_name ?: 'Tanpa Nama' }} {{ $asset->serial_number ? '(' . $asset->serial_number . ')' : '' }}
                            </option>
                        @endforeach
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
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-[#183a34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#102c27]">
                        Filter
                    </button>
                    @if ($search !== '' || $selectedAssetId)
                        <a href="{{ route('assets.find-device') }}" class="inline-flex items-center justify-center rounded-lg border border-[#d9e4dd] bg-[#fafbfa] px-4 py-2.5 text-sm font-semibold text-[#67756e] transition hover:bg-[#f0f4f1] hover:text-[#183a34]">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Detail Card if specific asset selected --}}
        @if ($selectedAsset)
            <div class="mb-6 rounded-xl border border-[#cce8d4] bg-[#f2faf4] p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="inline-flex items-center rounded-md bg-[#183a34] px-2.5 py-0.5 text-xs font-semibold text-white">
                            {{ $selectedAsset->asset_code }}
                        </span>
                        <h2 class="mt-2 text-xl font-bold text-[#183a34]">{{ $selectedAsset->device_name ?: '-' }}</h2>
                        <p class="text-xs text-[#52796f]">Model: {{ $selectedAsset->model ?: '-' }} | Serial Number: {{ $selectedAsset->serial_number ?: '-' }}</p>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-[#34463e]">
                        <span class="font-medium">Total Riwayat:</span>
                        <span class="rounded-full bg-white px-3 py-1 font-bold text-[#183a34] shadow-sm border border-[#cce8d4]">{{ $movements->total() }} kali</span>
                    </div>
                </div>
            </div>
        @endif

        {{-- Table Riwayat Device --}}
        <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <div class="border-b border-[#edf0ed] p-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h2 class="font-display text-lg font-bold">Riwayat Penggunaan Device</h2>
                    <span class="text-xs text-[#8a9790]">Menampilkan seluruh riwayat distribusi dan perpindahan perangkat</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf0ed]">
                    <thead class="bg-[#fafbfa]">
                        <tr>
                            <th class="w-12 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Device / No. Aset</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Penerima / Pemakai</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi / Departemen</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Sebelumnya (Dari)</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Status / Aksi</th>
                            <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f0f2ef] bg-white">
                        @forelse ($movements as $index => $item)
                            <tr class="transition hover:bg-[#fbfcfb]">
                                <td class="px-5 py-4 text-sm text-[#8a9790]">
                                    {{ $movements->firstItem() ? $movements->firstItem() + $index : $index + 1 }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-[#34463e]">
                                    <div class="font-medium text-[#183a34]">
                                        {{ $item->movement_date ? \Carbon\Carbon::parse($item->movement_date)->format('d/m/Y') : '-' }}
                                    </div>
                                    @if ($item->movement_date)
                                        <div class="text-[11px] text-[#8a9790]">
                                            {{ \Carbon\Carbon::parse($item->movement_date)->format('H:i') }} WIB
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <div class="font-semibold text-[#183a34]">
                                        {{ $item->device_name ?: '-' }}
                                    </div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-[#67756e]">
                                        <span class="rounded bg-[#f0f4f1] px-1.5 py-0.5 font-mono font-medium text-[#183a34]">
                                            {{ $item->asset_code }}
                                        </span>
                                        @if ($item->category_name)
                                            <span class="text-[#8a9790]">&bull; {{ $item->category_name }}</span>
                                        @endif
                                    </div>
                                    @if ($item->serial_number || $item->model)
                                        <div class="text-[11px] text-[#8a9790]">
                                            SN: {{ $item->serial_number ?: '-' }} | Model: {{ $item->model ?: '-' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    @if ($item->to_employee_name)
                                        <div class="font-semibold text-[#183a34]">
                                            {{ $item->to_employee_name }}
                                        </div>
                                        <div class="text-xs text-[#67756e]">
                                            @if ($item->to_employee_number)
                                                <span class="font-mono">{{ $item->to_employee_number }}</span>
                                            @endif
                                            @if ($item->to_employee_department)
                                                <span>{{ $item->to_employee_number ? ' - ' : '' }}{{ $item->to_employee_department }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs italic text-[#a0aaa5]">- Belum diserahkan -</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm">
                                    <div class="font-medium text-[#183a34]">
                                        {{ $item->to_location_name ?: '-' }}
                                    </div>
                                    @if ($item->to_employee_department && $item->to_employee_department !== $item->to_location_name)
                                        <div class="text-xs text-[#8a9790]">
                                            Dept: {{ $item->to_employee_department }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-[#67756e]">
                                    @if ($item->from_employee_name || $item->from_location_name)
                                        @if ($item->from_employee_name)
                                            <div class="font-medium text-[#34463e]">
                                                {{ $item->from_employee_name }}
                                            </div>
                                        @endif
                                        @if ($item->from_location_name)
                                            <div class="text-xs text-[#8a9790]">
                                                Lokasi: {{ $item->from_location_name }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-[#a0aaa5]">Gudang / Baru</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm">
                                    @php
                                        $type = strtolower($item->movement_type ?? 'assign');
                                        $badgeClass = match ($type) {
                                            'assign' => 'bg-[#eef6f2] text-[#287642] border-[#cce8d4]',
                                            'relocate' => 'bg-[#fef9ee] text-[#b37418] border-[#fce8be]',
                                            'return' => 'bg-[#eff6ff] text-[#1e40af] border-[#bfdbfe]',
                                            'repair' => 'bg-[#fff4f0] text-[#b34d38] border-[#f1c7bb]',
                                            'scrap', 'disposed', 'sale' => 'bg-[#fff1f2] text-[#e11d48] border-[#fecdd3]',
                                            default => 'bg-[#f5f7f5] text-[#67756e] border-[#dfe5e1]',
                                        };
                                        $label = match ($type) {
                                            'assign' => 'Distribusi / Dipakai',
                                            'relocate' => 'Relokasi',
                                            'return' => 'Dikembalikan',
                                            'repair' => 'Perbaikan',
                                            'scrap', 'disposed', 'sale' => 'Scrap / Terjual',
                                            default => ucfirst($type),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">
                                        {{ $label }}
                                    </span>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-sm text-[#67756e]">
                                    {{ $item->notes ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-16 text-center text-sm text-[#8a9790]">
                                    <div class="mx-auto mb-3 grid size-12 place-items-center rounded-full bg-[#f4f7f5] text-xl text-[#7d8982]">
                                        ⌕
                                    </div>
                                    <p class="font-semibold text-[#183a34]">Tidak ada riwayat pergerakan / pemakaian device ditemukan.</p>
                                    @if ($search !== '' || $selectedAssetId)
                                        <p class="mt-1 text-xs text-[#8a9790]">Coba ubah kata kunci pencarian atau reset filter.</p>
                                        <div class="mt-3">
                                            <a href="{{ route('assets.find-device') }}" class="inline-flex items-center rounded-lg bg-[#eef6f2] px-3 py-1.5 text-xs font-semibold text-[#183a34] hover:bg-[#dfebe4]">
                                                Reset Filter
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Transparent Pagination --}}
            {{ $movements->links('pagination.transparent') }}
        </div>
    </div>
</x-layouts.app>

