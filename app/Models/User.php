<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    public const ROLES = ['admin', 'satpam', 'pimpinan'];

    protected $fillable = ['name', 'email', 'password', 'role', 'drop_point_id', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_active' => 'boolean'];

    public function dropPoint(): BelongsTo
    {
        return $this->belongsTo(DropPoint::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Satpam hanya memproses barang di posnya; admin di semua pos. */
    public function canProcess(FoundItem $item): bool
    {
        return $this->isAdmin()
            || ($this->role === 'satpam' && $this->drop_point_id !== null && $this->drop_point_id === $item->drop_point_id);
    }

    public function home(): string
    {
        return $this->role === 'pimpinan' ? route('admin.dashboard') : route('staff.dashboard');
    }
}
