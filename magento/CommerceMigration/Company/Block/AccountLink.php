<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Block;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Service\AccountService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\DefaultPathInterface;
use Magento\Framework\View\Element\Html\Link\Current;
use Magento\Framework\View\Element\Template\Context;

/**
 * A company link of the account menu, for company users who have the right.
 */
class AccountLink extends Current
{
    /** @var Session */
    private Session $session;

    /** @var AccountService */
    private AccountService $accounts;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param DefaultPathInterface $defaultPath
     * @param Session $session
     * @param AccountService $accounts
     * @param Config $config
     * @param array $data
     */
    public function __construct(
        Context $context,
        DefaultPathInterface $defaultPath,
        Session $session,
        AccountService $accounts,
        Config $config,
        array $data = []
    ) {
        parent::__construct($context, $defaultPath, $data);
        $this->session = $session;
        $this->accounts = $accounts;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml()
    {
        $customerId = (int) $this->session->getCustomerId();
        foreach (explode(',', (string) $this->getData('rights')) as $right) {
            if (!$this->config->isActive()) {
                continue;
            }

            if (!$this->accounts->can($customerId, trim($right))) {
                continue;
            }

            return parent::_toHtml();
        }

        return '';
    }
}
