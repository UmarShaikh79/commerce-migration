<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Block\Widget;

use CommerceMigration\MultipleWishlist\Model\Config;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The search form on any page or block; nothing while the feature is off.
 */
class Search extends Template implements BlockInterface
{
    protected $_template = 'CommerceMigration_MultipleWishlist::search/form.phtml';

    private Config $config;

    public function __construct(Context $context, Config $config, array $data = [])
    {
        parent::__construct($context, $data);
        $this->config = $config;
    }

    /**
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->config->isEnabled()) {
            return '';
        }

        return parent::_toHtml();
    }
}
