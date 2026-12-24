<x-layout title="Cek tiket">
    <h1><span class="big-label block">Tiket</span><span class="big-value block">Cek statusnya</span></h1>
    <form method="post" action="{{ route('ticket.open') }}" class="mt-10 space-y-6">@csrf
        <x-input name="code" label="Nomor tiket" required placeholder="HLG-XXXXX atau CLM-XXXXX" autocapitalize="characters" autocomplete="off"/>
        <x-input name="token" label="Token" required autocapitalize="characters" autocomplete="off" hint="Token 8 karakter yang muncul setelah kamu mengirim laporan atau klaim."/>
        <button class="btn-ink w-full">Buka tiket</button>
    </form>
    @if ($recent)
        <h2 class="mt-12 text-lg font-bold">Dibuka di perangkat ini</h2>
        <ul class="mt-3">@foreach ($recent as $c)<li><a class="row-link justify-between font-semibold" href="{{ route('ticket.show', $c) }}">{{ $c }}<x-icon name="next" class="h-5 w-5 text-soft"/></a></li>@endforeach</ul>
    @endif
</x-layout>
