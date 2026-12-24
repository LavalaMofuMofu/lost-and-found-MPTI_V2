<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FoundItem extends Model
{
    public const PUBLIC_STATUSES = ['AVAILABLE', 'MATCHED', 'CLAIMED'];

    protected $guarded = ['id'];

    /** Ciri rahasia dan kontak penemu tidak pernah ikut terserialisasi ke JSON. */
    protected $hidden = ['hidden_attributes', 'finder_contact', 'finder_name', 'drop_off_token'];

    protected $casts = [
        'found_at' => 'datetime',
        'received_at' => 'datetime',
        'expires_at' => 'datetime',
        'hidden_attributes' => 'encrypted',
        'finder_contact' => 'encrypted',
    ];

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
        return $this->belongsTo(Location::class);
    }

    public function dropPoint(): BelongsTo
    {
        return $this->belongsTo(DropPoint::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ItemPhoto::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function disposal(): HasOne
    {
        return $this->hasOne(Disposal::class);
    }

    public function photoUrl(): ?string
    {
        $photo = $this->photos->first();

        return $photo ? asset('storage/'.$photo->path) : null;
    }

    public function scopePublic(Builder $q): Builder
    {
        return $q->whereIn('status', self::PUBLIC_STATUSES);
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, function ($q, $term) {
                // "!" dipakai sebagai escape karena "\\" membuat PDO PostgreSQL salah membaca parameter.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';
                $q->where(fn ($w) => $w
                    ->whereRaw("lower(title) like ? escape '!'", [$like])
                    ->orWhereRaw("lower(coalesce(description, '')) like ? escape '!'", [$like])
                    ->orWhereRaw("lower(coalesce(brand, '')) like ? escape '!'", [$like]));
            })
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['faculty'] ?? null, fn ($q, $v) => $q->whereHas('location', fn ($l) => $l->where('faculty_id', $v)))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('found_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('found_at', '<=', $v));
    }
}
