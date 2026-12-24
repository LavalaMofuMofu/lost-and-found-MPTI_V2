<?php

namespace App\Services;

use App\Models\FoundItem;
use App\Models\ItemMatch;
use App\Models\LostReport;
use Carbon\CarbonInterface;

/**
 * Pencocokan laporan hilang dengan barang temuan (SADD 7.5).
 * Skor = 0,30 kategori + 0,20 warna + 0,25 kata + 0,15 lokasi + 0,10 waktu
 */
class MatchingService
{
    public const WEIGHTS = ['category' => 0.30, 'color' => 0.20, 'words' => 0.25, 'location' => 0.15, 'time' => 0.10];

    public const THRESHOLD = 0.50;

    public const MAX_CANDIDATES = 5;

    public const COLORS = [
        'gelap' => ['hitam', 'abu-abu'],
        'terang' => ['putih', 'silver', 'krem'],
        'hangat' => ['merah', 'oranye', 'kuning', 'merah muda', 'emas'],
        'dingin' => ['biru', 'hijau', 'ungu', 'biru tua'],
        'tanah' => ['cokelat'],
        'campuran' => ['bermotif'],
    ];

    private const STOPWORDS = [
        'di', 'ke', 'dari', 'yang', 'dan', 'atau', 'dengan', 'ada', 'ini', 'itu', 'saya', 'untuk', 'pada', 'dalam',
        'warna', 'barang', 'hilang', 'ditemukan', 'temuan', 'tertinggal', 'ketinggalan', 'jatuh', 'merek', 'merk',
        'sebuah', 'satu', 'nya', 'sudah', 'sedikit', 'dekat', 'saat', 'kondisi', 'masih',
    ];

    public function runForReport(LostReport $report): int
    {
        if ($report->status !== 'OPEN') {
            return 0;
        }

        $scored = FoundItem::with('location')
            ->whereIn('status', ['AVAILABLE', 'MATCHED'])
            ->where('category_id', $report->category_id)
            ->get()
            ->map(fn (FoundItem $item) => [$item, $this->score($report, $item)])
            ->filter(fn ($p) => $p[1]['total'] >= self::THRESHOLD)
            ->sortByDesc(fn ($p) => $p[1]['total'])
            ->take(self::MAX_CANDIDATES)
            ->values();

        // Saran lama yang tidak lagi masuk lima besar dibuang; keputusan petugas tidak disentuh.
        ItemMatch::where('lost_report_id', $report->id)->where('status', 'SUGGESTED')
            ->whereNotIn('found_item_id', $scored->map(fn ($p) => $p[0]->id)->all() ?: [0])
            ->delete();

        foreach ($scored as [$item, $detail]) {
            $match = ItemMatch::firstOrNew(['lost_report_id' => $report->id, 'found_item_id' => $item->id]);
            $match->score = $detail['total'];
            $match->score_detail = $detail;
            $match->save();
        }

        return $scored->count();
    }

    public function runForItem(FoundItem $item): void
    {
        LostReport::with('location')->where('status', 'OPEN')->where('category_id', $item->category_id)
            ->get()->each(fn (LostReport $r) => $this->runForReport($r));
    }

    /** @return array{category: float, color: float, words: float, location: float, time: float, total: float} */
    public function score(LostReport $r, FoundItem $i): array
    {
        $s = [
            'category' => $r->category_id === $i->category_id ? 1.0 : 0.0,
            'color' => $this->colorScore($r->color, $i->color),
            'words' => $this->jaccard("{$r->title} {$r->brand} {$r->description}", "{$i->title} {$i->brand} {$i->description}"),
            'location' => $this->locationScore($r, $i),
            'time' => $this->timeScore($r->lost_at, $i->found_at),
        ];

        // Kategori berbeda tidak pernah dijadikan kandidat.
        $total = $s['category'] === 0.0 ? 0.0 : array_sum(array_map(fn ($k) => self::WEIGHTS[$k] * $s[$k], array_keys($s)));

        return array_map(fn ($v) => round($v, 4), $s + ['total' => $total]);
    }

    public function colorScore(string $a, string $b): float
    {
        [$a, $b] = [mb_strtolower(trim($a)), mb_strtolower(trim($b))];
        if ($a === $b) {
            return 1.0;
        }
        foreach (self::COLORS as $group) {
            if (in_array($a, $group, true) && in_array($b, $group, true)) {
                return 0.5;
            }
        }

        return 0.0;
    }

    public function jaccard(string $a, string $b): float
    {
        [$x, $y] = [$this->words($a), $this->words($b)];
        $union = count(array_unique([...$x, ...$y]));

        return $union === 0 ? 0.0 : count(array_intersect($x, $y)) / $union;
    }

    /** @return list<string> */
    public function words(string $text): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text));
        $words = array_filter(explode(' ', trim($clean)), fn ($w) => mb_strlen($w) > 1 && ! in_array($w, self::STOPWORDS, true));

        return array_values(array_unique($words));
    }

    private function locationScore(LostReport $r, FoundItem $i): float
    {
        if ($r->last_location_id === $i->location_id) {
            return 1.0;
        }
        $a = $r->location?->faculty_id;

        return $a !== null && $a === $i->location?->faculty_id ? 0.7 : 0.3;
    }

    public function timeScore(CarbonInterface $lost, CarbonInterface $found): float
    {
        $days = ($found->getTimestamp() - $lost->getTimestamp()) / 86400;

        return match (true) {
            $days < 0 => 0.0,
            $days <= 1 => 1.0,
            $days >= 14 => 0.0,
            default => (14 - $days) / 13,
        };
    }
}
