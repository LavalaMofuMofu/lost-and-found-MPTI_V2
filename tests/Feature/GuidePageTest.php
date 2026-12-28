<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    #[Group('antarmuka')]
    public function test_halaman_panduan_dapat_diakses_publik_dan_memuat_alur_serta_data_pos(): void
    {
        $this->get('/')->assertOk()->assertSee('Panduan')->assertSee('/panduan');

        $this->get('/panduan')
            ->assertOk()
            ->assertSee('Cara kerja sistem')
            ->assertSee('Alur lengkap sistem')
            ->assertSee('Menemukan')
            ->assertSee('Kehilangan')
            ->assertSee('Mengklaim')
            ->assertSee('Petugas &amp; Admin', false)
            ->assertSee('Pos Gerbang Utama')
            ->assertSee('Pos FT')
            ->assertSee('Gawai dan elektronik')
            ->assertSee('90 hari')
            ->assertSee('Pertanyaan umum');
    }

    #[Group('antarmuka')]
    public function test_parameter_tab_panduan_aman_dan_menyesuaikan_peran(): void
    {
        $this->get('/panduan?tab=hilang')->assertOk()->assertSee("tab: 'hilang'", false);
        $this->get('/panduan?tab=tidak-valid')->assertOk()->assertSee("tab: 'temuan'", false);

        foreach (['satpam.ft', 'pimpinan', 'admin'] as $role) {
            $this->actingAs($this->staff($role))
                ->get('/panduan')
                ->assertOk()
                ->assertSee("tab: 'petugas'", false);
        }

        $this->actingAs($this->staff('satpam.ft'))->get('/petugas')->assertOk()->assertSee('Panduan');
        $this->actingAs($this->staff('pimpinan'))->get('/pantau')->assertOk()->assertSee('Panduan');
        $this->actingAs($this->staff('admin'))->get('/pantau')->assertOk()->assertSee('Panduan');
    }
}
