<?php

namespace App\Support;

/** Label dan warna status untuk tampilan. */
class Status
{
    private const MAP = [
        'PENDING_DROP_OFF' => ['Menunggu diantar', 'sand'],
        'AVAILABLE' => ['Tersedia', 'green'],
        'MATCHED' => ['Cocok dengan laporan', 'green'],
        'CLAIMED' => ['Sedang diklaim', 'sand'],
        'RETURNED' => ['Sudah kembali', 'ink'],
        'EXPIRED' => ['Lewat masa simpan', 'clay'],
        'DISPOSED' => ['Sudah dilepas', 'gray'],
        'CANCELLED' => ['Dibatalkan', 'gray'],
        'CLAIM_SUBMITTED' => ['Menunggu verifikasi', 'sand'],
        'VERIFIED_READY_FOR_HANDOVER' => ['Siap diambil', 'green'],
        'REJECTED' => ['Ditolak', 'clay'],
        'COMPLETED' => ['Selesai', 'ink'],
        'OPEN' => ['Masih dicari', 'sand'],
        'SUGGESTED' => ['Perlu ditinjau', 'sand'],
        'CONFIRMED' => ['Cocok', 'green'],
    ];

    public static function label(string $s): string
    {
        return self::MAP[$s][0] ?? $s;
    }

    public static function tone(string $s): string
    {
        return self::MAP[$s][1] ?? 'gray';
    }
}
