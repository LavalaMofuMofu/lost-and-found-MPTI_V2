<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabel "matches"; nama kelas dibedakan karena "match" adalah kata kunci PHP. */
class ItemMatch extends Model
{
    protected $table = 'matches';

    protected $guarded = ['id'];

    protected $casts = ['score' => 'float', 'score_detail' => 'array'];

    protected $attributes = ['status' => 'SUGGESTED'];

    /** Hanya pasangan yang barangnya masih tayang yang berguna bagi pelapor dan petugas. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', ['SUGGESTED', 'CONFIRMED'])->whereHas('foundItem', fn ($i) => $i->public());
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(LostReport::class);
    }

    public function foundItem(): BelongsTo
    {
        return $this->belongsTo(FoundItem::class);
    }
}
