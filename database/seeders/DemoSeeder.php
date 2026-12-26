<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Models\Location;
use App\Models\LostReport;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\MatchingService;
use App\Support\Ticket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Seluruh nama, nomor, dan barang di sini fiktif. Sumber foto barang: foto/SUMBER.md. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $officer = User::where('email', 'satpam.ft@lostfound.test')->first();
        // judul, kategori, warna, merek, deskripsi, ciri rahasia, lokasi, pos, hari lalu, status, gambar
        $rows = [
            ['Dompet kulit cokelat', 'Dompet', 'cokelat', null, 'Dompet lipat, ada jahitan putih di tepi', 'Ada foto dua anak kecil dan kartu perpustakaan sekolah', 'Kantin FT', 'Pos FT', 1, 'AVAILABLE', 'wallet'],
            ['Botol minum biru', 'Botol dan alat makan', 'biru', 'Lock n Lock', 'Tumbler 500 ml dengan stiker gunung', 'Dasar botol ditulisi huruf R', 'Laboratorium Komputer FT', 'Pos FT', 2, 'AVAILABLE', 'bottle'],
            ['Kunci motor dengan gantungan kayu', 'Kunci', 'hitam', 'Honda', 'Satu kunci motor dan satu kunci kecil', 'Gantungan kayu berukir angka 7', 'Parkiran FT', 'Pos FT', 1, 'AVAILABLE', 'key'],
            ['Tas ransel hitam', 'Tas', 'hitam', 'Eiger', 'Ransel laptop, tali kiri sudah dijahit ulang', 'Di kantong depan ada kalkulator dan kotak pensil hijau', 'Gedung Kuliah Bersama', 'Pos Rektorat', 4, 'AVAILABLE', 'bag'],
            ['Earphone nirkabel putih', 'Gawai dan elektronik', 'putih', null, 'Lengkap dengan kotak pengisi daya', 'Nama perangkat di bluetooth: PutihTulang', 'Perpustakaan Pusat', 'Pos Rektorat', 3, 'AVAILABLE', 'buds'],
            ['Payung lipat hijau', 'Lainnya', 'hijau', null, 'Payung lipat tiga, gagang hitam', null, 'Selasar FISIP', 'Pos FISIP', 6, 'AVAILABLE', 'umbrella'],
            ['Buku catatan bergaris', 'Alat tulis dan buku', 'merah', null, 'Sampul merah, sebagian besar berisi catatan statistika', null, 'Gedung FMIPA', 'Pos FMIPA', 8, 'AVAILABLE', 'book'],
            ['Jam tangan tali kulit', 'Perhiasan dan jam', 'cokelat', 'Casio', 'Jarum masih berjalan', 'Bagian belakang tergores membentuk huruf V', 'Masjid kampus', 'Pos Gerbang Utama', 5, 'AVAILABLE', 'watch'],
            ['Kacamata bingkai hitam', 'Lainnya', 'hitam', null, 'Dalam kotak abu-abu', null, 'Gedung FEB', 'Pos FEB', 10, 'AVAILABLE', 'glasses'],
            ['Flashdisk merah', 'Gawai dan elektronik', 'merah', 'SanDisk', 'Kapasitas 32 GB', 'Isi folder bernama PRAKTIKUM-3', 'Laboratorium Komputer FT', 'Pos FT', 0, 'PENDING_DROP_OFF', 'usb'],
            ['Jaket abu-abu', 'Pakaian', 'abu-abu', null, 'Jaket dengan tudung, ukuran L', 'Saku dalam berisi struk fotokopi', 'Kantin FT', 'Pos FT', 80, 'AVAILABLE', 'jacket'],
            ['Topi hitam polos', 'Pakaian', 'hitam', null, 'Topi bisbol', null, 'Gelanggang olahraga', 'Pos FT', 100, 'EXPIRED', 'cap'],
            ['Kotak bekal kuning', 'Botol dan alat makan', 'kuning', null, 'Dua susun', null, 'Kantin FT', 'Pos FT', 95, 'EXPIRED', 'box'],
        ];
        foreach ([[12, 'Kartu mahasiswa', 'Kartu dan dokumen', 'putih'], [20, 'Pengisi daya laptop', 'Gawai dan elektronik', 'hitam'], [27, 'Dompet kain', 'Dompet', 'biru'], [41, 'Kunci loker', 'Kunci', 'silver'], [55, 'Mouse nirkabel', 'Gawai dan elektronik', 'abu-abu'], [70, 'Tas kain', 'Tas', 'krem'], [84, 'Botol minum', 'Botol dan alat makan', 'putih'], [118, 'Kalkulator', 'Gawai dan elektronik', 'hitam']] as [$d, $t, $c, $w]) {
            $rows[] = [$t, $c, $w, null, null, 'Ciri contoh', 'Gedung FT', 'Pos FT', $d, 'RETURNED', null];
        }
        foreach ($rows as [$title, $cat, $color, $brand, $desc, $hidden, $loc, $pos, $days, $status, $art]) {
            $at = now()->subDays($days)->subHours(3);
            $received = $status !== 'PENDING_DROP_OFF';
            $item = FoundItem::create([
                'code' => Ticket::code('TMU', FoundItem::class),
                'drop_off_token' => Ticket::digits(fn ($t) => FoundItem::where('drop_off_token', $t)->exists()),
                'category_id' => Category::where('name', $cat)->value('id'),
                'location_id' => Location::where('name', $loc)->value('id'),
                'drop_point_id' => DropPoint::where('name', $pos)->value('id'),
                'title' => $title, 'description' => $desc, 'brand' => $brand, 'color' => $color, 'found_at' => $at,
                'status' => $status, 'hidden_attributes' => $hidden, 'finder_name' => 'Penemu Contoh',
                'storage_rack' => $received ? chr(65 + $days % 4).(1 + $days % 6) : null,
                'received_by' => $received ? $officer->id : null,
                'received_at' => $received ? $at->copy()->addHour() : null,
                'expires_at' => $received ? $at->copy()->addDays(90) : null,
            ]);
            if ($art) {
                $path = "items/contoh-{$art}.jpg";
                $photo = __DIR__."/foto/{$art}.jpg";
                Storage::disk('public')->put($path, is_file($photo) ? file_get_contents($photo) : DemoArt::render($art, $color));
                $item->photos()->create(['path' => $path]);
            }
        }

        foreach ([
            ['Dompet cokelat', 'Dompet', 'cokelat', 'Dompet lipat kulit, jahitan putih', 'Gedung FT', 2, 'Dina Contoh'],
            ['Kunci motor Honda', 'Kunci', 'hitam', 'Ada gantungan kayu dan kunci kecil', 'Parkiran FT', 1, 'Raka Contoh'],
            ['Jam tangan Casio', 'Perhiasan dan jam', 'cokelat', 'Tali kulit', 'Masjid kampus', 5, 'Sari Contoh'],
            ['Laptop abu-abu', 'Gawai dan elektronik', 'abu-abu', 'Layar 14 inci', 'Gedung FH', 33, 'Bimo Contoh'],
            ['Buku statistika', 'Alat tulis dan buku', 'biru', null, 'Gedung FKIP', 62, 'Lia Contoh'],
        ] as [$title, $cat, $color, $desc, $loc, $days, $name]) {
            $report = LostReport::create([
                'code' => Ticket::code('HLG', LostReport::class), 'access_token_hash' => hash('sha256', Ticket::token()),
                'category_id' => Category::where('name', $cat)->value('id'), 'last_location_id' => Location::where('name', $loc)->value('id'),
                'title' => $title, 'description' => $desc, 'color' => $color, 'lost_at' => now()->subDays($days)->subHours(6),
                'contact_name' => $name, 'contact_info' => '081200000000',
            ]);
            app(MatchingService::class)->runForReport($report);
        }

        $claims = app(ClaimService::class);
        $bottle = FoundItem::where('title', 'Botol minum biru')->first();
        $claims->submit($bottle, ['claimant_name' => 'Tomi Contoh', 'claimant_contact' => '081200000001', 'claimed_attributes' => 'Di dasar botol ada tulisan huruf R pakai spidol']);
    }
}
