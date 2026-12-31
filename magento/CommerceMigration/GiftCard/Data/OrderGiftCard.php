<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

use CommerceMigration\GiftCard\Api\Data\OrderGiftCardInterface;
use Magento\Framework\DataObject;

class OrderGiftCard extends DataObject implements OrderGiftCardInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        return (int) $this->getData('id');
    }

    /**
     * @inheritdoc
     */
    public function getCode()
    {
        return (string) $this->getData('code');
    }

    /**
     * @inheritdoc
     */
    public function getAmount()
    {
        return (float) $this->getData('amount');
    }

    /**
     * @inheritdoc
     */
    public function getBaseAmount()
    {
        return (float) $this->getData('base_amount');
    }
}
