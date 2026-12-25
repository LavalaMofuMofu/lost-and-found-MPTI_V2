<x-layout title="Masuk petugas">
    <h1><span class="big-label block">Petugas</span><span class="big-value block">Masuk</span></h1>
    <p class="mt-4 text-soft">Khusus satpam, pimpinan, dan admin. Mahasiswa dan dosen tidak perlu akun.</p>
    <form method="post" action="{{ route('login.store') }}" class="mt-8 space-y-6">@csrf
        <x-input name="email" label="Email" type="email" required autocomplete="username"/>
        <x-input name="password" label="Kata sandi" type="password" required autocomplete="current-password"/>
        <button class="btn-ink w-full">Masuk</button>
    </form>

    @php
        $demoPassword = config('lostfound.demo_password', 'DemoKelompok7');
        $demoAccounts = [
            ['role' => 'Admin', 'email' => 'admin@lostfound.test'],
            ['role' => 'Pimpinan', 'email' => 'pimpinan@lostfound.test'],
            ['role' => 'Satpam Pos FT', 'email' => 'satpam.ft@lostfound.test'],
            ['role' => 'Satpam Pos Rektorat', 'email' => 'satpam.rektorat@lostfound.test'],
        ];
    @endphp
    <section class="card mt-10 p-6" x-data="{ fill(email) { document.getElementById('email').value = email; document.getElementById('password').value = @js($demoPassword); } }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold">Akun demo</h2>
            <span class="chip tone-green font-mono">Kata sandi: {{ $demoPassword }}</span>
        </div>
        <p class="mt-2 text-sm text-soft">Klik salah satu akun di bawah untuk langsung mengisi form masuk.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($demoAccounts as $acc)
                <button type="button" @click="fill(@js($acc['email']))" class="w-full rounded-2xl border border-line bg-white p-4 text-left transition-colors hover:bg-mist">
                    <span class="block text-sm font-semibold text-ink">{{ $acc['role'] }}</span>
                    <span class="mt-1 block font-mono text-sm text-soft">{{ $acc['email'] }}</span>
                </button>
            @endforeach
        </div>
    </section>
</x-layout>
