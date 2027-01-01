<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class TrackingService
{
    /**
     * Normalize a user-entered tracking code: case-insensitive and
     * whitespace-tolerant (e.g. " trk-1001 - demo01 " -> "TRK-1001-DEMO01").
     */
    public function normalize(?string $code): string
    {
        return Str::upper(preg_replace('/\s+/', '', trim((string) $code)));
    }

    /**
     * Legacy codes are TRK-####; new codes add an unguessable suffix
     * TRK-####-XXXXXX. Both remain valid for public tracking.
     */
    public function isWellFormed(string $normalizedCode): bool
    {
        return (bool) preg_match('/^TRK-\d{4,}(-[A-Z0-9]{6})?$/', $normalizedCode);
    }

    /**
     * Privacy-safe lookup: only fields shown on the public tracking page are
     * selected. Client identity, contact details, address and measurements
     * are never loaded for this page.
     */
    public function findByCode(string $normalizedCode): ?Order
    {
        if (! $this->isWellFormed($normalizedCode)) {
            return null;
        }

        return Order::query()
            ->select([
                'id', 'tailor_id', 'order_code', 'tracking_code', 'clothing_type',
                'description', 'status', 'client_comment', 'price',
                'advance_payment', 'balance', 'currency', 'delivery_date',
                'delivered_at', 'created_at', 'updated_at',
            ])
            ->with([
                'tailor:id,name,phone,role,show_whatsapp,show_call,show_city',
                'tailor.tailorProfile:id,user_id,slug,shop_name,city,specialty',
                'statusHistory:id,order_id,from_status,to_status,created_at',
            ])
            ->where('tracking_code', $normalizedCode)
            ->first();
    }
}
