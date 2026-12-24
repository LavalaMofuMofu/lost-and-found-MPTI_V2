<?php

namespace Tests\Feature;

use App\Models\FoundItem;
use App\Models\LostReport;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchingAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Target proyek: minimal 80% laporan mendapat kandidat yang benar (maksimal lima kandidat). */
    public function test_akurasi_pencocokan_pada_30_pasangan_simulasi(): void
    {
        $pairs = require base_path('tests/data/pasangan-pencocokan.php');
        $items = [];
        foreach ($pairs as $n => [$cat, $f, , $gap]) {
            $items[$n] = FoundItem::create([
                'code' => "TMU-S{$n}", 'drop_off_token' => (string) (100000 + $n), 'category_id' => $this->category($cat), 'location_id' => $this->location($f[3]),
                'drop_point_id' => $this->pos(), 'title' => $f[0], 'color' => $f[1], 'description' => $f[2], 'found_at' => now()->subDays(20 - $gap), 'status' => 'AVAILABLE',
            ]);
        }
        [$any, $top, $lines] = [0, 0, []];
        foreach ($pairs as $n => [$cat, , $l]) {
            $r = LostReport::create([
                'code' => "HLG-S{$n}", 'access_token_hash' => str_repeat('0', 64), 'category_id' => $this->category($cat), 'last_location_id' => $this->location($l[3]),
                'title' => $l[0], 'color' => $l[1], 'description' => $l[2], 'lost_at' => now()->subDays(20)->subHours(4), 'contact_name' => 'Simulasi', 'contact_info' => '081200000000',
            ]);
            app(MatchingService::class)->runForReport($r);
            $ranked = $r->matches()->orderByDesc('score')->get();
            $rank = $ranked->search(fn ($m) => $m->found_item_id === $items[$n]->id);
            $any += $rank !== false ? 1 : 0;
            $top += $rank === 0 ? 1 : 0;
            $lines[] = sprintf('%2d. %-24s -> %-22s peringkat %s skor %s dari %d kandidat', $n + 1, $l[0], $pairs[$n][1][0], $rank === false ? '-' : $rank + 1, $rank === false ? '-' : number_format($ranked[$rank]->score, 2), $ranked->count());
        }
        $total = count($pairs);
        $lines[] = sprintf('Kandidat benar muncul: %d/%d (%.1f%%). Di peringkat pertama: %d/%d (%.1f%%).', $any, $total, 100 * $any / $total, $top, $total, 100 * $top / $total);
        @mkdir(storage_path('app/uji'), 0775, true);
        file_put_contents(storage_path('app/uji/pencocokan.txt'), implode("\n", $lines)."\n");
        $this->assertGreaterThanOrEqual(0.8, $any / $total);
    }
}
