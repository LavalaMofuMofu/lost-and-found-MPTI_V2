<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LostReport extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'OPEN'];

    protected $hidden = ['access_token_hash', 'contact_info'];

    protected $casts = ['lost_at' => 'datetime', 'contact_info' => 'encrypted'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'last_location_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ItemMatch::class);
    }

    public function tokenMatches(?string $token): bool
    {
        return $token !== null && hash_equals($this->access_token_hash, hash('sha256', strtoupper(trim($token))));
    }
}
