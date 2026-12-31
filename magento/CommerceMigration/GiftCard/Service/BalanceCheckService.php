<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Says what is on a card.
 */
class BalanceCheckService
{
    /** @var \CommerceMigration\GiftCard\Service\AccountReader */
    private AccountReader $reader;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param StoreManagerInterface $storeManager
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        AccountReader $reader,
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->reader = $reader;
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * A card of another website is reported like a code that does not exist.
     *
     * @param string $code
     * @return \Magento\Framework\Phrase
     * @throws LocalizedException
     */
    public function describe(string $code)
    {
        $account = $code === '' ? null : $this->reader->findByCode($code);
        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();
        if ($account === null) {
            throw new LocalizedException(__('This gift card code is not valid.'));
        }

        if ($account->getWebsiteId() !== $websiteId) {
            throw new LocalizedException(__('This gift card code is not valid.'));
        }

        $problem = $this->reader->problem($account, $websiteId);
        if ($problem !== '') {
            throw new LocalizedException(__($problem));
        }

        $balance = $this->priceCurrency->convertAndFormat($account->getBalance(), false);
        $expires = $account->getDateExpires();
        if ($expires === null) {
            return __('Balance: %1. No expiry date.', $balance);
        }

        return __('Balance: %1. Expires on %2.', $balance, $expires);
    }
}
