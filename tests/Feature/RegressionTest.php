<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\LostReport;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Satu tes untuk setiap defect yang ditemukan, supaya tidak muncul lagi. */
class RegressionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_def02_laporan_tanpa_status_eksplisit_tetap_dicocokkan(): void
    {
        $this->availableItem();
        $report = LostReport::create([
            'code' => 'HLG-UJI02', 'access_token_hash' => str_repeat('0', 64), 'category_id' => $this->category('Dompet'),
            'last_location_id' => $this->location('Gedung FT'), 'title' => 'Dompet cokelat', 'color' => 'cokelat',
            'lost_at' => now()->subHours(8), 'contact_name' => 'Uji', 'contact_info' => '081200000000',
        ]);
        $this->assertSame(1, app(MatchingService::class)->runForReport($report));
    }

    #[Group('antarmuka')]
    public function test_def03_kandidat_yang_tidak_tayang_tidak_muncul_di_tiket(): void
    {
        $item = $this->availableItem();
        $this->post('/lapor/hilang', $this->lostPayload());
        $code = session('done')['code'];
        $item->update(['status' => 'EXPIRED']);
        $this->get("/tiket/{$code}")->assertOk()->assertDontSee('Dompet kulit cokelat')->assertSee('Belum ada yang mirip');
        $this->actingAs($this->staff('satpam.ft'))->get('/petugas/pencocokan')->assertSee('Tidak ada yang perlu ditinjau');
    }

    public function test_def04_laporan_orang_lain_dibuka_lagi_bila_barang_ternyata_milik_pengklaim_lain(): void
    {
        $item = $this->availableItem();
        $report = $this->lostReport();
        $this->actingAs($this->staff('satpam.ft'))->post('/petugas/pencocokan/'.$report->matches()->sole()->id, ['decision' => 'cocok']);
        auth()->logout();
        $this->flushSession();
        $this->post("/barang/{$item->code}/klaim", ['claimant_name' => 'Pemilik Lain', 'claimant_contact' => '081299999999', 'claimed_attributes' => 'Ada foto dua anak kecil']);
        $claim = Claim::sole();
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'terima']);
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()]);
        $this->assertSame('OPEN', $report->fresh()->status);
    }

    public function test_def05_error_api_tidak_membuka_isi_kode(): void
    {
        config(['app.debug' => false]);
        $r = $this->getJson('/api/v1/lost-reports/HLG-XXXXX')->assertNotFound();
        $this->assertSame(['message'], array_keys($r->json()));
        $this->assertStringContainsString("\nAPP_DEBUG=false\n", file_get_contents(base_path('.env.example')));
    }

    #[Group('antarmuka')]
    public function test_def07_hari_lewat_masa_simpan_tidak_kelebihan_satu(): void
    {
        $item = $this->availableItem();
        $admin = $this->staff('admin');
        $item->update(['expires_at' => now()->subDays(6)->subHours(2), 'status' => 'EXPIRED']);
        $this->actingAs($admin)->get('/admin/retensi')->assertSee('Lewat 6 hari');
        $item->update(['expires_at' => now()->addDays(8)->addHours(23), 'status' => 'AVAILABLE']);
        $this->actingAs($admin)->get('/admin/retensi')->assertSee('Sisa 8 hari');
    }

    public function test_tautan_memakai_https_di_belakang_proxy(): void
    {
        $this->get('/masuk-tidak-ada', ['X-Forwarded-Proto' => 'https']);
        $this->assertTrue(request()->isSecure());
    }

    public function test_foto_sampai_15_mb_diterima_dan_lebih_dari_itu_ditolak(): void
    {
        $photo = fn (int $mb) => UploadedFile::fake()->image('b.jpg', 60, 60)->size($mb * 1024);
        $this->post('/lapor/temuan', $this->foundPayload(['photo' => $photo(12)]))->assertSessionHasNoErrors();
        $this->post('/lapor/temuan', $this->foundPayload(['photo' => $photo(16)]))->assertSessionHasErrors('photo');
    }
}
