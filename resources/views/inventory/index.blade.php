<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div><p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Data barang</p><h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1><p class="mt-2 text-sm text-[#7d8982]">{{ $description }}</p></div>
            @if ($type === 'assets' && ! ($distribution ?? false))<button type="button" data-hs-overlay="#add-asset-modal" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#c85d35]"><span class="text-lg leading-none">+</span> Tambah Aset</button>@elseif ($type !== 'assets')<button type="button" data-hs-overlay="#add-supply-modal" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#c85d35]"><span class="text-lg leading-none">+</span> Tambah Supplies</button>@endif
        </div>
        @if (session('success'))<div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="mb-5 rounded-lg border border-[#f1c7bb] bg-[#fff4f0] px-4 py-3 text-sm text-[#b34d38]"><p class="font-semibold">Data belum tersimpan.</p><p class="mt-1">{{ $errors->first() }}</p></div>@endif
        <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-[#edf0ed] p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold">{{ ($type === 'assets' && ! ($distribution ?? false)) ? 'Daftar Aset Baru' : 'Daftar ' . $title }}</h2>
                    <form method="GET" action="{{ url()->current() }}" class="mt-3 flex items-center gap-3">
                        @if ($distribution ?? false)
                            <input type="hidden" name="mode" value="distribution">
                        @elseif (request('mode'))
                            <input type="hidden" name="mode" value="{{ request('mode') }}">
                        @endif
                        <select id="per_page" name="per_page" onchange="this.form.submit()" class="rounded-lg border border-[#dfe7e1] bg-white px-3 py-2 text-sm text-[#34463e] focus:border-[#168c85] focus:ring-[#168c85]">
                            <option value="10" @selected(request('per_page', 10) == 10)>10</option>
                            <option value="25" @selected(request('per_page') == 25)>25</option>
                            <option value="50" @selected(request('per_page') == 50)>50</option>
                            <option value="100" @selected(request('per_page') == 100)>100</option>
                        </select>
                        <span class="text-sm text-[#67756e]">data per halaman</span>
                        <input type="hidden" name="search" value="{{ request('search') }}">
                        <a href="{{ route($type === 'assets' ? 'assets.export' : 'supplies.export', array_filter(['search' => request('search'), 'mode' => ($distribution ?? false) ? 'distribution' : request('mode')])) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#168c85] transition hover:text-[#0f716c]">
                            <span aria-hidden="true" class="grid size-4 place-items-center rounded-sm bg-[#217346] text-[9px] font-bold leading-none text-white">X</span>Cetak Excel
                        </a>
                    </form>
                </div>
                <div class="flex w-full flex-col gap-2 sm:w-auto">
                    <form method="GET" action="{{ url()->current() }}" class="flex w-full flex-col gap-2 sm:flex-row">
                        <div class="flex items-center gap-2 rounded-lg border border-[#e1e7e2] px-3 py-2 text-sm text-[#67756e]">
                            <span>⌕</span>
                            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari data..." class="w-full border-0 bg-transparent p-0 text-sm outline-none placeholder:text-[#a0aaa5] focus:ring-0 sm:w-48">
                        </div>
                        @if ($distribution ?? false)
                            <input type="hidden" name="mode" value="distribution">
                        @elseif (request('mode'))
                            <input type="hidden" name="mode" value="{{ request('mode') }}">
                        @endif
                        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                        <button type="submit" class="rounded-lg bg-[#183a34] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#102c27]">Cari</button>
                        @if (request('search'))
                            <a href="{{ ($distribution ?? false) ? route('assets.distribution') : url()->current() }}" class="inline-flex items-center justify-center rounded-lg border border-[#d9e4dd] px-3 py-2 text-xs font-semibold text-[#67756e] transition hover:bg-[#f5f8f6]">Reset</a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th>@if ($type === 'assets')<th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Device</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori Aset</th><th class="w-32 max-w-xs px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No. Aset</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Serial Number</th><th class="min-w-[280px] px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Model</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal Pembelian</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th>@if ($distribution ?? false)<th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Penerima</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal Distribusi</th><th class="px-5 py-3"></th>@else<th class="px-5 py-3"></th>@endif @else<th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kode</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Stok</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Satuan</th><th class="px-5 py-3"></th>@endif</tr></thead><tbody class="divide-y divide-[#f0f2ef] bg-white">
                @forelse ($items as $index => $item)
                    @if ($type === 'assets')<tr class="transition hover:bg-[#fbfcfb]"><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $index + 1 }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->device_name ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->asset_category ?: '-' }}</td><td class="w-32 max-w-xs whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->asset_code }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->serial_number ?: '-' }}</td><td class="min-w-[280px] px-5 py-4 text-sm text-[#67756e]">{{ $item->model ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->purchase_date ? \Carbon\Carbon::parse($item->purchase_date)->format('d/m/Y') : '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: 'Storage IT' }}</td>@if ($distribution ?? false)<td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->user_name ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->distribution_date ? \Carbon\Carbon::parse($item->distribution_date)->format('d/m/Y') : '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-right text-sm"><button type="button" data-hs-overlay="#relocate-asset-{{ $item->asset_id }}" class="inline-flex rounded-lg bg-[#168c85] px-3 py-1.5 font-semibold text-white transition hover:bg-[#0f716c]">Pindah Aset</button></td>@else<td class="whitespace-nowrap px-5 py-4 text-right text-sm"><button type="button" data-hs-overlay="#edit-asset-{{ $item->asset_id }}" class="font-semibold text-[#168c85] hover:underline">Edit</button><form method="POST" action="{{ route('assets.destroy', $item->asset_id) }}" class="ml-3 inline" onsubmit="return confirm('Hapus data aset ini?')">@csrf @method('DELETE')<button type="submit" class="p-0 font-semibold text-[#b34d38] hover:underline">Delete</button></form><button type="button" data-hs-overlay="#distribute-asset-{{ $item->asset_id }}" class="ml-3 inline-flex rounded-lg bg-[#168c85] px-3 py-1.5 font-semibold text-white transition hover:bg-[#0f716c]">Distribusi</button></td>@endif</tr>@else<tr class="transition hover:bg-[#fbfcfb]"><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $index + 1 }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->item_code }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->name }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->category ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-[#168c85]">{{ $item->stock }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->unit ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-right text-sm"><button type="button" data-hs-overlay="#edit-supply-{{ $item->supply_id }}" class="font-semibold text-[#168c85] hover:underline">Edit</button><form method="POST" action="{{ route('supplies.destroy', $item->supply_id) }}" class="ml-3 inline" onsubmit="return confirm('Hapus data supplies ini?')">@csrf @method('DELETE')<button type="submit" class="p-0 font-semibold text-[#b34d38] hover:underline">Delete</button></form><button type="button" data-hs-overlay="#distribute-supply-{{ $item->supply_id }}" class="ml-3 inline-flex rounded-lg bg-[#168c85] px-3 py-1.5 font-semibold text-white transition hover:bg-[#0f716c]">Distribusi</button></td></tr>@endif
                @empty<tr><td colspan="{{ ($type === 'assets' && ($distribution ?? false)) ? 11 : (($type === 'assets') ? 9 : 8) }}" class="px-5 py-16 text-center text-sm text-[#8a9790]">Belum ada data {{ strtolower($title) }}.</td></tr>@endforelse
            </tbody></table></div>
            <div class="flex justify-end border-t border-[#edf0ed] p-5 text-sm">{{ $items->links() }}</div>
        </div>
        @if ($type === 'assets' && ! ($distribution ?? false))
            <div class="mt-8 rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-[#edf0ed] p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-display text-lg font-bold">Daftar Aset Masuk Kembali (Storage IT)</h2>
                            <span class="inline-flex items-center rounded-full bg-[#e8f5f3] px-2.5 py-0.5 text-xs font-semibold text-[#168c85]">Storage IT</span>
                        </div>
                        <p class="mt-1 text-xs text-[#7d8982]">Daftar perangkat yang dipindahkan kembali ke Storage IT dan siap didistribusikan ulang.</p>
                    </div>
                </div>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Device</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kategori Aset</th><th class="w-32 max-w-xs px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No. Aset</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Serial Number</th><th class="min-w-[280px] px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Model</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Tanggal Pembelian</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Lokasi</th><th class="px-5 py-3"></th></tr></thead><tbody class="divide-y divide-[#f0f2ef] bg-white">
                    @forelse ($returnedItems ?? [] as $index => $item)
                        <tr class="transition hover:bg-[#fbfcfb]"><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $index + 1 }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->device_name ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->asset_category ?: '-' }}</td><td class="w-32 max-w-xs whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $item->asset_code }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->serial_number ?: '-' }}</td><td class="min-w-[280px] px-5 py-4 text-sm text-[#67756e]">{{ $item->model ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->purchase_date ? \Carbon\Carbon::parse($item->purchase_date)->format('d/m/Y') : '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $item->location ?: 'Storage IT' }}</td><td class="whitespace-nowrap px-5 py-4 text-right text-sm"><button type="button" data-hs-overlay="#edit-asset-{{ $item->asset_id }}" class="font-semibold text-[#168c85] hover:underline">Edit</button><form method="POST" action="{{ route('assets.destroy', $item->asset_id) }}" class="ml-3 inline" onsubmit="return confirm('Hapus data aset ini?')">@csrf @method('DELETE')<button type="submit" class="p-0 font-semibold text-[#b34d38] hover:underline">Delete</button></form><button type="button" data-hs-overlay="#distribute-asset-{{ $item->asset_id }}" class="ml-3 inline-flex rounded-lg bg-[#168c85] px-3 py-1.5 font-semibold text-white transition hover:bg-[#0f716c]">Distribusi</button></td></tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-12 text-center text-sm text-[#8a9790]">Belum ada data aset masuk kembali di Storage IT.</td></tr>
                    @endforelse
                </tbody></table></div>
                @if (isset($returnedItems) && $returnedItems->hasPages())
                    <div class="flex justify-end border-t border-[#edf0ed] p-5 text-sm">{{ $returnedItems->links() }}</div>
                @endif
            </div>
        @endif
    </div>
    @if ($type === 'assets')
        @if (! ($distribution ?? false))
            @php
                $modalItems = isset($returnedItems) ? collect($items->items())->merge($returnedItems->items()) : $items;
            @endphp
            @foreach ($modalItems as $item)
                <div id="distribute-asset-{{ $item->asset_id }}" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1">
                    <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-lg"><div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4"><h3 class="font-display text-lg font-bold">Distribusi Aset</h3><button type="button" data-hs-overlay="#distribute-asset-{{ $item->asset_id }}" class="text-xl text-[#8a9790]">×</button></div>
                        <form method="POST" action="{{ route('assets.distribute', $item->asset_id) }}" class="space-y-4 p-6">@csrf
                            <div><label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="distribution-location-{{ $item->asset_id }}">Lokasi tujuan</label><select id="distribution-location-{{ $item->asset_id }}" name="department_id" required onchange="filterEmployeesByDepartment(this, 'distribution-employee-{{ $item->asset_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"><option value="">Pilih departemen</option>@foreach ($departments as $department)<option value="{{ $department->id }}">{{ $department->code ? $department->code . ' - ' : '' }}{{ $department->name }}</option>@endforeach</select></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="distribution-employee-{{ $item->asset_id }}">Penerima</label><select id="distribution-employee-{{ $item->asset_id }}" name="employee_id" required onchange="syncDepartmentFromEmployee(this, 'distribution-location-{{ $item->asset_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"><option value="">Pilih penerima</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}" data-department-id="{{ $employee->department_id }}">{{ $employee->name }}{{ $employee->employee_number ? ' (' . $employee->employee_number . ')' : '' }}</option>@endforeach</select></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="distribution-date-{{ $item->asset_id }}">Tanggal distribusi</label><input type="date" id="distribution-date-{{ $item->asset_id }}" name="distribution_date" value="{{ date('Y-m-d') }}" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="distribution-notes-{{ $item->asset_id }}">Catatan</label><textarea id="distribution-notes-{{ $item->asset_id }}" name="notes" rows="2" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm"></textarea></div>
                            <div class="flex justify-end gap-3 border-t border-[#edf0ed] pt-4"><button type="button" data-hs-overlay="#distribute-asset-{{ $item->asset_id }}" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button><button type="submit" class="rounded-lg bg-[#168c85] px-5 py-2.5 text-sm font-semibold text-white">Distribusi</button></div>
                        </form>
                    </div></div>
                </div>
            @endforeach
        @else
            @foreach ($items as $item)
                <div id="relocate-asset-{{ $item->asset_id }}" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="relocate-asset-label-{{ $item->asset_id }}">
                    <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-lg">
                        <div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                            <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4">
                                <h3 id="relocate-asset-label-{{ $item->asset_id }}" class="font-display text-lg font-bold">Pindah Aset</h3>
                                <button type="button" data-hs-overlay="#relocate-asset-{{ $item->asset_id }}" class="text-xl text-[#8a9790]">&times;</button>
                            </div>
                            <form method="POST" action="{{ route('assets.relocate', $item->asset_id) }}" class="space-y-4 p-6">
                                @csrf
                                <div class="rounded-lg bg-[#f4f7f5] p-3 text-xs text-[#52796f]">
                                    <p><span class="font-semibold text-[#183a34]">Perangkat:</span> {{ $item->asset_code }} - {{ $item->device_name ?: '-' }}</p>
                                    <p class="mt-1"><span class="font-semibold text-[#183a34]">Pemakai Saat Ini:</span> {{ $item->user_name ?: '-' }}</p>
                                    <p class="mt-1"><span class="font-semibold text-[#183a34]">Lokasi Saat Ini:</span> {{ $item->location ?: '-' }}</p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="relocate-dept-{{ $item->asset_id }}">Lokasi / Departemen Tujuan <span class="text-[#e17043]">*</span></label>
                                    <select id="relocate-dept-{{ $item->asset_id }}" name="department_id" required onchange="handleRelocateDepartmentChange(this, 'relocate-emp-container-{{ $item->asset_id }}', 'relocate-emp-{{ $item->asset_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                        <option value="">Pilih departemen / lokasi</option>
                                        <option value="storage_it" class="font-semibold text-[#168c85]">Storage IT (Kembali ke Gudang IT)</option>
                                        @foreach ($departments as $department)
                                            <option value="{{ $department->id }}">{{ $department->code ? $department->code . ' - ' : '' }}{{ $department->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div id="relocate-emp-container-{{ $item->asset_id }}">
                                    <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="relocate-emp-{{ $item->asset_id }}">Penerima Baru <span class="text-[#e17043]">*</span></label>
                                    <select id="relocate-emp-{{ $item->asset_id }}" name="employee_id" required onchange="syncDepartmentFromEmployee(this, 'relocate-dept-{{ $item->asset_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                        <option value="">Pilih penerima baru</option>
                                        @foreach ($employees as $employee)
                                            <option value="{{ $employee->id }}" data-department-id="{{ $employee->department_id }}">{{ $employee->name }}{{ $employee->employee_number ? ' (' . $employee->employee_number . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="relocate-date-{{ $item->asset_id }}">Tanggal Pindah <span class="text-[#e17043]">*</span></label>
                                    <input type="date" id="relocate-date-{{ $item->asset_id }}" name="distribution_date" value="{{ date('Y-m-d') }}" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-[#67756e]" for="relocate-notes-{{ $item->asset_id }}">Catatan Pemindahan</label>
                                    <textarea id="relocate-notes-{{ $item->asset_id }}" name="notes" rows="2" placeholder="Catatan / alasan pemindahan aset..." class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></textarea>
                                </div>
                                <div class="flex justify-end gap-3 border-t border-[#edf0ed] pt-4">
                                    <button type="button" data-hs-overlay="#relocate-asset-{{ $item->asset_id }}" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button>
                                    <button type="submit" class="rounded-lg bg-[#168c85] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0f716c]">Pindah Aset</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
        <div id="add-asset-modal" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="add-asset-modal-label">
            <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-2xl"><div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4"><h3 id="add-asset-modal-label" class="font-display text-lg font-bold">Tambah Aset</h3><button type="button" data-hs-overlay="#add-asset-modal" class="text-xl text-[#8a9790]">×</button></div>
                <form method="POST" action="{{ route('assets.store') }}" class="p-6">@csrf @include('assets._modal-fields', ['item' => null])<div class="mt-6 flex justify-end gap-3"><button type="button" data-hs-overlay="#add-asset-modal" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button><button type="submit" class="rounded-lg bg-[#e17043] px-5 py-2.5 text-sm font-semibold text-white">Simpan aset</button></div></form>
            </div></div>
        </div>
        @if (! ($distribution ?? false))
            @foreach ($modalItems as $item)
                <div id="edit-asset-{{ $item->asset_id }}" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="edit-asset-label-{{ $item->asset_id }}">
                    <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-2xl"><div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4"><h3 id="edit-asset-label-{{ $item->asset_id }}" class="font-display text-lg font-bold">Edit Aset</h3><button type="button" data-hs-overlay="#edit-asset-{{ $item->asset_id }}" class="text-xl text-[#8a9790]">×</button></div>
                        <form method="POST" action="{{ route('assets.update', $item->asset_id) }}" class="p-6">@csrf @method('PUT') @include('assets._modal-fields', ['item' => $item])<div class="mt-6 flex justify-end gap-3"><button type="button" data-hs-overlay="#edit-asset-{{ $item->asset_id }}" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button><button type="submit" class="rounded-lg bg-[#e17043] px-5 py-2.5 text-sm font-semibold text-white">Simpan perubahan</button></div></form>
                    </div></div>
                </div>
            @endforeach
        @endif
    @else
        <div id="add-supply-modal" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1"><div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-2xl"><div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl"><div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4"><h3 class="font-display text-lg font-bold">Tambah Supplies</h3><button type="button" data-hs-overlay="#add-supply-modal" class="text-xl text-[#8a9790]">×</button></div><form method="POST" action="{{ route('supplies.store') }}" class="p-6">@csrf @include('supplies._modal-fields', ['item' => null])<div class="mt-6 flex justify-end gap-3"><button type="button" data-hs-overlay="#add-supply-modal" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button><button type="submit" class="rounded-lg bg-[#e17043] px-5 py-2.5 text-sm font-semibold text-white">Simpan supplies</button></div></form></div></div></div>
        @foreach ($items as $item)<div id="edit-supply-{{ $item->supply_id }}" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1"><div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-2xl"><div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl"><div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4"><h3 class="font-display text-lg font-bold">Edit Supplies</h3><button type="button" data-hs-overlay="#edit-supply-{{ $item->supply_id }}" class="text-xl text-[#8a9790]">×</button></div><form method="POST" action="{{ route('supplies.update', $item->supply_id) }}" class="p-6">@csrf @method('PUT') @include('supplies._modal-fields', ['item' => $item])<div class="mt-6 flex justify-end gap-3"><button type="button" data-hs-overlay="#edit-supply-{{ $item->supply_id }}" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button><button type="submit" class="rounded-lg bg-[#e17043] px-5 py-2.5 text-sm font-semibold text-white">Simpan perubahan</button></div></form></div></div></div>@endforeach
        @foreach ($items as $item)
            <div id="distribute-supply-{{ $item->supply_id }}" class="hs-overlay hidden size-full fixed start-0 top-0 z-[80] overflow-x-hidden overflow-y-auto" role="dialog" tabindex="-1" aria-labelledby="distribute-supply-label-{{ $item->supply_id }}">
                <div class="m-3 flex min-h-[calc(100%-1.5rem)] items-center justify-center sm:mx-auto sm:w-full sm:max-w-lg">
                    <div class="flex w-full flex-col rounded-xl border border-[#e5e9e5] bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-[#edf0ed] px-6 py-4">
                            <h3 id="distribute-supply-label-{{ $item->supply_id }}" class="font-display text-lg font-bold">Distribusi Supplies</h3>
                            <button type="button" data-hs-overlay="#distribute-supply-{{ $item->supply_id }}" class="text-xl text-[#8a9790]">&times;</button>
                        </div>
                        <form method="POST" action="{{ route('supplies.distribute', $item->supply_id) }}" class="space-y-4 p-6">
                            @csrf
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kode Barang</label>
                                <input type="text" value="{{ $item->item_code }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 font-mono font-semibold text-[#183a34] outline-none cursor-not-allowed">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama Supplies</label>
                                <input type="text" value="{{ $item->name }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 font-semibold text-[#183a34] outline-none cursor-not-allowed">
                            </div>
                            <div class="flex items-center justify-between rounded-lg bg-[#f4f7f5] p-3 text-xs text-[#52796f]">
                                <span class="font-medium">Stok Tersedia Saat Ini:</span>
                                <span class="rounded bg-white px-2 py-1 font-bold text-[#183a34] shadow-sm border border-[#d9e4dd]">{{ $item->stock }} {{ $item->unit ?: 'item' }}</span>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="distribute-qty-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Jumlah Stok Didistribusikan</label>
                                    <input type="number" id="distribute-qty-{{ $item->supply_id }}" name="quantity" min="1" max="{{ max(1, (int)$item->stock) }}" value="1" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                </div>
                                <div>
                                    <label for="distribute-unit-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Satuan</label>
                                    <select id="distribute-unit-{{ $item->supply_id }}" name="unit" required class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                        <option value="Satuan">Satuan</option>
                                        <option value="Box">Box</option>
                                        <option value="Rol">Rol</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="distribute-dept-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Departemen Tujuan</label>
                                <select id="distribute-dept-{{ $item->supply_id }}" name="department_id" onchange="filterEmployeesByDepartment(this, 'distribute-emp-{{ $item->supply_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                    <option value="">Pilih departemen (opsional)</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}">{{ $department->code ? $department->code . ' - ' : '' }}{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="distribute-emp-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Penerima</label>
                                <select id="distribute-emp-{{ $item->supply_id }}" name="employee_id" onchange="syncDepartmentFromEmployee(this, 'distribute-dept-{{ $item->supply_id }}')" class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                                    <option value="">Pilih penerima (karyawan)</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" data-department-id="{{ $employee->department_id }}">{{ $employee->name }}{{ $employee->employee_number ? ' (' . $employee->employee_number . ')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="distribute-date-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Tanggal Distribusi</label>
                                <input type="date" id="distribute-date-{{ $item->supply_id }}" name="distribution_date" value="{{ date('Y-m-d') }}" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                            </div>
                            <div>
                                <label for="distribute-notes-{{ $item->supply_id }}" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Catatan</label>
                                <textarea id="distribute-notes-{{ $item->supply_id }}" name="notes" rows="2" placeholder="Catatan distribusi supplies..." class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></textarea>
                            </div>
                            <div class="flex justify-end gap-3 border-t border-[#edf0ed] pt-4">
                                <button type="button" data-hs-overlay="#distribute-supply-{{ $item->supply_id }}" class="rounded-lg border border-[#d9e4dd] px-4 py-2.5 text-sm font-semibold text-[#67756e]">Batal</button>
                                <button type="submit" @disabled($item->stock <= 0) class="rounded-lg bg-[#168c85] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0f716c] disabled:opacity-50 disabled:cursor-not-allowed">Distribusi Supplies</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <script>
        function handleRelocateDepartmentChange(deptSelect, empContainerId, empSelectId) {
            const val = deptSelect ? String(deptSelect.value || '').trim() : '';
            const container = document.getElementById(empContainerId);
            const empSelect = document.getElementById(empSelectId);
            if (!container || !empSelect) return;

            if (val === 'storage_it') {
                container.classList.add('hidden');
                empSelect.removeAttribute('required');
                empSelect.value = '';
            } else {
                container.classList.remove('hidden');
                empSelect.setAttribute('required', 'required');
                filterEmployeesByDepartment(deptSelect, empSelectId);
            }
        }

        function filterEmployeesByDepartment(deptSelect, empSelectId) {
            const deptId = deptSelect ? String(deptSelect.value || '').trim() : '';
            const empSelect = document.getElementById(empSelectId);
            if (!empSelect) return;

            if (!empSelect._originalOptions) {
                empSelect._originalOptions = Array.from(empSelect.options).map(function (opt) {
                    return {
                        value: opt.value,
                        text: opt.textContent,
                        deptId: opt.getAttribute('data-department-id') ? String(opt.getAttribute('data-department-id')).trim() : null
                    };
                });
            }

            const currentVal = String(empSelect.value || '');
            empSelect.innerHTML = '';

            let matchCount = 0;
            let currentStillValid = false;

            empSelect._originalOptions.forEach(function (optData) {
                const isPlaceholder = !optData.value;
                const matchesDept = !deptId || (optData.deptId && optData.deptId === deptId);

                if (isPlaceholder || matchesDept) {
                    if (!isPlaceholder) matchCount++;
                    const opt = document.createElement('option');
                    opt.value = optData.value;
                    opt.textContent = optData.text;
                    if (optData.deptId) {
                        opt.setAttribute('data-department-id', optData.deptId);
                    }
                    if (optData.value && optData.value === currentVal && matchesDept) {
                        opt.selected = true;
                        currentStillValid = true;
                    }
                    empSelect.appendChild(opt);
                }
            });

            if (!currentStillValid) {
                empSelect.value = '';
            }

            if (deptId && matchCount === 0) {
                const noOpt = document.createElement('option');
                noOpt.value = '';
                noOpt.disabled = true;
                noOpt.textContent = '(Tidak ada karyawan di departemen ini)';
                empSelect.appendChild(noOpt);
            }
        }

        function syncDepartmentFromEmployee(empSelect, deptSelectId) {
            if (!empSelect) return;
            const selectedOption = empSelect.options[empSelect.selectedIndex];
            const deptId = selectedOption && selectedOption.getAttribute('data-department-id') ? String(selectedOption.getAttribute('data-department-id')).trim() : null;
            if (deptId) {
                const deptSelect = document.getElementById(deptSelectId);
                if (deptSelect && String(deptSelect.value) !== deptId) {
                    deptSelect.value = deptId;
                    filterEmployeesByDepartment(deptSelect, empSelect.id);
                    empSelect.value = selectedOption.value;
                }
            }
        }
    </script>
</x-layouts.app>
