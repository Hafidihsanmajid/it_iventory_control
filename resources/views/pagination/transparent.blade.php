@php
    $total = $paginator->total();
    $firstItem = $paginator->firstItem() ?? 0;
    $lastItem = $paginator->lastItem() ?? 0;
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3.5 border-t border-[#edf0ed] bg-transparent text-xs text-[#67756e]">
    <div>
        @if ($total > 0)
            <span>Menampilkan <span class="font-semibold text-[#183a34]">{{ $firstItem }}</span> - <span class="font-semibold text-[#183a34]">{{ $lastItem }}</span> dari <span class="font-semibold text-[#183a34]">{{ $total }}</span> data ({{ $paginator->perPage() }} per halaman)</span>
        @else
            <span>0 data</span>
        @endif
    </div>

    <nav role="navigation" aria-label="Pagination" class="inline-flex items-center gap-1 bg-transparent">
        {{-- Tombol Previous --}}
        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg text-xs font-medium text-[#a0aaa5] bg-transparent cursor-not-allowed select-none">
                <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Prev
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg text-xs font-medium text-[#183a34] bg-transparent hover:bg-[#183a34]/10 transition">
                <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Prev
            </a>
        @endif

        {{-- Page Numbers / Elements --}}
        @php
            $hasNumericLink = false;
        @endphp
        @foreach ($elements as $element)
            {{-- "Three Dots" Separator --}}
            @if (is_string($element))
                <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 text-xs text-[#a0aaa5] bg-transparent select-none">{{ $element }}</span>
            @endif

            {{-- Array Of Links --}}
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @php $hasNumericLink = true; @endphp
                    @if ($page == $currentPage)
                        <span aria-current="page" class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg text-xs font-bold text-[#183a34] bg-[#183a34]/10 border border-[#183a34]/20 select-none">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg text-xs font-medium text-[#67756e] bg-transparent hover:bg-[#183a34]/10 hover:text-[#183a34] transition">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if (! $hasNumericLink)
            <span aria-current="page" class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg text-xs font-bold text-[#183a34] bg-[#183a34]/10 border border-[#183a34]/20 select-none">
                1
            </span>
        @endif

        {{-- Tombol Next --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg text-xs font-medium text-[#183a34] bg-transparent hover:bg-[#183a34]/10 transition">
                Next
                <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        @else
            <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg text-xs font-medium text-[#a0aaa5] bg-transparent cursor-not-allowed select-none">
                Next
                <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </span>
        @endif
    </nav>
</div>

