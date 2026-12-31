<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Shipping\Model\Config;

/**
 * Carrier codes with their titles.
 */
class Carriers implements OptionSourceInterface
{
    /** @var \Magento\Shipping\Model\Config */
    private Config $carriers;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param Config $carriers
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Config $carriers,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->carriers = $carriers;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->carriers->getAllCarriers() as $code => $carrier) {
            $title = (string) $this->scopeConfig->getValue('carriers/' . $code . '/title');
            $options[] = ['value' => $code, 'label' => $title ?: $code];
        }

        return $options;
    }
}
