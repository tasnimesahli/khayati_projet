<?php
namespace App\Services;

use App\Models\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomic, never-reused order/tracking codes (fixes the legacy race-prone,
 * reuse-after-delete generation). Previewing never consumes a value.
 */
class CodeSequenceService
{
    public const ORDER_KEY = 'order_code';

    public function peek(string $key = self::ORDER_KEY): int
    {
        return (int) (CodeSequence::where('sequence_key', $key)->value('next_value') ?? 1);
    }

    public function next(string $key = self::ORDER_KEY): int
    {
        return DB::transaction(function () use ($key) {
            $sequence = CodeSequence::where('sequence_key', $key)->lockForUpdate()->first()
                ?? CodeSequence::create(['sequence_key' => $key, 'next_value' => 1]);
            $value = (int) $sequence->next_value;
            $sequence->update(['next_value' => $value + 1]);

            return $value;
        });
    }

    /** @return array{order_code: string, tracking_code: string} */
    public function generateOrderCodes(): array
    {
        $number = $this->next();

        return [
            'order_code' => sprintf('KHY-%04d', $number),
            // Unguessable suffix per plan D4; legacy TRK-#### codes keep working.
            'tracking_code' => sprintf('TRK-%04d-%s', $number, Str::upper(Str::random(6))),
        ];
    }

    public function previewOrderCode(): string
    {
        return sprintf('KHY-%04d', $this->peek());
    }
}
