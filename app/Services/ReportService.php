<?php

namespace App\Services;

use App\Jobs\RunMatching;
use App\Models\AuditLog;
use App\Models\FoundItem;
use App\Models\ItemMatch;
use App\Models\LostReport;
use App\Models\User;
use App\Support\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    public function __construct(private PhotoService $photos) {}

    public function createFound(array $data, UploadedFile $photo): FoundItem
    {
        $path = $this->photos->storeItemPhoto($photo);

        return DB::transaction(function () use ($data, $path) {
            $item = FoundItem::create([
                ...$data,
                'code' => Ticket::code('TMU', FoundItem::class),
                'drop_off_token' => Ticket::digits(fn ($t) => FoundItem::where('drop_off_token', $t)->exists()),
                'status' => 'PENDING_DROP_OFF',
            ]);
            $item->photos()->create(['path' => $path]);

            return $item;
        });
    }

    /** @return array{0: LostReport, 1: string} laporan dan token akses (hanya dikembalikan sekali) */
    public function createLost(array $data): array
    {
        $token = Ticket::token();
        $report = LostReport::create([
            ...$data,
            'code' => Ticket::code('HLG', LostReport::class),
            'access_token_hash' => hash('sha256', $token),
            'status' => 'OPEN',
        ]);
        RunMatching::dispatch($report);

        return [$report, $token];
    }

    public function receive(FoundItem $item, string $token, string $rack, User $user): FoundItem
    {
        $item = DB::transaction(function () use ($item, $token, $rack, $user) {
            $item = FoundItem::with('category')->lockForUpdate()->findOrFail($item->id);
            if (! hash_equals($item->drop_off_token, $token)) {
                throw ValidationException::withMessages(['token' => 'Token drop-off tidak ditemukan.']);
            }
            if ($item->status !== 'PENDING_DROP_OFF') {
                throw ValidationException::withMessages(['token' => 'Barang ini sudah diproses sebelumnya.']);
            }
            $item->update([
                'status' => 'AVAILABLE',
                'storage_rack' => $rack,
                'received_by' => $user->id,
                'received_at' => now(),
                'expires_at' => now()->addDays($item->category->retention_days),
            ]);
            AuditLog::record('barang.diterima', $item, $user->id);

            return $item;
        });
        RunMatching::dispatch($item);

        return $item;
    }

    /** Moderasi: laporan yang tidak layak tayang dibatalkan sebelum masuk katalog. */
    public function rejectReport(FoundItem $item, User $user): void
    {
        if ($item->status !== 'PENDING_DROP_OFF') {
            throw ValidationException::withMessages(['token' => 'Hanya laporan yang belum diterima yang bisa dibatalkan.']);
        }
        $item->update(['status' => 'CANCELLED']);
        AuditLog::record('laporan.dibatalkan', $item, $user->id);
    }

    public function reviewMatch(ItemMatch $match, bool $accept, ?string $note, User $user): void
    {
        DB::transaction(function () use ($match, $accept, $note, $user) {
            $match = ItemMatch::lockForUpdate()->findOrFail($match->id);
            $item = FoundItem::lockForUpdate()->findOrFail($match->found_item_id);
            $report = LostReport::lockForUpdate()->findOrFail($match->lost_report_id);
            if ($match->status !== 'SUGGESTED') {
                throw ValidationException::withMessages(['decision' => 'Pasangan ini sudah diputuskan.']);
            }
            if ($accept) {
                if ($item->status !== 'AVAILABLE' || $report->status !== 'OPEN') {
                    throw ValidationException::withMessages(['decision' => 'Barang atau laporan sudah terhubung ke proses lain.']);
                }
                $item->update(['status' => 'MATCHED']);
                $report->update(['status' => 'MATCHED']);
            }
            $match->update(['status' => $accept ? 'CONFIRMED' : 'REJECTED', 'note' => $note, 'reviewed_by' => $user->id]);
            AuditLog::record($accept ? 'pencocokan.cocok' : 'pencocokan.tidak_cocok', $match, $user->id);
        });
    }
}
