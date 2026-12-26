<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\FoundItem;
use App\Models\Handover;
use App\Models\ItemMatch;
use App\Services\ClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class StaffFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function claim(FoundItem $item, string $name = 'Pemilik Uji'): Claim
    {
        $this->post("/barang/{$item->code}/klaim", ['claimant_name' => $name, 'claimant_contact' => '081234567892', 'claimed_attributes' => 'Di dalamnya ada foto dua anak'])->assertSessionHasNoErrors();

        return Claim::latest('id')->first();
    }

    public function test_token_salah_dan_token_pos_lain_ditolak(): void
    {
        $this->post('/lapor/temuan', $this->foundPayload());
        $item = FoundItem::sole();
        $this->actingAs($this->staff('satpam.ft'))->post('/petugas/token', ['token' => '000000'])->assertSessionHasErrors('token');
        $this->patch("/petugas/barang/{$item->code}/terima", ['token' => '000000', 'storage_rack' => 'A1'])->assertSessionHasErrors('token');
        $this->actingAs($this->staff('satpam.rektorat'))->post('/petugas/token', ['token' => $item->drop_off_token])->assertSessionHasErrors('token');
        $this->patch("/petugas/barang/{$item->code}/terima", ['token' => $item->drop_off_token, 'storage_rack' => 'A1'])->assertForbidden();
        $this->assertSame('PENDING_DROP_OFF', $item->fresh()->status);
    }

    public function test_barang_diterima_masuk_katalog_dan_tercatat(): void
    {
        $item = $this->availableItem();
        $this->assertSame('AVAILABLE', $item->status);
        $this->assertSame($this->staff('satpam.ft')->id, $item->received_by);
        $this->assertEqualsWithDelta(90, now()->diffInDays($item->expires_at), 0.01);
        $this->get('/')->assertSee('Dompet kulit cokelat');
        $this->assertTrue(AuditLog::where('action', 'barang.diterima')->exists());
    }

    #[Group('antarmuka')]
    public function test_petugas_mengonfirmasi_kecocokan(): void
    {
        $item = $this->availableItem();
        $report = $this->lostReport();
        $match = ItemMatch::sole();
        $this->actingAs($this->staff('satpam.rektorat'))->get("/petugas/pencocokan/{$match->id}")->assertForbidden();
        $this->actingAs($this->staff('satpam.ft'))->get("/petugas/pencocokan/{$match->id}")->assertOk();
        $this->post("/petugas/pencocokan/{$match->id}", ['decision' => 'cocok'])->assertSessionHasNoErrors();
        $this->assertSame(['MATCHED', 'MATCHED'], [$item->fresh()->status, $report->fresh()->status]);
        $this->post("/petugas/pencocokan/{$match->id}", ['decision' => 'tidak'])->assertSessionHasErrors('decision');
    }

    #[Group('antarmuka')]
    public function test_klaim_ditolak_wajib_beralasan_dan_barang_kembali_tersedia(): void
    {
        $item = $this->availableItem();
        $claim = $this->claim($item);
        $this->assertSame('CLAIMED', $item->fresh()->status);
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'tolak'])->assertSessionHasErrors('note');
        $this->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'tolak', 'note' => 'Isi dompet berbeda'])->assertSessionHasNoErrors();
        $this->assertSame(['REJECTED', 'AVAILABLE'], [$claim->fresh()->status, $item->fresh()->status]);
        $this->get("/tiket/{$claim->code}")->assertSee('Isi dompet berbeda');
    }

    #[Group('antarmuka')]
    public function test_serah_terima_lengkap(): void
    {
        $item = $this->availableItem();
        $report = $this->lostReport();
        $claim = $this->claim($item);
        $this->actingAs($this->staff('satpam.ft'));
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()])->assertSessionHasErrors('photo');
        $this->assertSame(0, Handover::count());

        $this->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'terima'])->assertSessionHasNoErrors();
        $this->post("/petugas/klaim/{$claim->code}/serah-terima")->assertSessionHasErrors('photo');
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()])->assertRedirect("/petugas/klaim/{$claim->code}/berita-acara");

        $h = Handover::sole();
        $this->assertSame(['COMPLETED', 'RETURNED', 'RETURNED'], [$claim->fresh()->status, $item->fresh()->status, $report->fresh()->status]);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $h->receipt_hash);
        $this->assertStringNotContainsString("\xFF\xD8\xFF", Storage::disk('local')->get($h->claimant_photo_path));
        $this->get("/petugas/klaim/{$claim->code}/berita-acara")->assertSee($h->receipt_hash)->assertSee('utuh');
        $this->get('/')->assertDontSee('Dompet kulit cokelat');
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()])->assertSessionHasErrors('photo');
    }

    #[Group('antarmuka')]
    public function test_foto_pengambil_dihapus_setelah_batas_simpan(): void
    {
        $claim = $this->claim($this->availableItem());
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'terima']);
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()]);
        $h = Handover::sole();
        $h->update(['handed_at' => now()->subDays(364)]);
        $this->artisan('lostfound:harian');
        Storage::disk('local')->assertExists($h->claimant_photo_path);
        $h->update(['handed_at' => now()->subDays(366)]);
        $this->artisan('lostfound:harian');
        Storage::disk('local')->assertMissing($h->claimant_photo_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'foto_pengambil.dihapus']);
        $this->get("/petugas/klaim/{$claim->code}/berita-acara")->assertOk()->assertSee('Foto sudah dihapus');
    }

    #[Group('antarmuka')]
    public function test_foto_pengambil_hanya_lewat_tautan_bertanda_tangan(): void
    {
        $item = $this->availableItem();
        $claim = $this->claim($item);
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'terima']);
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()]);
        $url = \URL::temporarySignedRoute('staff.claim.photo', now()->addMinutes(5), $claim);
        $this->get("/petugas/klaim/{$claim->code}/foto")->assertForbidden();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->staff('satpam.rektorat'))->get($url)->assertForbidden();
        $this->actingAs($this->staff('pimpinan'))->get($url)->assertForbidden();
        $this->travel(6)->minutes();
        $this->actingAs($this->staff('satpam.ft'))->get($url)->assertForbidden();
    }

    public function test_perubahan_berita_acara_terdeteksi(): void
    {
        $claim = $this->claim($this->availableItem());
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$claim->code}/putuskan", ['decision' => 'terima']);
        $this->post("/petugas/klaim/{$claim->code}/serah-terima", ['photo' => $this->photo()]);
        $this->assertTrue(app(ClaimService::class)->receiptIsIntact(Handover::sole()));
        DB::table('claims')->update(['claimant_name' => 'Orang Lain']);
        $this->assertFalse(app(ClaimService::class)->receiptIsIntact(Handover::sole()));
    }

    public function test_klaim_kedua_masuk_antrean(): void
    {
        $item = $this->availableItem();
        [$a, $b] = [$this->claim($item, 'Pertama'), $this->claim($item, 'Kedua')];
        $this->actingAs($this->staff('satpam.ft'))->post("/petugas/klaim/{$b->code}/putuskan", ['decision' => 'terima'])->assertSessionHasErrors('decision');
        $this->post("/petugas/klaim/{$a->code}/putuskan", ['decision' => 'terima'])->assertSessionHasNoErrors();
        $this->post("/petugas/klaim/{$b->code}/putuskan", ['decision' => 'tolak', 'note' => 'x'])->assertSessionHasErrors('decision');
        $this->post("/petugas/klaim/{$a->code}/batal", ['note' => 'Tidak datang'])->assertSessionHasNoErrors();
        $this->assertSame('CLAIMED', $item->fresh()->status);
        $this->post("/petugas/klaim/{$b->code}/putuskan", ['decision' => 'terima'])->assertSessionHasNoErrors();
    }
}
