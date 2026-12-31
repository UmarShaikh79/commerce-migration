<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Source;

use CommerceMigration\CompanyCredit\Service\CreditCurrency as Currencies;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Credit currencies as options.
 */
class CreditCurrency implements OptionSourceInterface
{
    /** @var Currencies */
    private Currencies $currencies;

    /**
     * Constructor.
     *
     * @param Currencies $currencies
     */
    public function __construct(Currencies $currencies)
    {
        $this->currencies = $currencies;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return array_map(
            static fn (string $code): array => ['value' => $code, 'label' => $code],
            $this->currencies->codes()
        );
    }
}
