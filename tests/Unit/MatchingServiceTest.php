<?php

namespace Tests\Unit;

use App\Models\FoundItem;
use App\Models\Location;
use App\Models\LostReport;
use App\Services\MatchingService;
use Tests\TestCase;

class MatchingServiceTest extends TestCase
{
    /** Contoh pada SADD 7.5: 1; 1; 0,4; 0,7; 3 hari menghasilkan sekitar 0,78. */
    public function test_skor_sama_dengan_contoh_di_sadd(): void
    {
        $lost = new LostReport(['category_id' => 1, 'color' => 'biru', 'title' => 'aaa bbb ccc ddd', 'last_location_id' => 1, 'lost_at' => now()->subDays(3)]);
        $lost->setRelation('location', new Location(['faculty_id' => 6]));
        $item = new FoundItem(['category_id' => 1, 'color' => 'biru', 'title' => 'aaa bbb eee', 'location_id' => 2, 'found_at' => now()]);
        $item->setRelation('location', new Location(['faculty_id' => 6]));
        $s = app(MatchingService::class)->score($lost, $item);

        $this->assertSame(0.4, $s['words']);
        $this->assertSame(0.7, $s['location']);
        $this->assertEqualsWithDelta(0.8462, $s['time'], 0.001);
        $this->assertEqualsWithDelta(0.7896, $s['total'], 0.001);
    }

    public function test_batas_komponen_waktu_dan_warna(): void
    {
        $m = app(MatchingService::class);
        $t = now();
        $this->assertSame(0.0, $m->timeScore($t, $t->copy()->subHour()));
        $this->assertSame(1.0, $m->timeScore($t, $t->copy()->addDay()));
        $this->assertSame(0.0, $m->timeScore($t, $t->copy()->addDays(14)));
        $this->assertSame(1.0, $m->colorScore('Hitam', 'hitam'));
        $this->assertSame(0.5, $m->colorScore('hitam', 'abu-abu'));
        $this->assertSame(0.0, $m->colorScore('hitam', 'merah'));
    }

    public function test_jaccard_mengabaikan_kata_umum(): void
    {
        $m = app(MatchingService::class);
        $this->assertSame(1.0, $m->jaccard('Dompet yang hilang di kantin', 'dompet, KANTIN!'));
        $this->assertSame(0.0, $m->jaccard('', ''));
    }
}
