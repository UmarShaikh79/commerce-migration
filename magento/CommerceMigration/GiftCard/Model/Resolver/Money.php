<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use Magento\Store\Api\Data\StoreInterface;

/**
 * A base amount as GraphQL money in the currency of the store view.
 */
class Money
{
    /**
     * From base.
     *
     * @param float $base
     * @param StoreInterface $store
     * @return array{value: float, currency: string}
     */
    public function fromBase(float $base, StoreInterface $store): array
    {
        $currency = $store->getCurrentCurrency()->getCode();

        return ['value' => (float) $store->getBaseCurrency()->convert($base, $currency), 'currency' => $currency];
    }
}
