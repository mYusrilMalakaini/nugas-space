<?php

namespace App\Models;

use App\Mail\BookingInvoiceMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'space_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'booking_date',
        'start_time',
        'end_time',
        'duration',
        'unit_price',
        'total_price',
        'points_used',
        'points_refunded',
        'points_earned',
        'payment_method',
        'payment_provider',
        'snap_token',
        'status',
        'expires_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date'    => 'date',
            'points_refunded' => 'boolean',
            'expires_at'      => 'datetime',
            'verified_at'     => 'datetime',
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

    /**
     * Kembalikan poin yang sudah dipotong ke akun pengguna secara idempoten saat booking dibatalkan/kedaluwarsa.
     */
    public function refundPointsIfNeeded(): int
    {
        $pointsToRefund = (int) $this->points_used;

        if ($this->points_refunded || $pointsToRefund <= 0 || !$this->user_id) {
            return 0;
        }

        $updated = self::where('id', $this->id)
            ->where('points_refunded', false)
            ->update(['points_refunded' => true]);

        if ($updated > 0) {
            User::where('id', $this->user_id)->increment('points', $pointsToRefund);
            $this->points_refunded = true;
            return $pointsToRefund;
        }

        return 0;
    }

    /**
     * Batalkan otomatis booking pending_payment yang melewati batas waktu expires_at dan refund poinnya.
     */
    public static function expireStalePendingBookings(): int
    {
        $staleIds = self::where('status', 'pending_payment')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('id');

        if ($staleIds->isEmpty()) {
            return 0;
        }

        $expiredCount = 0;

        DB::transaction(function () use ($staleIds, &$expiredCount) {
            $staleBookings = self::with('space')
                ->whereIn('id', $staleIds)
                ->where('status', 'pending_payment')
                ->lockForUpdate()
                ->get();

            foreach ($staleBookings as $booking) {
                $booking->update(['status' => 'cancelled']);
                $refunded = $booking->refundPointsIfNeeded();
                $expiredCount++;

                if ($booking->user_id) {
                    $spaceLabel = $booking->space?->name ?? 'Ruangan';
                    $refundNote = $refunded > 0
                        ? " Sebanyak {$refunded} poin yang digunakan telah dikembalikan ke saldo kamu."
                        : '';

                    BookingNotification::create([
                        'user_id'     => $booking->user_id,
                        'booking_id'  => $booking->id,
                        'type'        => 'warning',
                        'title'       => 'Reservasi Kedaluwarsa Otomatis',
                        'description' => "Reservasi {$booking->booking_code} ({$spaceLabel}) dibatalkan otomatis karena melewati batas waktu pembayaran.{$refundNote}",
                    ]);
                }
            }
        });

        return $expiredCount;
    }

    /**
     * Kirim email E-Ticket / Invoice resmi ke email pemesan tanpa menggagalkan transaksi utama jika SMTP bermasalah.
     */
    public function sendInvoiceEmailSafely(): bool
    {
        $recipient = trim((string) $this->customer_email);
        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            $this->loadMissing('space');
            Mail::to($recipient)->send(new BookingInvoiceMail($this));
            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email E-Ticket reservasi', [
                'booking_code' => $this->booking_code,
                'email'        => $recipient,
                'error'        => $e->getMessage(),
            ]);
            return false;
        }
    }
}
