<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Space extends Model
{
    protected $fillable = [
        'unit_id',
        'code',
        'name',
        'category',
        'floor',
        'price',
        'status',
        'facilities',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}