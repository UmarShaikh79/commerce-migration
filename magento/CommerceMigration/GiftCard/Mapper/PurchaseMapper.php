<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Mapper;

use CommerceMigration\GiftCard\Data\Purchase;
use CommerceMigration\GiftCard\Data\PurchaseFactory;
use Magento\Framework\DataObject;

/**
 * Reads the buyer's fields out of a buy request.
 */
class PurchaseMapper
{
    /** @var PurchaseFactory */
    private PurchaseFactory $factory;

    /**
     * Constructor.
     *
     * @param PurchaseFactory $factory
     */
    public function __construct(PurchaseFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Map the purchase mapper.
     *
     * @param DataObject $buyRequest
     * @return Purchase
     */
    public function map(DataObject $buyRequest): Purchase
    {
        $purchase = $this->factory->create();
        foreach (Purchase::KEYS as $key) {
            $value = $buyRequest->getData($key);
            $purchase->setData($key, is_scalar($value) ? trim(strip_tags((string) $value)) : '');
        }

        return $purchase;
    }
}
