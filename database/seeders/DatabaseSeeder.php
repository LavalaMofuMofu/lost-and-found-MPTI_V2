<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DropPoint;
use App\Models\Faculty;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faculties = [
            'FKIP' => ['Keguruan dan Ilmu Pendidikan', ['Gedung FKIP', 'Parkiran FKIP']],
            'FEB' => ['Ekonomi dan Bisnis', ['Gedung FEB', 'Kantin FEB']],
            'FH' => ['Hukum', ['Gedung FH']],
            'FISIP' => ['Ilmu Sosial dan Ilmu Politik', ['Gedung FISIP', 'Selasar FISIP']],
            'FAPERTA' => ['Pertanian', ['Gedung Faperta', 'Laboratorium Faperta']],
            'FT' => ['Teknik', ['Gedung FT', 'Laboratorium Komputer FT', 'Kantin FT', 'Parkiran FT']],
            'FAHUTAN' => ['Kehutanan', ['Gedung Fahutan']],
            'FPK' => ['Perikanan dan Kelautan', ['Gedung FPK']],
            'FMIPA' => ['Matematika dan IPA', ['Gedung FMIPA', 'Laboratorium FMIPA']],
            'FKIK' => ['Kedokteran dan Ilmu Kesehatan', ['Gedung FKIK']],
            'FKG' => ['Kedokteran Gigi', ['Gedung FKG']],
        ];
        // 13 pos: gerbang utama, rektorat, dan satu pos di setiap fakultas
        foreach (['Pos Gerbang Utama' => 'gerbang', 'Pos Rektorat' => 'rektorat'] as $name => $type) {
            DropPoint::create(['name' => $name, 'type' => $type, 'qr_token' => Str::random(20)]);
        }
        foreach ($faculties as $code => [$name, $locations]) {
            $f = Faculty::create(['code' => $code, 'name' => "Fakultas {$name}"]);
            DropPoint::create(['faculty_id' => $f->id, 'name' => "Pos {$code}", 'qr_token' => Str::random(20)]);
            foreach ($locations as $l) {
                Location::create(['faculty_id' => $f->id, 'name' => $l]);
            }
        }
        foreach (['Perpustakaan Pusat', 'Gedung Kuliah Bersama', 'Masjid kampus', 'Gelanggang olahraga', 'Rektorat'] as $l) {
            Location::create(['name' => $l]);
        }
        foreach ([['Gawai dan elektronik', true], ['Dompet', true], ['Kunci', true], ['Tas', true], ['Perhiasan dan jam', true], ['Kartu dan dokumen', false], ['Pakaian', false], ['Botol dan alat makan', false], ['Alat tulis dan buku', false], ['Lainnya', false]] as [$n, $v]) {
            Category::create(['name' => $n, 'is_valuable' => $v]);
        }

        $password = config('lostfound.demo_password') ?: env('SEED_PASSWORD') ?: 'DemoKelompok7';
        $ft = DropPoint::where('name', 'Pos FT')->value('id');
        foreach ([
            ['Admin Contoh', 'admin@lostfound.test', 'admin', null],
            ['Pimpinan Contoh', 'pimpinan@lostfound.test', 'pimpinan', null],
            ['Satpam FT Contoh', 'satpam.ft@lostfound.test', 'satpam', $ft],
            ['Satpam Rektorat Contoh', 'satpam.rektorat@lostfound.test', 'satpam', DropPoint::where('name', 'Pos Rektorat')->value('id')],
        ] as [$name, $email, $role, $pos]) {
            User::create(['name' => $name, 'email' => $email, 'role' => $role, 'drop_point_id' => $pos, 'password' => $password]);
        }
        $this->command?->info("Kata sandi semua akun contoh: {$password}");

        if (! app()->runningUnitTests()) {
            $this->call(DemoSeeder::class);
        }
    }
}
