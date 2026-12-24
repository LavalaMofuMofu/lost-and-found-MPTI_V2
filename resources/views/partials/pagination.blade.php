@if ($paginator->hasPages())
<nav aria-label="Halaman" class="mt-10 flex items-center justify-between gap-4">
    @if ($paginator->onFirstPage()) <span class="btn-soft opacity-40"><x-icon name="back"/><span class="sr-only">Sebelumnya</span></span>
    @else <a class="btn-soft" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="back"/><span class="sr-only">Sebelumnya</span></a> @endif
    <span class="text-sm text-soft">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages()) <a class="btn-soft" href="{{ $paginator->nextPageUrl() }}" rel="next"><x-icon name="next"/><span class="sr-only">Berikutnya</span></a>
    @else <span class="btn-soft opacity-40"><x-icon name="next"/><span class="sr-only">Berikutnya</span></span> @endif
</nav>
@endif
