<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\ViewModel;

use CommerceMigration\MultipleWishlist\Model\Config;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The name of the list on the shared page.
 */
class SharedName implements ArgumentInterface
{
    private Config $config;

    private Registry $registry;

    public function __construct(Config $config, Registry $registry)
    {
        $this->config = $config;
        $this->registry = $registry;
    }

    public function name(): string
    {
        if (!$this->config->isEnabled()) {
            return '';
        }

        $wishlist = $this->registry->registry('shared_wishlist');

        return $wishlist === null ? '' : (string) $wishlist->getData('name');
    }
}
