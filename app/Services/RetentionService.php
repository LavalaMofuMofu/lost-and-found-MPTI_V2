<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Disposal;
use App\Models\FoundItem;
use App\Models\Handover;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RetentionService
{
    public const DROP_OFF_DAYS = 3;

    public const WARNING_DAYS = 14;

    public function __construct(private PhotoService $photos) {}

    /** @return array{cancelled: int, expired: int, photos: int} */
    public function runDaily(): array
    {
        return [
            'cancelled' => FoundItem::where('status', 'PENDING_DROP_OFF')
                ->where('created_at', '<', now()->subDays(self::DROP_OFF_DAYS))->update(['status' => 'CANCELLED']),
            'expired' => FoundItem::whereIn('status', ['AVAILABLE', 'MATCHED'])
                ->where('expires_at', '<', now())->update(['status' => 'EXPIRED']),
            'photos' => $this->deleteOldPhotos(),
        ];
    }

    /** Berita acara dan sidik foto tetap disimpan; hanya fotonya yang dihapus. */
    private function deleteOldPhotos(): int
    {
        $deleted = 0;
        foreach (Handover::where('handed_at', '<', now()->subDays(config('lostfound.claimant_photo_days')))->lazyById() as $handover) {
            if ($this->photos->deleteClaimantPhoto($handover->claimant_photo_path)) {
                AuditLog::record('foto_pengambil.dihapus', $handover);
                $deleted++;
            }
        }

        return $deleted;
    }

    public function expiring(): Collection
    {
        return FoundItem::with(['category', 'dropPoint'])
            ->where(fn ($q) => $q->where('status', 'EXPIRED')
                ->orWhere(fn ($w) => $w->whereIn('status', ['AVAILABLE', 'MATCHED'])->where('expires_at', '<=', now()->addDays(self::WARNING_DAYS))))
            ->orderBy('expires_at')->get();
    }

    public function dispose(FoundItem $item, string $method, ?string $notes, User $user): Disposal
    {
        return DB::transaction(function () use ($item, $method, $notes, $user) {
            $item = FoundItem::lockForUpdate()->findOrFail($item->id);
            if ($item->status !== 'EXPIRED') {
                throw ValidationException::withMessages(['method' => 'Hanya barang yang lewat masa simpan yang bisa dilepas.']);
            }
            $item->update(['status' => 'DISPOSED']);
            $d = Disposal::create(['found_item_id' => $item->id, 'disposed_by' => $user->id, 'method' => $method, 'notes' => $notes, 'disposed_at' => now()]);
            AuditLog::record("barang.{$method}", $item, $user->id);

            return $d;
        });
    }

    public function stats(int $months = 6): array
    {
        $received = FoundItem::whereNotNull('received_at');
        $total = (clone $received)->count();
        $returned = (clone $received)->where('status', 'RETURNED')->count();
        $start = now()->startOfMonth()->subMonths($months - 1);
        $byMonth = fn ($q, $col) => $q->where($col, '>=', $start)->pluck($col)->countBy(fn ($d) => $d->format('Y-m'));
        $found = $byMonth(FoundItem::query(), 'found_at');
        $lost = $byMonth(LostReport::query(), 'lost_at');

        return [
            'found' => $total,
            'lost' => LostReport::count(),
            'returned' => $returned,
            // Recovery rate = barang yang kembali / barang yang benar-benar diterima di pos
            'recovery_rate' => $total ? round(100 * $returned / $total, 1) : 0.0,
            'monthly' => collect(range(0, $months - 1))->map(fn ($i) => $start->copy()->addMonths($i))->map(fn ($m) => [
                'label' => $m->translatedFormat('M'),
                'found' => $found[$m->format('Y-m')] ?? 0,
                'lost' => $lost[$m->format('Y-m')] ?? 0,
            ])->all(),
        ];
    }
}
