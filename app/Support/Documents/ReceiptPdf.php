<?php

namespace App\Support\Documents;

use App\Models\Membership;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * PDF receipt for a membership payment (MVP 14, R54). Callers authorize
 * first (MembershipPolicy::viewReceipt).
 */
final class ReceiptPdf
{
    public static function number(Membership $membership): string
    {
        return 'R-' . str_pad((string) $membership->payment->id, 6, '0', STR_PAD_LEFT);
    }

    public static function filename(Membership $membership): string
    {
        return 'receipt-' . self::number($membership) . '.pdf';
    }

    public static function make(Membership $membership): \Barryvdh\DomPDF\PDF
    {
        $membership->loadMissing(['client', 'payment.creator', 'refund']);

        return Pdf::loadView('documents.receipt', [
            'membership' => $membership,
            'payment' => $membership->payment,
            'number' => self::number($membership),
        ])->setPaper('a5', 'portrait')->setOption('isFontSubsettingEnabled', true); // embeds only used glyphs: small attachments
    }
}
