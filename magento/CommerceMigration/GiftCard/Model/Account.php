<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use Magento\Framework\Model\AbstractModel;

/**
 * A row of the gift card account table.
 */
class Account extends AbstractModel implements AccountInterface
{
    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return (string) $this->getData('code');
    }

    /**
     * @inheritdoc
     */
    public function getBalance(): float
    {
        return (float) $this->getData('balance');
    }

    /**
     * @inheritdoc
     */
    public function getStatus(): int
    {
        return (int) $this->getData('status');
    }

    /**
     * @inheritdoc
     */
    public function getState(): int
    {
        return (int) $this->getData('state');
    }

    /**
     * @inheritdoc
     */
    public function getWebsiteId(): int
    {
        return (int) $this->getData('website_id');
    }

    /**
     * @inheritdoc
     */
    public function getDateExpires(): ?string
    {
        $value = $this->getData('date_expires');

        return $value ? (string) $value : null;
    }

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(AccountResource::class);
    }
}
