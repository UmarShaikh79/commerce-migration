<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Block;

use CommerceMigration\Company\Model\Config;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * "Create New Company Account", where registration is allowed.
 */
class RegisterLink extends Template
{
    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        if (!$this->config->isRegistrationAllowed()) {
            return '';
        }

        return '<div class="actions-toolbar"><a class="action secondary" href="'
            . $this->escapeUrl($this->getUrl('company/account/create')) . '">'
            . $this->escapeHtml(__('Create New Company Account')) . '</a></div>';
    }
}
