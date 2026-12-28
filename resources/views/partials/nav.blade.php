@php
$user = auth()->user();
$links = match ($user?->role) {
    'satpam' => [['staff.dashboard', 'grid', 'Pos'], ['staff.items', 'box', 'Barang', ['staff.item']], ['staff.matches', 'link', 'Cocokkan', ['staff.match']], ['staff.claims', 'ticket', 'Klaim', ['staff.claim', 'staff.claim.receipt']], ['guide', 'book', 'Panduan']],
    'pimpinan' => [['admin.dashboard', 'chart', 'Pantau'], ['catalog', 'grid', 'Katalog', ['item.show']], ['guide', 'book', 'Panduan']],
    'admin' => [['staff.dashboard', 'grid', 'Pos'], ['staff.items', 'box', 'Barang', ['staff.item']], ['staff.claims', 'ticket', 'Klaim', ['staff.claim', 'staff.claim.receipt']], ['staff.matches', 'link', 'Cocokkan', ['staff.match']], ['admin.dashboard', 'chart', 'Pantau', ['admin.retention', 'admin.users', 'admin.master', 'admin.audit', 'admin.qr']]],
    default => [['catalog', 'grid', 'Katalog', ['item.show', 'claim.create']], ['report', 'plus', 'Lapor', ['found.create', 'lost.create', 'report.done', 'pos.show']], ['ticket', 'ticket', 'Tiket', ['ticket.show']], ['guide', 'book', 'Panduan'], ['login', 'user', 'Petugas']],
};
$count = count($links) + ($user ? 1 : 0);
@endphp
<nav aria-label="Menu utama" class="no-print fixed inset-x-0 bottom-0 z-40 flex justify-center px-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
    <div class="flex w-full {{ $count >= 6 ? 'max-w-lg' : 'max-w-md' }} items-center gap-1 rounded-full border border-line bg-white/95 p-1.5 shadow-float backdrop-blur">
        @foreach ($links as $l)
            @php $on = request()->routeIs($l[0], ...($l[3] ?? [])); @endphp
            <a href="{{ route($l[0]) }}" @if ($on) aria-current="page" @endif
               class="flex min-h-[54px] min-w-0 flex-1 flex-col items-center justify-center gap-0.5 rounded-full px-1 {{ $count >= 6 ? 'text-[11px] sm:text-xs' : 'text-xs' }} font-semibold transition-colors {{ $on ? 'bg-mist text-ink' : 'text-soft hover:text-ink' }}">
                <x-icon :name="$l[1]" class="h-[22px] w-[22px]"/>{{ $l[2] }}
            </a>
        @endforeach
        @if ($user)
            <form method="post" action="{{ route('logout') }}" class="min-w-0 flex-1">@csrf
                <button class="flex min-h-[54px] w-full flex-col items-center justify-center gap-0.5 rounded-full px-1 {{ $count >= 6 ? 'text-[11px] sm:text-xs' : 'text-xs' }} font-semibold text-soft hover:text-ink"><x-icon name="exit" class="h-[22px] w-[22px]"/>Keluar</button>
            </form>
        @endif
    </div>
</nav>
