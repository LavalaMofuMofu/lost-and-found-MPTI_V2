<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposal extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['disposed_at' => 'datetime'];
}
