<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

/**
 * Shares an amount among cards, in the order they were added.
 */
class CardAllocator
{
    /**
     * Allocate.
     *
     * @param array $available What each card can still give.
     * @param float $total
     * @return array<int, float> What each card gives; the same keys.
     */
    public function allocate(array $available, float $total): array
    {
        $left = max(0.0, round($total, 4));
        $shares = [];
        foreach ($available as $key => $amount) {
            $share = round(min(max(0.0, $amount), $left), 4);
            $shares[$key] = $share;
            $left = round($left - $share, 4);
        }

        return $shares;
    }
}
