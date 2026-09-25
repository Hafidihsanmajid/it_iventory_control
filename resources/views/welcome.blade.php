<x-layouts.app title="Dashboard">
    <div class="mx-auto max-w-[1400px]">
        <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[.16em] text-[#e17043]">Overview</p>
                <h1 class="font-display text-3xl font-bold tracking-[-.04em] text-[#17221f] lg:text-4xl">Dashboard</h1>
                <p class="mt-2 text-sm text-[#7d8982]">Selamat datang, {{ auth()->user()->name }}. Berikut ringkasan inventaris Anda.</p>
            </div>
            <div class="flex items-center gap-2 text-xs text-[#8a9790]"><span class="size-2 rounded-full bg-[#67ad79]"></span> Data tersinkronisasi</div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-[#7d8982]">Inventaris aset</p>
                        <p class="text-[11px] text-[#a0aaa5]">Fix Aset &amp; Storage IT</p>
                    </div>
                    <span class="grid size-9 place-items-center rounded-lg bg-[#fff0e9] text-[#e17043]">▣</span>
                </div>
                <div class="mt-4 grid grid-cols-2 divide-x divide-[#edf0ed]">
                    <div class="pr-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#168c85]">Aset Aktif</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#183a34] sm:text-3xl">{{ $activeAssetCount }}</p>
                        <p class="mt-1 text-[11px] text-[#287642]">Fix Aset</p>
                    </div>
                    <div class="pl-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#7d8982]">Total Aset</p>
                        <p class="mt-1 font-display text-2xl font-bold text-[#183a34] sm:text-3xl">{{ $totalAssetCount }}</p>
                        <p class="mt-1 text-[11px] text-[#8a9790]">+ Storage IT ({{ $storageAssetCount }})</p>
                    </div>
                </div>
            </div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><p class="text-xs font-medium text-[#7d8982]">Jenis supplies</p><span class="grid size-9 place-items-center rounded-lg bg-[#e8f5f2] text-[#168c85]">◈</span></div><p class="mt-5 font-display text-3xl font-bold">{{ $supplyCount }}</p><p class="mt-2 text-xs text-[#67ad79]">Item tersedia</p></div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><p class="text-xs font-medium text-[#7d8982]">Stok supplies</p><span class="grid size-9 place-items-center rounded-lg bg-[#fff8df] text-[#c69d16]">◌</span></div><p class="mt-5 font-display text-3xl font-bold">{{ $stockCount }}</p><p class="mt-2 text-xs text-[#7d8982]">Total unit tersimpan</p></div>
            <div class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm"><div class="flex items-start justify-between"><p class="text-xs font-medium text-[#7d8982]">Lokasi</p><span class="grid size-9 place-items-center rounded-lg bg-[#edf0f8] text-[#586b9b]">⌖</span></div><p class="mt-5 font-display text-3xl font-bold">{{ $locationCount }}</p><p class="mt-2 text-xs text-[#7d8982]">Lokasi penyimpanan</p></div>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(300px,.8fr)]">
            <section class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm lg:p-6">
                <div class="flex items-start justify-between"><div><h2 class="font-display text-lg font-bold">Aktivitas inventaris</h2><p class="mt-1 text-xs text-[#8a9790]">Ringkasan data berdasarkan kategori</p></div><span class="rounded-md bg-[#f5f7f5] px-2.5 py-1 text-xs text-[#7d8982]">Saat ini</span></div>
                <div class="mt-8 space-y-5">
                    <div>
                        <div class="mb-2 flex justify-between text-xs">
                            <span class="font-medium">Aset aktif (Fix Aset)</span>
                            <span class="text-[#8a9790]">{{ $activeAssetCount }} dari {{ $totalAssetCount }} total aset</span>
                        </div>
                        <div class="h-2 rounded-full bg-[#edf1ed]">
                            <div class="h-2 rounded-full bg-[#e17043]" style="width: {{ $totalAssetCount > 0 ? min(100, round(($activeAssetCount / $totalAssetCount) * 100)) : 0 }}%"></div>
                        </div>
                    </div>
                    <div><div class="mb-2 flex justify-between text-xs"><span class="font-medium">Supplies tersedia</span><span class="text-[#8a9790]">{{ $supplyCount }} jenis</span></div><div class="h-2 rounded-full bg-[#edf1ed]"><div class="h-2 w-[54%] rounded-full bg-[#168c85]"></div></div></div>
                    <div><div class="mb-2 flex justify-between text-xs"><span class="font-medium">Lokasi aktif</span><span class="text-[#8a9790]">{{ $activeLocationCount }} lokasi</span></div><div class="h-2 rounded-full bg-[#edf1ed]"><div class="h-2 w-[86%] rounded-full bg-[#e5d36c]"></div></div></div>
                </div>
            </section>
            <section class="rounded-xl border border-[#e5e9e5] bg-white p-5 shadow-sm lg:p-6"><h2 class="font-display text-lg font-bold">Akses cepat</h2><p class="mt-1 text-xs text-[#8a9790]">Kelola data inventaris</p><div class="mt-6 space-y-3"><a href="{{ route('assets.index') }}" class="flex items-center justify-between rounded-lg border border-[#edf0ed] p-3 text-sm transition hover:border-[#e17043] hover:bg-[#fffaf7]"><span class="flex items-center gap-3"><span class="grid size-8 place-items-center rounded-lg bg-[#fff0e9] text-[#e17043]">▣</span>Aset</span><span class="text-[#a0aaa5]">→</span></a><a href="{{ route('supplies.index') }}" class="flex items-center justify-between rounded-lg border border-[#edf0ed] p-3 text-sm transition hover:border-[#168c85] hover:bg-[#f7fcfb]"><span class="flex items-center gap-3"><span class="grid size-8 place-items-center rounded-lg bg-[#e8f5f2] text-[#168c85]">◈</span>Supplies</span><span class="text-[#a0aaa5]">→</span></a></div></section>
        </div>
    </div>
</x-layouts.app>
