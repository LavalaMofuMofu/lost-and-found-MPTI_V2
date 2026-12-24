<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Claim extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['access_token_hash', 'claimant_contact', 'claimed_attributes'];

    protected $casts = [
        'claimant_contact' => 'encrypted',
        'claimed_attributes' => 'encrypted',
        'verified_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function foundItem(): BelongsTo
    {
        return $this->belongsTo(FoundItem::class);
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(LostReport::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function handover(): HasOne
    {
        return $this->hasOne(Handover::class);
    }

    public function tokenMatches(?string $token): bool
    {
        return $token !== null && hash_equals($this->access_token_hash, hash('sha256', strtoupper(trim($token))));
    }
}
