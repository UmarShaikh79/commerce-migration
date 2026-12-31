<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Exception\CreditException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The currencies a company's credit can be kept in: the base currencies of the websites, as in Commerce.
 */
class CreditCurrency
{
    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(StoreManagerInterface $storeManager)
    {
        $this->storeManager = $storeManager;
    }

    /**
     * The currency codes.
     *
     * @return string[]
     */
    public function codes(): array
    {
        $codes = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $codes[] = (string) $website->getBaseCurrencyCode();
        }

        return array_values(array_unique($codes));
    }

    /**
     * Refuse a currency credit cannot be kept in.
     *
     * @param string $code
     * @return void
     * @throws CreditException
     */
    public function check(string $code): void
    {
        if (!in_array($code, $this->codes(), true)) {
            throw new CreditException(__('Credit cannot be kept in %1.', $code));
        }
    }
}
