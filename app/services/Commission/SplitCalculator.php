<?php

namespace App\Services\Commission;

/**
 * SplitCalculator - decides how one booking commission is divided between
 * the associate who brought the customer (source) and whoever closed the
 * deal (closer: office, senior, MD or another associate).
 *
 * Rules:
 * - The source (customer's sponsor) always keeps the customer, per the
 *   CustomerOwnershipService lock - the closer share is an ADDITION, never
 *   a replacement.
 * - When source == closer there is no split: one person gets everything.
 * - Percentages are clamped to 0..100, rounded to paise, and the source
 *   gets the remainder so the two shares always add up to the full amount.
 */
final class SplitCalculator
{
    public const DEFAULT_CLOSER_PCT = 30.0;

    /**
     * @return array{source:int, closer:int, source_amount:float, closer_amount:float, closer_pct:float}
     */
    public static function split(
        float $amount,
        ?int $sourceId,
        ?int $closerId,
        float $closerPct = self::DEFAULT_CLOSER_PCT
    ): array {
        $amount = round(max(0.0, $amount), 2);
        $pct = max(0.0, min(100.0, $closerPct));

        // No closer, or the closer is the source: nothing to split.
        if ($closerId === null || $closerId <= 0 || $closerId === $sourceId) {
            return [
                'source' => (int)($sourceId ?? 0),
                'closer' => 0,
                'source_amount' => $amount,
                'closer_amount' => 0.0,
                'closer_pct' => 0.0,
            ];
        }

        $closerAmount = round($amount * $pct / 100, 2);
        $sourceAmount = round($amount - $closerAmount, 2);

        return [
            'source' => (int)($sourceId ?? 0),
            'closer' => (int)$closerId,
            'source_amount' => $sourceAmount,
            'closer_amount' => $closerAmount,
            'closer_pct' => $pct,
        ];
    }
}
