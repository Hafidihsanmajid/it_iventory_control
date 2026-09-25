<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1100px]">
        <div class="mb-8">
            <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Data Barang</p>
            <h1 class="font-display text-3xl font-bold tracking-[-.04em] lg:text-4xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-[#7d8982]">Tambahkan dan kelola kategori aset yang digunakan pada data aset.</p>
        </div>

        @if (session('success'))<div class="mb-5 rounded-lg border border-[#cce8d4] bg-[#effaf1] px-4 py-3 text-sm font-medium text-[#287642]">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="mb-5 rounded-lg border border-[#f1c7bb] bg-[#fff4f0] px-4 py-3 text-sm text-[#b34d38]">{{ $errors->first() }}</div>@endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr]">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold">Tambah Kategori Aset</h2>
                <form method="POST" action="{{ route('asset-categories.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div><label for="code" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Kode Kategori</label><input id="code" name="code" value="{{ old('code', $nextAssetCategoryCode ?? 'kset-001') }}" readonly class="block w-full rounded-lg border border-[#d9e4dd] bg-[#f8faf8] px-3 py-2.5 text-sm font-mono font-semibold text-[#183a34] outline-none cursor-not-allowed"></div>
                    <div><label for="name" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Nama Kategori</label><input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Laptop" required class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10"></div>
                    <div><label for="description" class="mb-1.5 block text-xs font-semibold text-[#67756e]">Deskripsi</label><textarea id="description" name="description" rows="3" placeholder="Keterangan kategori" class="block w-full rounded-lg border border-[#d9e4dd] px-3 py-2.5 text-sm outline-none focus:border-[#183a34] focus:ring-2 focus:ring-[#183a34]/10">{{ old('description') }}</textarea></div>
                    <button type="submit" class="w-full rounded-lg bg-[#e17043] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#c85d35]">Simpan Kategori</button>
                </form>
            </div>

            <div class="rounded-xl border border-[#e5e9e5] bg-white shadow-sm">
                <div class="border-b border-[#edf0ed] p-6"><h2 class="font-display text-lg font-bold">Daftar Kategori Aset</h2></div>
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#edf0ed]"><thead class="bg-[#fafbfa]"><tr><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Kode</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Nama Kategori</th><th class="px-5 py-3 text-left text-[10px] font-bold uppercase tracking-[.12em] text-[#8a9790]">Deskripsi</th></tr></thead><tbody class="divide-y divide-[#f0f2ef]"><tr class="hidden"></tr>@forelse ($categories as $category)<tr class="hover:bg-[#fbfcfb]"><td class="whitespace-nowrap px-5 py-4 text-sm font-semibold">{{ $category->code }}</td><td class="whitespace-nowrap px-5 py-4 text-sm">{{ $category->name }}</td><td class="px-5 py-4 text-sm text-[#67756e]">{{ $category->description ?: '-' }}</td></tr>@empty<tr><td colspan="3" class="px-5 py-16 text-center text-sm text-[#8a9790]">Belum ada kategori aset.</td></tr>@endforelse</tbody></table></div>
            </div>
        </div>
    </div>
</x-layouts.app>
