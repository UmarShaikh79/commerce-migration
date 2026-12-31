<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Stores > Configuration > Sales > Gift Cards. The paths are the ones a Commerce store saves.
 */
class Config
{
    private const CODE = 'giftcard/giftcardaccount_general/';

    private const GENERAL = 'giftcard/general/';

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Characters in a code, without prefix, suffix and dashes.
     *
     * @return int
     */
    public function getCodeLength(): int
    {
        return (int) $this->scopeConfig->getValue(self::CODE . 'code_length');
    }

    /**
     * Alphanum, alpha or num.
     *
     * @return string
     */
    public function getCodeFormat(): string
    {
        return (string) $this->scopeConfig->getValue(self::CODE . 'code_format');
    }

    /**
     * Get code prefix.
     *
     * @return string
     */
    public function getCodePrefix(): string
    {
        return (string) $this->scopeConfig->getValue(self::CODE . 'code_prefix');
    }

    /**
     * Get code suffix.
     *
     * @return string
     */
    public function getCodeSuffix(): string
    {
        return (string) $this->scopeConfig->getValue(self::CODE . 'code_suffix');
    }

    /**
     * Characters between dashes; zero for no dashes.
     *
     * @return int
     */
    public function getCodeSplit(): int
    {
        return (int) $this->scopeConfig->getValue(self::CODE . 'code_split');
    }

    /**
     * How many codes one run generates.
     *
     * @return int
     */
    public function getPoolSize(): int
    {
        return (int) $this->scopeConfig->getValue(self::CODE . 'pool_size');
    }

    /**
     * Fewer free codes than this is low.
     *
     * @return int
     */
    public function getPoolThreshold(): int
    {
        return (int) $this->scopeConfig->getValue(self::CODE . 'pool_threshold');
    }

    /**
     * Days a new card works; zero for no limit.
     *
     * @return int
     */
    public function getLifetimeDays(): int
    {
        return (int) $this->scopeConfig->getValue(self::GENERAL . 'lifetime');
    }

    /**
     * Is redeemable by default.
     *
     * @return bool
     */
    public function isRedeemableByDefault(): bool
    {
        return $this->scopeConfig->isSetFlag(self::GENERAL . 'is_redeemable');
    }
}
