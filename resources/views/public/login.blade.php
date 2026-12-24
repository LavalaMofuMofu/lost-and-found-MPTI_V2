<x-layout title="Masuk petugas">
    <h1><span class="big-label block">Petugas</span><span class="big-value block">Masuk</span></h1>
    <p class="mt-4 text-soft">Khusus satpam, pimpinan, dan admin. Mahasiswa dan dosen tidak perlu akun.</p>
    <form method="post" action="{{ route('login.store') }}" class="mt-8 space-y-6">@csrf
        <x-input name="email" label="Email" type="email" required autocomplete="username"/>
        <x-input name="password" label="Kata sandi" type="password" required autocomplete="current-password"/>
        <button class="btn-ink w-full">Masuk</button>
    </form>
</x-layout>
