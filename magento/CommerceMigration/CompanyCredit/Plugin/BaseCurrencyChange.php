<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */
declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\CompanyCredit\Service\CurrencyWarning;
use Magento\Config\Model\Config;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Saving the currency or price scope settings may change what a website's base currency is.
 */
class BaseCurrencyChange
{
    private const SECTIONS = ['currency', 'catalog'];

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var CurrencyWarning */
    private CurrencyWarning $warning;

    /**
     * Constructor.
     *
     * @param StoreManagerInterface $storeManager
     * @param CurrencyWarning $warning
     */
    public function __construct(StoreManagerInterface $storeManager, CurrencyWarning $warning)
    {
        $this->storeManager = $storeManager;
        $this->warning = $warning;
    }

    /**
     * Compare the base currencies before and after.
     *
     * @param Config $config
     * @param callable $proceed
     * @return Config
     */
    public function aroundSave(Config $config, callable $proceed)
    {
        if (!in_array($config->getSection(), self::SECTIONS, true)) {
            return $proceed();
        }

        $before = $this->currencies();
        $result = $proceed();
        $this->storeManager->reinitStores();
        $after = $this->currencies();

        $lost = [];
        foreach ($before as $websiteId => [$name, $currency]) {
            if (($after[$websiteId][1] ?? $currency) !== $currency) {
                $lost[$currency][] = $name;
            }
        }

        foreach ($lost as $currency => $names) {
            $this->warning->leftBehind(implode(', ', $names), (string) $currency);
        }

        return $result;
    }

    /**
     * Name and base currency of every website.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function currencies(): array
    {
        $currencies = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $currencies[(int) $website->getId()] = [
                (string) $website->getName(),
                (string) $website->getBaseCurrencyCode(),
            ];
        }

        return $currencies;
    }
}
