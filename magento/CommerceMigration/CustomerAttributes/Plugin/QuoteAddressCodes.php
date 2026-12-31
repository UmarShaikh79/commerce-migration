<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Plugin;

use CommerceMigration\CustomerAttributes\Service\AttributeCodes;
use Magento\Quote\Model\Quote\Address\CustomAttributeListInterface;

/**
 * Tells quote addresses which custom attributes they may hold, else checkout values are dropped.
 */
class QuoteAddressCodes
{
    /** @var AttributeCodes */
    private AttributeCodes $codes;

    /**
     * Constructor.
     *
     * @param AttributeCodes $codes
     */
    public function __construct(AttributeCodes $codes)
    {
        $this->codes = $codes;
    }

    /**
     * Add the address attributes to the list.
     *
     * @param CustomAttributeListInterface $list
     * @param array $result
     * @return array
     */
    public function afterGetAttributes(CustomAttributeListInterface $list, $result)
    {
        return $result + array_fill_keys($this->codes->address(), true);
    }
}
