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
 * Saves a role.
 */
class Save extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\Company\Service\AccountService */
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
        $request = $this->getRequest();

        return $this->change(function () use ($request) {
            $this->accounts->saveRole(
                $this->customerId(),
                (int) $request->getParam('role_id'),
                (string) $request->getParam('role_name'),
                array_map('strval', (array) $request->getParam('allowed'))
            );

            return (string) __('The role was saved.');
        }, 'company/roles/index');
    }
}
