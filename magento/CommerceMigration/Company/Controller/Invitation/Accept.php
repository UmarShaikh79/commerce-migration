<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Invitation;

use CommerceMigration\Company\Controller\AbstractAccountAction;
use CommerceMigration\Company\Service\UserService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * The invited customer joins.
 */
class Accept extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var UserService */
    private UserService $users;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     * @param UserService $users
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger,
        UserService $users
    ) {
        parent::__construct($context, $customerSession, $logger);
        $this->users = $users;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $this->users->accept($this->customerId(), (string) $this->getRequest()->getParam('code'));

            return (string) __('You have joined the company.');
        }, 'customer/account');
    }
}
