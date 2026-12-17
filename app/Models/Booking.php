<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'space_id',
        'booking_code',
        'check_in_code',
        'booking_date',
        'start_time',
        'end_time',
        'duration',
        'total_price',
        'discount',
        'payment_method',
        'payment_status',
        'booking_status',
        'cashback',
        'points_used',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration' => 'integer',
            'total_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'cashback' => 'decimal:2',
            'points_used' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(BookingNotification::class);
    }
}
