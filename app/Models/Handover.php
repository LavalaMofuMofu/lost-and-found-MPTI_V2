<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Handover extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['claimant_photo_path'];

    protected $casts = ['handed_at' => 'datetime'];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_by');
    }
}
