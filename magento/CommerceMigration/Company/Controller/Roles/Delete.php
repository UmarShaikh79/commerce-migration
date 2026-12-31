<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Roles;

use CommerceMigration\Company\Controller\AbstractAccountAction;
use CommerceMigration\Company\Service\AccountService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Removes a role.
 */
class Delete extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var AccountService */
    private AccountService $accounts;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     * @param AccountService $accounts
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger,
        AccountService $accounts
    ) {
        parent::__construct($context, $customerSession, $logger);
        $this->accounts = $accounts;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $this->accounts->deleteRole($this->customerId(), (int) $this->getRequest()->getParam('role_id'));

            return (string) __('The role was deleted.');
        }, 'company/roles/index');
    }
}
