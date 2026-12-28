@php
    $space = $booking->space;
    $isVerified = $booking->status === 'verified';
    $isCancelled = $booking->status === 'cancelled';

    $statusText = $isCancelled
        ? 'DIBATALKAN'
        : ($isVerified ? 'LUNAS / TERVERIFIKASI' : 'MENUNGGU PEMBAYARAN');
    $statusBg = $isCancelled ? '#fee2e2' : ($isVerified ? '#d1fae5' : '#fef3c7');
    $statusColor = $isCancelled ? '#b91c1c' : ($isVerified ? '#065f46' : '#92400e');

    $duration = max(1, (int) $booking->duration);
    $unitPrice = (int) ($booking->unit_price ?: ($space?->price ?? 0));
    $subtotal = $unitPrice > 0 ? ($unitPrice * $duration) : (int) $booking->total_price;
    $total = (int) $booking->total_price;
    $discount = max(0, $subtotal - $total);
    $checkinCode = 'CHK-' . preg_replace('/^NGS-/', '', (string) $booking->booking_code);

    $dateFormatted = $booking->booking_date?->format('Y-m-d') ?? '-';
    $startFormatted = substr((string) $booking->start_time, 0, 5);
    $endFormatted = substr((string) $booking->end_time, 0, 5);
    $invoiceUrl = url('/konfirmasi?code=' . urlencode($booking->booking_code));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket Urban Space - {{ $booking->booking_code }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:'Segoe UI',Arial,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#0f172a;padding:28px 32px;color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <div style="font-size:20px;font-weight:800;letter-spacing:1px;color:#ffffff;">
                                            URBAN <span style="color:#ef4444;">SPACE</span>
                                        </div>
                                        <div style="margin-top:4px;font-size:12px;color:#94a3b8;">
                                            Official E-Ticket &amp; Receipt • Keputih, Surabaya
                                        </div>
                                    </td>
                                    <td align="right">
                                        <span style="display:inline-block;padding:6px 12px;border-radius:999px;background-color:{{ $statusBg }};color:{{ $statusColor }};font-size:11px;font-weight:700;letter-spacing:0.5px;">
                                            {{ $statusText }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Greeting -->
                    <tr>
                        <td style="padding:28px 32px 12px 32px;">
                            <p style="margin:0;font-size:15px;font-weight:700;color:#0f172a;">
                                Halo, {{ $booking->customer_name }}!
                            </p>
                            <p style="margin:8px 0 0 0;font-size:13px;line-height:1.6;color:#475569;">
                                @if ($isVerified)
                                    Pembayaran reservasi kamu telah <strong>berhasil diverifikasi</strong>. Tunjukkan kode Check-In di bawah ini kepada staf resepsionis saat tiba di lokasi Urban Space.
                                @else
                                    Berikut detail invoice reservasi kamu di Urban Space. Silakan selesaikan pembayaran sesuai metode yang dipilih.
                                @endif
                            </p>
                        </td>
                    </tr>

                    <!-- Check-in Code Highlight -->
                    <tr>
                        <td style="padding:12px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:16px 20px;">
                                <tr>
                                    <td>
                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#64748b;">Nomor Invoice</div>
                                        <div style="margin-top:4px;font-size:18px;font-weight:800;font-family:Consolas,monospace;color:#0f172a;">{{ $booking->booking_code }}</div>
                                    </td>
                                    <td align="right">
                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#64748b;">Kode Check-In</div>
                                        <div style="margin-top:4px;font-size:18px;font-weight:800;font-family:Consolas,monospace;color:#dc2626;">{{ $checkinCode }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Booking Details -->
                    <tr>
                        <td style="padding:12px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-collapse:collapse;">
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Tempat &amp; Unit</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0f172a;">
                                        {{ $space?->name ?? 'Workspace' }} ({{ $space?->code ?? '-' }}) • Lantai {{ $space?->floor ?? 1 }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Kategori</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">
                                        {{ $space?->category ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Tanggal &amp; Jadwal</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0f172a;">
                                        {{ $dateFormatted }} • {{ $startFormatted }} - {{ $endFormatted }} WIB ({{ $duration }} Jam)
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Metode Pembayaran</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">
                                        {{ $booking->payment_provider ?? $booking->payment_method }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Subtotal</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;">
                                        Rp{{ number_format($subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if ($discount > 0)
                                    <tr>
                                        <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#64748b;">Diskon Poin ({{ number_format((int) $booking->points_used, 0, ',', '.') }} Poin)</td>
                                        <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#d97706;">
                                            - Rp{{ number_format($discount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #f1f5f9;color:#059669;font-weight:600;">Cashback Poin (10%)</td>
                                    <td align="right" style="padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#059669;">
                                        +{{ number_format((int) $booking->points_earned, 0, ',', '.') }} Poin
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 0 4px 0;font-size:14px;font-weight:800;color:#0f172a;">TOTAL PEMBAYARAN</td>
                                    <td align="right" style="padding:14px 0 4px 0;font-size:18px;font-weight:800;color:#dc2626;">
                                        Rp{{ number_format($total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA Button -->
                    <tr>
                        <td align="center" style="padding:20px 32px 28px 32px;">
                            <a href="{{ $invoiceUrl }}" style="display:inline-block;background-color:#dc2626;color:#ffffff;text-decoration:none;font-size:13px;font-weight:700;padding:12px 24px;border-radius:10px;">
                                Lihat Invoice &amp; E-Ticket di Website
                            </a>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 32px;font-size:11px;line-height:1.6;color:#64748b;text-align:center;">
                            <strong>Urban Space Coworking &amp; Study Space</strong><br>
                            Jl. Marina Emas No. 73 (Bumi Marina Emas Utara Blok F-19), Keputih, Sukolilo, Surabaya<br>
                            Jam Operasional: 08.00 – 17.00 WIB • Email otomatis, mohon simpan sebagai bukti reservasi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
