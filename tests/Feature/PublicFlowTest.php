<?php

namespace Tests\Feature;

use App\Models\FoundItem;
use App\Models\ItemMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class PublicFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    #[Group('antarmuka')]
    public function test_modal_onboarding_tampil_di_katalog_dan_panduan(): void
    {
        $this->get('/')->assertOk()->assertSee('onboardingGuide')->assertSee('onboarding-1.jpg');
        $this->get('/panduan')->assertOk()->assertSee('onboardingGuide')->assertSee('Putar ulang pengenalan singkat');
    }

    #[Group('antarmuka')]
    public function test_penemu_melapor_tanpa_akun_dan_mendapat_token(): void
    {
        $this->post('/lapor/temuan', $this->foundPayload())->assertRedirect('/lapor/selesai');
        $item = FoundItem::sole();
        $this->assertSame('PENDING_DROP_OFF', $item->status);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $item->drop_off_token);
        Storage::disk('public')->assertExists($item->photos->first()->path);
        $this->get('/lapor/selesai')->assertSee(substr($item->drop_off_token, 0, 3))->assertSee('Pos FT');
        $this->get('/')->assertDontSee('Dompet kulit cokelat');
    }

    public function test_laporan_temuan_tidak_lengkap_ditolak(): void
    {
        $this->post('/lapor/temuan', ['title' => '', 'drop_point_id' => ''])->assertSessionHasErrors(['photo', 'title', 'drop_point_id']);
        $this->post('/lapor/temuan', $this->foundPayload(['photo' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('photo');
        $this->post('/lapor/temuan', $this->foundPayload(['found_at' => now()->addDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('found_at');
        $this->assertSame(0, FoundItem::count());
    }

    public function test_ciri_rahasia_wajib_untuk_barang_berharga_saja(): void
    {
        $this->post('/lapor/temuan', $this->foundPayload(['hidden_attributes' => '']))->assertSessionHasErrors('hidden_attributes');
        $this->post('/lapor/temuan', $this->foundPayload(['hidden_attributes' => '', 'category_id' => $this->category('Pakaian')]))->assertSessionHasNoErrors();
    }

    #[Group('antarmuka')]
    public function test_ciri_rahasia_terenkripsi_dan_tidak_bocor_ke_publik(): void
    {
        $item = $this->availableItem();
        $raw = DB::table('found_items')->value('hidden_attributes');
        $this->assertStringNotContainsString('dua anak', $raw);
        foreach (['/', "/barang/{$item->code}", "/barang/{$item->code}/klaim", '/api/v1/found-items', "/api/v1/found-items/{$item->code}"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('dua anak kecil')->assertDontSee('081299990001')->assertDontSee($item->drop_off_token);
        }
    }

    #[Group('antarmuka')]
    public function test_filter_katalog(): void
    {
        $this->availableItem();
        $this->availableItem(['title' => 'Payung hijau', 'category_id' => $this->category('Lainnya'), 'color' => 'hijau', 'description' => null, 'location_id' => $this->location('Gedung FEB')]);
        $this->get('/?q=PAYUNG')->assertSee('Payung hijau')->assertDontSee('Dompet kulit');
        $this->get('/?category='.$this->category('Dompet'))->assertSee('Dompet kulit')->assertDontSee('Payung hijau');
        $this->get('/?q=%25')->assertDontSee('Payung hijau');
        $this->get('/?from='.now()->addDay()->format('Y-m-d'))->assertSee('Belum ada barang yang cocok');
    }

    public function test_laporan_hilang_mendapat_kandidat_dan_tiket_butuh_token(): void
    {
        $item = $this->availableItem();
        $this->post('/lapor/hilang', $this->lostPayload());
        $done = session('done');
        $this->assertSame(1, ItemMatch::where('found_item_id', $item->id)->count());
        $this->get("/tiket/{$done['code']}")->assertSee('Dompet kulit cokelat');
        $this->flushSession();
        $this->get("/tiket/{$done['code']}")->assertRedirect('/tiket');
        $this->post('/tiket', ['code' => $done['code'], 'token' => 'SALAH123'])->assertSessionHasErrors('code');
        $this->post('/tiket', ['code' => strtolower($done['code']), 'token' => $done['token']])->assertRedirect("/tiket/{$done['code']}");
    }

    public function test_barang_baru_dicocokkan_dengan_laporan_lama(): void
    {
        $report = $this->lostReport();
        $this->assertSame(0, $report->matches()->count());
        $this->availableItem();
        $this->assertSame(1, $report->matches()->count());
    }

    public function test_formulir_bot_dan_kiriman_berlebihan_ditahan(): void
    {
        $this->post('/lapor/hilang', $this->lostPayload(['website' => 'http://spam.test']))->assertSessionHasErrors('website');
        for ($i = 0; $i < 9; $i++) {
            $this->post('/lapor/hilang', $this->lostPayload());
        }
        $this->post('/lapor/hilang', $this->lostPayload())->assertStatus(429);
    }

    #[Group('antarmuka')]
    public function test_qr_pos_membuka_formulir_dengan_pos_terpilih(): void
    {
        $token = DB::table('drop_points')->where('name', 'Pos FT')->value('qr_token');
        $this->get("/pos/{$token}")->assertOk()->assertSee('Pos FT');
        $this->get("/lapor/temuan?pos={$token}")->assertSee('value="'.$this->pos().'" selected', false);
        $this->get('/pos/tidak-ada')->assertNotFound();
    }
}
