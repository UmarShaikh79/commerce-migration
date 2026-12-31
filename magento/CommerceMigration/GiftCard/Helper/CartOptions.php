<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Helper;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Catalog\Helper\Product\Configuration\ConfigurationInterface;
use Magento\Catalog\Model\Product\Configuration\Item\ItemInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the cart, mini cart and checkout show under a gift card line.
 */
class CartOptions implements ConfigurationInterface, ArgumentInterface
{
    /** @var Configuration */
    private Configuration $configuration;

    /**
     * Constructor.
     *
     * @param Configuration $configuration
     */
    public function __construct(Configuration $configuration)
    {
        $this->configuration = $configuration;
    }

    /**
     * Get options.
     *
     * @param ItemInterface $item
     * @return array<int, array<string, mixed>>
     */
    public function getOptions(ItemInterface $item)
    {
        $options = [];
        foreach (GiftCard::LABELS as $key => $label) {
            $option = $item->getOptionByCode($key);
            if (!$option) {
                continue;
            }

            if ((string) $option->getValue() === '') {
                continue;
            }

            $options[] = ['label' => (string) __($label), 'value' => (string) $option->getValue()];
        }

        return array_merge($options, $this->configuration->getCustomOptions($item));
    }
}
