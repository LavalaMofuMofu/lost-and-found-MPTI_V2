<?php

namespace Tests\Feature;

use App\Models\LostReport;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
