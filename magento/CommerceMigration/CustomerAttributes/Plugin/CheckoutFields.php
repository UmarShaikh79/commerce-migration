<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Plugin;

use CommerceMigration\CustomerAttributes\Service\CheckoutLayout;
use Magento\Checkout\Block\Checkout\LayoutProcessor;

/**
 * Adds the custom address fields to the checkout forms.
 */
class CheckoutFields
{
    /** @var CheckoutLayout */
    private CheckoutLayout $layout;

    /**
     * Constructor.
     *
     * @param CheckoutLayout $layout
     */
    public function __construct(CheckoutLayout $layout)
    {
        $this->layout = $layout;
    }

    /**
     * After the standard fields are placed.
     *
     * @param LayoutProcessor $processor
     * @param array $result
     * @return array
     */
    public function afterProcess(LayoutProcessor $processor, $result)
    {
        return $this->layout->add($result);
    }
}
