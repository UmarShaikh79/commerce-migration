<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

use CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface;
use Magento\Framework\DataObject;

/**
 * The fields of one account over the API.
 */
class AccountDetails extends DataObject implements AccountDetailsInterface
{
    /**
     * @inheritdoc
     */
    public function getId(): int
    {
        return (int) $this->getData('id');
    }

    /**
     * @inheritdoc
     */
    public function setId(int $value)
    {
        return $this->setData('id', $value);
    }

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
    public function setCode(string $value)
    {
        return $this->setData('code', $value);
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
    public function setBalance(float $value)
    {
        return $this->setData('balance', $value);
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
    public function setStatus(int $value)
    {
        return $this->setData('status', $value);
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
    public function setWebsiteId(int $value)
    {
        return $this->setData('website_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getIsRedeemable(): bool
    {
        return (bool) $this->getData('is_redeemable');
    }

    /**
     * @inheritdoc
     */
    public function setIsRedeemable(bool $value)
    {
        return $this->setData('is_redeemable', $value);
    }

    /**
     * @inheritdoc
     */
    public function getDateExpires(): ?string
    {
        return $this->getData('date_expires');
    }

    /**
     * @inheritdoc
     */
    public function setDateExpires(?string $value)
    {
        return $this->setData('date_expires', $value);
    }
}
