<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api\Data;

/**
 * A gift card account as the admin API gives and takes it.
 */
interface AccountDetailsInterface
{
    /**
     * Get id.
     *
     * @return int
     */
    public function getId(): int;

    /**
     * Set id.
     *
     * @param int $id
     * @return $this
     */
    public function setId(int $id);

    /**
     * Get code.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Set code.
     *
     * @param string $code
     * @return $this
     */
    public function setCode(string $code);

    /**
     * Get balance.
     *
     * @return float
     */
    public function getBalance(): float;

    /**
     * Set balance.
     *
     * @param float $balance
     * @return $this
     */
    public function setBalance(float $balance);

    /**
     * Get status.
     *
     * @return int
     */
    public function getStatus(): int;

    /**
     * Set status.
     *
     * @param int $status
     * @return $this
     */
    public function setStatus(int $status);

    /**
     * Get website id.
     *
     * @return int
     */
    public function getWebsiteId(): int;

    /**
     * Set website id.
     *
     * @param int $websiteId
     * @return $this
     */
    public function setWebsiteId(int $websiteId);

    /**
     * Get is redeemable.
     *
     * @return bool
     */
    public function getIsRedeemable(): bool;

    /**
     * Set is redeemable.
     *
     * @param bool $redeemable
     * @return $this
     */
    public function setIsRedeemable(bool $redeemable);

    /**
     * Get date expires.
     *
     * @return string|null
     */
    public function getDateExpires(): ?string;

    /**
     * Set date expires.
     *
     * @param string|null $date
     * @return $this
     */
    public function setDateExpires(?string $date);
}
