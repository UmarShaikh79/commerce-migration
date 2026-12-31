<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Cart;

use Magento\Checkout\Block\Cart\Item\Renderer as ItemRenderer;

/**
 * The cart page line of a gift card.
 */
class Renderer extends ItemRenderer
{
    /**
     * Get option list.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOptionList()
    {
        return $this->getData('card_options')->getOptions($this->getItem());
    }
}
