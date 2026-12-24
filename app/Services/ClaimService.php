<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\FoundItem;
use App\Models\Handover;
use App\Models\ItemMatch;
use App\Models\LostReport;
use App\Models\User;
use App\Support\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    public function __construct(private PhotoService $photos, private MatchingService $matching) {}

    /** @return array{0: Claim, 1: string} klaim dan token akses (hanya dikembalikan sekali) */
    public function submit(FoundItem $item, array $data, ?LostReport $report = null): array
    {
        $token = Ticket::token();
        $claim = DB::transaction(function () use ($item, $data, $report, $token) {
            $item = FoundItem::lockForUpdate()->findOrFail($item->id);
            if (! in_array($item->status, FoundItem::PUBLIC_STATUSES, true)) {
                throw ValidationException::withMessages(['claimed_attributes' => 'Barang ini sudah tidak bisa diklaim.']);
            }
            $claim = Claim::create([
                ...$data,
                'code' => Ticket::code('CLM', Claim::class),
                'access_token_hash' => hash('sha256', $token),
                'found_item_id' => $item->id,
                'lost_report_id' => $report?->id,
                'status' => 'CLAIM_SUBMITTED',
            ]);
            $item->update(['status' => 'CLAIMED']);

            return $claim;
        });

        return [$claim, $token];
    }

    /** Klaim yang lebih dulu masuk harus diputuskan lebih dulu (SADD 7.4). */
    public function isFirstInLine(Claim $claim): bool
    {
        return ! Claim::where('found_item_id', $claim->found_item_id)
            ->whereIn('status', ['CLAIM_SUBMITTED', 'VERIFIED_READY_FOR_HANDOVER'])
            ->where('id', '<', $claim->id)->exists();
    }

    /** Kemiripan ciri hanya petunjuk; keputusan tetap di tangan satpam. */
    public function similarity(Claim $claim): int
    {
        return (int) round(100 * $this->matching->jaccard($claim->claimed_attributes, (string) $claim->foundItem->hidden_attributes));
    }

    public function verify(Claim $claim, bool $accept, ?string $note, User $user): Claim
    {
        return DB::transaction(function () use ($claim, $accept, $note, $user) {
            $item = FoundItem::lockForUpdate()->findOrFail($claim->found_item_id);
            $claim = Claim::lockForUpdate()->findOrFail($claim->id);
            if ($claim->status !== 'CLAIM_SUBMITTED') {
                throw ValidationException::withMessages(['decision' => 'Klaim ini sudah diputuskan.']);
            }
            if (! $this->isFirstInLine($claim)) {
                throw ValidationException::withMessages(['decision' => 'Masih ada klaim lebih awal untuk barang ini yang belum selesai.']);
            }
            $claim->update([
                'status' => $accept ? 'VERIFIED_READY_FOR_HANDOVER' : 'REJECTED',
                'verification_note' => $note,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);
            if (! $accept) {
                $this->release($item);
            }
            AuditLog::record($accept ? 'klaim.disetujui' : 'klaim.ditolak', $claim, $user->id);

            return $claim;
        });
    }

    /** Klaim terverifikasi yang tidak kunjung diambil dapat dibatalkan satpam. */
    public function cancel(Claim $claim, string $note, User $user): void
    {
        DB::transaction(function () use ($claim, $note, $user) {
            $item = FoundItem::lockForUpdate()->findOrFail($claim->found_item_id);
            $claim = Claim::lockForUpdate()->findOrFail($claim->id);
            if ($claim->status !== 'VERIFIED_READY_FOR_HANDOVER') {
                throw ValidationException::withMessages(['decision' => 'Klaim ini tidak sedang menunggu diambil.']);
            }
            $claim->update(['status' => 'REJECTED', 'verification_note' => $note]);
            $this->release($item);
            AuditLog::record('klaim.dibatalkan', $claim, $user->id);
        });
    }

    public function handover(Claim $claim, UploadedFile $photo, ?string $notes, User $user): Handover
    {
        $claim->load('foundItem.dropPoint');
        $this->assertReady($claim);
        $at = now();
        $stored = $this->photos->storeClaimantPhoto($photo, [
            $at->translatedFormat('d M Y H:i').' WITA',
            $claim->foundItem->dropPoint->name,
            "Klaim {$claim->code}",
            "Petugas: {$user->name}",
        ]);

        return DB::transaction(function () use ($claim, $stored, $notes, $user, $at) {
            $item = FoundItem::lockForUpdate()->findOrFail($claim->found_item_id);
            $claim = Claim::lockForUpdate()->findOrFail($claim->id);
            $this->assertReady($claim);
            $handover = Handover::create([
                'claim_id' => $claim->id,
                'handed_by' => $user->id,
                'claimant_photo_path' => $stored['path'],
                'photo_hash' => $stored['hash'],
                'receipt_hash' => self::receiptHash($claim, $item, $user->id, $at->getTimestamp(), $stored['hash']),
                'handed_at' => $at,
                'notes' => $notes,
            ]);
            $claim->update(['status' => 'COMPLETED']);
            $item->update(['status' => 'RETURNED']);
            Claim::where('found_item_id', $item->id)->where('status', 'CLAIM_SUBMITTED')
                ->update(['status' => 'REJECTED', 'verification_note' => 'Barang sudah diserahkan kepada pemilik yang terverifikasi.']);

            $this->closeReports($claim, $item);
            ItemMatch::where('found_item_id', $item->id)->where('status', 'SUGGESTED')->delete();
            AuditLog::record('serah_terima.selesai', $handover, $user->id);

            return $handover;
        });
    }

    /** Hash mencakup isi berita acara, sehingga perubahan data setelahnya terdeteksi. */
    public static function receiptHash(Claim $c, FoundItem $i, int $officer, int $time, string $photoHash): string
    {
        return hash('sha256', implode('|', [$c->code, $i->code, $c->claimant_name, $officer, $time, $photoHash]));
    }

    public function receiptIsIntact(Handover $h): bool
    {
        return hash_equals($h->receipt_hash, self::receiptHash(
            $h->claim, $h->claim->foundItem, $h->handed_by, $h->handed_at->getTimestamp(), $h->photo_hash
        ));
    }

    /** Laporan milik pengklaim ditutup; laporan orang lain yang sempat dicocokkan dibuka lagi. */
    private function closeReports(Claim $claim, FoundItem $item): void
    {
        $ids = ItemMatch::where('found_item_id', $item->id)->where('status', 'CONFIRMED')->pluck('lost_report_id')->push($claim->lost_report_id)->filter();
        $phone = fn (string $v) => preg_replace('/^(\+?62|0)/', '', $v);
        foreach (LostReport::whereIn('id', $ids)->get() as $report) {
            $own = $report->id === $claim->lost_report_id || $phone($report->contact_info) === $phone($claim->claimant_contact);
            $report->update(['status' => $own ? 'RETURNED' : 'OPEN']);
        }
    }

    private function assertReady(Claim $claim): void
    {
        if ($claim->status !== 'VERIFIED_READY_FOR_HANDOVER') {
            throw ValidationException::withMessages(['photo' => 'Serah-terima hanya bisa dilakukan untuk klaim yang sudah disetujui.']);
        }
    }

    private function release(FoundItem $item): void
    {
        $queued = Claim::where('found_item_id', $item->id)->where('status', 'CLAIM_SUBMITTED')->exists();
        $item->update(['status' => $queued ? 'CLAIMED' : 'AVAILABLE']);
    }
}
