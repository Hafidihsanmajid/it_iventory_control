<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Administrasi</p>
            <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#7d8982]">Kelola pengaturan dan administrasi sistem inventory.</p>
        </div>

        @if (session('success'))<div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="mb-5 rounded-lg border border-[#f1c7bb] bg-[#fff4f0] px-4 py-3 text-sm text-[#b34d38]">{{ $errors->first() }}</div>@endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr]">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-6 shadow-sm">
            <h2 class="font-display text-lg font-bold">Input Kategori Aset</h2>
                <form method="POST" action="{{ route('asset-categories.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div><label for="code" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kode Kategori</label><input id="code" name="code" value="{{ old('code', $nextAssetCategoryCode ?? 'kset-001') }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 text-sm font-mono font-semibold text-[#183a34] outline-none cursor-not-allowed"></div>
                    <div><label for="name" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama Kategori</label><input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Laptop" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></div>
                    <div><label for="description" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Deskripsi</label><textarea id="description" name="description" rows="3" placeholder="Keterangan kategori" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">{{ old('description') }}</textarea></div>
                    <button type="submit" class="w-full rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c85d35]">Simpan Kategori Aset</button>
                </form>
            </div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="border-b border-[#edf0ed] p-6"><h2 class="font-display text-lg font-bold">Daftar Kategori Aset</h2></div>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kode</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Kategori</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Deskripsi</th></tr></thead><tbody class="divide-y divide-[#f0f2ef]"><tr class="hidden"></tr>@forelse ($categories as $category)<tr><td class="px-5 py-4 text-sm font-semibold">{{ $category->code }}</td><td class="px-5 py-4 text-sm">{{ $category->name }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $category->description ?: '-' }}</td></tr>@empty<tr><td colspan="3" class="px-5 py-8 text-center text-sm text-[#8a9790]">Belum ada kategori aset.</td></tr>@endforelse</tbody></table></div>
                {{ $categories->links('pagination.transparent') }}
            </div>
        </div>

        <div class="my-8 flex items-center gap-4"><div class="h-px flex-1 bg-[#dfe7e1]"></div><span class="text-xs font-bold uppercase tracking-[.16em] text-[#9aa7a1]">Kategori Supplies</span><div class="h-px flex-1 bg-[#dfe7e1]"></div></div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr]">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold">Input Kategori Supplies</h2>
                <form method="POST" action="{{ route('supply-categories.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div><label for="supply-code" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kode Kategori</label><input id="supply-code" name="code" value="{{ old('code', $nextSupplyCategoryCode ?? 'kasu-001') }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 text-sm font-mono font-semibold text-[#183a34] outline-none cursor-not-allowed"></div>
                    <div><label for="supply-name" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama Kategori</label><input id="supply-name" name="name" value="{{ old('name') }}" placeholder="Contoh: Alat Tulis Kantor" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></div>
                    <div><label for="supply-description" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Deskripsi</label><textarea id="supply-description" name="description" rows="3" placeholder="Keterangan kategori" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">{{ old('description') }}</textarea></div>
                    <button type="submit" class="w-full rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c85d35]">Simpan Kategori Supplies</button>
                </form>
            </div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="border-b border-[#edf0ed] p-6"><h2 class="font-display text-lg font-bold">Daftar Kategori Supplies</h2></div>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kode</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Kategori</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Deskripsi</th></tr></thead><tbody class="divide-y divide-[#f0f2ef]"><tr class="hidden"></tr>@forelse ($supplyCategories as $category)<tr><td class="px-5 py-4 text-sm font-semibold">{{ $category->code }}</td><td class="px-5 py-4 text-sm">{{ $category->name }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $category->description ?: '-' }}</td></tr>@empty<tr><td colspan="3" class="px-5 py-8 text-center text-sm text-[#8a9790]">Belum ada kategori supplies.</td></tr>@endforelse</tbody></table></div>
                {{ $supplyCategories->links('pagination.transparent') }}
            </div>
        </div>

        <div class="my-8 flex items-center gap-4"><div class="h-px flex-1 bg-[#dfe7e1]"></div><span class="text-xs font-bold uppercase tracking-[.16em] text-[#9aa7a1]">Departemen</span><div class="h-px flex-1 bg-[#dfe7e1]"></div></div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr]">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold">Input Departemen</h2>
                <form method="POST" action="{{ route('departments.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div><label for="department-code" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kode Departemen</label><input id="department-code" name="code" value="{{ old('code', $nextDepartmentCode ?? 'dept-001') }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 text-sm font-mono font-semibold text-[#183a34] outline-none cursor-not-allowed"></div>
                    <div><label for="department-name" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama Departemen</label><input id="department-name" name="name" value="{{ old('name') }}" placeholder="Contoh: Human Resources" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></div>
                    <button type="submit" class="w-full rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c85d35]">Simpan Departemen</button>
                </form>
            </div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="border-b border-[#edf0ed] p-6"><h2 class="font-display text-lg font-bold">Daftar Departemen</h2></div>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="w-14 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th><th class="w-36 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kode Departemen</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Departemen</th></tr></thead><tbody class="divide-y divide-[#f0f2ef]"><tr class="hidden"></tr>@forelse ($departments as $index => $department)<tr><td class="px-5 py-4 text-sm text-[#8a9790]">{{ $departments->firstItem() + $index }}</td><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $department->code ?: '-' }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $department->name }}</td></tr>@empty<tr><td colspan="3" class="px-5 py-8 text-center text-sm text-[#8a9790]">Belum ada departemen.</td></tr>@endforelse</tbody></table></div>
                {{ $departments->links('pagination.transparent') }}
            </div>
        </div>

        <div class="my-8 flex items-center gap-4"><div class="h-px flex-1 bg-[#dfe7e1]"></div><span class="text-xs font-bold uppercase tracking-[.16em] text-[#9aa7a1]">Data Karyawan</span><div class="h-px flex-1 bg-[#dfe7e1]"></div></div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr]">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold">Input Data Karyawan</h2>
                <form method="POST" action="{{ route('employees.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label for="employee-user-id" class="mb-1.5 block text-xs font-semibold text-[#67756e]">User ID</label>
                        <input id="employee-user-id" name="user_id" value="{{ old('user_id') }}" placeholder="Contoh: USR-001" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                    </div>
                    <div>
                        <label for="employee-name" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama</label>
                        <input id="employee-name" name="name" value="{{ old('name') }}" placeholder="Contoh: Ahmad Dahlan" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                    </div>
                    <div>
                        <label for="employee-email" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Email</label>
                        <input id="employee-email" name="email" type="email" value="{{ old('email') }}" placeholder="Contoh: ahmad@example.com" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                    </div>
                    <div>
                        <label for="employee-department" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Departemen</label>
                        <select id="employee-department" name="department_id" required class="block w-full rounded-lg border border-[#d9e4dd] bg-white px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                            <option value="">Pilih Departemen</option>
                            @foreach (($allDepartments ?? $departments) as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->code ? $dept->code . ' - ' : '' }}{{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="employee-phone" class="mb-1.5 block text-xs font-semibold text-[#67756e]">No. Telepon</label>
                        <input id="employee-phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="Contoh: 08123456789" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c85d35]">Simpan Data Karyawan</button>
                </form>
            </div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="border-b border-[#edf0ed] p-6">
                    <h2 class="font-display text-lg font-bold">Daftar Data Karyawan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#edf0ed]">
                        <thead class="bg-[#fafbfa]">
                            <tr>
                                <th class="w-12 px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No.</th>
                                <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">User ID</th>
                                <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama</th>
                                <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Email</th>
                                <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Departemen</th>
                                <th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">No. Telepon</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f0f2ef]">
                            <tr class="hidden"></tr>
                            @forelse ($employees as $index => $employee)
                                <tr class="hover:bg-[#fbfcfb]">
                                    <td class="px-5 py-4 text-sm text-[#8a9790]">{{ $employees->firstItem() + $index }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold font-mono text-[#183a34]">{{ $employee->employee_number }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm font-medium text-[#183a34]">{{ $employee->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $employee->email ?: '-' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">
                                        @if ($employee->department_code)
                                            <span class="inline-flex items-center rounded-md bg-[#eef5f1] px-2 py-0.5 text-xs font-medium text-[#183a34]">{{ $employee->department_code }}</span>
                                            <span class="ml-1 text-xs text-[#8a9790]">({{ $employee->department_name }})</span>
                                        @else
                                            {{ $employee->department_name ?: '-' }}
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-sm text-[#67756e]">{{ $employee->phone ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-[#8a9790]">Belum ada data karyawan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $employees->links('pagination.transparent') }}
            </div>
        </div>

    </div>
</x-layouts.app>
